<?php
require_once 'auth_helpers.php';
auth_start_session();

$pendingProfile = $_SESSION['google_pending_profile'] ?? null;
if (
    !is_array($pendingProfile) ||
    empty($pendingProfile['email']) ||
    empty($pendingProfile['csrf_token']) ||
    time() > (int) ($pendingProfile['expires_at'] ?? 0)
) {
    unset($_SESSION['google_pending_profile']);
    $_SESSION['google_auth_flash'] = [
        'type' => 'error',
        'message' => 'La verificación de Google venció. Vuelve a intentarlo.',
    ];
    header('Location: login.php');
    exit;
}

$mensaje = '';
$tipoAlerta = 'error';
$form = [
    'nombre' => (string) ($pendingProfile['given_name'] ?? ''),
    'apellido' => (string) ($pendingProfile['family_name'] ?? ''),
    'cedula' => '',
    'fecha_nacimiento' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || !hash_equals((string) $pendingProfile['csrf_token'], $csrfToken)) {
        $mensaje = 'La solicitud venció o no pudo verificarse. Recarga la página e inténtalo nuevamente.';
    } else {
        $form['nombre'] = trim($_POST['nombre'] ?? '');
        $form['apellido'] = trim($_POST['apellido'] ?? '');
        $form['cedula'] = strtoupper(trim($_POST['cedula'] ?? ''));
        $form['fecha_nacimiento'] = trim($_POST['fecha_nacimiento'] ?? '');
        $fechaValida = DateTime::createFromFormat('Y-m-d', $form['fecha_nacimiento']);

        if ($form['nombre'] === '' || $form['apellido'] === '' || $form['cedula'] === '' || $form['fecha_nacimiento'] === '') {
            $mensaje = 'Completa todos los campos para crear tu cuenta.';
        } elseif (mb_strlen($form['nombre'], 'UTF-8') < 2 || mb_strlen($form['nombre'], 'UTF-8') > 100) {
            $mensaje = 'El nombre debe tener entre 2 y 100 caracteres.';
        } elseif (mb_strlen($form['apellido'], 'UTF-8') < 2 || mb_strlen($form['apellido'], 'UTF-8') > 100) {
            $mensaje = 'El apellido debe tener entre 2 y 100 caracteres.';
        } elseif (!preg_match('/^[A-Z0-9\-]{5,20}$/', $form['cedula'])) {
            $mensaje = 'Ingresa una cédula o documento válido (entre 5 y 20 caracteres).';
        } elseif (
            !$fechaValida ||
            $fechaValida->format('Y-m-d') !== $form['fecha_nacimiento'] ||
            $form['fecha_nacimiento'] > date('Y-m-d') ||
            $form['fecha_nacimiento'] < '1900-01-01'
        ) {
            $mensaje = 'Ingresa una fecha de nacimiento válida.';
        } elseif (!isset($_POST['terminos'])) {
            $mensaje = 'Debes aceptar los Términos y Condiciones para crear tu cuenta.';
        } else {
            require_once 'conexion.php';
            $email = (string) $pendingProfile['email'];

            try {
                $stmtCheck = mysqli_prepare(
                    $conexion,
                    'SELECT id, nombre, apellido, cedula, fecha_nacimiento, email, rol, activo
                     FROM usuarios WHERE email = ? OR cedula = ? LIMIT 1'
                );
                mysqli_stmt_bind_param($stmtCheck, 'ss', $email, $form['cedula']);
                mysqli_stmt_execute($stmtCheck);
                $existingUser = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheck));
                mysqli_stmt_close($stmtCheck);

                if ($existingUser) {
                    if (mb_strtolower($existingUser['email'], 'UTF-8') === $email) {
                        if ((int) ($existingUser['activo'] ?? 1) !== 1) {
                            $mensaje = 'Esta cuenta está desactivada. Contacta al equipo de CinePleX.';
                        } else {
                            unset($_SESSION['google_pending_profile']);
                            auth_set_user_session($existingUser);
                            $_SESSION['google_auth_flash'] = [
                                'type' => 'success',
                                'message' => 'Iniciaste sesión de forma segura con Google.',
                            ];
                            header('Location: login.php');
                            exit;
                        }
                    }
                    if ($mensaje === '') {
                        $mensaje = 'Esta cédula o documento ya se encuentra registrado.';
                    }
                } else {
                    $randomPassword = bin2hex(random_bytes(32));
                    $passwordHash = password_hash($randomPassword, PASSWORD_DEFAULT);
                    $stmtInsert = mysqli_prepare(
                        $conexion,
                        'INSERT INTO usuarios (nombre, apellido, cedula, fecha_nacimiento, email, password)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    mysqli_stmt_bind_param(
                        $stmtInsert,
                        'ssssss',
                        $form['nombre'],
                        $form['apellido'],
                        $form['cedula'],
                        $form['fecha_nacimiento'],
                        $email,
                        $passwordHash
                    );
                    mysqli_stmt_execute($stmtInsert);
                    mysqli_stmt_close($stmtInsert);

                    $user = [
                        'id' => mysqli_insert_id($conexion),
                        'nombre' => $form['nombre'],
                        'apellido' => $form['apellido'],
                        'cedula' => $form['cedula'],
                        'fecha_nacimiento' => $form['fecha_nacimiento'],
                        'email' => $email,
                    ];
                    unset($_SESSION['google_pending_profile']);
                    auth_set_user_session($user);
                    $_SESSION['google_auth_flash'] = [
                        'type' => 'success',
                        'message' => 'Tu cuenta CinePleX quedó creada con Google.',
                    ];
                    header('Location: login.php');
                    exit;
                }
            } catch (mysqli_sql_exception $e) {
                if (isset($stmtInsert) && $stmtInsert instanceof mysqli_stmt) {
                    mysqli_stmt_close($stmtInsert);
                }
                if ((int) $e->getCode() === 1062) {
                    $mensaje = 'El correo o la cédula ya están registrados. Inicia sesión o usa otros datos.';
                } else {
                    error_log('CinePleX Google profile creation failed: ' . $e->getMessage());
                    $mensaje = 'No se pudo crear tu cuenta. Inténtalo nuevamente.';
                }
            } catch (Throwable $e) {
                error_log('CinePleX Google profile creation failed: ' . $e->getMessage());
                $mensaje = 'No se pudo crear tu cuenta. Inténtalo nuevamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CinePleX - Completar perfil</title>
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="../assets/css/navbar.css?v=20261202-responsive-2">
  <link rel="stylesheet" href="../assets/css/auth.css?v=20261205">
  <link rel="stylesheet" href="../assets/css/footer.css">
  <style>
    .google-verified-email {
      margin-bottom: 1.2rem;
      padding: .85rem 1rem;
      border: 1px solid rgba(74, 222, 128, .28);
      border-radius: 12px;
      background: rgba(34, 197, 94, .08);
    }
    .google-verified-email span {
      display: block;
      margin-bottom: .25rem;
      color: var(--text-muted);
      font-size: .68rem;
      font-weight: 800;
      letter-spacing: .08em;
      text-transform: uppercase;
    }
    .google-verified-email strong {
      color: var(--text-white);
      font-size: .88rem;
      overflow-wrap: anywhere;
    }
    .google-profile-form .auth-input { padding-left: 1rem; }
  </style>
</head>
<body>
  <div id="app-navbar"></div>
  <main class="auth-wrapper">
    <div class="auth-container register-mode">
      <div class="auth-visual register-bg">
        <span class="auth-visual-badge">Google verificado</span>
        <div class="auth-visual-content">
          <h2>Tu cuenta está a un paso.</h2>
          <p>Completa tus datos para guardar tus entradas y disfrutar de todo CinePleX.</p>
        </div>
        <div class="auth-visual-footer">Tu próxima historia comienza aquí.</div>
      </div>
      <div class="auth-form-box">
        <div class="auth-header">
          <h1>Completa tu perfil</h1>
          <p>Google confirmó tu correo. Solo necesitamos los datos restantes de tu cuenta.</p>
        </div>
        <div class="google-verified-email">
          <span>Correo verificado</span>
          <strong><?= auth_h((string) $pendingProfile['email']) ?></strong>
        </div>
        <?php if ($mensaje !== ''): ?>
          <div class="auth-alert-<?= auth_h($tipoAlerta) ?>" role="alert"><?= auth_h($mensaje) ?></div>
        <?php endif; ?>
        <form action="google_complete_profile.php" method="POST" class="google-profile-form">
          <input type="hidden" name="csrf_token" value="<?= auth_h((string) $pendingProfile['csrf_token']) ?>">
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="googleNombre">Nombre</label>
              <input class="auth-input" id="googleNombre" name="nombre" type="text" minlength="2" maxlength="100" value="<?= auth_h($form['nombre']) ?>" autocomplete="given-name" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="googleApellido">Apellido</label>
              <input class="auth-input" id="googleApellido" name="apellido" type="text" minlength="2" maxlength="100" value="<?= auth_h($form['apellido']) ?>" autocomplete="family-name" required>
            </div>
          </div>
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="googleCedula">Cédula / Documento</label>
              <input class="auth-input" id="googleCedula" name="cedula" type="text" minlength="5" maxlength="20" value="<?= auth_h($form['cedula']) ?>" autocomplete="off" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="googleFecha">Fecha de nacimiento</label>
              <input class="auth-input" id="googleFecha" name="fecha_nacimiento" type="date" min="1900-01-01" max="<?= date('Y-m-d') ?>" value="<?= auth_h($form['fecha_nacimiento']) ?>" autocomplete="bday" required>
            </div>
          </div>
          <label class="terms-check">
            <input type="checkbox" name="terminos" value="1" required>
            <span>Acepto los <a href="#" onclick="event.preventDefault();">Términos y Condiciones</a> para crear mi cuenta.</span>
          </label>
          <button type="submit" class="btn-submit-auth">Crear cuenta y continuar</button>
        </form>
        <div class="auth-switch"><a href="login.php">Volver a iniciar sesión</a></div>
      </div>
    </div>
  </main>
  <div id="app-footer"></div>
  <script src="../assets/js/layout.js?v=20261202-responsive"></script>
</body>
</html>
