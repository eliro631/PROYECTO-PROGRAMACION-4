<?php

function cineplex_paypal_config(): array
{
    $configPath = dirname(__DIR__) . '/config/api.local.php';
    $config = is_file($configPath) ? require $configPath : [];
    $settings = is_array($config) && isset($config['paypal']) && is_array($config['paypal'])
        ? $config['paypal']
        : [];

    $clientId = trim((string) ($settings['client_id'] ?? ''));
    $clientSecret = trim((string) ($settings['client_secret'] ?? ''));
    $mode = strtolower(trim((string) ($settings['mode'] ?? '')));
    $clientId = $clientId !== '' ? $clientId : trim((string) (getenv('CINEPLEX_PAYPAL_CLIENT_ID') ?: ''));
    $clientSecret = $clientSecret !== '' ? $clientSecret : trim((string) (getenv('CINEPLEX_PAYPAL_CLIENT_SECRET') ?: ''));
    $mode = $mode !== '' ? $mode : strtolower(trim((string) (getenv('CINEPLEX_PAYPAL_MODE') ?: 'sandbox')));

    $hasValidClientId = $clientId !== '' && stripos($clientId, 'PEGA_AQUI') === false;
    $hasValidSecret = $clientSecret !== '' && stripos($clientSecret, 'PEGA_AQUI') === false;
    $isClientSandboxOnly = $hasValidClientId && !$hasValidSecret && $mode === 'sandbox';

    if (
        !$hasValidClientId ||
        (!in_array($mode, ['sandbox', 'live'], true)) ||
        (!$hasValidSecret && !$isClientSandboxOnly)
    ) {
        throw new RuntimeException('PayPal no está configurado correctamente.');
    }

    return [
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'mode' => $mode,
        'server_api' => $hasValidSecret,
        'api_base' => $mode === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com',
    ];
}

function cineplex_paypal_access_token(array $config): string
{
    if (empty($config['server_api'])) {
        throw new RuntimeException('PayPal está configurado en modo cliente Sandbox sin client_secret.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('La extensión cURL de PHP no está disponible.');
    }

    $curl = curl_init($config['api_base'] . '/v1/oauth2/token');
    if ($curl === false) {
        throw new RuntimeException('No se pudo iniciar la autenticación con PayPal.');
    }

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_USERPWD => $config['client_id'] . ':' . $config['client_secret'],
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Accept-Language: en_US',
            'Content-Type: application/x-www-form-urlencoded',
        ],
    ]);

    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $failed = $body === false;
    curl_close($curl);

    if ($failed || $status < 200 || $status >= 300 || !is_string($body)) {
        error_log('CinePleX PayPal token request failed with HTTP ' . $status . '.');
        throw new RuntimeException('No se pudo autenticar con PayPal. Verifica las credenciales.');
    }

    $response = json_decode($body, true);
    $token = is_array($response) ? ($response['access_token'] ?? null) : null;
    if (!is_string($token) || $token === '') {
        throw new RuntimeException('PayPal no devolvió un token de acceso válido.');
    }

    return $token;
}

function cineplex_paypal_api_request(
    array $config,
    string $accessToken,
    string $method,
    string $path,
    ?string $jsonBody = null,
    ?string $requestId = null
): array {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('La extensión cURL de PHP no está disponible.');
    }

    $headers = [
        'Accept: application/json',
        'Authorization: Bearer ' . $accessToken,
    ];
    if ($jsonBody !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    if ($requestId !== null) {
        $headers[] = 'PayPal-Request-Id: ' . $requestId;
    }

    $curl = curl_init($config['api_base'] . $path);
    if ($curl === false) {
        throw new RuntimeException('No se pudo iniciar la solicitud a PayPal.');
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
    ];
    if ($jsonBody !== null) {
        $options[CURLOPT_POSTFIELDS] = $jsonBody;
    }
    curl_setopt_array($curl, $options);

    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $failed = $body === false;
    curl_close($curl);

    if ($failed || $status < 200 || $status >= 300 || !is_string($body)) {
        error_log('CinePleX PayPal API request failed with HTTP ' . $status . '.');
        throw new RuntimeException('PayPal no pudo completar la operación.');
    }

    if (trim($body) === '') {
        return [];
    }

    $response = json_decode($body, true);
    if (!is_array($response)) {
        throw new RuntimeException('PayPal devolvió una respuesta inválida.');
    }

    return $response;
}

function cineplex_paypal_create_remote_order(
    array $config,
    string $accessToken,
    string $amount,
    string $referenceId,
    string $requestId
): array {
    $body = json_encode(
        [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => 'cineplex-order',
                'custom_id' => $referenceId,
                'description' => 'Compra en CinePleX',
                'amount' => [
                    'currency_code' => 'USD',
                    'value' => $amount,
                ],
            ]],
            'application_context' => [
                'brand_name' => 'CinePleX',
                'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'PAY_NOW',
            ],
        ],
        JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );

    return cineplex_paypal_api_request(
        $config,
        $accessToken,
        'POST',
        '/v2/checkout/orders',
        $body,
        $requestId
    );
}

function cineplex_paypal_capture_remote_order(
    array $config,
    string $accessToken,
    string $orderId,
    string $requestId
): array {
    try {
        $capture = cineplex_paypal_api_request(
            $config,
            $accessToken,
            'POST',
            '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture',
            '{}',
            $requestId
        );
        if (($capture['status'] ?? '') === 'COMPLETED') {
            return $capture;
        }
    } catch (RuntimeException $captureError) {
        try {
            $order = cineplex_paypal_api_request(
                $config,
                $accessToken,
                'GET',
                '/v2/checkout/orders/' . rawurlencode($orderId)
            );
            if (($order['status'] ?? '') === 'COMPLETED') {
                return $order;
            }
        } catch (Throwable $orderError) {
            error_log('CinePleX PayPal order status lookup failed after capture.');
        }
        throw $captureError;
    }

    $order = cineplex_paypal_api_request(
        $config,
        $accessToken,
        'GET',
        '/v2/checkout/orders/' . rawurlencode($orderId)
    );
    if (($order['status'] ?? '') === 'COMPLETED') {
        return $order;
    }

    throw new RuntimeException('PayPal no confirmó el pago.');
}

function cineplex_paypal_refund_capture(
    array $config,
    string $accessToken,
    string $captureId,
    string $requestId
): array {
    return cineplex_paypal_api_request(
        $config,
        $accessToken,
        'POST',
        '/v2/payments/captures/' . rawurlencode($captureId) . '/refund',
        '{}',
        $requestId
    );
}
