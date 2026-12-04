<?php
/**
 * Helpers compartidos para autenticación y manejo de sesión en CinePleX.
 */

function auth_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function auth_set_user_session(array $usuario, bool $remember = false): void
{
    session_regenerate_id(true);

    $_SESSION['usuario_id']               = (int) $usuario['id'];
    $_SESSION['usuario_nombre']           = $usuario['nombre'];
    $_SESSION['usuario_apellido']         = $usuario['apellido'] ?? '';
    $_SESSION['usuario_cedula']           = $usuario['cedula'] ?? '';
    $_SESSION['usuario_fecha_nacimiento'] = $usuario['fecha_nacimiento'] ?? '';
    $_SESSION['usuario_email']            = $usuario['email'];
    $_SESSION['usuario_rol']              = ($usuario['rol'] ?? 'usuario') === 'admin'
        ? 'admin'
        : 'usuario';

    if ($remember) {
        $ttl = 60 * 60 * 24 * 30;
        setcookie(session_name(), session_id(), time() + $ttl, '/');
        setcookie('cineplex_remember_email', $usuario['email'], time() + $ttl, '/');
    } else {
        setcookie('cineplex_remember_email', '', time() - 3600, '/');
    }
}

function auth_clear_session(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
