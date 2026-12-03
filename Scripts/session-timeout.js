(function () {
    if (window.__lcSessionTimeoutInit) return;
    window.__lcSessionTimeoutInit = true;

    const LIMITE_INACTIVIDAD_MS = 30 * 60 * 1000;
    let ultimaActividad = Date.now();
    let temporizador = null;
    let expirada = false;

    function mostrarModalSesionExpirada(mensajePersonalizado) {
        if (document.getElementById('lc-session-expired-overlay')) return;
        expirada = true;
        if (temporizador) {
            clearTimeout(temporizador);
            temporizador = null;
        }

        // Cerrar la sesion en segundo plano sin abandonar la pantalla actual.
        try {
            fetch('index.php?action=logout&motivo=inactividad', {
                method: 'GET',
                credentials: 'same-origin'
            }).catch(function () {});
        } catch (e) {}

        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';

        const texto = mensajePersonalizado || 'Tu sesión expiró por inactividad. Haz clic en Continuar para volver a iniciar sesión.';

        const overlay = document.createElement('div');
        overlay.id = 'lc-session-expired-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.style.cssText =
            'position:fixed;inset:0;background:rgba(15,23,42,0.68);backdrop-filter:blur(4px);' +
            'z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:16px;';

        overlay.innerHTML =
            '<div style="background:#ffffff;border-radius:18px;width:min(420px,94vw);padding:28px 24px;text-align:center;' +
            'box-shadow:0 24px 60px rgba(0,0,0,0.3);font-family:Inter,system-ui,-apple-system,sans-serif;">' +
                '<div style="width:58px;height:58px;border-radius:50%;background:#fef3c7;color:#b45309;' +
                'display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                        '<circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline>' +
                    '</svg>' +
                '</div>' +
                '<h3 style="margin:0 0 8px;font-size:1.25rem;font-weight:800;color:#0f172a;">Tu sesión expiró</h3>' +
                '<p style="margin:0 0 22px;font-size:0.92rem;color:#475569;line-height:1.5;">' + texto + '</p>' +
                '<button type="button" id="lcSessionContinuarBtn" style="width:100%;padding:12px 24px;border-radius:10px;border:none;' +
                'background:#15803d;color:#ffffff;font-weight:700;font-size:0.95rem;cursor:pointer;">Continuar</button>' +
            '</div>';

        document.body.appendChild(overlay);

        const btn = document.getElementById('lcSessionContinuarBtn');
        if (btn) {
            btn.focus();
            btn.addEventListener('click', function () {
                window.location.href = 'index.php?action=login';
            });
        }
    }

    window.mostrarModalSesionExpirada = mostrarModalSesionExpirada;

    function verificarExpiracion() {
        if (expirada) return;
        if (Date.now() - ultimaActividad >= LIMITE_INACTIVIDAD_MS) {
            mostrarModalSesionExpirada();
        }
    }

    function reiniciarTemporizador() {
        if (expirada) return;
        ultimaActividad = Date.now();
        if (temporizador) clearTimeout(temporizador);
        temporizador = setTimeout(verificarExpiracion, LIMITE_INACTIVIDAD_MS);
    }

    ['pointerdown', 'keydown', 'touchstart'].forEach(function (evento) {
        document.addEventListener(evento, reiniciarTemporizador, { passive: true });
    });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) verificarExpiracion();
    });
    window.addEventListener('focus', verificarExpiracion);
    setInterval(verificarExpiracion, 15000);

    reiniciarTemporizador();

    // Interceptar fetch() para detectar 401 por sesion expirada sin redirigir de frente.
    if (typeof window.fetch === 'function') {
        const originalFetch = window.fetch;
        window.fetch = function () {
            return originalFetch.apply(this, arguments).then(function (resp) {
                if (resp && resp.status === 401 && !expirada) {
                    const cloned = resp.clone();
                    cloned.json().then(function (data) {
                        if (data && data.session_expired) {
                            mostrarModalSesionExpirada(data.message);
                        }
                    }).catch(function () {});
                }
                return resp;
            });
        };
    }
})();
