<?php
$host = getenv('CINEPLEX_DB_HOST') ?: '127.0.0.1';
$user = getenv('CINEPLEX_DB_USER') ?: 'cineplex_app';
$pass = getenv('CINEPLEX_DB_PASSWORD') ?: '';
$db   = getenv('CINEPLEX_DB_NAME') ?: 'cineplex';
$port = (int) (getenv('CINEPLEX_DB_PORT') ?: 3306);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = mysqli_connect($host, $user, $pass, $db, $port);
    mysqli_set_charset($conexion, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('CinePleX database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('No se pudo conectar con la base de datos.');
}
