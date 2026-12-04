<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'google_oauth_helpers.php';

function cineplex_google_callback_error(string $message): void
{
    $_SESSION['google_auth_flash'] = [
        'type' => 'error',
        'message' => $message,
    ];
    header('Location: login.php');
    exit;
}

$oauthSession = $_SESSION['cineplex_google_oauth'] ?? null;
$returnedState = $_GET['state'] ?? '';
if (
    !is_array($oauthSession) ||
    !is_string($returnedState) ||
    empty($oauthSession['state']) ||
    !hash_equals((string) $oauthSession['state'], $returnedState)
) {
    unset($_SESSION['cineplex_google_oauth']);
    cineplex_google_callback_error('No pudimos confirmar la solicitud de acceso. Inténtalo nuevamente.');
}

unset($_SESSION['cineplex_google_oauth']);

if (isset($_GET['error'])) {
    $message = $_GET['error'] === 'access_denied'
        ? 'Cancelaste el acceso con Google.'
        : 'Google no pudo completar el acceso. Inténtalo nuevamente.';
    cineplex_google_callback_error($message);
}

if (
    time() - (int) ($oauthSession['started_at'] ?? 0) > 600 ||
    !is_string($_GET['code'] ?? null) ||
    trim($_GET['code']) === '' ||
    empty($oauthSession['code_verifier'])
) {
    cineplex_google_callback_error('La solicitud de acceso venció. Inténtalo nuevamente.');
}

try {
    $googleConfig = cineplex_google_oauth_config();
    $tokenResponse = cineplex_google_request_json(
        'https://oauth2.googleapis.com/token',
        [
            'code' => $_GET['code'],
            'client_id' => $googleConfig['client_id'],
            'client_secret' => $googleConfig['client_secret'],
            'redirect_uri' => $googleConfig['redirect_uri'],
            'grant_type' => 'authorization_code',
            'code_verifier' => $oauthSession['code_verifier'],
        ]
    );

    $accessToken = $tokenResponse['access_token'] ?? null;
    if (!is_string($accessToken) || $accessToken === '') {
        throw new RuntimeException('Google no devolvió un token de acceso.');
    }

    $googleUser = cineplex_google_request_json(
        'https://openidconnect.googleapis.com/v1/userinfo',
        null,
        $accessToken
    );

    $email = isset($googleUser['email']) && is_string($googleUser['email'])
        ? mb_strtolower(trim($googleUser['email']), 'UTF-8')
        : '';
    if (
        empty($googleUser['sub']) ||
        ($googleUser['email_verified'] ?? false) !== true ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        throw new RuntimeException('La cuenta de Google no tiene un correo verificado válido.');
    }

    $givenName = trim((string) ($googleUser['given_name'] ?? ''));
    $familyName = trim((string) ($googleUser['family_name'] ?? ''));
    if ($givenName === '' || $familyName === '') {
        $nameParts = preg_split('/\s+/u', trim((string) ($googleUser['name'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($givenName === '' && count($nameParts) > 0) {
            $givenName = array_shift($nameParts);
        }
        if ($familyName === '' && count($nameParts) > 0) {
            $familyName = implode(' ', $nameParts);
        }
    }

    require_once 'conexion.php';
    $stmt = mysqli_prepare(
        $conexion,
        'SELECT id, nombre, apellido, cedula, fecha_nacimiento, email, rol, activo
         FROM usuarios WHERE email = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($usuario) {
        if ((int) ($usuario['activo'] ?? 1) !== 1) {
            $_SESSION['google_auth_flash'] = [
                'type' => 'error',
                'message' => 'Esta cuenta está desactivada. Contacta al equipo de CinePleX.',
            ];
            header('Location: login.php');
            exit;
        }
        auth_set_user_session($usuario);
        $_SESSION['google_auth_flash'] = [
            'type' => 'success',
            'message' => 'Iniciaste sesión de forma segura con Google.',
        ];
        header('Location: login.php');
        exit;
    }

    $_SESSION['google_pending_profile'] = [
        'email' => $email,
        'given_name' => $givenName,
        'family_name' => $familyName,
        'expires_at' => time() + 1800,
        'csrf_token' => bin2hex(random_bytes(32)),
    ];
    header('Location: google_complete_profile.php');
    exit;
} catch (Throwable $e) {
    error_log('CinePleX Google OAuth callback failed: ' . $e->getMessage());
    cineplex_google_callback_error('No pudimos verificar tu cuenta con Google. Inténtalo nuevamente.');
}
