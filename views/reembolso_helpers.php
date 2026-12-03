<?php

function reembolso_json_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function reembolso_require_csrf(): void
{
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['cineplex_reembolsos_csrf'] ?? '';
    if (!is_string($provided) || !is_string($expected) || $expected === '' || !hash_equals($expected, $provided)) {
        reembolso_json_response(403, [
            'ok' => false,
            'message' => 'La sesión venció. Recarga la página e inténtalo nuevamente.',
        ]);
    }
}

function reembolso_current_role(mysqli $conexion, int $userId): ?string
{
    $stmt = mysqli_prepare($conexion, 'SELECT rol, activo FROM usuarios WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return is_array($user) && (int) ($user['activo'] ?? 1) === 1
        ? (string) $user['rol']
        : null;
}

function reembolso_status_id(mysqli $conexion, string $code): int
{
    $stmt = mysqli_prepare(
        $conexion,
        'SELECT id FROM categoria_estado_reembolso WHERE codigo = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 's', $code);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        throw new RuntimeException('Falta una categoría de estado para los reembolsos.');
    }

    return (int) $row['id'];
}
