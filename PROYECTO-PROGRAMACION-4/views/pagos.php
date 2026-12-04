<?php
require_once 'auth_helpers.php';
auth_start_session();
require_once 'checkout_helpers.php';
require_once 'paypal_helpers.php';

if (empty($_SESSION['cineplex_paypal_csrf'])) {
  $_SESSION['cineplex_paypal_csrf'] = bin2hex(random_bytes(32));
}
$showTestPaymentButton = cineplex_is_local_test_request() && !empty($_SESSION['usuario_id']);

$paypalClientId = '';
$paypalServerApi = false;
$paypalConfigError = '';
try {
  $paypalConfig = cineplex_paypal_config();
  $paypalClientId = $paypalConfig['client_id'];
  $paypalServerApi = !empty($paypalConfig['server_api']);
} catch (Throwable $e) {
  error_log('CinePleX PayPal configuration is unavailable: ' . $e->getMessage());
  $paypalConfigError = 'PayPal no está configurado. Agrega credenciales de Sandbox en config/api.local.php.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CinePleX - Pasarela de Pago & Facturación</title>

  <!-- Global & Navbar System del Proyecto -->
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="../assets/css/navbar.css?v=20261202-responsive-2">
  <link rel="stylesheet" href="../assets/css/pagos.css">
  <meta name="csrf-token" content="<?= auth_h($_SESSION['cineplex_paypal_csrf']) ?>">

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  
  <!-- Google Material Symbols Outlined -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
  
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <?php if ($paypalClientId !== ''): ?>
    <script src="https://www.paypal.com/sdk/js?client-id=<?= rawurlencode($paypalClientId) ?>&currency=USD<?= $paypalServerApi ? '&intent=capture&disable-funding=card,credit,paylater,venmo' : '' ?>"></script>
  <?php endif; ?>

  <script>
    // Inicialización inmediata del tema (Dark / Light) sin parpadeos
    (function() {
      const savedTheme = localStorage.getItem('theme') || 'dark';
      if (savedTheme === 'light') {
        document.documentElement.setAttribute('data-theme', 'light');
        document.documentElement.classList.remove('dark');
      } else {
        document.documentElement.removeAttribute('data-theme');
        document.documentElement.classList.add('dark');
      }
    })();

    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            brand: {
              DEFAULT: '#6d28d9',
              hover: '#6B21A8',
              accent: '#0686D4',
            }
          },
          fontFamily: {
            sans: ['Inter', 'sans-serif'],
          }
        }
      }
    }
  </script>

  <style>
    body {
      background-color: var(--bg-main, #0c0c11);
      color: var(--text-white, #ffffff);
      font-family: 'Inter', sans-serif;
      transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* Stepper connectors */
    .stepper-connector {
      flex: 1;
      height: 2px;
      background-color: #23232c;
      margin: 0 0.8rem;
    }
    .stepper-connector.completed {
      background-color: #6d28d9;
    }

    .payment-option-card {
      transition: all 0.25s ease;
      cursor: pointer;
    }
    .payment-option-card.selected {
      border-color: #8b5cf6 !important;
      background: linear-gradient(145deg, rgba(30, 16, 53, 0.9) 0%, rgba(18, 9, 36, 0.95) 100%) !important;
      box-shadow: 0 0 20px rgba(168, 85, 247, 0.35);
    }

    @media print {
      body {
        background: #ffffff !important;
        color: #000000 !important;
      }
      #app-navbar, .navbar, .stepper-connector, .max-w-xl, a, button {
        display: none !important;
      }
      #checkoutSuccessSection {
        display: block !important;
      }
      .ticket-voucher-card {
        box-shadow: none !important;
        border: 2px solid #000 !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
      }
    }

    .ticket-voucher-card {
      page-break-inside: avoid !important;
      break-inside: avoid !important;
    }
  </style>
</head>
<body class="pagos-page min-h-screen flex flex-col justify-between selection:bg-[#6d28d9] selection:text-white">

  <!-- ================= NAVBAR OFICIAL (INTACTO) ================= -->
  <div id="app-navbar"></div>

  <!-- ================= CONTENIDO PRINCIPAL ================= -->
  <main class="max-w-[1280px] w-full mx-auto px-6 pt-10 pb-20 flex-grow">

    <!-- STEPPER DE COMPRA -->
    <div class="max-w-xl mx-auto flex items-center justify-between mb-8">
      <!-- Paso 1: Entradas -->
      <div class="flex items-center">
        <div class="w-9 h-9 rounded-full bg-[#3b1778] text-white font-extrabold text-xs flex items-center justify-center border border-purple-600">
          1
        </div>
      </div>
      <div class="stepper-connector completed"></div>

      <!-- Paso 2: Snacks -->
      <div class="flex items-center">
        <div class="w-9 h-9 rounded-full bg-[#3b1778] text-white font-extrabold text-xs flex items-center justify-center border border-purple-600">
          2
        </div>
      </div>
      <div class="stepper-connector completed"></div>

      <!-- Paso 3: Pago (Activo) -->
      <div class="flex items-center">
        <div id="step3Ind" class="w-9 h-9 rounded-full bg-[#6d28d9] text-white font-extrabold text-xs flex items-center justify-center shadow-md shadow-black/40 border-2 border-[#8b5cf6]/60">
          3
        </div>
      </div>
      <div class="stepper-connector" id="conn3"></div>

      <!-- Paso 4: Boletos -->
      <div class="flex items-center">
        <div id="step4Ind" class="w-9 h-9 rounded-full bg-[#180e28] text-gray-400 font-extrabold text-xs flex items-center justify-center border border-[#282836]">
          4
        </div>
      </div>
    </div>


    <!-- ================= CONTENEDOR DE PAGO Y FACTURACIÓN ================= -->
    <div id="checkoutMainSection" class="bg-[#14141a] border border-[#242430] rounded-3xl p-6 sm:p-10 shadow-2xl">
      
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

        <!-- ================= COLUMNA IZQUIERDA: MÉTODOS DE PAGO ================= -->
        <div class="lg:col-span-7 space-y-6">
          <div>
            <div class="flex items-center space-x-2.5 mb-2">
              <span class="w-1.5 h-6 bg-[#6d28d9] rounded-full inline-block"></span>
              <h2 class="text-xl font-black uppercase tracking-wider text-white">
                MÉTODOS DE PAGO DISPONIBLES
              </h2>
            </div>
            <p class="text-gray-400 text-xs">
              Completa tu compra de forma segura con PayPal:
            </p>
          </div>

          <!-- Selector de Métodos (Pills / Cards) -->
          <div class="grid grid-cols-1 gap-3">
            
            <div class="payment-option-card selected bg-[#0e0e13] border border-[#20202a] p-4 rounded-2xl flex flex-col items-center text-center">
              <span class="material-symbols-outlined text-2xl mb-1 text-blue-400">payments</span>
              <h4 class="text-white font-bold text-xs">PayPal</h4>
              <span class="text-[10px] text-blue-400 mt-1">Pago Internacional USD</span>
            </div>

          </div>

          <div class="space-y-4 pt-2">
            <div class="bg-[#0e0e13] border border-[#20202a] rounded-2xl p-5 space-y-4 text-center">
              <p class="text-xs text-gray-300">
                Aprueba el pago desde tu cuenta PayPal. No guardamos los datos de tu cuenta.
              </p>
              <?php if ($paypalConfigError !== ''): ?>
                <p class="text-sm text-amber-300"><?= auth_h($paypalConfigError) ?></p>
              <?php else: ?>
                <p id="paypalUnavailableNotice" class="hidden text-sm text-amber-300">
                  No se pudo cargar PayPal. Comprueba tu conexión e inténtalo nuevamente.
                </p>
              <?php endif; ?>
              <div id="paypal-button-container" class="max-w-sm mx-auto"></div>
              <?php if ($showTestPaymentButton): ?>
                <div class="mx-auto max-w-sm border-t border-[#292936] pt-4">
                  <button
                    id="local-test-payment-button"
                    type="button"
                    class="w-full rounded-xl border border-amber-500/50 bg-amber-500/10 px-4 py-3 text-sm font-bold text-amber-200 transition hover:bg-amber-500/20"
                  >
                    Completar compra de prueba
                  </button>
                  <p class="mt-2 text-xs text-amber-200/80">
                    Solo pruebas locales: registra el pedido y descuenta los snacks del inventario, sin cobrar ni abrir PayPal.
                  </p>
                </div>
              <?php endif; ?>
            </div>
          </div>
      

        </div>


        <!-- ================= COLUMNA DERECHA: RESUMEN DE COMPRA & DATOS DEL CLIENTE ================= -->
        <div class="lg:col-span-5 flex flex-col justify-between space-y-6">
          
          <div>
            <div class="flex items-center space-x-2.5 mb-2">
              <span class="w-1.5 h-6 bg-[#6d28d9] rounded-full inline-block"></span>
              <h2 class="text-xl font-black uppercase tracking-wider text-white">
                RESUMEN DE TU COMPRA
              </h2>
            </div>
            <p class="text-gray-400 text-xs mb-6">
              Verifica los artículos de tu orden antes de completar el pago:
            </p>

            <!-- Lista de Artículos en el Carrito -->
            <div id="orderItemsContainer" class="bg-[#0e0e13] border border-[#20202a] rounded-2xl p-5 space-y-3 max-h-72 overflow-y-auto">
              <!-- Renderizado dinámico desde CineCart -->
            </div>
          </div>

          <!-- Tarjeta de Facturación y Totales -->
          <div class="bg-[#0e0e13] border border-[#242430] rounded-2xl p-6 space-y-3">
            <!-- Datos del Cliente Solicitados -->
            <div class="border-b border-[#20202a] pb-3 mb-3 text-xs space-y-1">
              <span class="text-gray-500 uppercase font-bold tracking-wider block text-[10px]">Facturado a nombre de:</span>
              <div class="flex justify-between text-gray-300">
                <span>Cliente:</span>
                <strong class="text-white"><?= auth_h(trim(($_SESSION['usuario_nombre'] ?? '') . ' ' . ($_SESSION['usuario_apellido'] ?? ''))) ?: 'Invitado' ?></strong>
              </div>
              <div class="flex justify-between text-gray-300">
                <span>Cédula de Identidad:</span>
                <strong class="text-white font-mono"><?= auth_h($_SESSION['usuario_cedula'] ?? '-') ?></strong>
              </div>
            </div>

            <!-- Desglose Económico -->
            <div class="space-y-2 text-xs">
              <div class="flex justify-between text-gray-300">
                <span>Subtotal Artículos:</span>
                <span id="orderSubtotalTxt" class="font-bold text-white">$0.00</span>
              </div>
              <div class="flex justify-between text-gray-300">
                <span>Tasa de Servicio / Emisión:</span>
                <span class="font-bold text-white">$0.50</span>
              </div>
              <div class="border-t border-[#20202a] pt-3 flex justify-between items-baseline">
                <span class="text-sm font-black text-white uppercase tracking-wider">Total a Pagar:</span>
                <div class="text-right">
                  <span id="orderTotalUsdTxt" class="text-2xl font-black text-purple-400 block leading-none">$0.50 USD</span>
                  <span id="orderTotalBsTxt" class="text-[11px] text-emerald-400 font-bold block mt-1">≈ 24.25 Bs.</span>
                </div>
              </div>
            </div>
          </div>

        </div>

      </div>

    </div>


    <!-- ================= SECCIÓN INTEGRADA DE ENTREGA DE BOLETOS & COMPROBANTE (PASO 4) ================= -->
    <div id="checkoutSuccessSection" class="hidden space-y-8">
      
      <!-- Encabezado Celebratorio Oficial -->
      <div class="text-center space-y-2 max-w-xl mx-auto">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-emerald-500/15 border-2 border-emerald-400 text-emerald-400 mb-1">
          <span class="material-symbols-outlined text-3xl">check</span>
        </div>
        <h2 class="text-2xl sm:text-3xl font-black text-white uppercase tracking-wider">
          ¡PEDIDO REGISTRADO!
        </h2>
        <p class="text-zinc-400 text-xs sm:text-sm">
          Pedido <strong class="text-white font-mono" id="transIdTxt">—</strong> &bull; Cuenta: <strong class="text-white"><?= auth_h(trim(($_SESSION['usuario_nombre'] ?? '') . ' ' . ($_SESSION['usuario_apellido'] ?? ''))) ?: 'Invitado' ?></strong>
        </p>
        <p class="text-zinc-300 text-sm">Total del pedido: <strong id="orderTotalFinal" class="text-white">$0.00 USD</strong></p>
        <p id="paymentConfirmationNotice" class="mt-2 text-xs text-emerald-300">Pago confirmado por PayPal.</p>
      </div>

      <!-- Barra Superior de Acciones de Entrega -->
      <div class="flex flex-wrap items-center justify-center gap-3 py-2">
        <a id="downloadOrderPdfLink" href="#" target="_blank" rel="noopener" class="bg-[#6d28d9] hover:bg-[#5b21b6] text-white font-bold text-xs uppercase tracking-wider px-7 py-3.5 rounded-full shadow-lg shadow-black/40 hover:scale-105 transition flex items-center gap-2">
          <span class="material-symbols-outlined text-base">download</span>
          <span>DESCARGAR PEDIDO EN PDF</span>
        </a>

        <button type="button" onclick="window.print()" class="bg-[#181822] hover:bg-[#252533] border border-[#2d2d3a] text-zinc-200 font-bold text-xs uppercase px-6 py-3.5 rounded-full transition flex items-center gap-2">
          <span class="material-symbols-outlined text-base">print</span>
          <span>IMPRIMIR</span>
        </button>

        <a href="home.html" class="bg-[#101016] hover:bg-[#181822] border border-[#252533] text-zinc-400 hover:text-white font-bold text-xs uppercase px-6 py-3.5 rounded-full transition">
          Volver a Cartelera
        </a>
      </div>

      <!-- ================= CONTENEDOR CENTRADO DE BOLETOS DE CINE (ESTILO OFICIAL DE ENTRADA) ================= -->
      <div id="ticketVouchersContainer" class="max-w-[650px] mx-auto space-y-6">
        <!-- Renderizado dinámicamente con la estructura idéntica a la entrada física -->
      </div>

      <!-- ================= VOUCHER DE CARAMELERÍA CON CÓDIGO DE PEDIDO ================= -->
      <div id="snacksSuccessBox" class="hidden max-w-[580px] mx-auto bg-[#14141a] border-2 border-yellow-400/80 rounded-2xl p-6 sm:p-8 flex flex-col items-center justify-center text-center space-y-4 shadow-xl">
        
        <!-- Badge Centrado -->
        <div class="flex items-center justify-center gap-2 px-4 py-1.5 rounded-full bg-yellow-400/10 border border-yellow-400/40 text-yellow-300 text-xs font-bold uppercase tracking-wider mx-auto">
          <span class="material-symbols-outlined text-base">receipt_long</span>
          <span>VOUCHER OFICIAL DE CARAMELERÍA</span>
        </div>

        <div class="bg-white p-2 rounded-xl shadow-xl mx-auto flex items-center justify-center">
          <div id="snacksQrCode" aria-label="Código QR para retirar el pedido de caramelería"></div>
        </div>

        <!-- Código de pedido -->
        <div class="bg-white p-3.5 rounded-2xl shadow-xl mx-auto flex items-center justify-center">
          <strong id="snacksOrderCode" class="font-mono text-lg text-zinc-900">—</strong>
        </div>

        <!-- Mensaje Centrado -->
        <p class="text-yellow-300 font-bold text-sm sm:text-base leading-snug max-w-md mx-auto text-center">
          "¡TU COMPRA ESTÁ LISTA! Muestra este código de pedido al personal del cine para retirar tus snacks en caramelería."
        </p>
      </div>

      <!-- Botón de Navegación Inferior -->
      <div class="text-center pt-4">
        <a href="home.html" class="inline-block px-8 py-3 rounded-full text-xs font-black uppercase tracking-wider text-purple-300 hover:text-white bg-[#150a26] border border-purple-800 hover:border-purple-500 transition">
          &larr; FINALIZAR Y VOLVER AL INICIO
        </a>
      </div>

    </div>

  </main>

  <!-- Script Oficial de Inyección de Layout y Carrito -->
  <script src="../assets/js/layout.js?v=20261202-responsive"></script>

  <!-- Lógica de Pasarela de Pagos & Generación de Boletos Oficiales -->
  <script>
    const PAYPAL_SERVER_API = <?= $paypalServerApi ? 'true' : 'false' ?>;
    let tieneSnacks = false;
    let paypalPendingToken = '';

    function cargarResumenOrden() {
      const container = document.getElementById('orderItemsContainer');
      if (!container) return;

      const items = window.CineCart ? CineCart.getItems() : [];
      
      if (items.length === 0) {
        tieneSnacks = false;
        container.innerHTML = `
          <div class="text-center py-10 space-y-2">
            <span class="material-symbols-outlined text-3xl text-zinc-600">shopping_cart_off</span>
            <p class="text-zinc-300 text-xs font-bold">Tu orden de compra está vacía.</p>
            <p class="text-zinc-500 text-[11px]">No has seleccionado ninguna entrada ni producto.</p>
            <a href="home.html#cartelera" class="inline-block mt-3 px-5 py-2 rounded-xl text-xs font-bold bg-[#181822] text-purple-300 border border-purple-800/60 hover:bg-purple-900/40 transition">
              Explorar Cartelera
            </a>
          </div>
        `;
        document.getElementById('orderSubtotalTxt').innerText = '$0.00';
        document.getElementById('orderTotalUsdTxt').innerText = '$0.00 USD';
        document.getElementById('orderTotalBsTxt').innerText = '0.00 Bs.';
        return;
      }

      tieneSnacks = items.some(i => i.tipo === 'Snack' || i.tipo === 'Combo VIP' || i.tipo === 'Cotufa' || i.tipo === 'Bebida');

      container.innerHTML = items.map(item => `
        <div class="flex items-center justify-between text-xs py-2 border-b border-[#20202a]/50 last:border-none">
          <div class="flex items-center space-x-2.5">
            <span class="w-2.5 h-2.5 rounded-full ${item.tipo === 'Entrada' ? 'bg-purple-500' : 'bg-yellow-400'}"></span>
            <div>
              <span class="font-bold text-white block">${escapeHtml(item.nombre)}</span>
              <span class="text-zinc-400 text-[10px]">${item.cantidad}x • $${item.precio.toFixed(2)} c/u</span>
            </div>
          </div>
          <span class="font-extrabold text-white">$${(item.precio * item.cantidad).toFixed(2)}</span>
        </div>
      `).join('');

      const subtotal = items.reduce((sum, i) => sum + (i.precio * i.cantidad), 0);
      const fee = 0.50;
      const total = subtotal + fee;
      const tasaBcv = 48.50;
      const totalBs = (total * tasaBcv).toFixed(2);

      document.getElementById('orderSubtotalTxt').innerText = `$${subtotal.toFixed(2)}`;
      document.getElementById('orderTotalUsdTxt').innerText = `$${total.toFixed(2)} USD`;
      document.getElementById('orderTotalBsTxt').innerText = `≈ ${totalBs} Bs.`;
    }

    async function prepararItemsCheckout(items) {
      let legacyTickets = [];
      try {
        const stored = JSON.parse(localStorage.getItem('cineplex_tickets_carrito') || '[]');
        if (Array.isArray(stored)) legacyTickets = stored;
      } catch (error) {
        console.warn('No se pudo leer el detalle local de las entradas.', error);
      }

      const needsCatalog = items.some((item) => {
        if (item.tipo === 'Entrada') {
          return !(Number(item.showtimeId) > 0)
            && legacyTickets.some((ticket) => String(ticket.id) === String(item.id));
        }
        const productId = Number(item.productId);
        const hasProductId = Number.isInteger(productId) && productId > 0;
        const hasProductCode = typeof item.productCode === 'string'
          && /^[A-Za-z0-9_-]{1,40}$/.test(item.productCode);
        return !hasProductId && !hasProductCode;
      });
      let shows = [];
      let snacks = [];
      if (needsCatalog) {
        const response = await fetch('catalogo.php', { credentials: 'same-origin' });
        const catalog = await response.json();
        if (!response.ok || !catalog.ok) throw new Error(catalog.message || 'No se pudo validar el catálogo.');
        shows = catalog.funciones;
        snacks = catalog.snacks;
      }

      return items.map((item) => {
        if (item.tipo !== 'Entrada') {
          const productId = Number(item.productId);
          if (Number.isInteger(productId) && productId > 0) {
            return { ...item, tipo: 'Snack' };
          }
          if (typeof item.productCode === 'string' && /^[A-Za-z0-9_-]{1,40}$/.test(item.productCode)) {
            return { ...item, tipo: 'Snack' };
          }
          const product = snacks.find((candidate) => candidate.nombre === item.nombre);
          if (!product) {
            throw new Error(`No encontramos "${item.nombre}" en la caramelería. Elimínalo del carrito y vuelve a agregarlo.`);
          }
          return {
            ...item,
            tipo: 'Snack',
            productId: Number(product.id),
            productCode: product.codigo,
            precio: Number(product.precio),
            img: product.imagen_url || ''
          };
        }
        const legacy = legacyTickets.find((ticket) => String(ticket.id) === String(item.id));
        const seats = Array.isArray(item.butacas) && item.butacas.length
          ? item.butacas
          : (legacy && Array.isArray(legacy.butacas) ? legacy.butacas : []);
        let showtimeId = Number(item.showtimeId || (legacy && legacy.showtimeId));

        if (!showtimeId && legacy && legacy.peliculaId) {
          const show = shows.find((candidate) =>
            candidate.pelicula_slug === legacy.peliculaId
            && candidate.tipo === legacy.salaTipo
            && candidate.hora === legacy.horario
            && (!legacy.fecha || candidate.fecha === legacy.fecha)
          );
          showtimeId = show ? Number(show.id) : 0;
        }

        return { ...item, showtimeId, butacas: seats };
      });
    }

    let itemsPayPalPendientes = [];

    async function obtenerItemsCheckout() {
      let items = window.CineCart ? CineCart.getItems() : [];
      if (items.length === 0) {
        throw new Error('Tu carrito está vacío. Agrega entradas o productos antes de pagar.');
      }

      items = await prepararItemsCheckout(items);
      const invalidTicket = items.find((item) =>
        item.tipo === 'Entrada'
        && (
          !Number.isInteger(Number(item.showtimeId))
          || Number(item.showtimeId) < 1
          || !Array.isArray(item.butacas)
          || item.butacas.length < 1
          || item.butacas.length > 8
          || item.butacas.some((seat) => typeof seat !== 'string' || !/^[A-D](?:[1-9]|10)$/.test(seat))
        )
      );
      if (invalidTicket) {
        throw new Error('Una entrada no tiene función o butacas válidas. Elimínala y vuelve a elegir función y asientos.');
      }

      itemsPayPalPendientes = items;
      if (window.CineCart) CineCart.save(items);
      cargarResumenOrden();
      return items;
    }

    async function crearOrdenPayPal() {
      const items = await obtenerItemsCheckout();
      const response = await fetch('paypal_create_order.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
        },
        credentials: 'same-origin',
        body: JSON.stringify({ items })
      });
      const result = await response.json();
      if (!response.ok || !result.ok) {
        throw new Error(result.message || 'No se pudo iniciar el pago con PayPal.');
      }

      paypalPendingToken = result.id;
      document.getElementById('orderSubtotalTxt').textContent = `$${Number(result.subtotal).toFixed(2)}`;
      document.getElementById('orderTotalUsdTxt').textContent = `$${Number(result.total).toFixed(2)} USD`;
      document.getElementById('orderTotalBsTxt').textContent = '';
      return result;
    }

    async function procesarPagoFinal(paypalOrderId, paypalCaptureId = '', paypalStatus = '') {
      const response = await fetch('checkout.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
        },
        credentials: 'same-origin',
        body: JSON.stringify({
          paypal_order_id: paypalOrderId,
          pending_token: paypalPendingToken,
          paypal_capture_id: paypalCaptureId,
          paypal_status: paypalStatus
        })
      });
      const order = await response.json();
      if (!response.ok || !order.ok) {
        throw new Error(order.message || 'No se pudo confirmar el pago de PayPal.');
      }

      mostrarCompraConfirmada(order);
    }

    async function procesarCompraPrueba() {
      const items = await obtenerItemsCheckout();
      const response = await fetch('checkout_test.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
        },
        credentials: 'same-origin',
        body: JSON.stringify({ items })
      });
      const order = await response.json();
      if (!response.ok || !order.ok) {
        throw new Error(order.message || 'No se pudo registrar la compra de prueba.');
      }

      mostrarCompraConfirmada(order);
    }

    function mostrarCompraConfirmada(order) {
      const items = itemsPayPalPendientes;
      const transId = order.codigo;
      tieneSnacks = items.some((item) => item.tipo === 'Snack');
      document.getElementById('transIdTxt').innerText = `#${transId}`;
      document.getElementById('orderTotalFinal').textContent = `$${Number(order.total).toFixed(2)} USD`;
      document.getElementById('paymentConfirmationNotice').textContent =
        order.metodo_pago === 'prueba_local'
          ? 'Compra de prueba registrada. No se realizó ningún cobro.'
          : 'Pago confirmado por PayPal.';
      document.getElementById('downloadOrderPdfLink').href =
        `pedido_pdf.php?codigo=${encodeURIComponent(transId)}`;

      const ticketsOrden = items
        .filter((item) => item.tipo === 'Entrada')
        .map((item) => ({
          id: item.id,
          showtimeId: item.showtimeId,
          pelicula: item.pelicula || item.nombre.replace(/^Entrada:\s*/, ''),
          poster: item.img || '',
          salaNombre: item.salaNombre || 'Sala estándar',
          tipoEntrada: item.tipoEntrada || 'Entrada general',
          horario: item.horario || '',
          butacas: item.butacas || [],
          precioUnitario: item.precioUnitario || item.precio,
          fecha: item.fecha || ''
        }));

      renderizarBoletosOficiales(ticketsOrden, transId, order.boletos);

      const snacksBox = document.getElementById('snacksSuccessBox');
      if (tieneSnacks) {
        document.getElementById('snacksOrderCode').textContent = transId;
        renderOrderQrCode(
          document.getElementById('snacksQrCode'),
          `CINEPLEX-SNACKS:${transId}`,
          200
        );
        snacksBox.classList.remove('hidden');
      } else {
        snacksBox.classList.add('hidden');
      }

      document.getElementById('step3Ind').className = 'w-9 h-9 rounded-full bg-[#3b1778] text-white font-extrabold text-xs flex items-center justify-center border border-purple-600';
      document.getElementById('conn3').classList.add('completed');
      document.getElementById('step4Ind').className = 'w-9 h-9 rounded-full bg-[#6d28d9] text-white font-black text-xs flex items-center justify-center shadow-md shadow-black/40 border-2 border-[#8b5cf6]/60';
      document.getElementById('checkoutMainSection').classList.add('hidden');
      document.getElementById('checkoutSuccessSection').classList.remove('hidden');
      window.scrollTo({ top: 0, behavior: 'smooth' });
      if (window.CineCart) CineCart.clear();
    }

    function escapeHtml(value) {
      return String(value).replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      }[character]));
    }

    function renderOrderQrCode(container, payload, size) {
      if (!container) return;
      container.replaceChildren();

      if (typeof window.QRCode !== 'function') {
        container.textContent = 'Código QR no disponible. Presenta el código del pedido.';
        return;
      }

      try {
        new window.QRCode(container, {
          text: payload,
          width: size,
          height: size,
          correctLevel: window.QRCode.CorrectLevel.M
        });
      } catch (error) {
        console.error('No se pudo generar el código QR del pedido.', error);
        container.textContent = 'Código QR no disponible. Presenta el código del pedido.';
      }
    }

    // Generador de Boletos de Cine Oficiales (Soporta múltiples películas y butacas)
    function renderizarBoletosOficiales(ticketsOrden, transId, boletosDb) {
      const container = document.getElementById('ticketVouchersContainer');
      if (!container) return;

      const fechaAudit = new Date().toLocaleString('es-VE');
      let html = '';
      const ticketCodes = new Map((boletosDb || []).map(
        (ticket) => [`${ticket.funcion_id}:${ticket.asiento}`, ticket.codigo]
      ));

      // Si por algún motivo la lista viniera vacía de entradas, fallback informativo
      if (!ticketsOrden || ticketsOrden.length === 0) {
        container.innerHTML = `
          <div class="p-6 text-center text-zinc-400 bg-[#121218] border border-[#232330] rounded-xl text-xs">
            Esta orden no contiene entradas de cine para emitir boletos. Revisa tu voucher de caramelería abajo si compraste snacks.
          </div>
        `;
        return;
      }

      // Calcular total de butacas para no dejar divisor huérfano al final
      let totalButacas = 0;
      ticketsOrden.forEach(t => {
        totalButacas += (t.butacas && t.butacas.length > 0) ? t.butacas.length : 1;
      });
      let indexButaca = 0;

      ticketsOrden.forEach(ticket => {
        const pelicula = ticket.pelicula || 'Función CinePleX';
        const poster = ticket.poster || 'https://images.unsplash.com/photo-1517604931442-7e0c8ed2963c?auto=format&fit=crop&w=160&q=80';
        const sala = ticket.salaNombre || 'Sala 03 Estándar 2D';
        const tipoEntrada = ticket.tipoEntrada || 'Entrada General';
        const horario = ticket.horario
          ? `${ticket.fecha || ''} - ${ticket.horario}`
          : 'Función CinePleX';
        const precioUnitario = Number(ticket.precioUnitario || 7.00);
        const butacas = (ticket.butacas && ticket.butacas.length > 0) ? ticket.butacas : ['A1'];

        butacas.forEach((asiento) => {
          indexButaca++;
          const fila = asiento.charAt(0);
          const numButaca = asiento.slice(1);
          const ticketCode = ticketCodes.get(`${ticket.showtimeId}:${asiento}`) || transId;

          html += `
            <!-- TICKET BOLETO DE CINE OFICIAL (DISEÑO BLINDADO PARA PDF / IMPRESIÓN) -->
            <div class="ticket-voucher-card" style="background: #ffffff; color: #111827; border: 2.5px solid #09090b; border-radius: 14px; padding: 22px 24px 28px 24px; margin: 16px auto; max-width: 620px; box-sizing: border-box; page-break-inside: avoid; break-inside: avoid; font-family: Inter, system-ui, sans-serif;">
              
              <!-- Fila Superior: Marca CinePleX + Mini Poster -->
              <div style="display: flex; align-items: flex-start; justify-content: space-between; border-bottom: 1px solid #e5e7eb; padding-bottom: 12px; margin-bottom: 12px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                  <div style="width: 32px; height: 32px; border-radius: 8px; background: #6d28d9; display: flex; align-items: center; justify-content: center; font-weight: 900; color: #ffffff; font-size: 16px; box-shadow: 0 2px 6px rgba(0,0,0,0.2);">
                    X
                  </div>
                  <div>
                    <span style="font-size: 20px; font-weight: 900; letter-spacing: -0.02em; color: #09090b;">Cine<span style="color: #6d28d9;">PleX</span></span>
                    <span style="font-size: 9px; display: block; text-transform: uppercase; letter-spacing: 0.12em; color: #6b7280; font-weight: 800;">Boleto de Acceso Oficial</span>
                  </div>
                </div>

                <!-- Poster miniatura de la película elegida -->
                <img src="${escapeHtml(poster)}" 
                     crossorigin="anonymous"
                     alt="Poster ${pelicula}" 
                     width="56"
                     height="80"
                     style="width: 56px; height: 80px; object-fit: cover; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.15); border: 1px solid #d1d5db;">
              </div>

              <!-- Título de la Película -->
              <h2 style="font-size: 22px; font-weight: 900; color: #09090b; letter-spacing: -0.02em; line-height: 1.2; margin: 0 0 8px 0;">
                ${escapeHtml(pelicula)}
              </h2>

              <!-- Fecha, Hora y Sala -->
              <div style="margin-bottom: 14px;">
                <div style="font-size: 15px; font-weight: 800; color: #111827; line-height: 1.3;">
                  ${escapeHtml(horario)}
                </div>
                <div style="font-size: 16px; font-weight: 900; color: #4c1d95; margin-top: 2px;">
                  ${escapeHtml(sala)} &bull; <span style="color: #4b5563; font-size: 13px; font-weight: 700; text-transform: uppercase;">${escapeHtml(tipoEntrada)}</span>
                </div>
              </div>

              <!-- Estructura Flex: butaca, datos, precio y código de acceso -->
              <div style="display: flex; justify-content: space-between; align-items: flex-end; border-top: 1px solid #e5e7eb; padding-top: 14px; gap: 16px;">
                
                <!-- Columna Izquierda: Ubicación del Asiento y Datos del Cliente -->
                <div style="flex: 1; min-width: 0;">
                  <div style="font-size: 11px; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px;">
                    ${escapeHtml(tipoEntrada)}
                  </div>

                  <div style="font-size: 26px; font-weight: 900; color: #09090b; letter-spacing: -0.02em; line-height: 1.1; margin-bottom: 10px;">
                    Fila: <span style="color: #6d28d9;">${escapeHtml(fila)}</span> &nbsp;&nbsp; Butaca: <span style="color: #6d28d9;">${escapeHtml(numButaca)}</span>
                  </div>

                  <div style="font-family: monospace; font-size: 11px; color: #4b5563; border-top: 1px solid #f3f4f6; padding-top: 8px; line-height: 1.5;">
                    <div>Cliente: <strong style="color: #09090b;"><?= auth_h(trim(($_SESSION['usuario_nombre'] ?? '') . ' ' . ($_SESSION['usuario_apellido'] ?? ''))) ?: 'Invitado' ?></strong></div>
                    <div>C.I.: <strong style="color: #581c87; font-weight: 800;"><?= auth_h($_SESSION['usuario_cedula'] ?? '-') ?></strong></div>
                    <div style="font-size: 10px; color: #9ca3af; margin-top: 4px;">CINEPLEX &bull; Audit: ${transId} &bull; ${fechaAudit}</div>
                  </div>
                </div>

                <!-- Columna Derecha: precio y código de acceso -->
                <div style="flex-shrink: 0; display: flex; flex-direction: column; align-items: flex-end; text-align: right;">
                  <div style="font-size: 11px; color: #4b5563; line-height: 1.45; margin-bottom: 8px;">
                    <div style="display: flex; justify-content: flex-end; gap: 8px;">
                      <span>Precio entrada (IVA incl.):</span>
                      <strong style="color: #09090b; font-weight: 700;">$${precioUnitario.toFixed(2)}</strong>
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid #d1d5db; padding-top: 4px; margin-top: 4px; font-size: 12px; color: #09090b; font-weight: 900;">
                      <span>PRECIO ENTRADA:</span>
                      <span>$${precioUnitario.toFixed(2)} USD</span>
                    </div>
                  </div>

                  <!-- Código de acceso generado por el servidor -->
                  <div style="background: #ffffff; padding: 4px; border: 2px solid #09090b; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <span style="display: block; font: 9px sans-serif; color: #52525b;">Código de acceso</span>
                    <strong style="display: block; width: 84px; overflow-wrap: anywhere; font: 10px monospace; color: #09090b;">
                      ${escapeHtml(ticketCode)}
                    </strong>
                  </div>
                  <div data-ticket-qr="${escapeHtml(ticketCode)}"
                       aria-label="Código QR del boleto"
                       style="width: 84px; height: 84px; margin-top: 8px; padding: 2px; background: #fff; border: 2px solid #09090b; border-radius: 8px;"></div>
                </div>

              </div>

            </div>
          `;

          // Línea Perforada con Tijeras solo ENTRE boletos (nunca al final)
          if (indexButaca < totalButacas) {
            html += `
              <div style="display: flex; align-items: center; justify-content: space-between; color: #71717a; margin: 20px 0; padding: 0 8px; select-none;">
                <span class="material-symbols-outlined" style="font-size: 16px;">content_cut</span>
                <span style="flex-grow: 1; border-bottom: 2px dashed #52525b; margin: 0 12px;"></span>
                <span class="material-symbols-outlined" style="font-size: 16px;">content_cut</span>
              </div>
            `;
          }
        });
      });

      container.innerHTML = html;
      container.querySelectorAll('[data-ticket-qr]').forEach((qrContainer) => {
        renderOrderQrCode(
          qrContainer,
          `CINEPLEX-TICKET:${qrContainer.dataset.ticketQr}`,
          80
        );
      });
    }

    document.addEventListener('DOMContentLoaded', () => {
      cargarResumenOrden();

      const testPaymentButton = document.getElementById('local-test-payment-button');
      if (testPaymentButton) {
        testPaymentButton.addEventListener('click', async () => {
          testPaymentButton.disabled = true;
          try {
            await procesarCompraPrueba();
          } catch (error) {
            alert(error.message || 'No se pudo registrar la compra de prueba.');
          } finally {
            testPaymentButton.disabled = false;
          }
        });
      }

      if (!window.paypal) {
        const unavailableNotice = document.getElementById('paypalUnavailableNotice');
        if (unavailableNotice) unavailableNotice.classList.remove('hidden');
        return;
      }

      paypal.Buttons({
        fundingSource: PAYPAL_SERVER_API ? paypal.FUNDING.PAYPAL : undefined,
        createOrder: function(data, actions) {
          return crearOrdenPayPal()
            .then((orderPrep) => {
              if (PAYPAL_SERVER_API || orderPrep.mode === 'server') {
                return orderPrep.id;
              }
              return actions.order.create({
                purchase_units: [{
                  description: 'Compra en CinePleX',
                  amount: {
                    currency_code: 'USD',
                    value: orderPrep.total_value
                  }
                }]
              });
            })
            .catch((error) => {
              alert(error.message || 'No se pudo iniciar el pago.');
              throw error;
            });
        },
        onApprove: function(data, actions) {
          if (PAYPAL_SERVER_API) {
            return procesarPagoFinal(data.orderID).catch((error) => {
              alert(error.message || 'No se pudo confirmar el pago de PayPal.');
              throw error;
            });
          }
          return actions.order.capture()
            .then((detalles) => {
              const captureId =
                detalles &&
                detalles.purchase_units &&
                detalles.purchase_units[0] &&
                detalles.purchase_units[0].payments &&
                detalles.purchase_units[0].payments.captures &&
                detalles.purchase_units[0].payments.captures[0]
                  ? detalles.purchase_units[0].payments.captures[0].id
                  : (detalles && detalles.id ? detalles.id : '');
              const orderId = (data && data.orderID) || (detalles && detalles.id) || '';
              const status = (detalles && detalles.status) || 'COMPLETED';
              return procesarPagoFinal(orderId, captureId, status);
            })
            .catch((error) => {
              alert(error.message || 'No se pudo confirmar el pago de PayPal.');
              throw error;
            });
        },
        onCancel: function() {
          alert('Pago cancelado. No se realizó ningún cobro.');
        },
        onError: function(error) {
          console.error('PayPal checkout error:', error);
          alert('PayPal no pudo completar el pago. No vuelvas a pagar hasta verificar el estado en tu cuenta.');
        }
      }).render('#paypal-button-container');
    });
  </script>
</body>
</html>