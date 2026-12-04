<?php
require_once 'auth_helpers.php';
auth_start_session();
if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
if (empty($_SESSION['cineplex_reembolsos_csrf'])) {
    $_SESSION['cineplex_reembolsos_csrf'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= auth_h($_SESSION['cineplex_reembolsos_csrf']) ?>">
  <title>CinePleX - Solicitar reembolso</title>
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="../assets/css/navbar.css?v=20261202-responsive-2">
  <style>
    .refund-main { width: min(1050px, calc(100% - 32px)); margin: 3rem auto 5rem; color: var(--text-primary, #f8fafc); }
    .refund-header { margin-bottom: 1.5rem; }
    .refund-header h1 { margin: 0 0 .45rem; font-size: clamp(1.7rem, 4vw, 2.4rem); }
    .refund-header p, .refund-muted { color: var(--text-muted, #a1a1aa); }
    .refund-grid { display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(280px, .7fr); gap: 1.25rem; align-items: start; }
    .refund-card { padding: 1.4rem; border: 1px solid rgba(148, 163, 184, .2); border-radius: 1.25rem; background: rgba(18, 18, 27, .94); }
    .refund-card h2 { margin: 0 0 .4rem; font-size: 1.15rem; }
    .refund-ticket-list, .refund-request-list { display: grid; gap: .75rem; margin-top: 1rem; }
    .refund-ticket { display: flex; gap: .85rem; align-items: flex-start; padding: 1rem; border: 1px solid rgba(148, 163, 184, .2); border-radius: .9rem; background: rgba(255,255,255,.025); }
    .refund-ticket input { margin-top: .25rem; accent-color: #8b5cf6; }
    .refund-ticket-copy { display: grid; gap: .3rem; min-width: 0; }
    .refund-ticket-copy strong { overflow-wrap: anywhere; }
    .refund-ticket-copy small, .refund-request-ticket { color: var(--text-muted, #a1a1aa); }
    .refund-field { display: grid; gap: .45rem; margin-top: 1rem; }
    .refund-field label { font-size: .85rem; font-weight: 700; }
    .refund-field select, .refund-field textarea { width: 100%; padding: .8rem .9rem; border: 1px solid rgba(148, 163, 184, .25); border-radius: .75rem; color: #f8fafc; background: #181822; }
    .refund-field textarea { min-height: 110px; resize: vertical; }
    .refund-button { display: inline-flex; align-items: center; justify-content: center; width: 100%; margin-top: 1rem; padding: .9rem 1rem; border: 0; border-radius: .8rem; color: white; font-weight: 800; background: #6d28d9; cursor: pointer; }
    .refund-button:disabled { opacity: .6; cursor: wait; }
    .refund-message { min-height: 1.4rem; margin-top: .75rem; font-size: .9rem; }
    .refund-message.error { color: #fca5a5; }
    .refund-message.success { color: #86efac; }
    .refund-status { display: inline-block; padding: .2rem .55rem; border-radius: 999px; font-size: .75rem; font-weight: 800; background: rgba(139, 92, 246, .16); color: #c4b5fd; }
    .refund-request { padding: 1rem; border: 1px solid rgba(148, 163, 184, .2); border-radius: .9rem; }
    .refund-request-head { display: flex; justify-content: space-between; gap: .75rem; align-items: center; }
    .refund-request-ticket { margin-top: .7rem; font-size: .85rem; }
    .refund-empty { padding: 1rem; border-radius: .8rem; background: rgba(255,255,255,.035); color: var(--text-muted, #a1a1aa); }
    @media (max-width: 760px) { .refund-grid { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div id="app-navbar"></div>
  <main class="refund-main">
    <header class="refund-header">
      <p class="profile-page-eyebrow">CinePleX Club</p>
      <h1>Solicitar reembolso</h1>
      <p>Selecciona uno o varios boletos en una sola solicitud. El equipo revisará cada boleto por separado.</p>
    </header>

    <div class="refund-grid">
      <section class="refund-card">
        <h2>Boletos disponibles</h2>
        <p class="refund-muted">Solo aparecen boletos pagados, activos y de funciones futuras. Puedes seleccionar hasta 20.</p>
        <form id="refundRequestForm">
          <div id="eligibleTickets" class="refund-ticket-list" aria-live="polite">
            <p class="refund-empty">Cargando tus boletos...</p>
          </div>
          <div class="refund-field">
            <label for="refundReason">Motivo de la solicitud</label>
            <select id="refundReason" name="motivo" required>
              <option value="">Selecciona un motivo</option>
              <option value="funcion_cancelada">Función cancelada</option>
              <option value="cambio_horario">Cambio de horario</option>
              <option value="compra_duplicada">Compra duplicada</option>
              <option value="otro">Otro</option>
            </select>
          </div>
          <div class="refund-field">
            <label for="refundDescription">Detalles (opcional, obligatorio si eliges “Otro”)</label>
            <textarea id="refundDescription" name="descripcion" maxlength="1000" placeholder="Cuéntanos brevemente qué ocurrió."></textarea>
          </div>
          <button id="submitRefundRequest" class="refund-button" type="submit">Enviar solicitud</button>
          <p id="refundFormMessage" class="refund-message" role="status" aria-live="polite"></p>
        </form>
        <p class="refund-muted">“Aceptado” indica que el administrador aprobó la solicitud; la devolución del dinero se gestiona por separado.</p>
      </section>

      <section class="refund-card">
        <h2>Mis solicitudes</h2>
        <p class="refund-muted">Consulta el estado de cada boleto enviado.</p>
        <div id="refundRequests" class="refund-request-list" aria-live="polite">
          <p class="refund-empty">Cargando solicitudes...</p>
        </div>
      </section>
    </div>
  </main>
  <script src="../assets/js/layout.js?v=20261202-responsive"></script>
  <script src="../assets/js/solicitudes-reembolso.js"></script>
</body>
</html>
