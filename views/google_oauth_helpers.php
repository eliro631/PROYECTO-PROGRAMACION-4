<?php

function cineplex_google_oauth_config(): array
{
    $configPath = dirname(__DIR__) . '/config/api.local.php';
    $config = is_file($configPath) ? require $configPath : [];
    $google = is_array($config) && isset($config['google_oauth']) && is_array($config['google_oauth'])
        ? $config['google_oauth']
        : [];

    $clientId = trim((string) ($google['client_id'] ?? ''));
    $clientSecret = trim((string) ($google['client_secret'] ?? ''));
    $redirectUri = trim((string) ($google['redirect_uri'] ?? ''));

    $clientId = $clientId !== '' ? $clientId : trim((string) (getenv('CINEPLEX_GOOGLE_OAUTH_CLIENT_ID') ?: ''));
    $clientSecret = $clientSecret !== '' ? $clientSecret : trim((string) (getenv('CINEPLEX_GOOGLE_OAUTH_CLIENT_SECRET') ?: ''));
    $redirectUri = $redirectUri !== '' ? $redirectUri : trim((string) (getenv('CINEPLEX_GOOGLE_OAUTH_REDIRECT_URI') ?: ''));

    if ($clientId === '' || $clientSecret === '' || !filter_var($redirectUri, FILTER_VALIDATE_URL)) {
        throw new RuntimeException('Falta configurar Client ID, Client Secret y redirect URI de Google OAuth.');
    }

    return [
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirectUri,
    ];
}

function cineplex_google_base64url(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function cineplex_google_request_json(
    string $url,
    ?array $formData = null,
    ?string $accessToken = null
): array {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('La extensión cURL de PHP no está disponible.');
    }

    $headers = ['Accept: application/json'];
    if ($accessToken !== null) {
        $headers[] = 'Authorization: Bearer ' . $accessToken;
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => $headers,
    ];

    if ($formData !== null) {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $options[CURLOPT_HTTPHEADER] = $headers;
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($formData);
    }

    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('No se pudo iniciar la solicitud a Google.');
    }

    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $failed = $body === false;
    curl_close($curl);

    if ($failed || $status < 200 || $status >= 300 || !is_string($body)) {
        throw new RuntimeException('Google no pudo completar la solicitud OAuth.');
    }

    $result = json_decode($body, true);
    if (!is_array($result)) {
        throw new RuntimeException('Google devolvió una respuesta OAuth inválida.');
    }

    return $result;
}
