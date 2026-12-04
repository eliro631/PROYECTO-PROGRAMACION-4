(() => {
  const layout = typeof getLayoutConfig === 'function'
    ? getLayoutConfig()
    : { viewBase: window.location.pathname.includes('/views/') ? '' : 'views/' };
  const apiUrl = `${layout.viewBase}chat_api.php`;
  const markup = `
    <div class="cineplex-chat-widget">
      <button class="cineplex-chat-toggle" id="cineChatToggle" type="button" aria-expanded="false" aria-controls="cineChatPanel">
        <span class="cineplex-chat-toggle-icon" aria-hidden="true">✦</span>
        <span>Asistente IA</span>
      </button>
      <section class="cineplex-chat-panel" id="cineChatPanel" aria-label="Chat con el asistente de CinePleX" hidden>
        <header class="cineplex-chat-header">
          <div>
            <h2 class="cineplex-chat-heading">Asistente CinePleX</h2>
            <p class="cineplex-chat-status" id="cineChatStatus" role="status">Conectando…</p>
          </div>
          <button class="cineplex-chat-close" id="cineChatClose" type="button" aria-label="Cerrar chat">×</button>
        </header>
        <div class="cineplex-chat-messages" id="cineChatMessages" role="log" aria-live="polite" aria-relevant="additions"></div>
        <p class="cineplex-chat-error" id="cineChatError" role="status"></p>
        <form class="cineplex-chat-form" id="cineChatForm">
          <textarea class="cineplex-chat-input" id="cineChatInput" rows="1" maxlength="1500" placeholder="Escribe tu consulta…" aria-label="Mensaje" disabled></textarea>
          <button class="cineplex-chat-send" id="cineChatSend" type="submit" aria-label="Enviar mensaje" disabled>➤</button>
        </form>
        <p class="cineplex-chat-disclaimer">No compartas contraseñas, códigos ni datos de pago.</p>
      </section>
    </div>`;

  document.body.insertAdjacentHTML('beforeend', markup);

  const toggle = document.getElementById('cineChatToggle');
  const panel = document.getElementById('cineChatPanel');
  const close = document.getElementById('cineChatClose');
  const messages = document.getElementById('cineChatMessages');
  const status = document.getElementById('cineChatStatus');
  const error = document.getElementById('cineChatError');
  const form = document.getElementById('cineChatForm');
  const input = document.getElementById('cineChatInput');
  const send = document.getElementById('cineChatSend');
  let csrfToken = '';
  let available = false;
  let busy = false;

  const setOpen = (open) => {
    panel.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
    if (open && available) input.focus();
  };

  const addMessage = (role, text) => {
    const item = document.createElement('div');
    item.className = `cineplex-chat-message cineplex-chat-message-${role}`;
    item.textContent = text;
    messages.appendChild(item);
    messages.scrollTop = messages.scrollHeight;
  };

  const setAvailable = (enabled) => {
    available = enabled;
    input.disabled = !enabled || busy;
    send.disabled = !enabled || busy;
  };

  toggle.addEventListener('click', () => setOpen(panel.hidden));
  close.addEventListener('click', () => setOpen(false));

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const message = input.value.trim();
    if (!available || busy || !message) return;

    busy = true;
    setAvailable(true);
    error.textContent = '';
    status.textContent = 'Consultando al asistente…';
    send.disabled = true;

    try {
      const response = await fetch(apiUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({ message })
      });
      const result = await response.json();
      if (!response.ok || result.ok !== true) {
        throw new Error(result.message || 'No se pudo completar la consulta.');
      }

      input.value = '';
      addMessage('user', result.userMessage);
      addMessage('assistant', result.assistantMessage);
      status.textContent = 'Asistente disponible';
    } catch (requestError) {
      error.textContent = requestError.message || 'No se pudo conectar con el asistente.';
      status.textContent = 'No se pudo completar la consulta';
    } finally {
      busy = false;
      setAvailable(available);
      if (available) input.focus();
    }
  });

  fetch(apiUrl, { credentials: 'same-origin', cache: 'no-store' })
    .then(async (response) => {
      const result = await response.json();
      if (!response.ok || result.ok !== true) {
        throw new Error(result.message || 'No se pudo inicializar el chat.');
      }

      csrfToken = result.csrfToken;
      if (result.available !== true) {
        status.textContent = 'Proveedor de IA pendiente';
        const notice = document.createElement('p');
        notice.className = 'cineplex-chat-unavailable';
        notice.textContent = result.notice || 'El chat se habilitará al configurar un proveedor de IA.';
        messages.appendChild(notice);
        return;
      }

      setAvailable(true);
      status.textContent = 'Asistente disponible';
      result.messages.forEach((message) => addMessage(message.role, message.message));
      if (result.messages.length === 0) {
        addMessage('assistant', '¡Hola! Puedo ayudarte con películas, funciones e información del inventario de CinePleX.');
      }
    })
    .catch((requestError) => {
      status.textContent = 'Chat temporalmente no disponible';
      error.textContent = requestError.message || 'No se pudo conectar con el servicio.';
    });
})();
