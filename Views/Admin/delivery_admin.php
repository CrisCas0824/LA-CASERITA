<?php
require_once 'Core/ajaxHelper.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
$flash_success = $_SESSION['flash_success'] ?? null;
$flash_error = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$envios = $envios ?? [];
$repartidores = $repartidores ?? [];
$filtroActual = $_GET['estado'] ?? 'todos';

$estadosFiltroDeliv = ['Pendiente', 'En Preparacion', 'En Ruta', 'Entregado', 'Fallido', 'Cancelado'];
$estadoSelectActual = 'todos';
if (in_array($filtroActual, $estadosFiltroDeliv, true)) {
    $estadoSelectActual = $filtroActual;
} elseif ($filtroActual === 'En Preparación') {
    $estadoSelectActual = 'En Preparacion';
}

// Cálculo de métricas
$totalEnvios = count($envios);
$deliveryCount = 0;
$sinRepartidorCount = 0;
$recojoCount = 0;
$pendientesCount = 0;
$enPrepCount = 0;
// RONDA 42 (QA-186): pedidos listos para envio.
$listosCount = 0;
$enRutaCount = 0;
$entregadosCount = 0;
$totalPorCobrar = 0.00;

foreach ($envios as $env) {
    $est = $env['estado_delivery'] ?? 'Pendiente';
    $isRec = ($env['tipo_entrega_norm'] ?? '') === 'recojo';
    $metodoPago = mb_strtolower((string)($env['metodo_pago'] ?? ''));
    $esContraEntrega = strpos($metodoPago, 'efectivo') !== false
        || strpos($metodoPago, 'contraentrega') !== false
        || strpos($metodoPago, 'contra entrega') !== false;
    
    if ($isRec) {
        $recojoCount++;
    } else {
        $deliveryCount++;
        $sinRep = (empty($env['id_repartidor']) || $env['id_repartidor'] == 0 || empty($env['repartidor_nombre']));
        if ($sinRep && $est !== 'Entregado' && $est !== 'Fallido' && $est !== 'Cancelado') {
            $sinRepartidorCount++;
        }
    }

    if ($est === 'Pendiente') {
        $pendientesCount++;
    } elseif ($est === 'En Preparacion' || $est === 'En Preparación') {
        $enPrepCount++;
    } elseif ($est === 'Listo para Envio') {
        $listosCount++;
    } elseif ($est === 'En Ruta') {
        $enRutaCount++;
    } elseif ($est === 'Entregado') {
        $entregadosCount++;
    }

    if (!$isRec && $esContraEntrega && empty($env['cobrado_por_repartidor']) && $est !== 'Fallido' && $est !== 'Cancelado') {
        $totalPorCobrar += (float)($env['pedido_total'] ?? 0);
    }
}
?>
<?php if (!AjaxHelper::isAjax()): ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logística & Despacho Delivery — ERP La Caserita</title>
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="stylesheet" href="Styles/global.css?v=90">
    <link rel="stylesheet" href="Styles/styles-home.css?v=90">
    <link rel="stylesheet" href="Styles/styles-users-admin.css?v=90">
    <link rel="stylesheet" href="Styles/admin-spa.css?v=90">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK" crossorigin="anonymous"></script>
    <script src="Scripts/admin-spa.js?v=90" defer></script>
    <script src="Scripts/pagination.js?v=90"></script>
<link rel="stylesheet" href="Styles/Vistas/Admin/delivery_admin.css?v=90">
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button type="button" class="admin-hamburger-btn hide-on-desktop" id="openAdminSidebar" aria-label="Abrir Menú">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                    </button>
                    <div class="admin-topbar-brand">
                        <span class="brand-title">Logística y despacho</span>
                    </div>
                </div>
                <div class="admin-topbar-actions">
                    <?php include __DIR__ . '/partials/admin_topbar_actions.php'; ?>
                </div>
            </header>

            <div id="admin-container">
<?php endif; ?>

<!-- NOTIFICACIÓN TOAST SUPERIOR (IMAGEN 4) -->
<div id="deliveryTopToast" class="top-toast <?= ($flash_success || $flash_error) ? 'show' : ''; ?>">
    <div class="top-toast-icon" style="background: <?= $flash_error ? '#dc2626' : '#15803d'; ?>;">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
            <?= $flash_error ? '<line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line>' : '<polyline points="20 6 9 17 4 12"></polyline>'; ?>
        </svg>
    </div>
    <div class="top-toast-body">
        <strong><?= $flash_error ? 'Error' : 'Éxito' ?></strong>
        <span><?= htmlspecialchars($flash_error ?: ($flash_success ?: 'Operación completada con éxito.')); ?></span>
    </div>
    <button type="button" class="top-toast-close" id="deliveryToastClose" aria-label="Cerrar">&times;</button>
    <div class="top-toast-progress" style="background: <?= $flash_error ? '#dc2626' : '#15803d'; ?>;"></div>
</div>

<!-- QA-38: datos del servidor para delivery_admin.js (sin JS inline). -->
<div id="delivConfigData" hidden data-envios='<?= htmlspecialchars(json_encode($envios, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8'); ?>' data-filtro="<?= htmlspecialchars($filtroActual ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
<!-- Modal Confirmación Reutilizable (Imagen 3 / Ventas) -->
<div class="deliv-modal-overlay" id="delivConfirmModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.60); z-index: 999999; backdrop-filter: blur(3px); align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 18px; width: min(440px, 94vw); padding: 28px 24px; text-align: center; box-shadow: 0 24px 60px rgba(0,0,0,0.25); margin: auto; position: relative;">

        <div id="delivConfirmIconBox" style="width: 56px; height: 56px; border-radius: 50%; background: #dcfce7; color: #15803d; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
        </div>
        <h3 id="delivConfirmModalTitulo" style="margin: 0 0 8px; font-size: 1.2rem; font-weight: 800; color: #0f172a;">¿Confirmar acción?</h3>
        <p id="delivConfirmModalMsg" style="margin: 0 0 22px; font-size: 0.90rem; color: #64748b; line-height: 1.5;">
            Mensaje de confirmación.
        </p>
        <div style="display: flex; gap: 12px; justify-content: center;">
            <!-- QA-208 (regla QA-82): el modal lleva boton Cancelar y NO lleva X. -->
            <button type="button" class="modal-confirm-cancel" onclick="window.cerrarDelivConfirmacion(true)">
                Cancelar
            </button>
            <button type="button" id="btnDelivConfirmarProceder" style="padding: 10px 22px; border-radius: 8px; border: none; background: #15803d; color: #ffffff; font-weight: 700; font-size: 0.88rem; cursor: pointer; box-shadow: 0 2px 8px rgba(21,128,61,0.25);">
                Sí, Confirmar
            </button>
        </div>
    </div>
</div>

<main class="main-content container-admin admin-fullwidth" style="padding-top: 25px; padding-bottom: 50px;">

    <!-- TARJETAS CUADRADAS COMPACTAS (IMAGEN 2) -->
    <div class="deliv-stats-grid">
        <!-- RONDA 78: solo quedan 3 tarjetas. Las 7 de estado y tipo
             (Delivery, Pendientes, En Preparacion, Listos para Envio,
             En Ruta, Recojo en Tienda, Entregados) se quitaron porque
             los desplegables "Todos los Estados" y "Todos los Tipos"
             ya filtran por eso. Quedan TOTAL PEDIDOS, SIN REPARTIDOR
             (no esta en ningun desplegable) y TOTAL POR COBRAR. -->
        <div class="deliv-stat-card <?= $filtroActual === 'todos' ? 'active-card' : ''; ?>" id="cardDelivTodos" onclick="window.filtrarEstadoDeliv('todos')">
            <span class="deliv-stat-title">TOTAL PEDIDOS</span>
            <span class="deliv-stat-number" id="lblTotalEnvios"><?= $totalEnvios; ?></span>
        </div>
        <div class="deliv-stat-card <?= $filtroActual === 'sin_repartidor' ? 'active-card' : ''; ?>" id="cardDelivSinRepartidor" onclick="window.filtrarEstadoDeliv('sin_repartidor')">
            <span class="deliv-stat-title">SIN REPARTIDOR</span>
            <span class="deliv-stat-number" id="lblSinRepartidorCount"><?= $sinRepartidorCount; ?></span>
        </div>
        <div class="deliv-stat-card <?= $filtroActual === 'por_cobrar' ? 'active-card' : ''; ?>" id="cardDelivCobrar" onclick="window.filtrarEstadoDeliv('por_cobrar')">
            <span class="deliv-stat-title">TOTAL POR COBRAR</span>
            <span class="deliv-stat-number" id="lblTotalPorCobrar" style="font-size: 1.15rem;"><?= 'S/ ' . number_format($totalPorCobrar, 2); ?></span>
        </div>
    </div>

    <!-- PANEL PRINCIPAL CON TABLA -->
    <div class="deliv-card-panel">
        <div class="deliv-card-header">
            <div class="deliv-card-title">Despachos y Entregas</div>
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <select id="filtroEstadoDelivSelect" class="deliv-search-input deliv-filter-select" onchange="window.filtrarEstadoDeliv(this.value)" aria-label="Filtrar por estado del despacho">
                    <option value="todos" <?= $estadoSelectActual === 'todos' ? 'selected' : ''; ?>>Todos los Estados</option>
                    <option value="Pendiente" <?= $estadoSelectActual === 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="En Preparacion" <?= $estadoSelectActual === 'En Preparacion' ? 'selected' : ''; ?>>En Preparación</option>
                    <option value="Listo para Envio" <?= $estadoSelectActual === 'Listo para Envio' ? 'selected' : ''; ?>>Listo para envío</option>
                    <option value="En Ruta" <?= $estadoSelectActual === 'En Ruta' ? 'selected' : ''; ?>>En Ruta</option>
                    <option value="Entregado" <?= $estadoSelectActual === 'Entregado' ? 'selected' : ''; ?>>Entregado</option>
                    <option value="Fallido" <?= $estadoSelectActual === 'Fallido' ? 'selected' : ''; ?>>Fallido</option>
                    <option value="Cancelado" <?= $estadoSelectActual === 'Cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                </select>
                <select id="filtroTipoSelect" class="deliv-search-input" style="min-width: 170px; padding: 9px 12px; cursor: pointer;" onchange="window.filtrarDeliveryEnVivo()">
                    <option value="todos">Todos los Tipos</option>
                    <option value="delivery">Solo Delivery</option>
                    <option value="recojo">Solo Recojo en Tienda</option>
                </select>
                <input type="text" id="busquedaDelivInput" class="deliv-search-input" placeholder="Buscar por pedido, cliente o dirección..." oninput="window.filtrarDeliveryEnVivo()">
                <button type="button" class="btn-limpiar-filtros" onclick="window.limpiarFiltrosDeliv()" title="Restablecer filtros">
                    Limpiar
                </button>
            </div>
        </div>

        <div class="deliv-table-scroll">
            <table class="deliv-table">
                <thead>
                    <tr>
                        <th>PEDIDO</th>
                        <th>DESTINATARIO / CELULAR</th>
                        <th>DIRECCIÓN DE ENTREGA</th>
                        <th style="text-align: right;">TOTAL A COBRAR</th>
                        <th>REPARTIDOR ASIGNADO</th>
                        <th style="text-align: center;">TIEMPO</th>
                        <th style="text-align: center;">ESTADO DESPACHO</th>
                        <th style="width: 48px; text-align: center;"></th>
                    </tr>
                </thead>
                <tbody id="tbodyDeliv">
                    <!-- Filas renderizadas por JS con paginación de 5 en 5 -->
                </tbody>
            </table>
        </div>

        <!-- Paginación estilo Imagen 3 (< 1 2 3 ... >) -->
        <div class="pg-footer" id="paginacionDelivBar"></div>
    </div>

</main>

<!-- Modal Asignar Repartidor -->
<div id="modalAsignar" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999; justify-content: center; align-items: center; padding: 20px;">
    <div style="background: #ffffff; border-radius: 16px; width: 100%; max-width: 440px; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
            <h3 style="margin: 0; font-size: 1.2rem; font-weight: 800; color: #0f172a;">Asignar Repartidor al Envío</h3>
            <button type="button" class="btn-close-universal" onclick="window.cerrarModalAsignar()" aria-label="Cerrar modal"><span class="x-glyph" aria-hidden="true">&times;</span></button>
        </div>
        <p style="margin: 0 0 16px; font-size: 0.85rem; color: #64748b;">Seleccione el conductor o motorizado responsable del despacho.</p>
        <form id="formAsignarRepartidor" action="index.php?action=asignar_repartidor" method="POST" onsubmit="window.enviarAsignarAjax(event)">
            <?= Csrf::field() ?>
            <input type="hidden" name="id_envio" id="idEnvioAsignar">
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 6px; text-transform: uppercase;">Repartidores Disponibles</label>
                <select name="id_repartidor" id="selectRepartidor" required style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.90rem; box-sizing: border-box; outline: none; background: #fff;">
                    <option value="">-- Seleccionar Repartidor --</option>
                    <?php foreach ($repartidores as $rep): ?>
                        <option value="<?= $rep['id_usuario']; ?>" data-nombre="<?= htmlspecialchars($rep['nombre']); ?>" data-apellido="<?= htmlspecialchars($rep['apellido'] ?? ''); ?>" data-telefono="<?= htmlspecialchars($rep['telefono'] ?? ''); ?>">
                            <?= htmlspecialchars($rep['nombre'] . ' ' . $rep['apellido']); ?> (<?= htmlspecialchars($rep['telefono'] ?? 'Sin tel.'); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="submit" id="btnSubmitAsignar" style="padding: 9px 20px; background: #15803d; color: #ffffff; border: none; border-radius: 8px; font-weight: 800; cursor: pointer;">Guardar Asignación</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Actualizar Estado Delivery & Recojo -->
<div id="modalEstado" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999; justify-content: center; align-items: center; padding: 20px;">
    <div style="background: #ffffff; border-radius: 16px; width: 100%; max-width: 460px; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
            <h3 id="delivModalEstadoTitulo" style="margin: 0; font-size: 1.2rem; font-weight: 800; color: #0f172a;">Actualizar Estado</h3>
            <button type="button" class="btn-close-universal" onclick="window.cerrarModalEstado()" aria-label="Cerrar modal"><span class="x-glyph" aria-hidden="true">&times;</span></button>
        </div>
        <p id="delivModalEstadoSubtitulo" style="margin: 0 0 16px; font-size: 0.85rem; color: #64748b;">Actualice el estado logístico del pedido.</p>
        <form id="formActualizarEstado" action="index.php?action=actualizar_estado_delivery" method="POST" onsubmit="window.enviarEstadoAjax(event)">
            <?= Csrf::field() ?>
            <input type="hidden" name="id_envio" id="idEnvioEstado">
            <input type="hidden" name="id_pedido" id="idPedidoEstado">
            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 6px; text-transform: uppercase;">Nuevo Estado</label>
                <select name="nuevo_estado" id="selectNuevoEstado" required onchange="window.actualizarCampoCancelacionDeliv()" style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.90rem; box-sizing: border-box; outline: none; background: #fff;">
                    <option value="Pendiente">Pendiente</option>
                    <option value="En Preparacion">En Preparación</option>
                    <option value="En Ruta">En Ruta</option>
                    <option value="Listo para Recojo">Listo para Recojo</option>
                    <option value="Entregado">Entregado</option>
                    <option value="Fallido">Fallido / No entregado</option>
                </select>
            </div>

            <div style="margin-bottom: 14px;">
                <label class="deliv-note-label">Nota del cliente / sugerencias</label>
                <div id="delivNotaCliente" class="deliv-customer-note">Sin nota del cliente.</div>
            </div>

            <div id="delivCancelWrap" class="deliv-cancel-wrap">
                <label class="deliv-cancel-label" for="txtNotasEstado">Detalle de cancelación</label>
                <textarea name="notas" id="txtNotasEstado" rows="2" placeholder="Describe el motivo de la cancelación" class="deliv-cancel-textarea" disabled></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="submit" id="btnSubmitEstado" style="padding: 9px 20px; background: #15803d; color: #ffffff; border: none; border-radius: 8px; font-weight: 800; cursor: pointer;">Guardar Estado</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Boleta / Comprobante del Pedido (Logística y Despacho) -->
<div id="modalDetalleDeliv" class="deliv-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.60); z-index: 99999; backdrop-filter: blur(3px); align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 18px; width: min(440px, 95vw); max-height: 94vh; display: flex; flex-direction: column; box-shadow: 0 28px 80px rgba(15, 23, 42, 0.28); overflow: hidden; margin: auto;">
        <div class="deliv-ticket-no-print" style="padding: 14px 18px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between;">
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#15803d" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                Comprobante de Venta
            </h3>
            <button type="button" class="btn-close-universal" onclick="window.cerrarModalDetalleDeliv()" aria-label="Cerrar modal"><span class="x-glyph" aria-hidden="true">&times;</span></button>
        </div>

        <div style="padding: 12px; background: #f8fafc; overflow-y: auto; flex: 1;">
            <div id="delivTicketImprimible" style="background: #ffffff; padding: 18px 16px; font-family: 'Courier New', Courier, monospace; font-size: 11.5px; color: #000; line-height: 1.35; border: 1px solid #e2e8f0; border-radius: 8px; width: 100%; max-width: 330px; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,0.06); box-sizing: border-box;">
                <div style="text-align: center; margin-bottom: 8px;">
                    <strong style="font-size: 15px; display: block; font-weight: 900; letter-spacing: 0.5px;">TIENDA "LA CASERITA"</strong>
                    <div style="font-size: 11px; font-weight: 700; margin-top: 2px;">R.U.C. 20512345678</div>
                    <div style="font-size: 10px; color: #333; margin-top: 1px;">Av. Las Flores 123 - San Juan, Lima</div>
                    <div style="font-size: 10px; color: #333;">Teléfono: (01) 456-7890</div>
                    <div style="margin: 6px 0; border-bottom: 1px dashed #000;"></div>
                    <div style="font-weight: 800; font-size: 12.5px;">BOLETA DE VENTA ELECTRÓNICA</div>
                    <div style="font-weight: 900; font-size: 13.5px; margin-top: 1px;" id="lblDelivTicketCodigo">B001-000000</div>
                    <div style="font-size: 10px; color: #555;" id="lblDelivTicketNumInt">PED-00000</div>
                </div>

                <div style="margin-bottom: 8px; font-size: 10.5px; line-height: 1.4;">
                    <div><strong>Fecha:</strong> <span id="lblDelivTicketFecha">--</span></div>
                    <div><strong>Cliente:</strong> <span id="lblDelivTicketCliente">CLIENTE GENERAL</span></div>
                    <div id="rowDelivTicketCorreo" style="display: none; word-break: break-all;"><strong>Correo:</strong> <span id="lblDelivTicketCorreo">--</span></div>
                    <div><strong>Entrega:</strong> <span id="lblDelivTicketEntrega">Recojo en tienda</span></div>
                    <div id="rowDelivTicketDireccion" style="display: none; word-break: break-word;"><strong>Dirección:</strong> <span id="lblDelivTicketDireccion">--</span></div>
                    <div><strong>Forma Pago:</strong> <span id="lblDelivTicketMetodo">EFECTIVO</span></div>
                    <div><strong>Estado:</strong> <span id="lblDelivTicketEstado">PENDIENTE</span></div>
                    <!-- RONDA 86: repartidor asignado (solo delivery). -->
                    <div id="rowDelivTicketRepartidor" style="display: none;"><strong>Repartidor:</strong> <span id="lblDelivTicketRepartidor">--</span></div>
                </div>

                <div style="border-bottom: 1px dashed #000; margin: 6px 0;"></div>

                <table style="width: 100%; border-collapse: collapse; font-size: 10.5px;">
                    <thead>
                        <tr style="border-bottom: 1px solid #000; text-align: left;">
                            <th style="padding-bottom: 3px; width: 34px;">CANT</th>
                            <th style="padding-bottom: 3px;">DESCRIPCIÓN</th>
                            <th style="padding-bottom: 3px; text-align: right; width: 50px;">P.U</th>
                            <th style="padding-bottom: 3px; text-align: right; width: 55px;">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody id="delivTicketTbodyItems"></tbody>
                </table>

                <div style="border-bottom: 1px dashed #000; margin: 8px 0;"></div>

                <div style="font-size: 11px; text-align: right; line-height: 1.45;">
                    <div>OP. GRAVADA: <strong id="lblDelivTicketOpGravada">S/ 0.00</strong></div>
                    <div>OP. EXONERADA: <strong id="lblDelivTicketOpExonerada">S/ 0.00</strong></div>
                    <div>I.G.V. (18%): <strong id="lblDelivTicketIgv">S/ 0.00</strong></div>
                    <div id="rowDelivTicketDelivery" style="display: none;">DELIVERY: <strong id="lblDelivTicketDelivery">S/ 0.00</strong></div>
                    <div style="font-size: 13.5px; margin-top: 4px; font-weight: 900; border-top: 1px dashed #000; padding-top: 3px;">TOTAL A PAGAR: <span id="lblDelivTicketTotal">S/ 0.00</span></div>
                </div>

                <div id="rowDelivTicketEfectivo" style="display: none; font-size: 10.5px; margin-top: 6px; border-top: 1px dashed #000; padding-top: 4px; text-align: right;">
                    <div>RECIBIDO: <span id="lblDelivTicketRecibido">S/ 0.00</span></div>
                    <div>VUELTO: <span id="lblDelivTicketVuelto">S/ 0.00</span></div>
                </div>

                <div id="rowDelivTicketObs" style="display: none; font-size: 10px; margin-top: 6px; border-top: 1px dashed #000; padding-top: 4px; color: #475569;">
                    <strong>Observación:</strong> <span id="lblDelivTicketObs">--</span>
                </div>

                <div style="border-bottom: 1px dashed #000; margin: 10px 0;"></div>

                <div style="text-align: center; font-size: 10px; line-height: 1.35;">
                    <p style="margin: 2px 0; font-weight: 700;">¡GRACIAS POR SU PREFERENCIA!</p>
                    <p style="margin: 2px 0; font-size: 9px; color: #444;">Representación impresa de la Boleta de Venta Electrónica.</p>
                    <p style="margin: 2px 0; font-size: 8.5px; color: #666;">Conserve este comprobante para cualquier reclamo.</p>
                    <div style="margin-top: 7px; letter-spacing: 2px; font-size: 16px; font-family: monospace;">||| | ||||| || |||| |||||</div>
                    <div style="font-size: 8.5px; color: #777; margin-top: 2px;">Aut. SUNAT - La Caserita</div>
                </div>
            </div>
        </div>

        <div class="deliv-ticket-no-print" style="padding: 12px 18px; border-top: 1px solid #f1f5f9; background: #fafbfc; display: flex; flex-direction: column; gap: 8px;">
            <div style="display: flex; gap: 10px;">
                <button type="button" id="btnDelivTicketImprimir" style="flex: 1; padding: 11px; background: #15803d; color: #fff; border: none; border-radius: 8px; font-weight: 800; cursor: pointer; font-size: 0.90rem; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 2px 6px rgba(21,128,61,0.25);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                    IMPRIMIR
                </button>
                <button type="button" id="btnDelivTicketDescargarPdf" style="flex: 1; padding: 11px; background: #15803d; color: #fff; border: none; border-radius: 8px; font-weight: 800; cursor: pointer; font-size: 0.90rem; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 2px 6px rgba(21,128,61,0.25);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                    DESCARGAR PDF
                </button>
            </div>
        </div>
    </div>
</div>

<script src="Scripts/Vistas/Admin/delivery_admin.js?v=91"></script>
<script src="Scripts/seguimiento-pedido.js?v=90"></script>

<?php if (!AjaxHelper::isAjax()): ?>
            </div>
        </div>
    </div>
</body>
</html>
<?php endif; ?>
