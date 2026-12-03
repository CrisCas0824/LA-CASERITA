<?php
require_once 'Core/ajaxHelper.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
$flash_success = $_SESSION['flash_success'] ?? ($_SESSION['success'] ?? ($_GET['success'] ?? null));
$flash_error   = $_SESSION['flash_error']   ?? ($_SESSION['error']   ?? ($_GET['error']   ?? null));
unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['success'], $_SESSION['error']);

$proveedores  = $proveedores ?? [];
$productos    = $productos ?? [];
$historial    = $historial ?? ($reposiciones ?? []);
$categorias   = $categorias ?? [];
$cajaAbierta  = $cajaAbierta ?? (!empty($sesionCajaActiva));
$saldoCaja    = $saldoCaja ?? 0.0;
$stats        = $stats ?? ($estadisticas ?? [
    'total_proveedores' => count($proveedores),
    'activos'           => 0,
    'inactivos'         => 0,
    'total_compras'     => count($historial),
    // Ronda 4 (QA-64): el controlador devuelve 'monto_total_compras'
    // (obtenerEstadisticasProveedores); 'monto_comprado' se conserva como
    // respaldo por si llega un $estadisticas antiguo.
    'monto_total_compras' => 0.00,
    'monto_comprado'    => 0.00
]);
?>
<?php if (!AjaxHelper::isAjax()): ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Proveedores & Compras - ERP La Caserita</title>
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="stylesheet" href="Styles/global.css?v=90">
    <link rel="stylesheet" href="Styles/styles-home.css?v=90">
    <link rel="stylesheet" href="Styles/styles-users-admin.css?v=90">
    <link rel="stylesheet" href="Styles/admin-spa.css?v=90">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK" crossorigin="anonymous"></script>
    <script src="Scripts/admin-spa.js?v=90" defer></script>
    <script src="Scripts/pagination.js?v=90"></script>
    <!-- Lector remoto desde el celular vinculado -->
    <script src="Scripts/scanner-camara.js?v=90"></script>
<link rel="stylesheet" href="Styles/Vistas/Admin/proveedores_admin.css?v=90">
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
                        <span class="brand-title">Proveedores</span>
                    </div>
                </div>
                <div class="admin-topbar-actions">
                    <?php include __DIR__ . '/partials/admin_topbar_actions.php'; ?>
                </div>
            </header>

            <div id="admin-container">
<?php endif; ?>



<main class="proveedores-view-wrapper">
    <?php if ($flash_success || $flash_error): 
        $esError = !empty($flash_error);
        $msgFlash = $flash_error ?: $flash_success;
    ?>
        <!-- QA-19/QA-38: datos flash para Scripts/flash-toast.js (sin JS inline). -->
        <div id="flashToastData" hidden data-tipo="<?= $esError ? 'error' : 'success'; ?>" data-mensaje="<?= htmlspecialchars($msgFlash, ENT_QUOTES, 'UTF-8'); ?>"></div>
        <script src="Scripts/flash-toast.js?v=90"></script>
    <?php endif; ?>

    <!-- TARJETAS CUADRADAS COMPACTAS -->
    <div class="prov-stats-grid-square">
        <div class="prov-stat-card-square active-stat" id="cardTotal" onclick="filtrarPorEstado('todos')">
            <span class="prov-stat-title">TOTAL PROVEEDORES</span>
            <span class="prov-stat-number"><?= (int)($stats['total_proveedores'] ?? count($proveedores)) ?></span>
        </div>
        <div class="prov-stat-card-square" id="cardActivos" onclick="filtrarPorEstado('activos')">
            <span class="prov-stat-title">PROVEEDORES ACTIVOS</span>
            <span class="prov-stat-number"><?= (int)($stats['activos'] ?? 0) ?></span>
        </div>
        <div class="prov-stat-card-square" id="cardInactivos" onclick="filtrarPorEstado('inactivos')">
            <span class="prov-stat-title">PROVEEDORES INACTIVOS</span>
            <span class="prov-stat-number"><?= (int)($stats['inactivos'] ?? 0) ?></span>
        </div>
        <div class="prov-stat-card-square" onclick="window.location.href='index.php?action=compras_admin'">
            <span class="prov-stat-title">HISTORIAL DE COMPRAS</span>
            <span class="prov-stat-number"><?= (int)($stats['total_compras'] ?? count($historial)) ?></span>
        </div>
        <div class="prov-stat-card-square" onclick="window.location.href='index.php?action=compras_admin'">
            <span class="prov-stat-title">MONTO TOTAL COMPRADO</span>
            <span class="prov-stat-number" style="font-size: 1.15rem; color:#15803d;">S/ <?= number_format((float)($stats['monto_total_compras'] ?? ($stats['monto_comprado'] ?? 0)), 2) ?></span>
        </div>
    </div>

    <!-- SECCIÓN DIRECTORIO PROVEEDORES -->
    <div id="seccionProveedores" class="prov-main-card">
        <div class="prov-card-header">
            <div class="prov-header-top">
                <div class="prov-title-wrap">
                    <span class="prov-title-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17h4V5H2v12h3"/><path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>
                    </span>
                    <div>
                        <div class="prov-card-title">Listado de Proveedores Registrados</div>
                        <div class="prov-card-sub">Administra tus proveedores y consulta su historial de compras</div>
                    </div>
                </div>
                <div class="prov-header-actions">
                    <button type="button" onclick="abrirModalProveedor()" class="prov-btn prov-btn-primary">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Nuevo Proveedor</span>
                    </button>
                    <a href="index.php?action=compras_admin" class="prov-btn prov-btn-outline">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                        <span>Compras</span>
                    </a>
                </div>
            </div>
            <div class="prov-controls">
                <div class="prov-search-wrapper">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="busquedaProveedores" class="prov-search-input" placeholder="Buscar por RUC, Empresa, Contacto..." oninput="filtrarProveedoresEnVivo()">
                </div>
                <select id="filtroEstadoSelect" class="prov-filter-select" onchange="filtrarPorEstado(this.value)">
                    <option value="todos">Todos los Estados</option>
                    <option value="activos">Solo Activos</option>
                    <option value="inactivos">Solo Inactivos</option>
                </select>
            </div>
        </div>

        <div class="prov-table-container">
            <table class="prov-table" id="tablaProveedores">
                <thead>
                    <tr>
                        <th style="width: 120px; white-space: nowrap;">RUC / DOC</th>
                        <th style="min-width: 180px;">EMPRESA / RAZÓN SOCIAL</th>
                        <th style="min-width: 130px;">CONTACTO</th>
                        <th style="width: 110px; white-space: nowrap;">TELÉFONO</th>
                        <th style="min-width: 140px;">CORREO</th>
                        <th style="width: 90px; white-space: nowrap;">ESTADO</th>
                        <th style="width: 70px; text-align: center; white-space: nowrap;">COMPRAS</th>
                        <th style="width: 90px; text-align: right; white-space: nowrap;">MONTO</th>
                        <th style="width: 48px; text-align: center;"></th>
                    </tr>
                </thead>
                <tbody id="tbodyProveedores">
                    <!-- JS renders 5 rows per page -->
                </tbody>
            </table>
        </div>

        <!-- Barra Paginación unificada -->
        <div class="pg-footer" id="paginacionProveedores"></div>
    </div>

    <!-- SECCIÓN HISTORIAL DE COMPRAS -->
    <div id="seccionHistorial" class="prov-main-card" style="display: none;">
        <div class="prov-card-header">
            <div class="prov-card-title">Historial Detallado de Compras Realizadas</div>
            <div class="prov-controls">
                <div class="prov-search-wrapper">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="busquedaHistorial" class="prov-search-input" placeholder="Buscar por comprobante, proveedor..." oninput="filtrarHistorialEnVivo()">
                </div>
            </div>
        </div>

        <div class="prov-table-container">
            <table class="prov-table" id="tablaHistorial">
                <thead>
                    <tr>
                        <th>FECHA / HORA</th>
                        <th>COMPROBANTE</th>
                        <th>PROVEEDOR</th>
                        <th>TOTAL COMPRA</th>
                        <th>ESTADO</th>
                        <th>REGISTRADO POR</th>
                    </tr>
                </thead>
                <tbody id="tbodyHistorial">
                    <!-- JS renders 5 rows per page -->
                </tbody>
            </table>
        </div>

        <!-- Barra Paginación unificada -->
        <div class="pg-footer" id="paginacionHistorial"></div>
    </div>
</main>

<!-- MODAL: NUEVO / EDITAR PROVEEDOR -->
<div class="prov-modal-overlay" id="modalProveedor">
    <div class="prov-modal-card">
        <div class="prov-modal-header">
            <h2 id="modalProvTitle">Nuevo Proveedor</h2>
            <button type="button" class="prov-modal-close" onclick="cerrarModal('modalProveedor')"><span class="x-glyph" aria-hidden="true">&times;</span></button>
        </div>
        <form action="index.php?action=guardar_proveedor" method="POST" id="formProveedor">
            <?= Csrf::field() ?>
            <input type="hidden" name="id_proveedor" id="prov_id" value="">
            <div class="prov-modal-body">
                <div class="prov-form-grid">
                    <div>
                        <label class="prov-label required">RUC / Documento</label>
                        <input type="text" name="ruc" id="prov_ruc" class="prov-input" placeholder="Ej: 20601234567" required maxlength="20">
                    </div>
                    <div>
                        <label class="prov-label required">Razón Social / Empresa</label>
                        <input type="text" name="razon_social" id="prov_razon" class="prov-input" placeholder="Ej: Distribuidora Alimentos S.A.C." required>
                    </div>
                    <div>
                        <label class="prov-label">Persona de Contacto</label>
                        <input type="text" name="contacto_nombre" id="prov_contacto" class="prov-input" placeholder="Ej: Lic. Carlos Pérez">
                    </div>
                    <div>
                        <label class="prov-label">Teléfono / Celular</label>
                        <input type="text" name="telefono" id="prov_telefono" class="prov-input" placeholder="Ej: 987654321">
                    </div>
                    <div class="prov-col-full">
                        <label class="prov-label">Correo Electrónico</label>
                        <input type="email" name="correo" id="prov_correo" class="prov-input" placeholder="contacto@empresa.com">
                    </div>
                    <div class="prov-col-full">
                        <label class="prov-label">Dirección Fiscal</label>
                        <input type="text" name="direccion" id="prov_direccion" class="prov-input" placeholder="Av. Los Laureles 450, Lima">
                    </div>
                </div>
            </div>
            <div class="prov-modal-footer">
                <button type="submit" class="btn btn-primary" id="btnGuardarProv" style="background:#15803D; color:#fff; padding:9px 20px; border-radius:8px; border:none; font-weight:700; cursor:pointer;">Guardar Proveedor</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: REGISTRAR COMPRA / REPOSICIÓN (Con scroll fluido y actualización de precio de venta) -->
<div class="prov-modal-overlay" id="modalCompra">
    <div class="prov-modal-card" style="max-width: 720px;">
        <div class="prov-modal-header">
            <h2>Registrar Compra / Reposición</h2>
            <button type="button" class="prov-modal-close" onclick="cerrarModal('modalCompra')"><span class="x-glyph" aria-hidden="true">&times;</span></button>
        </div>
        <form action="index.php?action=guardar_compra" method="POST" id="formCompra">
            <?= Csrf::field() ?>
            <div class="prov-modal-body">
                <div>
                    <label class="prov-label">Tipo de Ingreso</label>
                    <div class="type-toggle-bar">
                        <button type="button" class="type-toggle-btn active" id="btnTipoExistente" onclick="cambiarTipoIngreso('existente')">
                            Producto del Catálogo (Reposición)
                        </button>
                        <button type="button" class="type-toggle-btn" id="btnTipoNuevo" onclick="cambiarTipoIngreso('nuevo')">
                            Nuevo Producto (Crear & Comprar)
                        </button>
                    </div>
                    <input type="hidden" name="tipo_ingreso" id="tipoIngresoInput" value="existente">
                </div>

                <div class="prov-form-grid">
                    <div class="prov-col-full">
                        <label class="prov-label required">Proveedor</label>
                        <select name="id_proveedor" id="compra_proveedor" class="prov-select" required>
                            <option value="">-- Seleccionar Proveedor --</option>
                            <?php foreach ($proveedores as $prov): ?>
                                <option value="<?= htmlspecialchars($prov['id_proveedor']) ?>">
                                    <?= htmlspecialchars($prov['razon_social']) ?> (RUC: <?= htmlspecialchars($prov['ruc']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Buscador con SKU visible en vivo en todas las búsquedas -->
                    <div class="prov-col-full" id="boxProductoExistente">
                        <label class="prov-label required">Producto a Reponer (Buscar por Nombre, SKU o Código de Barras)</label>
                        <div class="prod-search-wrapper" style="position: relative; width: 100%;">
                            <input type="text" id="buscadorProductoCompra" class="prov-input" style="padding-right: 42px;" placeholder="Escribe el nombre, SKU o escanea el código..." autocomplete="off" oninput="buscarProductoEnModal(this.value)" onfocus="buscarProductoEnModal(this.value)">
                            <button type="button" onclick="abrirCamScannerCompraProveedor()" class="btn-inline-input-scanner" title="Usar celular vinculado para escanear" aria-label="Escanear con celular vinculado">
                                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 7V5a2 2 0 0 1 2-2h2"></path>
                                    <path d="M17 3h2a2 2 0 0 1 2 2v2"></path>
                                    <path d="M21 17v2a2 2 0 0 1-2 2h-2"></path>
                                    <path d="M7 21H5a2 2 0 0 1-2-2v-2"></path>
                                    <line x1="7" y1="8" x2="7" y2="16"></line>
                                    <line x1="12" y1="8" x2="12" y2="16"></line>
                                    <line x1="17" y1="8" x2="17" y2="16"></line>
                                </svg>
                            </button>
                            <input type="hidden" name="id_producto" id="compra_id_producto" value="">
                            <div class="prod-dropdown" id="dropdownProductosCompra"></div>
                        </div>
                        <div id="productoSeleccionadoInfo" style="display: none; margin-top: 8px; padding: 8px 12px; background: #f0fdf4; border: 1.5px solid #bbf7d0; border-radius: 8px; font-size: 0.85rem; color: #166534;">
                            <strong>Seleccionado:</strong> <span id="lblProductoSeleccionado"></span>
                        </div>
                    </div>

                    <!-- Campos Nuevo Producto -->
                    <div class="prov-col-full" id="boxProductoNuevo" style="display: none;">
                        <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 14px;">
                            <div style="font-size: 0.84rem; font-weight: 700; color: #15803d; margin-bottom: 10px;">Datos del Nuevo Producto:</div>
                            <div class="prov-form-grid">
                                <div>
                                    <label class="prov-label required">Nombre del Producto</label>
                                    <input type="text" name="nuevo_nombre" id="nuevo_nombre" class="prov-input" placeholder="Ej: Arroz Extra 5kg">
                                </div>
                                <div>
                                    <label class="prov-label">SKU / Código</label>
                                    <input type="text" name="nuevo_sku" id="nuevo_sku" class="prov-input" placeholder="Auto-generado si vacío">
                                </div>
                                <div>
                                    <label class="prov-label">Código de Barras (EAN/UPC)</label>
                                    <div style="position: relative; width: 100%;">
                                        <input type="text" name="nuevo_codigo_barras" id="nuevo_codigo_barras" class="prov-input" style="padding-right: 42px;" placeholder="Ej: 7751234567890">
                                        <button type="button" onclick="UniversalCameraScanner.open({ targetInputId: 'nuevo_codigo_barras', title: 'Código de Barras (Nuevo Producto)' })" class="btn-inline-input-scanner" title="Usar celular vinculado para escanear" aria-label="Escanear con celular vinculado">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 7V5a2 2 0 0 1 2-2h2"></path>
                                                <path d="M17 3h2a2 2 0 0 1 2 2v2"></path>
                                                <path d="M21 17v2a2 2 0 0 1-2 2h-2"></path>
                                                <path d="M7 21H5a2 2 0 0 1-2-2v-2"></path>
                                                <line x1="7" y1="8" x2="7" y2="16"></line>
                                                <line x1="12" y1="8" x2="12" y2="16"></line>
                                                <line x1="17" y1="8" x2="17" y2="16"></line>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="prov-label required">Categoría</label>
                                    <select name="nuevo_categoria" id="nuevo_categoria" class="prov-select">
                                        <option value="">-- Seleccionar Categoría --</option>
                                        <?php foreach ($categorias as $cat): ?>
                                            <option value="<?= htmlspecialchars($cat['id_categoria']) ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="prov-label required">Precio Venta (S/)</label>
                                    <input type="number" step="0.01" name="nuevo_precio_venta" id="nuevo_precio_venta" class="prov-input" placeholder="0.00">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="prov-label">Tipo de Comprobante</label>
                        <select name="tipo_comprobante" class="prov-select">
                            <option value="Factura">Factura</option>
                            <option value="Boleta">Boleta de Venta</option>
                            <option value="Guia Remision">Guía de Remisión</option>
                            <option value="Nota de Entrada">Nota de Entrada</option>
                        </select>
                    </div>
                    <div>
                        <label class="prov-label required">N° Comprobante / Guía</label>
                        <input type="text" name="numero_comprobante" class="prov-input" placeholder="Ej: F001-000492" required>
                    </div>

                    <div>
                        <label class="prov-label required">Cantidad a Ingresar</label>
                        <input type="number" step="1" min="1" name="cantidad" id="compra_cantidad" class="prov-input" placeholder="0" required oninput="calcularTotalCompra()">
                    </div>
                    <div>
                        <label class="prov-label required">Costo Unitario Compra (S/)</label>
                        <input type="number" step="0.01" min="0" name="precio_unitario" id="compra_costo" class="prov-input" placeholder="0.00" required oninput="calcularTotalCompra()">
                    </div>

                    <!-- PRECIO DE VENTA: Toma el actual y permite editarlo -->
                    <div class="prov-col-full">
                        <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 12px 14px;">
                            <label class="prov-label" style="color: #0f172a;">Precio de Venta al Público (S/)</label>
                            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                                <input type="number" step="0.01" min="0" name="precio_venta_sugerido" id="compra_precio_venta" class="prov-input" style="max-width: 220px;" placeholder="0.00">
                                <span style="font-size: 0.82rem; color: #64748b;">
                                    Precio actual registrado: <strong>S/ <span id="lblPrecioVentaActual" style="color: #15803d;">0.00</span></strong>. (Si lo modificas, se actualizará como nuevo precio de venta del producto).
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="prov-col-full">
                        <div style="display:flex; justify-content:space-between; align-items:center; background:#f1f5f9; padding:12px 16px; border-radius:10px;">
                            <span style="font-weight:700; color:#475569; font-size:0.90rem;">TOTAL DE LA COMPRA:</span>
                            <span style="font-size:1.35rem; font-weight:800; color:#0f172a;" id="lblTotalCompra">S/ 0.00</span>
                        </div>
                    </div>

                    <!-- Deducción Dinámica de Caja Chica -->
                    <div class="prov-col-full">
                        <label class="prov-label">Método de Pago & Caja</label>
                        <?php if ($cajaAbierta && $saldoCaja > 0): ?>
                            <div class="caja-box has-balance">
                                <div>
                                    <div style="font-weight:700; color:#15803d; font-size:0.88rem;">Caja Chica Abierta con Fondos</div>
                                    <div style="font-size:0.78rem; color:#64748b;">Puedes descontar automáticamente de los ingresos en caja.</div>
                                </div>
                                <div style="text-align:right;">
                                    <span style="font-weight:800; color:#15803d;">Saldo: S/ <?= number_format($saldoCaja, 2) ?></span>
                                    <label style="display:flex; align-items:center; gap:6px; font-weight:700; font-size:0.85rem; color:#0f172a; margin-top:4px; cursor:pointer;">
                                        <input type="checkbox" name="descontar_caja" value="1" checked> Descontar de Caja
                                    </label>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="caja-box">
                                <div>
                                    <div style="font-weight:700; color:#64748b; font-size:0.88rem;">Sin saldo en Caja Chica</div>
                                    <div style="font-size:0.78rem; color:#94a3b8;">La compra se registrará como Pago Directo sin afectar saldo de caja.</div>
                                </div>
                                <div>
                                    <span style="font-weight:700; color:#475569; background:#e2e8f0; padding:4px 10px; border-radius:6px; font-size:0.82rem;">Pagar</span>
                                    <input type="hidden" name="descontar_caja" value="0">
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="prov-col-full">
                        <label class="prov-label">Observaciones</label>
                        <input type="text" name="observaciones" class="prov-input" placeholder="Ej: Reposición quincenal de inventario">
                    </div>
                </div>
            </div>
            <div class="prov-modal-footer">
                <button type="submit" class="btn btn-secondary" style="background:#2563EB; color:#fff; padding:9px 20px; border-radius:8px; border:none; font-weight:700; cursor:pointer;">Procesar & Registrar Entrada</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: CONFIRMACIÓN DE ESTADO (Idéntico a Imagen 2) -->
<!-- RONDA 74: sin X y con boton Cerrar (regla QA-82: los modales con
     boton de cerrar no llevan X). Mismo estilo que el de usuarios. -->
<div class="prov-modal-overlay" id="modalConfirmacion" onclick="if(event.target===this)cerrarModal('modalConfirmacion')">
    <div class="prov-modal-card" style="max-width: 440px; text-align: center; padding: 26px; border-radius: 20px; position: relative;">
        <div id="confIconoWrapper" style="width: 56px; height: 56px; margin: 0 auto 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #fee2e2;">
            <svg id="confIcono" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
            </svg>
        </div>
        <h3 id="confTitulo" style="margin: 0 0 8px; font-size: 1.25rem; font-weight: 800; color: #0f172a;">Inactivar proveedor</h3>
        <p id="confMensaje" style="margin: 0 0 24px; color: #64748b; font-size: 0.92rem;">¿Confirmas inactivar este proveedor?</p>
        <div style="display: flex; justify-content: center; gap: 12px;">
            <button type="button" class="modal-confirm-cancel" onclick="cerrarModal('modalConfirmacion')">Cancelar</button>
            <button type="button" id="confBtnProceder" onclick="ejecutarCambioEstadoProveedor()" style="padding: 10px 22px; border-radius: 8px; color: #ffffff; background: #dc2626; font-weight: 700; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;">Inactivar</button>
        </div>
    </div>
</div>

<!-- QA-204: datos del servidor para proveedores_admin.js (sin JS inline). -->
    <div id="provConfigData" hidden data-proveedores='<?= htmlspecialchars(json_encode($proveedores, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]', ENT_QUOTES, 'UTF-8'); ?>' data-productos='<?= htmlspecialchars(json_encode($productos, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]', ENT_QUOTES, 'UTF-8'); ?>' data-historial='<?= htmlspecialchars(json_encode($historial, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]', ENT_QUOTES, 'UTF-8'); ?>'></div>
    <script src="Scripts/Vistas/Admin/proveedores_admin.js?v=90"></script>
<!-- Librerías de escáner cámara y celular siempre incluidas en el contenedor SPA -->
<script src="Scripts/scanner-camara.js?v=90"></script>

<?php if (!AjaxHelper::isAjax()): ?>
            </div> 
        </div> 
    </div> 
</body>
</html>
<?php endif; ?>
