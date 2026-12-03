<?php
require_once 'auth_helpers.php';
auth_start_session();
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$orderCode = $_GET['codigo'] ?? '';
if (!is_string($orderCode) || !preg_match('/^CPX-[A-Z0-9]+$/', $orderCode)) {
    http_response_code(404);
    exit('Pedido no encontrado.');
}

require_once 'conexion.php';
$userId = (int) $_SESSION['usuario_id'];

function pedido_pdf_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

try {
    $stmt = mysqli_prepare(
        $conexion,
        'SELECT pe.id, pe.codigo, pe.estado, pe.metodo_pago, pe.subtotal, pe.tarifa,
                pe.total, pe.created_at, u.nombre, u.apellido, u.cedula
         FROM pedidos pe
         JOIN usuarios u ON u.id = pe.usuario_id
         WHERE pe.codigo = ? AND pe.usuario_id = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 'si', $orderCode, $userId);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$order) {
        http_response_code(404);
        exit('Pedido no encontrado.');
    }

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT b.codigo, b.asiento, b.estado, ipp.nombre_pelicula, ipp.fecha_funcion,
                TIME_FORMAT(ipp.hora_funcion, '%H:%i') AS hora_funcion, ipp.tipo_funcion,
                ipp.sala, ipp.imagen_url, ipp.precio_unitario
         FROM info_pedidos_peliculas ipp
         JOIN boletos b ON b.pedido_pelicula_id = ipp.id
         WHERE ipp.pedido_id = ?
         ORDER BY ipp.id, b.id"
    );
    mysqli_stmt_bind_param($stmt, 'i', $order['id']);
    mysqli_stmt_execute($stmt);
    $tickets = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare(
        $conexion,
        'SELECT nombre_snack, cantidad, precio_unitario, total
         FROM info_pedidos_snaks WHERE pedido_id = ? ORDER BY id'
    );
    mysqli_stmt_bind_param($stmt, 'i', $order['id']);
    mysqli_stmt_execute($stmt);
    $snacks = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
} catch (Throwable $error) {
    error_log('CinePleX order PDF lookup failed: ' . $error->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el comprobante. Inténtalo de nuevo.');
}

$ticketTypes = ['normal' => 'Estándar', 'vip' => 'VIP', '4d' => 'Experiencia 4D'];
$customerName = trim(($order['nombre'] ?? '') . ' ' . ($order['apellido'] ?? ''));
$filename = 'CinePleX_' . $order['codigo'] . '.pdf';
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Comprobante <?= pedido_pdf_escape($order['codigo']) ?> - CinePleX</title>
  <style>
    * { box-sizing: border-box; }
    body {
      background: #e5e7eb;
      color: #111827;
      font-family: Inter, Arial, sans-serif;
      margin: 0;
      padding: 28px 16px;
    }
    .pdf-actions {
      margin: 0 auto 16px;
      max-width: 760px;
      text-align: center;
    }
    .pdf-actions button {
      background: #6d28d9;
      border: 0;
      border-radius: 8px;
      color: #fff;
      cursor: pointer;
      font-size: 14px;
      font-weight: 800;
      padding: 12px 18px;
    }
    .pdf-actions button:disabled { opacity: .7; }
    .pdf-actions p { color: #475569; font-size: 13px; margin: 8px 0 0; }
    .pdf-document {
      background: #fff;
      margin: 0 auto;
      max-width: 760px;
      padding: 30px;
    }
    .pdf-header {
      align-items: center;
      border-bottom: 2px solid #6d28d9;
      display: flex;
      justify-content: space-between;
      margin-bottom: 16px;
      padding-bottom: 14px;
    }
    .brand {
      align-items: center;
      display: flex;
      gap: 9px;
    }
    .brand-mark {
      align-items: center;
      background: #6d28d9;
      border-radius: 8px;
      color: #fff;
      display: flex;
      font-size: 17px;
      font-weight: 900;
      height: 34px;
      justify-content: center;
      width: 34px;
    }
    .brand-name { font-size: 20px; font-weight: 900; }
    .brand-caption {
      color: #64748b;
      display: block;
      font-size: 9px;
      font-weight: 800;
      letter-spacing: .12em;
      margin-top: 2px;
      text-transform: uppercase;
    }
    .order-code { font-family: Consolas, monospace; font-size: 12px; font-weight: 800; }
    .order-summary {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 9px;
      display: grid;
      gap: 7px 20px;
      grid-template-columns: 1fr 1fr;
      margin-bottom: 18px;
      padding: 12px 14px;
    }
    .summary-line {
      display: flex;
      font-size: 11px;
      gap: 8px;
      justify-content: space-between;
    }
    .summary-line span { color: #64748b; }
    .summary-line strong { text-align: right; overflow-wrap: anywhere; }
    .ticket-voucher-card {
      background: #fff;
      border: 2px solid #09090b;
      border-radius: 14px;
      break-inside: avoid;
      margin: 14px 0;
      page-break-inside: avoid;
      padding: 18px 20px;
    }
    .ticket-heading {
      align-items: flex-start;
      border-bottom: 1px solid #e5e7eb;
      display: flex;
      justify-content: space-between;
      margin-bottom: 12px;
      padding-bottom: 11px;
    }
    .ticket-subtitle {
      color: #64748b;
      display: block;
      font-size: 9px;
      font-weight: 800;
      letter-spacing: .12em;
      margin-top: 2px;
      text-transform: uppercase;
    }
    .ticket-poster {
      border: 1px solid #d1d5db;
      border-radius: 6px;
      height: 76px;
      object-fit: cover;
      width: 54px;
    }
    .ticket-voucher-card h2 {
      font-size: 20px;
      letter-spacing: -.02em;
      margin: 0 0 9px;
    }
    .ticket-meta { color: #374151; font-size: 12px; line-height: 1.6; }
    .ticket-meta strong { color: #4c1d95; }
    .ticket-divider {
      border-top: 1px dashed #9ca3af;
      margin: 12px 0;
    }
    .ticket-details {
      display: grid;
      gap: 8px 20px;
      grid-template-columns: 1fr 1fr;
    }
    .ticket-qr-code {
      background: #fff;
      border: 1px solid #e5e7eb;
      border-radius: 6px;
      display: block;
      height: 100px;
      margin-top: 5px;
      padding: 2px;
      width: 100px;
    }
    .seat-number { color: #6d28d9; font-size: 22px; font-weight: 900; }
    .ticket-code {
      border: 1px solid #111827;
      border-radius: 7px;
      font-family: Consolas, monospace;
      font-size: 11px;
      overflow-wrap: anywhere;
      padding: 7px 9px;
    }
    .snack-section { margin: 18px 0; }
    .snack-section h2 { font-size: 15px; margin: 0 0 8px; }
    .snack-voucher-card {
      align-items: center;
      border: 2px solid #d97706;
      border-radius: 12px;
      break-inside: avoid;
      display: flex;
      gap: 18px;
      justify-content: space-between;
      margin: 18px 0;
      page-break-inside: avoid;
      padding: 16px;
    }
    .snack-voucher-card h2 { font-size: 17px; margin: 0 0 7px; }
    .snack-voucher-card p { color: #475569; font-size: 11px; margin: 0 0 8px; }
    .snack-order-code { font-family: Consolas, monospace; font-size: 12px; font-weight: 800; }
    .snack-qr {
      background: #fff;
      border-radius: 6px;
      flex: 0 0 130px;
      height: 130px;
      padding: 3px;
      width: 130px;
    }
    .snack-row {
      border-bottom: 1px solid #e5e7eb;
      display: flex;
      font-size: 11px;
      justify-content: space-between;
      padding: 8px 2px;
    }
    .totals {
      border-top: 2px solid #6d28d9;
      margin: 18px 0 0 auto;
      max-width: 280px;
      padding-top: 8px;
    }
    .totals .summary-line { padding: 4px 0; }
    .totals .total-line { font-size: 14px; font-weight: 900; }
    @media (max-width: 600px) {
      .pdf-document { padding: 18px; }
      .order-summary, .ticket-details { grid-template-columns: 1fr; }
      .summary-line { gap: 12px; }
    }
  </style>
</head>
<body>
  <div class="pdf-actions">
    <button id="downloadPdf" type="button">Descargar comprobante PDF</button>
    <p id="pdfStatus">Preparando el comprobante del pedido…</p>
  </div>

  <main id="pdfDocument" class="pdf-document">
    <header class="pdf-header">
      <div class="brand">
        <span class="brand-mark">X</span>
        <div>
          <span class="brand-name">CinePleX</span>
          <span class="brand-caption">Comprobante oficial de compra</span>
        </div>
      </div>
      <div class="order-code"><?= pedido_pdf_escape($order['codigo']) ?></div>
    </header>

    <section class="order-summary">
      <div class="summary-line"><span>Cliente</span><strong><?= pedido_pdf_escape($customerName) ?></strong></div>
      <div class="summary-line"><span>Cédula</span><strong><?= pedido_pdf_escape($order['cedula'] ?? '-') ?></strong></div>
      <div class="summary-line"><span>Fecha de compra</span><strong><?= pedido_pdf_escape($order['created_at']) ?></strong></div>
      <div class="summary-line"><span>Método de pago</span><strong><?= pedido_pdf_escape($order['metodo_pago']) ?></strong></div>
      <div class="summary-line"><span>Estado</span><strong><?= pedido_pdf_escape($order['estado'] === 'demo' ? 'Compra de demostración' : $order['estado']) ?></strong></div>
    </section>

    <?php foreach ($tickets as $ticket): ?>
      <?php
        $seat = (string) $ticket['asiento'];
        $row = substr($seat, 0, 1);
        $seatNumber = substr($seat, 1);
        $typeLabel = $ticketTypes[$ticket['tipo_funcion']] ?? $ticket['tipo_funcion'];
      ?>
      <article class="ticket-voucher-card">
        <div class="ticket-heading">
          <div class="brand">
            <span class="brand-mark">X</span>
            <div>
              <span class="brand-name">CinePleX</span>
              <span class="ticket-subtitle">Boleto de acceso oficial</span>
            </div>
          </div>
          <?php if (!empty($ticket['imagen_url'])): ?>
            <img class="ticket-poster" src="<?= pedido_pdf_escape($ticket['imagen_url']) ?>"
                 crossorigin="anonymous" alt="Póster <?= pedido_pdf_escape($ticket['nombre_pelicula']) ?>">
          <?php endif; ?>
        </div>
        <h2><?= pedido_pdf_escape($ticket['nombre_pelicula']) ?></h2>
        <div class="ticket-meta">
          <strong><?= pedido_pdf_escape($ticket['fecha_funcion']) ?> · <?= pedido_pdf_escape($ticket['hora_funcion']) ?></strong><br>
          <?= pedido_pdf_escape($ticket['sala']) ?> · <?= pedido_pdf_escape($typeLabel) ?>
        </div>
        <div class="ticket-divider"></div>
        <div class="ticket-details">
          <div>
            <div class="ticket-subtitle">Ubicación</div>
            <div class="seat-number">Fila <?= pedido_pdf_escape($row) ?> · Butaca <?= pedido_pdf_escape($seatNumber) ?></div>
          </div>
          <div>
            <div class="ticket-subtitle">Titular</div>
            <strong><?= pedido_pdf_escape($customerName) ?></strong><br>
            C.I. <?= pedido_pdf_escape($order['cedula'] ?? '-') ?>
          </div>
          <div>
            <div class="ticket-subtitle">Código de acceso</div>
            <div class="ticket-code"><?= pedido_pdf_escape($ticket['codigo']) ?></div>
          </div>
          <div>
            <div class="ticket-subtitle">Precio de entrada</div>
            <strong>$<?= number_format((float) $ticket['precio_unitario'], 2) ?> USD</strong><br>
            Pedido <?= pedido_pdf_escape($order['codigo']) ?>
          </div>
          <div class="ticket-qr">
            <div class="ticket-subtitle">QR de acceso</div>
            <div class="ticket-qr-code"
                 data-qr-payload="<?= pedido_pdf_escape('CINEPLEX-TICKET:' . $ticket['codigo']) ?>"
                 data-qr-size="96"
                 aria-label="QR del boleto <?= pedido_pdf_escape($ticket['codigo']) ?>"></div>
          </div>
        </div>
      </article>
    <?php endforeach; ?>

    <?php if ($snacks): ?>
      <article class="snack-voucher-card">
        <div>
          <span class="ticket-subtitle">Voucher oficial de caramelería</span>
          <h2>Retiro de pedido</h2>
          <p>Presenta este QR al personal para retirar los productos de tu pedido.</p>
          <div class="snack-order-code"><?= pedido_pdf_escape($order['codigo']) ?></div>
        </div>
        <div class="snack-qr"
             data-qr-payload="<?= pedido_pdf_escape('CINEPLEX-SNACKS:' . $order['codigo']) ?>"
             data-qr-size="124"
             aria-label="QR para retirar el pedido de caramelería"></div>
      </article>
      <section class="snack-section">
        <h2>Caramelería del pedido</h2>
        <?php foreach ($snacks as $snack): ?>
          <div class="snack-row">
            <span><?= (int) $snack['cantidad'] ?> × <?= pedido_pdf_escape($snack['nombre_snack']) ?></span>
            <strong>$<?= number_format((float) $snack['total'], 2) ?> USD</strong>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <section class="totals">
      <div class="summary-line"><span>Subtotal</span><strong>$<?= number_format((float) $order['subtotal'], 2) ?> USD</strong></div>
      <div class="summary-line"><span>Tarifa de servicio</span><strong>$<?= number_format((float) $order['tarifa'], 2) ?> USD</strong></div>
      <div class="summary-line total-line"><span>Total</span><strong>$<?= number_format((float) $order['total'], 2) ?> USD</strong></div>
    </section>
  </main>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <script>
    const downloadButton = document.getElementById('downloadPdf');
    const statusText = document.getElementById('pdfStatus');
    const documentContent = document.getElementById('pdfDocument');
    const pdfFilename = <?= json_encode($filename, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function renderOrderQrs() {
      const qrContainers = Array.from(document.querySelectorAll('[data-qr-payload]'));
      if (!qrContainers.length) return true;
      if (typeof window.QRCode !== 'function') {
        console.error('No se pudo cargar el generador local de códigos QR.');
        statusText.textContent = 'No se pudieron preparar los códigos QR. Recarga la página para volver a intentar.';
        return false;
      }

      try {
        qrContainers.forEach((container) => {
          const size = Number(container.dataset.qrSize) || 120;
          new window.QRCode(container, {
            text: container.dataset.qrPayload,
            width: size,
            height: size,
            correctLevel: window.QRCode.CorrectLevel.M
          });
        });
        return true;
      } catch (error) {
        console.error('No se pudieron generar los códigos QR del comprobante.', error);
        statusText.textContent = 'No se pudieron generar los códigos QR. Recarga la página para volver a intentar.';
        return false;
      }
    }

    const qrReady = renderOrderQrs();
    downloadButton.disabled = !qrReady;

    async function downloadOrderPdf() {
      if (!qrReady) return;
      if (typeof window.html2pdf !== 'function') {
        statusText.textContent = 'No se pudo cargar el generador. Usa el botón para reintentar.';
        return;
      }

      downloadButton.disabled = true;
      statusText.textContent = 'Generando tu comprobante…';
      try {
        await window.html2pdf().set({
          margin: [0.3, 0.4, 0.4, 0.4],
          filename: pdfFilename,
          image: { type: 'jpeg', quality: 0.98 },
          html2canvas: {
            scale: 2,
            useCORS: true,
            scrollY: 0,
            scrollX: 0,
            backgroundColor: '#ffffff',
            logging: false
          },
          jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' },
          pagebreak: { mode: ['css', 'legacy'], avoid: '.ticket-voucher-card' }
        }).from(documentContent).save();
        statusText.textContent = 'El comprobante se descargó correctamente.';
      } catch (error) {
        console.error('No se pudo descargar el comprobante.', error);
        statusText.textContent = 'No se pudo generar el PDF. Presiona el botón para volver a intentar.';
        downloadButton.disabled = false;
      }
    }

    downloadButton.addEventListener('click', downloadOrderPdf);
    window.addEventListener('load', () => {
      if (qrReady) window.setTimeout(downloadOrderPdf, 200);
    });
  </script>
</body>
</html>
