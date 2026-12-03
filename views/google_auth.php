<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'google_oauth_helpers.php';

if (!empty($_SESSION['usuario_id'])) {
    header('Location: perfil.html');
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    $googleConfig = cineplex_google_oauth_config();
    $state = bin2hex(random_bytes(32));
    $codeVerifier = cineplex_google_base64url(random_bytes(64));
    $codeChallenge = cineplex_google_base64url(hash('sha256', $codeVerifier, true));

    $_SESSION['cineplex_google_oauth'] = [
        'state' => $state,
        'code_verifier' => $codeVerifier,
        'started_at' => time(),
    ];

    $authorizationUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $googleConfig['client_id'],
        'redirect_uri' => $googleConfig['redirect_uri'],
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'code_challenge' => $codeChallenge,
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ], '', '&', PHP_QUERY_RFC3986);

    header('Location: ' . $authorizationUrl);
    exit;
} catch (Throwable $e) {
    error_log('CinePleX Google OAuth start failed: ' . $e->getMessage());
    $_SESSION['google_auth_flash'] = [
        'type' => 'error',
        'message' => 'El acceso con Google no está configurado. Revisa la configuración OAuth de CinePleX.',
    ];
    header('Location: login.php');
    exit;
}
