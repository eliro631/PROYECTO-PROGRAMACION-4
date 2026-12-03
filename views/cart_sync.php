<?php
require_once 'auth_helpers.php';
auth_start_session();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function cineplex_cart_response(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function cineplex_cart_session_hash(): string
{
    if (empty($_SESSION['cineplex_cart_tracking_hash']) || !is_string($_SESSION['cineplex_cart_tracking_hash'])) {
        $_SESSION['cineplex_cart_tracking_hash'] = hash('sha256', random_bytes(32));
    }

    return $_SESSION['cineplex_cart_tracking_hash'];
}

if (empty($_SESSION['cineplex_cart_csrf']) || !is_string($_SESSION['cineplex_cart_csrf'])) {
    $_SESSION['cineplex_cart_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    cineplex_cart_session_hash();
    cineplex_cart_response(200, [
        'ok' => true,
        'csrfToken' => $_SESSION['cineplex_cart_csrf'],
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    cineplex_cart_response(405, ['ok' => false, 'message' => 'Método no permitido.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$expectedToken = $_SESSION['cineplex_cart_csrf'];
if (!is_string($csrfToken) || !hash_equals($expectedToken, $csrfToken)) {
    cineplex_cart_response(403, ['ok' => false, 'message' => 'La sesión del carrito venció. Actualiza la página e inténtalo nuevamente.']);
}

$rawInput = file_get_contents('php://input');
if (!is_string($rawInput) || strlen($rawInput) > 16384) {
    cineplex_cart_response(413, ['ok' => false, 'message' => 'El carrito supera el tamaño permitido.']);
}
$input = json_decode($rawInput, true);
if (!is_array($input) || !isset($input['items']) || !is_array($input['items']) || count($input['items']) > 100) {
    cineplex_cart_response(422, ['ok' => false, 'message' => 'El contenido del carrito no es válido.']);
}

$quantities = [];
foreach ($input['items'] as $item) {
    if (!is_array($item)) {
        cineplex_cart_response(422, ['ok' => false, 'message' => 'Hay un producto inválido en el carrito.']);
    }
    $productId = filter_var($item['productId'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
    if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1 || $quantity > 1000) {
        cineplex_cart_response(422, ['ok' => false, 'message' => 'La cantidad de un producto del carrito no es válida.']);
    }
    $quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
    if ($quantities[$productId] > 1000) {
        cineplex_cart_response(422, ['ok' => false, 'message' => 'La cantidad de un producto supera el máximo permitido.']);
    }
}

require_once 'conexion.php';
$sessionHash = cineplex_cart_session_hash();
$transactionStarted = false;

try {
    $productCheck = mysqli_prepare($conexion, 'SELECT id FROM snacks WHERE id=? AND activo=1 LIMIT 1');
    foreach (array_keys($quantities) as $productId) {
        mysqli_stmt_bind_param($productCheck, 'i', $productId);
        mysqli_stmt_execute($productCheck);
        if (mysqli_stmt_get_result($productCheck)->num_rows !== 1) {
            mysqli_stmt_close($productCheck);
            cineplex_cart_response(422, ['ok' => false, 'message' => 'Un producto del carrito ya no está disponible.']);
        }
    }
    mysqli_stmt_close($productCheck);

    $userId = isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null;
    if ($userId !== null) {
        $userCheck = mysqli_prepare($conexion, 'SELECT id FROM usuarios WHERE id=? AND activo=1 LIMIT 1');
        mysqli_stmt_bind_param($userCheck, 'i', $userId);
        mysqli_stmt_execute($userCheck);
        $hasActiveUser = mysqli_stmt_get_result($userCheck)->num_rows === 1;
        mysqli_stmt_close($userCheck);
        if (!$hasActiveUser) {
            $userId = null;
        }
    }

    mysqli_begin_transaction($conexion);
    $transactionStarted = true;
    mysqli_query($conexion, 'DELETE FROM active_carts WHERE expires_at<=CURRENT_TIMESTAMP');

    if ($quantities === []) {
        $deleteCart = mysqli_prepare($conexion, 'DELETE FROM active_carts WHERE session_hash=?');
        mysqli_stmt_bind_param($deleteCart, 's', $sessionHash);
        mysqli_stmt_execute($deleteCart);
        mysqli_stmt_close($deleteCart);
        mysqli_commit($conexion);
        cineplex_cart_response(200, ['ok' => true, 'trackedItems' => 0]);
    }

    if ($userId === null) {
        $cartStmt = mysqli_prepare(
            $conexion,
            'INSERT INTO active_carts (session_hash, usuario_id, expires_at)
             VALUES (?, NULL, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE))
             ON DUPLICATE KEY UPDATE usuario_id=NULL, expires_at=VALUES(expires_at)'
        );
        mysqli_stmt_bind_param($cartStmt, 's', $sessionHash);
    } else {
        $cartStmt = mysqli_prepare(
            $conexion,
            'INSERT INTO active_carts (session_hash, usuario_id, expires_at)
             VALUES (?, ?, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE))
             ON DUPLICATE KEY UPDATE usuario_id=VALUES(usuario_id), expires_at=VALUES(expires_at)'
        );
        mysqli_stmt_bind_param($cartStmt, 'si', $sessionHash, $userId);
    }
    mysqli_stmt_execute($cartStmt);
    mysqli_stmt_close($cartStmt);

    $deleteItems = mysqli_prepare($conexion, 'DELETE FROM active_cart_items WHERE session_hash=?');
    mysqli_stmt_bind_param($deleteItems, 's', $sessionHash);
    mysqli_stmt_execute($deleteItems);
    mysqli_stmt_close($deleteItems);

    $insertItem = mysqli_prepare(
        $conexion,
        'INSERT INTO active_cart_items (session_hash, snack_id, cantidad) VALUES (?, ?, ?)'
    );
    foreach ($quantities as $productId => $quantity) {
        mysqli_stmt_bind_param($insertItem, 'sii', $sessionHash, $productId, $quantity);
        mysqli_stmt_execute($insertItem);
    }
    mysqli_stmt_close($insertItem);
    mysqli_commit($conexion);

    cineplex_cart_response(200, [
        'ok' => true,
        'trackedItems' => array_sum($quantities),
        'expiresInSeconds' => 900,
    ]);
} catch (mysqli_sql_exception $e) {
    if ($transactionStarted) {
        mysqli_rollback($conexion);
    }
    error_log('CinePleX active cart synchronization failed: ' . $e->getMessage());
    cineplex_cart_response(500, ['ok' => false, 'message' => 'No se pudo sincronizar el carrito con el inventario.']);
}
