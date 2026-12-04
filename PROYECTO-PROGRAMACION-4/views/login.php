<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'conexion.php';

if (isset($_GET['logout'])) {
    auth_clear_session();
    header('Location: login.php?logout_ok=1');
    exit;
}

$mensaje = '';
$tipo_alerta = 'error';
$correo_ingresado = $_COOKIE['cineplex_remember_email'] ?? '';
$googleAuthMessage = '';
$googleAuthFlash = $_SESSION['google_auth_flash'] ?? null;
unset($_SESSION['google_auth_flash']);

if (is_array($googleAuthFlash) && isset($googleAuthFlash['message'], $googleAuthFlash['type'])) {
    if (!empty($_SESSION['usuario_id'])) {
        $googleAuthMessage = (string) $googleAuthFlash['message'];
    } else {
        $mensaje = (string) $googleAuthFlash['message'];
        $tipo_alerta = $googleAuthFlash['type'] === 'success' ? 'success' : 'error';
    }
}

if (isset($_GET['registrado'])) {
    $mensaje = '¡Correo verificado y cuenta creada! Ya puedes iniciar sesión.';
    $tipo_alerta = 'success';
    if (!empty($_SESSION['flash_login_email'])) {
        $correo_ingresado = $_SESSION['flash_login_email'];
        unset($_SESSION['flash_login_email']);
    }
} elseif (isset($_GET['logout_ok'])) {
    $mensaje = 'Has cerrado sesión correctamente.';
    $tipo_alerta = 'info';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_login'])) {
    $correo_ingresado = mb_strtolower(trim($_POST['correo'] ?? ''), 'UTF-8');
    $contrasena       = $_POST['contrasena'] ?? '';
    $recordar         = isset($_POST['recordar']);

    if ($correo_ingresado === '' || $contrasena === '') {
        $mensaje = 'Por favor ingresa tu correo electrónico y contraseña.';
        $tipo_alerta = 'error';
    } elseif (!filter_var($correo_ingresado, FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Ingresa un correo electrónico válido.';
        $tipo_alerta = 'error';
    } else {
        $stmt = mysqli_prepare(
            $conexion,
            'SELECT id, nombre, apellido, cedula, fecha_nacimiento, email, password, rol, activo
             FROM usuarios WHERE email = ? LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 's', $correo_ingresado);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        if (!$usuario) {
            $mensaje = 'El correo electrónico no se encuentra registrado.';
            $tipo_alerta = 'error';
        } elseif (!password_verify($contrasena, $usuario['password'])) {
            $mensaje = 'Contraseña incorrecta';
            $tipo_alerta = 'error';
        } elseif ((int) ($usuario['activo'] ?? 1) !== 1) {
            $mensaje = 'Esta cuenta está desactivada. Contacta al equipo de CinePleX.';
            $tipo_alerta = 'error';
        } else {
            auth_set_user_session($usuario, $recordar);
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CinePleX - Iniciar Sesión</title>
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="../assets/css/navbar.css?v=20261202-responsive-2">
  <link rel="stylesheet" href="../assets/css/auth.css?v=20261205">
  <link rel="stylesheet" href="../assets/css/footer.css">
</head>
<body>

  <div id="app-navbar"></div>

  <main class="auth-wrapper">
    <div class="auth-container">
      
      <div class="auth-visual">
        <span class="auth-visual-badge"><?= isset($_SESSION['usuario_id']) ? 'Tu cuenta CinePleX' : 'CinePleX Club' ?></span>
        <div class="auth-visual-content">
          <?php if (isset($_SESSION['usuario_id'])): ?>
            <h2>Tu próxima historia comienza aquí.</h2>
            <p>Administra tus entradas, revisa tu perfil y descubre las próximas funciones de CinePleX.</p>
          <?php else: ?>
            <h2>Tu butaca favorita te espera.</h2>
            <p>Inicia sesión para gestionar tus entradas, acumular puntos en caramelería y acceder a preventas exclusivas antes que nadie.</p>
          <?php endif; ?>
        </div>
        <div class="auth-visual-footer">
          <?= isset($_SESSION['usuario_id']) ? 'Disfruta el cine a tu manera.' : 'Experiencia Cinematográfica Premium • Salas VIP & 4D' ?>
        </div>
      </div>

      <div class="auth-form-box">

        <?php if (isset($_SESSION['usuario_id'])): ?>

          <div class="auth-session-box">
            <?php if ($googleAuthMessage !== ''): ?>
              <div class="auth-alert-success" role="status"><?= auth_h($googleAuthMessage) ?></div>
            <?php endif; ?>

          <div class="auth-session-header">
            <div class="auth-session-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 6L9 17l-5-5"></path>
              </svg>
            </div>
            <div>
              <span class="auth-session-eyebrow">Sesión iniciada</span>
              <h1 class="auth-session-title">
                ¡Hola, <?= auth_h(trim($_SESSION['usuario_nombre'] . ' ' . ($_SESSION['usuario_apellido'] ?? ''))) ?>!
              </h1>
            </div>
            </div>

          <p class="auth-session-text">
            Qué bueno tenerte de vuelta. Tu cuenta está lista para tu próxima visita.
          </p>

          <div class="auth-session-details" aria-label="Datos de la cuenta">
            <div class="auth-session-detail">
              <span>Correo electrónico</span>
              <strong class="auth-session-email"><?= auth_h($_SESSION['usuario_email']) ?></strong>
            </div>
            <?php if (!empty($_SESSION['usuario_cedula'])): ?>
              <div class="auth-session-detail">
                <span>Cédula</span>
                <strong class="auth-session-email"><?= auth_h($_SESSION['usuario_cedula']) ?></strong>
              </div>
              <?php endif; ?>
          </div>

            <div class="auth-session-actions">
            <a href="perfil.html" class="auth-session-action auth-session-action-primary">
              <span>Ir a mi perfil</span>
              <span aria-hidden="true">→</span>
            </a>
            <a href="home.html#cartelera" class="auth-session-action auth-session-action-secondary">
              <span>Explorar cartelera</span>
              <span aria-hidden="true">→</span>
            </a>
            <a href="login.php?logout=1" class="auth-session-action auth-session-action-logout">Cerrar sesión</a>
            </div>
          </div>

        <?php else: ?>

          <div class="auth-header">
            <h1>Iniciar Sesión</h1>
            <p>Accede rápidamente o ingresa tus credenciales</p>
          </div>

          <?php if (!empty($mensaje)): ?>
            <div class="auth-alert-<?= auth_h($tipo_alerta) ?>" role="alert">
              <?= auth_h($mensaje) ?>
            </div>
          <?php endif; ?>

          <div class="social-auth-grid">
            <a href="google_auth.php" class="btn-social">
              <svg class="social-icon" viewBox="0 0 24 24">
                <path fill="#EA4335" d="M12 5c1.6 0 3 .6 4.1 1.7l3.1-3.1C17.3 1.8 14.8 1 12 1 7.4 1 3.5 3.6 1.6 7.4l3.7 2.8C6.2 7.2 8.9 5 12 5z"/>
                <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5c-.3 1.5-1.1 2.8-2.4 3.6l3.7 2.9c2.2-2 3.7-5 3.7-8.7z"/>
                <path fill="#FBBC05" d="M5.3 14.8c-.2-.8-.4-1.6-.4-2.5s.2-1.7.4-2.5L1.6 7C.6 9 0 11.2 0 13.5s.6 4.5 1.6 6.5l3.7-2.9z"/>
                <path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-3l-3.7-2.9c-1.1.7-2.5 1.2-4.3 1.2-3.1 0-5.8-2.1-6.7-5L1.6 17c1.9 3.9 5.8 7 10.4 7z"/>
              </svg>
              <span>Continuar con Google</span>
            </a>

          </div>

          <div class="auth-divider">
            <span>o con tu correo</span>
          </div>

          <form action="login.php" method="POST">
            <div class="form-group">
              <label class="form-label" for="loginCorreo">Correo Electrónico</label>
              <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                  <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
                <input type="email" id="loginCorreo" name="correo" class="auth-input" placeholder="ejemplo@correo.com" value="<?= auth_h($correo_ingresado) ?>" autocomplete="email" required>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="loginPass">Contraseña</label>
              <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <input type="password" id="loginPass" name="contrasena" class="auth-input" placeholder="••••••••" autocomplete="current-password" required>
                <button type="button" class="btn-toggle-pass" onclick="togglePasswordVisibility('loginPass', this)" aria-label="Mostrar u ocultar contraseña">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </button>
              </div>
            </div>

            <div class="auth-options">
              <label class="remember-me">
                <input type="checkbox" name="recordar" value="1" <?= !empty($_COOKIE['cineplex_remember_email']) ? 'checked' : '' ?>>
                <span>Recordar mi sesión</span>
              </label>
              <a href="recuperacion.html" class="forgot-link">¿Olvidaste tu contraseña?</a>
            </div>

            <button type="submit" name="btn_login" class="btn-submit-auth">Ingresar a mi cuenta</button>
          </form>

          <div class="auth-switch">
            ¿Todavía no tienes una cuenta? 
            <a href="registro.php">Regístrate aquí</a>
          </div>

        <?php endif; ?>

      </div>

    </div>
  </main>

  <div id="app-footer"></div>

  <script src="../assets/js/layout.js?v=20261202-responsive"></script>
  <script>
    function togglePasswordVisibility(inputId, btn) {
      const input = document.getElementById(inputId);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    }

  </script>
</body>
</html>
