<?php
require_once 'auth_helpers.php';
auth_start_session();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['loggedIn' => false, 'user' => null]);
    exit;
}

echo json_encode([
    'loggedIn' => true,
    'user' => [
        'id'               => (int) $_SESSION['usuario_id'],
        'nombre'           => $_SESSION['usuario_nombre'] ?? '',
        'apellido'         => $_SESSION['usuario_apellido'] ?? '',
        'cedula'           => $_SESSION['usuario_cedula'] ?? '',
        'fecha_nacimiento' => $_SESSION['usuario_fecha_nacimiento'] ?? '',
        'email'            => $_SESSION['usuario_email'] ?? '',
    ],
]);
