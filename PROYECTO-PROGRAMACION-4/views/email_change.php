<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'conexion.php';
require_once 'smtp_mailer.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function email_change_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    email_change_response(405, ['ok' => false, 'message' => 'Método no permitido.']);
}
if (empty($_SESSION['usuario_id'])) {
    email_change_response(401, ['ok' => false, 'message' => 'Inicia sesión para cambiar tu correo.']);
}

$input = json_decode(file_get_contents('php://input'), true);
$action = is_array($input) && is_string($input['action'] ?? null) ? $input['action'] : '';
$userId = (int) $_SESSION['usuario_id'];

if ($action === 'request') {
    $emailValue = $input['email'] ?? '';
    $email = is_string($emailValue) ? mb_strtolower(trim($emailValue), 'UTF-8') : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 150) {
        email_change_response(400, ['ok' => false, 'message' => 'Ingresa una dirección de correo válida.']);
    }

    $stmt = mysqli_prepare($conexion, 'SELECT email FROM usuarios WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$user) {
        auth_clear_session();
        email_change_response(401, ['ok' => false, 'message' => 'La sesión ya no es válida. Inicia sesión nuevamente.']);
    }
    if (mb_strtolower($user['email'], 'UTF-8') === $email) {
        email_change_response(400, ['ok' => false, 'message' => 'Ese ya es el correo asociado a tu cuenta.']);
    }

    $stmt = mysqli_prepare($conexion, 'SELECT id FROM usuarios WHERE email = ? AND id <> ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'si', $email, $userId);
    mysqli_stmt_execute($stmt);
    $existingUser = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($existingUser) {
        email_change_response(409, ['ok' => false, 'message' => 'Ese correo ya está asociado a otra cuenta.']);
    }

    $lastSentAt = (int) ($_SESSION['email_change_last_sent_at'] ?? 0);
    $waitSeconds = 60 - (time() - $lastSentAt);
    if ($lastSentAt > 0 && $waitSeconds > 0) {
        email_change_response(429, [
            'ok' => false,
            'wait_seconds' => $waitSeconds,
            'message' => "Espera {$waitSeconds} segundos antes de solicitar otro código."
        ]);
    }

    $code = (string) random_int(100000, 999999);
    try {
        cineplex_send_email_change_code($email, $code);
    } catch (Throwable $error) {
        error_log('CinePleX email change message failed: ' . $error->getMessage());
        email_change_response(503, ['ok' => false, 'message' => 'No se pudo enviar el código. Inténtalo más tarde.']);
    }

    $_SESSION['email_change_challenge'] = [
        'user_id' => $userId,
        'email' => $email,
        'code_hash' => hash('sha256', $code),
        'expires_at' => time() + 600,
        'attempts' => 0,
    ];
    $_SESSION['email_change_last_sent_at'] = time();
    email_change_response(200, [
        'ok' => true,
        'message' => 'Enviamos un código de verificación a la nueva dirección. Vence en 10 minutos.'
    ]);
}

if ($action === 'verify') {
    $codeValue = $input['code'] ?? '';
    $code = is_string($codeValue) ? trim($codeValue) : '';
    if (!preg_match('/^\d{6}$/', $code)) {
        email_change_response(400, ['ok' => false, 'message' => 'Ingresa el código de 6 dígitos recibido por correo.']);
    }

    $challenge = $_SESSION['email_change_challenge'] ?? null;
    if (!is_array($challenge) || (int) ($challenge['user_id'] ?? 0) !== $userId) {
        email_change_response(400, ['ok' => false, 'message' => 'Solicita un código para continuar.']);
    }
    if ((int) ($challenge['expires_at'] ?? 0) < time()) {
        unset($_SESSION['email_change_challenge']);
        email_change_response(400, ['ok' => false, 'message' => 'El código venció. Solicita uno nuevo.']);
    }

    $attempts = (int) ($challenge['attempts'] ?? 0);
    if ($attempts >= 5) {
        email_change_response(429, ['ok' => false, 'message' => 'Superaste los intentos permitidos. Solicita otro código.']);
    }
    $expectedHash = $challenge['code_hash'] ?? '';
    if (!is_string($expectedHash) || !hash_equals($expectedHash, hash('sha256', $code))) {
        $challenge['attempts'] = $attempts + 1;
        $_SESSION['email_change_challenge'] = $challenge;
        email_change_response(400, ['ok' => false, 'message' => 'El código no coincide. Revísalo e inténtalo nuevamente.']);
    }

    $email = $challenge['email'] ?? '';
    if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        unset($_SESSION['email_change_challenge']);
        email_change_response(400, ['ok' => false, 'message' => 'La solicitud de cambio ya no es válida.']);
    }

    mysqli_begin_transaction($conexion);
    try {
        $stmt = mysqli_prepare($conexion, 'SELECT id FROM usuarios WHERE email = ? AND id <> ? LIMIT 1 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'si', $email, $userId);
        mysqli_stmt_execute($stmt);
        $existingUser = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if ($existingUser) {
            mysqli_rollback($conexion);
            email_change_response(409, ['ok' => false, 'message' => 'Ese correo ya está asociado a otra cuenta.']);
        }

        $stmt = mysqli_prepare($conexion, 'UPDATE usuarios SET email = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $email, $userId);
        mysqli_stmt_execute($stmt);
        $updatedRows = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        if ($updatedRows !== 1) {
            throw new RuntimeException('No se actualizó el correo del usuario.');
        }
        mysqli_commit($conexion);
    } catch (Throwable $error) {
        mysqli_rollback($conexion);
        if ($error instanceof mysqli_sql_exception && (int) $error->getCode() === 1062) {
            email_change_response(409, ['ok' => false, 'message' => 'Ese correo ya está asociado a otra cuenta.']);
        }
        error_log('CinePleX account email update failed: ' . $error->getMessage());
        email_change_response(500, ['ok' => false, 'message' => 'No se pudo actualizar el correo. Inténtalo nuevamente.']);
    }

    session_regenerate_id(true);
    $_SESSION['usuario_email'] = $email;
    if (!empty($_COOKIE['cineplex_remember_email'])) {
        setcookie('cineplex_remember_email', $email, time() + 60 * 60 * 24 * 30, '/');
    }
    unset($_SESSION['email_change_challenge'], $_SESSION['email_change_last_sent_at']);
    email_change_response(200, ['ok' => true, 'message' => 'Correo actualizado.']);
}

email_change_response(400, ['ok' => false, 'message' => 'Acción de cambio de correo no válida.']);
