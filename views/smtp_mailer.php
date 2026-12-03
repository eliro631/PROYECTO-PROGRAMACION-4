<?php

function cineplex_send_recovery_email(string $recipient, string $code): void
{
    cineplex_send_code_email(
        $recipient,
        'Código de recuperación CinePleX',
        "Tu código de recuperación es: {$code}\r\n\r\n"
            . 'El código vence en 1 minuto. Si no solicitaste este cambio, ignora este correo.'
    );
}

function cineplex_send_email_change_code(string $recipient, string $code): void
{
    cineplex_send_code_email(
        $recipient,
        'Verifica tu nuevo correo CinePleX',
        "Solicitaste cambiar el correo asociado a tu cuenta CinePleX.\r\n"
            . "Tu código de verificación es: {$code}\r\n"
            . "Vence en 10 minutos. Si no solicitaste este cambio, ignora este mensaje.",
        cineplex_verification_email_html(
            'Confirma tu nuevo correo',
            'Recibimos una solicitud para actualizar el correo asociado a tu cuenta CinePleX.',
            $code,
            '10 minutos',
            'Si no solicitaste este cambio, puedes ignorar este mensaje. Tu correo actual no cambiará.'
        )
    );
}

function cineplex_send_registration_code(string $recipient, string $code): void
{
    cineplex_send_code_email(
        $recipient,
        'Confirma tu correo para activar CinePleX',
        "Estás a un paso de crear tu cuenta CinePleX.\r\n"
            . "Tu código de verificación es: {$code}\r\n"
            . "Vence en 10 minutos. Si no solicitaste este registro, ignora este mensaje.",
        cineplex_verification_email_html(
            'Verifica tu correo',
            'Usa este código para terminar de crear tu cuenta CinePleX y proteger tus compras.',
            $code,
            '10 minutos',
            'Si no solicitaste este registro, ignora este mensaje. No compartas este código con nadie.'
        )
    );
}

function cineplex_verification_email_html(
    string $title,
    string $intro,
    string $code,
    string $expiresIn,
    string $securityNote
): string {
    $escape = static fn(string $value): string =>
        htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<!doctype html><html lang="es"><head><meta charset="UTF-8"></head>'
        . '<body style="margin:0;padding:0;background:#f1f0f7;font-family:Arial,Helvetica,sans-serif;color:#181827;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f0f7;padding:32px 12px;">'
        . '<tr><td align="center">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border:1px solid #e6e2ef;border-radius:18px;overflow:hidden;">'
        . '<tr><td style="background:#171321;padding:24px 30px;">'
        . '<div style="font-size:22px;font-weight:800;letter-spacing:-.4px;color:#ffffff;">'
        . '<span style="display:inline-block;margin-right:8px;padding:7px 11px;background:#6d28d9;border-radius:8px;">X</span>'
        . 'Cine<span style="color:#a78bfa;">PleX</span></div>'
        . '</td></tr>'
        . '<tr><td style="padding:32px 30px 22px;">'
        . '<p style="margin:0 0 10px;color:#6d28d9;font-size:11px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase;">SEGURIDAD DE TU CUENTA</p>'
        . '<h1 style="margin:0 0 12px;font-size:25px;line-height:1.25;color:#181827;">' . $escape($title) . '</h1>'
        . '<p style="margin:0;color:#57556a;font-size:15px;line-height:1.65;">' . $escape($intro) . '</p>'
        . '<div style="margin:26px 0 18px;padding:22px 16px;text-align:center;background:#f7f4ff;border:1px solid #e8ddff;border-radius:14px;">'
        . '<p style="margin:0 0 8px;color:#68647a;font-size:11px;font-weight:700;letter-spacing:1.1px;text-transform:uppercase;">TU CÓDIGO DE VERIFICACIÓN</p>'
        . '<div style="font-family:Consolas,Monaco,monospace;font-size:34px;font-weight:800;letter-spacing:9px;color:#5b21b6;">' . $escape($code) . '</div>'
        . '</div>'
        . '<p style="margin:0;color:#57556a;font-size:13px;line-height:1.6;">Este código vence en <strong style="color:#252238;">' . $escape($expiresIn) . '</strong>. Ingrésalo únicamente en la página de CinePleX.</p>'
        . '<div style="margin-top:22px;padding:14px 16px;background:#faf9fc;border-left:3px solid #8b5cf6;border-radius:6px;color:#68647a;font-size:12px;line-height:1.6;">'
        . $escape($securityNote)
        . '</div>'
        . '</td></tr>'
        . '<tr><td style="padding:18px 30px;background:#faf9fc;border-top:1px solid #eeeaf4;color:#858196;font-size:11px;line-height:1.6;">'
        . 'CinePleX · Disfruta la experiencia. Este mensaje fue generado automáticamente; no respondas a este correo.'
        . '</td></tr>'
        . '</table>'
        . '</td></tr></table>'
        . '</body></html>';
}

function cineplex_send_code_email(
    string $recipient,
    string $subjectText,
    string $body,
    ?string $htmlBody = null
): void
{
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('La dirección de correo no es válida.');
    }

    $configPath = dirname(__DIR__) . '/config/api.local.php';
    $config = is_file($configPath) ? require $configPath : [];
    $gmail = is_array($config) && isset($config['gmail']) && is_array($config['gmail'])
        ? $config['gmail']
        : [];
    $userValue = $gmail['user'] ?? '';
    $passwordValue = $gmail['app_password'] ?? '';
    $fromNameValue = $gmail['from_name'] ?? '';
    if (!is_string($userValue) || trim($userValue) === '') {
        $userValue = getenv('CINEPLEX_GMAIL_USER');
    }
    if (!is_string($passwordValue) || trim($passwordValue) === '') {
        $passwordValue = getenv('CINEPLEX_GMAIL_APP_PASSWORD');
    }
    if (!is_string($fromNameValue) || trim($fromNameValue) === '') {
        $fromNameValue = getenv('CINEPLEX_MAIL_FROM_NAME');
    }
    $username = is_string($userValue) ? trim($userValue) : '';
    $password = is_string($passwordValue) ? preg_replace('/\s+/', '', trim($passwordValue)) : '';
    $fromName = is_string($fromNameValue) && trim($fromNameValue) !== ''
        ? trim($fromNameValue)
        : 'CinePleX';
    $fromName = str_replace(["\r", "\n"], '', $fromName);

    if (!$username || !$password) {
        throw new RuntimeException('Completa Gmail en config/api.local.php o configura sus variables de entorno.');
    }

    $socket = @stream_socket_client('ssl://smtp.gmail.com:465', $errorCode, $errorMessage, 20);
    if (!$socket) {
        throw new RuntimeException('No se pudo conectar con Gmail: ' . $errorMessage, $errorCode);
    }
    stream_set_timeout($socket, 20);

    try {
        cineplex_smtp_expect($socket, [220]);
        cineplex_smtp_command($socket, 'EHLO cineplex.local', [250]);
        cineplex_smtp_command($socket, 'AUTH LOGIN', [334]);
        cineplex_smtp_command($socket, base64_encode($username), [334]);
        cineplex_smtp_command($socket, base64_encode($password), [235]);
        cineplex_smtp_command($socket, 'MAIL FROM:<' . $username . '>', [250]);
        cineplex_smtp_command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
        cineplex_smtp_command($socket, 'DATA', [354]);

        $subject = '=?UTF-8?B?' . base64_encode($subjectText) . '?=';
        $safeFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $message = "From: {$safeFromName} <{$username}>\r\n"
            . "To: <{$recipient}>\r\n"
            . "Subject: {$subject}\r\n"
            . "MIME-Version: 1.0\r\n";

        if ($htmlBody !== null) {
            $boundary = '=_CinePleX_' . bin2hex(random_bytes(16));
            $message .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($body), 76, "\r\n")
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody), 76, "\r\n")
                . "--{$boundary}--\r\n";
        } else {
            $message .= "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n\r\n"
                . $body;
        }

        $message = preg_replace('/^\./m', '..', $message);
        fwrite($socket, $message . "\r\n.\r\n");
        cineplex_smtp_expect($socket, [250]);
        cineplex_smtp_command($socket, 'QUIT', [221]);
    } finally {
        fclose($socket);
    }
}

function cineplex_smtp_command($socket, string $command, array $expectedCodes): string
{
    fwrite($socket, $command . "\r\n");
    return cineplex_smtp_expect($socket, $expectedCodes);
}

function cineplex_smtp_expect($socket, array $expectedCodes): string
{
    $response = '';
    do {
        $line = fgets($socket, 515);
        if ($line === false) {
            throw new RuntimeException('Gmail cerró la conexión SMTP.');
        }
        $response .= $line;
    } while (isset($line[3]) && $line[3] === '-');

    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException('Respuesta SMTP inesperada: ' . trim($response));
    }

    return $response;
}
