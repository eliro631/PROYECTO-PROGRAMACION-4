function cambiarTabPerfil(tabName) {
  const tabs = Array.from(document.querySelectorAll('.tab-btn'));
  const panels = Array.from(document.querySelectorAll('.tab-panel-content'));

  tabs.forEach((tab) => {
    const selected = tab.dataset.tab === tabName;
    tab.classList.toggle('active', selected);
    tab.setAttribute('aria-selected', String(selected));
    tab.tabIndex = selected ? 0 : -1;
  });

  panels.forEach((panel) => {
    const selected = panel.id === tabs.find((tab) => tab.dataset.tab === tabName)?.getAttribute('aria-controls');
    panel.classList.toggle('active', selected);
    panel.hidden = !selected;
  });
}

function createProfileText(tag, text, className) {
  const element = document.createElement(tag);
  element.textContent = text || '';
  if (className) element.className = className;
  return element;
}

function renderProfileOrderQrCode(container, orderCode) {
  if (typeof window.QRCode !== 'function') {
    container.textContent = 'QR no disponible';
    return;
  }

  try {
    new window.QRCode(container, {
      text: `CINEPLEX-SNACKS:${orderCode}`,
      width: 88,
      height: 88,
      correctLevel: window.QRCode.CorrectLevel.M
    });
  } catch (error) {
    console.error('No se pudo generar el QR del voucher de caramelería.', error);
    container.textContent = 'QR no disponible';
  }
}

function createProfileEmptyState(container, icon, title, description, actionText, href) {
  const card = document.createElement('article');
  card.className = 'profile-empty-state';

  const iconBox = document.createElement('span');
  iconBox.className = 'profile-empty-icon material-symbols-outlined';
  iconBox.setAttribute('aria-hidden', 'true');
  iconBox.textContent = icon;

  const copy = document.createElement('div');
  copy.append(
    createProfileText('h3', title),
    createProfileText('p', description)
  );

  if (actionText && href) {
    const link = createProfileText('a', actionText);
    link.href = href;
    copy.append(link);
  }

  card.append(iconBox, copy);
  container.replaceChildren(card);
}

function createTicketMeta(icon, text) {
  const item = document.createElement('span');
  const symbol = createProfileText('span', icon, 'material-symbols-outlined');
  symbol.setAttribute('aria-hidden', 'true');
  item.append(symbol, document.createTextNode(text));
  return item;
}

function getTicketType(ticket) {
  const labels = {
    normal: 'Estándar',
    vip: 'VIP',
    '4d': 'Experiencia 4D'
  };
  return labels[ticket.tipo] || ticket.tipo_entrada || 'Entrada';
}

function formatProfileDate(value) {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
  if (!match) return value || 'Fecha por confirmar';

  return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
    .toLocaleDateString('es-VE', { day: 'numeric', month: 'short', year: 'numeric' });
}

function renderProfileTickets(tickets) {
  const container = document.getElementById('profileTicketsList');
  container.replaceChildren();

  if (!tickets.length) {
    createProfileEmptyState(
      container,
      'confirmation_number',
      'Todavía no tienes entradas',
      'Cuando compres una función, tus boletos aparecerán aquí.',
      'Explorar cartelera',
      'home.html#cartelera'
    );
    return;
  }

  tickets.forEach((ticket) => {
    const card = document.createElement('article');
    card.className = 'profile-ticket-card';

    const main = document.createElement('div');
    main.className = 'profile-ticket-main';

    if (ticket.imagen_url) {
      const poster = document.createElement('img');
      poster.className = 'profile-ticket-poster';
      poster.src = ticket.imagen_url;
      poster.alt = `Póster de ${ticket.pelicula || 'la película'}`;
      poster.loading = 'lazy';
      main.append(poster);
    } else {
      const poster = createProfileText('span', 'movie', 'profile-ticket-poster profile-ticket-poster-fallback material-symbols-outlined');
      poster.setAttribute('aria-hidden', 'true');
      main.append(poster);
    }

    const info = document.createElement('div');
    info.className = 'profile-ticket-info';
    info.append(
      createProfileText('span', 'ENTRADA DIGITAL', 'profile-ticket-kicker'),
      createProfileText('h3', ticket.pelicula || 'Entrada de cine')
    );

    const meta = document.createElement('div');
    meta.className = 'profile-ticket-meta';
    meta.append(
      createTicketMeta('calendar_month', formatProfileDate(ticket.fecha)),
      createTicketMeta('schedule', ticket.hora || 'Hora por confirmar'),
      createTicketMeta('location_on', ticket.sala || 'Sala por confirmar')
    );

    const seat = createProfileText(
      'span',
      `${getTicketType(ticket)} · Butaca ${ticket.asiento || 'Por asignar'}`,
      'profile-ticket-seat'
    );
    const seatIcon = document.createElement('span');
    seatIcon.className = 'material-symbols-outlined';
    seatIcon.setAttribute('aria-hidden', 'true');
    seatIcon.textContent = 'event_seat';
    seat.prepend(seatIcon);

    info.append(meta, seat);
    main.append(info);

    const code = document.createElement('div');
    code.className = 'profile-ticket-code';
    code.append(
      createProfileText('span', 'Código de entrada', 'profile-code-label'),
      createProfileText('strong', ticket.codigo || 'No disponible'),
      createProfileText('small', `Pedido ${ticket.pedido_codigo || '—'}`)
    );

    card.append(main, code);
    container.append(card);
  });
}

function createProfileRecord(kicker, title, details) {
  const card = document.createElement('article');
  card.className = 'profile-record-card';
  card.append(
    createProfileText('span', kicker, 'profile-record-kicker'),
    createProfileText('h3', title),
    createProfileText('p', details, 'profile-record-meta')
  );
  return card;
}

function renderProfileSnacks(snacks) {
  const container = document.getElementById('profileSnacksList');
  container.replaceChildren();

  if (!snacks.length) {
    createProfileEmptyState(
      container,
      'fastfood',
      'Sin pedidos de caramelería',
      'Tus compras de snacks y bebidas aparecerán aquí.',
      'Ver caramelería',
      'carameleria.html'
    );
    return;
  }

  const orders = new Map();
  snacks.forEach((snack) => {
    const orderCode = String(snack.pedido_codigo || '—');
    if (!orders.has(orderCode)) orders.set(orderCode, []);
    orders.get(orderCode).push(snack);
  });

  orders.forEach((items, orderCode) => {
    const itemDetails = items.map((item) => {
      const total = Number(item.total);
      return `${item.cantidad} × ${item.nombre} ($${Number.isFinite(total) ? total.toFixed(2) : '0.00'})`;
    }).join(' · ');
    const card = createProfileRecord(
      'VOUCHER DE CARAMELERÍA',
      `Pedido ${orderCode}`,
      `${itemDetails} · ${items[0].created_at || 'Fecha no disponible'}`
    );
    const actions = document.createElement('div');
    actions.className = 'profile-record-actions profile-snack-actions';

    if (orderCode !== '—') {
      const qrContainer = document.createElement('div');
      qrContainer.className = 'profile-snack-qr-wrap';
      const qrImage = document.createElement('div');
      qrImage.className = 'profile-snack-qr';
      qrImage.setAttribute('aria-label', `Código QR para retirar el pedido ${orderCode}`);
      renderProfileOrderQrCode(qrImage, orderCode);
      qrContainer.append(qrImage, createProfileText('span', 'QR para retirar'));

      const download = createProfileText('a', 'Descargar pedido en PDF', 'btn-action-secondary profile-order-download');
      download.href = `pedido_pdf.php?codigo=${encodeURIComponent(orderCode)}`;
      download.target = '_blank';
      download.rel = 'noopener';
      actions.append(qrContainer, download);
    }

    card.append(actions);
    container.append(card);
  });
}

function renderProfileOrders(orders) {
  const container = document.getElementById('profileOrdersList');
  container.replaceChildren();

  if (!orders.length) {
    createProfileEmptyState(
      container,
      'receipt_long',
      'Tu historial está vacío',
      'Aquí verás tus compras y movimientos cuando realices un pedido.'
    );
    return;
  }

  orders.forEach((order) => {
    const status = order.metodo_pago === 'prueba_local'
      ? 'Compra de prueba (sin cobro)'
      : (order.estado === 'demo' ? 'Compra de demostración' : (order.estado || order.tipo || 'Movimiento'));
    const total = Number(order.total);
    const paymentMethod = order.metodo_pago === 'prueba_local'
      ? 'Prueba local (sin cobro)'
      : order.metodo_pago;
    const payment = paymentMethod ? ` · ${paymentMethod}` : '';
    const details = `${order.created_at || 'Fecha no disponible'} · $${Number.isFinite(total) ? total.toFixed(2) : '0.00'} USD${payment}`;
    const card = createProfileRecord(status, `Pedido ${order.codigo || '—'}`, details);
    const actions = document.createElement('div');
    actions.className = 'profile-record-actions';
    const download = document.createElement('a');
    download.className = 'btn-action-secondary profile-order-download';
    download.href = order.pdf_url || `pedido_pdf.php?codigo=${encodeURIComponent(order.codigo || '')}`;
    download.target = '_blank';
    download.rel = 'noopener';
    download.append(
      createProfileText('span', 'download', 'material-symbols-outlined'),
      document.createTextNode('Descargar PDF')
    );
    actions.append(download);
    card.append(actions);
    container.append(card);
  });
}

function setProfileText(id, value) {
  const element = document.getElementById(id);
  if (element) element.textContent = value || '';
}

function showGuestProfile() {
  setProfileText('profileFullName', 'Invitado');
  setProfileText('profileEmail', 'Inicia sesión para ver tus datos');
  setProfileText('profileCedula', 'C.I.: -');
  setProfileText('profileAvatarInitials', 'U');
  document.getElementById('profileBadge').hidden = true;

  const actions = document.getElementById('profileSessionActions');
  const login = createProfileText('a', 'Iniciar sesión');
  login.href = 'login.php';
  login.className = 'btn-action-primary';
  actions.replaceChildren(login);

  createProfileEmptyState(
    document.getElementById('profileTicketsList'),
    'lock',
    'Inicia sesión para ver tus entradas',
    'Tus boletos y pedidos se mostrarán al entrar en tu cuenta.',
    'Iniciar sesión',
    'login.php'
  );
  createProfileEmptyState(
    document.getElementById('profileSnacksList'),
    'lock',
    'Inicia sesión para ver tus vouchers',
    'Accede a tu cuenta para consultar tus compras de caramelería.'
  );
  createProfileEmptyState(
    document.getElementById('profileOrdersList'),
    'lock',
    'Inicia sesión para ver tu historial',
    'Tus pedidos y movimientos se mostrarán aquí.'
  );
}

async function cargarPerfilUsuario() {
  try {
    const response = await fetch('perfil_data.php', { credentials: 'same-origin' });
    const result = await response.json();
    if (!response.ok || !result.ok) {
      if (response.status === 401) {
        showGuestProfile();
        return;
      }
      throw new Error(result.message || 'No se pudo cargar el perfil.');
    }

    const user = result.user;
    const firstName = user.nombre || '';
    const lastName = user.apellido || '';
    const fullName = `${firstName} ${lastName}`.trim();
    setProfileText('profileFullName', fullName || user.email || 'Mi cuenta');
    setProfileText('profileEmail', user.email);
    setProfileText('profileCedula', `C.I.: ${user.cedula || 'No registrada'}`);
    setProfileText('profileAvatarInitials', `${firstName.charAt(0)}${lastName.charAt(0)}`.toUpperCase() || 'U');
    document.getElementById('profileBadge').hidden = false;
    setProfileText('datosNombre', fullName || user.email);
    setProfileText('datosCedula', user.cedula || 'No registrada');
    setProfileText('datosEmail', user.email);
    setProfileText('datosFechaNac', user.fecha_nacimiento || 'No registrada');
    document.getElementById('editAccountInfoLink').hidden = false;
    setProfileText('chipPuntosVal', result.stats.puntos);
    setProfileText('datosPuntos', `${result.stats.puntos} Puntos`);
    setProfileText('chipBoletosActivosVal', result.stats.boletos_activos);
    setProfileText('datosBoletosGratis', '0 Boletos');
    setProfileText('chipFuncionesVal', new Set(result.tickets.map((ticket) => ticket.funcion_id)).size);

    const actions = document.getElementById('profileSessionActions');
    const logout = createProfileText('a', 'Cerrar sesión');
    logout.href = 'login.php?logout=1';
    logout.className = 'btn-action-secondary';
    actions.replaceChildren(logout);
    if (user.rol === 'admin') {
      const adminPanel = createProfileText('a', 'Panel de administración');
      adminPanel.href = 'admin.php';
      adminPanel.className = 'btn-action-primary';
      actions.append(adminPanel);
    }

    renderProfileTickets(result.tickets);
    renderProfileSnacks(result.snacks);
    renderProfileOrders(result.orders);
  } catch (error) {
    console.error('No se pudo cargar la información del perfil.', error);
    createProfileEmptyState(
      document.getElementById('profileTicketsList'),
      'error',
      'No se pudo cargar tu perfil',
      error.message || 'Inténtalo de nuevo más tarde.'
    );
  }
}

document.addEventListener('keydown', (event) => {
  if (!event.target.matches('.tab-btn') || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;

  const tabs = Array.from(document.querySelectorAll('.tab-btn'));
  const currentIndex = tabs.indexOf(event.target);
  const direction = event.key === 'ArrowRight' ? 1 : -1;
  const nextIndex = (currentIndex + direction + tabs.length) % tabs.length;
  const nextTab = tabs[nextIndex];
  cambiarTabPerfil(nextTab.dataset.tab);
  nextTab.focus();
  event.preventDefault();
});

document.addEventListener('DOMContentLoaded', () => {
  const requestedTab = new URLSearchParams(window.location.search).get('tab');
  if (['boletos', 'carameleria', 'datos', 'historial'].includes(requestedTab)) {
    cambiarTabPerfil(requestedTab);
  }
  cargarPerfilUsuario();
});
