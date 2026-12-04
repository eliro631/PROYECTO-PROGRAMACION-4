<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'conexion.php';
require_once 'smtp_mailer.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function recovery_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    recovery_response(405, ['ok' => false, 'message' => 'Método no permitido.']);
}

$input = json_decode(file_get_contents('php://input'), true);
$action = is_array($input) ? ($input['action'] ?? '') : '';

if ($action === 'request') {
    unset($_SESSION['password_reset_user_id'], $_SESSION['password_reset_expires']);
    $emailValue = $input['email'] ?? '';
    $email = is_string($emailValue) ? mb_strtolower(trim($emailValue), 'UTF-8') : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        recovery_response(400, ['ok' => false, 'message' => 'Ingresa un correo válido.']);
    }

    $stmt = mysqli_prepare($conexion, 'SELECT id, email FROM usuarios WHERE email = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$user) {
        recovery_response(200, ['ok' => true, 'message' => 'Si el correo está registrado, recibirás un código.']);
    }

    $stmt = mysqli_prepare(
        $conexion,
        'SELECT vence_en, intentos, (vence_en > NOW()) AS vigente
         FROM password_reset_codes WHERE usuario_id = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 'i', $user['id']);
    mysqli_stmt_execute($stmt);
    $challenge = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($challenge && (int) $challenge['vigente'] === 1) {
        recovery_response(200, ['ok' => true, 'message' => 'Ya enviamos un código. Revisa tu correo.']);
    }

    try {
        $code = (string) random_int(100000, 999999);
        cineplex_send_recovery_email($user['email'], $code);
        $codeHash = hash('sha256', $code);
        $userId = (int) $user['id'];
        $stmt = mysqli_prepare(
            $conexion,
            'INSERT INTO password_reset_codes (usuario_id, codigo_hash, vence_en, intentos, verificado_en)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 MINUTE), 0, NULL)
             ON DUPLICATE KEY UPDATE codigo_hash = VALUES(codigo_hash),
               vence_en = VALUES(vence_en), intentos = 0, verificado_en = NULL'
        );
        mysqli_stmt_bind_param($stmt, 'is', $userId, $codeHash);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        recovery_response(200, ['ok' => true, 'message' => 'Código enviado. Vence en 1 minuto.']);
    } catch (Throwable $e) {
        error_log('CinePleX password recovery email failed: ' . $e->getMessage());
        recovery_response(503, ['ok' => false, 'message' => 'No se pudo enviar el código. Inténtalo más tarde.']);
    }
}

if ($action === 'verify') {
    $emailValue = $input['email'] ?? '';
    $codeValue = $input['code'] ?? '';
    $email = is_string($emailValue) ? mb_strtolower(trim($emailValue), 'UTF-8') : '';
    $code = is_string($codeValue) ? trim($codeValue) : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $code)) {
        recovery_response(400, ['ok' => false, 'message' => 'Correo o código inválido.']);
    }

    $stmt = mysqli_prepare(
        $conexion,
        'SELECT u.id, r.codigo_hash, r.vence_en, r.intentos
         FROM usuarios u JOIN password_reset_codes r ON r.usuario_id = u.id
         WHERE u.email = ? AND r.vence_en > NOW() LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $challenge = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$challenge) {
        recovery_response(400, ['ok' => false, 'message' => 'El código venció. Solicita uno nuevo.']);
    }
    if ((int) $challenge['intentos'] >= 5) {
        recovery_response(429, ['ok' => false, 'message' => 'Demasiados intentos. Solicita otro código.']);
    }

    $candidateHash = hash('sha256', $code);
    if (!hash_equals($challenge['codigo_hash'], $candidateHash)) {
        $userId = (int) $challenge['id'];
        $stmt = mysqli_prepare($conexion, 'UPDATE password_reset_codes SET intentos = intentos + 1 WHERE usuario_id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        recovery_response(400, ['ok' => false, 'message' => 'Código incorrecto. Verifícalo e inténtalo otra vez.']);
    }

    $userId = (int) $challenge['id'];
    $stmt = mysqli_prepare($conexion, 'UPDATE password_reset_codes SET verificado_en = NOW() WHERE usuario_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['password_reset_user_id'] = $userId;
    $_SESSION['password_reset_expires'] = time() + 600;
    recovery_response(200, ['ok' => true, 'message' => 'Código confirmado. Ya puedes cambiar tu contraseña.']);
}

if ($action === 'reset') {
    $userId = (int) ($_SESSION['password_reset_user_id'] ?? 0);
    $expires = (int) ($_SESSION['password_reset_expires'] ?? 0);
    $password = $input['password'] ?? '';
    $confirmation = $input['confirmation'] ?? '';
    if (!$userId || $expires < time()) {
        unset($_SESSION['password_reset_user_id'], $_SESSION['password_reset_expires']);
        recovery_response(401, ['ok' => false, 'message' => 'Verifica de nuevo el código para continuar.']);
    }
    if (!is_string($password) || strlen($password) < 6 || $password !== $confirmation) {
        recovery_response(400, ['ok' => false, 'message' => 'Las contraseñas deben coincidir y tener al menos 6 caracteres.']);
    }

    $stmt = mysqli_prepare(
        $conexion,
        'SELECT usuario_id FROM password_reset_codes
         WHERE usuario_id = ? AND verificado_en >= DATE_SUB(NOW(), INTERVAL 10 MINUTE) LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $verified = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$verified) {
        recovery_response(401, ['ok' => false, 'message' => 'El código venció. Solicita uno nuevo.']);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    mysqli_begin_transaction($conexion);
    try {
        $stmt = mysqli_prepare($conexion, 'UPDATE usuarios SET password = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $passwordHash, $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conexion, 'DELETE FROM password_reset_codes WHERE usuario_id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        mysqli_commit($conexion);
    } catch (Throwable $e) {
        mysqli_rollback($conexion);
        error_log('CinePleX password reset failed: ' . $e->getMessage());
        recovery_response(500, ['ok' => false, 'message' => 'No se pudo cambiar la contraseña. Inténtalo otra vez.']);
    }

    unset($_SESSION['password_reset_user_id'], $_SESSION['password_reset_expires']);
    recovery_response(200, ['ok' => true, 'message' => 'Contraseña actualizada. Ya puedes iniciar sesión.']);
}

recovery_response(400, ['ok' => false, 'message' => 'Acción de recuperación no válida.']);
