<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'checkout_helpers.php';
require_once 'admin_helpers.php';
require_once 'paypal_helpers.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function checkout_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    checkout_response(405, ['ok' => false, 'message' => 'Método no permitido.']);
}
if (empty($_SESSION['usuario_id'])) {
    checkout_response(401, ['ok' => false, 'message' => 'Inicia sesión antes de pagar.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$sessionToken = $_SESSION['cineplex_paypal_csrf'] ?? '';
if (!is_string($csrfToken) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    checkout_response(403, ['ok' => false, 'message' => 'La sesión de pago venció. Recarga la página e inténtalo nuevamente.']);
}

$input = json_decode(file_get_contents('php://input'), true);
$paypalOrderId = is_array($input) ? ($input['paypal_order_id'] ?? null) : null;
$pendingToken = is_array($input) ? ($input['pending_token'] ?? null) : null;
$clientCaptureId = is_array($input) ? ($input['paypal_capture_id'] ?? null) : null;
$clientStatus = is_array($input) ? ($input['paypal_status'] ?? null) : null;

if (!is_string($paypalOrderId) || !preg_match('/^[A-Z0-9-]{6,64}$/D', $paypalOrderId)) {
    checkout_response(400, ['ok' => false, 'message' => 'El identificador del pago de PayPal no es válido.']);
}

$paypalConfig = null;
try {
    $paypalConfig = cineplex_paypal_config();
} catch (Throwable $e) {
    checkout_response(500, ['ok' => false, 'message' => 'PayPal no está configurado correctamente.']);
}

$isServerApi = !empty($paypalConfig['server_api']);
$pendingKey = ($isServerApi || !is_string($pendingToken) || $pendingToken === '') ? $paypalOrderId : $pendingToken;

$pendingOrders = $_SESSION['cineplex_paypal_pending_orders'] ?? [];
$pendingOrder = is_array($pendingOrders) ? ($pendingOrders[$pendingKey] ?? null) : null;
if (
    !is_array($pendingOrder) ||
    (int) ($pendingOrder['user_id'] ?? 0) !== (int) $_SESSION['usuario_id'] ||
    (int) ($pendingOrder['expires_at'] ?? 0) < time()
) {
    if (is_array($pendingOrders)) {
        unset($_SESSION['cineplex_paypal_pending_orders'][$pendingKey]);
    }
    checkout_response(410, ['ok' => false, 'message' => 'La orden de PayPal venció. Inicia el pago nuevamente.']);
}

$captureId = '';
$paymentCaptured = false;

try {
    require_once 'conexion.php';
    if (!cineplex_checkout_user_is_active($conexion, (int) $_SESSION['usuario_id'])) {
        unset($_SESSION['cineplex_paypal_pending_orders'][$pendingKey]);
        checkout_response(403, ['ok' => false, 'message' => 'Tu cuenta está desactivada. Contacta con administración.']);
    }
    if (cineplex_maintenance_mode_enabled($conexion)) {
        unset($_SESSION['cineplex_paypal_pending_orders'][$pendingKey]);
        checkout_response(503, ['ok' => false, 'message' => 'El sistema está en mantenimiento. Inténtalo más tarde.']);
    }
    $preparedOrder = cineplex_checkout_prepare_order($conexion, $pendingOrder['items'] ?? []);
    if ($preparedOrder['total_value'] !== ($pendingOrder['total_value'] ?? null)) {
        unset($_SESSION['cineplex_paypal_pending_orders'][$pendingKey]);
        checkout_response(409, ['ok' => false, 'message' => 'El precio o la disponibilidad cambió. Inicia el pago nuevamente.']);
    }

    if (!$isServerApi) {
        if (($pendingOrder['mode'] ?? 'client') !== 'client' || strtoupper((string) $clientStatus) !== 'COMPLETED') {
            checkout_response(402, ['ok' => false, 'message' => 'PayPal no confirmó la captura del pago.']);
        }
        $captureId = (is_string($clientCaptureId) && preg_match('/^[A-Z0-9-]{6,64}$/D', $clientCaptureId))
            ? $clientCaptureId
            : $paypalOrderId;

        $order = cineplex_checkout_store_paid_order(
            $conexion,
            (int) $_SESSION['usuario_id'],
            $preparedOrder,
            $paypalOrderId,
            $captureId
        );
        unset($_SESSION['cineplex_paypal_pending_orders'][$pendingKey]);
        checkout_response(201, ['ok' => true] + $order);
    }

    $accessToken = cineplex_paypal_access_token($paypalConfig);
    $capturedOrder = cineplex_paypal_capture_remote_order(
        $paypalConfig,
        $accessToken,
        $paypalOrderId,
        (string) ($pendingOrder['capture_request_id'] ?? '')
    );

    $purchaseUnit = $capturedOrder['purchase_units'][0] ?? null;
    $capture = is_array($purchaseUnit)
        ? ($purchaseUnit['payments']['captures'][0] ?? null)
        : null;
    $captureId = is_array($capture) && is_string($capture['id'] ?? null)
        ? $capture['id']
        : '';
    $paymentCaptured = ($capturedOrder['status'] ?? '') === 'COMPLETED'
        && is_array($capture)
        && ($capture['status'] ?? '') === 'COMPLETED'
        && $captureId !== '';

    if (!$paymentCaptured) {
        checkout_response(402, ['ok' => false, 'message' => 'PayPal no confirmó el pago. No se creó el pedido.']);
    }

    $capturedAmount = $capture['amount'] ?? [];
    $amountMatches = is_array($capturedAmount)
        && ($capturedAmount['currency_code'] ?? '') === 'USD'
        && ($capturedAmount['value'] ?? '') === $preparedOrder['total_value'];
    $referenceMatches = is_array($purchaseUnit)
        && ($purchaseUnit['custom_id'] ?? '') === ($pendingOrder['reference_id'] ?? null);

    if (!$amountMatches || !$referenceMatches) {
        try {
            cineplex_paypal_refund_capture(
                $paypalConfig,
                $accessToken,
                $captureId,
                bin2hex(random_bytes(16))
            );
            unset($_SESSION['cineplex_paypal_pending_orders'][$paypalOrderId]);
            checkout_response(409, [
                'ok' => false,
                'message' => 'El importe no coincidió con el pedido. Se solicitó la devolución automática por PayPal.',
            ]);
        } catch (Throwable $refundError) {
            error_log('CinePleX PayPal refund failed after amount verification.');
            checkout_response(502, [
                'ok' => false,
                'message' => 'PayPal confirmó el pago, pero no se pudo validar el pedido ni solicitar la devolución. Contacta soporte con el código de operación ' . $captureId . '.',
            ]);
        }
    }

    try {
        $order = cineplex_checkout_store_paid_order(
            $conexion,
            (int) $_SESSION['usuario_id'],
            $preparedOrder,
            $paypalOrderId,
            $captureId
        );
    } catch (Throwable $storageError) {
        $refundSucceeded = false;
        try {
            cineplex_paypal_refund_capture(
                $paypalConfig,
                $accessToken,
                $captureId,
                bin2hex(random_bytes(16))
            );
            $refundSucceeded = true;
        } catch (Throwable $refundError) {
            error_log('CinePleX PayPal refund failed after order persistence error.');
        }

        unset($_SESSION['cineplex_paypal_pending_orders'][$paypalOrderId]);
        error_log('CinePleX could not persist a captured PayPal payment: ' . $storageError->getMessage());
        if ($refundSucceeded) {
            checkout_response(500, [
                'ok' => false,
                'message' => 'No se pudo registrar el pedido. Se solicitó la devolución automática por PayPal.',
            ]);
        }
        checkout_response(500, [
            'ok' => false,
            'message' => 'PayPal confirmó el pago, pero no se pudo registrar ni devolver automáticamente. Contacta soporte con el código de operación ' . $captureId . '.',
        ]);
    }

    unset($_SESSION['cineplex_paypal_pending_orders'][$paypalOrderId]);
    checkout_response(201, ['ok' => true] + $order);
} catch (InvalidArgumentException $e) {
    checkout_response(409, ['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('CinePleX PayPal capture failed: ' . $e->getMessage());
    checkout_response(502, ['ok' => false, 'message' => 'No se pudo confirmar el pago con PayPal. No vuelvas a pagar todavía; inténtalo nuevamente o consulta tu cuenta PayPal.']);
}
