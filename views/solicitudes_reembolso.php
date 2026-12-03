<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'reembolso_helpers.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['usuario_id'])) {
    reembolso_json_response(401, ['ok' => false, 'message' => 'Inicia sesión para consultar o solicitar reembolsos.']);
}

$userId = (int) $_SESSION['usuario_id'];
$motivos = [
    'funcion_cancelada' => 'Función cancelada',
    'cambio_horario' => 'Cambio de horario',
    'compra_duplicada' => 'Compra duplicada',
    'otro' => 'Otro',
];

try {
    require_once 'conexion.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = mysqli_prepare(
            $conexion,
            "SELECT b.codigo, pe.codigo AS pedido_codigo, ipp.nombre_pelicula AS pelicula,
                    DATE_FORMAT(f.fecha, '%Y-%m-%d') AS fecha,
                    TIME_FORMAT(f.hora, '%H:%i') AS hora, f.sala, b.asiento,
                    f.tipo AS tipo_funcion, ipp.precio_unitario AS monto
             FROM boletos b
             JOIN info_pedidos_peliculas ipp ON ipp.id = b.pedido_pelicula_id
             JOIN pedidos pe ON pe.id = ipp.pedido_id AND pe.usuario_id = ? AND pe.estado = 'pagado'
             JOIN funciones f ON f.id = b.funcion_id
             WHERE b.estado = 'activo'
               AND (f.fecha > CURDATE() OR (f.fecha = CURDATE() AND f.hora > CURTIME()))
               AND NOT EXISTS (
                 SELECT 1
                 FROM solicitudes_reembolso_boletos rb
                 JOIN categoria_estado_reembolso ce ON ce.id = rb.estado_id
                 WHERE rb.boleto_id = b.id AND ce.codigo <> 'cancelado'
               )
             ORDER BY f.fecha, f.hora, b.codigo"
        );
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $tickets = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $conexion,
            "SELECT s.codigo, s.motivo, s.descripcion, s.created_at,
                    b.codigo AS boleto_codigo, b.asiento, ipp.nombre_pelicula AS pelicula,
                    DATE_FORMAT(f.fecha, '%Y-%m-%d') AS fecha,
                    TIME_FORMAT(f.hora, '%H:%i') AS hora,
                    rb.monto_solicitado, ce.nombre AS estado, rb.respuesta_admin
             FROM solicitudes_reembolso s
             JOIN solicitudes_reembolso_boletos rb ON rb.solicitud_id = s.id
             JOIN boletos b ON b.id = rb.boleto_id
             JOIN info_pedidos_peliculas ipp ON ipp.id = b.pedido_pelicula_id
             JOIN funciones f ON f.id = b.funcion_id
             JOIN categoria_estado_reembolso ce ON ce.id = rb.estado_id
             WHERE s.usuario_id = ?
             ORDER BY s.created_at DESC, rb.id"
        );
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $requestRows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);

        $requests = [];
        foreach ($requestRows as $row) {
            $code = (string) $row['codigo'];
            if (!isset($requests[$code])) {
                $requests[$code] = [
                    'codigo' => $code,
                    'motivo' => $motivos[$row['motivo']] ?? 'Otro',
                    'descripcion' => $row['descripcion'],
                    'created_at' => $row['created_at'],
                    'boletos' => [],
                ];
            }
            $requests[$code]['boletos'][] = [
                'codigo' => $row['boleto_codigo'],
                'asiento' => $row['asiento'],
                'pelicula' => $row['pelicula'],
                'fecha' => $row['fecha'],
                'hora' => $row['hora'],
                'monto' => (float) $row['monto_solicitado'],
                'estado' => $row['estado'],
                'respuesta_admin' => $row['respuesta_admin'],
            ];
        }

        reembolso_json_response(200, [
            'ok' => true,
            'boletos_disponibles' => $tickets,
            'solicitudes' => array_values($requests),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        reembolso_json_response(405, ['ok' => false, 'message' => 'Método no permitido.']);
    }

    reembolso_require_csrf();
    $input = json_decode(file_get_contents('php://input'), true);
    $ticketCodes = is_array($input) ? ($input['ticket_codes'] ?? null) : null;
    $reason = is_array($input) && is_string($input['motivo'] ?? null) ? $input['motivo'] : '';
    $description = is_array($input) && is_string($input['descripcion'] ?? null)
        ? trim($input['descripcion'])
        : '';

    if (!is_array($ticketCodes) || count($ticketCodes) < 1 || count($ticketCodes) > 20) {
        throw new InvalidArgumentException('Selecciona entre 1 y 20 boletos para la solicitud.');
    }
    if (!isset($motivos[$reason]) || mb_strlen($description, 'UTF-8') > 1000) {
        throw new InvalidArgumentException('El motivo o la descripción no son válidos.');
    }
    if ($reason === 'otro' && $description === '') {
        throw new InvalidArgumentException('Describe brevemente el motivo de la solicitud.');
    }

    $ticketCodes = array_values($ticketCodes);
    foreach ($ticketCodes as $ticketCode) {
        if (!is_string($ticketCode) || preg_match('/^TKT-[A-Z0-9-]{8,40}$/D', $ticketCode) !== 1) {
            throw new InvalidArgumentException('Uno de los códigos de boleto no es válido.');
        }
    }
    if (count(array_unique($ticketCodes)) !== count($ticketCodes)) {
        throw new InvalidArgumentException('La solicitud contiene boletos repetidos.');
    }

    $waitingStatusId = reembolso_status_id($conexion, 'en_espera');
    mysqli_begin_transaction($conexion);
    $transactionStarted = true;
    $lockedTickets = [];
    $orderTotals = [];

    foreach ($ticketCodes as $ticketCode) {
        $stmt = mysqli_prepare(
            $conexion,
            "SELECT b.id, b.codigo, ipp.pedido_id, ipp.precio_unitario
             FROM boletos b
             JOIN info_pedidos_peliculas ipp ON ipp.id = b.pedido_pelicula_id
             JOIN pedidos pe ON pe.id = ipp.pedido_id
             JOIN funciones f ON f.id = b.funcion_id
             WHERE b.codigo = ? AND pe.usuario_id = ? AND pe.estado = 'pagado'
               AND b.estado = 'activo'
               AND (f.fecha > CURDATE() OR (f.fecha = CURDATE() AND f.hora > CURTIME()))
             LIMIT 1 FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 'si', $ticketCode, $userId);
        mysqli_stmt_execute($stmt);
        $ticket = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$ticket) {
            throw new InvalidArgumentException('Un boleto ya no es elegible para reembolso.');
        }

        $ticketId = (int) $ticket['id'];
        $duplicateStmt = mysqli_prepare(
            $conexion,
            "SELECT 1
             FROM solicitudes_reembolso_boletos rb
             JOIN categoria_estado_reembolso ce ON ce.id = rb.estado_id
             WHERE rb.boleto_id = ? AND ce.codigo <> 'cancelado'
             LIMIT 1"
        );
        mysqli_stmt_bind_param($duplicateStmt, 'i', $ticketId);
        mysqli_stmt_execute($duplicateStmt);
        $hasExistingRequest = mysqli_fetch_row(mysqli_stmt_get_result($duplicateStmt)) !== null;
        mysqli_stmt_close($duplicateStmt);
        if ($hasExistingRequest) {
            throw new InvalidArgumentException('Ya existe una solicitud activa para uno de los boletos.');
        }

        $lockedTickets[] = $ticket;
        $orderId = (int) $ticket['pedido_id'];
        $orderTotals[$orderId] = ($orderTotals[$orderId] ?? 0) + (float) $ticket['precio_unitario'];
    }

    $requestCode = 'RMB-' . strtoupper(bin2hex(random_bytes(6)));
    $stmt = mysqli_prepare(
        $conexion,
        'INSERT INTO solicitudes_reembolso (codigo, usuario_id, motivo, descripcion) VALUES (?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'siss', $requestCode, $userId, $reason, $description);
    mysqli_stmt_execute($stmt);
    $requestId = (int) mysqli_insert_id($conexion);
    mysqli_stmt_close($stmt);

    $detailStmt = mysqli_prepare(
        $conexion,
        'INSERT INTO solicitudes_reembolso_boletos
         (solicitud_id, boleto_id, monto_solicitado, estado_id) VALUES (?, ?, ?, ?)'
    );
    foreach ($lockedTickets as $ticket) {
        $ticketId = (int) $ticket['id'];
        $amount = (float) $ticket['precio_unitario'];
        mysqli_stmt_bind_param($detailStmt, 'iidi', $requestId, $ticketId, $amount, $waitingStatusId);
        mysqli_stmt_execute($detailStmt);
    }
    mysqli_stmt_close($detailStmt);

    foreach ($orderTotals as $orderId => $amount) {
        $descriptionText = 'Solicitud de reembolso ' . $requestCode . ' (' . count($lockedTickets) . ' boletos)';
        $movementStmt = mysqli_prepare(
            $conexion,
            "INSERT INTO movimientos (usuario_id, pedido_id, tipo, descripcion, monto)
             VALUES (?, ?, 'solicitud_reembolso', ?, ?)"
        );
        mysqli_stmt_bind_param($movementStmt, 'iisd', $userId, $orderId, $descriptionText, $amount);
        mysqli_stmt_execute($movementStmt);
        mysqli_stmt_close($movementStmt);
    }

    mysqli_commit($conexion);
    $transactionStarted = false;
    reembolso_json_response(201, [
        'ok' => true,
        'codigo' => $requestCode,
        'boletos' => count($lockedTickets),
        'message' => 'La solicitud se registró y está En espera de revisión.',
    ]);
} catch (InvalidArgumentException $e) {
    if (!empty($transactionStarted)) {
        mysqli_rollback($conexion);
    }
    reembolso_json_response(422, ['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    if (!empty($transactionStarted)) {
        mysqli_rollback($conexion);
    }
    error_log('CinePleX refund request failed: ' . $e->getMessage());
    reembolso_json_response(500, ['ok' => false, 'message' => 'No se pudo procesar la solicitud de reembolso.']);
}
