<?php
require_once 'auth_helpers.php';
auth_start_session();
if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'conexion.php';
require_once 'reembolso_helpers.php';
$adminUserId = (int) $_SESSION['usuario_id'];
if (reembolso_current_role($conexion, $adminUserId) !== 'admin') {
    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    exit('<!DOCTYPE html><html lang="es"><meta charset="UTF-8"><title>Acceso denegado</title><body><h1>Acceso denegado</h1><p>Esta sección es solo para administradores.</p><a href="perfil.html">Volver a tu espacio personal</a></body></html>');
}
if (empty($_SESSION['cineplex_reembolsos_csrf'])) {
    $_SESSION['cineplex_reembolsos_csrf'] = bin2hex(random_bytes(32));
}
$adminName = trim((string) ($_SESSION['usuario_nombre'] ?? '') . ' ' . (string) ($_SESSION['usuario_apellido'] ?? ''));
$adminInitials = strtoupper(substr((string) ($_SESSION['usuario_nombre'] ?? 'A'), 0, 1)
    . substr((string) ($_SESSION['usuario_apellido'] ?? 'D'), 0, 1));
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= auth_h($_SESSION['cineplex_reembolsos_csrf']) ?>">
  <title>CinePleX - Administración</title>
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="../assets/css/navbar.css?v=20261202-responsive-2">
  <link rel="stylesheet" href="../assets/css/footer.css">
  <link rel="stylesheet" href="../assets/css/admin.css?v=20261202-sales-chart">
</head>

<body class="admin-page">
  <div id="app-navbar"></div>

  <main class="admin-shell">
    <aside class="admin-sidebar" aria-label="Navegación de administración">
      <div class="admin-sidebar-heading">
        <span class="admin-sidebar-mark">X</span>
        <div><strong>Administración</strong><small>Panel de control</small></div>
      </div>
      <nav class="admin-nav">
        <button class="admin-nav-link active" data-view="overview"><span>◫</span> Resumen</button>
        <p class="admin-nav-label">OPERACIONES</p>
        <button class="admin-nav-link" data-view="movies"><span>▣</span> Películas y funciones</button>
        <button class="admin-nav-link" data-view="rooms"><span>▤</span> Salas y asientos</button>
        <button class="admin-nav-link" data-view="concessions"><span>◈</span> Dulcería e inventario</button>
        <button class="admin-nav-link" data-view="refunds"><span>↩</span> Devoluciones</button>
        <p class="admin-nav-label">PERSONAS Y CONTROL</p>
        <button class="admin-nav-link" data-view="customers"><span>♙</span> Clientes y personal</button>
        <button class="admin-nav-link" data-view="audit"><span>≡</span> Auditoría</button>
        <button class="admin-nav-link" data-view="reports"><span>▥</span> Reportes y ventas</button>
        <button class="admin-nav-link" data-view="age-checks"><span>▧</span> Verificación de edad</button>
        <button class="admin-nav-link" data-view="settings"><span>⚙</span> Ajustes del sistema</button>
      </nav>
      <a class="admin-back-link" href="perfil.html">← Volver al perfil</a>
    </aside>

    <div class="admin-main">
      <header class="admin-topbar">
        <div>
          <span class="admin-eyebrow">CINEPLEX · OPERACIONES</span>
          <h1 id="pageTitle">Resumen general</h1>
        </div>
        <div class="admin-topbar-actions">
          <span class="admin-connected-pill"><i></i> Panel conectado a la base de datos</span>
          <span class="admin-user-chip"><span
              class="admin-user-avatar"><?= auth_h($adminInitials) ?></span><span><?= auth_h($adminName) ?><small>Admin</small></span></span>
        </div>
      </header>

      <section class="admin-view active" id="view-overview">
        <div class="admin-welcome">
          <div>
            <p class="admin-eyebrow">CENTRO DE CONTROL</p>
            <h2>Todo el cine, en un solo lugar.</h2>
            <p>Resumen actualizado con películas, funciones, pedidos y ventas registrados.</p>
          </div>
          <button class="admin-button primary" data-action="navigate" data-target="movies">＋ Crear película</button>
        </div>
        <div class="admin-stat-grid" id="overviewStats"></div>
        <div class="admin-overview-grid">
          <article class="admin-card">
            <div class="admin-card-heading">
              <div>
                <h3>Próximas funciones</h3>
                <p>Funciones activas y futuras</p>
              </div><button class="admin-button quiet" data-action="navigate" data-target="movies">Ver programación
                →</button>
            </div>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Película</th>
                    <th>Sala</th>
                    <th>Fecha y hora</th>
                    <th>Estado</th>
                  </tr>
                </thead>
                <tbody id="overviewScreenings"></tbody>
              </table>
            </div>
          </article>
          <article class="admin-card">
            <div class="admin-card-heading">
              <div>
                <h3>Alertas de inventario</h3>
                <p>Productos por debajo del mínimo configurado</p>
              </div><button class="admin-button quiet" data-action="navigate" data-target="concessions">Ver inventario
                →</button>
            </div>
            <div class="admin-alert-list" id="overviewAlerts"></div>
          </article>
          <article class="admin-card">
            <div class="admin-card-heading">
              <div>
                <h3>Actividad reciente</h3>
                <p>Últimos cambios registrados en la base de datos</p>
              </div><button class="admin-button quiet" data-action="navigate" data-target="audit">Ver bitácora
                →</button>
            </div>
            <div class="admin-activity-list" id="overviewActivity"></div>
          </article>
          <article class="admin-card admin-card-highlight">
            <span class="admin-status-orb"></span>
            <p class="admin-eyebrow">ESTADO DE LA PLATAFORMA</p>
            <h3>Panel conectado y operativo</h3>
            <p>La gestión del cine está conectada a la base de datos. PayPal y el asistente de IA requieren configurar sus proveedores.</p>
            <button class="admin-button secondary" data-action="navigate" data-target="settings">Configurar sistema
              →</button>
          </article>
        </div>
      </section>

      <section class="admin-view" id="view-movies">
        <div class="admin-section-intro">
          <div>
            <p class="admin-eyebrow">CATÁLOGO Y CARTELERA</p>
            <h2>Películas y funciones</h2>
            <p>Gestiona publicaciones, tráilers, estado de cartelera y horarios por sala.</p>
          </div><button class="admin-button primary" data-action="add-movie">＋ Nueva película</button>
        </div>
        <article class="admin-card">
          <div class="admin-card-heading">
            <div>
              <h3>Catálogo de películas</h3>
              <p>Las películas con compras históricas se archivan para conservar pedidos y boletos.</p>
            </div><input class="admin-search" id="movieSearch" type="search" placeholder="Buscar película...">
          </div>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Película</th>
                  <th>Estado</th>
                  <th>Tráiler</th>
                  <th>Funciones / boletos</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody id="moviesTable"></tbody>
            </table>
          </div>
        </article>
        <article class="admin-card admin-spaced">
          <div class="admin-card-heading">
            <div>
              <h3>Programación de funciones</h3>
              <p>Estándar, VIP y 4D · idioma, subtítulos, fecha, hora y precio.</p>
            </div><button class="admin-button primary" data-action="add-screening">＋ Programar función</button>
          </div>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Película</th>
                  <th>Sala / formato</th>
                  <th>Fecha y hora</th>
                  <th>Precio</th>
                  <th>Boletos</th>
                  <th>Estado</th>
                  <th>Acción</th>
                </tr>
              </thead>
              <tbody id="screeningsTable"></tbody>
            </table>
          </div>
        </article>
      </section>

      <section class="admin-view" id="view-rooms">
        <div class="admin-section-intro">
          <div>
            <p class="admin-eyebrow">INFRAESTRUCTURA</p>
            <h2>Salas y asientos</h2>
            <p>Gestiona las salas, el mapa de asientos y los boletos activos de cada función.</p>
          </div><button class="admin-button primary" data-action="add-room">＋ Nueva sala</button>
        </div>
        <div class="admin-room-grid" id="roomsGrid"></div>
        <article class="admin-card admin-spaced">
          <div class="admin-card-heading">
            <div>
              <h3>Boletos activos por función</h3>
              <p>Cancelar un boleto libera su asiento; el reembolso se gestiona por separado.</p>
            </div>
          </div>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Cliente</th>
                  <th>Película / función</th>
                  <th>Sala / asiento</th>
                  <th>Boleto</th>
                  <th>Acción</th>
                </tr>
              </thead>
              <tbody id="roomTicketsTable"></tbody>
            </table>
          </div>
        </article>
      </section>

      <section class="admin-view" id="view-concessions">
        <div class="admin-section-intro">
          <div>
            <p class="admin-eyebrow">DULCERÍA</p>
            <h2>Productos e inventario</h2>
            <p>Productos, combos, existencias y niveles mínimos de alerta.</p>
          </div><button class="admin-button primary" data-action="add-product">＋ Nuevo producto o combo</button>
        </div>
        <article class="admin-card">
          <div class="admin-card-heading">
            <div>
              <h3>Inventario de dulcería</h3>
              <p>“En carritos” cuenta la actividad de los últimos 15 minutos; el stock baja al pagar.</p>
            </div>
            <div class="admin-table-filters">
              <select class="admin-inline-select" id="productTypeFilter" aria-label="Filtrar por tipo">
                <option value="">Todos los tipos</option>
                <option value="Producto">Productos</option>
                <option value="Combo">Combos</option>
              </select>
              <input class="admin-search" id="productSearch" type="search" placeholder="Buscar producto...">
            </div>
          </div>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Producto / combo</th>
                  <th>Tipo</th>
                  <th>Stock</th>
                  <th>En carritos (15 min)</th>
                  <th>Mínimo</th>
                  <th>Precio</th>
                  <th>Alerta</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody id="productsTable"></tbody>
            </table>
          </div>
        </article>
      </section>

      <section class="admin-view" id="view-refunds">
        <div class="admin-section-intro">
          <div>
            <p class="admin-eyebrow">ATENCIÓN AL CLIENTE</p>
            <h2>Devoluciones y reembolsos</h2>
            <p>Revisa solicitudes reales; cada boleto puede tener una decisión distinta. Aceptar registra la aprobación, pero no transfiere dinero automáticamente.</p>
          </div>
        </div>
        <article class="admin-card">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Solicitud y boleto</th>
                  <th>Cliente</th>
                  <th>Motivo</th>
                  <th>Monto</th>
                  <th>Estado</th>
                  <th>Acción</th>
                </tr>
              </thead>
              <tbody id="refundsTable"></tbody>
            </table>
          </div>
        </article>
      </section>

      <section class="admin-view" id="view-customers">
        <div class="admin-section-intro">
          <div>
            <p class="admin-eyebrow">ACCESOS Y CUENTAS</p>
            <h2>Clientes y personal</h2>
            <p>Desactiva cuentas sin borrar su historial y gestiona los roles del personal.</p>
          </div><button class="admin-button primary" data-action="add-customer">＋ Crear cuenta</button>
        </div>
        <article class="admin-card">
          <div class="admin-card-heading">
            <div>
              <h3>Clientes</h3>
              <p>Editar cuentas o desactivarlas sin borrar sus compras, boletos ni movimientos.</p>
            </div><input class="admin-search" id="userSearch" type="search" placeholder="Buscar cliente...">
          </div>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Cliente</th>
                  <th>Correo</th>
                  <th>Cédula</th>
                  <th>Registro</th>
                  <th>Estado</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody id="customersTable"></tbody>
            </table>
          </div>
        </article>
        <article class="admin-card admin-spaced">
          <div class="admin-card-heading">
            <div>
              <h3>Personal y roles</h3>
              <p>La cédula no se puede cambiar. Se conserva al editar una cuenta.</p>
            </div>
          </div>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Nombre</th>
                  <th>Correo</th>
                  <th>Rol</th>
                  <th>Estado</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody id="staffTable"></tbody>
            </table>
          </div>
        </article>
      </section>

      <section class="admin-view" id="view-audit">
        <div class="admin-section-intro">
          <div>
            <p class="admin-eyebrow">TRAZABILIDAD</p>
            <h2>Auditoría del personal</h2>
            <p>Registro permanente de cambios administrativos.</p>
          </div><button class="admin-button secondary" data-action="export-audit">Descargar CSV</button>
        </div>
        <article class="admin-card">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Fecha y hora</th>
                  <th>Actor</th>
                  <th>Acción</th>
                  <th>Detalle</th>
                </tr>
              </thead>
              <tbody id="auditTable"></tbody>
            </table>
          </div>
        </article>
      </section>

      <section class="admin-view" id="view-reports">
        <div class="admin-section-intro">
          <div>
            <p class="admin-eyebrow">ANÁLISIS DE NEGOCIO</p>
            <h2>Reportes y ventas</h2>
            <p>Pedidos pagados, pendientes y cancelados; los ingresos excluyen las compras de prueba.</p>
          </div><div class="admin-row-actions">
            <button class="admin-button secondary" data-action="refresh-report">Actualizar</button>
            <button class="admin-button secondary" data-action="export-report">Descargar reporte CSV</button>
          </div>
        </div>
        <div class="admin-stat-grid" id="reportStats"></div>
        <article class="admin-card">
          <div class="admin-card-heading">
            <div>
              <h3>Resumen financiero</h3>
              <p>Importes de los últimos 30 días; las compras de prueba y los pedidos pendientes no son ingresos reales.</p>
            </div>
          </div>
          <div class="admin-report-legend" aria-label="Leyenda del gráfico">
            <span><i class="admin-report-swatch real"></i> Ingresos reales</span>
            <span><i class="admin-report-swatch test"></i> Compras de prueba</span>
            <span><i class="admin-report-swatch pending"></i> Pendiente de cobro</span>
          </div>
          <div class="admin-report-bars" id="reportBars"></div>
        </article>
        <p class="admin-footnote">Las compras de prueba local no se cuentan como ingresos reales.</p>
      </section>

      <section class="admin-view" id="view-age-checks">
        <div class="admin-section-intro">
          <div>
            <p class="admin-eyebrow">CONTROL DE ACCESO</p>
            <h2>Verificación de edad</h2>
            <p>Revisión manual basada en la fecha de nacimiento registrada. No se guardan imágenes de documentos.</p>
          </div>
        </div>
        <article class="admin-card">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Fecha</th>
                  <th>Cuenta</th>
                  <th>Edad calculada</th>
                  <th>Resultado</th>
                  <th>Revisión</th>
                </tr>
              </thead>
              <tbody id="ageTable"></tbody>
            </table>
          </div>
        </article>
      </section>

      <section class="admin-view" id="view-settings">
        <div class="admin-section-intro">
          <div>
            <p class="admin-eyebrow">CONFIGURACIÓN</p>
            <h2>Ajustes del sistema</h2>
            <p>Preferencias operativas persistidas en la base de datos. Las credenciales de proveedores no se guardan aquí.</p>
          </div>
        </div>
        <form class="admin-card admin-settings-form" id="settingsForm">
          <div class="admin-card-heading">
            <div>
              <h3>Pasarela de pagos</h3>
              <p>La conexión se verifica con la configuración privada de PayPal.</p>
            </div><span class="admin-badge warning">Credenciales fuera del panel</span>
          </div>
          <label class="admin-form-field">Proveedor de pasarela<select name="gateway">
              <option>PayPal</option>
            </select></label>
          <label class="admin-form-field">Umbral global de alerta de stock<input name="defaultStockThreshold"
              type="number" min="0" required></label>
          <label class="admin-checkbox"><input name="maintenanceMode" type="checkbox"> Mostrar           modo de mantenimiento</label>
          <div class="admin-form-actions"><button class="admin-button primary" type="submit">Guardar
          ajustes</button><button class="admin-button secondary" type="button" data-action="test-gateway">Probar conexión con PayPal</button></div>
        </form>
        <article class="admin-card admin-spaced">
          <div class="admin-card-heading">
            <div>
              <h3>Persistencia y seguridad</h3>
              <p>Las configuraciones y operaciones administrativas se guardan en la base de datos.</p>
            </div>
          </div>
        </article>
      </section>
    </div>
  </main>

  <div class="admin-toast" id="adminToast" role="status" aria-live="polite"></div>
  <div id="adminModal"></div>
  <div id="app-footer"></div>
  <script src="../assets/js/layout.js?v=20261202-responsive"></script>
  <script src="../assets/js/admin.js?v=20261202-inventory-alerts"></script>
</body>

</html>