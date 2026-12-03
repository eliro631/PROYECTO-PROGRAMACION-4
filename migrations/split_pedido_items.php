<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../views/conexion.php';

$tableExists = static function (mysqli $connection, string $table): bool {
    $escapedTable = mysqli_real_escape_string($connection, $table);
    $result = mysqli_query(
        $connection,
        "SELECT COUNT(*) AS total FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = '{$escapedTable}'"
    );
    return (int) mysqli_fetch_assoc($result)['total'] > 0;
};

if (!$tableExists($conexion, 'pedido_items')) {
    if ($tableExists($conexion, 'info_pedidos_peliculas') && $tableExists($conexion, 'info_pedidos_snaks')) {
        echo "Order details are already split.\n";
        exit;
    }

    throw new RuntimeException('The legacy pedido_items table is missing; no migration was applied.');
}

$columnResult = mysqli_query(
    $conexion,
    "SELECT COUNT(*) AS total FROM information_schema.columns
     WHERE table_schema = DATABASE() AND table_name = 'boletos'
       AND column_name = 'pedido_pelicula_id'"
);
if ((int) mysqli_fetch_assoc($columnResult)['total'] > 0) {
    throw new RuntimeException('A partial migration was detected. Review the boleto table before continuing.');
}

$invalidResult = mysqli_query(
    $conexion,
    "SELECT
       SUM(pi.tipo = 'entrada' AND (pi.pelicula_slug IS NULL OR pi.funcion_id IS NULL
           OR p.slug IS NULL OR f.id IS NULL)) AS entradas_invalidas,
       SUM(pi.tipo = 'snack' AND (pi.snack_id IS NULL OR s.id IS NULL)) AS snacks_invalidos,
       SUM(pi.tipo NOT IN ('entrada', 'snack')) AS tipos_invalidos
     FROM pedido_items pi
     LEFT JOIN peliculas p ON p.slug = pi.pelicula_slug
     LEFT JOIN funciones f ON f.id = pi.funcion_id
     LEFT JOIN snacks s ON s.id = pi.snack_id"
);
$invalidRows = mysqli_fetch_assoc($invalidResult);
$invalidTicketsResult = mysqli_query(
    $conexion,
    "SELECT COUNT(*) AS total
     FROM boletos b
     LEFT JOIN pedido_items pi ON pi.id = b.pedido_item_id
     WHERE pi.id IS NULL OR pi.tipo <> 'entrada'"
);
$invalidTicketCount = (int) mysqli_fetch_assoc($invalidTicketsResult)['total'];
if ((int) $invalidRows['entradas_invalidas'] > 0
    || (int) $invalidRows['snacks_invalidos'] > 0
    || (int) $invalidRows['tipos_invalidos'] > 0
    || $invalidTicketCount > 0) {
    throw new RuntimeException('Some legacy order details cannot be mapped safely; no rows were removed.');
}

mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS info_pedidos_peliculas (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      pedido_id INT UNSIGNED NOT NULL,
      pelicula_slug VARCHAR(80) NOT NULL,
      nombre_pelicula VARCHAR(180) NOT NULL,
      funcion_id INT UNSIGNED NOT NULL,
      fecha_funcion DATE NOT NULL,
      hora_funcion TIME NOT NULL,
      tipo_funcion ENUM('normal', 'vip', '4d') NOT NULL,
      sala VARCHAR(100) NOT NULL,
      imagen_url VARCHAR(500) NOT NULL DEFAULT '',
      cantidad INT UNSIGNED NOT NULL,
      precio_unitario DECIMAL(10,2) NOT NULL,
      total DECIMAL(10,2) NOT NULL,
      CONSTRAINT fk_info_pedidos_peliculas_pedido FOREIGN KEY (pedido_id)
        REFERENCES pedidos(id) ON DELETE CASCADE,
      CONSTRAINT fk_info_pedidos_peliculas_pelicula FOREIGN KEY (pelicula_slug)
        REFERENCES peliculas(slug) ON DELETE RESTRICT,
      CONSTRAINT fk_info_pedidos_peliculas_funcion FOREIGN KEY (funcion_id)
        REFERENCES funciones(id) ON DELETE RESTRICT,
      KEY idx_info_pedidos_peliculas_pedido (pedido_id),
      KEY idx_info_pedidos_peliculas_funcion (funcion_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS info_pedidos_snaks (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      pedido_id INT UNSIGNED NOT NULL,
      snack_id INT UNSIGNED NOT NULL,
      nombre_snack VARCHAR(180) NOT NULL,
      cantidad INT UNSIGNED NOT NULL,
      precio_unitario DECIMAL(10,2) NOT NULL,
      total DECIMAL(10,2) NOT NULL,
      CONSTRAINT fk_info_pedidos_snaks_pedido FOREIGN KEY (pedido_id)
        REFERENCES pedidos(id) ON DELETE CASCADE,
      CONSTRAINT fk_info_pedidos_snaks_snack FOREIGN KEY (snack_id)
        REFERENCES snacks(id) ON DELETE RESTRICT,
      KEY idx_info_pedidos_snaks_pedido (pedido_id),
      KEY idx_info_pedidos_snaks_snack (snack_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$targetCountsResult = mysqli_query(
    $conexion,
    "SELECT
       (SELECT COUNT(*) FROM info_pedidos_peliculas) AS peliculas,
       (SELECT COUNT(*) FROM info_pedidos_snaks) AS snacks"
);
$targetCounts = mysqli_fetch_assoc($targetCountsResult);
if ((int) $targetCounts['peliculas'] !== 0 || (int) $targetCounts['snacks'] !== 0) {
    throw new RuntimeException('The new detail tables are not empty; no legacy rows were copied.');
}

$legacyCountsResult = mysqli_query(
    $conexion,
    "SELECT
       SUM(tipo = 'entrada') AS peliculas,
       SUM(tipo = 'snack') AS snacks
     FROM pedido_items"
);
$legacyCounts = mysqli_fetch_assoc($legacyCountsResult);
$movieCount = (int) $legacyCounts['peliculas'];
$snackCount = (int) $legacyCounts['snacks'];

mysqli_begin_transaction($conexion);
mysqli_query(
    $conexion,
    "INSERT INTO info_pedidos_peliculas
      (id, pedido_id, pelicula_slug, nombre_pelicula, funcion_id, fecha_funcion,
       hora_funcion, tipo_funcion, sala, imagen_url, cantidad, precio_unitario, total)
     SELECT pi.id, pi.pedido_id, pi.pelicula_slug, p.nombre, pi.funcion_id, f.fecha,
            f.hora, f.tipo, f.sala, p.imagen_url, pi.cantidad, pi.precio_unitario, pi.total
     FROM pedido_items pi
     JOIN peliculas p ON p.slug = pi.pelicula_slug
     JOIN funciones f ON f.id = pi.funcion_id
     WHERE pi.tipo = 'entrada'"
);
mysqli_query(
    $conexion,
    "INSERT INTO info_pedidos_snaks
      (id, pedido_id, snack_id, nombre_snack, cantidad, precio_unitario, total)
     SELECT pi.id, pi.pedido_id, pi.snack_id, pi.nombre, pi.cantidad, pi.precio_unitario, pi.total
     FROM pedido_items pi
     JOIN snacks s ON s.id = pi.snack_id
     WHERE pi.tipo = 'snack'"
);

$copiedCountsResult = mysqli_query(
    $conexion,
    "SELECT
       (SELECT COUNT(*) FROM info_pedidos_peliculas) AS peliculas,
       (SELECT COUNT(*) FROM info_pedidos_snaks) AS snacks"
);
$copiedCounts = mysqli_fetch_assoc($copiedCountsResult);
if ((int) $copiedCounts['peliculas'] !== $movieCount || (int) $copiedCounts['snacks'] !== $snackCount) {
    mysqli_rollback($conexion);
    throw new RuntimeException('Migrated row counts do not match; the legacy details table was preserved.');
}
mysqli_commit($conexion);

mysqli_query(
    $conexion,
    "ALTER TABLE boletos
       DROP FOREIGN KEY fk_boletos_item,
       ADD COLUMN pedido_pelicula_id INT UNSIGNED NULL AFTER id,
       ADD COLUMN pdf_url VARCHAR(255) NOT NULL DEFAULT '' AFTER estado"
);
mysqli_query(
    $conexion,
    "UPDATE boletos b
     JOIN pedido_items pi ON pi.id = b.pedido_item_id AND pi.tipo = 'entrada'
     JOIN info_pedidos_peliculas ipp ON ipp.id = pi.id
     JOIN pedidos pe ON pe.id = ipp.pedido_id
     SET b.pedido_pelicula_id = ipp.id,
         b.pdf_url = CONCAT('pedido_pdf.php?codigo=', pe.codigo)"
);

$unlinkedTicketsResult = mysqli_query(
    $conexion,
    'SELECT COUNT(*) AS total FROM boletos WHERE pedido_pelicula_id IS NULL'
);
if ((int) mysqli_fetch_assoc($unlinkedTicketsResult)['total'] > 0) {
    throw new RuntimeException('Some tickets were not linked to the new movie details; pedido_items was preserved.');
}

mysqli_query(
    $conexion,
    "ALTER TABLE boletos
       MODIFY COLUMN pedido_pelicula_id INT UNSIGNED NOT NULL,
       DROP COLUMN pedido_item_id,
       ADD KEY idx_boletos_pedido_pelicula (pedido_pelicula_id),
       ADD CONSTRAINT fk_boletos_pelicula FOREIGN KEY (pedido_pelicula_id)
         REFERENCES info_pedidos_peliculas(id) ON DELETE CASCADE"
);
mysqli_query($conexion, 'DROP TABLE pedido_items');

printf(
    "Migration complete: %d movie details, %d snack details, %d tickets linked.\n",
    $movieCount,
    $snackCount,
    (int) mysqli_fetch_assoc(mysqli_query($conexion, 'SELECT COUNT(*) AS total FROM boletos'))['total']
);
