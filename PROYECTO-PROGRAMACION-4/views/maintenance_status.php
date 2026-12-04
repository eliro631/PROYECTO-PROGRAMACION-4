<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'admin_helpers.php';
require_once 'conexion.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    $maintenanceEnabled = cineplex_maintenance_mode_enabled($conexion);
    $isActiveAdmin = false;
    if (!empty($_SESSION['usuario_id'])) {
        $userId = (int) $_SESSION['usuario_id'];
        $stmt = mysqli_prepare($conexion, "SELECT rol, activo FROM usuarios WHERE id=? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        $isActiveAdmin = $user !== null
            && $user['rol'] === 'admin'
            && (int) $user['activo'] === 1;
    }

    echo json_encode([
        'ok' => true,
        'maintenance' => $maintenanceEnabled,
        'admin' => $isActiveAdmin,
    ]);
} catch (Throwable $e) {
    error_log('CinePleX maintenance status query failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo consultar el estado del sistema.']);
}
