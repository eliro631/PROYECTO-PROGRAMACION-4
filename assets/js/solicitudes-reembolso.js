(() => {
  const ticketHost = document.getElementById('eligibleTickets');
  const requestHost = document.getElementById('refundRequests');
  const form = document.getElementById('refundRequestForm');
  const submitButton = document.getElementById('submitRefundRequest');
  const message = document.getElementById('refundFormMessage');
  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
  const money = new Intl.NumberFormat('es-VE', { style: 'currency', currency: 'USD' });

  const text = (tag, value, className = '') => {
    const element = document.createElement(tag);
    element.textContent = value == null ? '' : String(value);
    if (className) element.className = className;
    return element;
  };

  async function request(url, options = {}) {
    const response = await fetch(url, {
      credentials: 'same-origin',
      ...options
    });
    const result = await response.json();
    if (!response.ok || !result.ok) {
      throw new Error(result.message || 'No se pudo completar la solicitud.');
    }
    return result;
  }

  function renderTickets(tickets) {
    ticketHost.replaceChildren();
    if (!tickets.length) {
      ticketHost.append(text('p', 'No tienes boletos pagados elegibles para solicitar reembolso.', 'refund-empty'));
      return;
    }

    tickets.forEach((ticket) => {
      const label = document.createElement('label');
      label.className = 'refund-ticket';
      const checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.name = 'ticket_codes';
      checkbox.value = ticket.codigo;

      const details = document.createElement('span');
      details.className = 'refund-ticket-copy';
      details.append(
        text('strong', `${ticket.pelicula} · Butaca ${ticket.asiento}`),
        text('small', `Boleto ${ticket.codigo} · Pedido ${ticket.pedido_codigo}`),
        text('small', `${ticket.fecha} · ${ticket.hora} · ${ticket.sala} · ${money.format(Number(ticket.monto))}`)
      );
      label.append(checkbox, details);
      ticketHost.append(label);
    });
  }

  function renderRequests(requests) {
    requestHost.replaceChildren();
    if (!requests.length) {
      requestHost.append(text('p', 'Todavía no has enviado solicitudes.', 'refund-empty'));
      return;
    }

    requests.forEach((requestItem) => {
      const card = document.createElement('article');
      card.className = 'refund-request';
      const head = document.createElement('div');
      head.className = 'refund-request-head';
      head.append(
        text('strong', requestItem.codigo),
        text('span', requestItem.created_at, 'refund-muted')
      );
      card.append(head, text('p', requestItem.motivo));
      if (requestItem.descripcion) {
        card.append(text('p', requestItem.descripcion, 'refund-muted'));
      }

      requestItem.boletos.forEach((ticket) => {
        const row = document.createElement('div');
        row.className = 'refund-request-ticket';
        const summary = `${ticket.codigo} · ${ticket.pelicula} · Butaca ${ticket.asiento} · ${money.format(Number(ticket.monto))}`;
        row.append(text('div', summary), text('span', ticket.estado, 'refund-status'));
        if (ticket.respuesta_admin) row.append(text('div', ticket.respuesta_admin));
        card.append(row);
      });
      requestHost.append(card);
    });
  }

  async function loadRequests() {
    ticketHost.replaceChildren(text('p', 'Cargando tus boletos...', 'refund-empty'));
    requestHost.replaceChildren(text('p', 'Cargando solicitudes...', 'refund-empty'));
    const data = await request('solicitudes_reembolso.php');
    renderTickets(data.boletos_disponibles);
    renderRequests(data.solicitudes);
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    message.textContent = '';
    message.className = 'refund-message';

    const ticketCodes = Array.from(form.querySelectorAll('input[name="ticket_codes"]:checked'))
      .map((input) => input.value);
    if (!ticketCodes.length) {
      message.textContent = 'Selecciona al menos un boleto.';
      message.classList.add('error');
      return;
    }
    if (ticketCodes.length > 20) {
      message.textContent = 'Puedes incluir hasta 20 boletos por solicitud.';
      message.classList.add('error');
      return;
    }

    submitButton.disabled = true;
    submitButton.textContent = 'Enviando...';
    try {
      const result = await request('solicitudes_reembolso.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({
          ticket_codes: ticketCodes,
          motivo: form.elements.motivo.value,
          descripcion: form.elements.descripcion.value
        })
      });
      message.textContent = `${result.message} Referencia: ${result.codigo}.`;
      message.classList.add('success');
      form.reset();
      await loadRequests();
    } catch (error) {
      message.textContent = error.message || 'No se pudo enviar la solicitud.';
      message.classList.add('error');
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = 'Enviar solicitud';
    }
  });

  loadRequests().catch((error) => {
    ticketHost.replaceChildren(text('p', error.message || 'No se pudieron cargar tus boletos.', 'refund-empty'));
    requestHost.replaceChildren(text('p', 'No se pudieron cargar tus solicitudes.', 'refund-empty'));
  });
})();
