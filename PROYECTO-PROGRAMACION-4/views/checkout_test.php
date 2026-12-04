<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'checkout_helpers.php';
require_once 'admin_helpers.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function cineplex_test_checkout_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!cineplex_is_local_test_request()) {
    cineplex_test_checkout_response(403, [
        'ok' => false,
        'message' => 'La compra de prueba solo está disponible desde CinePleX en esta computadora.',
    ]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    cineplex_test_checkout_response(405, ['ok' => false, 'message' => 'Método no permitido.']);
}
if (empty($_SESSION['usuario_id'])) {
    cineplex_test_checkout_response(401, ['ok' => false, 'message' => 'Inicia sesión antes de completar la compra.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$sessionToken = $_SESSION['cineplex_paypal_csrf'] ?? '';
if (!is_string($csrfToken) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    cineplex_test_checkout_response(403, [
        'ok' => false,
        'message' => 'La sesión de pago venció. Recarga la página e inténtalo nuevamente.',
    ]);
}

$input = json_decode(file_get_contents('php://input'), true);
$items = is_array($input) ? ($input['items'] ?? null) : null;
if (!is_array($items)) {
    cineplex_test_checkout_response(400, ['ok' => false, 'message' => 'El pedido enviado no es válido.']);
}

try {
    require_once 'conexion.php';
    if (!cineplex_checkout_user_is_active($conexion, (int) $_SESSION['usuario_id'])) {
        cineplex_test_checkout_response(403, ['ok' => false, 'message' => 'Tu cuenta está desactivada. Contacta con administración.']);
    }
    if (cineplex_maintenance_mode_enabled($conexion)) {
        cineplex_test_checkout_response(503, ['ok' => false, 'message' => 'El sistema está en mantenimiento. Inténtalo más tarde.']);
    }
    $preparedOrder = cineplex_checkout_prepare_order($conexion, $items);
    $testReference = 'LOCAL-TEST-' . strtoupper(bin2hex(random_bytes(8)));
    $order = cineplex_checkout_store_paid_order(
        $conexion,
        (int) $_SESSION['usuario_id'],
        $preparedOrder,
        '',
        $testReference,
        'prueba_local'
    );

    cineplex_test_checkout_response(201, ['ok' => true] + $order);
} catch (InvalidArgumentException $e) {
    cineplex_test_checkout_response(400, ['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('CinePleX local test checkout failed: ' . $e->getMessage());
    cineplex_test_checkout_response(500, [
        'ok' => false,
        'message' => 'No se pudo registrar la compra de prueba. Verifica los datos del carrito e inténtalo nuevamente.',
    ]);
}
