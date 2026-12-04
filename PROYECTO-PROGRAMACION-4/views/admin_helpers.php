<?php

function admin_json_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function admin_require_csrf(): void
{
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['cineplex_reembolsos_csrf'] ?? '';
    if (!is_string($provided) || !is_string($expected) || $expected === '' || !hash_equals($expected, $provided)) {
        admin_json_response(403, ['ok' => false, 'message' => 'La sesión venció. Recarga el panel e inténtalo nuevamente.']);
    }
}

function admin_read_json(): array
{
    $decoded = json_decode(file_get_contents('php://input'), true);
    if (!is_array($decoded)) {
        admin_json_response(400, ['ok' => false, 'message' => 'La solicitud enviada no es válida.']);
    }
    return $decoded;
}

function admin_text(array $input, string $key, int $maxLength, bool $required = true): string
{
    $value = $input[$key] ?? '';
    if (!is_string($value)) {
        throw new InvalidArgumentException('Hay un campo de texto inválido.');
    }
    $value = trim($value);
    if (($required && $value === '') || mb_strlen($value, 'UTF-8') > $maxLength) {
        throw new InvalidArgumentException('Revisa los campos obligatorios y sus longitudes.');
    }
    return $value;
}

function admin_int(array $input, string $key, int $min, int $max): int
{
    $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value < $min || $value > $max) {
        throw new InvalidArgumentException('Un valor numérico está fuera del rango permitido.');
    }
    return $value;
}

function admin_optional_id(array $input, string $key): int
{
    $value = $input[$key] ?? null;
    if ($value === null || $value === '' || $value === 0 || $value === '0') {
        return 0;
    }

    return admin_int($input, $key, 1, PHP_INT_MAX);
}

function admin_money(array $input, string $key, float $min, float $max): float
{
    $raw = $input[$key] ?? null;
    if (!is_numeric($raw)) {
        throw new InvalidArgumentException('Un precio o valor numérico no es válido.');
    }
    $value = round((float) $raw, 2);
    if (!is_finite($value) || $value < $min || $value > $max) {
        throw new InvalidArgumentException('Un precio o valor numérico está fuera del rango permitido.');
    }
    return $value;
}

function admin_audit(
    mysqli $conexion,
    int $adminId,
    string $action,
    string $entity,
    string $entityId,
    array $details = []
): void {
    $encoded = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($encoded)) {
        throw new RuntimeException('No se pudo registrar la auditoría.');
    }

    $stmt = mysqli_prepare(
        $conexion,
        'INSERT INTO admin_audit_log (admin_id, accion, entidad, entidad_id, detalles)
         VALUES (?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'issss', $adminId, $action, $entity, $entityId, $encoded);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function admin_slug(string $value): string
{
    $value = mb_strtolower(trim($value), 'UTF-8');
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if (is_string($ascii)) {
        $value = $ascii;
    }
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $value), '-');
    if ($slug === '' || strlen($slug) > 80) {
        throw new InvalidArgumentException('El nombre no produce un identificador válido.');
    }
    return $slug;
}

function admin_make_room_seats(mysqli $conexion, int $roomId, int $rows, int $seatsPerRow): void
{
    if ($rows < 1 || $rows > 4 || $seatsPerRow < 1 || $seatsPerRow > 10) {
        throw new InvalidArgumentException('El mapa de asientos admite hasta 4 filas y 10 asientos por fila.');
    }

    $letters = range('A', 'D');
    $stmt = mysqli_prepare(
        $conexion,
        'INSERT INTO asientos_sala (sala_id, codigo) VALUES (?, ?)'
    );
    for ($rowIndex = 0; $rowIndex < $rows; $rowIndex++) {
        for ($seatNumber = 1; $seatNumber <= $seatsPerRow; $seatNumber++) {
            $code = $letters[$rowIndex] . $seatNumber;
            mysqli_stmt_bind_param($stmt, 'is', $roomId, $code);
            mysqli_stmt_execute($stmt);
        }
    }
    mysqli_stmt_close($stmt);
}

function cineplex_maintenance_mode_enabled(mysqli $conexion): bool
{
    $stmt = mysqli_prepare($conexion, "SELECT valor FROM admin_settings WHERE clave='maintenance_mode' LIMIT 1");
    mysqli_stmt_execute($stmt);
    $setting = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return ($setting['valor'] ?? '0') === '1';
}
