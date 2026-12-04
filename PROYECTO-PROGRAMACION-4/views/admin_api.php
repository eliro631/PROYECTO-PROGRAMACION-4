<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'reembolso_helpers.php';
require_once 'admin_helpers.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['usuario_id'])) {
    admin_json_response(401, ['ok' => false, 'message' => 'Inicia sesión con una cuenta administradora.']);
}

require_once 'conexion.php';
$adminId = (int) $_SESSION['usuario_id'];
if (reembolso_current_role($conexion, $adminId) !== 'admin') {
    admin_json_response(403, ['ok' => false, 'message' => 'No tienes permisos para administrar CinePleX.']);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action !== 'bootstrap') {
        admin_json_response(400, ['ok' => false, 'message' => 'La consulta solicitada no es válida.']);
    }

    try {
        $movies = [];
        $movieResult = mysqli_query(
            $conexion,
            "SELECT p.slug, p.nombre, p.genero, p.duracion, p.clasificacion, p.sinopsis,
                    p.imagen_url, p.trailer_id, p.precio_normal, p.precio_vip, p.precio_4d,
                    p.estado, c.estado AS estado_cartelera
             FROM peliculas p
             LEFT JOIN cartelera c ON c.pelicula_slug = p.slug
             ORDER BY p.nombre"
        );
        foreach (mysqli_fetch_all($movieResult, MYSQLI_ASSOC) as $movie) {
            preg_match('/(?:(\d+)\s*h)?\s*(\d+)?\s*m?/i', (string) $movie['duracion'], $durationParts);
            $duration = ((int) ($durationParts[1] ?? 0) * 60) + (int) ($durationParts[2] ?? 0);
            $status = $movie['estado'] !== 'activa'
                ? 'Fuera de Cartelera'
                : ($movie['estado_cartelera'] === 'activa' ? 'En Cartelera' : 'Próximamente');
            $movies[] = [
                'id' => $movie['slug'],
                'title' => $movie['nombre'],
                'genre' => $movie['genero'],
                'duration' => $duration,
                'rating' => $movie['clasificacion'],
                'status' => $status,
                'trailer' => $movie['trailer_id'] !== ''
                    ? 'https://www.youtube.com/watch?v=' . rawurlencode($movie['trailer_id'])
                    : '',
                'poster' => $movie['imagen_url'],
                'synopsis' => $movie['sinopsis'],
                'priceNormal' => (float) $movie['precio_normal'],
                'priceVip' => (float) $movie['precio_vip'],
                'price4d' => (float) $movie['precio_4d'],
                'archived' => $movie['estado'] !== 'activa',
            ];
        }

        $screenings = [];
        $screeningResult = mysqli_query(
            $conexion,
            "SELECT f.id, f.pelicula_slug, p.nombre AS pelicula, f.sala,
                    DATE_FORMAT(f.fecha, '%Y-%m-%d') AS fecha,
                    TIME_FORMAT(f.hora, '%H:%i') AS hora, f.tipo, f.estado,
                    CASE f.tipo WHEN 'normal' THEN p.precio_normal
                         WHEN 'vip' THEN p.precio_vip ELSE p.precio_4d END AS precio,
                    (SELECT COUNT(*) FROM boletos b
                     JOIN info_pedidos_peliculas ipp ON ipp.id = b.pedido_pelicula_id
                     JOIN pedidos pe ON pe.id = ipp.pedido_id
                     WHERE b.funcion_id = f.id AND b.estado IN ('activo', 'usado')
                       AND pe.estado = 'pagado') AS boletos_vendidos
             FROM funciones f
             JOIN peliculas p ON p.slug = f.pelicula_slug
             ORDER BY f.fecha, f.hora"
        );
        foreach (mysqli_fetch_all($screeningResult, MYSQLI_ASSOC) as $screening) {
            $screenings[] = [
                'id' => (string) $screening['id'],
                'movieId' => $screening['pelicula_slug'],
                'movie' => $screening['pelicula'],
                'room' => $screening['sala'],
                'format' => ['normal' => 'Estándar', 'vip' => 'VIP', '4d' => '4D'][$screening['tipo']] ?? $screening['tipo'],
                'dateTime' => $screening['fecha'] . 'T' . $screening['hora'],
                'price' => (float) $screening['precio'],
                'ticketsSold' => (int) $screening['boletos_vendidos'],
                'status' => $screening['estado'] === 'activa' ? 'Programada' : 'Cancelada',
            ];
        }

        $rooms = [];
        $roomResult = mysqli_query(
            $conexion,
            "SELECT s.id, s.nombre, s.tipo, s.filas, s.asientos_por_fila, s.estado,
                    (SELECT COUNT(*) FROM funciones f
                     JOIN boletos b ON b.funcion_id = f.id AND b.estado IN ('activo', 'usado')
                     WHERE f.sala = s.nombre) AS asientos_ocupados
             FROM salas s ORDER BY s.nombre"
        );
        $seatResult = mysqli_query(
            $conexion,
            'SELECT sala_id, codigo, estado FROM asientos_sala
             ORDER BY sala_id, LEFT(codigo, 1), CAST(SUBSTRING(codigo, 2) AS UNSIGNED)'
        );
        $seatsByRoom = [];
        foreach (mysqli_fetch_all($seatResult, MYSQLI_ASSOC) as $seat) {
            $seatsByRoom[(int) $seat['sala_id']][] = [
                'id' => $seat['codigo'],
                'status' => [
                    'disponible' => 'Disponible',
                    'mantenimiento' => 'Mantenimiento',
                    'deshabilitado' => 'Deshabilitado',
                ][$seat['estado']] ?? 'Disponible',
            ];
        }
        foreach (mysqli_fetch_all($roomResult, MYSQLI_ASSOC) as $room) {
            $seats = $seatsByRoom[(int) $room['id']] ?? [];
            $rooms[] = [
                'id' => (string) $room['id'],
                'name' => $room['nombre'],
                'format' => ['normal' => 'Estándar', 'vip' => 'VIP', '4d' => '4D'][$room['tipo']] ?? $room['tipo'],
                'capacity' => count($seats),
                'status' => [
                    'activa' => 'Habilitada',
                    'inactiva' => 'Deshabilitada',
                    'mantenimiento' => 'Mantenimiento',
                ][$room['estado']] ?? 'Deshabilitada',
                'seats' => $seats,
                'rows' => (int) $room['filas'],
                'seatsPerRow' => (int) $room['asientos_por_fila'],
                'occupied' => (int) $room['asientos_ocupados'],
            ];
        }
        $roomTickets = [];
        $roomTicketResult = mysqli_query(
            $conexion,
            "SELECT b.codigo, b.asiento, f.sala, p.nombre AS pelicula,
                    DATE_FORMAT(f.fecha, '%Y-%m-%d') AS fecha,
                    TIME_FORMAT(f.hora, '%H:%i') AS hora,
                    u.nombre, u.apellido, u.email
             FROM boletos b
             JOIN funciones f ON f.id = b.funcion_id
             JOIN info_pedidos_peliculas ipp ON ipp.id = b.pedido_pelicula_id
             JOIN pedidos pe ON pe.id = ipp.pedido_id AND pe.estado = 'pagado'
             JOIN usuarios u ON u.id = pe.usuario_id
             JOIN peliculas p ON p.slug = f.pelicula_slug
             WHERE b.estado = 'activo' AND f.fecha >= CURDATE()
             ORDER BY f.fecha, f.hora, f.sala, b.asiento"
        );
        foreach (mysqli_fetch_all($roomTicketResult, MYSQLI_ASSOC) as $ticket) {
            $roomTickets[] = [
                'code' => $ticket['codigo'],
                'seat' => $ticket['asiento'],
                'room' => $ticket['sala'],
                'movie' => $ticket['pelicula'],
                'dateTime' => $ticket['fecha'] . ' ' . $ticket['hora'],
                'customer' => trim($ticket['nombre'] . ' ' . $ticket['apellido']),
                'email' => $ticket['email'],
            ];
        }

        $products = [];
        $cartCounts = [];
        $cartCountResult = mysqli_query(
            $conexion,
            "SELECT i.snack_id, SUM(i.cantidad) AS cantidad
             FROM active_cart_items i
             JOIN active_carts c ON c.session_hash=i.session_hash
             WHERE c.expires_at>CURRENT_TIMESTAMP
             GROUP BY i.snack_id"
        );
        foreach (mysqli_fetch_all($cartCountResult, MYSQLI_ASSOC) as $cartCount) {
            $cartCounts[(int) $cartCount['snack_id']] = (int) $cartCount['cantidad'];
        }
        $productResult = mysqli_query(
            $conexion,
            'SELECT id, codigo, nombre, categoria, subcategoria, precio, descripcion,
                    imagen_url, stock, stock_minimo, activo
             FROM snacks ORDER BY nombre'
        );
        foreach (mysqli_fetch_all($productResult, MYSQLI_ASSOC) as $product) {
            $products[] = [
                'id' => (string) $product['id'],
                'code' => $product['codigo'],
                'name' => $product['nombre'],
                'type' => $product['categoria'] === 'combos' ? 'Combo' : 'Producto',
                'category' => $product['categoria'],
                'subcategory' => $product['subcategoria'],
                'price' => (float) $product['precio'],
                'description' => $product['descripcion'],
                'imageUrl' => $product['imagen_url'],
                'stock' => (int) $product['stock'],
                'threshold' => (int) $product['stock_minimo'],
                'inCarts' => $cartCounts[(int) $product['id']] ?? 0,
                'active' => (int) $product['activo'] === 1,
            ];
        }

        $promotions = [];
        $promotionResult = mysqli_query(
            $conexion,
            'SELECT id, nombre, codigo, tipo, valor,
                    DATE_FORMAT(fecha_inicio, \'%Y-%m-%d\') AS fecha_inicio,
                    DATE_FORMAT(fecha_fin, \'%Y-%m-%d\') AS fecha_fin, estado
             FROM promociones ORDER BY fecha_inicio DESC'
        );
        foreach (mysqli_fetch_all($promotionResult, MYSQLI_ASSOC) as $promotion) {
            $promotions[] = [
                'id' => (string) $promotion['id'],
                'name' => $promotion['nombre'],
                'code' => $promotion['codigo'],
                'kind' => $promotion['tipo'] === 'precio_fijo' ? 'Precio especial' : 'Descuento (%)',
                'discount' => (float) $promotion['valor'],
                'starts' => $promotion['fecha_inicio'],
                'ends' => $promotion['fecha_fin'],
                'status' => $promotion['estado'] === 'activa' ? 'Activa' : 'Pausada',
            ];
        }

        $customers = [];
        $staff = [];
        $userResult = mysqli_query(
            $conexion,
            "SELECT id, nombre, apellido, email, cedula, fecha_nacimiento, rol, activo,
                    DATE_FORMAT(created_at, '%Y-%m-%d') AS joined
             FROM usuarios ORDER BY created_at DESC"
        );
        foreach (mysqli_fetch_all($userResult, MYSQLI_ASSOC) as $user) {
            $userData = [
                'id' => (string) $user['id'],
                'name' => trim($user['nombre'] . ' ' . $user['apellido']),
                'firstName' => $user['nombre'],
                'lastName' => $user['apellido'],
                'email' => $user['email'],
                'cedula' => $user['cedula'],
                'birthDate' => $user['fecha_nacimiento'],
                'joined' => $user['joined'],
                'status' => (int) $user['activo'] === 1 ? 'Activo' : 'Desactivado',
                'role' => $user['rol'] === 'admin' ? 'Admin' : 'Usuario',
            ];
            if ($user['rol'] === 'admin') {
                $staff[] = $userData;
            } else {
                $customers[] = $userData;
            }
        }

        $audit = [];
        $auditResult = mysqli_query(
            $conexion,
            "SELECT l.id, l.accion, l.entidad, l.entidad_id, l.detalles,
                    DATE_FORMAT(l.created_at, '%Y-%m-%d %H:%i:%s') AS at,
                    COALESCE(CONCAT(u.nombre, ' ', u.apellido), 'Cuenta no disponible') AS actor
             FROM admin_audit_log l LEFT JOIN usuarios u ON u.id = l.admin_id
             ORDER BY l.created_at DESC LIMIT 500"
        );
        foreach (mysqli_fetch_all($auditResult, MYSQLI_ASSOC) as $entry) {
            $audit[] = [
                'at' => $entry['at'],
                'actor' => $entry['actor'],
                'action' => $entry['accion'],
                'detail' => $entry['entidad'] . ' ' . $entry['entidad_id'] . ': ' . $entry['detalles'],
            ];
        }

        $ageChecks = [];
        $ageResult = mysqli_query(
            $conexion,
            "SELECT u.id, u.nombre, u.apellido, u.fecha_nacimiento,
                    COALESCE(v.estado, 'pendiente') AS estado,
                    COALESCE(v.nota_admin, '') AS nota_admin,
                    DATE_FORMAT(COALESCE(v.updated_at, u.created_at), '%Y-%m-%d %H:%i:%s') AS at
             FROM usuarios u
             LEFT JOIN verificaciones_edad v ON v.usuario_id = u.id
             ORDER BY u.fecha_nacimiento"
        );
        $today = new DateTimeImmutable('today');
        foreach (mysqli_fetch_all($ageResult, MYSQLI_ASSOC) as $check) {
            $birthDate = new DateTimeImmutable($check['fecha_nacimiento']);
            $ageChecks[] = [
                'id' => (string) $check['id'],
                'ref' => 'CUENTA-' . $check['id'],
                'name' => trim($check['nombre'] . ' ' . $check['apellido']),
                'age' => (string) $birthDate->diff($today)->y . ' años',
                'result' => $check['estado'] === 'verificada' ? 'Verificado' : ($check['estado'] === 'rechazada' ? 'Rechazado' : 'Pendiente'),
                'reviewed' => $check['estado'] !== 'pendiente',
                'note' => $check['nota_admin'],
                'at' => $check['at'],
            ];
        }

        $chats = [];
        $chatResult = mysqli_query(
            $conexion,
            "SELECT s.session_hash, s.estado,
                    DATE_FORMAT(s.updated_at, '%Y-%m-%d %H:%i:%s') AS at,
                    (SELECT COUNT(*) FROM chatbot_messages m
                     WHERE m.session_hash = s.session_hash) AS message_count
             FROM chatbot_sessions s ORDER BY s.updated_at DESC LIMIT 200"
        );
        foreach (mysqli_fetch_all($chatResult, MYSQLI_ASSOC) as $chat) {
            $chats[] = [
                'at' => $chat['at'],
                'id' => substr($chat['session_hash'], 0, 12),
                'topic' => 'Asistente virtual',
                'summary' => (int) $chat['message_count'] . ' mensajes registrados.',
                'status' => $chat['estado'] === 'revisada' ? 'Revisado' : 'Pendiente',
                'sessionHash' => $chat['session_hash'],
                'messageCount' => (int) $chat['message_count'],
            ];
        }

        $settings = [
            'gateway' => 'PayPal',
            'currency' => 'USD',
            'defaultStockThreshold' => 5,
            'maintenanceMode' => false,
        ];
        $settingsResult = mysqli_query($conexion, 'SELECT clave, valor FROM admin_settings');
        foreach (mysqli_fetch_all($settingsResult, MYSQLI_ASSOC) as $setting) {
            if ($setting['clave'] === 'default_stock_threshold') {
                $settings['defaultStockThreshold'] = max(0, (int) $setting['valor']);
            } elseif ($setting['clave'] === 'maintenance_mode') {
                $settings['maintenanceMode'] = $setting['valor'] === '1';
            }
        }

        $reportResult = mysqli_query(
            $conexion,
            "SELECT COUNT(*) AS pedidos,
                    COALESCE(SUM(CASE WHEN pe.estado = 'pagado' AND pe.metodo_pago <> 'prueba_local'
                                      THEN pe.total ELSE 0 END), 0) AS ingresos,
                    COALESCE(SUM(CASE WHEN pe.estado = 'pagado' AND pe.metodo_pago = 'prueba_local'
                                      THEN 1 ELSE 0 END), 0) AS compras_prueba,
                    COALESCE(SUM(CASE WHEN pe.estado = 'pagado' AND pe.metodo_pago = 'prueba_local'
                                      THEN pe.total ELSE 0 END), 0) AS ingresos_prueba,
                    COALESCE(SUM(CASE WHEN pe.estado = 'demo'
                                      THEN pe.total ELSE 0 END), 0) AS ingresos_pendientes,
                    COALESCE(SUM(CASE WHEN pe.estado = 'pagado' THEN 1 ELSE 0 END), 0) AS pedidos_pagados,
                    COALESCE(SUM(CASE WHEN pe.estado = 'demo' THEN 1 ELSE 0 END), 0) AS pedidos_pendientes,
                    COALESCE(SUM(CASE WHEN pe.estado = 'cancelado' THEN 1 ELSE 0 END), 0) AS pedidos_cancelados
             FROM pedidos pe
             WHERE pe.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
        );
        $report = mysqli_fetch_assoc($reportResult);
        $ticketResult = mysqli_query(
            $conexion,
            "SELECT COUNT(*) AS entradas
             FROM boletos b
             JOIN info_pedidos_peliculas ipp ON ipp.id = b.pedido_pelicula_id
             JOIN pedidos pe ON pe.id = ipp.pedido_id
             WHERE pe.estado = 'pagado'
               AND pe.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
               AND b.estado IN ('activo', 'usado')"
        );
        $ticketCount = mysqli_fetch_assoc($ticketResult);
        $reports = [
            'ticketsSold' => (int) $ticketCount['entradas'],
            'revenue' => (float) $report['ingresos'],
            'testOrders' => (int) $report['compras_prueba'],
            'testRevenue' => (float) $report['ingresos_prueba'],
            'pendingRevenue' => (float) $report['ingresos_pendientes'],
            'orders' => (int) $report['pedidos'],
            'paidOrders' => (int) $report['pedidos_pagados'],
            'pendingOrders' => (int) $report['pedidos_pendientes'],
            'cancelledOrders' => (int) $report['pedidos_cancelados'],
        ];
        $breakdownResult = mysqli_query(
            $conexion,
            "SELECT metodo_pago,
                    COUNT(*) AS pedidos,
                    COALESCE(SUM(CASE WHEN estado='pagado' THEN 1 ELSE 0 END), 0) AS pagados,
                    COALESCE(SUM(CASE WHEN estado='demo' THEN 1 ELSE 0 END), 0) AS pendientes,
                    COALESCE(SUM(CASE WHEN estado='cancelado' THEN 1 ELSE 0 END), 0) AS cancelados,
                    COALESCE(SUM(CASE WHEN estado='pagado' AND metodo_pago <> 'prueba_local'
                                      THEN total ELSE 0 END), 0) AS ingresos,
                    COALESCE(SUM(CASE WHEN estado='pagado' AND metodo_pago='prueba_local'
                                      THEN total ELSE 0 END), 0) AS ingresos_prueba,
                    COALESCE(SUM(CASE WHEN estado='demo' THEN total ELSE 0 END), 0) AS ingresos_pendientes
             FROM pedidos
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY metodo_pago ORDER BY metodo_pago"
        );
        $reports['breakdown'] = array_map(
            static fn(array $row): array => [
                'label' => $row['metodo_pago'] === 'prueba_local' ? 'Compra local de prueba' : ucfirst((string) $row['metodo_pago']),
                'orders' => (int) $row['pedidos'],
                'paidOrders' => (int) $row['pagados'],
                'pendingOrders' => (int) $row['pendientes'],
                'cancelledOrders' => (int) $row['cancelados'],
                'amount' => (float) $row['ingresos'],
                'testAmount' => (float) $row['ingresos_prueba'],
                'pendingAmount' => (float) $row['ingresos_pendientes'],
            ],
            mysqli_fetch_all($breakdownResult, MYSQLI_ASSOC)
        );

        $overview = [
            'activeMovies' => count(array_filter($movies, static fn(array $movie): bool => $movie['status'] === 'En Cartelera')),
            'screenings' => count(array_filter($screenings, static fn(array $screening): bool => $screening['status'] === 'Programada')),
            'lowStock' => count(array_filter($products, static fn(array $product): bool => $product['active'] && $product['stock'] <= $product['threshold'])),
            'revenue' => $reports['revenue'],
            'catalogMovies' => count($movies),
        ];

        admin_json_response(200, [
            'ok' => true,
            'overview' => $overview,
            'movies' => $movies,
            'screenings' => $screenings,
            'rooms' => $rooms,
            'roomTickets' => $roomTickets,
            'products' => $products,
            'promotions' => $promotions,
            'customers' => $customers,
            'staff' => $staff,
            'audit' => $audit,
            'reports' => $reports,
            'ageChecks' => $ageChecks,
            'chats' => $chats,
            'settings' => $settings,
        ]);
    } catch (Throwable $e) {
        error_log('CinePleX admin data load failed: ' . $e->getMessage());
        admin_json_response(500, ['ok' => false, 'message' => 'No se pudieron cargar los datos de administración. Ejecuta la migración del panel e inténtalo nuevamente.']);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_json_response(405, ['ok' => false, 'message' => 'Método no permitido.']);
}

admin_require_csrf();
$input = admin_read_json();
$action = $input['action'] ?? '';
if (!is_string($action)) {
    admin_json_response(400, ['ok' => false, 'message' => 'La acción solicitada no es válida.']);
}

try {
    switch ($action) {
        case 'save_movie': {
            $title = admin_text($input, 'title', 180);
            $slug = isset($input['id']) && is_string($input['id']) && $input['id'] !== ''
                ? $input['id']
                : admin_slug($title);
            if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
                throw new InvalidArgumentException('El identificador de la película no es válido.');
            }
            $genre = admin_text($input, 'genre', 180, false);
            $duration = admin_int($input, 'duration', 1, 600) . ' min';
            $rating = admin_text($input, 'rating', 20, false);
            $status = admin_text($input, 'status', 30);
            if (!in_array($status, ['Próximamente', 'En Cartelera', 'Fuera de Cartelera'], true)) {
                throw new InvalidArgumentException('El estado de la película no es válido.');
            }
            $synopsis = admin_text($input, 'synopsis', 5000, false);
            $poster = admin_text($input, 'poster', 500, false);
            $trailer = admin_text($input, 'trailer', 500, false);
            foreach (['poster' => $poster, 'trailer' => $trailer] as $label => $url) {
                if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))) {
                    throw new InvalidArgumentException('La URL de imagen o tráiler no es válida.');
                }
            }
            $trailerId = '';
            if ($trailer !== '') {
                $host = strtolower((string) parse_url($trailer, PHP_URL_HOST));
                if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
                    parse_str((string) parse_url($trailer, PHP_URL_QUERY), $query);
                    $trailerId = (string) ($query['v'] ?? '');
                } elseif ($host === 'youtu.be') {
                    $trailerId = trim((string) parse_url($trailer, PHP_URL_PATH), '/');
                }
                if ($trailerId === '' || preg_match('/^[A-Za-z0-9_-]{6,20}$/', $trailerId) !== 1) {
                    throw new InvalidArgumentException('Usa un enlace válido de YouTube para el tráiler.');
                }
            }
            $priceNormal = admin_money($input, 'priceNormal', 0.01, 100000);
            $priceVip = admin_money($input, 'priceVip', 0.01, 100000);
            $price4d = admin_money($input, 'price4d', 0.01, 100000);
            $movieState = $status === 'Fuera de Cartelera' ? 'inactiva' : 'activa';
            $boardState = $status === 'En Cartelera' ? 'activa' : 'inactiva';

            if ($movieState === 'inactiva') {
                $ticketStmt = mysqli_prepare(
                    $conexion,
                    "SELECT COUNT(*) AS total FROM funciones f
                     JOIN boletos b ON b.funcion_id=f.id AND b.estado='activo'
                     JOIN info_pedidos_peliculas ipp ON ipp.id=b.pedido_pelicula_id
                     JOIN pedidos pe ON pe.id=ipp.pedido_id AND pe.estado='pagado'
                     WHERE f.pelicula_slug=? AND f.fecha>=CURDATE()"
                );
                mysqli_stmt_bind_param($ticketStmt, 's', $slug);
                mysqli_stmt_execute($ticketStmt);
                $futureTickets = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($ticketStmt))['total'];
                mysqli_stmt_close($ticketStmt);
                if ($futureTickets > 0) {
                    throw new InvalidArgumentException('No puedes sacar esta película de cartelera mientras tenga boletos activos. Gestiona primero esos boletos.');
                }
            }

            mysqli_begin_transaction($conexion);
            $stmt = mysqli_prepare(
                $conexion,
                'INSERT INTO peliculas
                 (slug, nombre, genero, duracion, clasificacion, sinopsis, imagen_url, trailer_id,
                  estado, precio_normal, precio_vip, precio_4d)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), genero=VALUES(genero),
                  duracion=VALUES(duracion), clasificacion=VALUES(clasificacion),
                  sinopsis=VALUES(sinopsis), imagen_url=VALUES(imagen_url), trailer_id=VALUES(trailer_id),
                  estado=VALUES(estado), precio_normal=VALUES(precio_normal),
                  precio_vip=VALUES(precio_vip), precio_4d=VALUES(precio_4d)'
            );
            mysqli_stmt_bind_param($stmt, 'sssssssssddd', $slug, $title, $genre, $duration, $rating, $synopsis, $poster, $trailerId, $movieState, $priceNormal, $priceVip, $price4d);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $stmt = mysqli_prepare(
                $conexion,
                'INSERT INTO cartelera (pelicula_slug, estado) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE estado=VALUES(estado)'
            );
            mysqli_stmt_bind_param($stmt, 'ss', $slug, $boardState);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            admin_audit($conexion, $adminId, 'guardar', 'pelicula', $slug, ['nombre' => $title, 'estado' => $status]);
            mysqli_commit($conexion);
            admin_json_response(200, ['ok' => true, 'message' => 'Película guardada.']);
        }

        case 'delete_movie': {
            $slug = admin_text($input, 'id', 80);
            mysqli_begin_transaction($conexion);
            $stmt = mysqli_prepare($conexion, 'SELECT COUNT(*) AS total FROM info_pedidos_peliculas WHERE pelicula_slug=?');
            mysqli_stmt_bind_param($stmt, 's', $slug);
            mysqli_stmt_execute($stmt);
            $hasOrderHistory = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] > 0;
            mysqli_stmt_close($stmt);
            $stmt = mysqli_prepare(
                $conexion,
                "SELECT COUNT(*) AS total FROM funciones f
                 JOIN boletos b ON b.funcion_id=f.id AND b.estado='activo'
                 JOIN info_pedidos_peliculas ipp ON ipp.id=b.pedido_pelicula_id
                 JOIN pedidos pe ON pe.id=ipp.pedido_id AND pe.estado='pagado'
                 WHERE f.pelicula_slug=? AND f.fecha>=CURDATE()"
            );
            mysqli_stmt_bind_param($stmt, 's', $slug);
            mysqli_stmt_execute($stmt);
            $futureTickets = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
            mysqli_stmt_close($stmt);
            if ($futureTickets > 0) {
                throw new InvalidArgumentException('La película tiene boletos activos. Cancela o atiende esos boletos antes de eliminarla.');
            }
            if ($hasOrderHistory) {
                $inactive = 'inactiva';
                $stmt = mysqli_prepare($conexion, 'UPDATE peliculas SET estado=? WHERE slug=?');
                mysqli_stmt_bind_param($stmt, 'ss', $inactive, $slug);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $stmt = mysqli_prepare($conexion, 'UPDATE cartelera SET estado=? WHERE pelicula_slug=?');
                mysqli_stmt_bind_param($stmt, 'ss', $inactive, $slug);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $resultMessage = 'La película tiene historial de compras y se archivó para conservarlo.';
            } else {
                $stmt = mysqli_prepare($conexion, 'DELETE FROM funciones WHERE pelicula_slug=?');
                mysqli_stmt_bind_param($stmt, 's', $slug);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $stmt = mysqli_prepare($conexion, 'DELETE FROM cartelera WHERE pelicula_slug=?');
                mysqli_stmt_bind_param($stmt, 's', $slug);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $stmt = mysqli_prepare($conexion, 'DELETE FROM peliculas WHERE slug=?');
                mysqli_stmt_bind_param($stmt, 's', $slug);
                mysqli_stmt_execute($stmt);
                $deleted = mysqli_stmt_affected_rows($stmt);
                mysqli_stmt_close($stmt);
                if ($deleted !== 1) {
                    throw new InvalidArgumentException('La película ya no existe.');
                }
                $resultMessage = 'Película eliminada.';
            }
            admin_audit($conexion, $adminId, 'eliminar_o_archivar', 'pelicula', $slug, []);
            mysqli_commit($conexion);
            admin_json_response(200, ['ok' => true, 'message' => $resultMessage]);
        }

        case 'save_screening': {
            $movieSlug = admin_text($input, 'movieId', 80);
            $roomName = admin_text($input, 'room', 100);
            $format = admin_text($input, 'format', 20);
            $type = ['Estándar' => 'normal', 'Normal' => 'normal', 'VIP' => 'vip', '4D' => '4d'][$format] ?? null;
            if ($type === null) {
                throw new InvalidArgumentException('El formato de función no es válido.');
            }
            $dateTime = admin_text($input, 'dateTime', 20);
            $date = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $dateTime);
            if (!$date || $date->format('Y-m-d\TH:i') !== $dateTime || $date <= new DateTimeImmutable()) {
                throw new InvalidArgumentException('La función debe programarse en una fecha futura válida.');
            }
            $roomStmt = mysqli_prepare($conexion, 'SELECT tipo, estado FROM salas WHERE nombre=? LIMIT 1');
            mysqli_stmt_bind_param($roomStmt, 's', $roomName);
            mysqli_stmt_execute($roomStmt);
            $room = mysqli_fetch_assoc(mysqli_stmt_get_result($roomStmt));
            mysqli_stmt_close($roomStmt);
            if (!$room || $room['estado'] !== 'activa' || $room['tipo'] !== $type) {
                throw new InvalidArgumentException('Selecciona una sala activa compatible con el formato.');
            }
            $movieStmt = mysqli_prepare($conexion, 'SELECT estado FROM peliculas WHERE slug=? LIMIT 1');
            mysqli_stmt_bind_param($movieStmt, 's', $movieSlug);
            mysqli_stmt_execute($movieStmt);
            $movie = mysqli_fetch_assoc(mysqli_stmt_get_result($movieStmt));
            mysqli_stmt_close($movieStmt);
            if (!$movie || $movie['estado'] !== 'activa') {
                throw new InvalidArgumentException('Selecciona una película activa.');
            }
            $showDate = $date->format('Y-m-d');
            $showTime = $date->format('H:i:s');
            $stmt = mysqli_prepare($conexion, 'INSERT INTO funciones (pelicula_slug, fecha, hora, tipo, sala) VALUES (?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssss', $movieSlug, $showDate, $showTime, $type, $roomName);
            mysqli_stmt_execute($stmt);
            $id = (int) mysqli_insert_id($conexion);
            mysqli_stmt_close($stmt);
            admin_audit($conexion, $adminId, 'crear', 'funcion', (string) $id, ['pelicula' => $movieSlug, 'sala' => $roomName]);
            admin_json_response(201, ['ok' => true, 'message' => 'Función programada.']);
        }

        case 'cancel_screening': {
            $id = admin_int($input, 'id', 1, PHP_INT_MAX);
            mysqli_begin_transaction($conexion);
            $stmt = mysqli_prepare($conexion, 'SELECT fecha, hora, sala FROM funciones WHERE id=? FOR UPDATE');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $screening = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$screening) {
                throw new InvalidArgumentException('La función ya no existe.');
            }
            if (strtotime($screening['fecha'] . ' ' . $screening['hora']) <= time()) {
                throw new InvalidArgumentException('Solo se pueden cancelar funciones futuras.');
            }
            $stmt = mysqli_prepare($conexion, "SELECT COUNT(*) AS total FROM boletos WHERE funcion_id=? AND estado IN ('activo','usado')");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $ticketCount = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
            mysqli_stmt_close($stmt);
            if ($ticketCount > 0) {
                throw new InvalidArgumentException('La función tiene boletos asociados. Gestiona primero cada boleto y su solicitud de reembolso.');
            }
            $cancelled = 'cancelada';
            $stmt = mysqli_prepare($conexion, 'UPDATE funciones SET estado=? WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'si', $cancelled, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            admin_audit($conexion, $adminId, 'cancelar', 'funcion', (string) $id, ['sala' => $screening['sala']]);
            mysqli_commit($conexion);
            admin_json_response(200, ['ok' => true, 'message' => 'Función cancelada.']);
        }

        case 'save_room': {
            $id = admin_optional_id($input, 'id');
            $name = admin_text($input, 'name', 100);
            $formatText = admin_text($input, 'format', 20);
            $type = ['Estándar' => 'normal', 'Normal' => 'normal', 'VIP' => 'vip', '4D' => '4d'][$formatText] ?? null;
            if ($type === null) {
                throw new InvalidArgumentException('El formato de la sala no es válido.');
            }
            $rows = admin_int($input, 'rows', 1, 4);
            $seatsPerRow = admin_int($input, 'seatsPerRow', 1, 10);
            $statusText = admin_text($input, 'status', 30);
            $status = ['Habilitada' => 'activa', 'Deshabilitada' => 'inactiva', 'Mantenimiento' => 'mantenimiento'][$statusText] ?? null;
            if ($status === null) {
                throw new InvalidArgumentException('El estado de la sala no es válido.');
            }
            mysqli_begin_transaction($conexion);
            if ($id > 0) {
                $stmt = mysqli_prepare($conexion, 'UPDATE salas SET nombre=?, tipo=?, filas=?, asientos_por_fila=?, estado=? WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'ssiisi', $name, $type, $rows, $seatsPerRow, $status, $id);
                mysqli_stmt_execute($stmt);
                if (mysqli_stmt_affected_rows($stmt) < 0) {
                    throw new RuntimeException('No se pudo actualizar la sala.');
                }
                mysqli_stmt_close($stmt);
                $roomId = $id;
            } else {
                $stmt = mysqli_prepare($conexion, 'INSERT INTO salas (nombre, tipo, filas, asientos_por_fila, estado) VALUES (?, ?, ?, ?, ?)');
                mysqli_stmt_bind_param($stmt, 'ssiis', $name, $type, $rows, $seatsPerRow, $status);
                mysqli_stmt_execute($stmt);
                $roomId = (int) mysqli_insert_id($conexion);
                mysqli_stmt_close($stmt);
                admin_make_room_seats($conexion, $roomId, $rows, $seatsPerRow);
            }
            admin_audit($conexion, $adminId, $id > 0 ? 'editar' : 'crear', 'sala', (string) $roomId, ['nombre' => $name]);
            mysqli_commit($conexion);
            admin_json_response(200, ['ok' => true, 'message' => $id > 0 ? 'Sala actualizada.' : 'Sala creada con su mapa de asientos.']);
        }

        case 'set_room_status': {
            $id = admin_int($input, 'id', 1, PHP_INT_MAX);
            $statusText = admin_text($input, 'status', 30);
            $status = ['Habilitada' => 'activa', 'Deshabilitada' => 'inactiva', 'Mantenimiento' => 'mantenimiento'][$statusText] ?? null;
            if ($status === null) {
                throw new InvalidArgumentException('El estado de la sala no es válido.');
            }
            $existsStmt = mysqli_prepare($conexion, 'SELECT nombre, estado FROM salas WHERE id=?');
            mysqli_stmt_bind_param($existsStmt, 'i', $id);
            mysqli_stmt_execute($existsStmt);
            $room = mysqli_fetch_assoc(mysqli_stmt_get_result($existsStmt));
            mysqli_stmt_close($existsStmt);
            if (!$room) {
                throw new InvalidArgumentException('La sala ya no existe.');
            }
            if ($status !== 'activa' && $room['estado'] === 'activa') {
                $ticketsStmt = mysqli_prepare(
                    $conexion,
                    "SELECT COUNT(*) AS total FROM funciones f
                     JOIN boletos b ON b.funcion_id=f.id AND b.estado='activo'
                     WHERE f.sala=? AND f.fecha>=CURDATE()"
                );
                mysqli_stmt_bind_param($ticketsStmt, 's', $room['nombre']);
                mysqli_stmt_execute($ticketsStmt);
                $futureTickets = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($ticketsStmt))['total'];
                mysqli_stmt_close($ticketsStmt);
                if ($futureTickets > 0) {
                    throw new InvalidArgumentException('La sala tiene boletos activos. Cancela o atiende esos boletos antes de deshabilitarla.');
                }
            }
            $stmt = mysqli_prepare($conexion, 'UPDATE salas SET estado=? WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'si', $status, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            admin_audit($conexion, $adminId, 'cambiar_estado', 'sala', (string) $id, ['estado' => $status]);
            admin_json_response(200, ['ok' => true, 'message' => 'Estado de sala actualizado.']);
        }

        case 'delete_room': {
            $id = admin_int($input, 'id', 1, PHP_INT_MAX);
            mysqli_begin_transaction($conexion);
            $stmt = mysqli_prepare($conexion, 'SELECT nombre FROM salas WHERE id=? FOR UPDATE');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$room) {
                throw new InvalidArgumentException('La sala ya no existe.');
            }
            $ticketsStmt = mysqli_prepare(
                $conexion,
                "SELECT COUNT(*) AS total FROM funciones f
                 JOIN boletos b ON b.funcion_id=f.id AND b.estado='activo'
                 WHERE f.sala=? AND f.fecha>=CURDATE()"
            );
            mysqli_stmt_bind_param($ticketsStmt, 's', $room['nombre']);
            mysqli_stmt_execute($ticketsStmt);
            $futureTickets = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($ticketsStmt))['total'];
            mysqli_stmt_close($ticketsStmt);
            if ($futureTickets > 0) {
                throw new InvalidArgumentException('La sala tiene boletos activos. Cancela o atiende esos boletos antes de eliminarla.');
            }
            $stmt = mysqli_prepare(
                $conexion,
                "SELECT COUNT(*) AS total FROM funciones f
                 JOIN boletos b ON b.funcion_id=f.id
                 WHERE f.sala=?"
            );
            mysqli_stmt_bind_param($stmt, 's', $room['nombre']);
            mysqli_stmt_execute($stmt);
            $hasTicketHistory = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] > 0;
            mysqli_stmt_close($stmt);

            $cancelled = 'cancelada';
            $stmt = mysqli_prepare($conexion, "UPDATE funciones SET estado=? WHERE sala=? AND estado='activa'");
            mysqli_stmt_bind_param($stmt, 'ss', $cancelled, $room['nombre']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($hasTicketHistory) {
                $inactive = 'inactiva';
                $stmt = mysqli_prepare($conexion, 'UPDATE salas SET estado=? WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'si', $inactive, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $message = 'La sala se retiró y quedó inactiva para conservar el historial de boletos.';
            } else {
                $stmt = mysqli_prepare($conexion, 'DELETE FROM salas WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'i', $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $message = 'Sala eliminada. Sus funciones activas sin boletos fueron canceladas.';
            }
            admin_audit($conexion, $adminId, 'eliminar_o_desactivar', 'sala', (string) $id, ['nombre' => $room['nombre']]);
            mysqli_commit($conexion);
            admin_json_response(200, ['ok' => true, 'message' => $message]);
        }

        case 'seat_status': {
            $roomId = admin_int($input, 'roomId', 1, PHP_INT_MAX);
            $seatCode = admin_text($input, 'seatId', 10);
            $statusText = admin_text($input, 'status', 30);
            $status = ['Disponible' => 'disponible', 'Mantenimiento' => 'mantenimiento', 'Deshabilitado' => 'deshabilitado'][$statusText] ?? null;
            if ($status === null) {
                throw new InvalidArgumentException('El estado del asiento no es válido.');
            }
            $seatStmt = mysqli_prepare($conexion, 'SELECT estado FROM asientos_sala WHERE sala_id=? AND codigo=?');
            mysqli_stmt_bind_param($seatStmt, 'is', $roomId, $seatCode);
            mysqli_stmt_execute($seatStmt);
            $currentSeat = mysqli_fetch_assoc(mysqli_stmt_get_result($seatStmt));
            mysqli_stmt_close($seatStmt);
            if (!$currentSeat) {
                throw new InvalidArgumentException('El asiento seleccionado ya no existe.');
            }
            $stmt = mysqli_prepare(
                $conexion,
                "SELECT COUNT(*) AS total FROM asientos_sala a
                 JOIN salas s ON s.id=a.sala_id
                 JOIN funciones f ON f.sala=s.nombre AND f.fecha>=CURDATE()
                 JOIN boletos b ON b.funcion_id=f.id AND b.asiento=a.codigo
                 WHERE a.sala_id=? AND a.codigo=? AND b.estado IN ('activo','usado')"
            );
            mysqli_stmt_bind_param($stmt, 'is', $roomId, $seatCode);
            mysqli_stmt_execute($stmt);
            $occupied = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] > 0;
            mysqli_stmt_close($stmt);
            if ($occupied && $status !== $currentSeat['estado']) {
                throw new InvalidArgumentException('Ese asiento tiene un boleto. Cancela primero el boleto si necesitas liberarlo.');
            }
            $stmt = mysqli_prepare($conexion, 'UPDATE asientos_sala SET estado=? WHERE sala_id=? AND codigo=?');
            mysqli_stmt_bind_param($stmt, 'sis', $status, $roomId, $seatCode);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            admin_audit($conexion, $adminId, 'cambiar_estado', 'asiento', $roomId . ':' . $seatCode, ['estado' => $status]);
            admin_json_response(200, ['ok' => true, 'message' => 'Estado del asiento actualizado.']);
        }

        case 'cancel_ticket': {
            $code = admin_text($input, 'ticketCode', 80);
            mysqli_begin_transaction($conexion);
            $stmt = mysqli_prepare(
                $conexion,
                "SELECT b.id, b.codigo, b.estado, p.estado AS pedido_estado
                 FROM boletos b
                 JOIN info_pedidos_peliculas ipp ON ipp.id=b.pedido_pelicula_id
                 JOIN pedidos p ON p.id=ipp.pedido_id
                 WHERE b.codigo=? LIMIT 1 FOR UPDATE"
            );
            mysqli_stmt_bind_param($stmt, 's', $code);
            mysqli_stmt_execute($stmt);
            $ticket = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$ticket || $ticket['estado'] !== 'activo' || $ticket['pedido_estado'] !== 'pagado') {
                throw new InvalidArgumentException('Solo se pueden cancelar boletos activos de pedidos pagados.');
            }
            $cancelled = 'cancelado';
            $stmt = mysqli_prepare($conexion, 'UPDATE boletos SET estado=? WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'si', $cancelled, $ticket['id']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            admin_audit($conexion, $adminId, 'cancelar_boleto', 'boleto', $code, ['motivo' => admin_text($input, 'reason', 500, false)]);
            mysqli_commit($conexion);
            admin_json_response(200, ['ok' => true, 'message' => 'Boleto cancelado y asiento liberado. El reembolso, si corresponde, se gestiona por separado.']);
        }

        case 'save_snack': {
            $id = admin_optional_id($input, 'id');
            $name = admin_text($input, 'name', 180);
            $code = strtoupper(admin_text($input, 'code', 40));
            if (preg_match('/^[A-Z0-9_-]+$/', $code) !== 1) {
                throw new InvalidArgumentException('El código del producto solo puede contener letras, números, guiones y guiones bajos.');
            }
            $category = strtolower(admin_text($input, 'category', 40));
            if (!in_array($category, ['snacks', 'bebidas', 'chucherias', 'combos', 'otros'], true)) {
                throw new InvalidArgumentException('La categoría del producto no es válida.');
            }
            $subcategory = admin_text($input, 'subcategory', 60, false);
            $description = admin_text($input, 'description', 2000, false);
            $imageUrl = admin_text($input, 'imageUrl', 500, false);
            if ($imageUrl !== '' && (!filter_var($imageUrl, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($imageUrl, PHP_URL_SCHEME)), ['http', 'https'], true))) {
                throw new InvalidArgumentException('La URL de imagen no es válida.');
            }
            $price = admin_money($input, 'price', 0.01, 100000);
            $stock = admin_int($input, 'stock', 0, 1000000);
            $threshold = admin_int($input, 'threshold', 0, 1000000);
            mysqli_begin_transaction($conexion);
            if ($id > 0) {
                $stmt = mysqli_prepare(
                    $conexion,
                    'UPDATE snacks SET codigo=?, nombre=?, categoria=?, subcategoria=?, precio=?,
                     descripcion=?, imagen_url=?, stock=?, stock_minimo=? WHERE id=?'
                );
                mysqli_stmt_bind_param($stmt, 'ssssdssiii', $code, $name, $category, $subcategory, $price, $description, $imageUrl, $stock, $threshold, $id);
                mysqli_stmt_execute($stmt);
                if (mysqli_stmt_affected_rows($stmt) < 0) {
                    throw new RuntimeException('No se pudo actualizar el producto.');
                }
                mysqli_stmt_close($stmt);
            } else {
                $stmt = mysqli_prepare(
                    $conexion,
                    'INSERT INTO snacks (codigo, nombre, categoria, subcategoria, precio, descripcion,
                     imagen_url, stock, stock_minimo, activo)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
                );
                mysqli_stmt_bind_param($stmt, 'ssssdssii', $code, $name, $category, $subcategory, $price, $description, $imageUrl, $stock, $threshold);
                mysqli_stmt_execute($stmt);
                $id = (int) mysqli_insert_id($conexion);
                mysqli_stmt_close($stmt);
            }
            admin_audit($conexion, $adminId, 'guardar', 'snack', (string) $id, ['nombre' => $name]);
            mysqli_commit($conexion);
            admin_json_response(200, ['ok' => true, 'message' => 'Producto guardado.']);
        }

        case 'delete_snack': {
            $id = admin_int($input, 'id', 1, PHP_INT_MAX);
            mysqli_begin_transaction($conexion);
            $stmt = mysqli_prepare($conexion, 'SELECT nombre FROM snacks WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$product) {
                throw new InvalidArgumentException('El producto ya no existe.');
            }
            $stmt = mysqli_prepare($conexion, 'SELECT COUNT(*) AS total FROM info_pedidos_snaks WHERE snack_id=?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $hasOrders = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] > 0;
            mysqli_stmt_close($stmt);
            if ($hasOrders) {
                $stmt = mysqli_prepare($conexion, 'UPDATE snacks SET activo=0 WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'i', $id);
                mysqli_stmt_execute($stmt);
                $message = 'El producto tiene historial de pedidos y se desactivó.';
            } else {
                $stmt = mysqli_prepare($conexion, 'DELETE FROM snacks WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'i', $id);
                mysqli_stmt_execute($stmt);
                $message = 'Producto eliminado.';
            }
            mysqli_stmt_close($stmt);
            admin_audit($conexion, $adminId, 'eliminar_o_desactivar', 'snack', (string) $id, ['nombre' => $product['nombre']]);
            mysqli_commit($conexion);
            admin_json_response(200, ['ok' => true, 'message' => $message]);
        }

        case 'set_snack_status': {
            $id = admin_int($input, 'id', 1, PHP_INT_MAX);
            $active = filter_var($input['active'] ?? null, FILTER_VALIDATE_INT);
            if ($active !== 0 && $active !== 1) {
                throw new InvalidArgumentException('El estado del producto no es válido.');
            }
            $existsStmt = mysqli_prepare($conexion, 'SELECT id FROM snacks WHERE id=?');
            mysqli_stmt_bind_param($existsStmt, 'i', $id);
            mysqli_stmt_execute($existsStmt);
            $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($existsStmt)) !== null;
            mysqli_stmt_close($existsStmt);
            if (!$exists) {
                throw new InvalidArgumentException('El producto ya no existe.');
            }
            $stmt = mysqli_prepare($conexion, 'UPDATE snacks SET activo=? WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'ii', $active, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $actionName = $active === 1 ? 'reactivar' : 'desactivar';
            admin_audit($conexion, $adminId, $actionName, 'snack', (string) $id, []);
            admin_json_response(200, ['ok' => true, 'message' => $active === 1 ? 'Producto reactivado.' : 'Producto desactivado.']);
        }

        case 'adjust_stock': {
            $id = admin_int($input, 'id', 1, PHP_INT_MAX);
            $delta = admin_int($input, 'delta', -1000000, 1000000);
            if ($delta === 0) {
                throw new InvalidArgumentException('Indica un ajuste de stock distinto de cero.');
            }
            $stmt = mysqli_prepare($conexion, 'UPDATE snacks SET stock=stock+? WHERE id=? AND stock+? >= 0');
            mysqli_stmt_bind_param($stmt, 'iii', $delta, $id, $delta);
            mysqli_stmt_execute($stmt);
            $updated = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($updated !== 1) {
                throw new InvalidArgumentException('El ajuste dejaría el inventario en un valor negativo.');
            }
            admin_audit($conexion, $adminId, 'ajustar_stock', 'snack', (string) $id, ['delta' => $delta]);
            admin_json_response(200, ['ok' => true, 'message' => 'Stock actualizado.']);
        }

        case 'save_promotion': {
            $id = admin_optional_id($input, 'id');
            $name = admin_text($input, 'name', 120);
            $code = strtoupper(admin_text($input, 'code', 40));
            if (preg_match('/^[A-Z0-9_-]+$/', $code) !== 1) {
                throw new InvalidArgumentException('El código promocional solo puede contener letras, números y guiones.');
            }
            $kind = admin_text($input, 'kind', 30);
            $type = ['Descuento (%)' => 'porcentaje', 'Precio especial' => 'precio_fijo'][$kind] ?? null;
            if ($type === null) {
                throw new InvalidArgumentException('El tipo de promoción no es válido.');
            }
            $value = admin_money($input, 'discount', $type === 'porcentaje' ? 0.01 : 0.01, $type === 'porcentaje' ? 100 : 100000);
            $starts = admin_text($input, 'starts', 10);
            $ends = admin_text($input, 'ends', 10);
            $startDate = DateTimeImmutable::createFromFormat('Y-m-d', $starts);
            $endDate = DateTimeImmutable::createFromFormat('Y-m-d', $ends);
            if (!$startDate || !$endDate || $startDate->format('Y-m-d') !== $starts || $endDate->format('Y-m-d') !== $ends || $ends < $starts) {
                throw new InvalidArgumentException('El periodo de la promoción no es válido.');
            }
            $statusText = admin_text($input, 'status', 20);
            $status = ['Activa' => 'activa', 'Pausada' => 'pausada'][$statusText] ?? null;
            if ($status === null) {
                throw new InvalidArgumentException('El estado de la promoción no es válido.');
            }
            if ($id > 0) {
                $stmt = mysqli_prepare($conexion, 'UPDATE promociones SET nombre=?, codigo=?, tipo=?, valor=?, fecha_inicio=?, fecha_fin=?, estado=? WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'sssdsssi', $name, $code, $type, $value, $starts, $ends, $status, $id);
            } else {
                $stmt = mysqli_prepare($conexion, 'INSERT INTO promociones (nombre, codigo, tipo, valor, fecha_inicio, fecha_fin, estado) VALUES (?, ?, ?, ?, ?, ?, ?)');
                mysqli_stmt_bind_param($stmt, 'sssdsss', $name, $code, $type, $value, $starts, $ends, $status);
            }
            mysqli_stmt_execute($stmt);
            if ($id === 0) {
                $id = (int) mysqli_insert_id($conexion);
            }
            mysqli_stmt_close($stmt);
            admin_audit($conexion, $adminId, 'guardar', 'promocion', (string) $id, ['codigo' => $code]);
            admin_json_response(200, ['ok' => true, 'message' => 'Promoción guardada.']);
        }

        case 'delete_promotion': {
            $id = admin_int($input, 'id', 1, PHP_INT_MAX);
            $stmt = mysqli_prepare($conexion, 'DELETE FROM promociones WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $deleted = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($deleted !== 1) {
                throw new InvalidArgumentException('La promoción ya no existe.');
            }
            admin_audit($conexion, $adminId, 'eliminar', 'promocion', (string) $id, []);
            admin_json_response(200, ['ok' => true, 'message' => 'Promoción eliminada.']);
        }

        case 'save_user': {
            $id = admin_optional_id($input, 'id');
            $isNewUser = $id === 0;
            $firstName = admin_text($input, 'firstName', 100);
            $lastName = admin_text($input, 'lastName', 100);
            $email = mb_strtolower(admin_text($input, 'email', 150), 'UTF-8');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('El correo no es válido.');
            }
            $birthDate = admin_text($input, 'birthDate', 10);
            $parsedBirthDate = DateTimeImmutable::createFromFormat('Y-m-d', $birthDate);
            if (!$parsedBirthDate || $parsedBirthDate->format('Y-m-d') !== $birthDate || $birthDate > date('Y-m-d') || $birthDate < '1900-01-01') {
                throw new InvalidArgumentException('La fecha de nacimiento no es válida.');
            }
            $roleText = admin_text($input, 'role', 20);
            $role = ['Admin' => 'admin', 'Usuario' => 'usuario'][$roleText] ?? null;
            if ($role === null) {
                throw new InvalidArgumentException('El rol de la cuenta no es válido.');
            }
            $statusText = admin_text($input, 'status', 20);
            $active = $statusText === 'Activo' ? 1 : ($statusText === 'Desactivado' ? 0 : null);
            if ($active === null) {
                throw new InvalidArgumentException('El estado de la cuenta no es válido.');
            }
            if ($id > 0) {
                $stmt = mysqli_prepare($conexion, 'SELECT rol, activo FROM usuarios WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'i', $id);
                mysqli_stmt_execute($stmt);
                $current = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);
                if (!$current) {
                    throw new InvalidArgumentException('La cuenta ya no existe.');
                }
                if ($id === $adminId && ($role !== 'admin' || $active !== 1)) {
                    throw new InvalidArgumentException('No puedes quitarte tus propios permisos ni desactivar tu cuenta.');
                }
                if ($current['rol'] === 'admin' && ($role !== 'admin' || $active !== 1)) {
                    $admins = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) AS total FROM usuarios WHERE rol='admin' AND activo=1"));
                    if ((int) $admins['total'] <= 1) {
                        throw new InvalidArgumentException('Debe permanecer al menos una cuenta administradora activa.');
                    }
                }
                $stmt = mysqli_prepare($conexion, 'UPDATE usuarios SET nombre=?, apellido=?, email=?, fecha_nacimiento=?, rol=?, activo=? WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'sssssii', $firstName, $lastName, $email, $birthDate, $role, $active, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } else {
                $cedula = strtoupper(admin_text($input, 'cedula', 30));
                $password = admin_text($input, 'password', 200);
                if (mb_strlen($password, 'UTF-8') < 10) {
                    throw new InvalidArgumentException('La contraseña inicial debe tener al menos 10 caracteres.');
                }
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare(
                    $conexion,
                    'INSERT INTO usuarios (nombre, apellido, cedula, fecha_nacimiento, email, password, rol, activo)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                mysqli_stmt_bind_param($stmt, 'sssssssi', $firstName, $lastName, $cedula, $birthDate, $email, $passwordHash, $role, $active);
                mysqli_stmt_execute($stmt);
                $id = (int) mysqli_insert_id($conexion);
                mysqli_stmt_close($stmt);
            }
            admin_audit($conexion, $adminId, $isNewUser ? 'crear' : 'editar', 'usuario', (string) $id, ['email' => $email, 'rol' => $role, 'activo' => $active]);
            admin_json_response(200, ['ok' => true, 'message' => 'Cuenta guardada. La cédula no se modifica en las cuentas existentes.']);
        }

        case 'set_user_status': {
            $id = admin_int($input, 'id', 1, PHP_INT_MAX);
            $statusText = admin_text($input, 'status', 20);
            $active = $statusText === 'Activo' ? 1 : ($statusText === 'Desactivado' ? 0 : null);
            if ($active === null) {
                throw new InvalidArgumentException('El estado de la cuenta no es válido.');
            }
            if ($id === $adminId && $active === 0) {
                throw new InvalidArgumentException('No puedes desactivar tu propia cuenta.');
            }
            $stmt = mysqli_prepare($conexion, 'SELECT rol FROM usuarios WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$user) {
                throw new InvalidArgumentException('La cuenta ya no existe.');
            }
            if ($user['rol'] === 'admin' && $active === 0) {
                $admins = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) AS total FROM usuarios WHERE rol='admin' AND activo=1"));
                if ((int) $admins['total'] <= 1) {
                    throw new InvalidArgumentException('Debe permanecer al menos una cuenta administradora activa.');
                }
            }
            $stmt = mysqli_prepare($conexion, 'UPDATE usuarios SET activo=? WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'ii', $active, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            admin_audit($conexion, $adminId, $active ? 'activar' : 'desactivar', 'usuario', (string) $id, []);
            admin_json_response(200, ['ok' => true, 'message' => $active ? 'Cuenta activada.' : 'Cuenta desactivada; se conservó su historial.']);
        }

        case 'review_age': {
            $userId = admin_int($input, 'id', 1, PHP_INT_MAX);
            $status = admin_text($input, 'status', 20);
            if (!in_array($status, ['verificada', 'rechazada'], true)) {
                throw new InvalidArgumentException('El resultado de la verificación no es válido.');
            }
            $note = admin_text($input, 'note', 500, false);
            $stmt = mysqli_prepare($conexion, 'SELECT id FROM usuarios WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'i', $userId);
            mysqli_stmt_execute($stmt);
            $exists = mysqli_stmt_get_result($stmt)->num_rows === 1;
            mysqli_stmt_close($stmt);
            if (!$exists) {
                throw new InvalidArgumentException('La cuenta ya no existe.');
            }
            $stmt = mysqli_prepare(
                $conexion,
                'INSERT INTO verificaciones_edad (usuario_id, estado, nota_admin, revisado_por)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE estado=VALUES(estado), nota_admin=VALUES(nota_admin), revisado_por=VALUES(revisado_por)'
            );
            mysqli_stmt_bind_param($stmt, 'issi', $userId, $status, $note, $adminId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            admin_audit($conexion, $adminId, 'revisar', 'verificacion_edad', (string) $userId, ['estado' => $status]);
            admin_json_response(200, ['ok' => true, 'message' => 'Verificación de edad actualizada.']);
        }

        case 'review_chat': {
            $sessionHash = admin_text($input, 'sessionHash', 64);
            if (preg_match('/^[a-f0-9]{64}$/', $sessionHash) !== 1) {
                throw new InvalidArgumentException('La conversación seleccionada no es válida.');
            }
            $reviewed = 'revisada';
            $stmt = mysqli_prepare($conexion, 'UPDATE chatbot_sessions SET estado=? WHERE session_hash=?');
            mysqli_stmt_bind_param($stmt, 'ss', $reviewed, $sessionHash);
            mysqli_stmt_execute($stmt);
            $updated = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($updated < 0) {
                throw new InvalidArgumentException('No se pudo actualizar la conversación.');
            }
            admin_audit($conexion, $adminId, 'revisar', 'chatbot', substr($sessionHash, 0, 12), []);
            admin_json_response(200, ['ok' => true, 'message' => 'Conversación marcada como revisada.']);
        }

        case 'save_settings': {
            $threshold = admin_int($input, 'defaultStockThreshold', 0, 1000000);
            $maintenance = !empty($input['maintenanceMode']) ? '1' : '0';
            foreach ([
                'default_stock_threshold' => (string) $threshold,
                'maintenance_mode' => $maintenance,
            ] as $key => $value) {
                $stmt = mysqli_prepare(
                    $conexion,
                    'INSERT INTO admin_settings (clave, valor, actualizado_por) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE valor=VALUES(valor), actualizado_por=VALUES(actualizado_por)'
                );
                mysqli_stmt_bind_param($stmt, 'ssi', $key, $value, $adminId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            admin_audit($conexion, $adminId, 'guardar', 'ajustes', 'global', [
                'default_stock_threshold' => $threshold,
                'maintenance_mode' => $maintenance === '1',
            ]);
            admin_json_response(200, ['ok' => true, 'message' => 'Ajustes guardados.']);
        }

        case 'test_gateway': {
            require_once 'paypal_helpers.php';
            $config = cineplex_paypal_config();
            if (empty($config['server_api'])) {
                admin_json_response(200, [
                    'ok' => true,
                    'message' => 'PayPal está configurado en modo cliente Sandbox (sin client_secret para API de servidor).',
                ]);
            }
            cineplex_paypal_access_token($config);
            admin_json_response(200, ['ok' => true, 'message' => 'PayPal respondió correctamente.']);
        }

        default:
            admin_json_response(400, ['ok' => false, 'message' => 'La acción solicitada no es compatible.']);
    }
} catch (InvalidArgumentException $e) {
    if (isset($conexion) && mysqli_thread_id($conexion)) {
        @mysqli_rollback($conexion);
    }
    admin_json_response(422, ['ok' => false, 'message' => $e->getMessage()]);
} catch (mysqli_sql_exception $e) {
    @mysqli_rollback($conexion);
    if ((int) $e->getCode() === 1062) {
        admin_json_response(409, ['ok' => false, 'message' => 'Ya existe un registro con ese nombre o código.']);
    }
    error_log('CinePleX admin database operation failed: ' . $e->getMessage());
    admin_json_response(500, ['ok' => false, 'message' => 'No se pudo guardar el cambio. Revisa que no afecte ventas o boletos existentes.']);
} catch (Throwable $e) {
    @mysqli_rollback($conexion);
    error_log('CinePleX admin API failed: ' . $e->getMessage());
    admin_json_response(500, ['ok' => false, 'message' => 'Ocurrió un error al procesar la acción administrativa.']);
}
