// Helper universal para asegurar la disponibilidad del escáner en todo el ERP
window.ensureCameraScanner = function(callback) {
    if (window.UniversalCameraScanner && window.UniversalCameraScanner.isReal) {
        if (callback) callback();
        return;
    }
    if (window.scannerRemoteLoading) return;
    window.scannerRemoteLoading = true;
    const scannerScript = document.createElement('script');
    scannerScript.src = 'Scripts/scanner-camara.js?v=20261019-2';
    scannerScript.onload = function() {
        window.scannerRemoteLoading = false;
        if (callback) callback();
    };
    scannerScript.onerror = function() { window.scannerRemoteLoading = false; };
    document.head.appendChild(scannerScript);
};

// Proxy para capturar llamadas directas a UniversalCameraScanner.open antes de que el script termine de cargar
if (!window.UniversalCameraScanner || !window.UniversalCameraScanner.isReal) {
    window.UniversalCameraScanner = {
        isReal: false,
        open: function(options) {
            window.ensureCameraScanner(function() {
                if (window.UniversalCameraScanner && window.UniversalCameraScanner.isReal && typeof window.UniversalCameraScanner.open === 'function') {
                    window.UniversalCameraScanner.open(options);
                }
            });
        },
        close: function() {
            if (window.UniversalCameraScanner && window.UniversalCameraScanner.isReal) {
                window.UniversalCameraScanner.close();
            }
        }
    };
}

// Helper para garantizar la paginación unificada en todas las vistas del ERP
window.ensureTblPagination = function() {
    if (window.TblPagination) return;
    if (document.getElementById('tblPaginationScript')) return;
    var s = document.createElement('script');
    s.id = 'tblPaginationScript';
    s.src = 'Scripts/pagination.js?v=20261019';
    document.head.appendChild(s);
};

const SPA = {
    moduleTitles: {
        dashboard_ganancias: 'Dashboard financiero',
        reportes_admin: 'Reportes',
        configuracion_admin: 'Configuración',
        ventas_admin: 'Ventas',
        compras_admin: 'Compras y reposición',
        delivery_admin: 'Logística y despacho',
        inventario: 'Productos',
        productos_admin: 'Productos',
        categorias_admin: 'Subcategorías',
        kardex_admin: 'Kardex valorizado',
        proveedores_admin: 'Proveedores',
            caja_admin: 'Supervisión de caja',
        carrusel_admin: 'Banners y carrusel',
        usuarios_admin: 'Usuarios',
        mi_perfil_admin: 'Mi perfil'
    },

    // numero de secuencia de navegacion. Si el usuario
    // hace clic rapido, varias peticiones AJAX quedan en vuelo; solo la
    // respuesta de la navegacion mas reciente se aplica, las viejas se
    // descartan para que no pisen la vista nueva con contenido viejo.
    _navSeq: 0,

    init: function() {
        this.setupAjax();
        window.ensureTblPagination();
        this.createToastContainer();
        this.createLoader();
        this.setupNavigation();
        this.preloadScannerLibraries();
        this.updateModuleHeader(new URL(window.location.href).searchParams.get('action'));

        window.addEventListener('popstate', (e) => {
            if (e.state && e.state.url) {
                this.loadModule(e.state.url, false);
            } else {
                location.reload();
            }
        });
    },

    preloadScannerLibraries: function() {
        setTimeout(function() {
            window.ensureCameraScanner();
        }, 100);
    },

    updateModuleHeader: function(action) {
        const title = this.moduleTitles[action];
        if (!title) return;

        $('.admin-topbar .admin-topbar-brand .brand-title').text(title);
        document.title = `${title} — ERP La Caserita`;
    },

    // Marca en el sidebar el modulo realmente cargado. 'productos_admin' no
    // tiene enlace propio: comparte el de 'inventario' (igual que en el
    // render del servidor en admin_sidebar.php).
    setSidebarActive: function(action) {
        if (!action) return;
        const sidebarAction = action === 'productos_admin' ? 'inventario' : action;
        $('#adminSidebar .sidebar-link').removeClass('active');
        $('#adminSidebar .sidebar-link[href*="action=' + sidebarAction + '"]').addClass('active');
    },

    setupAjax: function() {
        $.ajaxSetup({
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            error: function(jqXHR, textStatus, errorThrown) {
                SPA.handleHttpError(jqXHR);
            }
        });
    },

    handleHttpError: function(jqXHR) {
        let msg = "Ocurrió un error inesperado.";
        try {
            if (jqXHR.responseText) {
                const response = JSON.parse(jqXHR.responseText);
                if (response.message) msg = response.message;
            }
        } catch (e) {
            
        }

        switch (jqXHR.status) {
            case 401:
                // sesion expirada por inactividad (30 min,
                // ): modal con boton de confirmacion en vez del toast con
                // redireccion automatica. Sin X: hay que confirmar para ir al
                // login (igual que el modal de error del checkout, ).
                SPA.showSessionExpiredModal();
                return;
            case 403:
                // No tapar el mensaje real del servidor (p. ej. AuthMiddleware
                // devuelve "Acceso denegado..."): el generico solo si no hay uno.
                if (msg === "Ocurrió un error inesperado.") msg = "No tienes permisos para realizar esta acción.";
                break;
            case 419:
                msg = "Token de seguridad (CSRF) inválido o vencido. Recarga la página.";
                break;
            case 422:
                msg = msg || "Error de validación en los datos enviados.";
                break;
            case 500:
                // Si el servidor devolvio un mensaje util en JSON, mostrarlo;
                // el generico solo cuando la respuesta no trae mensaje (fatal PHP).
                if (msg === "Ocurrió un error inesperado.") msg = "Error interno del servidor. Inténtalo más tarde.";
                break;
        }

        SPA.toast('error', 'Error', msg);
    },

    // modal "Tu sesion expiro" (inactividad 30 min).
    // Se muestra cuando una llamada AJAX devuelve 401 (la sesion ya no
    // existe en el servidor). Un solo boton: "Confirmar", que lleva al
    // login. Sin X y sin redireccion automatica: el usuario confirma cuando
    // esta listo. Se crea una sola vez aunque lleguen varios 401 seguidos.
    // el boton decia "Iniciar sesion"; ahora dice "Confirmar".
    showSessionExpiredModal: function() {
        if (typeof window.mostrarModalSesionExpirada === 'function') {
            window.mostrarModalSesionExpirada();
            return;
        }
        if (document.getElementById('spa-session-modal')) return;
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
        const overlay = document.createElement('div');
        overlay.id = 'spa-session-modal';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.style.cssText = 'position:fixed;inset:0;background:rgba(15,23,42,.68);backdrop-filter:blur(4px);z-index:100020;display:flex;align-items:center;justify-content:center;padding:16px;';
        overlay.innerHTML =
            '<div style="background:#ffffff;border-radius:18px;width:min(420px,94vw);padding:28px 24px;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,.25);">' +
                '<div style="width:56px;height:56px;border-radius:50%;background:#fef3c7;color:#b45309;display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>' +
                '</div>' +
                '<h3 style="margin:0 0 8px;font-size:1.2rem;font-weight:800;color:#0f172a;">Tu sesión expiró</h3>' +
                '<p style="margin:0 0 22px;font-size:.9rem;color:#64748b;line-height:1.5;">Tu sesión expiró por inactividad. Haz clic en Continuar para volver a iniciar sesión.</p>' +
                '<button type="button" id="spaSessionLoginBtn" style="width:100%;padding:12px 24px;border-radius:10px;border:none;background:#15803d;color:#fff;font-weight:700;font-size:.95rem;cursor:pointer;">Continuar</button>' +
            '</div>';
        document.body.appendChild(overlay);
        document.getElementById('spaSessionLoginBtn').addEventListener('click', function() {
            window.location.href = 'index.php?action=login';
        });
    },

    createLoader: function() {
        if (!$('#spa-loader').length) {
            $('body').prepend('<div id="spa-loader"></div>');
        }
    },

    showLoader: function() { $('#spa-loader').show(); },
    hideLoader: function() { $('#spa-loader').hide(); },

    createToastContainer: function() {
        if (!$('#toast-container').length) {
            $('body').append('<div id="toast-container"></div>');
        }
    },

    toast: function(type, title, message, duration = 4000) {
        message = (message || '').trim();
        // Evitar duplicados idénticos en pantalla
        const existingToasts = $('#toast-container .custom-toast');
        for (let i = 0; i < existingToasts.length; i++) {
            if ($(existingToasts[i]).find('.toast-message').text().trim() === message) {
                return;
            }
        }
        // No acumular más de 2 toasts simultáneos
        if (existingToasts.length >= 2) {
            existingToasts.first().remove();
        }

        const icons = {
            'success': '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
            'error': '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>',
            'info': '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>',
            'warning': '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>'
        };

        const $toast = $(`
            <div class="custom-toast toast-${type}">
                <div class="toast-icon">${icons[type] || icons['info']}</div>
                <div class="toast-content">
                    <div class="toast-title">${title}</div>
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close" aria-label="Cerrar">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
                <div class="toast-progress" style="animation-duration: ${duration}ms"></div>
            </div>
        `);

        $('#toast-container').append($toast);

        $toast[0].offsetHeight; 
        $toast.addClass('toast-show');

        let removalTimer = null;
        let timerStartedAt = 0;
        let remainingDuration = duration;
        const progress = $toast.find('.toast-progress')[0];

        const removeToast = () => {
            if (removalTimer) clearTimeout(removalTimer);
            removalTimer = null;
            $toast.removeClass('toast-show').addClass('toast-hide');
            setTimeout(() => $toast.remove(), 300);
        };

        $toast.find('.toast-close').on('click', removeToast);

        const resumeRemovalTimer = () => {
            if (duration <= 0 || removalTimer || remainingDuration <= 0) return;
            timerStartedAt = Date.now();
            removalTimer = setTimeout(removeToast, remainingDuration);
            if (progress) progress.style.animationPlayState = 'running';
        };
        const pauseRemovalTimer = () => {
            if (!removalTimer) return;
            clearTimeout(removalTimer);
            removalTimer = null;
            remainingDuration = Math.max(0, remainingDuration - (Date.now() - timerStartedAt));
            if (progress) progress.style.animationPlayState = 'paused';
        };

        $toast.on('mouseenter focusin', pauseRemovalTimer);
        $toast.on('mouseleave', resumeRemovalTimer);
        $toast.on('focusout', function(event) {
            if (!$toast[0].contains(event.relatedTarget)) resumeRemovalTimer();
        });

        resumeRemovalTimer();
    },

    setupNavigation: function() {
        $(document).on('click', '#openAdminSidebar', function(e) {
            e.preventDefault();
            $('#adminSidebar, #adminSidebarOverlay').addClass('active');
            $('body').css('overflow', 'hidden');
        });

        $(document).on('click', '#closeAdminSidebar, #adminSidebarOverlay', function(e) {
            e.preventDefault();
            $('#adminSidebar, #adminSidebarOverlay').removeClass('active');
            $('body').css('overflow', '');
        });

        $(document).on('click', '#adminSidebar .sidebar-link, #admin-container .spa-link', function(e) {
            const url = $(this).attr('href');
            if (!url) return;

            if (url.indexOf('action=logout') !== -1 || url.indexOf('action=home_usuario') !== -1 || url.indexOf('action=ver_categoria') !== -1) {
                window.location.href = url;
                return;
            }

            e.preventDefault();

            $('#adminSidebar, #adminSidebarOverlay').removeClass('active');
            $('body').css('overflow', '');

            // No marcar el enlace como activo aqui: loadModule lo marca solo
            // cuando el modulo carga bien, y lo restaura si la carga falla.
            // Marcarlo antes dejaba el sidebar en el modulo nuevo con el
            // titulo y el contenido del modulo anterior (captura ).
            SPA.loadModule(url, true);
        });
    },

    ensureModuleStyles: function(action) {
        const actionStylesheets = {
            caja_admin: ['Styles/Vistas/Admin/caja_admin.css'],
            carrusel_admin: ['Styles/Vistas/Admin/carrusel_admin.css'],
            categorias_admin: ['Styles/Vistas/Admin/categorias_admin.css'],
            compras_admin: ['Styles/Vistas/Admin/compras_admin.css'],
            dashboard_ganancias: ['Styles/Vistas/Admin/dashboard_ganancias.css'],
            reportes_admin: ['Styles/Vistas/Admin/reportes_admin.css'],
            configuracion_admin: ['Styles/Vistas/Admin/configuracion_admin.css'],
            delivery_admin: ['Styles/Vistas/Admin/delivery_admin.css'],
            kardex_admin: ['Styles/Vistas/Admin/kardex_admin.css'],
            proveedores_admin: ['Styles/Vistas/Admin/proveedores_admin.css'],
            ventas_admin: ['Styles/Vistas/Admin/ventas_admin.css'],
            verificacion_pagos: ['Styles/Vistas/Admin/verificacion_pagos.css'],
            usuarios_admin: ['Styles/styles-users-admin.css'],
            mi_perfil_admin: ['Styles/Vistas/Perfil/mi_perfil.css'],
            inventario: ['Styles/Vistas/Inventario/inventario.css', 'Styles/Vistas/Inventario/inventario_panel.css'],
            productos_admin: ['Styles/Vistas/Inventario/inventario.css', 'Styles/Vistas/Inventario/inventario_panel.css'],
            pos: ['Styles/styles-pos.css', 'Styles/styles-users-admin.css', 'Styles/Vistas/Cajero/caja_punto_venta.css']
        };

        const paths = (actionStylesheets[action] || []).slice();
        if (action === 'pos') {
            paths.push('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');
        }

        $('link[data-admin-view-style]').each(function() {
            const base = (this.getAttribute('href') || '').split('?')[0];
            if (!paths.includes(base)) {
                $(this).remove();
            }
        });

        // la version de los CSS que inyecta el SPA se lee de la
        // propia etiqueta <script> de admin-spa.js (?v=NN), para que siempre sea
        // la de la ronda actual. Antes era fija (?v=20261021-1) y el navegador
        // servia el CSS viejo en cache al navegar por el SPA: la linea roja de
        // Logistica (quitada del CSS en R43) volvia al cambiar de vista y regresar.
        let versionCss = '47';
        const etiquetaSpa = document.querySelector('script[src*="admin-spa.js"]');
        if (etiquetaSpa) {
            const partesVersion = (etiquetaSpa.getAttribute('src') || '').split('?v=');
            if (partesVersion.length > 1) { versionCss = partesVersion[1].split('&')[0]; }
        }

        return Promise.all(paths.map(function(stylesheet) {
            const alreadyLoaded = $('link[data-admin-view-style]').filter(function() {
                return (this.getAttribute('href') || '').split('?')[0] === stylesheet;
            }).length > 0;

            if (alreadyLoaded) {
                return Promise.resolve();
            }

            return new Promise(function(resolve) {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.setAttribute('data-admin-view-style', '1');
                // SRI del CSS de Font Awesome inyectado por el SPA.
                if (stylesheet.indexOf('font-awesome/6.4.0/css/all.min.css') !== -1) {
                    link.integrity = 'sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0';
                    link.crossOrigin = 'anonymous';
                }
                link.href = stylesheet.indexOf('http') === 0
                    ? stylesheet
                    : stylesheet + '?v=' + versionCss;
                link.onload = resolve;
                link.onerror = resolve;
                document.head.appendChild(link);
            });
        }));
    },

    // scripts de una vista (lista blanca) y detección de JS inline.
    // Un <script> inline no vacío en el fragmento -> carga completa de la
    // página (sin ejecutar nada), hasta que esa vista se extraiga a
    // Scripts/Vistas/* ( ). Nunca window.eval ni $.parseHTML(..., true).
    collectInlineScripts: function(html) {
        const found = [];
        const re = /<script\b([^>]*)>([\s\S]*?)<\/script\s*>/gi;
        let m;
        while ((m = re.exec(html)) !== null) {
            const hasSrc = /\bsrc\s*=/.test(m[1] || '');
            const code = (m[2] || '').trim();
            if (!hasSrc && code.length > 0) found.push(code);
        }
        return found;
    },

    collectExternalScripts: function(html) {
        const srcs = [];
        const re = /<script\b[^>]*\bsrc\s*=\s*["']([^"']+)["'][^>]*>/gi;
        let m;
        while ((m = re.exec(html)) !== null) srcs.push(m[1]);
        return srcs;
    },

    // Solo scripts propios servidos por el mismo origen. Se rechazan rutas
    // con '..', URLs absolutas/externas y los ya cargados por el layout
    // (admin-spa.js, jQuery, pagination.js). Los SDK externos (MercadoPago,
    // Google) se cargan con sus propias etiquetas en la vista, no aquí.
    isWhitelistedScript: function(src) {
        if (!src || src.indexOf('..') !== -1) return false;
        if (/^(https?:)?\/\//i.test(src)) return false;
        if (src.indexOf('admin-spa.js') !== -1 || src.indexOf('jquery') !== -1 || src.indexOf('pagination.js') !== -1) return false;
        // el src trae ?v=NN (version de la ronda) y la lista
        // compara el nombre sin version. Antes 'Scripts/users-admin.js?v=71'
        // no coincidia con 'Scripts/users-admin.js' y el script no se
        // cargaba al navegar por el SPA: el boton Crear Usuario no hacia
        // nada hasta recargar con F5. Se compara sin la version.
        const srcSinVersion = src.split('?')[0];
        const allowedPrefixes = ['Scripts/Admin/', 'Scripts/Vistas/'];
        for (let i = 0; i < allowedPrefixes.length; i++) {
            if (srcSinVersion.indexOf(allowedPrefixes[i]) === 0) return true;
        }
        const allowedFiles = ['Scripts/users-admin.js', 'Scripts/scanner-camara.js', 'Scripts/table-kebab-menu.js', 'Scripts/normalizador-modales.js', 'Scripts/flash-toast.js'];
        return allowedFiles.indexOf(srcSinVersion) !== -1;
    },

    // Carga los scripts en orden con elementos <script> (sin eval: jQuery
    // $.getScript usa globalEval). Un fallo de carga no bloquea la vista.
    loadWhitelistedScripts: function(srcs) {
        let chain = Promise.resolve();
        srcs.forEach(function(src) {
            chain = chain.then(function() {
                if (!SPA.isWhitelistedScript(src)) return;
                return new Promise(function(resolve) {
                    const el = document.createElement('script');
                    el.src = src;
                    el.onload = resolve;
                    el.onerror = function() {
                        console.error('QA-19: no se pudo cargar el script de la vista:', src);
                        resolve();
                    };
                    document.head.appendChild(el);
                });
            });
        });
        return chain;
    },

    loadModule: function(url, pushState = true) {
        if (window.UniversalCameraScanner && window.UniversalCameraScanner.isOpen) {
            window.UniversalCameraScanner.close();
        }
        this.showLoader();
        const $container = $('#admin-container');
        const requestedAction = new URL(url, window.location.href).searchParams.get('action');
        // Accion visible antes de navegar: para restaurarla si la carga falla.
        const previousAction = new URL(window.location.href).searchParams.get('action');
        // secuencia de esta navegacion.
        const navSeq = ++SPA._navSeq;
        // NO cambiar los estilos aqui. ensureModuleStyles
        // quitaba la hoja de la vista anterior mientras su contenido seguia
        // visible (el fade-out es de 0.12s), asi que la vista vieja quedaba
        // sin estilos y se veia rota/solapada con la nueva. El cambio de
        // estilos se hace en .done(), despues de vaciar el contenedor.

        $container.addClass('admin-main-transition').removeClass('admin-main-visible');

        $.ajax({
            url: url,
            cache: false
        })
            .done(function(htmlFragment) {
                // si esta respuesta ya no es la navegacion
                // mas reciente (el usuario hizo clic en otra vista mientras
                // esta cargaba), se descarta: no pisa la vista nueva.
                if (navSeq !== SPA._navSeq) return;
                // si el fragmento trae JS inline, carga completa.
                // Ejecutarlo con eval sería XSS; no ejecutarlo rompería la
                // vista. La carga completa conserva el comportamiento exacto
                // (mismo HTML, misma URL) hasta su extracción ( ).
                if (SPA.collectInlineScripts(htmlFragment).length > 0) {
                    // Restaurar el contenido visible antes de la recarga
                    // completa: si la navegacion tarda, no queda el area en
                    // blanco con el sidebar ya cambiado.
                    $container.removeClass('admin-main-transition').addClass('admin-main-visible');
                    window.location.href = url;
                    return;
                }

                // Parse SIN scripts (keepScripts=false) y SIN inyectar
                // <style>: los estilos de vista solo entran vía
                // ensureModuleStyles() ( / ).
                const $doc = $('<div>').append($.parseHTML(htmlFragment, document, false));

                let $extracted = $doc.find('#admin-container');
                if (!$extracted.length) {
                    $extracted = $doc.find('.admin-content');
                }
                if (!$extracted.length) {
                    $extracted = $doc.find('.admin-main');
                }

                // Update topbar brand title and icon seamlessly
                const $newBrand = $doc.find('.admin-topbar-brand');
                if ($newBrand.length) {
                    $('.admin-topbar .admin-topbar-brand').html($newBrand.html());
                }
                SPA.updateModuleHeader(requestedAction);
                SPA.setSidebarActive(requestedAction);

                // Update topbar actions seamlessly to prevent buttons leaking between views
                const $newActions = $doc.find('.admin-topbar-actions');
                if ($newActions.length) {
                    $('.admin-topbar .admin-topbar-actions').html($newActions.html());
                }

                if ($extracted.length) {
                    const $contentNodes = $extracted.contents().clone();
                    $contentNodes.filter('script').add($contentNodes.find('script')).remove();
                    $contentNodes.filter('link[href*="Styles/Vistas/"], link[href*="Styles/styles-pos.css"], link[href*="Styles/styles-users-admin.css"], link[href*="font-awesome/6.4.0/css/all.min.css"]')
                        .add($contentNodes.find('link[href*="Styles/Vistas/"], link[href*="Styles/styles-pos.css"], link[href*="Styles/styles-users-admin.css"], link[href*="font-awesome/6.4.0/css/all.min.css"]')).remove();
                    $container.empty().append($contentNodes);
                } else {
                    const $contentNodes = $('<div>').append($.parseHTML(htmlFragment, document, false)).contents();
                    $contentNodes.filter('script').add($contentNodes.find('script')).remove();
                    $contentNodes.filter('link[href*="Styles/Vistas/"], link[href*="Styles/styles-pos.css"], link[href*="Styles/styles-users-admin.css"], link[href*="font-awesome/6.4.0/css/all.min.css"]')
                        .add($contentNodes.find('link[href*="Styles/Vistas/"], link[href*="Styles/styles-pos.css"], link[href*="Styles/styles-users-admin.css"], link[href*="font-awesome/6.4.0/css/all.min.css"]')).remove();
                    $container.empty().append($contentNodes);
                }
                $container.find('link[rel="stylesheet"]').remove();

                // el cambio de estilos se hace AHORA, con
                // el contenido viejo ya fuera del DOM y el nuevo todavia
                // invisible: nunca se ve contenido sin estilos. Antes se
                // hacia al inicio de loadModule y la vista anterior quedaba
                // rota/solapada mientras cargaba la nueva.
                const stylesReady = SPA.ensureModuleStyles(requestedAction);

                // Solo scripts externos de la lista blanca, en orden.
                SPA.loadWhitelistedScripts(SPA.collectExternalScripts(htmlFragment))
                    .finally(function() {
                        stylesReady.finally(function() {
                            $container.addClass('admin-main-visible').removeClass('admin-main-transition');
                        });
                    });

                if (pushState) {
                    window.history.pushState({ url: url }, '', url);
                }
            })
            .fail(function() {
                // si ya hay una navegacion mas reciente en
                // vuelo, no restaurar la vista anterior (la nueva la va a
                // reemplazar); solo se restaura si esta era la ultima.
                if (navSeq !== SPA._navSeq) return;
                // La carga AJAX fallo (el toast con el error ya lo mostro el
                // manejador global de $.ajaxSetup): no dejar el contenedor
                // invisible (admin-main-transition, opacity 0) ni el sidebar
                // marcando un modulo que no cargo. Se restaura el modulo
                // anterior tal cual estaba.
                $container.removeClass('admin-main-transition').addClass('admin-main-visible');
                SPA.updateModuleHeader(previousAction);
                SPA.setSidebarActive(previousAction);
            })
            .always(function() {
                SPA.hideLoader();
            });
    }
};

$(document).ready(function() {
    SPA.init();
});
