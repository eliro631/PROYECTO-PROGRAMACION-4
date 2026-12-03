<?php
require_once 'auth_helpers.php';
auth_start_session();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function cineplex_chat_response(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (empty($_SESSION['usuario_id'])) {
    cineplex_chat_response(401, ['ok' => false, 'message' => 'Inicia sesión con una cuenta administradora.']);
}

require_once 'reembolso_helpers.php';
require_once 'conexion.php';
$adminId = (int) $_SESSION['usuario_id'];
if (reembolso_current_role($conexion, $adminId) !== 'admin') {
    cineplex_chat_response(403, ['ok' => false, 'message' => 'El asistente de IA es exclusivo del panel administrativo.']);
}

function cineplex_chat_provider_config(): array
{
    $endpoint = trim((string) (getenv('CINEPLEX_AI_API_URL') ?: 'https://api.groq.com/openai/v1/chat/completions'));
    $apiKey = trim((string) (getenv('CINEPLEX_AI_API_KEY') ?: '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'));
    $model = trim((string) (getenv('CINEPLEX_AI_MODEL') ?: 'openai/gpt-oss-20b'));
    $parts = $endpoint !== '' ? parse_url($endpoint) : false;
    $secureEndpoint = is_array($parts)
        && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
        && !empty($parts['host'])
        && !isset($parts['user'])
        && !isset($parts['pass']);
    $hasAnySetting = $endpoint !== '' || $apiKey !== '' || $model !== '';
    $configured = $endpoint !== '' && $apiKey !== '' && $model !== '' && $secureEndpoint;
    $notice = $configured
        ? ''
        : ($hasAnySetting
            ? 'La configuración del proveedor de IA está incompleta o necesita una URL HTTPS válida.'
            : 'El chat se habilitará al configurar un proveedor de IA compatible.');

    return [
        'endpoint' => $endpoint,
        'apiKey' => $apiKey,
        'model' => $model,
        'configured' => $configured,
        'notice' => $notice,
    ];
}

function cineplex_chat_session_hash(): string
{
    if (empty($_SESSION['cineplex_chat_session']) || !is_string($_SESSION['cineplex_chat_session'])) {
        $_SESSION['cineplex_chat_session'] = hash('sha256', random_bytes(32));
    }

    return $_SESSION['cineplex_chat_session'];
}

function cineplex_chat_messages(mysqli $conexion, string $sessionHash, int $limit): array
{
    $stmt = mysqli_prepare(
        $conexion,
        'SELECT role, message FROM chatbot_messages WHERE session_hash=? ORDER BY id DESC LIMIT ?'
    );
    mysqli_stmt_bind_param($stmt, 'si', $sessionHash, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $messages = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    return array_reverse($messages);
}

function cineplex_chat_save_message(
    mysqli $conexion,
    string $sessionHash,
    ?int $userId,
    string $role,
    string $message
): void {
    if ($userId === null) {
        $stmt = mysqli_prepare(
            $conexion,
            'INSERT INTO chatbot_messages (session_hash, usuario_id, role, message) VALUES (?, NULL, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'sss', $sessionHash, $role, $message);
    } else {
        $stmt = mysqli_prepare(
            $conexion,
            'INSERT INTO chatbot_messages (session_hash, usuario_id, role, message) VALUES (?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'siss', $sessionHash, $userId, $role, $message);
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function cineplex_chat_schedule_context(mysqli $conexion): string
{
    $result = mysqli_query(
        $conexion,
        "SELECT p.nombre, f.fecha, f.hora, f.tipo, f.sala,
                CASE f.tipo WHEN 'normal' THEN p.precio_normal
                     WHEN 'vip' THEN p.precio_vip ELSE p.precio_4d END AS precio
         FROM funciones f
         JOIN peliculas p ON p.slug=f.pelicula_slug
         JOIN cartelera c ON c.pelicula_slug=p.slug
         WHERE f.estado='activa' AND p.estado='activa' AND c.estado='activa'
           AND f.fecha>=CURDATE()
         ORDER BY f.fecha, f.hora LIMIT 30"
    );
    $formats = ['normal' => 'Normal', 'vip' => 'VIP', '4d' => '4D'];
    $lines = [];
    foreach (mysqli_fetch_all($result, MYSQLI_ASSOC) as $screening) {
        $lines[] = sprintf(
            '%s | %s %s | %s | Sala %s | $%s',
            $screening['nombre'],
            $screening['fecha'],
            substr($screening['hora'], 0, 5),
            $formats[$screening['tipo']] ?? $screening['tipo'],
            $screening['sala'],
            number_format((float) $screening['precio'], 2, '.', '')
        );
    }

    return $lines === [] ? 'No hay funciones futuras activas en este momento.' : implode("\n", $lines);
}

function cineplex_chat_inventory_context(mysqli $conexion): string
{
    $result = mysqli_query(
        $conexion,
        "SELECT s.nombre, s.categoria, s.stock, s.stock_minimo, s.activo,
                COUNT(DISTINCT CASE WHEN p.metodo_pago <> 'prueba_local'
                                    THEN p.usuario_id END) AS compradores_reales,
                COUNT(DISTINCT CASE WHEN p.metodo_pago = 'prueba_local'
                                    THEN p.usuario_id END) AS compradores_prueba
         FROM snacks s
         LEFT JOIN info_pedidos_snaks ips ON ips.snack_id = s.id
         LEFT JOIN pedidos p ON p.id = ips.pedido_id AND p.estado = 'pagado'
         GROUP BY s.id, s.nombre, s.categoria, s.stock, s.stock_minimo, s.activo
         ORDER BY s.nombre LIMIT 100"
    );
    $lines = [];
    foreach (mysqli_fetch_all($result, MYSQLI_ASSOC) as $product) {
        $lines[] = sprintf(
            '%s | Categoría: %s | Stock disponible: %d | Mínimo: %d | Estado: %s'
            . ' | Compradores únicos reales (pedidos pagados, pruebas excluidas): %d'
            . ' | Compradores únicos en pedidos de prueba: %d',
            $product['nombre'],
            $product['categoria'],
            (int) $product['stock'],
            (int) $product['stock_minimo'],
            (int) $product['activo'] === 1 ? 'activo' : 'inactivo',
            (int) $product['compradores_reales'],
            (int) $product['compradores_prueba']
        );
    }

    return $lines === [] ? 'No hay productos registrados en el inventario.' : implode("\n", $lines);
}

$provider = cineplex_chat_provider_config();
$sessionHash = cineplex_chat_session_hash();
if (empty($_SESSION['cineplex_chat_csrf']) || !is_string($_SESSION['cineplex_chat_csrf'])) {
    $_SESSION['cineplex_chat_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $messages = cineplex_chat_messages($conexion, $sessionHash, 50);
        cineplex_chat_response(200, [
            'ok' => true,
            'available' => $provider['configured'] && function_exists('curl_init'),
            'notice' => $provider['notice'] ?: (function_exists('curl_init') ? '' : 'El servidor no tiene habilitada la extensión cURL.'),
            'csrfToken' => $_SESSION['cineplex_chat_csrf'],
            'messages' => $messages,
        ]);
    } catch (mysqli_sql_exception $e) {
        error_log('CinePleX chat history lookup failed: ' . $e->getMessage());
        cineplex_chat_response(500, ['ok' => false, 'message' => 'No se pudo cargar el historial del chat.']);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    cineplex_chat_response(405, ['ok' => false, 'message' => 'Método no permitido.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$expectedToken = $_SESSION['cineplex_chat_csrf'];
if (!is_string($csrfToken) || !hash_equals($expectedToken, $csrfToken)) {
    cineplex_chat_response(403, ['ok' => false, 'message' => 'La sesión del chat venció. Actualiza la página e inténtalo nuevamente.']);
}

if (!$provider['configured']) {
    cineplex_chat_response(503, [
        'ok' => false,
        'message' => $provider['notice'],
    ]);
}

if (!function_exists('curl_init')) {
    cineplex_chat_response(503, ['ok' => false, 'message' => 'El servidor no tiene habilitada la extensión cURL.']);
}

$rawInput = file_get_contents('php://input');
if (!is_string($rawInput) || strlen($rawInput) > 8192) {
    cineplex_chat_response(413, ['ok' => false, 'message' => 'El mensaje supera el tamaño permitido.']);
}
$input = json_decode($rawInput, true);
$message = is_array($input) && isset($input['message']) && is_string($input['message'])
    ? trim($input['message'])
    : '';
if ($message === '' || mb_strlen($message, 'UTF-8') > 1500) {
    cineplex_chat_response(422, ['ok' => false, 'message' => 'Escribe un mensaje de hasta 1500 caracteres.']);
}

try {
    $rateLimitStmt = mysqli_prepare(
        $conexion,
        "SELECT COUNT(*) AS total FROM chatbot_messages
         WHERE session_hash=? AND role='user' AND created_at>=DATE_SUB(NOW(), INTERVAL 1 MINUTE)"
    );
    mysqli_stmt_bind_param($rateLimitStmt, 's', $sessionHash);
    mysqli_stmt_execute($rateLimitStmt);
    $recentMessages = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($rateLimitStmt))['total'];
    mysqli_stmt_close($rateLimitStmt);
    if ($recentMessages >= 8) {
        cineplex_chat_response(429, ['ok' => false, 'message' => 'Espera un momento antes de enviar otra consulta.']);
    }

    $userId = isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null;
    if ($userId !== null) {
        $userStmt = mysqli_prepare($conexion, 'SELECT id FROM usuarios WHERE id=? AND activo=1 LIMIT 1');
        mysqli_stmt_bind_param($userStmt, 'i', $userId);
        mysqli_stmt_execute($userStmt);
        $hasActiveUser = mysqli_stmt_get_result($userStmt)->num_rows === 1;
        mysqli_stmt_close($userStmt);
        if (!$hasActiveUser) {
            $userId = null;
        }
    }

    if ($userId === null) {
        $sessionStmt = mysqli_prepare(
            $conexion,
            "INSERT INTO chatbot_sessions (session_hash, usuario_id, estado) VALUES (?, NULL, 'abierta')
             ON DUPLICATE KEY UPDATE estado='abierta', updated_at=CURRENT_TIMESTAMP"
        );
        mysqli_stmt_bind_param($sessionStmt, 's', $sessionHash);
    } else {
        $sessionStmt = mysqli_prepare(
            $conexion,
            "INSERT INTO chatbot_sessions (session_hash, usuario_id, estado) VALUES (?, ?, 'abierta')
             ON DUPLICATE KEY UPDATE usuario_id=VALUES(usuario_id), estado='abierta', updated_at=CURRENT_TIMESTAMP"
        );
        mysqli_stmt_bind_param($sessionStmt, 'si', $sessionHash, $userId);
    }
    mysqli_stmt_execute($sessionStmt);
    mysqli_stmt_close($sessionStmt);
    cineplex_chat_save_message($conexion, $sessionHash, $userId, 'user', $message);

    $history = cineplex_chat_messages($conexion, $sessionHash, 12);
    $systemMessage = 'Eres el asistente virtual de CinePleX para administradores. Responde en español, de forma clara y amable. '
        . 'Ayuda con películas, funciones, inventario y el uso de la plataforma. Para consultas de inventario, '
        . 'usa exclusivamente la lista proporcionada y no inventes existencias; aclara el estado del producto. '
        . 'Para consultas sobre usuarios compradores, usa el conteo de compradores únicos provisto y no lo confundas '
        . 'con la cantidad de unidades; los pedidos de prueba se presentan por separado. Puedes responder conteos '
        . 'agregados sin identificar a nadie; nunca reveles nombres, correos ni IDs. '
        . 'Si una respuesta anterior rechazó una consulta de inventario o conteos agregados, corrígela con los datos actuales. '
        . 'Solo informa datos: no afirmes que puedes cambiar existencias ni realizar acciones administrativas. '
        . 'Nunca solicites ni reveles contraseñas, '
        . 'códigos de acceso, datos de tarjetas ni información privada de cuentas. No afirmes que puedes hacer '
        . 'compras, reembolsos o cambios de cuenta. Usa únicamente esta cartelera para hablar de funciones y precios; '
        . 'si no aparece la información, dilo claramente y dirige a la página de contacto. '
        . 'Responde como texto simple, sin formato Markdown ni asteriscos. '
        . "Cartelera y funciones actuales:\n" . cineplex_chat_schedule_context($conexion)
        . "\n\nInventario actual:\n" . cineplex_chat_inventory_context($conexion);
    $apiMessages = [['role' => 'system', 'content' => $systemMessage]];
    foreach ($history as $historyMessage) {
        $apiMessages[] = [
            'role' => $historyMessage['role'],
            'content' => $historyMessage['message'],
        ];
    }
    $requestBody = json_encode([
        'model' => $provider['model'],
        'messages' => $apiMessages,
        'max_completion_tokens' => 700,
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($requestBody === false) {
        error_log('CinePleX chat request could not be encoded.');
        cineplex_chat_response(500, ['ok' => false, 'message' => 'No se pudo preparar la consulta.']);
    }

    $curl = curl_init($provider['endpoint']);
    if ($curl === false) {
        error_log('CinePleX chat provider client could not be initialized.');
        cineplex_chat_response(503, ['ok' => false, 'message' => 'No se pudo iniciar la conexión con el proveedor de IA.']);
    }
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $provider['apiKey'],
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_POSTFIELDS => $requestBody,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $providerResponse = curl_exec($curl);
    $providerStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $providerError = curl_error($curl);
    curl_close($curl);

    if ($providerResponse === false) {
        error_log('CinePleX AI provider request failed: ' . $providerError);
        cineplex_chat_response(502, ['ok' => false, 'message' => 'No se pudo conectar con el proveedor de IA. Inténtalo más tarde.']);
    }
    if ($providerStatus < 200 || $providerStatus >= 300) {
        $errorPayload = json_decode($providerResponse, true);
        $providerError = is_array($errorPayload) && is_array($errorPayload['error'] ?? null)
            ? $errorPayload['error']
            : [];
        $providerMessage = isset($providerError['message']) && is_string($providerError['message'])
            ? trim($providerError['message'])
            : '';
        if ($providerMessage !== '') {
            $providerMessage = str_replace($provider['apiKey'], '[redacted]', $providerMessage);
            $providerMessage = preg_replace('/\s+/', ' ', $providerMessage) ?? '';
            $providerMessage = mb_substr($providerMessage, 0, 300, 'UTF-8');
        }
        $providerCode = isset($providerError['code']) && is_string($providerError['code'])
            ? ' (' . $providerError['code'] . ')'
            : '';
        error_log(
            'CinePleX AI provider returned HTTP ' . $providerStatus . $providerCode
            . ($providerMessage !== '' ? ': ' . $providerMessage : '.')
        );
        $message = 'Groq rechazó la solicitud (HTTP ' . $providerStatus . ').';
        if ($providerMessage !== '') {
            $message .= ' ' . $providerMessage;
        } else {
            $message .= ' Verifica la API key y el ID del modelo.';
        }
        cineplex_chat_response(502, ['ok' => false, 'message' => $message]);
    }

    $decodedResponse = json_decode($providerResponse, true);
    $assistantMessage = $decodedResponse['choices'][0]['message']['content'] ?? null;
    if (!is_string($assistantMessage) || trim($assistantMessage) === '') {
        error_log('CinePleX AI provider returned an unsupported response shape.');
        cineplex_chat_response(502, ['ok' => false, 'message' => 'El proveedor de IA devolvió una respuesta inválida.']);
    }
    $assistantMessage = trim($assistantMessage);
    cineplex_chat_save_message($conexion, $sessionHash, $userId, 'assistant', $assistantMessage);

    cineplex_chat_response(200, [
        'ok' => true,
        'userMessage' => $message,
        'assistantMessage' => $assistantMessage,
    ]);
} catch (mysqli_sql_exception $e) {
    error_log('CinePleX chat database operation failed: ' . $e->getMessage());
    cineplex_chat_response(500, ['ok' => false, 'message' => 'No se pudo guardar la conversación. Inténtalo nuevamente.']);
}
