<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'checkout_helpers.php';
require_once 'admin_helpers.php';
require_once 'paypal_helpers.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function cineplex_paypal_create_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    cineplex_paypal_create_response(405, ['ok' => false, 'message' => 'Método no permitido.']);
}
if (empty($_SESSION['usuario_id'])) {
    cineplex_paypal_create_response(401, ['ok' => false, 'message' => 'Inicia sesión antes de pagar.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$sessionToken = $_SESSION['cineplex_paypal_csrf'] ?? '';
if (!is_string($csrfToken) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    cineplex_paypal_create_response(403, ['ok' => false, 'message' => 'La sesión de pago venció. Recarga la página e inténtalo nuevamente.']);
}

$input = json_decode(file_get_contents('php://input'), true);
$items = is_array($input) ? ($input['items'] ?? null) : null;
if (!is_array($items)) {
    cineplex_paypal_create_response(400, ['ok' => false, 'message' => 'El pedido enviado no es válido.']);
}

try {
    require_once 'conexion.php';
    if (!cineplex_checkout_user_is_active($conexion, (int) $_SESSION['usuario_id'])) {
        cineplex_paypal_create_response(403, ['ok' => false, 'message' => 'Tu cuenta está desactivada. Contacta con administración.']);
    }
    if (cineplex_maintenance_mode_enabled($conexion)) {
        cineplex_paypal_create_response(503, ['ok' => false, 'message' => 'El sistema está en mantenimiento. Inténtalo más tarde.']);
    }
    $preparedOrder = cineplex_checkout_prepare_order($conexion, $items);
    $paypalConfig = cineplex_paypal_config();

    if (!isset($_SESSION['cineplex_paypal_pending_orders']) || !is_array($_SESSION['cineplex_paypal_pending_orders'])) {
        $_SESSION['cineplex_paypal_pending_orders'] = [];
    }
    foreach ($_SESSION['cineplex_paypal_pending_orders'] as $pendingId => $pendingOrder) {
        if (!is_array($pendingOrder) || (int) ($pendingOrder['expires_at'] ?? 0) < time()) {
            unset($_SESSION['cineplex_paypal_pending_orders'][$pendingId]);
        }
    }

    if (empty($paypalConfig['server_api'])) {
        $pendingToken = 'SB-' . strtoupper(bin2hex(random_bytes(8)));
        $_SESSION['cineplex_paypal_pending_orders'][$pendingToken] = [
            'mode' => 'client',
            'user_id' => (int) $_SESSION['usuario_id'],
            'items' => $items,
            'total_value' => $preparedOrder['total_value'],
            'expires_at' => time() + 900,
        ];

        cineplex_paypal_create_response(201, [
            'ok' => true,
            'mode' => 'client',
            'id' => $pendingToken,
            'subtotal' => $preparedOrder['subtotal'],
            'fee' => $preparedOrder['fee'],
            'total' => $preparedOrder['total'],
            'total_value' => $preparedOrder['total_value'],
        ]);
    }

    $accessToken = cineplex_paypal_access_token($paypalConfig);
    $referenceId = bin2hex(random_bytes(16));
    $paypalOrder = cineplex_paypal_create_remote_order(
        $paypalConfig,
        $accessToken,
        $preparedOrder['total_value'],
        $referenceId,
        bin2hex(random_bytes(16))
    );

    $paypalOrderId = $paypalOrder['id'] ?? null;
    if (!is_string($paypalOrderId) || !preg_match('/^[A-Z0-9-]{10,64}$/D', $paypalOrderId)) {
        throw new RuntimeException('PayPal no devolvió un identificador de pedido válido.');
    }

    $_SESSION['cineplex_paypal_pending_orders'][$paypalOrderId] = [
        'mode' => 'server',
        'user_id' => (int) $_SESSION['usuario_id'],
        'items' => $items,
        'total_value' => $preparedOrder['total_value'],
        'reference_id' => $referenceId,
        'capture_request_id' => bin2hex(random_bytes(16)),
        'expires_at' => time() + 900,
    ];

    cineplex_paypal_create_response(201, [
        'ok' => true,
        'mode' => 'server',
        'id' => $paypalOrderId,
        'subtotal' => $preparedOrder['subtotal'],
        'fee' => $preparedOrder['fee'],
        'total' => $preparedOrder['total'],
        'total_value' => $preparedOrder['total_value'],
    ]);
} catch (InvalidArgumentException $e) {
    cineplex_paypal_create_response(400, ['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('CinePleX PayPal order creation failed: ' . $e->getMessage());
    cineplex_paypal_create_response(
        502,
        ['ok' => false, 'message' => 'No se pudo iniciar el pago con PayPal. Verifica la configuración de Sandbox e inténtalo nuevamente.']
    );
}
