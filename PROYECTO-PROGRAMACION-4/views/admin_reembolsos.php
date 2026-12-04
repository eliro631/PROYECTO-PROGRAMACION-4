<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'reembolso_helpers.php';
require_once 'admin_helpers.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['usuario_id'])) {
    reembolso_json_response(401, ['ok' => false, 'message' => 'Inicia sesión con una cuenta administradora.']);
}

$adminId = (int) $_SESSION['usuario_id'];
$transactionStarted = false;

try {
    require_once 'conexion.php';
    if (reembolso_current_role($conexion, $adminId) !== 'admin') {
        reembolso_json_response(403, ['ok' => false, 'message' => 'No tienes permisos para gestionar reembolsos.']);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $result = mysqli_query(
            $conexion,
            "SELECT rb.id AS detalle_id, s.codigo AS solicitud_codigo,
                    u.nombre, u.apellido, u.email, s.motivo, s.descripcion,
                    b.codigo AS boleto_codigo, b.asiento,
                    ipp.nombre_pelicula AS pelicula, ipp.fecha_funcion AS fecha,
                    ipp.hora_funcion AS hora, rb.monto_solicitado,
                    ce.codigo AS estado_codigo, ce.nombre AS estado,
                    rb.respuesta_admin, rb.created_at
             FROM solicitudes_reembolso_boletos rb
             JOIN solicitudes_reembolso s ON s.id = rb.solicitud_id
             JOIN usuarios u ON u.id = s.usuario_id
             JOIN boletos b ON b.id = rb.boleto_id
             JOIN info_pedidos_peliculas ipp ON ipp.id = b.pedido_pelicula_id
             JOIN categoria_estado_reembolso ce ON ce.id = rb.estado_id
             ORDER BY FIELD(ce.codigo, 'en_espera', 'en_revision', 'aceptado', 'cancelado'),
                      rb.created_at ASC
             LIMIT 500"
        );
        $requests = mysqli_fetch_all($result, MYSQLI_ASSOC);
        reembolso_json_response(200, ['ok' => true, 'solicitudes' => $requests]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        reembolso_json_response(405, ['ok' => false, 'message' => 'Método no permitido.']);
    }

    reembolso_require_csrf();
    $input = json_decode(file_get_contents('php://input'), true);
    $detailId = is_array($input) ? filter_var($input['detalle_id'] ?? null, FILTER_VALIDATE_INT) : false;
    $newStatus = is_array($input) && is_string($input['estado'] ?? null) ? $input['estado'] : '';
    $adminReply = is_array($input) && is_string($input['respuesta'] ?? null)
        ? trim($input['respuesta'])
        : '';
    if ($detailId === false || $detailId < 1 || !in_array($newStatus, ['en_revision', 'cancelado', 'aceptado'], true)) {
        reembolso_json_response(422, ['ok' => false, 'message' => 'La actualización solicitada no es válida.']);
    }
    if (mb_strlen($adminReply, 'UTF-8') > 500) {
        reembolso_json_response(422, ['ok' => false, 'message' => 'La respuesta no puede superar 500 caracteres.']);
    }

    mysqli_begin_transaction($conexion);
    $transactionStarted = true;
    $stmt = mysqli_prepare(
        $conexion,
        "SELECT rb.estado_id, ce.codigo AS estado_actual, s.usuario_id, ipp.pedido_id,
                b.codigo AS boleto_codigo, rb.monto_solicitado
         FROM solicitudes_reembolso_boletos rb
         JOIN categoria_estado_reembolso ce ON ce.id = rb.estado_id
         JOIN solicitudes_reembolso s ON s.id = rb.solicitud_id
         JOIN boletos b ON b.id = rb.boleto_id
         JOIN info_pedidos_peliculas ipp ON ipp.id = b.pedido_pelicula_id
         WHERE rb.id = ? LIMIT 1 FOR UPDATE"
    );
    mysqli_stmt_bind_param($stmt, 'i', $detailId);
    mysqli_stmt_execute($stmt);
    $request = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$request) {
        throw new InvalidArgumentException('La solicitud ya no existe.');
    }

    $allowedTransitions = [
        'en_espera' => ['en_revision', 'cancelado'],
        'en_revision' => ['cancelado', 'aceptado'],
    ];
    $currentStatus = (string) $request['estado_actual'];
    if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
        throw new InvalidArgumentException('El estado de esta solicitud ya no se puede cambiar.');
    }

    $newStatusId = reembolso_status_id($conexion, $newStatus);
    $stmt = mysqli_prepare(
        $conexion,
        'UPDATE solicitudes_reembolso_boletos
         SET estado_id = ?, revisado_por = ?, respuesta_admin = ?
         WHERE id = ?'
    );
    mysqli_stmt_bind_param($stmt, 'iisi', $newStatusId, $adminId, $adminReply, $detailId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $statusNameStmt = mysqli_prepare(
        $conexion,
        'SELECT nombre FROM categoria_estado_reembolso WHERE id = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($statusNameStmt, 'i', $newStatusId);
    mysqli_stmt_execute($statusNameStmt);
    $statusRow = mysqli_fetch_assoc(mysqli_stmt_get_result($statusNameStmt));
    mysqli_stmt_close($statusNameStmt);

    $movementDescription = 'Solicitud ' . $newStatus . ' ' . $request['boleto_codigo'];
    if ($adminReply !== '') {
        $movementDescription .= ': ' . $adminReply;
    }
    $movementDescription = mb_substr($movementDescription, 0, 255, 'UTF-8');
    $movementStmt = mysqli_prepare(
        $conexion,
        "INSERT INTO movimientos (usuario_id, pedido_id, tipo, descripcion, monto)
         VALUES (?, ?, 'estado_reembolso', ?, ?)"
    );
    $userId = (int) $request['usuario_id'];
    $orderId = (int) $request['pedido_id'];
    $amount = (float) $request['monto_solicitado'];
    mysqli_stmt_bind_param($movementStmt, 'iisd', $userId, $orderId, $movementDescription, $amount);
    mysqli_stmt_execute($movementStmt);
    mysqli_stmt_close($movementStmt);

    admin_audit($conexion, $adminId, 'actualizar_estado', 'solicitud_reembolso_boleto', (string) $detailId, [
        'estado_anterior' => $currentStatus,
        'estado_nuevo' => $newStatus,
    ]);

    mysqli_commit($conexion);
    $transactionStarted = false;
    reembolso_json_response(200, [
        'ok' => true,
        'estado' => $statusRow['nombre'] ?? $newStatus,
        'message' => 'El estado del boleto se actualizó.',
    ]);
} catch (InvalidArgumentException $e) {
    if ($transactionStarted) {
        mysqli_rollback($conexion);
    }
    reembolso_json_response(409, ['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    if ($transactionStarted) {
        mysqli_rollback($conexion);
    }
    error_log('CinePleX admin refund update failed: ' . $e->getMessage());
    reembolso_json_response(500, ['ok' => false, 'message' => 'No se pudo actualizar la solicitud de reembolso.']);
}
