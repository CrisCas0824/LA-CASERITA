// lógica extraída de Views/Cajero/caja_punto_venta.php (antes inline).
// La configuración del servidor llega por data-* en #posConfigData, sin
// scripts inline, para que la navegación SPA no necesite window.eval ( ).
        var __posCfg = document.getElementById('posConfigData');
        var TOKEN_SESION = (__posCfg && __posCfg.dataset.tokenSesion) || '';
        var CAJA_ID = (__posCfg && __posCfg.dataset.cajaId) || 'CAJA-01';
        var estadoActualConexion = (__posCfg && __posCfg.dataset.estadoConexion) || 'esperando';

        // el token del escáner nunca va en la URL: solo en cuerpo
        // POST + cabecera X-Scanner-Token. El backend (apiEstadoSesion y
        // apiObtenerEscaneosPendientes) ya acepta el token por POST.
        function fetchPosEstadoSesion() {
            const fd = new FormData();
            const headers = {};
            if (TOKEN_SESION) { fd.append('token', TOKEN_SESION); headers['X-Scanner-Token'] = TOKEN_SESION; }
            return fetch('index.php?action=pos_estado_sesion', { method: 'POST', body: fd, headers: headers });
        }
        function fetchPosEscaneosPendientes() {
            const fd = new FormData();
            const headers = {};
            if (TOKEN_SESION) { fd.append('token', TOKEN_SESION); headers['X-Scanner-Token'] = TOKEN_SESION; }
            return fetch('index.php?action=pos_escaneos_pendientes', { method: 'POST', body: fd, headers: headers });
        }
        var metodoPagoSeleccionado = 'efectivo';
        var totalGeneralVenta = 0;

        var clienteDniActual = '00000000';
        var clienteNombreActual = 'Público General';
        var ultimoTicketData = null;
        var accesoCajaPermitido = false;
        var modalConexionSolicitado = false;
        var scannerPOSActivo = false;
        var scannerMovilConectado = false;
        var scannerLectorVerificado = false;
        var scannerDestinoActual = 'pos';
        var scannerTransport = 'bluetooth';
        var scannerFullUrl = '';

        function actualizarBotonEstadoEscaner(activo) {
            scannerPOSActivo = !!activo;
            const boton = document.getElementById('statusBadge');
            if (!boton) return;
            boton.setAttribute('aria-pressed', scannerPOSActivo ? 'true' : 'false');
            const conectado = scannerPOSActivo && scannerMovilConectado;
            boton.classList.toggle('connected', conectado);
            boton.classList.toggle('scanner-disabled', !scannerPOSActivo);
            boton.classList.toggle('scanner-waiting', scannerPOSActivo && !conectado);
            boton.title = scannerPOSActivo ? 'Desactivar escáner' : 'Habilitar escáner';
            const texto = document.getElementById('statusText');
            if (texto) {
                texto.textContent = !scannerPOSActivo
                    ? 'Habilitar escáner'
                    : conectado
                        ? 'Cámara conectada'
                        : 'Escáner pendiente de prueba';
            }
        }

        function alternarEscanerPOS() {
            const formData = new FormData();
            formData.append('token', TOKEN_SESION);
            formData.append('scanner_activo', scannerPOSActivo ? '0' : '1');
            const boton = document.getElementById('statusBadge');
            if (boton) boton.disabled = true;
            fetch('index.php?action=pos_estado_sesion', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status !== 'success') throw new Error(data.message || 'No se pudo cambiar el estado del escáner.');
                    actualizarBotonEstadoEscaner(data.scanner_activo);
                    if (data.scanner_activo) {
                        abrirModalConexionEscaner();
                    } else {
                        scannerMovilConectado = false;
                        scannerLectorVerificado = false;
                        actualizarBotonEstadoEscaner(false);
                        actualizarEstadoConexionEscaner({
                            estado_conexion: 'esperando',
                            dispositivo_info: ''
                        });
                        mostrarNotificacionCaja('Escáner desactivado');
                    }
                })
                .catch(error => {
                    console.error('Error al cambiar estado del escáner:', error);
                    mostrarNotificacionCaja(error.message || 'No se pudo actualizar el estado del escáner.');
                })
                .finally(() => { if (boton) boton.disabled = false; });
        }

        function consultarEstadoEscaner() {
            fetchPosEstadoSesion()
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && typeof data.scanner_activo === 'boolean') {
                        actualizarBotonEstadoEscaner(data.scanner_activo);
                    }
                    if (data.status === 'success') actualizarEstadoConexionEscaner(data);
                })
                .catch(error => console.error('Error al consultar el estado del escáner:', error));
        }

        function actualizarEstadoConexionEscaner(data) {
            const texto = document.getElementById('scannerConnectionStatusText');
            const estado = document.getElementById('scannerConnectionStatus');
            if (!texto || !estado) return;
            const conectado = data.estado_conexion === 'conectado';
            const dispositivo = String(data.dispositivo_info || '');
            const modo = dispositivo
                ? (dispositivo.toLowerCase().includes('usb') ? 'Cable USB' : 'Bluetooth')
                : (scannerTransport === 'usb' ? 'Cable USB' : 'Bluetooth');
            scannerMovilConectado = conectado;
            scannerLectorVerificado = conectado && dispositivo.toLowerCase().includes('probado');
            actualizarBotonEstadoEscaner(scannerPOSActivo);
            estado.classList.toggle('is-connected', conectado);
            texto.textContent = conectado
                ? 'Cámara conectada'
                : `Esperando lector móvil · ${scannerTransport === 'usb' ? 'Cable USB' : 'Bluetooth'}`;
        }

        function seleccionarTipoConexion(tipo) {
            if (tipo !== 'bluetooth' && tipo !== 'usb') return;
            scannerTransport = tipo;
            const bluetooth = tipo === 'bluetooth';
            const botonBluetooth = document.getElementById('btnModeBluetooth');
            const botonUsb = document.getElementById('btnModeUsb');
            const botonUsbAuto = document.getElementById('btnOpenScannerUsb');
            const botonLink = document.getElementById('btnLinkEscanerMovil');

            botonBluetooth?.classList.toggle('active', bluetooth);
            botonBluetooth?.setAttribute('aria-pressed', String(bluetooth));
            botonUsb?.classList.toggle('active', !bluetooth);
            botonUsb?.setAttribute('aria-pressed', String(!bluetooth));
            if (botonUsbAuto) botonUsbAuto.hidden = bluetooth;
            if (scannerFullUrl) {
                const url = new URL(scannerFullUrl);
                url.searchParams.set('transporte', tipo);
                if (botonLink) botonLink.href = url.toString();
                actualizarQrEscaner(url.toString());
            }
            actualizarEstadoConexionEscaner({ estado_conexion: estadoActualConexion, dispositivo_info: '' });
        }

        function actualizarQrEscaner(url) {
            const qrContainer = document.getElementById('qrcode');
            if (!qrContainer) return;
            qrContainer.innerHTML = '';
            if (typeof QRCode === 'undefined') {
                qrContainer.textContent = 'Usa “Abrir lector móvil”.';
                return;
            }
            new QRCode(qrContainer, {
                text: url,
                width: 144,
                height: 144,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }

        function inicializarPOS() {
            scannerFullUrl = window.location.origin + window.location.pathname + `?action=pos_escaner_movil&token=${encodeURIComponent(TOKEN_SESION)}`;
            const linkEscaner = document.getElementById('btnLinkEscanerMovil');
            if (linkEscaner) linkEscaner.href = scannerFullUrl;
            // el token no se muestra en la UI, ni su prefijo (el div
            // .scanner-token se eliminó de la vista).

            const renderizarQR = () => {
                seleccionarTipoConexion(scannerTransport);
            };

            if (typeof QRCode === 'undefined') {
                const qrContainer = document.getElementById('qrcode');
                if (qrContainer) qrContainer.textContent = 'Usa “Abrir lector móvil”.';
                if (!window.posQrLoading) {
                    window.posQrLoading = true;
                    const qrScript = document.createElement('script');
                    qrScript.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
                    qrScript.onload = () => {
                        window.posQrLoading = false;
                        renderizarQR();
                    };
                    qrScript.onerror = () => { window.posQrLoading = false; };
                    document.head.appendChild(qrScript);
                }
            } else {
                renderizarQR();
            }

            document.getElementById('btnEntrarCaja')?.addEventListener('click', omitirLockQR);
            document.getElementById('btnCerrarConexionEscaner')?.addEventListener('click', cerrarModalConexionEscaner);
            const clienteDniInput = document.getElementById('inputClienteDni');
            if (clienteDniInput) {
                clienteDniInput.addEventListener('focus', function () {
                    if (this.value === '00000000' || this.value === '99999999') this.select();
                });
                clienteDniInput.addEventListener('input', function () {
                    this.value = this.value.replace(/\D/g, '').slice(0, 8);
                });
            }
            const modalDniInput = document.getElementById('inputModalClienteDni');
            if (modalDniInput) {
                modalDniInput.addEventListener('focus', function () { this.select(); });
                modalDniInput.addEventListener('input', function () {
                    this.value = this.value.replace(/\D/g, '').slice(0, 8);
                });
                modalDniInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        consultarDniModal();
                    }
                });
            }
            document.getElementById('inputModalClienteNombre')?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    guardarClienteModal();
                }
            });

            verificarEstadoLock();
            consultarEstadoEscaner();
            iniciarPollingCaja();
            iniciarPollingEscaneosMovil();
            cargarItemsPOS();
            try {
                ultimoTicketData = JSON.parse(sessionStorage.getItem('caserita_pos_ultimo_ticket') || 'null');
                document.getElementById('btnImprimirVentaAnterior').disabled = !ultimoTicketData;
                document.getElementById('btnImprimirVentaAnterior').style.opacity = ultimoTicketData ? '1' : '.55';
            } catch (error) {
                ultimoTicketData = null;
            }

            document.addEventListener('keydown', (e) => {
                if (e.key === 'F2') {
                    e.preventDefault();
                    document.getElementById('inputBuscarManual').focus();
                } else if (e.key === 'F9') {
                    e.preventDefault();
                    if (e.repeat || ventaEnProceso) return;
                    const confirmModal = document.getElementById('posConfirmModal');
                    if (confirmModal && confirmModal.classList.contains('active')) {
                        confirmarCobroVenta();
                    } else {
                        procesarVentaCaja();
                    }
                }
            });

            document.addEventListener('wheel', (e) => {
                const target = e.target;
                const input = target && target.closest ? target.closest('input[type="number"]') : null;
                if (input && document.activeElement === input) {
                    e.preventDefault();
                    input.blur();
                }
            }, { passive: false });

            // Buffer inteligente global para pistolas lectoras de código de barras USB
            let barcodeGunBuffer = '';
            let lastKeypressTime = 0;

            window.addEventListener('keydown', (e) => {
                const now = Date.now();
                const diff = now - lastKeypressTime;
                lastKeypressTime = now;

                const activeEl = document.activeElement;
                const tagName = activeEl ? activeEl.tagName : '';
                const isGeneralInput = (tagName === 'INPUT' || tagName === 'TEXTAREA') && activeEl.id !== 'inputBuscarManual';

                // Si se presiona Enter y hay caracteres acumulados en el buffer
                if (e.key === 'Enter') {
                    if (barcodeGunBuffer.length >= 3) {
                        const codigoLeido = barcodeGunBuffer.trim();
                        barcodeGunBuffer = '';
                        if (scannerPOSActivo && codigoLeido) {
                            e.preventDefault();
                            escanearCodigo(codigoLeido);
                            const searchBox = document.getElementById('inputBuscarManual');
                            if (searchBox) {
                                searchBox.value = '';
                                document.getElementById('posSearchDropdown')?.classList.remove('active');
                            }
                            return;
                        }
                    }
                    barcodeGunBuffer = '';
                    return;
                }

                // Si el tiempo entre teclas supera 90ms, fue tipeo humano -> limpiar buffer
                if (diff > 90) {
                    barcodeGunBuffer = '';
                }

                // Capturar caracteres imprimibles si no está en un input especial (o está en el buscador del POS)
                if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
                    if (scannerPOSActivo && !isGeneralInput) {
                        barcodeGunBuffer += e.key;
                    }
                }
            });

            setupSearchManual();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', inicializarPOS, { once: true });
        } else {
            inicializarPOS();
        }

        var previoItemsCount = -1;
        var previoTotal = -1;
        var previaFirmaItems = '';
        var itemsVentaActual = [];
        var audioPosCtx = null;

        function playDingSound() {
            try {
                if (!audioPosCtx) {
                    audioPosCtx = new (window.AudioContext || window.webkitAudioContext)();
                }
                if (audioPosCtx.state === 'suspended') {
                    audioPosCtx.resume();
                }
                const osc = audioPosCtx.createOscillator();
                const gain = audioPosCtx.createGain();
                osc.connect(gain);
                gain.connect(audioPosCtx.destination);
                osc.type = 'sine';
                osc.frequency.setValueAtTime(1760, audioPosCtx.currentTime);
                osc.frequency.setValueAtTime(2637, audioPosCtx.currentTime + 0.08);
                gain.gain.setValueAtTime(0.25, audioPosCtx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, audioPosCtx.currentTime + 0.22);
                osc.start();
                osc.stop(audioPosCtx.currentTime + 0.23);
            } catch(e) {}
        }

        function mostrarNotificacionCaja(msg) {
            let toast = document.getElementById('posSyncToast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'posSyncToast';
                toast.style.cssText = 'position:fixed; top:20px; right:20px; background:#15803D; color:#fff; padding:12px 20px; border-radius:12px; font-weight:700; font-size:0.92rem; z-index:999999; box-shadow:0 8px 25px rgba(0,0,0,0.25); display:flex; align-items:center; gap:10px; transition:all 0.3s; transform:translateY(-50px); opacity:0; pointer-events:none;';
                document.body.appendChild(toast);
            }
            toast.innerHTML = `<i class="fa-solid fa-mobile-screen-button" style="font-size:1.2rem; color:#ffca3a;"></i> ${escapeHtml(msg)}`;
            toast.style.transform = 'translateY(0)';
            toast.style.opacity = '1';
            clearTimeout(window.toastSyncTimer);
            window.toastSyncTimer = setTimeout(() => {
                toast.style.transform = 'translateY(-50px)';
                toast.style.opacity = '0';
            }, 2500);
        }

        function omitirLockQR() {
            modalConexionSolicitado = false;
            accesoCajaPermitido = true;
            verificarEstadoLock();
        }

        function establecerModalConexionVisible(visible) {
            const modal = document.getElementById('modalLockQR');
            if (!modal) return;
            modal.classList.toggle('active', visible);
            modal.style.setProperty('transition', 'none', 'important');
            modal.style.setProperty('opacity', visible ? '1' : '0', 'important');
            modal.style.setProperty('visibility', visible ? 'visible' : 'hidden', 'important');
        }

        function abrirModalConexionEscaner() {
            modalConexionSolicitado = true;
            establecerModalConexionVisible(true);
        }

        function cerrarModalConexionEscaner() {
            modalConexionSolicitado = false;
            accesoCajaPermitido = true;
            establecerModalConexionVisible(false);
        }

        function abrirLectorEnCelular() {
            const boton = document.getElementById('btnOpenScannerUsb');
            if (boton) boton.disabled = true;
            const formData = new FormData();
            formData.append('token', TOKEN_SESION);
            formData.append('transporte', scannerTransport);
            fetch('index.php?action=pos_abrir_lector_celular', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.ok) {
                        mostrarNotificacionCaja('Lector abierto en el celular; permite el acceso a la cámara si te lo solicita.');
                    } else {
                        mostrarErrorConexionEscaner(data.mensaje || 'ADB no pudo conectar el teléfono. Desbloquéalo y acepta la depuración USB.');
                    }
                })
                .catch(error => {
                    console.error('Error al abrir el lector por USB:', error);
                    mostrarErrorConexionEscaner('No se pudo comunicar con ADB. Verifica el cable USB, desbloquea el teléfono y acepta la solicitud de depuración USB.');
                })
                .finally(() => { if (boton) boton.disabled = false; });
        }

        function mostrarErrorConexionEscaner(mensaje) {
            const overlay = document.getElementById('scannerConnectionError');
            const texto = document.getElementById('scannerErrorMessage');
            if (!overlay || !texto) return;
            texto.textContent = mensaje;
            overlay.classList.add('active');
            overlay.setAttribute('aria-hidden', 'false');
            document.getElementById('scannerErrorTitle')?.focus();
        }

        function cerrarErrorConexionEscaner() {
            const overlay = document.getElementById('scannerConnectionError');
            if (!overlay) return;
            overlay.classList.remove('active');
            overlay.setAttribute('aria-hidden', 'true');
        }

        function verificarEstadoLock() {
            const modal = document.getElementById('modalLockQR');
            const badge = document.getElementById('statusBadge');

            // Sin turno abierto no hay sesion de caja: el bloqueo del escaner
            // no aplica y su modal no debe abrirse (el unico modal es el de
            // apertura). Recibe: nada. Devuelve: nada.
            if (!TOKEN_SESION) {
                establecerModalConexionVisible(false);
                actualizarBotonEstadoEscaner(scannerPOSActivo);
                return;
            }

            if (estadoActualConexion === 'conectado') {
                accesoCajaPermitido = true;
                establecerModalConexionVisible(modalConexionSolicitado);
            } else {
                establecerModalConexionVisible(!accesoCajaPermitido || modalConexionSolicitado);
            }
            actualizarBotonEstadoEscaner(scannerPOSActivo);
        }

        function claveLocalItemsPOS() {
            return 'caserita_pos_items_' + (TOKEN_SESION || CAJA_ID || 'CAJA-01');
        }

        function leerItemsLocalPOS() {
            try {
                const raw = localStorage.getItem(claveLocalItemsPOS());
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                return [];
            }
        }

        function guardarItemsLocalPOS(items) {
            const lista = Array.isArray(items) ? items : [];
            try {
                localStorage.setItem(claveLocalItemsPOS(), JSON.stringify(lista));
            } catch (e) {}
            const total = Math.round(lista.reduce((acc, it) => acc + (parseFloat(it.subtotal) || 0), 0) * 100) / 100;
            previoItemsCount = lista.length;
            previoTotal = total;
            renderizarTablaItems(lista, total);
        }

        // Polling constante a 400ms para estado del escáner móvil (los ítems viven en JS/localStorage)
        function iniciarPollingCaja() {
            if (window.posPollingTimer) clearInterval(window.posPollingTimer);
            window.posPollingTimer = setInterval(() => {
                if (!document.getElementById('posTableBody')) {
                    clearInterval(window.posPollingTimer);
                    window.posPollingTimer = null;
                    return;
                }
                fetchPosEstadoSesion()
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            scannerDestinoActual = data.scanner_destino === 'campo' ? 'campo' : 'pos';
                            if (typeof data.scanner_activo === 'boolean' && data.scanner_activo !== scannerPOSActivo) {
                                actualizarBotonEstadoEscaner(data.scanner_activo);
                            }
                            if (data.estado_conexion !== estadoActualConexion) {
                                estadoActualConexion = data.estado_conexion;
                                verificarEstadoLock();
                            }
                            actualizarEstadoConexionEscaner(data);
                        }
                    })
                    .catch(err => console.error('Error polling POS:', err));
            }, 400);
        }

        function cargarItemsPOS() {
            const items = leerItemsLocalPOS();
            const total = Math.round(items.reduce((acc, it) => acc + (parseFloat(it.subtotal) || 0), 0) * 100) / 100;
            previoItemsCount = items.length;
            previoTotal = total;
            renderizarTablaItems(items, total);
        }

            function iniciarPollingEscaneosMovil() {
                if (window.posScanQueueTimer) clearInterval(window.posScanQueueTimer);
                window.posScanQueueTimer = setInterval(() => {
                    if (!document.getElementById('posTableBody')) {
                        clearInterval(window.posScanQueueTimer);
                        window.posScanQueueTimer = null;
                        return;
                    }
                    if (scannerDestinoActual === 'campo') return;
                    if (window.posScanQueueBusy) return;
                    window.posScanQueueBusy = true;
                    fetchPosEscaneosPendientes()
                        .then(res => res.json())
                        .then(async res => {
                            if (res.status === 'success' && Array.isArray(res.data)) {
                                for (const item of res.data) {
                                    if (item.codigo_escaneado) await procesarEscaneoMovil(item.codigo_escaneado);
                                }
                            }
                        })
                        .catch(error => console.error('Error leyendo la cola temporal del escáner:', error))
                        .finally(() => { window.posScanQueueBusy = false; });
                }, 500);
            }

            function procesarEscaneoMovil(codigo) {
                const campo = document.activeElement;
                const esCampoTexto = campo && /^(INPUT|TEXTAREA)$/.test(campo.tagName)
                    && !campo.disabled && !campo.readOnly
                    && (campo.tagName === 'TEXTAREA' || !['button', 'submit', 'reset', 'checkbox', 'radio', 'file', 'range', 'color', 'hidden', 'image'].includes(campo.type));

                if (campo?.id === 'inputBuscarManual') {
                    campo.value = codigo;
                    campo.dispatchEvent(new Event('input', { bubbles: true }));
                    return escanearCodigo(codigo, false, true).finally(() => {
                        campo.value = '';
                        campo.dispatchEvent(new Event('input', { bubbles: true }));
                        document.getElementById('posSearchDropdown')?.classList.remove('active');
                    });
                }

                if (esCampoTexto) {
                    campo.value = codigo;
                    campo.dispatchEvent(new Event('input', { bubbles: true }));
                    campo.dispatchEvent(new Event('change', { bubbles: true }));
                    return Promise.resolve();
                }

                return escanearCodigo(codigo, false, true);
            }

        function renderizarTablaItems(items, total) {
            totalGeneralVenta = parseFloat(total || 0);
            itemsVentaActual = Array.isArray(items) ? items : [];
            previaFirmaItems = JSON.stringify(itemsVentaActual) + '|' + totalGeneralVenta;
            const tbody = document.getElementById('posTableBody');
            if (!tbody) return;

            if (!items || items.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" style="text-align:center; padding: 40px 10px; color:#64748b;">
                            <i class="fa-solid fa-barcode" style="font-size: 2.5rem; margin-bottom:10px; display:block;"></i>
                            Escanea un código de barras con la cámara o busca un producto manualmente.
                        </td>
                    </tr>`;
                actualizarTotalesUI(0);
                reiniciarPagos();
                return;
            }

            let html = '';
            items.forEach(item => {
                const codigoItem = item.codigo || item.codigo_barras || ('ID: ' + item.id_producto);
                const nombreItem = item.nombre || item.titulo || ('Producto #' + item.id_producto);
                const imagenItem = String(item.imagen || '').trim();
                const imagenSrc = imagenItem ? escapeHtml(imagenItem) : 'Images/logo_backup.png';
                const precioUnit = parseFloat(item.precio) || 0;
                const precioAnterior = parseFloat(item.precio_anterior) || 0;
                const tieneDescuento = precioAnterior > precioUnit && precioUnit > 0;
                const pctDescuento = tieneDescuento ? Math.round(((precioAnterior - precioUnit) / precioAnterior) * 100) : 0;
                html += `
                    <tr>
                        <td><code style="color:var(--pos-primary); font-weight:700;">${escapeHtml(String(codigoItem))}</code></td>
                        <td>
                            <div class="pos-product-item-cell">
                                <div class="pos-product-img-box">
                                    <img src="${imagenSrc}" alt="${escapeHtml(nombreItem)}"${imagenItem ? '' : ' class="pos-img-fallback"'} onerror="this.onerror=null;this.src='Images/logo_backup.png';">
                                </div>
                                <div class="pos-product-meta">
                                    <strong class="pos-product-name">${escapeHtml(nombreItem)}</strong>
                                </div>
                            </div>
                        </td>
                        <td class="pos-price-cell">
                            ${tieneDescuento ? `<span class="pos-price-old">S/ ${precioAnterior.toFixed(2)}</span>` : ''}
                            <span class="pos-price-current">S/ ${precioUnit.toFixed(2)}</span>
                            ${tieneDescuento ? `<span class="pos-discount-badge">-${pctDescuento}%</span>` : ''}
                        </td>
                        <td>
                            <div class="pos-qty-control">
                                <button type="button" class="btn-qty" onclick="cambiarCantidad(${item.id_producto}, ${item.cantidad - 1})">-</button>
                                <span style="padding:0 6px; font-weight:700;">${item.cantidad}</span>
                                <button type="button" class="btn-qty" onclick="cambiarCantidad(${item.id_producto}, ${item.cantidad + 1})">+</button>
                            </div>
                        </td>
                        <td style="font-weight:800; color:var(--pos-primary);">S/ ${parseFloat(item.subtotal).toFixed(2)}</td>
                        <td style="text-align:center;">
                            <button type="button" class="btn-remove-item" onclick="cambiarCantidad(${item.id_producto}, 0)" title="Eliminar ítem">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </td>
                    </tr>`;
            });

            tbody.innerHTML = html;
            actualizarTotalesUI(totalGeneralVenta);
        }

        function calcularDesgloseIgvJS(items) {
            let brutoGravado = 0, brutoExonerado = 0, brutoInafecto = 0, brutoIvap = 0;
            let baseGravadaSinRed = 0, baseIvapSinRed = 0;
            (Array.isArray(items) ? items : []).forEach(it => {
                const monto = parseFloat(it.subtotal !== undefined ? it.subtotal : ((parseFloat(it.precio) || 0) * (parseInt(it.cantidad, 10) || 0))) || 0;
                if (monto <= 0) return;
                const cod = String(it.codigo_afectacion_igv || '10');
                const pct = it.porcentaje_igv !== undefined ? parseFloat(it.porcentaje_igv) : (cod === '10' ? 18.0 : (cod === '17' ? 4.0 : 0.0));
                if (cod === '20' || (pct <= 0 && cod !== '30')) {
                    brutoExonerado += monto;
                } else if (cod === '30') {
                    brutoInafecto += monto;
                } else if (cod === '17') {
                    brutoIvap += monto;
                    baseIvapSinRed += monto / (1 + (pct / 100));
                } else {
                    brutoGravado += monto;
                    const factor = pct > 0 ? (1 + (pct / 100)) : 1.18;
                    baseGravadaSinRed += monto / factor;
                }
            });
            const opGravada = Math.round(baseGravadaSinRed * 100) / 100;
            const opIvap = Math.round(baseIvapSinRed * 100) / 100;
            const opExonerada = Math.round(brutoExonerado * 100) / 100;
            const opInafecta = Math.round(brutoInafecto * 100) / 100;
            const igv = Math.round(((brutoGravado - opGravada) + (brutoIvap - opIvap)) * 100) / 100;
            const total = Math.round((brutoGravado + brutoExonerado + brutoInafecto + brutoIvap) * 100) / 100;
            return { opGravada, opExonerada, opInafecta, opIvap, igv, total };
        }

        function actualizarTotalesUI(total) {
            const d = calcularDesgloseIgvJS(itemsVentaActual);

            const elGrav = document.getElementById('lblOpGravada');
            const elExo = document.getElementById('lblOpExonerada');
            const elIvap = document.getElementById('lblOpIvap');
            const rowIvap = document.getElementById('rowSummaryIvap');

            if (elGrav) elGrav.textContent = `S/ ${d.opGravada.toFixed(2)}`;
            if (elExo) elExo.textContent = `S/ ${d.opExonerada.toFixed(2)}`;
            if (elIvap && rowIvap) {
                elIvap.textContent = `S/ ${d.opIvap.toFixed(2)}`;
                rowIvap.style.display = d.opIvap > 0 ? '' : 'none';
            }
            document.getElementById('lblIgv').textContent = `S/ ${d.igv.toFixed(2)}`;
            document.getElementById('lblTotal').textContent = `S/ ${total.toFixed(2)}`;

            actualizarResumenPagos();
        }

        function cambiarCantidad(idProducto, nuevaCant) {
            const cantNum = parseInt(nuevaCant, 10) || 0;
            if (cantNum <= 0) {
                const nuevos = itemsVentaActual.filter(it => Number(it.id_producto) !== Number(idProducto));
                guardarItemsLocalPOS(nuevos);
                return;
            }

            const formData = new FormData();
            formData.append('token', TOKEN_SESION);
            formData.append('id_producto', idProducto);
            formData.append('cantidad', cantNum);

            fetch('index.php?action=pos_actualizar_cantidad', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success' && data.data) {
                    const info = data.data;
                    const nuevos = itemsVentaActual.map(it => {
                        if (Number(it.id_producto) === Number(idProducto)) {
                            const precioUnit = info.precio !== undefined ? parseFloat(info.precio) : (parseFloat(it.precio) || 0);
                            return {
                                ...it,
                                nombre: info.nombre || it.nombre,
                                codigo: info.codigo || it.codigo,
                                imagen: info.imagen !== undefined ? info.imagen : it.imagen,
                                precio: precioUnit,
                                precio_anterior: info.precio_anterior !== undefined ? info.precio_anterior : it.precio_anterior,
                                codigo_afectacion_igv: info.codigo_afectacion_igv || it.codigo_afectacion_igv || '10',
                                porcentaje_igv: info.porcentaje_igv !== undefined ? parseFloat(info.porcentaje_igv) : (it.porcentaje_igv !== undefined ? it.porcentaje_igv : 18.00),
                                cantidad: cantNum,
                                subtotal: Math.round(cantNum * precioUnit * 100) / 100
                            };
                        }
                        return it;
                    });
                    guardarItemsLocalPOS(nuevos);
                } else {
                    mostrarAvisoProductoPOS(data.message || 'No se pudo actualizar la cantidad.');
                }
            })
            .catch(() => mostrarAvisoProductoPOS('Error de conexión al actualizar la cantidad.'));
        }

        function getPagoInput(metodo) {
            if (metodo === 'efectivo') return document.getElementById('payMontoEfectivo');
            if (metodo === 'tarjeta') return document.getElementById('payMontoTarjeta');
            if (metodo === 'yape') return document.getElementById('payMontoYape');
            return null;
        }

        function obtenerDesgloseEfectivo() {
            const total = Math.round(totalGeneralVenta * 100) / 100;
            const tarjeta = Math.round((parseFloat(getPagoInput('tarjeta')?.value || 0) || 0) * 100) / 100;
            const yape = Math.round((parseFloat(getPagoInput('yape')?.value || 0) || 0) * 100) / 100;
            const efInput = Math.round((parseFloat(getPagoInput('efectivo')?.value || 0) || 0) * 100) / 100;
            const recEl = document.getElementById('inputMontoRecibido');
            const recRaw = recEl ? String(recEl.value ?? '').trim() : '';
            const recInput = Math.round((parseFloat(recRaw || 0) || 0) * 100) / 100;

            const otros = Math.round((tarjeta + yape) * 100) / 100;
            const saldoParaEfectivo = Math.max(0, Math.round((total - otros) * 100) / 100);
            const efectivoAplicado = efInput > 0 ? Math.min(efInput, saldoParaEfectivo) : 0;
            const efectivoRecibido = efInput > 0 ? (recRaw !== '' ? recInput : efInput) : 0;

            return {
                total,
                tarjeta,
                yape,
                otros,
                efInput,
                recInput,
                saldoParaEfectivo,
                efectivoAplicado: Math.round(efectivoAplicado * 100) / 100,
                efectivoRecibido: Math.round(efectivoRecibido * 100) / 100
            };
        }

        function leerPagos() {
            const d = obtenerDesgloseEfectivo();
            const pagos = [];
            if (d.efectivoAplicado > 0) {
                pagos.push({ metodo: 'efectivo', monto: d.efectivoAplicado });
            }
            if (d.tarjeta > 0) {
                pagos.push({ metodo: 'tarjeta', monto: d.tarjeta });
            }
            if (d.yape > 0) {
                pagos.push({ metodo: 'yape', monto: d.yape });
            }
            return pagos;
        }

        function sumaPagos(pagos) {
            const list = pagos || leerPagos();
            const sum = list.reduce(function (acc, p) { return acc + (parseFloat(p.monto) || 0); }, 0);
            return Math.round(sum * 100) / 100;
        }

        function actualizarResumenPagos() {
            const d = obtenerDesgloseEfectivo();
            const total = d.total;
            const asignadoBruto = Math.round((d.otros + d.efInput) * 100) / 100;
            const asignadoAplicado = Math.round((d.otros + d.efectivoAplicado) * 100) / 100;

            const elTotal = document.getElementById('payTotal');
            const elAsignado = document.getElementById('payAsignado');
            const wrap = document.getElementById('posPaySummary');

            if (elTotal) elTotal.textContent = `S/ ${total.toFixed(2)}`;
            if (elAsignado) elAsignado.textContent = `S/ ${asignadoBruto.toFixed(2)}`;

            if (wrap) {
                const tieneErrorFormato = Boolean(validarCamposMonetariosPOS());
                const excesoNoEfectivo = d.otros - total > 0.001;
                if (tieneErrorFormato || excesoNoEfectivo) {
                    wrap.classList.add('is-warn');
                    wrap.classList.remove('is-ok');
                } else if (total > 0 && Math.abs(asignadoAplicado - total) < 0.001 && (d.efectivoAplicado <= 0 || d.efectivoRecibido - d.efectivoAplicado >= -0.001)) {
                    wrap.classList.add('is-ok');
                    wrap.classList.remove('is-warn');
                } else {
                    wrap.classList.remove('is-ok', 'is-warn');
                }
            }

            const boxEfectivo = document.getElementById('boxMontoRecibido');
            if (boxEfectivo) {
                if (d.efInput > 0) {
                    boxEfectivo.classList.remove('is-off');
                } else {
                    boxEfectivo.classList.add('is-off');
                }
            }
            calcularVueltas();
            actualizarBotonesLimpiarPago();
        }

        function actualizarBotonesLimpiarPago() {
            document.querySelectorAll('.pos-pay-clear').forEach(function (btn) {
                const input = getPagoInput(btn.getAttribute('data-method'));
                const valor = parseFloat(input && input.value ? input.value : 0) || 0;
                btn.hidden = valor <= 0;
            });
        }

        function sincronizarEfectivoRecibido() {
            const ef = getPagoInput('efectivo');
            const ingresado = Math.round((parseFloat(ef && ef.value ? ef.value : 0) || 0) * 100) / 100;
            const rec = document.getElementById('inputMontoRecibido');
            if (!rec) return;

            if (ingresado <= 0) {
                rec.value = '';
                return;
            }

            rec.value = ingresado.toFixed(2);
        }

        function onPagoInput(metodo) {
            if (metodo === 'efectivo') {
                sincronizarEfectivoRecibido();
            }
            actualizarResumenPagos();
        }

        function onPagoFocus(metodo) {
            // Callback opcional de foco
        }

        function autocompletarPago(metodo) {
            const total = Math.round(totalGeneralVenta * 100) / 100;
            const input = getPagoInput(metodo);
            if (!input) return;

            const otros = ['efectivo', 'tarjeta', 'yape'].filter(function (m) { return m !== metodo; });
            let sumaOtros = 0;
            otros.forEach(function (m) {
                const inp = getPagoInput(m);
                sumaOtros += parseFloat(inp ? inp.value : 0) || 0;
            });

            const saldo = Math.max(0, Math.round((total - sumaOtros) * 100) / 100);
            input.value = saldo > 0 ? saldo.toFixed(2) : '';
            if (metodo === 'efectivo') {
                sincronizarEfectivoRecibido();
            }
            actualizarResumenPagos();
        }

        function limpiarPago(metodo) {
            const input = getPagoInput(metodo);
            if (!input) return;
            input.value = '';
            if (metodo === 'efectivo') {
                const rec = document.getElementById('inputMontoRecibido');
                if (rec) rec.value = '';
            }
            onPagoInput(metodo);
            input.focus();
        }

        function abrirModalYapePlin() {
            const modal = document.getElementById('modalYapePlinPOS');
            if (!modal) return;
            modal.style.display = 'flex';
            modal.classList.add('active');
            const inputCodigoYape = document.getElementById('inputCodigoYapePOS');
            if (inputCodigoYape) {
                inputCodigoYape.value = '';
                setTimeout(() => inputCodigoYape.focus(), 50);
            }
        }

        function confirmarVerificacionYape() {
            const inputCodigo = document.getElementById('inputCodigoYapePOS');
            const codigo = (inputCodigo && inputCodigo.value.trim()) ? inputCodigo.value.trim() : 'VERIFICADO-POS';
            yapeVerificadoPOS = true;
            codigoYapePOS = codigo;
            firmaPagosYape = JSON.stringify(leerPagos());
            cerrarModalYapePlin();
            procesarVentaCaja();
        }

        function cerrarModalYapePlin() {
            const modal = document.getElementById('modalYapePlinPOS');
            if (!modal) return;
            modal.classList.remove('active');
            modal.style.display = 'none';
        }

        function calcularVueltas() {
            const d = obtenerDesgloseEfectivo();
            const total = d.total;
            const asignadoAplicado = Math.round((d.otros + d.efectivoAplicado) * 100) / 100;
            const falta = Math.max(0, Math.round((total - asignadoAplicado) * 100) / 100);
            const excesoNoEfectivo = Math.max(0, Math.round((d.otros - total) * 100) / 100);

            const aplicado = d.efectivoAplicado;
            const recibido = d.efectivoRecibido;
            const cambio = Math.max(0, Math.round((recibido - aplicado) * 100) / 100);
            const faltaEfectivo = Math.max(0, Math.round((aplicado - recibido) * 100) / 100);

            const elResultado = document.getElementById('payResultado');
            const lblResultado = document.getElementById('lblResultadoPago');
            const wrapResultado = document.getElementById('payResultadoWrap');
            if (!elResultado || !wrapResultado) return;

            wrapResultado.classList.remove('is-falta', 'is-vuelto', 'is-exceso');

            if (excesoNoEfectivo > 0.009) {
                if (lblResultado) lblResultado.textContent = 'Exceso';
                elResultado.textContent = `S/ ${excesoNoEfectivo.toFixed(2)}`;
                wrapResultado.classList.add('is-exceso');
            } else if (falta > 0.009) {
                if (lblResultado) lblResultado.textContent = 'Falta';
                elResultado.textContent = `S/ ${falta.toFixed(2)}`;
                wrapResultado.classList.add('is-falta');
            } else if (faltaEfectivo > 0.009) {
                if (lblResultado) lblResultado.textContent = 'Falta';
                elResultado.textContent = `S/ ${faltaEfectivo.toFixed(2)}`;
                wrapResultado.classList.add('is-falta');
            } else {
                if (lblResultado) lblResultado.textContent = 'Vuelto';
                elResultado.textContent = `S/ ${cambio.toFixed(2)}`;
                wrapResultado.classList.add('is-vuelto');
            }
        }

        function reiniciarPagos() {
            ['efectivo', 'tarjeta', 'yape'].forEach(function (m) {
                const el = getPagoInput(m);
                if (el) el.value = '';
            });
            const rec = document.getElementById('inputMontoRecibido');
            if (rec) rec.value = '';
            const box = document.getElementById('boxMontoRecibido');
            if (box) box.classList.add('is-off');
            yapeVerificadoPOS = false;
            codigoYapePOS = '';
            firmaPagosYape = '';
            actualizarResumenPagos();
        }

        function setClienteGenerico() {
            clienteDniActual = '00000000';
            clienteNombreActual = 'Público General';
            document.getElementById('inputClienteDni').value = '00000000';
            document.getElementById('lblClienteNombre').textContent = 'Público General';
            document.getElementById('lblClienteNombre').style.color = '#0f172a';
        }

        function consultarDniCajero() {
            const input = document.getElementById('inputClienteDni');
            const dni = input.value.trim();
            const icon = document.getElementById('iconBuscarDni');
            const lbl = document.getElementById('lblClienteNombre');

            if (!dni || dni === '00000000' || dni === '99999999') {
                setClienteGenerico();
                return;
            }

            if (!/^\d{8}$/.test(dni)) {
                mostrarAvisoValidacionCaja('Ingresa un DNI de 8 dígitos.');
                return;
            }

            icon.className = 'fa-solid fa-spinner fa-spin';
            clienteDniActual = dni;
            clienteNombreActual = '';
            lbl.textContent = 'Consultando RENIEC...';
            lbl.style.color = 'var(--pos-primary)';

            fetch(`index.php?action=pos_consultar_dni&documento=${encodeURIComponent(dni)}`)
                .then(res => res.json())
                .then(data => {
                    icon.className = 'fa-solid fa-magnifying-glass';
                    if (data && data.ok) {
                        clienteDniActual = data.dni || dni;
                        const nombreEncontrado = data.nombre_completo || data.razon_social || data.nombre || '';
                        if (nombreEncontrado.trim().length > 0) {
                            clienteNombreActual = nombreEncontrado.trim();
                            lbl.textContent = clienteNombreActual;
                            lbl.style.color = '#15803d';
                        } else {
                            lbl.textContent = data.mensaje || 'No se encontraron datos. Ingresa el nombre manualmente.';
                            lbl.style.color = '#d97706';
                            setTimeout(() => { editarNombreClienteManual(); }, 300);
                        }
                    } else {
                        lbl.textContent = data.mensaje || 'No se encontró información en RENIEC.';
                        lbl.style.color = '#dc2626';
                        setTimeout(() => { editarNombreClienteManual(); }, 300);
                    }
                })
                .catch(err => {
                    console.error('Error al consultar DNI:', err);
                    icon.className = 'fa-solid fa-magnifying-glass';
                    lbl.textContent = 'Error de conexión. Ingrese nombre manual.';
                    lbl.style.color = '#dc2626';
                    setTimeout(() => { editarNombreClienteManual(); }, 300);
                });
        }

        function editarNombreClienteManual() {
            abrirModalCliente();
        }

        function abrirModalCliente() {
            const modal = document.getElementById('posClientModal');
            const dniInput = document.getElementById('inputModalClienteDni');
            const nombreInput = document.getElementById('inputModalClienteNombre');
            const estado = document.getElementById('lblModalClienteEstado');
            if (!modal || !dniInput || !nombreInput || !estado) return;

            dniInput.value = ['00000000', '99999999'].includes(clienteDniActual) ? '' : clienteDniActual;
            nombreInput.value = clienteNombreActual === 'Público General' ? '' : clienteNombreActual;
            estado.textContent = '';
            estado.className = 'pos-client-status';

            modal.classList.add('active');
            modal.setAttribute('aria-hidden', 'false');
            setTimeout(function () { dniInput.focus(); }, 60);
        }

        function cerrarModalCliente() {
            const modal = document.getElementById('posClientModal');
            if (!modal) return;
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
        }

        function setEstadoModalCliente(mensaje, tipo) {
            const estado = document.getElementById('lblModalClienteEstado');
            if (!estado) return;
            estado.textContent = mensaje || '';
            estado.className = 'pos-client-status' + (tipo ? ' is-' + tipo : '');
        }

        function consultarDniModal() {
            const dniInput = document.getElementById('inputModalClienteDni');
            const nombreInput = document.getElementById('inputModalClienteNombre');
            const dni = dniInput.value.trim();
            const icon = document.querySelector('.pos-client-search-btn i');
            if (!/^\d{8}$/.test(dni) || dni === '00000000' || dni === '99999999') {
                setEstadoModalCliente('Ingresa un DNI de 8 dígitos.', 'error');
                dniInput.focus();
                return;
            }

            if (icon) icon.className = 'fa-solid fa-spinner fa-spin';
            setEstadoModalCliente('Consultando RENIEC...', '');

            fetch(`index.php?action=pos_consultar_dni&documento=${encodeURIComponent(dni)}`)
                .then(res => res.json())
                .then(data => {
                    if (icon) icon.className = 'fa-solid fa-magnifying-glass';
                    if (data && data.ok) {
                        const nombreEncontrado = String(data.nombre_completo || data.nombre || '').trim();
                        if (nombreEncontrado !== '') {
                            nombreInput.value = nombreEncontrado;
                            setEstadoModalCliente('DNI encontrado en RENIEC.', 'ok');
                        } else {
                            setEstadoModalCliente(data.mensaje || 'No se encontró el nombre. Escríbelo manualmente.', 'error');
                            nombreInput.focus();
                        }
                    } else {
                        setEstadoModalCliente(data.mensaje || 'No se encontró información en RENIEC.', 'error');
                        nombreInput.focus();
                    }
                })
                .catch(err => {
                    console.error('Error al consultar DNI:', err);
                    if (icon) icon.className = 'fa-solid fa-magnifying-glass';
                    setEstadoModalCliente('Error de conexión. Escribe el nombre manualmente.', 'error');
                    nombreInput.focus();
                });
        }

        function guardarClienteModal() {
            const dniInput = document.getElementById('inputModalClienteDni');
            const nombreInput = document.getElementById('inputModalClienteNombre');
            const dni = dniInput.value.trim();
            const nombre = nombreInput.value.trim();

            if (dni !== '' && !/^\d{8}$/.test(dni)) {
                setEstadoModalCliente('El DNI debe tener 8 dígitos.', 'error');
                dniInput.focus();
                return;
            }
            if (nombre === '') {
                setEstadoModalCliente('Ingresa o consulta el nombre del cliente.', 'error');
                nombreInput.focus();
                return;
            }

            clienteDniActual = dni || '00000000';
            clienteNombreActual = nombre;
            document.getElementById('inputClienteDni').value = clienteDniActual;
            document.getElementById('lblClienteNombre').textContent = clienteNombreActual;
            document.getElementById('lblClienteNombre').style.color = '#0f172a';
            cerrarModalCliente();
        }

        var productosEnDropdown = [];
        var dropdownSelectedIndex = -1;

        function setupSearchManual() {
            const input = document.getElementById('inputBuscarManual');
            const dropdown = document.getElementById('posSearchDropdown');
            let debounceTimer = null;

            input.addEventListener('input', () => {
                const query = input.value.trim();
                clearTimeout(debounceTimer);
                dropdownSelectedIndex = -1;

                if (query.length < 1) {
                    productosEnDropdown = [];
                    dropdown.innerHTML = '';
                    dropdown.classList.remove('active');
                    return;
                }

                debounceTimer = setTimeout(() => {
                    fetch(`index.php?action=pos_buscar_productos&q=${encodeURIComponent(query)}`)
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success' && data.data && data.data.length > 0) {
                                productosEnDropdown = data.data;
                                renderDropdownItems(data.data);
                            } else {
                                productosEnDropdown = [];
                                dropdown.innerHTML = `
                                    <div class="pos-search-no-results" style="padding: 12px 16px; color: #64748b; font-size: 0.85rem; display: flex; align-items: center; gap: 8px;">
                                        <i class="fa-solid fa-circle-exclamation"></i> No se encontraron productos coincidentes
                                    </div>`;
                                dropdown.classList.add('active');
                            }
                        })
                        .catch(err => {
                            console.error('Error buscando productos:', err);
                            productosEnDropdown = [];
                        });
                }, 180);
            });

            let ultimoKeyTs = 0;
            let intervalosTeclas = [];
            let fuePegado = false;

            input.addEventListener('paste', () => {
                fuePegado = true;
                intervalosTeclas = [];
            });

            input.addEventListener('keydown', (e) => {
                if (e.key && e.key.length === 1 && !e.ctrlKey && !e.metaKey) {
                    const ahora = Date.now();
                    if (ultimoKeyTs > 0 && (ahora - ultimoKeyTs) < 500) {
                        intervalosTeclas.push(ahora - ultimoKeyTs);
                    } else {
                        intervalosTeclas = [];
                    }
                    ultimoKeyTs = ahora;
                }
                if (dropdown.classList.contains('active') && productosEnDropdown.length > 0) {
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        dropdownSelectedIndex = (dropdownSelectedIndex + 1) % productosEnDropdown.length;
                        actualizarHighlightDropdown();
                        return;
                    }
                    if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        dropdownSelectedIndex = (dropdownSelectedIndex - 1 + productosEnDropdown.length) % productosEnDropdown.length;
                        actualizarHighlightDropdown();
                        return;
                    }
                    if (e.key === 'Escape') {
                        dropdown.classList.remove('active');
                        return;
                    }
                }

                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (dropdown.classList.contains('active') && productosEnDropdown.length > 0) {
                        const targetIdx = dropdownSelectedIndex >= 0 ? dropdownSelectedIndex : 0;
                        intervalosTeclas = [];
                        ultimoKeyTs = 0;
                        fuePegado = false;
                        seleccionarProductoPorIndice(targetIdx);
                        return;
                    }

                    const val = input.value.trim();
                    if (val !== '') {
                        const promedioMs = intervalosTeclas.length >= 5
                            ? (intervalosTeclas.reduce((a, b) => a + b, 0) / intervalosTeclas.length)
                            : 999;
                        const pareceLectorOptico = !fuePegado && promedioMs < 60;
                        intervalosTeclas = [];
                        ultimoKeyTs = 0;
                        fuePegado = false;
                        escanearCodigo(val, false, false, pareceLectorOptico ? 'lector_optico' : 'manual');
                        input.value = '';
                        dropdown.classList.remove('active');
                    }
                }
            });

            document.addEventListener('click', (e) => {
                if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                    dropdown.classList.remove('active');
                }
            });
        }

        function actualizarHighlightDropdown() {
            const items = document.querySelectorAll('.pos-search-item');
            items.forEach((it, idx) => {
                if (idx === dropdownSelectedIndex) {
                    it.classList.add('selected');
                    it.style.background = '#dcfce7';
                    it.scrollIntoView({ block: 'nearest' });
                } else {
                    it.classList.remove('selected');
                    it.style.background = '';
                }
            });
        }

        function renderDropdownItems(productos) {
            const dropdown = document.getElementById('posSearchDropdown');
            let html = '';

            productos.forEach((prod, idx) => {
                const nombreProducto = prod.nombre || prod.titulo || ('Producto #' + prod.id_producto);
                const sku = prod.codigo || '';
                const codigoBarras = prod.codigo_barras || '';
                const codigos = [sku ? `SKU: ${sku}` : '', codigoBarras ? `Barras: ${codigoBarras}` : '']
                    .filter(Boolean).join(' · ') || `ID: ${prod.id_producto}`;
                const stock = prod.stock !== undefined ? parseInt(prod.stock) : 0;
                // el minimo viene en los datos (p.*); con
                // poco stock el distintivo es rojo, igual que en el admin.
                const stockMinimo = prod.stock_minimo !== undefined && prod.stock_minimo !== null ? parseInt(prod.stock_minimo) : 5;
                const imagenProducto = String(prod.imagen || '').trim();
                const precio = parseFloat(prod.precio) || 0;
                const precioAnterior = parseFloat(prod.precio_anterior) || 0;
                const tieneDescuento = precioAnterior > precio && precio > 0;
                const pctDescuento = tieneDescuento ? Math.round(((precioAnterior - precio) / precioAnterior) * 100) : 0;
                const stockBadge = stock <= 0
                    ? `<span class="pos-stock-badge out-stock">Agotado</span>`
                    : (stock <= stockMinimo
                        ? `<span class="pos-stock-badge low-stock">Stock bajo: ${stock}</span>`
                        : `<span class="pos-stock-badge in-stock">${stock} disponibles</span>`);

                html += `
                    <div class="pos-search-item" data-index="${idx}" onclick="seleccionarProductoPorIndice(${idx})">
                        <div class="pos-search-item-left">
                            ${imagenProducto
                                ? `<img class="pos-search-item-thumb" src="${escapeHtml(imagenProducto)}" alt="${escapeHtml(nombreProducto)}" onerror="this.onerror=null;this.src='Images/logo_backup.png';">`
                                : `<span class="pos-search-item-icon-fallback"><i class="fa-solid fa-box"></i></span>`}
                            <div class="pos-search-item-info">
                                <strong class="pos-search-item-name">${escapeHtml(nombreProducto)}</strong>
                                <div class="pos-search-item-meta"><span>${escapeHtml(codigos)}</span></div>
                            </div>
                        </div>
                        <div class="pos-search-item-price-stock">
                            ${tieneDescuento ? `<span class="pos-search-item-old-price">S/ ${precioAnterior.toFixed(2)}</span>` : ''}
                            <span class="pos-search-item-price">S/ ${precio.toFixed(2)}</span>
                            ${tieneDescuento ? `<span class="pos-search-discount-badge">-${pctDescuento}%</span>` : ''}
                            ${stockBadge}
                        </div>
                    </div>`;
            });

            dropdown.innerHTML = html;
            dropdown.classList.add('active');
        }

        function seleccionarProductoDropdown(idOcodigo) {
            const input = document.getElementById('inputBuscarManual');
            const dropdown = document.getElementById('posSearchDropdown');
            escanearCodigo(idOcodigo, true);
            input.value = '';
            dropdown.classList.remove('active');
            dropdownSelectedIndex = -1;
            productosEnDropdown = [];
            setTimeout(() => input.focus(), 80);
        }

        function seleccionarProductoPorIndice(index) {
            const producto = productosEnDropdown[index];
            if (!producto) return;
            seleccionarProductoDropdown(String(producto.id_producto));
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

            function mostrarAvisoProductoPOS(mensaje) {
                document.getElementById('posProductNotice')?.remove();
                const overlay = document.createElement('div');
                overlay.id = 'posProductNotice';
                overlay.className = 'pos-product-notice';
                overlay.setAttribute('role', 'alertdialog');
                overlay.setAttribute('aria-live', 'assertive');
                const panel = document.createElement('div');
                panel.className = 'pos-product-notice-panel';
                panel.style.position = 'relative';
                panel.tabIndex = 0;

                const closeBtn = document.createElement('button');
                closeBtn.type = 'button';
                closeBtn.setAttribute('aria-label', 'Cerrar aviso');
                closeBtn.innerHTML = '&times;';
                closeBtn.style.cssText = 'position:absolute;top:8px;right:10px;background:transparent;border:none;font-size:1.35rem;line-height:1;color:#64748b;cursor:pointer;padding:4px 8px;border-radius:6px;';

                const iconAndTitle = document.createElement('div');
                iconAndTitle.style.cssText = 'display:flex;flex-direction:column;align-items:center;gap:6px;';
                iconAndTitle.innerHTML = '<i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><strong>Producto no encontrado</strong>';

                const detail = document.createElement('span');
                detail.textContent = mensaje || 'Revisa el código o el nombre e inténtalo de nuevo.';

                const cerrarBtn = document.createElement('button');
                cerrarBtn.type = 'button';
                cerrarBtn.textContent = 'Cerrar';
                cerrarBtn.style.cssText = 'margin-top:12px;padding:6px 18px;border:none;border-radius:8px;background:#dc2626;color:#fff;font-size:0.85rem;font-weight:700;cursor:pointer;';

                panel.appendChild(closeBtn);
                panel.appendChild(iconAndTitle);
                panel.appendChild(detail);
                panel.appendChild(cerrarBtn);
                overlay.appendChild(panel);
                document.body.appendChild(overlay);

                let removalTimer = null;
                const cerrarAviso = () => {
                    if (removalTimer) {
                        window.clearTimeout(removalTimer);
                        removalTimer = null;
                    }
                    document.removeEventListener('keydown', onEsc);
                    overlay.remove();
                    document.getElementById('inputCodigoBarras')?.focus();
                };
                const onEsc = (ev) => {
                    if (ev.key === 'Escape') cerrarAviso();
                };

                closeBtn.addEventListener('click', cerrarAviso);
                cerrarBtn.addEventListener('click', cerrarAviso);
                overlay.addEventListener('click', (ev) => {
                    if (ev.target === overlay) cerrarAviso();
                });
                document.addEventListener('keydown', onEsc);

                removalTimer = window.setTimeout(cerrarAviso, 1800);
            }

        function escanearCodigo(codigo, esIdProducto = false, desdeCelular = false, origenIngreso = null) {
            const crit = String(codigo || '').trim();
            const existente = itemsVentaActual.find(it =>
                esIdProducto
                    ? Number(it.id_producto) === Number(crit)
                    : (String(it.codigo || '').toLowerCase() === crit.toLowerCase() || Number(it.id_producto) === Number(crit))
            );
            const cantActual = existente ? (parseInt(existente.cantidad, 10) || 0) : 0;

            const origenFinal = origenIngreso || (desdeCelular ? 'lector_optico' : (esIdProducto ? 'manual' : (/^\d{8,14}$/.test(crit) ? 'lector_optico' : 'manual')));

            const formData = new FormData();
            formData.append('token', TOKEN_SESION);
            formData.append(esIdProducto ? 'id_producto' : 'codigo_barras', codigo);
            formData.append('cantidad_actual', String(cantActual));
            formData.append('origen_ingreso', origenFinal);

            return fetch('index.php?action=pos_escanear_producto', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success' && data.producto) {
                    const prod = data.producto;
                    const stockDisp = parseInt(prod.stock_disponible, 10) || 0;
                    const lista = Array.isArray(itemsVentaActual) ? [...itemsVentaActual] : [];
                    const idx = lista.findIndex(it => Number(it.id_producto) === Number(prod.id_producto));
                    let itemActualizado = null;

                    if (idx >= 0) {
                        const nuevaCant = (parseInt(lista[idx].cantidad, 10) || 0) + 1;
                        if (nuevaCant > stockDisp) {
                            mostrarAvisoProductoPOS(`Stock insuficiente para agregar más unidades de '${prod.nombre}'.`);
                            return;
                        }
                        const precioUnit = parseFloat(prod.precio) || 0;
                        lista[idx] = {
                            ...lista[idx],
                            codigo: prod.codigo || lista[idx].codigo,
                            nombre: prod.nombre || lista[idx].nombre,
                            precio: precioUnit,
                            precio_anterior: prod.precio_anterior,
                            codigo_afectacion_igv: prod.codigo_afectacion_igv || lista[idx].codigo_afectacion_igv || '10',
                            porcentaje_igv: prod.porcentaje_igv !== undefined ? parseFloat(prod.porcentaje_igv) : (lista[idx].porcentaje_igv !== undefined ? lista[idx].porcentaje_igv : 18.00),
                            imagen: prod.imagen || lista[idx].imagen,
                            cantidad: nuevaCant,
                            subtotal: Math.round(nuevaCant * precioUnit * 100) / 100
                        };
                        itemActualizado = lista[idx];
                    } else {
                        const precioUnit = parseFloat(prod.precio) || 0;
                        itemActualizado = {
                            id_producto: Number(prod.id_producto),
                            codigo: prod.codigo || '',
                            nombre: prod.nombre || ('Producto #' + prod.id_producto),
                            precio: precioUnit,
                            precio_anterior: prod.precio_anterior,
                            codigo_afectacion_igv: prod.codigo_afectacion_igv || '10',
                            porcentaje_igv: prod.porcentaje_igv !== undefined ? parseFloat(prod.porcentaje_igv) : 18.00,
                            cantidad: 1,
                            subtotal: Math.round(precioUnit * 100) / 100,
                            imagen: prod.imagen || ''
                        };
                        lista.push(itemActualizado);
                    }

                    guardarItemsLocalPOS(lista);
                    if (desdeCelular && itemActualizado) {
                        playDingSound();
                        mostrarNotificacionCaja(`📱 Agregado desde Celular: ${itemActualizado.nombre} (x${itemActualizado.cantidad})`);
                    }
                } else {
                    mostrarAvisoProductoPOS(data.message);
                }
            })
            .catch(() => mostrarAvisoProductoPOS('No se pudo consultar el producto. Revisa la conexión.'));
        }

        function mostrarAvisoValidacionCaja(mensaje) {
            const modal = document.getElementById('posValidationModal');
            const message = document.getElementById('posValidationMessage');
            if (!modal || !message) return;
            message.textContent = mensaje;
            modal.classList.add('active');
            modal.setAttribute('aria-hidden', 'false');
        }

        function cerrarAvisoValidacionCaja() {
            const modal = document.getElementById('posValidationModal');
            if (!modal) return;
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
        }

        var cobroPendiente = null;
        var ventaEnProceso = false;
        // QA-03 (POS): verificacion del cajero. Yape: codigo verificado en
        // el modal; tarjeta: checkbox en el modal de confirmacion. La
        // verificacion de Yape vale solo para la composicion de pagos con
        // la que se verifico (firmaPagosYape).
        var yapeVerificadoPOS = false;
        var codigoYapePOS = '';
        var firmaPagosYape = '';

        function validarCamposMonetariosPOS() {
            const campos = [
                { el: getPagoInput('efectivo'), nombre: 'Efectivo' },
                { el: getPagoInput('tarjeta'), nombre: 'Tarjeta' },
                { el: getPagoInput('yape'), nombre: 'Yape' },
                { el: document.getElementById('inputMontoRecibido'), nombre: 'Efectivo recibido' }
            ];
            for (const c of campos) {
                if (!c.el) continue;
                if (c.el.validity && c.el.validity.badInput) {
                    return `El monto ingresado en ${c.nombre} no es válido.`;
                }
                const raw = String(c.el.value ?? '').trim();
                if (raw === '') continue;
                const num = Number(raw);
                if (!Number.isFinite(num)) {
                    return `El monto ingresado en ${c.nombre} no es válido.`;
                }
                if (num < 0 || raw.startsWith('-')) {
                    return `No se permiten montos negativos en ${c.nombre} (${raw}).`;
                }
                if (/^[+-]?\d+[.,]\d{3,}$/.test(raw)) {
                    return `El monto en ${c.nombre} (${raw}) no es válido: solo se permiten hasta 2 decimales.`;
                }
            }
            return null;
        }

        function cerrarConfirmacionCobro() {
            const modal = document.getElementById('posConfirmModal');
            if (!modal) return;
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
            cobroPendiente = null;
        }

        function procesarVentaCaja() {
            if (ventaEnProceso) return;

            if (totalGeneralVenta <= 0) {
                mostrarAvisoValidacionCaja('No hay productos en la orden de cobro.');
                return;
            }

            const errorFormato = validarCamposMonetariosPOS();
            if (errorFormato) {
                mostrarAvisoValidacionCaja(errorFormato);
                return;
            }

            if (!['00000000', '99999999'].includes(clienteDniActual) && !clienteNombreActual.trim()) {
                mostrarAvisoValidacionCaja('Consulta el DNI o ingresa manualmente el nombre del cliente antes de cobrar.');
                editarNombreClienteManual();
                if (!clienteNombreActual.trim()) return;
            }

            const d = obtenerDesgloseEfectivo();
            const pagos = leerPagos();
            const total = d.total;
            const asignado = sumaPagos(pagos);

            if (pagos.length === 0 && d.efInput <= 0 && d.otros <= 0) {
                mostrarAvisoValidacionCaja('Asigna el pago indicando el monto en al menos un método (Efectivo, Tarjeta o Yape).');
                return;
            }

            if (d.otros - total > 0.001) {
                mostrarAvisoValidacionCaja(`El pago asignado en Tarjeta/Yape es S/ ${d.otros.toFixed(2)} y el total de la venta es S/ ${total.toFixed(2)}. Ajusta los montos para que coincidan.`);
                return;
            }

            if (Math.abs(asignado - total) > 0.001) {
                const asignadoMostrado = Math.round((d.otros + d.efInput) * 100) / 100;
                const faltante = Math.max(0, Math.round((total - asignadoMostrado) * 100) / 100);
                mostrarAvisoValidacionCaja(`El pago asignado es S/ ${asignadoMostrado.toFixed(2)} y el total de la venta es S/ ${total.toFixed(2)}. Falta cubrir S/ ${faltante.toFixed(2)} del total.`);
                return;
            }

            const pagoEfectivo = pagos.find(function (p) { return p.metodo === 'efectivo'; });
            let recibido = d.efectivoRecibido;
            if (pagoEfectivo) {
                if (pagoEfectivo.monto - recibido > 0.001) {
                    const faltanteRecibido = Math.max(0, Math.round((pagoEfectivo.monto - recibido) * 100) / 100);
                    mostrarAvisoValidacionCaja(`La parte en efectivo es S/ ${pagoEfectivo.monto.toFixed(2)} y el efectivo recibido es S/ ${recibido.toFixed(2)}. Falta cubrir S/ ${faltanteRecibido.toFixed(2)} del total.`);
                    document.getElementById('inputMontoRecibido').focus();
                    return;
                }
            } else {
                recibido = total;
            }

            cobroPendiente = { pagos, total, recibido };
            // En Caja POS, tanto Tarjeta como Yape van directo al modal de confirmación ("Revisa antes de cobrar")
            document.getElementById('confirmCliente').textContent = clienteNombreActual;
            document.getElementById('confirmDocumento').textContent = `Documento: ${clienteDniActual}`;
            document.getElementById('confirmProductos').innerHTML = itemsVentaActual.map(function (item) {
                return `<div><span><strong>${Number(item.cantidad)} ×</strong> ${escapeHtml(item.nombre || item.titulo || ('Producto #' + item.id_producto))}</span><strong>S/ ${parseFloat(item.subtotal).toFixed(2)}</strong></div>`;
            }).join('');
            document.getElementById('confirmPagos').textContent = pagos.map(function (p) {
                if (p.metodo === 'efectivo' && recibido - p.monto > 0.009) {
                    const vueltoConfirm = Math.max(0, Math.round((recibido - p.monto) * 100) / 100);
                    return `EFECTIVO S/ ${p.monto.toFixed(2)} (Recibido: S/ ${recibido.toFixed(2)} · Vuelto: S/ ${vueltoConfirm.toFixed(2)})`;
                }
                return `${p.metodo.toUpperCase()} S/ ${p.monto.toFixed(2)}`;
            }).join(' + ');
            document.getElementById('confirmTotal').textContent = `S/ ${total.toFixed(2)}`;
            const modal = document.getElementById('posConfirmModal');
            modal.classList.add('active');
            modal.setAttribute('aria-hidden', 'false');
            document.getElementById('btnConfirmarCobro').focus();
        }

        function confirmarCobroVenta() {
            if (!cobroPendiente || ventaEnProceso) return;
            ventaEnProceso = true;
            const { pagos, recibido } = cobroPendiente;
            const metodoPrincipal = pagos.length === 1 ? pagos[0].metodo : 'mixto';
            const tieneYapeCobro = pagos.some(function (p) { return p.metodo === 'yape'; });
            const tieneTarjetaCobro = pagos.some(function (p) { return p.metodo === 'tarjeta'; });
            const formData = new FormData();
            formData.append('token', TOKEN_SESION);
            formData.append('csrf_token', (__posCfg && __posCfg.dataset.csrfToken) || '');
            formData.append('metodo_pago', metodoPrincipal);
            formData.append('monto_recibido', recibido);
            formData.append('pagos', JSON.stringify(pagos));
            formData.append('items', JSON.stringify(itemsVentaActual));
            formData.append('cliente_dni', clienteDniActual);
            formData.append('cliente_nombre', clienteNombreActual);
            formData.append('yape_verificado', tieneYapeCobro ? '1' : '0');
            formData.append('yape_codigo', tieneYapeCobro ? (codigoYapePOS || 'VERIFICADO-POS') : '');
            // QA-211 (R51): confirmar es la verificacion de la tarjeta en el
            // terminal; ya no se piden los ultimos 4 (sin comprobante).
            formData.append('tarjeta_verificado', tieneTarjetaCobro ? '1' : '0');
            formData.append('tarjeta_comprobante', '');

            const boton = document.getElementById('btnConfirmarCobro');
            const botonCobrar = document.getElementById('btnCobrarVenta');
            if (boton) boton.disabled = true;
            if (botonCobrar) botonCobrar.disabled = true;
            fetch('index.php?action=pos_procesar_venta', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    cerrarConfirmacionCobro();
                    guardarItemsLocalPOS([]);
                    ultimoTicketData = data;
                    try { sessionStorage.setItem('caserita_pos_ultimo_ticket', JSON.stringify(data)); } catch (error) {}
                    document.getElementById('btnImprimirVentaAnterior').disabled = false;
                    document.getElementById('btnImprimirVentaAnterior').style.opacity = '1';
                    mostrarTicketTermico(data);
                    reiniciarPagos();
                    cargarItemsPOS();
                } else {
                    cerrarConfirmacionCobro();
                    mostrarAvisoValidacionCaja(data.message || 'No se pudo completar la venta.');
                }
            })
            .catch(() => {
                cerrarConfirmacionCobro();
                mostrarAvisoValidacionCaja('Error de conexión al procesar la venta.');
            })
            .finally(() => {
                ventaEnProceso = false;
                if (boton) boton.disabled = false;
                if (botonCobrar) botonCobrar.disabled = false;
            });
        }

        function mostrarTicketTermico(data) {
            const numeroDocumento = data.cliente_dni || clienteDniActual;
            const metodoTicket = String(data.metodo_pago || '').toUpperCase();
            document.getElementById('lblTicketTipoDoc').textContent = 'BOLETA DE VENTA ELECTRÓNICA';
            document.getElementById('lblTicketCodigo').textContent = data.codigo_pedido || `POS-${data.id_pedido}`;
            document.getElementById('lblTicketFecha').textContent = data.fecha || new Date().toLocaleString();
            document.getElementById('lblTicketCajero').textContent = data.cajero || 'Cajero de Turno';
            document.getElementById('lblTicketCliente').textContent = data.cliente_nombre || clienteNombreActual;
            document.getElementById('lblTicketDni').textContent = numeroDocumento;
            const totalTicket = parseFloat(data.total) || 0;
            const opGravadaTicket = data.op_gravada !== undefined ? parseFloat(data.op_gravada) : (Math.round((totalTicket / 1.18) * 100) / 100);
            const opExoneradaTicket = data.op_exonerada !== undefined ? parseFloat(data.op_exonerada) : 0;
            const opInafectaTicket = data.op_inafecta !== undefined ? parseFloat(data.op_inafecta) : 0;
            const opIvapTicket = data.op_ivap !== undefined ? parseFloat(data.op_ivap) : 0;
            const igvTicket = data.igv !== undefined ? parseFloat(data.igv) : (Math.round((totalTicket - opGravadaTicket - opExoneradaTicket - opInafectaTicket - opIvapTicket) * 100) / 100);
            document.getElementById('lblTicketTotal').textContent = `S/ ${totalTicket.toFixed(2)}`;
            const elTGrav = document.getElementById('lblTicketOpGravada');
            const elTExo = document.getElementById('lblTicketOpExonerada');
            const elTIvap = document.getElementById('lblTicketOpIvap');
            const rowTIvap = document.getElementById('rowTicketIvap');
            if (elTGrav) elTGrav.textContent = `S/ ${opGravadaTicket.toFixed(2)}`;
            if (elTExo) elTExo.textContent = `S/ ${opExoneradaTicket.toFixed(2)}`;
            if (elTIvap && rowTIvap) {
                elTIvap.textContent = `S/ ${opIvapTicket.toFixed(2)}`;
                rowTIvap.style.display = opIvapTicket > 0 ? '' : 'none';
            }
            document.getElementById('lblTicketIgv').textContent = `S/ ${igvTicket.toFixed(2)}`;
            const pagosTicket = Array.isArray(data.pagos) ? data.pagos : [];
            const textoMetodoTicket = pagosTicket.length > 1
                ? pagosTicket.map(function (p) { return `${String(p.metodo || '').toUpperCase()} (S/ ${parseFloat(p.monto || 0).toFixed(2)})`; }).join(' + ')
                : (metodoTicket || 'EFECTIVO');
            document.getElementById('lblTicketMetodo').textContent = textoMetodoTicket;
            const tieneEfectivo = pagosTicket.some(function (p) { return p.metodo === 'efectivo'; });
            const rowEfectivo = document.getElementById('rowTicketEfectivo');
            if (rowEfectivo) {
                if (tieneEfectivo || metodoTicket === 'EFECTIVO') {
                    rowEfectivo.style.display = 'block';
                    document.getElementById('lblTicketRecibido').textContent = `S/ ${parseFloat(data.monto_recibido || 0).toFixed(2)}`;
                    document.getElementById('lblTicketVuelto').textContent = `S/ ${parseFloat(data.vueltas || 0).toFixed(2)}`;
                } else {
                    rowEfectivo.style.display = 'none';
                }
            }

            const tbody = document.getElementById('ticketTbodyItems');
            let rows = '';
            if (data.items && Array.isArray(data.items)) {
                data.items.forEach(it => {
                    rows += `
                        <tr>
                            <td style="padding:3px 0;">${it.cantidad}</td>
                            <td style="padding:3px 0;">${escapeHtml(it.nombre || it.titulo || ('Producto #' + it.id_producto))}</td>
                            <td style="padding:3px 0; text-align:right;">${parseFloat(it.precio).toFixed(2)}</td>
                            <td style="padding:3px 0; text-align:right; font-weight:bold;">${parseFloat(it.subtotal).toFixed(2)}</td>
                        </tr>`;
                });
            }
            tbody.innerHTML = rows;

            const modalTicket = document.getElementById('modalTicketVenta');
            if (modalTicket) {
                modalTicket.style.display = 'flex';
                modalTicket.classList.add('active');
            }
        }

        function cerrarTicketVenta() {
            const modalTicket = document.getElementById('modalTicketVenta');
            if (!modalTicket) return;
            modalTicket.classList.remove('active');
            modalTicket.style.display = 'none';
        }

        function imprimirTicketTermico() {
            const ticketElement = document.getElementById('ticketTermicoImprimible');
            if (!ticketElement) {
                window.print();
                return;
            }

            let iframe = document.getElementById('posThermalPrintFrame');
            if (!iframe) {
                iframe = document.createElement('iframe');
                iframe.id = 'posThermalPrintFrame';
                iframe.style.position = 'fixed';
                iframe.style.right = '0';
                iframe.style.bottom = '0';
                iframe.style.width = '0';
                iframe.style.height = '0';
                iframe.style.border = '0';
                iframe.style.visibility = 'hidden';
                document.body.appendChild(iframe);
            }

            const doc = iframe.contentWindow.document;
            doc.open();
            doc.write(`<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Imprimir Comprobante</title>
    <link rel="stylesheet" href="${new URL('Styles/Vistas/Cajero/ticket_impresion.css', window.location.href).href}">
</head>
<body>
    ${ticketElement.innerHTML}
</body>
</html>`);
            doc.close();

            const imprimir = () => setTimeout(() => {
                try {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch (e) {
                    console.error('Error al imprimir ticket:', e);
                    window.print();
                }
            }, 200);
            const cssImpresion = doc.querySelector('link[rel="stylesheet"]');
            if (cssImpresion && !cssImpresion.sheet) {
                cssImpresion.addEventListener('load', imprimir, { once: true });
                cssImpresion.addEventListener('error', imprimir, { once: true });
            } else {
                imprimir();
            }
        }

        function imprimirVentaAnterior() {
            if (!ultimoTicketData) {
                mostrarNotificacionCaja('Todavía no hay una venta anterior guardada en esta PC.');
                return;
            }
            mostrarTicketTermico(ultimoTicketData);
            setTimeout(imprimirTicketTermico, 200);
        }

        function descargarTicketPDF() {
            const ticketElement = document.getElementById('ticketTermicoImprimible');
            const codigo = ultimoTicketData ? (ultimoTicketData.codigo_pedido || 'POS-Ticket') : 'Ticket';
            const opt = {
                margin:       [5, 5, 5, 5],
                filename:     `${codigo}.pdf`,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2 },
                jsPDF:        { unit: 'mm', format: [80, 200], orientation: 'portrait' }
            };
            html2pdf().set(opt).from(ticketElement).save();
        }

// Apertura de caja en el POS (sin turno): abrir/cerrar el modal de apertura.
// Recibe: nada (usa el modal #posAperturaModal). Devuelve: nada.
function cerrarAperturaPOS() {
    var modal = document.getElementById('posAperturaModal');
    if (modal) modal.classList.remove('active');
}
function abrirAperturaPOS() {
    var modal = document.getElementById('posAperturaModal');
    if (modal) modal.classList.add('active');
}
