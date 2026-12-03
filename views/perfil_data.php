<?php
require_once 'auth_helpers.php';
auth_start_session();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Inicia sesión para consultar tu perfil.']);
    exit;
}

require_once 'conexion.php';
$userId = (int) $_SESSION['usuario_id'];
try {
    $stmt = mysqli_prepare(
        $conexion,
        'SELECT nombre, apellido, cedula, fecha_nacimiento, email, rol, activo
         FROM usuarios WHERE id = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$user || (int) ($user['activo'] ?? 1) !== 1) {
        auth_clear_session();
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'La sesión ya no es válida.']);
        exit;
    }

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT b.codigo, b.asiento, ipp.funcion_id,
                DATE_FORMAT(ipp.fecha_funcion, '%Y-%m-%d') AS fecha,
                TIME_FORMAT(ipp.hora_funcion, '%H:%i') AS hora,
                ipp.tipo_funcion AS tipo, ipp.sala, ipp.nombre_pelicula AS pelicula,
                ipp.imagen_url, pe.codigo AS pedido_codigo, b.pdf_url
         FROM boletos b
         JOIN info_pedidos_peliculas ipp ON ipp.id = b.pedido_pelicula_id
         JOIN pedidos pe ON pe.id = ipp.pedido_id AND pe.usuario_id = ?
         WHERE b.estado = 'activo' AND pe.estado IN ('demo', 'pagado')
           AND ipp.fecha_funcion >= CURDATE()
         ORDER BY ipp.fecha_funcion, ipp.hora_funcion"
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $tickets = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT pe.codigo AS pedido_codigo, ips.nombre_snack AS nombre,
                ips.cantidad, ips.total, pe.created_at
         FROM info_pedidos_snaks ips JOIN pedidos pe ON pe.id = ips.pedido_id
         WHERE pe.usuario_id = ? AND pe.estado IN ('demo', 'pagado')
         ORDER BY pe.created_at DESC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $snacks = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT pe.id, pe.codigo, pe.estado, pe.metodo_pago, pe.subtotal, pe.tarifa,
                pe.total, pe.created_at,
                (SELECT b.pdf_url
                 FROM info_pedidos_peliculas ipp
                 JOIN boletos b ON b.pedido_pelicula_id = ipp.id
                 WHERE ipp.pedido_id = pe.id
                 ORDER BY b.id LIMIT 1) AS pdf_url
         FROM pedidos pe WHERE pe.usuario_id = ? ORDER BY pe.created_at DESC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $orders = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    $orderIndexes = [];
    foreach ($orders as $index => &$order) {
        $order['items'] = [];
        $orderIndexes[(string) $order['id']] = $index;
    }
    unset($order);

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT ipp.id AS item_id, ipp.pedido_id, ipp.nombre_pelicula AS nombre,
                ipp.cantidad, ipp.precio_unitario, ipp.total,
                DATE_FORMAT(ipp.fecha_funcion, '%Y-%m-%d') AS fecha,
                TIME_FORMAT(ipp.hora_funcion, '%H:%i') AS hora,
                ipp.tipo_funcion AS tipo, ipp.sala, ipp.imagen_url,
                b.codigo AS boleto_codigo, b.asiento, b.pdf_url
         FROM info_pedidos_peliculas ipp
         JOIN pedidos pe ON pe.id = ipp.pedido_id
         LEFT JOIN boletos b ON b.pedido_pelicula_id = ipp.id
         WHERE pe.usuario_id = ?
         ORDER BY pe.created_at DESC, ipp.id, b.id"
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $movieRows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    $itemIndexes = [];
    foreach ($movieRows as $row) {
        $orderKey = (string) $row['pedido_id'];
        if (!isset($orderIndexes[$orderKey])) {
            continue;
        }

        $itemKey = $orderKey . ':' . $row['item_id'];
        if (!isset($itemIndexes[$itemKey])) {
            $orders[$orderIndexes[$orderKey]]['items'][] = [
                'tipo' => 'entrada',
                'nombre' => $row['nombre'],
                'cantidad' => (int) $row['cantidad'],
                'precio_unitario' => (float) $row['precio_unitario'],
                'total' => (float) $row['total'],
                'tickets' => [],
                'detalle' => [],
            ];
            $itemIndexes[$itemKey] = count($orders[$orderIndexes[$orderKey]]['items']) - 1;
        }

        if ($row['boleto_codigo'] !== null) {
            $itemIndex = $itemIndexes[$itemKey];
            $orders[$orderIndexes[$orderKey]]['items'][$itemIndex]['tickets'][] = [
                'codigo' => $row['boleto_codigo'],
                'asiento' => $row['asiento'],
                'pelicula' => $row['nombre'],
                'fecha' => $row['fecha'],
                'hora' => $row['hora'],
                'tipo' => $row['tipo'],
                'sala' => $row['sala'],
                'imagen_url' => $row['imagen_url'],
                'pdf_url' => $row['pdf_url'],
            ];
        }
    }

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT ips.id AS item_id, ips.pedido_id, ips.nombre_snack AS nombre,
                ips.cantidad, ips.precio_unitario, ips.total
         FROM info_pedidos_snaks ips
         JOIN pedidos pe ON pe.id = ips.pedido_id
         WHERE pe.usuario_id = ?
         ORDER BY pe.created_at DESC, ips.id"
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $snackRows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    foreach ($snackRows as $row) {
        $orderKey = (string) $row['pedido_id'];
        if (!isset($orderIndexes[$orderKey])) {
            continue;
        }

        $orders[$orderIndexes[$orderKey]]['items'][] = [
            'tipo' => 'snack',
            'nombre' => $row['nombre'],
            'cantidad' => (int) $row['cantidad'],
            'precio_unitario' => (float) $row['precio_unitario'],
            'total' => (float) $row['total'],
            'tickets' => [],
            'detalle' => [],
        ];
    }

    echo json_encode([
        'ok' => true,
        'user' => $user,
        'stats' => ['puntos' => 0, 'boletos_activos' => count($tickets)],
        'tickets' => $tickets,
        'snacks' => $snacks,
        'orders' => $orders,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('CinePleX profile query failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo cargar tu perfil.']);
}
