<?php
require_once 'conexion.php';
require_once 'admin_helpers.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

try {
    if (cineplex_maintenance_mode_enabled($conexion)) {
        http_response_code(503);
        echo json_encode([
            'ok' => false,
            'message' => 'CinePleX está temporalmente en mantenimiento. Inténtalo más tarde.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $moviesResult = mysqli_query(
        $conexion,
        "                SELECT p.slug, p.nombre, p.genero, p.duracion, p.clasificacion, p.sinopsis, p.imagen_url,
                p.trailer_id, p.precio_normal, p.precio_vip, p.precio_4d,
                CASE WHEN p.estado = 'activa' AND c.estado = 'activa'
                     THEN 'activa' ELSE 'inactiva' END AS estado
         FROM peliculas p LEFT JOIN cartelera c ON c.pelicula_slug = p.slug ORDER BY p.nombre"
    );
    $movies = mysqli_fetch_all($moviesResult, MYSQLI_ASSOC);

    $showsResult = mysqli_query(
        $conexion,
        "SELECT f.id, f.pelicula_slug, DATE_FORMAT(f.fecha, '%Y-%m-%d') AS fecha,
                TIME_FORMAT(f.hora, '%H:%i') AS hora, f.tipo, f.sala, s.id AS sala_id,
                CASE f.tipo WHEN 'normal' THEN p.precio_normal WHEN 'vip' THEN p.precio_vip
                     ELSE p.precio_4d END AS precio
         FROM funciones f JOIN peliculas p ON p.slug = f.pelicula_slug
         JOIN salas s ON s.nombre = f.sala
         JOIN cartelera c ON c.pelicula_slug = p.slug AND c.estado = 'activa'
         WHERE f.estado = 'activa' AND p.estado = 'activa' AND f.fecha >= CURDATE()
         ORDER BY f.fecha, f.hora"
    );
    $shows = mysqli_fetch_all($showsResult, MYSQLI_ASSOC);

    $roomSeatsResult = mysqli_query(
        $conexion,
        'SELECT sala_id, codigo, estado FROM asientos_sala
         ORDER BY sala_id, LEFT(codigo, 1), CAST(SUBSTRING(codigo, 2) AS UNSIGNED)'
    );
    $seatsByRoom = [];
    foreach (mysqli_fetch_all($roomSeatsResult, MYSQLI_ASSOC) as $seat) {
        $seatsByRoom[(int) $seat['sala_id']][] = [
            'id' => $seat['codigo'],
            'status' => $seat['estado'],
        ];
    }
    foreach ($shows as &$show) {
        $show['seats'] = $seatsByRoom[(int) $show['sala_id']] ?? [];
        unset($show['sala_id']);
    }
    unset($show);

    $snacksResult = mysqli_query(
        $conexion,
        'SELECT id, codigo, nombre, categoria, subcategoria, precio, descripcion, imagen_url
         FROM snacks WHERE activo = 1 ORDER BY categoria, nombre'
    );
    $snacks = mysqli_fetch_all($snacksResult, MYSQLI_ASSOC);
    $bookedResult = mysqli_query(
        $conexion,
        "SELECT b.funcion_id, b.asiento FROM boletos b
         JOIN info_pedidos_peliculas ipp ON ipp.id = b.pedido_pelicula_id
         JOIN pedidos pe ON pe.id = ipp.pedido_id
         WHERE b.estado = 'activo' AND pe.estado IN ('demo', 'pagado')"
    );
    $bookedSeats = mysqli_fetch_all($bookedResult, MYSQLI_ASSOC);

    echo json_encode(
        ['ok' => true, 'peliculas' => $movies, 'funciones' => $shows, 'snacks' => $snacks, 'butacas_ocupadas' => $bookedSeats],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (Throwable $e) {
    error_log('CinePleX catalog query failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo cargar el catálogo.']);
}
