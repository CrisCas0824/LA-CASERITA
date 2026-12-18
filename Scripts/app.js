// escape con la misma técnica escH de Scripts/Admin/ventas_admin.js:249
// y escaparHtml de Scripts/carrito.js:628. Los datos de producto (titulo,
// imagen) vienen de la BD y nunca deben interpolarse en innerHTML sin escapar.
function escH(str) {
    var d = document.createElement('div');
    d.textContent = String(str == null ? '' : str);
    return d.innerHTML;
}
function escRegExp(str) {
    return String(str || '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}
// Resalta el término buscado sobre el título YA escapado, sin romper el HTML
// y sin que un término como "(a" o "[x" rompa la RegExp.
function resaltarTermino(texto, term) {
    var esc = escH(texto);
    if (!term) return esc;
    var termEsc = escH(term);
    if (!termEsc) return esc;
    try {
        return esc.replace(new RegExp(escRegExp(termEsc), 'gi'), function(match) { return '<strong>' + match + '</strong>'; });
    } catch (e) {
        return esc;
    }
}
// Rechaza esquemas que no son imagen (javascript:/data:/vbscript:) en src.
function imgSegura(src, fallback) {
    var s = String(src || '').trim();
    if (!s) return fallback;
    if (/^\s*(javascript|data|vbscript):/i.test(s)) return fallback;
    return s;
}

document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('busqueda');
    const searchClear = document.getElementById('searchClear');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchQuickTerm = document.getElementById('searchQuickTerm');
    const searchQuickProducts = document.getElementById('searchQuickProducts');
    const searchViewAllBtn = document.getElementById('searchViewAllBtn');
    
    const searchResultsSection = document.getElementById('searchResultsSection');
    const mainContent = document.getElementById('mainContent');
    const searchResultsTerm = document.getElementById('searchResultsTerm');
    const searchResultsCount = document.getElementById('searchResultsCount');
    const searchResultsGrid = document.getElementById('searchResultsGrid');

    let currentTerm = '';

    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            searchInput.setCustomValidity('');
            const term = e.target.value.trim().toLowerCase();
            currentTerm = term;

            if (term.length > 0) {
                if (searchClear) searchClear.style.display = 'block';
                if (searchDropdown) {
                    searchDropdown.classList.add('active');
                    searchDropdown.style.display = 'block';
                }
                realizarBusqueda(term);
            } else {
                if (searchClear) searchClear.style.display = 'none';
                if (searchDropdown) {
                    searchDropdown.classList.remove('active');
                    searchDropdown.style.display = 'none';
                }
            }
        });

        if (searchClear) {
            searchClear.addEventListener('click', () => {
                searchInput.value = '';
                searchInput.focus();
                searchClear.style.display = 'none';
                if (searchDropdown) {
                    searchDropdown.classList.remove('active');
                    searchDropdown.style.display = 'none';
                }
            });
        }

        const mostrarAvisoBusquedaVacia = () => {
            const msg = 'Debe ingresar un término de búsqueda';
            if (searchDropdown) {
                searchDropdown.classList.remove('active');
                searchDropdown.style.display = 'none';
            }
            if (searchInput) {
                searchInput.setCustomValidity('');
                searchInput.focus();
            }
            let aviso = document.getElementById('toastBusquedaVacia');
            if (!aviso) {
                aviso = document.createElement('div');
                aviso.id = 'toastBusquedaVacia';
                aviso.setAttribute('role', 'alertdialog');
                aviso.setAttribute('aria-modal', 'true');
                aviso.style.cssText = 'position:fixed;inset:0;z-index:12001;background:rgba(15,23,42,.35);display:none;align-items:center;justify-content:center;padding:16px;';
                aviso.innerHTML =
                    '<div style="width:min(360px,100%);padding:24px 22px;background:#fff;border:1px solid #fecaca;border-radius:14px;box-shadow:0 18px 42px rgba(15,23,42,.22);text-align:center;">' +
                    '<div style="width:40px;height:40px;margin:0 auto 12px;border-radius:50%;background:#dc2626;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:1.25rem;">!</div>' +
                    '<div style="color:#991b1b;font-weight:800;font-size:1rem;margin-bottom:6px;">Búsqueda vacía</div>' +
                    '<div id="toastBusquedaVaciaMsg" style="color:#475569;font-size:0.9rem;margin-bottom:16px;"></div>' +
                    '<button type="button" id="btnCerrarAvisoBusqueda" style="padding:8px 22px;border:none;border-radius:8px;background:#dc2626;color:#fff;font-weight:700;font-size:0.86rem;cursor:pointer;">Cerrar</button>' +
                    '</div>';
                document.body.appendChild(aviso);
                const cerrar = () => {
                    aviso.style.display = 'none';
                    if (searchInput) searchInput.focus();
                };
                aviso.querySelector('#btnCerrarAvisoBusqueda').addEventListener('click', cerrar);
                aviso.addEventListener('click', (ev) => { if (ev.target === aviso) cerrar(); });
            }
            const msgEl = aviso.querySelector('#toastBusquedaVaciaMsg');
            if (msgEl) msgEl.textContent = msg;
            aviso.style.display = 'flex';
            clearTimeout(aviso._timer);
            aviso._timer = setTimeout(() => { aviso.style.display = 'none'; }, 4000);
        };
        window.mostrarAvisoBusquedaVacia = mostrarAvisoBusquedaVacia;

        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const term = searchInput.value.trim();
                if (term.length > 0) {
                    searchInput.setCustomValidity('');
                    window.location.href = 'index.php?action=ver_categoria&buscar=' + encodeURIComponent(term);
                } else {
                    mostrarAvisoBusquedaVacia();
                }
            }
        });
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.search-container') && !e.target.closest('.header-search-wrap')) {
            if (searchDropdown) {
                searchDropdown.classList.remove('active');
                searchDropdown.style.display = 'none';
            }
        }
    });

    if (searchViewAllBtn) {
        searchViewAllBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const term = (searchInput ? searchInput.value : currentTerm || '').trim();
            if (term.length > 0) {
                if (searchInput) searchInput.setCustomValidity('');
                window.location.href = 'index.php?action=ver_categoria&buscar=' + encodeURIComponent(term);
            } else if (typeof window.mostrarAvisoBusquedaVacia === 'function') {
                window.mostrarAvisoBusquedaVacia();
            }
        });
    }

    function realizarBusqueda(term) {
        if (!window.productosBD) return;

        const resultados = window.productosBD.filter(p => p.titulo.toLowerCase().includes(term));

        if (searchQuickTerm) searchQuickTerm.textContent = term;
        if (searchQuickProducts) {
            searchQuickProducts.innerHTML = '';
            
            // Mostrar imagen, título resaltado y precio del producto
            resultados.slice(0, 6).forEach(p => {
                const itemRow = document.createElement('div');
                itemRow.className = 'search-quick-item';
                itemRow.style.display = 'flex';
                itemRow.style.alignItems = 'center';
                itemRow.style.gap = '12px';
                itemRow.style.padding = '8px 12px';
                itemRow.style.cursor = 'pointer';
                itemRow.style.borderBottom = '1px solid #f1f5f9';
                itemRow.style.borderRadius = '8px';
                itemRow.style.transition = 'background 0.15s ease';

                itemRow.addEventListener('mouseenter', () => itemRow.style.background = '#f8fafc');
                itemRow.addEventListener('mouseleave', () => itemRow.style.background = 'transparent');

                let imgSrc = imgSegura(p.imagen || 'Images/logo_backup.png', 'Images/logo_backup.png');
                const highlightedTitle = resaltarTermino(p.titulo || '', term);
                const precio = parseFloat(p.precio || 0).toFixed(2);
                const und = p.unidad_medida ? ` / ${escH(String(p.unidad_medida).toLowerCase())}` : '';

                itemRow.innerHTML = `
                    <img src="${escH(imgSrc)}" alt="${escH(p.titulo || 'Producto')}" onerror="this.onerror=null; this.src='Images/logo_backup.png';" style="width: 44px; height: 44px; object-fit: contain; border-radius: 8px; border: 1px solid #e2e8f0; flex-shrink: 0; background: #fff; padding: 2px;">
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-size: 0.88rem; color: #1e293b; line-height: 1.35; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            ${highlightedTitle}
                        </div>
                        <div style="font-size: 0.80rem; font-weight: 700; color: #15803d; margin-top: 2px;">
                            S/ ${precio}<span style="font-size: 0.72rem; color: #64748b; font-weight: 500;">${und}</span>
                        </div>
                    </div>
                `;
                
                itemRow.addEventListener('click', () => { 
                    window.location.href = `index.php?action=detalle_producto&id=${parseInt(p.id_producto, 10) || 0}`; 
                });
                
                searchQuickProducts.appendChild(itemRow);
            });

            if (resultados.length === 0) {
                searchQuickProducts.innerHTML = '<p style="padding:15px; color:#666; font-size:13px;">No hay productos que coincidan.</p>';
                if (searchViewAllBtn) {
                    searchViewAllBtn.style.display = 'block';
                    searchViewAllBtn.textContent = 'VER PRODUCTOS CON DESCUENTO';
                }
            } else if (searchViewAllBtn) {
                searchViewAllBtn.style.display = 'block';
                searchViewAllBtn.textContent = `VER LOS ${resultados.length} PRODUCTOS`;
            }
        }
    }

    window.cerrarBusqueda = function() {
        if (searchResultsSection) searchResultsSection.style.display = 'none';
        if (mainContent) mainContent.style.display = '';
        if (searchInput) searchInput.value = '';
        if (searchClear) searchClear.style.display = 'none';
    };

    const notifDropdown = document.getElementById('notifDropdown');
    const notifOverlay = document.getElementById('notifOverlay');
    const notifItems = document.getElementById('notifItems');
    const notifEmpty = document.getElementById('notifEmpty');
    const notifBadge = document.getElementById('notifBadge');

    window.toggleNotificaciones = function(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const dropdown = document.getElementById('notifDropdown');
        const overlay = document.getElementById('notifOverlay');
        if (!dropdown) return;

        const isActive = dropdown.classList.contains('active');
        if (isActive) {
            dropdown.classList.remove('active');
            if (overlay) overlay.classList.remove('active');
        } else {
            const userMenuWrapper = document.getElementById('userMenuWrapper');
            if (userMenuWrapper) userMenuWrapper.classList.remove('active');

            const cartSidebar = document.getElementById('cartSidebar');
            if (cartSidebar && cartSidebar.classList.contains('active')) {
                cartSidebar.classList.remove('active');
                const cartOverlay = document.getElementById('cartOverlay');
                if(cartOverlay) cartOverlay.classList.remove('active');
                document.body.classList.remove('cart-open');
            }
            
            dropdown.classList.add('active');
            if (overlay) overlay.classList.add('active');
            cargarNotificaciones();
        }
    };

    window.cerrarNotificaciones = function(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const dropdown = document.getElementById('notifDropdown');
        const overlay = document.getElementById('notifOverlay');
        if (dropdown) dropdown.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
    };

    function cargarNotificaciones() {
        if (!notifItems) return;
        // Si el drawer ya tiene items renderizados por PHP, conservarlos para carga instantánea
        if (notifItems.querySelector('.notif-item-row')) {
            return;
        }

        notifItems.innerHTML = `
            <div style="padding:40px 20px;text-align:center;color:#64748b;">
                <div style="display:inline-flex;margin-bottom:10px;animation:spin 1s linear infinite;color:#15803d;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </div>
                <div style="font-size:0.9rem;font-weight:600;">Cargando notificaciones...</div>
            </div>
        `;
        if (notifEmpty) notifEmpty.style.display = 'none';

        fetch('index.php?action=listar_pedidos_usuario', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => {
            if (!res.ok) throw new Error('No autenticado o error del servidor');
            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) throw new Error('Respuesta no es JSON');
            return res.json();
        })
        .then(response => {
            if (response.success && response.data && Array.isArray(response.data.pedidos)) {
                const pendientes = response.data.pedidos.filter(pedido =>
                    parseInt(pedido.leido_cliente !== undefined ? pedido.leido_cliente : 0, 10) === 0
                );
                renderNotificaciones(pendientes);
            } else {
                renderNotificacionesVacias();
            }
        })
        .catch(() => {
            renderNotificacionesVacias('No se pudieron cargar las notificaciones.');
        });
    }

    function renderNotificacionesVacias(mensaje = 'Los cambios de estado de tus pedidos aparecerán aquí.') {
        if (!notifItems) return;
        notifItems.innerHTML = `
            <div style="padding:50px 20px;text-align:center;color:#64748b;">
                <div style="margin-bottom:12px;display:inline-flex;align-items:center;justify-content:center;width:64px;height:64px;border-radius:50%;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                </div>
                <strong style="font-size:1rem;color:#0f172a;display:block;">No tienes notificaciones nuevas</strong>
                <p style="font-size:0.85rem;margin-top:4px;">${mensaje}</p>
            </div>
        `;
    }

    function renderNotificaciones(pedidos) {
        if (!notifItems) return;
        notifItems.innerHTML = '';
        
        if (pedidos.length === 0) {
            renderNotificacionesVacias();
            return;
        }

        pedidos.forEach(pedido => {
            const rawEst = pedido.estado ? pedido.estado.trim().toLowerCase() : 'pendiente';
            const isUnread = parseInt(pedido.leido_cliente !== undefined ? pedido.leido_cliente : 0, 10) === 0;
            
            let colorEstado = '#64748b';
            let badgeText = pedido.estado || 'Pendiente';
            switch (rawEst) {
                case 'en camino':
                    colorEstado = '#0284c7';
                    badgeText = 'En camino';
                    break;
                case 'en preparacion':
                case 'en preparación':
                    colorEstado = '#4f46e5';
                    badgeText = 'En preparación';
                    break;
                case 'pendiente':
                    colorEstado = '#d97706';
                    badgeText = 'Pendiente';
                    break;
                case 'entregado':
                    colorEstado = '#15803d';
                    badgeText = 'Entregado';
                    break;
                case 'cancelado':
                case 'rechazado':
                    colorEstado = '#dc2626';
                    badgeText = 'Cancelado';
                    break;
            }

            const fechaFormat = new Date(pedido.fecha).toLocaleString('es-PE', {
                year: 'numeric', month: 'short', day: 'numeric',
                hour: '2-digit', minute: '2-digit'
            });

            const div = document.createElement('div');
            div.className = `stock-dropdown-item notif-item-row ${isUnread ? 'notif-unread' : 'notif-read'}`;
            div.id = `notifItemRow_${pedido.id_pedido}`;
            div.setAttribute('data-leido', isUnread ? '0' : '1');
            div.style.cssText = `cursor:pointer; padding: 16px 20px; border-bottom: 1px solid #f1f5f9; display: flex; gap: 14px; align-items: flex-start; transition: all 0.2s ease; background-color: ${isUnread ? '#f0fdf4' : '#ffffff'}; border-left: ${isUnread ? '3.5px solid #15803d' : '3.5px solid transparent'};`;
            
            div.addEventListener('mouseenter', () => div.style.backgroundColor = '#f1f5f9');
            div.addEventListener('mouseleave', () => {
                div.style.backgroundColor = (div.getAttribute('data-leido') === '0' ? '#f0fdf4' : '#ffffff');
            });
            div.addEventListener('click', () => {
                if (typeof window.leerNotificacionPedido === 'function') {
                    window.leerNotificacionPedido(pedido.id_pedido, `index.php?action=detalle_pedido_usuario&id=${pedido.id_pedido}`);
                } else {
                    window.location.href = `index.php?action=detalle_pedido_usuario&id=${pedido.id_pedido}`;
                }
            });

            const iconBoxBg = isUnread ? '#dcfce7' : '#f8fafc';
            const iconBoxBorder = isUnread ? '#86efac' : '#e2e8f0';
            const iconBoxColor = isUnread ? '#15803d' : '#94a3b8';

            const iconSvg = `
                <div class="notif-icon-box" style="width: 42px; height: 42px; background: ${iconBoxBg}; border: 1px solid ${iconBoxBorder}; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: ${iconBoxColor}; flex-shrink: 0; transition: all 0.2s ease;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                </div>
            `;

            const pillNuevo = isUnread ? `<span class="notif-pill-nuevo" style="background:#dcfce7;color:#15803d;font-size:0.68rem;font-weight:700;padding:2px 7px;border-radius:10px;border:1px solid #86efac;letter-spacing:0.3px;">Nuevo</span>` : '';

            div.innerHTML = `
                ${iconSvg}
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                        <div style="display:flex; align-items:center; gap:6px;">
                            <strong class="notif-pedido-titulo" style="font-size: 0.95rem; color: ${isUnread ? '#0f172a' : '#334155'}; font-weight: ${isUnread ? '700' : '600'};">Pedido #${String(pedido.id_pedido).padStart(5, '0')}</strong>
                            ${pillNuevo}
                        </div>
                        <small style="font-size: 0.74rem; color: #94a3b8; flex-shrink:0;">${fechaFormat}</small>
                    </div>
                    <p style="margin: 4px 0; color: #334155; font-size: 0.85rem; font-weight: 600;">Total: S/ ${parseFloat(pedido.total || 0).toFixed(2)} - ${escH(pedido.tipo_entrega || 'Delivery')}</p>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 6px;">
                        <span class="notif-estado-texto" style="color:${colorEstado};font-size:0.8rem;font-weight:700;letter-spacing:0.2px;">${escH(badgeText)}</span>
                        <span style="font-size: 0.82rem; color: #15803d; font-weight: 700;">Ver detalle →</span>
                    </div>
                </div>
            `;
            notifItems.appendChild(div);
        });
    }

    if (document.querySelector('#notifBadge, .user-dropdown-badge')) {
        fetch('index.php?action=listar_pedidos_usuario', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => {
            if (!res.ok) throw new Error('No autenticado');
            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) throw new Error('Respuesta no es JSON');
            return res.json();
        })
        .then(response => {
            if (response.success && response.data && response.data.pedidos) {
                const pedidos = response.data.pedidos;
                let unreadCount = 0;
                pedidos.forEach(p => {
                    const est = p.estado ? p.estado.toLowerCase() : '';
                    const leido = parseInt(p.leido_cliente !== undefined ? p.leido_cliente : 0, 10);
                    if (leido === 0) {
                        unreadCount++;
                    }
                });
                // el contador se actualiza tambien en el
                // submenu (el codigo del drawer ya lo descontaba por clase, pero
                // este conteo solo tocaba el boton "cliente").
                document.querySelectorAll('#notifBadge, .user-dropdown-badge').forEach(function (badge) {
                    badge.textContent = unreadCount > 0 ? unreadCount : '0';
                    badge.style.display = unreadCount > 0 ? 'flex' : 'none';
                });
            }
        }).catch(() => { /* Sin sesión activa, no mostrar badge */ });
    }
});

// ==========================================
// CONTROL GLOBAL DE MENÚ HAMBURGUESA Y CARRITO (MÓVIL Y DESKTOP)
// ==========================================
document.addEventListener('click', (e) => {
    // 1. Abrir Menú Hamburguesa Móvil
    const btnOpenSidebar = e.target.closest('#openSidebar, .btn-menu-mobile');
    if (btnOpenSidebar) {
        e.preventDefault();
        const sidebar = document.getElementById('mobileSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (sidebar) sidebar.classList.add('active', 'open');
        if (overlay) overlay.classList.add('active', 'open');
        document.body.style.overflow = 'hidden';
        // bloquear tambien <html>: solo <body> no bastaba
        // y la pagina de fondo se movia con el menu abierto.
        document.documentElement.classList.add('sidebar-open');
        return;
    }

    // 2. Cerrar Menú Hamburguesa Móvil
    const btnCloseSidebar = e.target.closest('#closeSidebar, .sidebar-close, #sidebarOverlay');
    if (btnCloseSidebar) {
        e.preventDefault();
        const sidebar = document.getElementById('mobileSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (sidebar) sidebar.classList.remove('active', 'open');
        if (overlay) overlay.classList.remove('active', 'open');
        document.body.style.overflow = '';
        document.documentElement.classList.remove('sidebar-open');
        return;
    }

    // 3. Abrir Carrito de Compras (Delegado para Desktop y Móvil, Autenticado o Invitado)
    const btnCart = e.target.closest('#btnAbrirCarrito, #btnAbrirCarritoMobile, .btn-cart');
    if (btnCart) {
        e.preventDefault();
        if (typeof window.abrirCarrito === 'function') {
            window.abrirCarrito();
        } else {
            const cartSidebar = document.getElementById('cartSidebar');
            const cartOverlay = document.getElementById('cartOverlay');
            if (cartSidebar) cartSidebar.classList.add('active');
            if (cartOverlay) cartOverlay.classList.add('active');
            document.body.classList.add('cart-open');
        }
        return;
    }
});

window.cerrarSidebar = function() {
    const sidebar = document.getElementById('mobileSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.remove('active', 'open');
    if (overlay) overlay.classList.remove('active', 'open');
    document.body.style.overflow = '';
    document.documentElement.classList.remove('sidebar-open');
};

window.toggleSidebarAccordion = function(btn) {
    const parent = btn.closest('.sidebar-acc-item, .sidebar-subacc-item');
    if (!parent) return;
    parent.classList.toggle('open');
};

