/* ==========================================
   CinePleX - INYECTOR DE LAYOUT (APPBAR & FOOTER) + CARRITO GLOBAL
   ========================================== */

function getLayoutConfig() {
  const normPath = window.location.pathname.replace(/\\/g, '/');
  const isInViews = normPath.includes('/views/');
  return {
    assetBase: isInViews ? '../assets/' : 'assets/',
    viewBase: isInViews ? '' : 'views/'
  };
}

function getNavbarHTML() {
  const { assetBase, viewBase } = getLayoutConfig();
  return `
  <header class="navbar">
    <button class="nav-mobile-menu-toggle" id="navMobileMenuToggle" type="button"
      aria-label="Abrir menú de navegación" aria-expanded="false" aria-controls="navMenu">
      <span></span><span></span><span></span>
    </button>
    <a href="${viewBase}home.html" class="nav-brand">
      <div class="nav-logo-container" style="display: flex; align-items: center; gap: 8px;">
        <div style="width: 38px; height: 38px; background: #6d28d9; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 1.25rem; color: #ffffff; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4); border: 1px solid rgba(139, 92, 246, 0.3);">
          X
        </div>
        <span style="font-size: 1.45rem; font-weight: 800; letter-spacing: -0.02em; color: #ffffff;">Cine<span style="color: #8b5cf6;">PleX</span></span>
      </div>
    </a>

    <nav class="nav-menu" id="navMenu" aria-label="Navegación principal">
      <span class="nav-mobile-section-label">Navegación</span>
      <a href="${viewBase}home.html#cartelera" class="nav-item" data-section="cartelera">Cartelera</a>
      <a href="${viewBase}home.html#preventa" class="nav-item" data-section="preventa">Preventa</a>
      <a href="${viewBase}home.html#proximamente" class="nav-item" data-section="proximamente">Próximamente</a>
      <a href="${viewBase}contacto.html" class="nav-item" data-section="contacto">Contacto</a>
      <a href="${viewBase}carameleria.html" class="nav-item" data-section="carameleria">Caramelería</a>
      <span class="nav-indicator"></span>
      <div class="nav-mobile-preferences">
        <span class="nav-mobile-section-label">Tu cuenta y preferencias</span>
        <button class="nav-mobile-action" id="navMobileThemeToggle" type="button">
          <span>Cambiar tema</span><strong id="navMobileThemeState">Oscuro</strong>
        </button>
        <a class="nav-mobile-action" href="${viewBase}pagos.php">
          <span>Su compra / carrito</span><strong id="navMobileCartBadge">0</strong>
        </a>
        <a class="nav-mobile-action" id="navMobileUserLink" href="${viewBase}login.php">Iniciar sesión</a>
      </div>
    </nav>

    <!-- BUSCADOR CINEPLEX EN EL NAVBAR -->
    <div class="nav-search-wrapper" id="navSearchWrapper">
      <div class="nav-search-box">
        <svg class="nav-search-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <input type="text" id="navSearchInput" class="nav-search-input" placeholder="Buscar películas..." autocomplete="off">
        <button type="button" id="navSearchClearBtn" class="nav-search-clear" style="display: none;" title="Limpiar">✕</button>
      </div>

      <!-- DESPLEGABLE EN VIVO DE RESULTADOS -->
      <div class="nav-search-results" id="navSearchResults"></div>
    </div>

    <div class="nav-actions">
      <!-- MODO OSCURO / CLARO -->
      <button class="btn-theme-toggle" id="themeToggle" title="Cambiar Tema">
        <svg id="themeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9z"></path>
        </svg>
      </button>

      <!-- BOTÓN DEL CARRITO EN LA BARRA SUPERIOR -->
      <button class="nav-cart-btn" id="navCartBtn" title="Ver Carrito de Compras">
        <svg class="cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="8" cy="21" r="1" fill="currentColor"></circle>
          <circle cx="19" cy="21" r="1" fill="currentColor"></circle>
          <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
        </svg>
        <span class="cart-badge" id="navCartBadge">0</span>
      </button>

      <!-- MENÚ DESPLEGABLE "SU COMPRA" -->
      <div class="nav-cart-dropdown" id="navCartDropdown">
        <div class="nav-cart-header">
          <div class="nav-cart-title">
            <svg class="cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px;">
              <circle cx="8" cy="21" r="1" fill="currentColor"></circle>
              <circle cx="19" cy="21" r="1" fill="currentColor"></circle>
              <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
            </svg>
            <h3>Su Compra</h3>
          </div>
          <button class="nav-cart-close" id="navCartClose" title="Cerrar">✕</button>
        </div>

        <div class="nav-cart-body" id="navCartBody">
          <!-- Renderizado dinámico -->
        </div>

        <div class="nav-cart-footer">
          <div class="nav-cart-summary">
            <div class="summary-line">
              <span>Precio:</span>
              <span id="navCartSubtotal">$0.00</span>
            </div>
            <div class="summary-line">
              <span>Precio:</span>
              <span id="navCartFee">$1.50</span>
            </div>
            <div class="summary-divider"></div>
            <div class="summary-line total-line">
              <span>Total precio:</span>
              <span id="navCartTotal" class="total-highlight">$0.00</span>
            </div>
          </div>
          <a href="${viewBase}pagos.php" class="btn-nav-checkout">IR A PAGAR</a>
        </div>
      </div>

      <!-- BOTÓN DE PERFIL / USUARIO -->
      <a href="${viewBase}login.php" class="btn-user-icon" title="Mi Perfil">
        <svg class="icon-user" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
      </a>
    </div>
  </header>
  `;
}

function getFooterHTML() {
  const { assetBase, viewBase } = getLayoutConfig();
  return `
  <footer class="site-footer">
    <div class="footer-glow-line"></div>
    <div class="footer-container">
      
      <div class="footer-brand-col">
        <a href="${viewBase}home.html" class="footer-logo-link">
          <img src="${assetBase}img/logo.png" alt="CinePleX Logo" class="footer-logo-img">
        </a>
        <p class="footer-desc">
          La experiencia cinematográfica definitiva. Disfruta de estrenos mundiales en salas VIP reclinables, sonido inmersivo Dolby Atmos y tecnología 4D de última generación.
        </p>
        <div class="footer-socials">
          <a href="#" class="social-circle" title="Instagram">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
              <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
              <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
            </svg>
          </a>
          <a href="#" class="social-circle" title="X">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M4 4l11.733 16h4.267l-11.733 -16z"></path>
              <path d="M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772"></path>
            </svg>
          </a>
          <a href="#" class="social-circle" title="TikTok">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"></path>
            </svg>
          </a>
          <a href="#" class="social-circle" title="YouTube">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"></path>
              <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"></polygon>
            </svg>
          </a>
        </div>
      </div>

      <div class="footer-links-col">
        <h4>Explorar</h4>
        <ul>
          <li><a href="${viewBase}home.html#cartelera">Cartelera Hoy</a></li>
          <li><a href="${viewBase}home.html#preventa">Preventa Exclusiva</a></li>
          <li><a href="${viewBase}home.html#proximamente">Próximos Estrenos</a></li>
          <li><a href="${viewBase}carameleria.html">Caramelería Online</a></li>
          <li><a href="${viewBase}home.html#promos">Promociones y Club</a></li>
        </ul>
      </div>

      <div class="footer-links-col">
        <h4>Nuestras Salas</h4>
        <ul>
          <li><a href="#">Salas VIP Reclinables</a></li>
          <li><a href="#">Experiencia 4D E-Motion</a></li>
          <li><a href="#">Pantalla Gigante IMAX</a></li>
          <li><a href="#">Sonido Dolby Atmos</a></li>
          <li><a href="#">Eventos Corporativos</a></li>
        </ul>
      </div>

      <div class="footer-links-col">
        <h4>Soporte y Legal</h4>
        <ul>
          <li><a href="${viewBase}perfil.html">Mi Perfil / Mi Cuenta</a></li>
          <li><a href="#">Validación de Edad (+18)</a></li>
          <li><a href="#">Términos y Condiciones</a></li>
          <li><a href="#">Políticas de Privacidad</a></li>
          <li><a href="${viewBase}contacto.html">Contacto y Ayuda</a></li>
        </ul>
      </div>

    </div>

    <!-- SECCIÓN DE TIPOS DE PAGO Y DERECHOS -->
    <div class="footer-bottom">
      <div class="footer-bottom-content">
        <p>© 2026 <span>CinePleX</span>. Todos los derechos reservados.</p>
        <div class="footer-payment-badges">
          <span class="pay-badge">Visa</span>
          <span class="pay-badge">Mastercard</span>
          <span class="pay-badge">Pago Móvil</span>
          <span class="pay-badge">USDT / Crypto</span>
        </div>
      </div>

    </div>
  </footer>
  `;
}

/* ==========================================
   OBJETO GLOBAL: GESTIÓN DE CARRITO CINEPLEX (ENTRADAS + SNACKS)
   ========================================== */
const DEFAULT_CART_ITEMS = [];

window.CineCart = {
  _inventoryCsrf: '',
  _inventorySyncTimer: null,
  _inventorySyncQueue: Promise.resolve(),

  getItems() {
    try {
      const data = localStorage.getItem('cineplex_cart');
      if (data) return JSON.parse(data);
    } catch (e) { }
    localStorage.setItem('cineplex_cart', JSON.stringify(DEFAULT_CART_ITEMS));
    return DEFAULT_CART_ITEMS;
  },

  save(items) {
    localStorage.setItem('cineplex_cart', JSON.stringify(items));
    this.updateUI();
    this.syncInventory(items);
  },

  async initializeInventorySync() {
    if (window.location.protocol === 'file:') return;
    try {
      const { viewBase } = getLayoutConfig();
      const response = await fetch(`${viewBase}cart_sync.php`, {
        credentials: 'same-origin',
        cache: 'no-store',
      });
      const result = await response.json();
      if (!response.ok || result.ok !== true || typeof result.csrfToken !== 'string') {
        throw new Error(result.message || 'No se pudo iniciar la sincronización del carrito.');
      }
      this._inventoryCsrf = result.csrfToken;
      this.syncInventory(this.getItems());
    } catch (error) {
      console.error('CinePleX cart synchronization could not start:', error);
      if (this.getItems().some((item) => item.productId && item.tipo !== 'Entrada')) {
        this.showToast('No se pudo sincronizar el carrito con el inventario.');
      }
    }
  },

  syncInventory(items) {
    if (!this._inventoryCsrf || window.location.protocol === 'file:') return;
    const snapshot = (Array.isArray(items) ? items : [])
      .filter((item) => item && item.tipo !== 'Entrada'
        && Number.isInteger(Number(item.productId)) && Number(item.productId) > 0
        && Number.isInteger(Number(item.cantidad)) && Number(item.cantidad) > 0)
      .map((item) => ({
        productId: Number(item.productId),
        quantity: Number(item.cantidad),
      }));

    clearTimeout(this._inventorySyncTimer);
    this._inventorySyncTimer = setTimeout(() => {
      this._inventorySyncQueue = this._inventorySyncQueue
        .then(async () => {
          const { viewBase } = getLayoutConfig();
          const response = await fetch(`${viewBase}cart_sync.php`, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': this._inventoryCsrf,
            },
            body: JSON.stringify({ items: snapshot }),
          });
          const result = await response.json();
          if (!response.ok || result.ok !== true) {
            throw new Error(result.message || 'No se pudo actualizar el carrito en el inventario.');
          }
        })
        .catch((error) => {
          console.error('CinePleX cart inventory synchronization failed:', error);
          if (snapshot.length > 0) this.showToast('No se pudo sincronizar el carrito con el inventario.');
        });
    }, 250);
  },

  addItem(item) {
    const items = this.getItems();
    const type = item.tipo || 'Snack';
    const existing = type === 'Entrada' ? null : items.find(i =>
      i.tipo === type && (
        (item.productId && Number(i.productId) === Number(item.productId))
        || (item.productCode && i.productCode === item.productCode)
        || (!i.productId && !i.productCode && i.nombre === item.nombre)
      )
    );
    if (existing) {
      existing.cantidad += 1;
      existing.productId = existing.productId || item.productId || null;
      existing.productCode = existing.productCode || item.productCode || null;
    } else {
      items.push({
        id: item.id || Date.now().toString(),
        nombre: item.nombre,
        tipo: type,
        precio: parseFloat(item.precio),
        cantidad: 1,
        img: item.img || '',
        productId: item.productId || null,
        productCode: item.productCode || null,
        showtimeId: item.showtimeId || null,
        pelicula: item.pelicula || '',
        salaNombre: item.salaNombre || '',
        tipoEntrada: item.tipoEntrada || '',
        horario: item.horario || '',
        fecha: item.fecha || '',
        butacas: item.butacas || [],
        precioUnitario: item.precioUnitario || null
      });
    }
    this.save(items);
    const shortName = item.nombre.length > 36 ? item.nombre.slice(0, 34) + '...' : item.nombre;
    this.showToast(`"${shortName}" añadido al carrito`);
    this.animateBadge();
    this.openDropdown();
  },

  clear() {
    this.save([]);
    try {
      localStorage.removeItem('cineplex_tickets_carrito');
      localStorage.removeItem('cineplex_ticket_actual');
    } catch (e) { }
  },

  removeItem(id, event) {
    if (event && event.stopPropagation) event.stopPropagation();
    let items = this.getItems();
    items = items.filter(i => i.id !== id);
    this.save(items);
    try {
      let tickets = JSON.parse(localStorage.getItem('cineplex_tickets_carrito') || '[]');
      tickets = tickets.filter(t => t.id !== id);
      localStorage.setItem('cineplex_tickets_carrito', JSON.stringify(tickets));
    } catch (e) { }
  },

  changeQty(id, delta, event) {
    if (event && event.stopPropagation) event.stopPropagation();
    let items = this.getItems();
    const item = items.find(i => i.id === id);
    if (item) {
      item.cantidad += delta;
      if (item.cantidad <= 0) {
        items = items.filter(i => i.id !== id);
      }
      this.save(items);
    }
  },

  toggleDropdown() {
    const dropdown = document.getElementById('navCartDropdown');
    if (dropdown) dropdown.classList.toggle('active');
  },

  openDropdown() {
    const dropdown = document.getElementById('navCartDropdown');
    if (dropdown) {
      dropdown.classList.add('active');
      this._justOpened = true;
      setTimeout(() => { this._justOpened = false; }, 150);
    }
  },

  closeDropdown() {
    const dropdown = document.getElementById('navCartDropdown');
    if (dropdown) dropdown.classList.remove('active');
  },

  animateBadge() {
    const badge = document.getElementById('navCartBadge');
    if (badge) {
      badge.classList.remove('badge-pop');
      void badge.offsetWidth;
      badge.classList.add('badge-pop');
    }
  },

  showToast(msg) {
    let toast = document.getElementById('cineToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'cineToast';
      toast.className = 'cine-toast';
      document.body.appendChild(toast);
    }
    toast.textContent = msg;
    toast.classList.add('show');
    clearTimeout(this._toastTimer);
    this._toastTimer = setTimeout(() => toast.classList.remove('show'), 2800);
  },

  updateUI() {
    const items = this.getItems();
    const badge = document.getElementById('navCartBadge');
    const mobileBadge = document.getElementById('navMobileCartBadge');
    const body = document.getElementById('navCartBody');
    const subtotalEl = document.getElementById('navCartSubtotal');
    const totalEl = document.getElementById('navCartTotal');

    const totalCount = items.reduce((sum, i) => sum + i.cantidad, 0);
    if (badge) badge.textContent = totalCount;
    if (mobileBadge) mobileBadge.textContent = totalCount;

    if (!body) return;

    if (items.length === 0) {
      body.innerHTML = `
        <div style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
          <p style="font-size: 0.95rem; margin-bottom: 0.4rem; color: #ffffff; font-weight: 700;">Tu carrito está vacío</p>
          <span style="font-size: 0.8rem; color: #a78bfa;">Elige entradas o snacks para agregarlos aquí</span>
        </div>
      `;
      if (subtotalEl) subtotalEl.textContent = '$0.00';
      if (totalEl) totalEl.textContent = '$0.00';
      return;
    }

    body.innerHTML = items.map(item => `
      <div class="nav-cart-item">
        <div class="nav-cart-thumb" style="background-image: url('${item.img}');"></div>
        <div class="nav-cart-details">
          <div class="nav-cart-name-row">
            <span class="nav-cart-name">${item.nombre}</span>
            <button class="nav-cart-remove" onclick="event.stopPropagation(); CineCart.removeItem('${item.id}', event)" title="Eliminar">✕</button>
          </div>
          <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 0.2rem;">
            <span class="nav-cart-price">$${item.precio.toFixed(2)}</span>
            <span class="nav-cart-type">${item.tipo}</span>
          </div>
          <div class="nav-cart-qty">
            <button type="button" onclick="event.stopPropagation(); CineCart.changeQty('${item.id}', -1, event)">−</button>
            <span>${item.cantidad}</span>
            <button type="button" onclick="event.stopPropagation(); CineCart.changeQty('${item.id}', 1, event)">+</button>
          </div>
        </div>
      </div>
    `).join('');

    const subtotal = items.reduce((sum, i) => sum + (i.precio * i.cantidad), 0);
    const fee = 1.50;
    const total = subtotal + fee;

    if (subtotalEl) subtotalEl.textContent = `$${subtotal.toFixed(2)}`;
    if (totalEl) totalEl.textContent = `$${total.toFixed(2)}`;

    // Sincronizar barra flotante inferior de caramelería si existe
    const cartBarCount = document.getElementById('cartBarItemsCount');
    const cartBarTotal = document.getElementById('cartBarTotalAmount');
    if (cartBarCount) cartBarCount.textContent = totalCount;
    if (cartBarTotal) cartBarTotal.textContent = `$${total.toFixed(2)}`;
  }
};

// Mover la raya morada animada suavemente debajo del elemento activo con traslación fluida
function moveNavIndicator(targetEl) {
  const navMenu = document.querySelector('.nav-menu');
  const indicator = document.querySelector('.nav-indicator');
  if (!navMenu || !indicator) return;

  if (!targetEl) {
    indicator.style.opacity = '0';
    return;
  }

  const menuRect = navMenu.getBoundingClientRect();
  const targetRect = targetEl.getBoundingClientRect();

  const left = targetRect.left - menuRect.left;
  const width = targetRect.width;

  indicator.style.transform = `translateX(${left}px)`;
  indicator.style.width = `${width}px`;
  indicator.style.opacity = '1';
}

// Función global para actualizar la raya morada animada del menú
function actualizarNavActive(targetIdentifier) {
  const navMenu = document.querySelector('.nav-menu');
  if (!navMenu) return;
  const navLinks = navMenu.querySelectorAll('.nav-item');

  navLinks.forEach(link => link.classList.remove('active'));

  if (!targetIdentifier) {
    moveNavIndicator(null);
    return;
  }

  const cleanTarget = targetIdentifier.replace('#', '').toLowerCase();
  const activeLink = Array.from(navLinks).find(link => {
    const sec = (link.getAttribute('data-section') || '').toLowerCase();
    const href = (link.getAttribute('href') || '').toLowerCase();
    return sec === cleanTarget || href.endsWith('#' + cleanTarget) || href.endsWith('/' + cleanTarget + '.html') || href.endsWith(cleanTarget + '.html');
  });

  if (activeLink) {
    activeLink.classList.add('active');
    requestAnimationFrame(() => moveNavIndicator(activeLink));
  } else {
    moveNavIndicator(null);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const navbarPlaceholder = document.getElementById('app-navbar');
  const footerPlaceholder = document.getElementById('app-footer');
  const maintenanceFile = window.location.pathname.replace(/\\/g, '/').split('/').pop() || '';
  const maintenanceExemptFiles = new Set([
    'admin.php', 'admin_api.php', 'admin_reembolsos.php', 'login.php', 'registro.php',
    'recuperacion.html', 'cambiar-contrasena.html', 'google_complete_profile.php',
    'cambiar-correo.html', 'perfil.html', 'solicitar_reembolso.php', 'contacto.html',
  ]);
  if (!maintenanceExemptFiles.has(maintenanceFile) && window.location.protocol !== 'file:') {
    const maintenanceBase = getLayoutConfig().viewBase;
    fetch(`${maintenanceBase}maintenance_status.php`, { credentials: 'same-origin', cache: 'no-store' })
      .then(async (response) => {
        const status = await response.json();
        if (!response.ok || status.ok !== true) throw new Error(status.message || 'No se pudo consultar el mantenimiento.');
        if (!status.maintenance || status.admin) return;

        const overlay = document.createElement('div');
        overlay.className = 'cineplex-maintenance-overlay';
        overlay.setAttribute('role', 'alertdialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.innerHTML = `<div style="max-width:520px;padding:2rem;border:1px solid rgba(139,92,246,.35);border-radius:16px;background:#11101a;box-shadow:0 24px 80px rgba(0,0,0,.5)">
          <div style="font-size:2rem;color:#a78bfa">✦</div>
          <h1 style="margin:.6rem 0;color:#fff;font-size:1.6rem">Volvemos pronto</h1>
          <p style="margin:0;color:#cbd5e1;line-height:1.6">CinePleX está temporalmente en mantenimiento. Tus datos están seguros; inténtalo más tarde.</p>
        </div>`;
        overlay.style.cssText = 'position:fixed;z-index:100000;inset:0;display:grid;place-items:center;padding:1rem;background:rgba(7,6,14,.97);text-align:center';
        document.body.appendChild(overlay);
      })
      .catch((error) => console.error('CinePleX maintenance status failed:', error));
  }

  if (navbarPlaceholder) {
    navbarPlaceholder.innerHTML = getNavbarHTML();
    const mobileMenuToggle = document.getElementById('navMobileMenuToggle');
    const mobileMenu = document.getElementById('navMenu');
    const navbar = navbarPlaceholder.querySelector('.navbar');
    const setMobileMenuOpen = (open) => {
      document.body.classList.toggle('nav-drawer-open', open);
      mobileMenuToggle?.setAttribute('aria-expanded', String(open));
      mobileMenuToggle?.setAttribute('aria-label', open ? 'Cerrar menú de navegación' : 'Abrir menú de navegación');
    };
    mobileMenuToggle?.addEventListener('click', () => {
      setMobileMenuOpen(!document.body.classList.contains('nav-drawer-open'));
    });
    mobileMenu?.addEventListener('click', (event) => {
      if (event.target.closest('.nav-item, .nav-mobile-action[href]')) setMobileMenuOpen(false);
    });
    document.addEventListener('click', (event) => {
      if (document.body.classList.contains('nav-drawer-open') && !navbar?.contains(event.target)) {
        setMobileMenuOpen(false);
      }
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') setMobileMenuOpen(false);
    });
    window.addEventListener('resize', () => {
      if (window.innerWidth > 860) setMobileMenuOpen(false);
    });
    const currentPath = window.location.pathname.replace(/\\/g, '/').split('/').pop() || 'home.html';

    // Activar pestaña según la página actual o hash
    if (currentPath === 'contacto.html') {
      actualizarNavActive('contacto');
    } else if (currentPath === 'carameleria.html') {
      actualizarNavActive('carameleria');
    } else if (currentPath === 'home.html' || currentPath === '' || currentPath === 'index.html') {
      const currentHash = window.location.hash ? window.location.hash.replace('#', '') : 'cartelera';
      actualizarNavActive(currentHash);

      // ScrollSpy dinámico en home.html: Al deslizar con la rueda o trackpad, mueve la raya morada a la sección visible
      const sections = ['cartelera', 'preventa', 'proximamente'];
      let scrollTimer = null;
      window.addEventListener('scroll', () => {
        if (scrollTimer) clearTimeout(scrollTimer);
        scrollTimer = setTimeout(() => {
          const scrollPos = window.scrollY + 200;
          for (let i = sections.length - 1; i >= 0; i--) {
            const secEl = document.getElementById(sections[i]);
            if (secEl && secEl.offsetTop <= scrollPos) {
              actualizarNavActive(sections[i]);
              break;
            }
          }
        }, 40);
      }, { passive: true });
    }
  }
  if (footerPlaceholder) {
    footerPlaceholder.innerHTML = getFooterHTML();
  }

  if (maintenanceFile === 'admin.php' && document.body) {
    const { assetBase } = getLayoutConfig();
    const chatStyles = document.createElement('link');
    chatStyles.rel = 'stylesheet';
    chatStyles.href = `${assetBase}css/chat-widget.css?v=20261202`;
    document.head.appendChild(chatStyles);

    const chatScript = document.createElement('script');
    chatScript.src = `${assetBase}js/chat-widget.js?v=20261202-inventory-support`;
    chatScript.defer = true;
    document.body.appendChild(chatScript);
  }

  // Interacción al hacer clic en enlaces del navbar: Cambio inmediato con animación de la raya morada
  document.querySelectorAll('.nav-menu .nav-item').forEach(link => {
    link.addEventListener('click', function (e) {
      const sec = this.getAttribute('data-section') || this.getAttribute('href');
      actualizarNavActive(sec);
    });
  });

  // Reubicar la raya morada al redimensionar la ventana o cargar tipografías
  window.addEventListener('resize', () => {
    const activeLink = document.querySelector('.nav-menu .nav-item.active');
    if (activeLink) moveNavIndicator(activeLink);
  });
  if (document.fonts) {
    document.fonts.ready.then(() => {
      const activeLink = document.querySelector('.nav-menu .nav-item.active');
      if (activeLink) moveNavIndicator(activeLink);
    });
  }

  // Deslizamiento ultra suave al hacer clic en enlaces del navbar con anclas (#cartelera, #preventa, etc.)
  document.querySelectorAll('a[href*="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const href = this.getAttribute('href');
      const hashIndex = href.indexOf('#');
      if (hashIndex !== -1) {
        const hash = href.substring(hashIndex);
        const target = document.querySelector(hash);
        if (target) {
          const hrefPath = href.substring(0, hashIndex);
          const currentPath = window.location.pathname.replace(/\\/g, '/').split('/').pop() || 'home.html';
          if (!hrefPath || hrefPath.endsWith(currentPath) || (currentPath === 'home.html' && hrefPath.endsWith('home.html'))) {
            e.preventDefault();
            actualizarNavActive(hash);
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            history.pushState(null, null, hash);
          }
        }
      }
    });
  });

  // Si se accede a la página directamente con hash (ej: home.html#preventa), realizar deslizamiento suave y marcar
  if (window.location.hash) {
    const hash = window.location.hash;
    const target = document.querySelector(hash);
    if (target) {
      actualizarNavActive(hash);
      setTimeout(() => {
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 180);
    }
  }

  // Interacción del carrito en el navbar
  const navCartBtn = document.getElementById('navCartBtn');
  const navCartClose = document.getElementById('navCartClose');
  const navCartDropdown = document.getElementById('navCartDropdown');

  if (navCartBtn) {
    navCartBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      CineCart.toggleDropdown();
    });
  }

  if (navCartClose) {
    navCartClose.addEventListener('click', (e) => {
      e.stopPropagation();
      CineCart.closeDropdown();
    });
  }

  // Prevenir que cualquier clic dentro del dropdown burbujee y cierre el carrito
  if (navCartDropdown) {
    navCartDropdown.addEventListener('click', (e) => {
      e.stopPropagation();
    });
  }

  // Cerrar al hacer clic fuera del dropdown
  document.addEventListener('click', (e) => {
    if (CineCart._justOpened) return;
    if (navCartDropdown && navCartDropdown.classList.contains('active')) {
      const path = (e.composedPath && e.composedPath()) || [];
      const isInsideDropdown = path.includes(navCartDropdown) || (navCartDropdown.contains && navCartDropdown.contains(e.target));
      const isInsideBtn = path.includes(navCartBtn) || (navCartBtn && navCartBtn.contains(e.target));
      if (!isInsideDropdown && !isInsideBtn) {
        CineCart.closeDropdown();
      }
    }
  });

  // Tema Dark / Light
  const themeToggleBtn = document.getElementById('themeToggle');
  const themeIcon = document.getElementById('themeIcon');

  const moonIcon = `<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9z"></path>`;
  const sunIcon = `<circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>`;

  const savedTheme = localStorage.getItem('theme') || 'dark';
  if (savedTheme === 'light') {
    document.documentElement.setAttribute('data-theme', 'light');
    document.documentElement.classList.remove('dark');
    if (themeIcon) themeIcon.innerHTML = sunIcon;
  } else {
    document.documentElement.removeAttribute('data-theme');
    document.documentElement.classList.add('dark');
    if (themeIcon) themeIcon.innerHTML = moonIcon;
  }

  if (themeToggleBtn) {
    const mobileThemeState = document.getElementById('navMobileThemeState');
    const syncMobileThemeState = () => {
      if (mobileThemeState) {
        mobileThemeState.textContent = document.documentElement.getAttribute('data-theme') === 'light' ? 'Claro' : 'Oscuro';
      }
    };
    syncMobileThemeState();
    document.getElementById('navMobileThemeToggle')?.addEventListener('click', () => themeToggleBtn.click());
    themeToggleBtn.addEventListener('click', () => {
      const currentTheme = document.documentElement.getAttribute('data-theme');
      if (currentTheme === 'light') {
        document.documentElement.removeAttribute('data-theme');
        document.documentElement.classList.add('dark');
        localStorage.setItem('theme', 'dark');
        if (themeIcon) themeIcon.innerHTML = moonIcon;
      } else {
        document.documentElement.setAttribute('data-theme', 'light');
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
        if (themeIcon) themeIcon.innerHTML = sunIcon;
      }
      syncMobileThemeState();
    });
  }

  // El buscador solo usa películas devueltas por el catálogo de la base de datos.
  let CINEPLEX_CATALOG = [];
  let CINEPLEX_CATALOG_STATUS = 'loading';

  // Interacción del Buscador en el Navbar
  const navSearchInput = document.getElementById('navSearchInput');
  const navSearchClearBtn = document.getElementById('navSearchClearBtn');
  const navSearchResults = document.getElementById('navSearchResults');
  const { viewBase } = getLayoutConfig();

  if (navSearchInput && window.location.protocol === 'file:') {
    CINEPLEX_CATALOG_STATUS = 'error';
  } else if (navSearchInput) {
    fetch(`${viewBase}catalogo.php`, { credentials: 'same-origin', cache: 'no-store' })
      .then(async (response) => {
        const catalog = await response.json();
        if (!response.ok || !catalog.ok) throw new Error(catalog.message || 'No se pudo cargar el buscador.');
        if (!Array.isArray(catalog.peliculas)) throw new Error('El catálogo no devolvió una lista de películas.');
        CINEPLEX_CATALOG = catalog.peliculas.filter((movie) => movie.estado === 'activa').map((movie) => ({
          id: movie.slug,
          titulo: String(movie.nombre || ''),
          genero: String(movie.genero || ''),
          duracion: String(movie.duracion || ''),
          rating: String(movie.clasificacion || ''),
          poster: String(movie.imagen_url || '')
        }));
        CINEPLEX_CATALOG_STATUS = 'ready';
        if (navSearchInput.value.trim()) {
          navSearchInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
      })
      .catch((error) => {
        CINEPLEX_CATALOG_STATUS = 'error';
        console.error('CinePleX catalog search failed:', error);
        if (navSearchInput.value.trim()) {
          navSearchInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
      });
  }

  if (navSearchInput && navSearchResults) {
    const normalizeSearchText = (value) => String(value || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .trim()
      .toLowerCase();

    function realizarBusqueda(query) {
      const q = normalizeSearchText(query);
      if (!q) {
        navSearchResults.classList.remove('active');
        navSearchResults.innerHTML = '';
        if (navSearchClearBtn) navSearchClearBtn.style.display = 'none';
        return;
      }

      if (navSearchClearBtn) navSearchClearBtn.style.display = 'block';

      if (CINEPLEX_CATALOG_STATUS === 'loading') {
        navSearchResults.innerHTML = '<div class="search-no-results">Cargando películas de la cartelera…</div>';
        navSearchResults.classList.add('active');
        return;
      }
      if (CINEPLEX_CATALOG_STATUS === 'error') {
        navSearchResults.innerHTML = '<div class="search-no-results">No se pudo consultar la cartelera. Inténtalo de nuevo.</div>';
        navSearchResults.classList.add('active');
        return;
      }

      const matches = CINEPLEX_CATALOG.filter(m =>
        normalizeSearchText(m.titulo).includes(q) ||
        normalizeSearchText(m.genero).includes(q) ||
        normalizeSearchText(m.id).includes(q)
      );

      if (matches.length === 0) {
        navSearchResults.innerHTML = `
          <div class="search-no-results">
            No se encontraron películas para "<strong>${layoutEscapeHtml(query)}</strong>"
          </div>
        `;
      } else {
        navSearchResults.innerHTML = matches.map(m => `
          <a href="${viewBase}detalle.html?pelicula=${encodeURIComponent(m.id)}" class="search-result-item">
            <img src="${layoutEscapeHtml(m.poster)}" alt="${layoutEscapeHtml(m.titulo)}" class="search-item-poster">
            <div class="search-item-info">
              <span class="search-item-title">${layoutEscapeHtml(m.titulo)}</span>
              <div class="search-item-meta">
                <span class="search-item-badge">${layoutEscapeHtml(m.rating)}</span>
                <span>${layoutEscapeHtml(m.duracion)}</span>
                <span>&bull;</span>
                <span>${layoutEscapeHtml(m.genero.split('•')[0])}</span>
              </div>
            </div>
            <div style="font-size: 11px; font-weight: 800; color: #a78bfa; background: rgba(139, 92, 246, 0.15); border: 1px solid rgba(139, 92, 246, 0.3); padding: 4px 8px; border-radius: 6px; white-space: nowrap;">
              Ver Tráiler &gt;
            </div>
          </a>
        `).join('');
      }

      function layoutEscapeHtml(value) {
        return String(value).replace(/[&<>"']/g, (character) => ({
          '&': '&amp;',
          '<': '&lt;',
          '>': '&gt;',
          '"': '&quot;',
          "'": '&#39;'
        }[character]));
      }

      navSearchResults.classList.add('active');
    }

    navSearchInput.addEventListener('input', (e) => {
      realizarBusqueda(e.target.value);
    });

    navSearchInput.addEventListener('focus', () => {
      if (navSearchInput.value.trim()) {
        realizarBusqueda(navSearchInput.value);
      }
    });

    if (navSearchClearBtn) {
      navSearchClearBtn.addEventListener('click', () => {
        navSearchInput.value = '';
        realizarBusqueda('');
        navSearchInput.focus();
      });
    }

    // Cerrar al hacer clic fuera
    document.addEventListener('click', (e) => {
      const searchWrapper = document.getElementById('navSearchWrapper');
      if (searchWrapper && !searchWrapper.contains(e.target)) {
        navSearchResults.classList.remove('active');
      }
    });

    // Cerrar al presionar Escape
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        navSearchResults.classList.remove('active');
        navSearchInput.blur();
      }
    });
  }

  // Actualizar UI del carrito inmediatamente
  CineCart.updateUI();
  CineCart.initializeInventorySync();
  window.setInterval(() => {
    const items = CineCart.getItems();
    if (items.some((item) => item.productId && item.tipo !== 'Entrada')) {
      CineCart.syncInventory(items);
    }
  }, 120000);

  // Consultar sesión PHP activa para reflejar usuario en el navbar
  if (window.location.protocol !== 'file:') {
    fetch(`${viewBase}session_info.php`, { credentials: 'same-origin' })
      .then(res => (res.ok ? res.json() : null))
      .then(data => {
        window.CineSession = data;
        document.dispatchEvent(new CustomEvent('cineplex:session', { detail: data }));

        if (!data || !data.loggedIn || !data.user) return;
        const userBtn = document.querySelector('.btn-user-icon');
        if (!userBtn) return;

        const first = (data.user.nombre || '').trim().charAt(0).toUpperCase();
        const last = (data.user.apellido || '').trim().charAt(0).toUpperCase();
        const initials = (first + last) || first || 'U';
        const fullName = `${data.user.nombre || ''} ${data.user.apellido || ''}`.trim();

        userBtn.href = `${viewBase}perfil.html`;
        userBtn.title = `Mi Perfil (${fullName || data.user.email})`;
        userBtn.style.background = 'linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%)';
        userBtn.style.borderColor = '#a78bfa';
        userBtn.style.color = '#ffffff';
        userBtn.style.fontWeight = '800';
        userBtn.style.fontSize = '0.82rem';
        userBtn.textContent = initials;
        const mobileUserLink = document.getElementById('navMobileUserLink');
        if (mobileUserLink) {
          mobileUserLink.href = userBtn.href;
          mobileUserLink.textContent = 'Mi perfil';
        }
      })
      .catch((error) => console.error('CinePleX session lookup failed:', error));
  }
});
