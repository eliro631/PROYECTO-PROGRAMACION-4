<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'smtp_mailer.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['cancelar'])) {
    unset($_SESSION['registro_pendiente']);
    header('Location: registro.php');
    exit;
}

require_once 'conexion.php';

$mensaje = '';
$tipo_alerta = 'error';
$flash = $_SESSION['registro_flash'] ?? null;
unset($_SESSION['registro_flash']);
if (is_array($flash) && isset($flash['message'], $flash['type'])) {
    $mensaje = (string) $flash['message'];
    $tipo_alerta = (string) $flash['type'];
}

$form = [
    'nombre'           => '',
    'apellido'         => '',
    'cedula'           => '',
    'fecha_nacimiento' => '',
    'correo'           => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_registration') {
    unset($_SESSION['registro_pendiente']);
    header('Location: registro.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'resend_registration') {
    $pending = $_SESSION['registro_pendiente'] ?? null;
    if (!is_array($pending) || empty($pending['data']['correo'])) {
        $mensaje = 'No hay una verificación pendiente. Inicia el registro nuevamente.';
    } else {
        $waitSeconds = max(0, 60 - (time() - (int) ($pending['sent_at'] ?? 0)));
        if ($waitSeconds > 0) {
            $mensaje = "Espera {$waitSeconds} segundos antes de solicitar otro código.";
        } else {
            $code = (string) random_int(100000, 999999);
            try {
                cineplex_send_registration_code((string) $pending['data']['correo'], $code);
                $pending['code_hash'] = hash('sha256', $code);
                $pending['expires_at'] = time() + 600;
                $pending['attempts'] = 0;
                $pending['sent_at'] = time();
                $_SESSION['registro_pendiente'] = $pending;
                $mensaje = 'Te enviamos un nuevo código. Revisa tu bandeja de entrada.';
                $tipo_alerta = 'success';
            } catch (Throwable $e) {
                error_log('CinePleX registration email failed: ' . $e->getMessage());
                $mensaje = 'No pudimos enviar el correo. Verifica la configuración de Gmail e inténtalo de nuevo.';
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify_registration') {
    $pending = $_SESSION['registro_pendiente'] ?? null;
    if (!is_array($pending) || empty($pending['data']['correo']) || empty($pending['code_hash'])) {
        unset($_SESSION['registro_pendiente']);
        $mensaje = 'La verificación ya no está disponible. Inicia el registro nuevamente.';
    } elseif (time() > (int) ($pending['expires_at'] ?? 0)) {
        $mensaje = 'El código venció. Solicita uno nuevo para continuar.';
    } elseif ((int) ($pending['attempts'] ?? 0) >= 5) {
        $mensaje = 'Superaste los intentos permitidos. Solicita un nuevo código para continuar.';
    } else {
        $code = trim($_POST['codigo'] ?? '');
        if (!preg_match('/^\d{6}$/', $code)) {
            $mensaje = 'Ingresa el código de seis dígitos que enviamos a tu correo.';
        } elseif (!hash_equals((string) $pending['code_hash'], hash('sha256', $code))) {
            $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;
            $_SESSION['registro_pendiente'] = $pending;
            $remaining = max(0, 5 - $pending['attempts']);
            $mensaje = $remaining > 0
                ? "El código no es correcto. Te quedan {$remaining} intentos."
                : 'Superaste los intentos permitidos. Solicita un nuevo código para continuar.';
        } else {
            $data = $pending['data'];
            try {
                $stmt_insert = mysqli_prepare(
                    $conexion,
                    'INSERT INTO usuarios (nombre, apellido, cedula, fecha_nacimiento, email, password) VALUES (?, ?, ?, ?, ?, ?)'
                );
                mysqli_stmt_bind_param(
                    $stmt_insert,
                    'ssssss',
                    $data['nombre'],
                    $data['apellido'],
                    $data['cedula'],
                    $data['fecha_nacimiento'],
                    $data['correo'],
                    $data['password_hash']
                );
                mysqli_stmt_execute($stmt_insert);
                mysqli_stmt_close($stmt_insert);

                unset($_SESSION['registro_pendiente']);
                $_SESSION['flash_login_email'] = $data['correo'];
                header('Location: login.php?registrado=1');
                exit;
            } catch (mysqli_sql_exception $e) {
                if (isset($stmt_insert) && $stmt_insert instanceof mysqli_stmt) {
                    mysqli_stmt_close($stmt_insert);
                }
                unset($_SESSION['registro_pendiente']);
                if ((int) $e->getCode() === 1062) {
                    $mensaje = 'El correo electrónico o la cédula ya están registrados.';
                } else {
                    error_log('CinePleX registration insert failed: ' . $e->getMessage());
                    $mensaje = 'No se pudo completar el registro. Inténtalo nuevamente.';
                }
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_registro'])) {
    $form['nombre']           = trim($_POST['nombre'] ?? '');
    $form['apellido']         = trim($_POST['apellido'] ?? '');
    $form['cedula']           = strtoupper(trim($_POST['cedula'] ?? ''));
    $form['fecha_nacimiento'] = trim($_POST['fecha_nacimiento'] ?? '');
    $form['correo']           = mb_strtolower(trim($_POST['correo'] ?? ''), 'UTF-8');
    $contrasena               = $_POST['contrasena'] ?? '';
    $confirmacion             = $_POST['confirmacion_contrasena'] ?? '';
    $acepto_terminos          = isset($_POST['terminos']);

    $fecha_valida = DateTime::createFromFormat('Y-m-d', $form['fecha_nacimiento']);
    $hoy = date('Y-m-d');

    if (isset($_SESSION['registro_pendiente'])) {
        $mensaje = 'Ya hay una verificación pendiente. Confirma el código o cancela ese registro para empezar otro.';
    } elseif (
        $form['nombre'] === '' ||
        $form['apellido'] === '' ||
        $form['cedula'] === '' ||
        $form['fecha_nacimiento'] === '' ||
        $form['correo'] === '' ||
        $contrasena === '' ||
        $confirmacion === ''
    ) {
        $mensaje = 'Por favor completa todos los campos obligatorios.';
    } elseif (mb_strlen($form['nombre'], 'UTF-8') < 2 || mb_strlen($form['apellido'], 'UTF-8') < 2) {
        $mensaje = 'El nombre y el apellido deben tener al menos 2 caracteres.';
    } elseif (!preg_match('/^[A-Z0-9\-]{5,20}$/', $form['cedula'])) {
        $mensaje = 'Ingresa un número de cédula o documento válido (entre 5 y 20 caracteres).';
    } elseif (
        !$fecha_valida ||
        $fecha_valida->format('Y-m-d') !== $form['fecha_nacimiento'] ||
        $form['fecha_nacimiento'] > $hoy ||
        $form['fecha_nacimiento'] < '1900-01-01'
    ) {
        $mensaje = 'Ingresa una fecha de nacimiento válida.';
    } elseif (!filter_var($form['correo'], FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Ingresa un correo electrónico válido.';
    } elseif (strlen($contrasena) < 6) {
        $mensaje = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($contrasena !== $confirmacion) {
        $mensaje = 'Las contraseñas no coinciden. Inténtalo de nuevo.';
    } elseif (!$acepto_terminos) {
        $mensaje = 'Debes aceptar los Términos y Condiciones para crear tu cuenta.';
    } else {
        $stmt_check = mysqli_prepare($conexion, 'SELECT email, cedula FROM usuarios WHERE email = ? OR cedula = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt_check, 'ss', $form['correo'], $form['cedula']);
        mysqli_stmt_execute($stmt_check);
        $res_check = mysqli_stmt_get_result($stmt_check);
        $existente = mysqli_fetch_assoc($res_check);
        mysqli_stmt_close($stmt_check);

        if ($existente) {
            if (mb_strtolower($existente['email'], 'UTF-8') === $form['correo']) {
                $mensaje = 'Este correo electrónico ya está registrado. Intenta iniciar sesión.';
            } else {
                $mensaje = 'Esta cédula o documento ya se encuentra registrado.';
            }
        } else {
            $contrasena_hash = password_hash($contrasena, PASSWORD_DEFAULT);
            $code = (string) random_int(100000, 999999);

            try {
                cineplex_send_registration_code($form['correo'], $code);
                $_SESSION['registro_pendiente'] = [
                    'data' => [
                        'nombre' => $form['nombre'],
                        'apellido' => $form['apellido'],
                        'cedula' => $form['cedula'],
                        'fecha_nacimiento' => $form['fecha_nacimiento'],
                        'correo' => $form['correo'],
                        'password_hash' => $contrasena_hash,
                    ],
                    'code_hash' => hash('sha256', $code),
                    'expires_at' => time() + 600,
                    'attempts' => 0,
                    'sent_at' => time(),
                ];
                $_SESSION['registro_flash'] = [
                    'message' => 'Enviamos un código de seis dígitos a tu correo. Tienes 10 minutos para verificarlo.',
                    'type' => 'success',
                ];
                header('Location: registro.php');
                exit;
            } catch (Throwable $e) {
                error_log('CinePleX registration email failed: ' . $e->getMessage());
                $mensaje = 'No pudimos enviar el correo. Verifica la configuración de Gmail e inténtalo de nuevo.';
            }
        }
    }
}

$pendingRegistration = $_SESSION['registro_pendiente'] ?? null;
$verificationStage = is_array($pendingRegistration) && !empty($pendingRegistration['data']['correo']);
$resendWaitSeconds = $verificationStage
    ? max(0, 60 - (time() - (int) ($pendingRegistration['sent_at'] ?? 0)))
    : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CinePleX - Crear Cuenta</title>
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="../assets/css/navbar.css?v=20261202-responsive-2">
  <link rel="stylesheet" href="../assets/css/auth.css?v=20261205">
  <link rel="stylesheet" href="../assets/css/footer.css">
</head>
<body>

  <div id="app-navbar"></div>

  <main class="auth-wrapper">
    <div class="auth-container register-mode">
      
      <div class="auth-visual register-bg">
        <span class="auth-visual-badge">Únete a CinePleX</span>
        <div class="auth-visual-content">
          <h2>Vive el cine sin filas.</h2>
          <p>Crea tu cuenta en segundos y disfruta de todos los beneficios diseñados para nuestros espectadores.</p>
          <ul class="benefits-list">
            <li><span class="check-dot"></span> Compra rápida de boletos y dulcería</li>
            <li><span class="check-dot"></span> Selección de butacas VIP y salas 4D</li>
            <li><span class="check-dot"></span> Acceso anticipado a grandes preventas</li>
            <li><span class="check-dot"></span> Promociones exclusivas por temporada</li>
          </ul>
        </div>
        <div class="auth-visual-footer">
          CinePleX • Registro de Usuario
        </div>
      </div>

      <div class="auth-form-box">
        <div class="auth-header">
          <h1><?= $verificationStage ? 'Verifica tu correo' : 'Crear Cuenta' ?></h1>
          <p><?= $verificationStage
              ? 'Confirma tu dirección para activar la cuenta.'
              : 'Regístrate con tu cuenta rápida o completa el formulario.' ?></p>
        </div>

        <?php if (!empty($mensaje)): ?>
          <div class="auth-alert-<?= auth_h($tipo_alerta) ?>" role="alert">
            <?= auth_h($mensaje) ?>
          </div>
        <?php endif; ?>

        <?php if (!$verificationStage): ?>
        <div class="social-auth-grid">
          <a href="google_auth.php" class="btn-social">
            <svg class="social-icon" viewBox="0 0 24 24">
              <path fill="#EA4335" d="M12 5c1.6 0 3 .6 4.1 1.7l3.1-3.1C17.3 1.8 14.8 1 12 1 7.4 1 3.5 3.6 1.6 7.4l3.7 2.8C6.2 7.2 8.9 5 12 5z"/>
              <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5c-.3 1.5-1.1 2.8-2.4 3.6l3.7 2.9c2.2-2 3.7-5 3.7-8.7z"/>
              <path fill="#FBBC05" d="M5.3 14.8c-.2-.8-.4-1.6-.4-2.5s.2-1.7.4-2.5L1.6 7C.6 9 0 11.2 0 13.5s.6 4.5 1.6 6.5l3.7-2.9z"/>
              <path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-3l-3.7-2.9c-1.1.7-2.5 1.2-4.3 1.2-3.1 0-5.8-2.1-6.7-5L1.6 17c1.9 3.9 5.8 7 10.4 7z"/>
            </svg>
            <span>Crear con Google</span>
          </a>

        </div>

        <div class="auth-divider">
          <span>o completa tus datos</span>
        </div>

        <form action="registro.php" method="POST" id="registroForm">
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="regNombre">Nombre</label>
              <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <input type="text" id="regNombre" name="nombre" class="auth-input" placeholder="Tu nombre" value="<?= auth_h($form['nombre']) ?>" minlength="2" maxlength="100" required>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="regApellido">Apellido</label>
              <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <input type="text" id="regApellido" name="apellido" class="auth-input" placeholder="Tu apellido" value="<?= auth_h($form['apellido']) ?>" minlength="2" maxlength="100" required>
              </div>
            </div>
          </div>

          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="regCedula">Cédula / Documento</label>
              <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                  <line x1="7" y1="8" x2="17" y2="8"></line>
                  <line x1="7" y1="12" x2="17" y2="12"></line>
                  <line x1="7" y1="16" x2="12" y2="16"></line>
                </svg>
                <input type="text" id="regCedula" name="cedula" class="auth-input" placeholder="Ej. 26123456" value="<?= auth_h($form['cedula']) ?>" minlength="5" maxlength="20" required>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="regFecha">Fecha de Nacimiento</label>
              <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                  <line x1="16" y1="2" x2="16" y2="6"></line>
                  <line x1="8" y1="2" x2="8" y2="6"></line>
                  <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <input type="date" id="regFecha" name="fecha_nacimiento" class="auth-input" max="<?= date('Y-m-d') ?>" min="1900-01-01" value="<?= auth_h($form['fecha_nacimiento']) ?>" required>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="regCorreo">Correo Electrónico</label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                <polyline points="22,6 12,13 2,6"></polyline>
              </svg>
              <input type="email" id="regCorreo" name="correo" class="auth-input" placeholder="ejemplo@correo.com" value="<?= auth_h($form['correo']) ?>" autocomplete="email" required>
            </div>
          </div>

          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="regPass">Contraseña</label>
              <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <input type="password" id="regPass" name="contrasena" class="auth-input" placeholder="Mínimo 6 caracteres" minlength="6" autocomplete="new-password" required>
                <button type="button" class="btn-toggle-pass" onclick="togglePasswordVisibility('regPass', this)" aria-label="Mostrar u ocultar contraseña">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </button>
              </div>
              <span class="auth-hint">Mínimo 6 caracteres</span>
            </div>

            <div class="form-group">
              <label class="form-label" for="regPassConfirm">Confirmar Contraseña</label>
              <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <input type="password" id="regPassConfirm" name="confirmacion_contrasena" class="auth-input" placeholder="Repite tu contraseña" minlength="6" autocomplete="new-password" required>
                <button type="button" class="btn-toggle-pass" onclick="togglePasswordVisibility('regPassConfirm', this)" aria-label="Mostrar u ocultar confirmación">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </button>
              </div>
              <span class="auth-hint" id="passMatchHint"></span>
            </div>
          </div>

          <label class="terms-check">
            <input type="checkbox" name="terminos" value="1" required>
            <span>Acepto los <a href="#" onclick="event.preventDefault(); mostrarAvisoPolitica();">Términos y Condiciones</a> y la política de validación de edad para funciones restringidas.</span>
          </label>

          <button type="submit" name="btn_registro" class="btn-submit-auth">Crear mi cuenta</button>
        </form>
        <?php else: ?>
        <section class="registration-verification" aria-labelledby="registrationVerificationTitle">
          <div class="registration-verification-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="3" y="5" width="18" height="14" rx="2"></rect>
              <path d="m3 7 9 6 9-6"></path>
              <path d="m16 3 2 2 4-4"></path>
            </svg>
          </div>
          <h2 id="registrationVerificationTitle">Un último paso</h2>
          <p class="registration-verification-copy">
            Enviamos un código de seis dígitos a
            <strong><?= auth_h($pendingRegistration['data']['correo']) ?></strong>.
            El código vence en 10 minutos.
          </p>

          <form action="registro.php" method="POST" class="registration-code-form">
            <input type="hidden" name="action" value="verify_registration">
            <div class="form-group">
              <label class="form-label" for="registrationCode">Código de verificación</label>
              <input
                class="auth-input registration-code-input"
                id="registrationCode"
                name="codigo"
                type="text"
                inputmode="numeric"
                pattern="[0-9]{6}"
                minlength="6"
                maxlength="6"
                autocomplete="one-time-code"
                aria-describedby="registrationCodeHint"
                required
                autofocus
              >
              <span class="auth-hint" id="registrationCodeHint">Revisa también la carpeta de correo no deseado.</span>
            </div>
            <button type="submit" class="btn-submit-auth">Verificar y crear cuenta</button>
          </form>

          <form action="registro.php" method="POST" class="registration-resend-form">
            <input type="hidden" name="action" value="resend_registration">
            <button
              type="submit"
              id="resendRegistrationButton"
              class="btn-secondary-auth"
              data-wait-seconds="<?= $resendWaitSeconds ?>"
              <?= $resendWaitSeconds > 0 ? 'disabled' : '' ?>
            >Reenviar código</button>
            <p class="auth-hint" id="registrationResendCountdown" aria-live="polite">
              <?= $resendWaitSeconds > 0 ? 'Puedes solicitar otro código en ' . $resendWaitSeconds . ' s.' : '' ?>
            </p>
          </form>

          <form action="registro.php" method="POST" class="registration-cancel-form">
            <input type="hidden" name="action" value="cancel_registration">
            <button type="submit" class="registration-cancel-button">Usar otro correo</button>
          </form>
        </section>
        <?php endif; ?>

        <div class="auth-switch">
          <?php if ($verificationStage): ?>
            <a href="login.php">Volver a iniciar sesión</a>
          <?php else: ?>
            ¿Ya tienes una cuenta registrada?
            <a href="login.php">Inicia Sesión aquí</a>
          <?php endif; ?>
        </div>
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

    function mostrarAvisoPolitica() {
      if (window.CineCart && CineCart.showToast) {
        CineCart.showToast('Debes ser mayor de edad o contar con autorización para funciones +18.');
      }
    }

    (function () {
      const pass = document.getElementById('regPass');
      const confirmPass = document.getElementById('regPassConfirm');
      const hint = document.getElementById('passMatchHint');

      function checkMatch() {
        if (!confirmPass.value) {
          confirmPass.setCustomValidity('');
          hint.textContent = '';
          return;
        }
        if (pass.value !== confirmPass.value) {
          confirmPass.setCustomValidity('Las contraseñas no coinciden');
          hint.textContent = 'Las contraseñas no coinciden';
          hint.style.color = '#f87171';
        } else {
          confirmPass.setCustomValidity('');
          hint.textContent = 'Las contraseñas coinciden';
          hint.style.color = '#4ade80';
        }
      }

      if (pass && confirmPass) {
        pass.addEventListener('input', checkMatch);
        confirmPass.addEventListener('input', checkMatch);
      }
    })();

    (function () {
      const button = document.getElementById('resendRegistrationButton');
      const countdown = document.getElementById('registrationResendCountdown');
      if (!button || !countdown) return;

      let remaining = Number(button.dataset.waitSeconds || 0);
      if (!remaining) return;

      button.disabled = true;
      const timer = window.setInterval(() => {
        remaining -= 1;
        if (remaining <= 0) {
          window.clearInterval(timer);
          button.disabled = false;
          countdown.textContent = '';
          return;
        }
        countdown.textContent = `Puedes solicitar otro código en ${remaining} s.`;
      }, 1000);
    })();
  </script>
</body>
</html>
