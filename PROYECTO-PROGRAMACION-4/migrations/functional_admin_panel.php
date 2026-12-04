<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../views/conexion.php';

$columnExists = static function (string $table, string $column) use ($conexion): bool {
    $stmt = $conexion->prepare(
        'SELECT COUNT(*) AS total FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $exists = (int) $stmt->get_result()->fetch_assoc()['total'] > 0;
    $stmt->close();
    return $exists;
};

if (!$columnExists('usuarios', 'activo')) {
    mysqli_query($conexion, 'ALTER TABLE usuarios ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER rol');
}
if (!$columnExists('usuarios', 'created_at')) {
    mysqli_query($conexion, 'ALTER TABLE usuarios ADD COLUMN created_at TIMESTAMP NULL DEFAULT NULL');
    if ($columnExists('usuarios', 'fecha_registro')) {
        mysqli_query($conexion, 'UPDATE usuarios SET created_at = COALESCE(fecha_registro, CURRENT_TIMESTAMP)');
    } else {
        mysqli_query($conexion, 'UPDATE usuarios SET created_at = CURRENT_TIMESTAMP WHERE created_at IS NULL');
    }
    mysqli_query($conexion, 'ALTER TABLE usuarios MODIFY COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
}
if (!$columnExists('snacks', 'stock')) {
    mysqli_query($conexion, 'ALTER TABLE snacks ADD COLUMN stock INT UNSIGNED NOT NULL DEFAULT 100 AFTER imagen_url');
}
if (!$columnExists('snacks', 'stock_minimo')) {
    mysqli_query($conexion, 'ALTER TABLE snacks ADD COLUMN stock_minimo INT UNSIGNED NOT NULL DEFAULT 5 AFTER stock');
}

mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS salas (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      nombre VARCHAR(100) NOT NULL,
      tipo ENUM('normal', 'vip', '4d') NOT NULL DEFAULT 'normal',
      filas TINYINT UNSIGNED NOT NULL DEFAULT 4,
      asientos_por_fila TINYINT UNSIGNED NOT NULL DEFAULT 10,
      estado ENUM('activa', 'inactiva', 'mantenimiento') NOT NULL DEFAULT 'activa',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_salas_nombre (nombre)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS asientos_sala (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      sala_id INT UNSIGNED NOT NULL,
      codigo VARCHAR(10) NOT NULL,
      estado ENUM('disponible', 'mantenimiento', 'deshabilitado') NOT NULL DEFAULT 'disponible',
      UNIQUE KEY uq_asiento_sala_codigo (sala_id, codigo),
      CONSTRAINT fk_asiento_sala_sala FOREIGN KEY (sala_id)
        REFERENCES salas(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$rooms = mysqli_query($conexion, 'SELECT DISTINCT sala FROM funciones ORDER BY sala');
$insertRoom = $conexion->prepare(
    'INSERT IGNORE INTO salas (nombre, tipo, filas, asientos_por_fila, estado) VALUES (?, ?, 4, 10, \'activa\')'
);
$insertSeat = $conexion->prepare(
    'INSERT IGNORE INTO asientos_sala (sala_id, codigo) VALUES (?, ?)'
);
while ($row = mysqli_fetch_assoc($rooms)) {
    $roomName = trim((string) $row['sala']);
    if ($roomName === '') {
        continue;
    }

    $normalizedName = mb_strtolower($roomName, 'UTF-8');
    $roomType = str_contains($normalizedName, '4d')
        ? '4d'
        : (str_contains($normalizedName, 'vip') ? 'vip' : 'normal');
    $insertRoom->bind_param('ss', $roomName, $roomType);
    $insertRoom->execute();

    $roomIdStmt = $conexion->prepare('SELECT id FROM salas WHERE nombre = ? LIMIT 1');
    $roomIdStmt->bind_param('s', $roomName);
    $roomIdStmt->execute();
    $roomId = (int) $roomIdStmt->get_result()->fetch_assoc()['id'];
    $roomIdStmt->close();

    foreach (range('A', 'D') as $rowLetter) {
        foreach (range(1, 10) as $seatNumber) {
            $seatCode = $rowLetter . $seatNumber;
            $insertSeat->bind_param('is', $roomId, $seatCode);
            $insertSeat->execute();
        }
    }
}
$insertRoom->close();
$insertSeat->close();

$indexResult = mysqli_query(
    $conexion,
    "SELECT COUNT(*) AS total FROM information_schema.statistics
     WHERE table_schema = DATABASE() AND table_name = 'boletos'
       AND index_name = 'uq_boleto_asiento' AND non_unique = 0"
);
$functionIndexResult = mysqli_query(
    $conexion,
    "SELECT COUNT(*) AS total FROM information_schema.statistics
     WHERE table_schema = DATABASE() AND table_name = 'boletos'
       AND index_name = 'idx_boletos_funcion'"
);
if ((int) mysqli_fetch_assoc($functionIndexResult)['total'] === 0) {
    mysqli_query($conexion, 'ALTER TABLE boletos ADD KEY idx_boletos_funcion (funcion_id)');
}
if ((int) mysqli_fetch_assoc($indexResult)['total'] > 0) {
    mysqli_query($conexion, 'ALTER TABLE boletos DROP INDEX uq_boleto_asiento');
}
$seatIndexResult = mysqli_query(
    $conexion,
    "SELECT COUNT(*) AS total FROM information_schema.statistics
     WHERE table_schema = DATABASE() AND table_name = 'boletos'
       AND index_name = 'idx_boleto_asiento_estado'"
);
if ((int) mysqli_fetch_assoc($seatIndexResult)['total'] === 0) {
    mysqli_query($conexion, 'ALTER TABLE boletos ADD KEY idx_boleto_asiento_estado (funcion_id, asiento, estado)');
}

mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS promociones (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      nombre VARCHAR(120) NOT NULL,
      codigo VARCHAR(40) NOT NULL,
      tipo ENUM('porcentaje', 'precio_fijo') NOT NULL DEFAULT 'porcentaje',
      valor DECIMAL(10,2) NOT NULL,
      fecha_inicio DATE NOT NULL,
      fecha_fin DATE NOT NULL,
      estado ENUM('activa', 'pausada') NOT NULL DEFAULT 'activa',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_promociones_codigo (codigo),
      KEY idx_promociones_estado_fechas (estado, fecha_inicio, fecha_fin)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS admin_audit_log (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      admin_id INT NULL,
      accion VARCHAR(80) NOT NULL,
      entidad VARCHAR(60) NOT NULL,
      entidad_id VARCHAR(80) NOT NULL DEFAULT '',
      detalles TEXT NOT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      KEY idx_admin_audit_fecha (created_at),
      KEY idx_admin_audit_admin (admin_id, created_at),
      CONSTRAINT fk_admin_audit_admin FOREIGN KEY (admin_id)
        REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS admin_settings (
      clave VARCHAR(80) PRIMARY KEY,
      valor TEXT NOT NULL,
      actualizado_por INT NULL,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      CONSTRAINT fk_admin_settings_admin FOREIGN KEY (actualizado_por)
        REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS verificaciones_edad (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      usuario_id INT NOT NULL,
      estado ENUM('pendiente', 'verificada', 'rechazada') NOT NULL DEFAULT 'pendiente',
      nota_admin VARCHAR(500) NOT NULL DEFAULT '',
      revisado_por INT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_verificacion_edad_usuario (usuario_id),
      CONSTRAINT fk_verificacion_edad_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE CASCADE,
      CONSTRAINT fk_verificacion_edad_admin FOREIGN KEY (revisado_por)
        REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS chatbot_sessions (
      session_hash CHAR(64) PRIMARY KEY,
      usuario_id INT NULL,
      estado ENUM('abierta', 'revisada') NOT NULL DEFAULT 'abierta',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      KEY idx_chatbot_sesion_usuario (usuario_id),
      CONSTRAINT fk_chatbot_sesion_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS chatbot_messages (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      session_hash CHAR(64) NOT NULL,
      usuario_id INT NULL,
      role ENUM('user', 'assistant') NOT NULL,
      message TEXT NOT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      KEY idx_chatbot_session_fecha (session_hash, created_at),
      CONSTRAINT fk_chatbot_mensaje_sesion FOREIGN KEY (session_hash)
        REFERENCES chatbot_sessions(session_hash) ON DELETE CASCADE,
      CONSTRAINT fk_chatbot_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS active_carts (
      session_hash CHAR(64) PRIMARY KEY,
      usuario_id INT NULL,
      expires_at DATETIME NOT NULL,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      KEY idx_active_carts_expires (expires_at),
      CONSTRAINT fk_active_carts_user FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS active_cart_items (
      session_hash CHAR(64) NOT NULL,
      snack_id INT UNSIGNED NOT NULL,
      cantidad INT UNSIGNED NOT NULL,
      PRIMARY KEY (session_hash, snack_id),
      KEY idx_active_cart_items_snack (snack_id),
      CONSTRAINT fk_active_cart_items_cart FOREIGN KEY (session_hash)
        REFERENCES active_carts(session_hash) ON DELETE CASCADE,
      CONSTRAINT fk_active_cart_items_snack FOREIGN KEY (snack_id)
        REFERENCES snacks(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

mysqli_query(
    $conexion,
    "INSERT IGNORE INTO admin_settings (clave, valor) VALUES
      ('currency', 'USD'),
      ('default_stock_threshold', '5'),
      ('maintenance_mode', '0')"
);

echo "Functional administration schema is ready.\n";
