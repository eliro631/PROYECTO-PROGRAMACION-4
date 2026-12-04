(() => {
  const apiUrl = 'admin_api.php';
  const state = {};
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
  const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[char]));
  const money = (value) => new Intl.NumberFormat('es-DO', {
    style: 'currency', currency: 'USD', maximumFractionDigits: 2,
  }).format(Number(value) || 0);
  const formatDate = (value) => {
    if (!value) return '—';
    const date = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(date.getTime()) ? value : date.toLocaleString('es-DO');
  };
  const notify = (message, type = 'success') => {
    const toast = $('#adminToast');
    if (!toast) return;
    toast.textContent = message;
    toast.className = `admin-toast show ${type}`;
    window.clearTimeout(notify.timeout);
    notify.timeout = window.setTimeout(() => toast.classList.remove('show'), 3600);
  };

  async function request(action, data = null) {
    const options = data === null
      ? { headers: { Accept: 'application/json' } }
      : {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-Token': $('meta[name="csrf-token"]')?.content || '',
        },
        body: JSON.stringify({ action, ...data }),
      };
    const response = await fetch(data === null ? `${apiUrl}?action=${encodeURIComponent(action)}` : apiUrl, options);
    let result;
    try {
      result = await response.json();
    } catch {
      throw new Error('El servidor devolvió una respuesta inválida.');
    }
    if (!response.ok || result.ok !== true) {
      throw new Error(result.message || `No se pudo completar la operación (${response.status}).`);
    }
    return result;
  }

  async function reload() {
    const result = await request('bootstrap');
    Object.keys(state).forEach((key) => delete state[key]);
    Object.assign(state, result);
    renderAll();
  }

  function badge(value) {
    const label = value || '—';
    const safe = escapeHtml(label);
    const type = /inactiv|archivad|mantenim|rechaz|cancelad|deshabilitad/i.test(label)
      ? 'danger'
      : /revision|espera|pendiente|proxim|stock bajo/i.test(label)
        ? 'warning'
        : /aceptad|activa|confirmad|verificad|disponible|habilitada|programada|cartelera/i.test(label)
          ? 'success'
          : '';
    return `<span class="admin-badge ${type}">${safe}</span>`;
  }

  function emptyRow(columns, message = 'No hay registros para mostrar.') {
    return `<tr><td colspan="${columns}" class="admin-empty-cell">${escapeHtml(message)}</td></tr>`;
  }

  function renderOverview() {
    const summary = state.overview || {};
    const metrics = [
      ['Películas activas', summary.activeMovies ?? 0],
      ['Funciones programadas', summary.screenings ?? 0],
      ['Productos con stock bajo', summary.lowStock ?? 0],
      ['Ventas reales', money(summary.revenue)],
    ];
    $('#overviewStats').innerHTML = metrics.map(([label, value]) => `
      <article class="admin-stat-card"><span>${escapeHtml(label)}: </span><strong>${escapeHtml(value)}</strong></article>
    `).join('');

    const screenings = state.screenings || [];
    $('#overviewScreenings').innerHTML = screenings.length ? screenings.slice(0, 6).map((item) => `
      <tr><td>${escapeHtml(item.movie)}</td><td>${escapeHtml(item.room)}</td>
      <td>${escapeHtml(formatDate(item.dateTime))}</td><td>${badge(item.status)}</td></tr>
    `).join('') : emptyRow(4);

    const lowStock = (state.products || []).filter((item) =>
      Number(item.stock) <= Number(item.threshold) && item.active);
    $('#overviewAlerts').innerHTML = lowStock.length ? lowStock.slice(0, 5).map((item) => `
      <div class="admin-alert-item">
        <strong>${escapeHtml(item.name)}</strong>
        <span>Stock: ${Number(item.stock)} · mínimo: ${Number(item.threshold)}</span>
        <button class="admin-button small secondary" data-action="review-stock" data-id="${escapeHtml(item.id)}"
          aria-label="Revisar inventario de ${escapeHtml(item.name)}">Revisar</button>
      </div>
    `).join('') : '<div class="admin-empty-cell">No hay alertas de inventario.</div>';

    const activity = state.audit || [];
    $('#overviewActivity').innerHTML = activity.length ? activity.slice(0, 5).map((entry) => `
      <div class="admin-activity-item"><strong>${escapeHtml(entry.action)}</strong><span>${escapeHtml(entry.actor || 'Administrador')} · ${escapeHtml(formatDate(entry.at))}</span></div>
    `).join('') : '<div class="admin-empty-cell">Todavía no hay actividad registrada.</div>';
  }

  function renderMovies() {
    const query = ($('#movieSearch')?.value || '').trim().toLowerCase();
    const rows = (state.movies || []).filter((movie) => `${movie.title} ${movie.genre}`.toLowerCase().includes(query));
    $('#moviesTable').innerHTML = rows.length ? rows.map((movie) => `
      <tr>
        <td><strong>${escapeHtml(movie.title)}</strong><br><small>${escapeHtml(movie.genre || '—')} · ${Number(movie.duration) || '—'} min</small></td>
        <td>${badge(movie.status)}</td>
        <td>${movie.trailer ? `<a href="${escapeHtml(movie.trailer)}" target="_blank" rel="noopener noreferrer">Ver tráiler</a>` : '—'}</td>
        <td>${Number(movie.screeningCount) || (state.screenings || []).filter((item) => item.movieId === movie.id).length}
          <small class="admin-subtext">${money(movie.priceNormal)} / ${money(movie.priceVip)} / ${money(movie.price4d)}</small></td>
        <td><div class="admin-row-actions"><button class="admin-button small secondary" data-action="edit-movie" data-id="${movie.id}">Editar</button>
        <button class="admin-button small danger" data-action="archive-movie" data-id="${movie.id}">Eliminar / archivar</button></div></td>
      </tr>
    `).join('') : emptyRow(5);
  }

  function renderScreenings() {
    const query = ($('#screeningSearch')?.value || '').trim().toLowerCase();
    const rows = (state.screenings || []).filter((item) =>
      `${item.movie} ${item.room} ${item.format}`.toLowerCase().includes(query));
    $('#screeningsTable').innerHTML = rows.length ? rows.map((item) => `
      <tr><td><strong>${escapeHtml(item.movie)}</strong></td>
      <td>${escapeHtml(item.room)} · ${escapeHtml(item.format)}</td><td>${escapeHtml(formatDate(item.dateTime))}</td>
      <td>${money(item.price)}</td><td>${Number(item.ticketsSold) || 0}</td><td>${badge(item.status)}</td>
      <td><button class="admin-button small danger" data-action="cancel-screening" data-id="${item.id}"
        ${item.status !== 'Programada' ? 'disabled' : ''}>Cancelar</button></td></tr>
    `).join('') : emptyRow(7);
  }

  function renderRooms() {
    const rooms = state.rooms || [];
    $('#roomsGrid').innerHTML = rooms.length ? rooms.map((room) => `
      <article class="admin-room-card">
        <div class="admin-room-card-heading"><div><h3>${escapeHtml(room.name)}</h3>
          <p>${escapeHtml(room.format)} · ${Number(room.capacity)} asientos · ${Number(room.occupied)} reservados</p></div>
          <select class="admin-inline-select" data-action="room-status" data-id="${room.id}" aria-label="Estado de ${escapeHtml(room.name)}">
            <option value="Habilitada" ${room.status === 'Habilitada' ? 'selected' : ''}>Activa</option>
            <option value="Deshabilitada" ${room.status === 'Deshabilitada' ? 'selected' : ''}>Inactiva</option>
            <option value="Mantenimiento" ${room.status === 'Mantenimiento' ? 'selected' : ''}>Mantenimiento</option>
          </select>
        </div>
        <div class="admin-seat-map">${Object.entries((room.seats || []).reduce((rows, seat) => {
          const row = seat.id.match(/^[A-Z]+/)?.[0] || '';
          if (!rows[row]) rows[row] = [];
          rows[row].push(seat);
          return rows;
        }, {})).map(([row, seats]) => `
          <div class="admin-seat-row">
            <span class="admin-seat-row-label">${escapeHtml(row)}</span>
            <div class="admin-seat-row-seats">${seats.map((seat) => {
              const booked = (state.roomTickets || []).some((ticket) => ticket.room === room.name
                && ticket.seat === seat.id);
              const unavailable = room.status !== 'Habilitada' || booked;
              return `<button class="admin-seat ${seat.status === 'Mantenimiento' ? 'maintenance' : ''} ${seat.status === 'Deshabilitado' ? 'disabled-seat' : ''} ${booked ? 'booked-seat' : ''}"
                ${unavailable ? 'disabled' : ''} title="${booked ? 'Asiento reservado; cancela el boleto para liberarlo' : escapeHtml(seat.status)}"
                data-action="seat-status" data-id="${room.id}" data-seat="${escapeHtml(seat.id)}">${escapeHtml(seat.id)}</button>`;
            }).join('')}</div>
          </div>
        `).join('')}</div>
        <div class="admin-room-actions"><span>Haz clic en un asiento disponible para ponerlo en mantenimiento o habilitarlo.</span>
          <button class="admin-button small danger" data-action="delete-room" data-id="${room.id}">Retirar sala</button></div>
      </article>
    `).join('') : '<article class="admin-card admin-empty-cell">No hay salas registradas.</article>';

    const tickets = state.roomTickets || [];
    $('#roomTicketsTable').innerHTML = tickets.length ? tickets.map((ticket) => `
      <tr><td>${escapeHtml(ticket.customer)}<br><small>${escapeHtml(ticket.email)}</small></td>
      <td>${escapeHtml(ticket.movie)}<br><small>${escapeHtml(formatDate(ticket.dateTime))}</small></td>
      <td>${escapeHtml(ticket.room)} · ${escapeHtml(ticket.seat)}</td><td>${escapeHtml(ticket.code)}</td>
      <td><button class="admin-button small danger" data-action="cancel-ticket" data-id="${escapeHtml(ticket.code)}">Cancelar boleto</button></td></tr>
    `).join('') : emptyRow(5, 'No hay boletos activos en funciones próximas.');
  }

  function renderProducts() {
    const query = ($('#productSearch')?.value || '').trim().toLowerCase();
    const typeFilter = $('#productTypeFilter')?.value || '';
    const rows = (state.products || []).filter((item) =>
      (!typeFilter || item.type === typeFilter)
      && `${item.name} ${item.category} ${item.code}`.toLowerCase().includes(query));
    $('#productsTable').innerHTML = rows.length ? rows.map((item) => `
      <tr><td><div class="admin-media-cell">${item.imageUrl ? `<img src="${escapeHtml(item.imageUrl)}" alt="">` : ''}
        <span><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.code)}</small></span></div></td>
      <td>${escapeHtml(item.type || item.category || '—')}</td><td>${Number(item.stock)}</td>
      <td>${Number(item.inCarts || 0)}</td><td>${Number(item.threshold)}</td>
      <td>${money(item.price)}</td><td>${Number(item.stock) <= Number(item.threshold) ? badge('Stock bajo') : badge('Disponible')}</td>
      <td><div class="admin-row-actions"><button class="admin-button small secondary" data-action="edit-product" data-id="${item.id}">Editar</button>
        <button class="admin-button small secondary" data-action="stock-down" data-id="${item.id}" ${Number(item.stock) <= 0 ? 'disabled' : ''}>− 1</button>
        <button class="admin-button small secondary" data-action="stock-up" data-id="${item.id}">+ 1</button>
        <button class="admin-button small ${item.active ? 'danger' : 'primary'}" data-action="toggle-product" data-id="${item.id}">
          ${item.active ? 'Eliminar' : 'Reactivar'}</button></div></td></tr>
    `).join('') : emptyRow(8);
  }

  function renderPeople() {
    const query = ($('#userSearch')?.value || '').trim().toLowerCase();
    const rows = (state.customers || []).filter((user) =>
      `${user.name} ${user.email} ${user.cedula || ''}`.toLowerCase().includes(query));
    $('#customersTable').innerHTML = rows.length ? rows.map((user) => `
      <tr><td><strong>${escapeHtml(user.name)}</strong></td><td>${escapeHtml(user.email)}</td>
      <td>${escapeHtml(user.cedula || '—')}</td><td>${escapeHtml(formatDate(user.joined))}</td>
      <td>${badge(user.status)}</td>
      <td><div class="admin-row-actions"><button class="admin-button small secondary" data-action="edit-user" data-id="${user.id}">Editar</button>
      <button class="admin-button small ${user.status === 'Activo' ? 'danger' : 'primary'}" data-action="toggle-user" data-id="${user.id}">
        ${user.status === 'Activo' ? 'Desactivar' : 'Reactivar'}</button></div></td></tr>
    `).join('') : emptyRow(6);

    const staff = state.staff || [];
    $('#staffTable').innerHTML = staff.length ? staff.map((user) => `
      <tr><td><strong>${escapeHtml(user.name)}</strong></td><td>${escapeHtml(user.email)}</td>
      <td><select class="admin-inline-select" data-action="staff-role" data-id="${user.id}">
        <option value="Admin" ${user.role === 'Admin' ? 'selected' : ''}>Admin</option>
        <option value="Usuario" ${user.role === 'Usuario' ? 'selected' : ''}>Usuario</option>
      </select></td><td>${badge(user.status)}</td>
      <td><button class="admin-button small ${user.status === 'Activo' ? 'danger' : 'primary'}" data-action="toggle-user" data-id="${user.id}">
        ${user.status === 'Activo' ? 'Desactivar' : 'Reactivar'}</button></td></tr>
    `).join('') : emptyRow(5);
  }

  function renderAudit() {
    const entries = state.audit || [];
    $('#auditTable').innerHTML = entries.length ? entries.map((entry) => `
      <tr><td>${escapeHtml(formatDate(entry.at))}</td><td>${escapeHtml(entry.actor || '—')}</td>
      <td>${escapeHtml(entry.action)}</td><td>${escapeHtml(entry.detail || '—')}</td></tr>
    `).join('') : emptyRow(4);
  }

  function renderReports() {
    const report = state.reports || {};
    const metrics = [
      {
        label: 'Ingresos reales (30 días)',
        value: money(report.revenue),
        detail: 'Solo pedidos pagados; pruebas excluidas.',
      },
      {
        label: 'Pedidos últimos 30 días',
        value: report.orders ?? 0,
        detail: `${Number(report.paidOrders) || 0} pagados · ${Number(report.pendingOrders) || 0} pendientes · ${Number(report.cancelledOrders) || 0} cancelados.`,
      },
      {
        label: 'Boletos vendidos',
        value: report.ticketsSold ?? 0,
        detail: 'Boletos pagados activos o usados.',
      },
      {
        label: 'Compras locales de prueba',
        value: report.testOrders ?? 0,
        detail: `${money(report.testRevenue)} en pruebas; excluidas de ingresos reales.`,
      },
    ];
    $('#reportStats').innerHTML = metrics.map((item) => `
      <article class="admin-stat-card">
        <span class="admin-stat-label">${escapeHtml(item.label)}</span>
        <strong class="admin-stat-value">${escapeHtml(item.value)}</strong>
        <small class="admin-stat-detail">${escapeHtml(item.detail)}</small>
      </article>
    `).join('');
    const breakdown = report.breakdown || [];
    const getChartAmount = (item) =>
      (Number(item.amount) || 0) + (Number(item.testAmount) || 0) + (Number(item.pendingAmount) || 0);
    const maxAmount = Math.max(0, ...breakdown.map(getChartAmount));
    $('#reportBars').innerHTML = breakdown.length ? breakdown.map((item) => {
      const realAmount = Number(item.amount) || 0;
      const testAmount = Number(item.testAmount) || 0;
      const pendingAmount = Number(item.pendingAmount) || 0;
      const totalAmount = realAmount + testAmount + pendingAmount;
      const width = maxAmount > 0 ? Math.round((totalAmount / maxAmount) * 100) : 0;
      const segmentWidth = (amount) => totalAmount > 0 ? (amount / totalAmount) * 100 : 0;
      return `<div class="admin-report-row"><span>${escapeHtml(item.label)}
        <small class="admin-report-meta">${Number(item.orders)} pedidos · ${Number(item.paidOrders)} pagados · ${Number(item.pendingOrders)} pendientes · ${Number(item.cancelledOrders)} cancelados</small></span>
        <div class="admin-report-track" aria-label="Importes por estado">
          <div class="admin-report-stack" style="width:${width}%">
            <span class="admin-report-segment real" style="width:${segmentWidth(realAmount)}%"></span>
            <span class="admin-report-segment test" style="width:${segmentWidth(testAmount)}%"></span>
            <span class="admin-report-segment pending" style="width:${segmentWidth(pendingAmount)}%"></span>
          </div>
        </div>
        <strong class="admin-report-value">
          <span>Real ${money(realAmount)}</span>
          <small>Prueba ${money(testAmount)} · Pendiente ${money(pendingAmount)}</small>
        </strong></div>`;
    }).join('') : '<p class="admin-empty-cell">No hay pedidos registrados en los últimos 30 días.</p>';
  }

  function renderAgeChecks() {
    const rows = state.ageChecks || [];
    $('#ageTable').innerHTML = rows.length ? rows.map((item) => `
      <tr><td>${escapeHtml(formatDate(item.at))}</td><td>${escapeHtml(item.name)}</td>
      <td>${escapeHtml(item.age)}</td><td>${badge(item.result)}</td>
      <td>${!item.reviewed ? `<div class="admin-row-actions">
        <button class="admin-button small primary" data-action="age-approve" data-id="${item.id}">Aprobar</button>
        <button class="admin-button small danger" data-action="age-reject" data-id="${item.id}">Rechazar</button>
      </div>` : '—'}</td></tr>
    `).join('') : emptyRow(5);
  }

  function renderSettings() {
    const settings = state.settings || {};
    const form = $('#settingsForm');
    if (!form) return;
    const gateway = $('[name="gateway"]', form);
    if (gateway) gateway.value = settings.gateway || 'PayPal';
    const threshold = $('[name="defaultStockThreshold"]', form);
    if (threshold) threshold.value = settings.defaultStockThreshold ?? 5;
    const maintenanceMode = $('[name="maintenanceMode"]', form);
    if (maintenanceMode) maintenanceMode.checked = settings.maintenanceMode === true;
  }

  function renderAll() {
    renderOverview();
    renderMovies();
    renderScreenings();
    renderRooms();
    renderProducts();
    renderPeople();
    renderAudit();
    renderReports();
    renderAgeChecks();
    renderSettings();
  }

  function openView(name) {
    $$('.admin-view').forEach((view) => view.classList.toggle('active', view.id === `view-${name}`));
    $$('.admin-nav-link').forEach((item) => item.classList.toggle('active', item.dataset.view === name));
    const titles = {
      overview: 'Resumen general', movies: 'Películas y funciones', rooms: 'Salas y asientos',
      concessions: 'Dulcería e inventario', refunds: 'Devoluciones',
      customers: 'Clientes y personal', audit: 'Auditoría', reports: 'Reportes y ventas',
      'age-checks': 'Verificación de edad', settings: 'Ajustes del sistema',
    };
    const heading = $('#adminPageTitle');
    const pageTitle = $('#pageTitle');
    if (pageTitle) pageTitle.textContent = titles[name] || name;
    if (name === 'refunds') loadRefunds();
  }

  const modal = $('#adminModal');
  function closeModal() {
    modal?.classList.remove('open');
    if (modal) modal.innerHTML = '';
  }

  function formField(field) {
    const id = `admin-field-${field.name}`;
    let control;
    const required = field.required === false ? '' : 'required';
    if (field.type === 'textarea') {
      control = `<textarea id="${id}" name="${field.name}" ${required}>${escapeHtml(field.value ?? '')}</textarea>`;
    } else if (field.type === 'select') {
      control = `<select id="${id}" name="${field.name}" ${required}>${(field.choices || []).map((choice) => {
        const option = typeof choice === 'string' ? { value: choice, label: choice } : choice;
        return `<option value="${escapeHtml(option.value)}" ${String(option.value) === String(field.value ?? '') ? 'selected' : ''}>${escapeHtml(option.label)}</option>`;
      }).join('')}</select>`;
    } else {
      const step = field.step ? `step="${escapeHtml(field.step)}"` : '';
      const min = field.min !== undefined ? `min="${escapeHtml(field.min)}"` : '';
      const max = field.max !== undefined ? `max="${escapeHtml(field.max)}"` : '';
      const readonly = field.readonly ? 'readonly' : '';
      control = `<input id="${id}" name="${field.name}" type="${field.type || 'text'}" value="${escapeHtml(field.value ?? '')}" ${required} ${step} ${min} ${max} ${readonly}>`;
    }
    return `<label class="admin-modal-field" for="${id}">${escapeHtml(field.label)}${control}</label>`;
  }

  function openForm({ title, fields, onSave, submit = 'Guardar', afterOpen }) {
    modal.innerHTML = `<div class="admin-modal-backdrop">
      <section class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="adminModalTitle">
        <div class="admin-modal-header"><h2 id="adminModalTitle">${escapeHtml(title)}</h2>
          <button type="button" class="admin-icon-button" data-close-modal aria-label="Cerrar">×</button></div>
        <form id="adminEntityForm"><div class="admin-modal-body">${fields.map(formField).join('')}</div>
          <div class="admin-modal-footer"><button type="button" class="admin-button secondary" data-close-modal>Cancelar</button>
          <button class="admin-button primary" type="submit">${escapeHtml(submit)}</button></div></form>
      </section>`;
    modal.classList.add('open');
    const form = $('#adminEntityForm', modal);
    if (afterOpen) afterOpen(form);
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const form = event.currentTarget;
      const button = $('button[type="submit"]', form);
      button.disabled = true;
      const data = Object.fromEntries(new FormData(form).entries());
      try {
        const result = await onSave(data);
        closeModal();
        await reload();
        notify(result.message || 'Cambios guardados.');
      } catch (error) {
        notify(error.message, 'error');
        button.disabled = false;
      }
    });
  }

  function movieFields(movie = {}) {
    return [
      { name: 'title', label: 'Título', value: movie.title },
      { name: 'genre', label: 'Género', value: movie.genre },
      { name: 'duration', label: 'Duración (minutos)', type: 'number', min: 1, value: movie.duration },
      { name: 'rating', label: 'Clasificación', value: movie.rating, required: false },
      { name: 'status', label: 'Estado', type: 'select', value: movie.status || 'En Cartelera', choices: ['En Cartelera', 'Próximamente', 'Fuera de Cartelera'] },
      { name: 'priceNormal', label: 'Precio normal (USD)', type: 'number', step: '0.01', min: 0.01, value: movie.priceNormal },
      { name: 'priceVip', label: 'Precio VIP (USD)', type: 'number', step: '0.01', min: 0.01, value: movie.priceVip },
      { name: 'price4d', label: 'Precio 4D (USD)', type: 'number', step: '0.01', min: 0.01, value: movie.price4d },
      { name: 'poster', label: 'URL del póster', value: movie.poster, required: false },
      { name: 'trailer', label: 'URL del tráiler', value: movie.trailer, required: false },
      { name: 'synopsis', label: 'Sinopsis', type: 'textarea', value: movie.synopsis, required: false },
    ];
  }

  function editMovie(movie = null) {
    openForm({
      title: movie ? 'Editar película' : 'Agregar película',
      fields: movieFields(movie || {}),
      onSave: (data) => request('save_movie', { ...data, id: movie?.id || '' }),
    });
  }

  function addScreening() {
    const movies = (state.movies || []).filter((movie) => movie.status !== 'Fuera de Cartelera');
    const rooms = (state.rooms || []).filter((room) => room.status === 'Habilitada');
    if (!movies.length || !rooms.length) {
      notify('Registra al menos una película activa y una sala activa antes de crear una función.', 'error');
      return;
    }
    openForm({
      title: 'Agregar función',
      fields: [
        { name: 'movieId', label: 'Película', type: 'select', choices: movies.map((movie) => ({ value: movie.id, label: movie.title })) },
        { name: 'room', label: 'Sala', type: 'select', choices: rooms.map((room) => ({ value: room.name, label: room.name })) },
        { name: 'format', label: 'Tipo de función', type: 'select', value: rooms[0].format, choices: ['Estándar', 'VIP', '4D'] },
        { name: 'dateTime', label: 'Fecha y hora', type: 'datetime-local' },
      ],
      afterOpen: (form) => {
        const format = $('[name="format"]', form);
        const room = $('[name="room"]', form);
        const filterRooms = () => {
          const compatible = rooms.filter((item) => item.format === format.value);
          room.innerHTML = compatible.map((item) => `<option value="${escapeHtml(item.name)}">${escapeHtml(item.name)}</option>`).join('');
          if (!compatible.length) room.innerHTML = '<option value="">No hay salas para este formato</option>';
        };
        format.addEventListener('change', filterRooms);
        filterRooms();
      },
      onSave: (data) => request('save_screening', data),
    });
  }

  function addRoom() {
    openForm({
      title: 'Agregar sala',
      fields: [
        { name: 'name', label: 'Nombre de sala' },
        { name: 'format', label: 'Tipo de sala', type: 'select', choices: ['Estándar', 'VIP', '4D'] },
        { name: 'rows', label: 'Filas (A-D)', type: 'number', min: 1, max: 4, value: 4 },
        { name: 'seatsPerRow', label: 'Asientos por fila (1-10)', type: 'number', min: 1, max: 10, value: 10 },
      ],
      onSave: (data) => request('save_room', { ...data, status: 'Habilitada' }),
    });
  }

  function productFields(product = {}) {
    return [
      { name: 'name', label: 'Nombre', value: product.name },
      { name: 'code', label: 'Código', value: product.code },
      { name: 'category', label: 'Categoría', type: 'select', value: product.category || 'snacks', choices: [
        { value: 'snacks', label: 'Snacks' }, { value: 'bebidas', label: 'Bebidas' },
        { value: 'chucherias', label: 'Chucherías' }, { value: 'combos', label: 'Combos' },
        { value: 'otros', label: 'Otros' },
      ] },
      { name: 'subcategory', label: 'Subcategoría', value: product.subcategory, required: false },
      { name: 'price', label: 'Precio (USD)', type: 'number', min: 0.01, step: '0.01', value: product.price },
      { name: 'stock', label: 'Existencias', type: 'number', min: 0, value: product.stock ?? 0 },
      { name: 'threshold', label: 'Alerta de inventario', type: 'number', min: 0, value: product.threshold ?? state.settings?.defaultStockThreshold ?? 5 },
      { name: 'imageUrl', label: 'URL de imagen', value: product.imageUrl, required: false },
      { name: 'description', label: 'Descripción', type: 'textarea', value: product.description, required: false },
    ];
  }

  function editProduct(product = null) {
    openForm({
      title: product ? 'Editar producto' : 'Agregar producto',
      fields: productFields(product || {}),
      onSave: (data) => request('save_snack', { ...data, id: product?.id || 0 }),
    });
  }

  function userFields(user = {}, isNew = false) {
    const fields = [
      { name: 'firstName', label: 'Nombre(s)', value: user.firstName },
      { name: 'lastName', label: 'Apellido(s)', value: user.lastName },
      { name: 'email', label: 'Correo', type: 'email', value: user.email },
    ];
    if (isNew) {
      fields.push({ name: 'cedula', label: 'Cédula', value: user.cedula });
      fields.push({ name: 'password', label: 'Contraseña temporal', type: 'password' });
    } else {
      fields.push({ name: 'cedula', label: 'Cédula (no editable)', value: user.cedula, required: false, readonly: true });
    }
    fields.push(
      { name: 'birthDate', label: 'Fecha de nacimiento', type: 'date', value: user.birthDate },
      { name: 'role', label: 'Rol', type: 'select', value: user.role || 'Usuario', choices: [
        { value: 'Usuario', label: 'Usuario' }, { value: 'Admin', label: 'Administrador' },
      ] },
    );
    return fields;
  }

  function editUser(user = null) {
    const isNew = !user;
    openForm({
      title: isNew ? 'Agregar cuenta' : 'Editar cuenta',
      fields: userFields(user || {}, isNew),
      onSave: (data) => request('save_user', {
        ...data, status: user?.status || 'Activo', id: user?.id || 0,
      }),
    });
  }

  function confirmAction(message, callback) {
    if (window.confirm(message)) callback();
  }

  async function perform(action, data, successMessage) {
    try {
      const result = await request(action, data);
      await reload();
      notify(result.message || successMessage || 'Operación completada.');
    } catch (error) {
      notify(error.message, 'error');
    }
  }

  async function loadRefunds() {
    const body = $('#refundsTable');
    if (!body) return;
    body.innerHTML = emptyRow(6, 'Cargando solicitudes…');
    try {
      const response = await fetch('admin_reembolsos.php', { headers: { Accept: 'application/json' } });
      const result = await response.json();
      if (!response.ok || result.ok !== true) throw new Error(result.message || 'No se pudieron cargar las solicitudes.');
      const rows = result.solicitudes || [];
      body.innerHTML = rows.length ? rows.map((item) => {
        const transitions = {
          en_espera: [{ value: 'en_revision', label: 'En revisión' }, { value: 'cancelado', label: 'Cancelado' }],
          en_revision: [{ value: 'cancelado', label: 'Cancelado' }, { value: 'aceptado', label: 'Aceptado' }],
        }[item.estado_codigo] || [];
        return `<tr><td>${escapeHtml(item.solicitud_codigo)}<br><small>${escapeHtml(item.boleto_codigo)} · ${escapeHtml(item.pelicula)} · ${escapeHtml(item.asiento)}</small></td>
          <td>${escapeHtml(`${item.nombre} ${item.apellido}`)}<br><small>${escapeHtml(item.email)}</small></td>
          <td>${escapeHtml(item.motivo)}<br><small>${escapeHtml(item.descripcion || '')}</small></td>
          <td>${money(item.monto_solicitado)}</td><td>${badge(item.estado)}</td>
          <td>${transitions.length ? `<select class="admin-inline-select" data-action="refund-status" data-id="${item.detalle_id}">
            <option value="">Cambiar estado…</option>${transitions.map((status) =>
              `<option value="${status.value}">${status.label}</option>`).join('')}
          </select>` : '<span class="admin-subtext">Solicitud cerrada</span>'}</td></tr>`;
      }).join('') : emptyRow(6, 'No hay solicitudes de reembolso.');
    } catch (error) {
      body.innerHTML = emptyRow(6, error.message);
    }
  }

  async function updateRefundStatus(id, status) {
    if (!status) return;
    const response = window.prompt('Respuesta para el cliente (opcional):', '');
    if (response === null) {
      await loadRefunds();
      return;
    }
    try {
      const resultResponse = await fetch('admin_reembolsos.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-Token': $('meta[name="csrf-token"]')?.content || '',
        },
        body: JSON.stringify({ detalle_id: Number(id), estado: status, respuesta: response }),
      });
      const result = await resultResponse.json();
      if (!resultResponse.ok || result.ok !== true) throw new Error(result.message || 'No se pudo actualizar la solicitud.');
      notify(result.message || 'Estado del reembolso actualizado.');
      await loadRefunds();
      await reload();
    } catch (error) {
      notify(error.message, 'error');
      await loadRefunds();
    }
  }

  function downloadCsv(filename, rows) {
    const content = rows.map((row) => row.map((value) =>
      `"${String(value ?? '').replace(/"/g, '""')}"`).join(',')).join('\r\n');
    const objectUrl = URL.createObjectURL(new Blob([`\uFEFF${content}`], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = objectUrl;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(objectUrl), 0);
  }

  document.addEventListener('click', async (event) => {
    if (event.target.classList?.contains('admin-modal-backdrop')) {
      closeModal();
      return;
    }
    const close = event.target.closest('[data-close-modal]');
    if (close) {
      closeModal();
      return;
    }
    const nav = event.target.closest('[data-view]');
    if (nav) {
      openView(nav.dataset.view);
      return;
    }
    const button = event.target.closest('[data-action]');
    if (!button) return;
    if (button.dataset.action === 'navigate') {
      openView(button.dataset.target);
      return;
    }
    const id = Number(button.dataset.id) || button.dataset.id;
    const movie = (state.movies || []).find((item) => String(item.id) === String(id));
    const product = (state.products || []).find((item) => Number(item.id) === Number(id));
    const user = [...(state.customers || []), ...(state.staff || [])].find((item) => Number(item.id) === Number(id));

    switch (button.dataset.action) {
      case 'add-movie': editMovie(); break;
      case 'edit-movie': if (movie) editMovie(movie); break;
      case 'archive-movie':
        confirmAction('¿Archivar esta película? Se conservarán sus pedidos y boletos históricos.', () =>
          perform('delete_movie', { id }, 'Película archivada.'));
        break;
      case 'add-screening': addScreening(); break;
      case 'cancel-screening':
        confirmAction('¿Cancelar esta función? Los boletos existentes conservarán su historial.', () =>
          perform('cancel_screening', { id }, 'Función cancelada.'));
        break;
      case 'add-room': addRoom(); break;
      case 'delete-room':
        confirmAction('¿Retirar esta sala? Se cancelarán sus funciones activas sin boletos. Si existen boletos registrados, la sala quedará inactiva para conservar el historial. No se puede retirar si tiene boletos activos para funciones futuras.', () =>
          perform('delete_room', { id }, 'Sala retirada.'));
        break;
      case 'cancel-ticket':
        confirmAction('¿Cancelar el boleto y liberar el asiento? El reembolso se gestiona por separado.', () =>
          perform('cancel_ticket', { ticketCode: id }, 'Boleto cancelado y asiento liberado.'));
        break;
      case 'add-product': editProduct(); break;
      case 'review-stock': {
        openView('concessions');
        const typeFilter = $('#productTypeFilter');
        if (typeFilter) typeFilter.value = '';
        const search = $('#productSearch');
        if (search) {
          search.value = product?.code || product?.name || '';
          renderProducts();
        }
        break;
      }
      case 'edit-product': if (product) editProduct(product); break;
      case 'stock-up': perform('adjust_stock', { id, delta: 1 }, 'Inventario actualizado.'); break;
      case 'stock-down': perform('adjust_stock', { id, delta: -1 }, 'Inventario actualizado.'); break;
      case 'toggle-product':
        if (product?.active) {
          confirmAction('¿Eliminar este producto? Si tiene historial de compras, se desactivará para conservarlo.', () =>
            perform('delete_snack', { id }, 'Producto desactivado o eliminado.'));
        } else {
          perform('set_snack_status', { id, active: 1 }, 'Producto reactivado.');
        }
        break;
      case 'add-customer': editUser(); break;
      case 'edit-user': if (user) editUser(user); break;
      case 'toggle-user':
        perform('set_user_status', { id, status: user?.status === 'Activo' ? 'Desactivado' : 'Activo' }, 'Estado de la cuenta actualizado.');
        break;
      case 'age-approve':
        perform('review_age', { id, status: 'verificada' }, 'Verificación aprobada.');
        break;
      case 'age-reject': {
        const note = window.prompt('Motivo del rechazo (opcional):', '');
        if (note !== null) perform('review_age', { id, status: 'rechazada', note }, 'Verificación rechazada.');
        break;
      }
      case 'test-gateway':
        perform('test_gateway', {}, '');
        break;
      case 'export-audit':
        downloadCsv('auditoria-cineplex.csv', [
          ['Fecha', 'Administrador', 'Acción', 'Detalle'],
          ...(state.audit || []).map((entry) => [entry.at, entry.actor, entry.action, entry.detail]),
        ]);
        break;
      case 'export-report':
        downloadCsv('reporte-ventas-cineplex.csv', [
          ['Concepto', 'Pedidos', 'Pagados', 'Pendientes', 'Cancelados', 'Ingresos reales (USD)', 'Pruebas (USD)', 'Pendiente de cobro (USD)'],
          ...(state.reports?.breakdown || []).map((item) => [
            item.label, item.orders, item.paidOrders, item.pendingOrders, item.cancelledOrders,
            item.amount, item.testAmount, item.pendingAmount,
          ]),
          [
            'Totales últimos 30 días',
            state.reports?.orders || 0,
            state.reports?.paidOrders || 0,
            state.reports?.pendingOrders || 0,
            state.reports?.cancelledOrders || 0,
            state.reports?.revenue || 0,
            state.reports?.testRevenue || 0,
            state.reports?.pendingRevenue || 0,
          ],
          ['Boletos pagados activos o usados', state.reports?.ticketsSold || 0, '', '', '', '', '', ''],
          ['Compras locales de prueba pagadas (excluidas)', state.reports?.testOrders || 0, '', '', '', '', state.reports?.testRevenue || 0, ''],
        ]);
        break;
      case 'refresh-report':
        try {
          await reload();
          notify('Reporte actualizado.');
        } catch (error) {
          notify(`No se pudo actualizar el reporte: ${error.message}`, 'error');
        }
        break;
      case 'reset-demo':
        notify('Los datos se cargan desde la base de datos; no existe un restablecimiento de demostración.', 'error');
        break;
      default: break;
    }
  });

  document.addEventListener('change', async (event) => {
    const control = event.target.closest('[data-action]');
    if (!control) return;
    const id = Number(control.dataset.id);
    switch (control.dataset.action) {
      case 'room-status':
        perform('set_room_status', { id, status: control.value }, 'Estado de la sala actualizado.');
        break;
      case 'seat-status': {
        const room = (state.rooms || []).find((item) => Number(item.id) === id);
        const seat = room?.seats?.find((item) => item.id === control.dataset.seat);
        const status = seat?.status === 'Disponible' ? 'Mantenimiento' : 'Disponible';
        perform('seat_status', { roomId: id, seatId: control.dataset.seat, status }, 'Asiento actualizado.');
        break;
      }
      case 'staff-role': {
        const user = (state.staff || []).find((item) => Number(item.id) === id);
        if (user) perform('save_user', {
          id, firstName: user.firstName, lastName: user.lastName, email: user.email,
          birthDate: user.birthDate, role: control.value, status: user.status,
        }, 'Rol actualizado.');
        break;
      }
      case 'refund-status':
        updateRefundStatus(id, control.value);
        break;
      default: break;
    }
  });

  document.addEventListener('input', (event) => {
    if (event.target.id === 'movieSearch') renderMovies();
    if (event.target.id === 'screeningSearch') renderScreenings();
    if (event.target.id === 'productSearch') renderProducts();
    if (event.target.id === 'userSearch') renderPeople();
  });
  $('#productTypeFilter')?.addEventListener('change', renderProducts);

  $('#settingsForm')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const data = Object.fromEntries(new FormData(form).entries());
    data.maintenanceMode = $('[name="maintenanceMode"]', form).checked;
    try {
      const result = await request('save_settings', data);
      await reload();
      notify(result.message || 'Ajustes guardados.');
    } catch (error) {
      notify(error.message, 'error');
    }
  });

  const csrf = $('meta[name="csrf-token"]')?.content;
  if (!csrf) notify('No se encontró el token de seguridad del panel. Recarga la página.', 'error');
  reload().catch((error) => {
    notify(`No se pudo cargar el panel: ${error.message}`, 'error');
  });
})();
