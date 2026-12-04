<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../views/conexion.php';

$columnResult = mysqli_query(
    $conexion,
    "SELECT COUNT(*) AS total FROM information_schema.columns
     WHERE table_schema = DATABASE() AND table_name = 'usuarios' AND column_name = 'rol'"
);
if ((int) mysqli_fetch_assoc($columnResult)['total'] === 0) {
    mysqli_query(
        $conexion,
        "ALTER TABLE usuarios
         ADD COLUMN rol ENUM('usuario', 'admin') NOT NULL DEFAULT 'usuario' AFTER password"
    );
}

mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS categoria_estado_reembolso (
      id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      codigo VARCHAR(24) NOT NULL,
      nombre VARCHAR(40) NOT NULL,
      orden TINYINT UNSIGNED NOT NULL,
      UNIQUE KEY uq_categoria_estado_reembolso_codigo (codigo),
      UNIQUE KEY uq_categoria_estado_reembolso_nombre (nombre)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "INSERT IGNORE INTO categoria_estado_reembolso (codigo, nombre, orden) VALUES
      ('en_espera', 'En espera', 1),
      ('en_revision', 'En revision', 2),
      ('cancelado', 'Cancelado', 3),
      ('aceptado', 'Aceptado', 4)"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS solicitudes_reembolso (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      codigo VARCHAR(32) NOT NULL,
      usuario_id INT NOT NULL,
      motivo VARCHAR(40) NOT NULL,
      descripcion VARCHAR(1000) NOT NULL DEFAULT '',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_solicitudes_reembolso_codigo (codigo),
      KEY idx_solicitudes_reembolso_usuario_fecha (usuario_id, created_at),
      CONSTRAINT fk_solicitudes_reembolso_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
mysqli_query(
    $conexion,
    "CREATE TABLE IF NOT EXISTS solicitudes_reembolso_boletos (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      solicitud_id INT UNSIGNED NOT NULL,
      boleto_id INT UNSIGNED NOT NULL,
      monto_solicitado DECIMAL(10,2) NOT NULL,
      estado_id TINYINT UNSIGNED NOT NULL,
      revisado_por INT NULL,
      respuesta_admin VARCHAR(500) NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_solicitud_reembolso_boleto (solicitud_id, boleto_id),
      KEY idx_solicitud_reembolso_boleto (boleto_id),
      KEY idx_solicitud_reembolso_estado (estado_id, created_at),
      CONSTRAINT fk_solicitud_reembolso_boleto_solicitud FOREIGN KEY (solicitud_id)
        REFERENCES solicitudes_reembolso(id) ON DELETE CASCADE,
      CONSTRAINT fk_solicitud_reembolso_boleto_boleto FOREIGN KEY (boleto_id)
        REFERENCES boletos(id) ON DELETE RESTRICT,
      CONSTRAINT fk_solicitud_reembolso_boleto_estado FOREIGN KEY (estado_id)
        REFERENCES categoria_estado_reembolso(id) ON DELETE RESTRICT,
      CONSTRAINT fk_solicitud_reembolso_boleto_admin FOREIGN KEY (revisado_por)
        REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

echo "Refund request tables and administrator roles are ready.\n";
