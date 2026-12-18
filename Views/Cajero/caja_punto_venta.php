<?php
require_once 'Core/ajaxHelper.php';
$isAjax = AjaxHelper::isAjax();
$isAdminPOS = ($_SESSION['usuario_rol'] ?? '') === 'admin';
$isCashierPOS = ($_SESSION['usuario_rol'] ?? '') === 'cajero';
?>
<?php if (!$isAjax): ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de Venta POS - La Caserita</title>
    
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" integrity="sha384-3zSEDfvllQohrq0PHL1fOXJuC/jSOO34H46t6UQfobFOmxE5BpjjaIJY5F2/bMnU" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" integrity="sha384-Yv5O+t3uE3hunW8uyrbpPW3iw6/5/Y7HitWJBLgqfMoA36NogMmy+8wWZMpn3HWc" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous">
    <link rel="stylesheet" href="Styles/styles-pos.css?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <?php if ($isAdminPOS || $isCashierPOS): ?>
    <link rel="stylesheet" href="Styles/global.css?v=90">
    <link rel="stylesheet" href="Styles/styles-home.css?v=90">
    <?php endif; ?>
    <link rel="stylesheet" href="Styles/Vistas/Cajero/caja_punto_venta.css?v=90">
    <?php if ($isAdminPOS): ?>
    <link rel="stylesheet" href="Styles/styles-users-admin.css?v=90">
    <link rel="stylesheet" href="Styles/admin-spa.css?v=90">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK" crossorigin="anonymous"></script>
    <script src="Scripts/admin-spa.js?v=90" defer></script>
    <?php endif; ?>
</head>
<body class="<?= $isAdminPOS ? '' : 'pos-body' . ($isCashierPOS ? ' role-staff' : '') ?>">
<?php if ($isAdminPOS): ?>
    <div class="admin-layout">
        <?php include __DIR__ . '/../Admin/partials/admin_sidebar.php'; ?>
        <div class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button type="button" class="admin-hamburger-btn hide-on-desktop" id="openAdminSidebar" aria-label="Abrir menú">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="admin-topbar-brand">
                        <span class="brand-title">Punto de Venta POS</span>
                    </div>
                </div>
                <div class="admin-topbar-actions">
                    <?php include __DIR__ . '/../Admin/partials/admin_topbar_actions.php'; ?>
                </div>
            </header>
            <div id="admin-container">
<?php endif; ?>
<?php if (!$isAjax && $isCashierPOS): ?>
    <?php $paginaPanelStaff = 'pos'; include __DIR__ . '/../Staff/partials/staff_sidebar.php'; ?>
<?php endif; ?>
<?php endif; ?>

<?php if (!$isAjax && !$isAdminPOS): ?>
    <header class="pos-header">
        <?php if ($isCashierPOS): ?>
        <button type="button" class="btn-menu-mobile pos-menu-toggle" id="staffMenuToggle" aria-label="Abrir menú">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
        </button>
        <?php endif; ?>
        <div class="pos-brand">
            <i class="fa-solid fa-cash-register"></i>
            <span>La Caserita POS <small style="font-size:0.75rem; opacity:0.8;">[Caja 01]</small></span>
        </div>
    </header>
<?php endif; ?>

    <main class="pos-container<?= !empty($requiereApertura) ? ' pos-sin-turno' : '' ?>">
        <?php if (!empty($requiereApertura)): ?>
        <div class="pos-apertura-banner" role="alert">
            <span>Para vender en Caja POS, primero debes aperturar la caja indicando el fondo inicial.</span>
            <button type="button" class="pos-apertura-banner-btn" onclick="abrirAperturaPOS()">Aperturar turno</button>
        </div>
        <?php endif; ?>
    <!-- datos del servidor para caja_punto_venta.js (sin JS inline). -->
    <div id="posConfigData" hidden data-token-sesion="<?= htmlspecialchars($sesionCaja['token_emparejamiento'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" data-caja-id="<?= htmlspecialchars($sesionCaja['caja_id'] ?? 'CAJA-01', ENT_QUOTES, 'UTF-8'); ?>" data-estado-conexion="<?= htmlspecialchars($sesionCaja['estado_conexion'] ?? 'esperando', ENT_QUOTES, 'UTF-8'); ?>" data-csrf-token="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>

        <section class="pos-left-panel">
            <div style="display: flex; gap: 10px; align-items: stretch; margin-bottom: 1.5rem; flex-wrap: wrap;">
                <div class="pos-search-box" style="flex: 1; min-width: 280px; margin-bottom: 0; position: relative;">
                    <i class="fa-solid fa-magnifying-glass pos-search-icon"></i>
                    <input type="text" 
                           id="inputBuscarManual" 
                           class="pos-search-input" 
                           placeholder="Buscar por letras, nombre, marca o código de barras... (F2)" 
                           autocomplete="off">
                    <button type="button" id="posSearchClear" style="display: none; position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #15803d; cursor: pointer; font-size: 1rem; padding: 4px;" title="Limpiar búsqueda">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                    <div id="posSearchDropdown" class="pos-search-dropdown"></div>
                </div>
                <button type="button" id="statusBadge" class="pos-status-badge scanner-disabled" onclick="alternarEscanerPOS()" aria-pressed="false" title="Habilitar escáner">
                    <span class="status-dot"></span>
                    <span id="statusText">Habilitar escáner</span>
                </button>
            </div>

            <div class="pos-table-wrapper">
                <table class="pos-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Producto</th>
                            <th>P. Unit.</th>
                            <th>Cant.</th>
                            <th>Subtotal</th>
                            <th style="text-align: center;">Acción</th>
                        </tr>
                    </thead>
                    <tbody id="posTableBody">
                        
                    </tbody>
                </table>
            </div>
        </section>

        <section class="pos-right-panel">
            <h3 class="pos-summary-title">
                <i class="fa-solid fa-receipt"></i> Resumen de la Venta
            </h3>

            <div class="pos-summary-card">
                <div class="summary-line">
                    <span>OP. GRAVADA:</span>
                    <strong id="lblOpGravada">S/ 0.00</strong>
                </div>
                <div class="summary-line">
                    <span>OP. EXONERADA:</span>
                    <strong id="lblOpExonerada">S/ 0.00</strong>
                </div>
                <div class="summary-line" id="rowSummaryIvap" style="display:none;">
                    <span>OP. IVAP (4%):</span>
                    <strong id="lblOpIvap">S/ 0.00</strong>
                </div>
                <div class="summary-line">
                    <span>I.G.V. (18%):</span>
                    <strong id="lblIgv">S/ 0.00</strong>
                </div>
                <div class="summary-line total">
                    <span>TOTAL A PAGAR:</span>
                    <span id="lblTotal">S/ 0.00</span>
                </div>
            </div>

            <!-- CLIENTE / IDENTIFICACIÓN (DNI) -->
            <div class="pos-side-client">
                <div class="pos-side-client-head">
                    <label class="pos-side-client-label">
                        <i class="fa-solid fa-id-card"></i> Documento del cliente:
                    </label>
                    <button type="button" class="pos-side-client-generic" onclick="setClienteGenerico()" title="Asignar Público General">
                        <i class="fa-solid fa-user"></i> Público General
                    </button>
                </div>
                <div class="pos-side-client-dni-row">
                    <div class="pos-side-client-dni-wrap">
                        <input type="text" id="inputClienteDni" class="pos-input-field" maxlength="8" inputmode="numeric" placeholder="DNI (8 dígitos)" value="00000000" style="padding-right:32px; font-weight:700;" onkeypress="if(event.key==='Enter'){event.preventDefault(); consultarDniCajero();}">
                        <button type="button" class="pos-side-client-search" onclick="consultarDniCajero()" title="Consultar RENIEC">
                            <i class="fa-solid fa-magnifying-glass" id="iconBuscarDni"></i>
                        </button>
                    </div>
                </div>
                <div class="pos-side-client-name-row">
                    <span class="pos-side-client-name-label">Nombre:</span>
                    <strong id="lblClienteNombre" class="pos-side-client-name">Público General</strong>
                    <button type="button" class="pos-side-client-edit" onclick="editarNombreClienteManual()" title="Editar nombre manualmente">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                </div>
            </div>

            <label class="pos-pay-heading">
                MÉTODO DE PAGO <span>(puedes combinar varios)</span>:
            </label>
            <div class="pos-pay-rows" id="posPayRows">
                <div class="pos-pay-row">
                    <span class="pos-pay-label"><i class="fa-solid fa-money-bill-wave"></i> Efectivo</span>
                    <input type="number" min="0" step="0.01" class="pos-input-field pos-pay-input" id="payMontoEfectivo" data-method="efectivo" placeholder="0.00" oninput="onPagoInput('efectivo')" onfocus="onPagoFocus('efectivo')">
                    <div class="pos-pay-actions">
                        <button type="button" class="pos-pay-fill" onclick="autocompletarPago('efectivo')" title="Completar con el saldo pendiente">AUTO</button>
                        <button type="button" class="pos-pay-clear" data-method="efectivo" onclick="limpiarPago('efectivo')" title="Limpiar monto de efectivo" aria-label="Limpiar monto de efectivo" hidden><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </div>
                <div class="pos-pay-row">
                    <span class="pos-pay-label"><i class="fa-solid fa-credit-card"></i> Tarjeta</span>
                    <input type="number" min="0" step="0.01" class="pos-input-field pos-pay-input" id="payMontoTarjeta" data-method="tarjeta" placeholder="0.00" oninput="onPagoInput('tarjeta')" onfocus="onPagoFocus('tarjeta')">
                    <div class="pos-pay-actions">
                        <button type="button" class="pos-pay-fill" onclick="autocompletarPago('tarjeta')" title="Completar con el saldo pendiente">AUTO</button>
                        <button type="button" class="pos-pay-clear" data-method="tarjeta" onclick="limpiarPago('tarjeta')" title="Limpiar monto de tarjeta" aria-label="Limpiar monto de tarjeta" hidden><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </div>
                <div class="pos-pay-row">
                    <span class="pos-pay-label"><i class="fa-solid fa-mobile-screen-button"></i> Yape</span>
                    <input type="number" min="0" step="0.01" class="pos-input-field pos-pay-input" id="payMontoYape" data-method="yape" placeholder="0.00" oninput="onPagoInput('yape')" onfocus="onPagoFocus('yape')">
                    <div class="pos-pay-actions">
                        <button type="button" class="pos-pay-fill" onclick="autocompletarPago('yape')" title="Completar con el saldo pendiente">AUTO</button>
                        <button type="button" class="pos-pay-clear" data-method="yape" onclick="limpiarPago('yape')" title="Limpiar monto de Yape" aria-label="Limpiar monto de Yape" hidden><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </div>
            </div>

            <div class="pos-pay-summary" id="posPaySummary">
                <div class="pos-pay-summary-stats">
                    <span>Total <strong id="payTotal">S/ 0.00</strong></span>
                    <span>Asignado <strong id="payAsignado">S/ 0.00</strong></span>
                    <span id="payResultadoWrap"><span id="lblResultadoPago">Falta</span> <strong id="payResultado">S/ 0.00</strong></span>
                </div>
                <div id="boxMontoRecibido" class="pos-pay-cash is-off">
                    <label class="pos-pay-cash-label">Efectivo recibido (S/):</label>
                    <input type="number" step="0.01" id="inputMontoRecibido" class="pos-input-field" placeholder="0.00" oninput="calcularVueltas()">
                </div>
            </div>

            <button type="button" class="btn-cobrar-pos" id="btnCobrarVenta" onclick="procesarVentaCaja()">
                <i class="fa-solid fa-circle-check"></i> COBRAR VENTA (F9)
            </button>
            <button type="button" id="btnImprimirVentaAnterior" class="pos-print-btn" onclick="imprimirVentaAnterior()" disabled>
                <i class="fa-solid fa-print"></i> Imprimir venta anterior
            </button>
        </section>
    </main>

    <div id="posValidationModal" class="pos-validation-overlay" aria-hidden="true">
        <section class="pos-validation-card" role="alertdialog" aria-modal="true" aria-labelledby="posValidationTitle" aria-describedby="posValidationMessage">
            <button type="button" class="btn-close-universal pos-validation-close" onclick="cerrarAvisoValidacionCaja()" aria-label="Cerrar aviso"><span class="x-glyph" aria-hidden="true">&times;</span></button>
            <div class="pos-validation-icon"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i></div>
            <h2 id="posValidationTitle">Revisa el pago</h2>
            <p id="posValidationMessage"></p>
        </section>
    </div>

    <div id="posClientModal" class="pos-validation-overlay" aria-hidden="true">
        <section class="pos-validation-card pos-client-card" role="dialog" aria-modal="true" aria-labelledby="posClientTitle">
            <button type="button" class="btn-close-universal pos-validation-close" onclick="cerrarModalCliente()" aria-label="Cerrar modal"><span class="x-glyph" aria-hidden="true">&times;</span></button>
            <div class="pos-client-heading">
                <span class="pos-client-icon"><i class="fa-solid fa-user-pen"></i></span>
                <div>
                    <h2 id="posClientTitle">Datos del cliente</h2>
                    <p>Busca por DNI o escribe el nombre manualmente.</p>
                </div>
            </div>
            <div class="pos-client-field">
                <label for="inputModalClienteDni">DNI</label>
                <div class="pos-client-search">
                    <input type="text" id="inputModalClienteDni" class="pos-input-field" maxlength="8" inputmode="numeric" placeholder="8 dígitos">
                    <button type="button" class="pos-client-search-btn" onclick="consultarDniModal()"><i class="fa-solid fa-magnifying-glass"></i> Buscar</button>
                </div>
            </div>
            <p id="lblModalClienteEstado" class="pos-client-status" aria-live="polite"></p>
            <div class="pos-client-field">
                <label for="inputModalClienteNombre">Nombre completo</label>
                <input type="text" id="inputModalClienteNombre" class="pos-input-field" maxlength="120" placeholder="Nombre y apellidos">
            </div>
            <div class="pos-client-actions">
                <button type="button" class="btn-confirm-accept" onclick="guardarClienteModal()">Guardar cliente</button>
            </div>
        </section>
    </div>

    <div id="posConfirmModal" class="pos-confirm-overlay" aria-hidden="true">
        <section class="pos-confirm-card" role="dialog" aria-modal="true" aria-labelledby="posConfirmTitle">
            <button type="button" class="btn-close-universal pos-confirm-close" onclick="cerrarConfirmacionCobro()" aria-label="Cerrar"><span class="x-glyph" aria-hidden="true">&times;</span></button>
            <div class="pos-confirm-heading">
                <span class="pos-confirm-icon"><i class="fa-solid fa-cash-register"></i></span>
                <div><small>CONFIRMACIÓN DE VENTA</small><h2 id="posConfirmTitle">Revisa antes de cobrar</h2></div>
            </div>
            <div class="pos-confirm-client"><span>Cliente</span><strong id="confirmCliente"></strong><small id="confirmDocumento"></small></div>
            <div class="pos-confirm-products" id="confirmProductos"></div>
            <div class="pos-confirm-summary">
                <div><span>Métodos de pago</span><strong id="confirmPagos"></strong></div>
                <div class="pos-confirm-total"><span>Total</span><strong id="confirmTotal"></strong></div>
            </div>
            <!-- la tarjeta ya no pide checkbox ni ultimos 4 en la confirmacion: el cajero la verifica en el terminal y el boton Confirmar es la confirmacion. Se va directo a confirmar. -->
            <div class="pos-confirm-actions">
                <button type="button" id="btnConfirmarCobro" class="btn-confirm-accept pos-confirm-submit" onclick="confirmarCobroVenta()">Confirmar</button>
            </div>
        </section>
    </div>

    <?php if (!empty($requiereApertura)): ?>
    <div id="posAperturaModal" class="pos-confirm-overlay active" aria-hidden="false">
        <section class="pos-confirm-card" role="dialog" aria-modal="true" aria-labelledby="posAperturaTitle">
            <button type="button" class="btn-close-universal pos-confirm-close" onclick="cerrarAperturaPOS()" aria-label="Cerrar"><span class="x-glyph" aria-hidden="true">&times;</span></button>
            <div class="pos-confirm-heading">
                <span class="pos-confirm-icon"><i class="fa-solid fa-lock-open"></i></span>
                <div><small>APERTURA DE CAJA</small><h2 id="posAperturaTitle">Aperturar turno de caja</h2></div>
            </div>
            <p class="pos-apertura-text">No puedes vender en Caja POS porque aún no has aperturado el turno. ¿Quieres aperturar el turno ahora? Indica el fondo inicial.</p>
            <form method="post" action="index.php?action=abrir_caja_cajero" class="pos-apertura-form" id="formAperturaPOS" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="origen" value="pos">
                <label class="pos-apertura-field" for="posAperturaMonto">
                    <span>Fondo inicial en efectivo (S/)</span>
                    <input id="posAperturaMonto" type="text" inputmode="decimal" autocomplete="off" name="monto_apertura" value="0.00" required>
                </label>
                <div class="pos-confirm-actions pos-apertura-actions">
                    <button type="submit" class="btn-confirm-accept pos-confirm-submit">Aperturar turno</button>
                </div>
            </form>
            <script>
                (function () {
                    const form = document.getElementById('formAperturaPOS');
                    const input = document.getElementById('posAperturaMonto');
                    if (!form || !input) return;
                    const regexMonto = /^\d+(\.\d{1,2})?$/;
                    const msgError = 'Ingresa un fondo inicial válido (monto numérico mayor o igual a 0, máximo 2 decimales).';
                    input.addEventListener('input', () => input.setCustomValidity(''));
                    form.addEventListener('submit', (e) => {
                        const val = input.value.trim();
                        if (!regexMonto.test(val)) {
                            e.preventDefault();
                            input.setCustomValidity(msgError);
                            input.reportValidity();
                            input.focus();
                            return;
                        }
                        input.setCustomValidity('');
                        input.value = val;
                    });
                })();
            </script>
        </section>
    </div>
    <?php endif; ?>

    <div id="modalLockQR" class="pos-lock-overlay">
        <div class="pos-qr-modal">
            <button type="button" id="btnCerrarConexionEscaner" class="btn-close-universal pos-qr-close" aria-label="Cerrar conexión del escáner"><span class="x-glyph" aria-hidden="true">&times;</span></button>
            <h2 style="margin:0 0 4px; color:var(--pos-primary); font-size:1.15rem; font-weight:800;">
                <i class="fa-solid fa-qrcode" style="color:var(--pos-primary);"></i> Emparejar Escáner Móvil
            </h2>
            <p class="scanner-modal-intro">Vincula tu celular con el QR; escanea con el teléfono y los productos aparecerán en esta caja.</p>
            <p id="scannerConnectionStatus" class="scanner-connection-status">
                <span class="status-dot"></span><span id="scannerConnectionStatusText">Esperando conexión del celular</span>
            </p>

            <div class="scanner-connection-modes" role="group" aria-label="Tipo de conexión del lector">
                <button type="button" id="btnModeBluetooth" class="scanner-mode-button" aria-pressed="false" onclick="seleccionarTipoConexion('bluetooth')">
                    <i class="fa-brands fa-bluetooth-b"></i> Bluetooth
                </button>
                <button type="button" id="btnModeUsb" class="scanner-mode-button" aria-pressed="false" onclick="seleccionarTipoConexion('usb')">
                    <i class="fa-solid fa-plug"></i> Cable USB
                </button>
            </div>

            <div class="scanner-connection-content">
                <div class="qr-container-box">
                    <div id="qrcode"></div>
                </div>
            </div>

            <div class="scanner-modal-actions">
                <button type="button" id="btnOpenScannerUsb" class="btn-simulate-scanner scanner-open-usb" onclick="abrirLectorEnCelular()" hidden>
                    <i class="fa-solid fa-mobile-screen-button"></i> Abrir automáticamente en celular (Cable USB)
                </button>
                <a id="btnLinkEscanerMovil" href="#" target="_blank" rel="noopener" class="scanner-open-link">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Abrir en otra pestaña / Enlace manual
                </a>
            </div>

            <button type="button" id="btnEntrarCaja" class="scanner-enter-pos">
                <i class="fa-solid fa-cash-register"></i> Entrar a Caja
            </button>
        </div>
    </div>
    <div id="scannerConnectionError" class="scanner-error-overlay" aria-hidden="true">
        <section class="scanner-error-dialog" role="alertdialog" aria-modal="true" aria-labelledby="scannerErrorTitle" aria-describedby="scannerErrorMessage">
            <h2 id="scannerErrorTitle">No se pudo conectar</h2>
            <p id="scannerErrorMessage"></p>
            <button type="button" onclick="cerrarErrorConexionEscaner()">Aceptar</button>
        </section>
    </div>

    <!-- MODAL QR YAPE EN MOSTRADOR -->
    <div id="modalYapePlinPOS" class="pos-lock-overlay" style="display:none;">
        <div class="pos-qr-modal" style="max-width:380px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <h3 style="margin:0; color:#7c3aed; font-size:1.2rem; font-weight:800;">
                    <i class="fa-solid fa-mobile-screen-button"></i> Cobro con Yape
                </h3>
                <button type="button" onclick="cerrarModalYapePlin()" class="btn-close-universal"><span class="x-glyph" aria-hidden="true">&times;</span></button>
            </div>
            <p style="margin:0 0 14px; font-size:0.85rem; color:var(--pos-text-secondary);">
                Verifica el abono en la aplicación antes de registrar la venta. Esta pantalla no se conecta a una pasarela de pago.
            </p>
            <div style="background:#f8fafc; border:2px dashed #cbd5e1; border-radius:12px; padding:15px; text-align:center; margin-bottom:14px;">
                <div style="font-size:0.85rem; font-weight:700; color:#15803D;">La Caserita S.A.C.</div>
                <div style="margin:12px auto; width:160px; height:160px; background:#fff; border-radius:10px; display:flex; align-items:center; justify-content:center; box-shadow:0 4px 10px rgba(0,0,0,0.08);">
                    <img id="qrPOSBilletera" src="uploads/qr/qr_yape.svg" style="width:140px; height:140px; object-fit:contain;" alt="Imagen ilustrativa de Yape; no es un código QR de pago">
                </div>
                <p style="margin:0 0 10px; font-size:0.78rem; color:#64748b;">Imagen ilustrativa; no es un código QR escaneable.</p>
                <div style="display:flex; justify-content:center; gap:8px;">
                    <span style="background:#7c3aed; color:#fff; padding:3px 10px; border-radius:10px; font-size:0.75rem; font-weight:800;">YAPE</span>
                </div>
            </div>
            <input type="text" id="inputCodigoYapePOS" class="pos-input-field" maxlength="64" placeholder="Código de operación Yape" autocomplete="off">
            <button type="button" class="btn-cobrar-pos" onclick="confirmarVerificacionYape()" style="margin:0; font-size:0.95rem;">
                Continuar con el cobro
            </button>
        </div>
    </div>

    <!-- MODAL TICKET TÉRMICO DE VENTA SIMULADO (80MM / PDF LOCAL) -->
    <div id="modalTicketVenta" class="pos-lock-overlay" style="display:none; z-index:99999;">
        <div style="background:#fff; border-radius:16px; width:100%; max-width:440px; padding:20px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.35); max-height:92vh; display:flex; flex-direction:column;">
            <div class="ticket-no-print" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <h3 style="margin:0; font-size:1.1rem; color:#0f172a; font-weight:800;">
                    Comprobante de Venta
                </h3>
                <button type="button" onclick="cerrarTicketVenta()" class="btn-close-universal"><span class="x-glyph" aria-hidden="true">&times;</span></button>
            </div>

            <div style="overflow-y:auto; flex:1; background:#f8fafc; padding:12px; border-radius:10px;">
                <div id="ticketTermicoImprimible" style="background:#fff; padding:20px; font-family:'Courier New', Courier, monospace; font-size:12px; color:#000; line-height:1.35; border:1px solid #e2e8f0; border-radius:6px; max-width:320px; margin:0 auto; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
                    <div style="text-align:center; margin-bottom:10px;">
                        <strong style="font-size:16px; display:block;">TIENDA "LA CASERITA"</strong>
                        <div style="font-size:11px;">RUC: 20512345678</div>
                        <div style="font-size:10px;">Av. Las Flores 123 - San Juan, Lima</div>
                        <div style="font-size:10px;">Teléfono: (01) 456-7890</div>
                        <div style="margin:6px 0; border-bottom:1px dashed #000;"></div>
                        <div style="font-weight:bold; font-size:13px;" id="lblTicketTipoDoc">BOLETA DE VENTA ELECTRÓNICA</div>
                        <div style="font-weight:bold; font-size:13px;" id="lblTicketCodigo">POS-2026-0000</div>
                    </div>

                    <div style="margin-bottom:8px; font-size:11px;">
                        <div><strong>Fecha:</strong> <span id="lblTicketFecha">--</span></div>
                        <div><strong>Cajero:</strong> <span id="lblTicketCajero">--</span></div>
                        <div><strong>Caja:</strong> CAJA-01 (Mostrador)</div>
                        <div><strong>Cliente:</strong> <span id="lblTicketCliente">CLIENTE GENERAL</span></div>
                        <div><strong>DNI:</strong> <span id="lblTicketDni">00000000</span></div>
                    </div>

                    <div style="border-bottom:1px dashed #000; margin:6px 0;"></div>

                    <table style="width:100%; border-collapse:collapse; font-size:11px;">
                        <thead>
                            <tr style="border-bottom:1px solid #000; text-align:left;">
                                <th>CANT</th>
                                <th>DESCRIPCIÓN</th>
                                <th style="text-align:right;">P.U</th>
                                <th style="text-align:right;">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody id="ticketTbodyItems">
                        </tbody>
                    </table>

                    <div style="border-bottom:1px dashed #000; margin:8px 0;"></div>

                    <div style="font-size:11px; text-align:right;">
                        <div>OP. GRAVADA: <strong id="lblTicketOpGravada">S/ 0.00</strong></div>
                        <div>OP. EXONERADA: <strong id="lblTicketOpExonerada">S/ 0.00</strong></div>
                        <div id="rowTicketIvap" style="display:none;">OP. IVAP (4%): <strong id="lblTicketOpIvap">S/ 0.00</strong></div>
                        <div>I.G.V. (18%): <strong id="lblTicketIgv">S/ 0.00</strong></div>
                        <div style="font-size:14px; margin-top:4px; font-weight:bold;">TOTAL A PAGAR: <span id="lblTicketTotal">S/ 0.00</span></div>
                    </div>

                    <div style="border-bottom:1px dashed #000; margin:8px 0;"></div>

                    <div style="font-size:11px;">
                        <div><strong>FORMA DE PAGO:</strong> <span id="lblTicketMetodo">EFECTIVO</span></div>
                        <div id="rowTicketEfectivo">
                            <div>RECIBIDO: <span id="lblTicketRecibido">S/ 0.00</span></div>
                            <div>VUELTO: <span id="lblTicketVuelto">S/ 0.00</span></div>
                        </div>
                    </div>

                    <div style="border-bottom:1px dashed #000; margin:10px 0;"></div>

                    <div style="text-align:center; font-size:10px;">
                        <p style="margin:2px 0;">¡GRACIAS POR SU PREFERENCIA!</p>
                        <p style="margin:2px 0;">Conserve este comprobante para cambios o reclamos.</p>
                        <div style="margin-top:8px; letter-spacing:2px; font-size:18px;">||| | ||||| || |||| |||||</div>
                    </div>
                </div>
            </div>

            <div class="ticket-no-print" style="margin-top:14px; display:flex; gap:10px;">
                <button type="button" onclick="imprimirTicketTermico()" style="flex:1; padding:12px; background:#15803D; color:#fff; border:none; border-radius:10px; font-weight:800; cursor:pointer; font-size:0.95rem; display:flex; align-items:center; justify-content:center; gap:8px;">
                    <i class="fa-solid fa-print"></i> IMPRIMIR
                </button>
                <button type="button" onclick="descargarTicketPDF()" style="flex:1; padding:12px; background:#ff7f00; color:#fff; border:none; border-radius:10px; font-weight:800; cursor:pointer; font-size:0.95rem; display:flex; align-items:center; justify-content:center; gap:8px;">
                    <i class="fa-solid fa-file-pdf"></i> DESCARGAR PDF
                </button>
            </div>
            <button type="button" class="ticket-no-print" onclick="cerrarTicketVenta()" style="margin-top:8px; padding:10px; background:#f1f5f9; color:#475569; border:none; border-radius:10px; font-weight:700; cursor:pointer; font-size:0.9rem;">
                Nueva Venta
            </button>
        </div>
    </div>

    <!-- Estilos de Impresión Térmica Directa -->
    <script src="Scripts/Vistas/Cajero/caja_punto_venta.js?v=99"></script>
<?php if (!$isAjax && $isAdminPOS): ?>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php if (!$isAjax): ?>
</body>
</html>
<?php endif; ?>
