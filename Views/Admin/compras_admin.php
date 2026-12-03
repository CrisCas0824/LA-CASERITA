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

// Calcular estadísticas de compras
$totalCompras = count($historial);
$montoTotalCompras = 0.0;
$totalUnidadesIngresadas = 0;
$proveedoresDistintos = [];

foreach ($historial as $h) {
    $montoTotalCompras += ((float)($h['costo_unitario'] ?? 0) * (int)($h['cantidad'] ?? 0));
    $totalUnidadesIngresadas += (int)($h['cantidad'] ?? 0);
    if (!empty($h['id_proveedor'])) {
        $proveedoresDistintos[$h['id_proveedor']] = true;
    }
}
$cantProveedoresConCompras = count($proveedoresDistintos);
?>
<?php if (!AjaxHelper::isAjax()): ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compras & Reposición - ERP La Caserita</title>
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
    <script src="Scripts/scanner-camara.js?v=90"></script>
<link rel="stylesheet" href="Styles/Vistas/Admin/compras_admin.css?v=90">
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
                        <span class="brand-title">Compras y reposición</span>
                    </div>
                </div>
                <div class="admin-topbar-actions">
                    <?php include __DIR__ . '/partials/admin_topbar_actions.php'; ?>
                </div>
            </header>

            <div id="admin-container">
<?php endif; ?>



<main class="compras-view-wrapper">
    <!-- Banner Flash -->
    <?php if ($flash_success || $flash_error): 
        $esError = !empty($flash_error);
        $msgFlash = $flash_error ?: $flash_success;
    ?>
        <div id="comprasAlertaBanner" style="display:flex; align-items:center; justify-content:space-between; padding:14px 18px; border-radius:12px; margin-bottom:18px; font-weight:700; font-size:0.94rem; background:<?= $esError ? '#fee2e2' : '#dcfce7'; ?>; color:<?= $esError ? '#dc2626' : '#15803d'; ?>; border:1.5px solid <?= $esError ? '#fecaca' : '#bbf7d0'; ?>; box-shadow:0 4px 12px rgba(0,0,0,0.04);">
            <div style="display:flex; align-items:center; gap:10px;">
                <i class="fa-solid <?= $esError ? 'fa-circle-exclamation' : 'fa-circle-check'; ?>" style="font-size:1.2rem;"></i>
                <span><?= htmlspecialchars($msgFlash); ?></span>
            </div>
            <button type="button" class="btn-close-universal" onclick="document.getElementById('comprasAlertaBanner').remove()" aria-label="Cerrar"><span class="x-glyph" aria-hidden="true">&times;</span></button>
        </div>
    <?php endif; ?>

    <!-- TARJETAS DE MÉTRICAS COMPACTAS -->
    <div class="compras-stats-grid">
        <div class="compras-stat-card" onclick="document.getElementById('tablaCompras')?.scrollIntoView({behavior: 'smooth'})" title="Ver Historial de Compras">
            <span class="compras-stat-title">TOTAL COMPRAS</span>
            <span class="compras-stat-number"><?= $totalCompras ?></span>
        </div>
        <div class="compras-stat-card featured" onclick="window.location.href='index.php?action=kardex_admin'" title="Ir a Kardex Valorizado">
            <span class="compras-stat-title">MONTO TOTAL INVERTIDO</span>
            <span class="compras-stat-number">S/ <?= number_format($montoTotalCompras, 2) ?></span>
        </div>
        <div class="compras-stat-card" onclick="window.location.href='index.php?action=kardex_admin'" title="Ir a Kardex Valorizado">
            <span class="compras-stat-title">UNIDADES INGRESADAS</span>
            <span class="compras-stat-number">+<?= number_format($totalUnidadesIngresadas) ?></span>
        </div>
        <div class="compras-stat-card" onclick="window.location.href='index.php?action=proveedores_admin'" title="Ir a Directorio de Proveedores">
            <span class="compras-stat-title">PROVEEDORES ABASTECEDORES</span>
            <span class="compras-stat-number"><?= $cantProveedoresConCompras ?></span>
        </div>
    </div>

    <!-- TABLA DE HISTORIAL DE COMPRAS -->
    <div class="compras-main-card">
        <div class="compras-card-header">
            <div class="compras-card-title-row">
                <div class="compras-card-title">
                    Historial de Compras & Reposiciones de Almacén
                </div>
                <button type="button" onclick="abrirModalCompra()" class="module-inline-action">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Registrar nueva compra</span>
                </button>
            </div>
            <div class="compras-controls">
                <div class="compras-search-wrapper">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="busquedaCompras" class="compras-search-input" placeholder="Buscar por producto, proveedor, comprobante..." oninput="filtrarComprasEnVivo()">
                </div>
                <select id="filtroProveedorSelect" class="compras-filter-select" onchange="filtrarComprasEnVivo()">
                    <option value="todos">Todos los Proveedores</option>
                    <?php foreach ($proveedores as $pv): ?>
                        <option value="<?= htmlspecialchars(strtolower($pv['razon_social'])) ?>"><?= htmlspecialchars($pv['razon_social']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="compras-table-container">
            <table class="compras-table" id="tablaCompras">
                <thead>
                    <tr>
                        <th>FECHA & HORA</th>
                        <th>PRODUCTO / CÓDIGO</th>
                        <th>PROVEEDOR</th>
                        <th>CANTIDAD</th>
                        <th>COSTO UNIT.</th>
                        <th>TOTAL COMPRA</th>
                        <th>P. VENTA</th>
                        <th>COMPROBANTE</th>
                        <th>RESPONSABLE</th>
                    </tr>
                </thead>
                <tbody id="tbodyCompras">
                    <?php if (empty($historial)): ?>
                        <tr>
                            <td colspan="9" style="text-align:center; padding:36px; color:#64748b;">
                                <i class="fa-solid fa-box-open" style="font-size:2.2rem; color:#cbd5e1; margin-bottom:8px; display:block;"></i>
                                No hay compras ni reposiciones registradas todavía.<br>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($historial as $item): 
                            $cant = (int)$item['cantidad'];
                            $costo = (float)$item['costo_unitario'];
                            $subtotal = round($cant * $costo, 2);
                            $provNombre = $item['proveedor_nombre'] ?? 'Proveedor General';
                            $userResp = trim(($item['usuario_nombre'] ?? '') . ' ' . ($item['usuario_apellido'] ?? '')) ?: 'Administrador';
                        ?>
                            <tr class="fila-compra" 
                                data-producto="<?= htmlspecialchars(strtolower($item['producto_nombre'] . ' ' . ($item['codigo'] ?? '') . ' ' . ($item['codigo_barras'] ?? ''))) ?>"
                                data-proveedor="<?= htmlspecialchars(strtolower($provNombre)) ?>"
                                data-comprobante="<?= htmlspecialchars(strtolower($item['nro_comprobante'] ?? '')) ?>">
                                <td style="white-space:nowrap; font-size:0.82rem; color:#64748b;">
                                    <?= date('d/m/Y H:i', strtotime($item['fecha'])) ?>
                                </td>
                                <td>
                                    <strong style="display:block; color:#0f172a; font-size:0.90rem;"><?= htmlspecialchars($item['producto_nombre']) ?></strong>
                                    <small style="color:#64748b;">
                                        Cód: <?= htmlspecialchars($item['codigo_barras'] ?: ($item['codigo'] ?: 'S/C')) ?>
                                    </small>
                                </td>
                                <td>
                                    <span style="font-weight:700; color:#334155;"><?= htmlspecialchars($provNombre) ?></span>
                                </td>
                                <td>
                                    <span class="badge-ingreso">
                                        <i class="fa-solid fa-arrow-up"></i> +<?= $cant ?> un.
                                    </span>
                                </td>
                                <td style="font-weight:700; color:#475569;">
                                    S/ <?= number_format($costo, 2) ?>
                                </td>
                                <td>
                                    <strong style="color:#0f172a; font-size:0.95rem;">S/ <?= number_format($subtotal, 2) ?></strong>
                                </td>
                                <td>
                                    <?php if (!empty($item['precio_venta_sugerido'])): ?>
                                        <span style="color:#334155; font-weight:700;">S/ <?= number_format((float)$item['precio_venta_sugerido'], 2) ?></span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">--</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($item['nro_comprobante'])): ?>
                                        <span style="font-weight:700; font-size:0.82rem; color:#334155;">
                                            <?= htmlspecialchars($item['nro_comprobante']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#cbd5e1; font-size:0.80rem;">Sin comprobante</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:0.82rem; color:#64748b;">
                                    <i class="fa-regular fa-user" style="margin-right:3px;"></i><?= htmlspecialchars($userResp) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="pg-footer" id="paginacionComprasNav"></div>
    </div>
</main>

<!-- MODAL: REGISTRAR COMPRA / REPOSICIÓN -->
<div class="comp-modal-overlay" id="modalCompra">
    <div class="comp-modal-card">
        <div class="comp-modal-header">
            <h2><i class="fa-solid fa-boxes-stacked" style="margin-right:8px;"></i> Registrar Compra / Reposición</h2>
            <button type="button" class="btn-close-universal comp-modal-close" onclick="cerrarModalCompra()" aria-label="Cerrar modal"><span class="x-glyph" aria-hidden="true">&times;</span></button>
        </div>
        <form action="index.php?action=guardar_compra" method="POST" id="formCompra" enctype="multipart/form-data">
            <?= Csrf::field() ?>
            <input type="hidden" name="redirect_to" value="compras_admin">
            <div class="comp-modal-body">
                <div>
                    <label class="comp-label">Tipo de Ingreso de Mercadería</label>
                    <div class="type-toggle-bar">
                        <button type="button" class="type-toggle-btn active" id="btnTipoExistente" onclick="cambiarTipoIngreso('existente')">
                            <i class="fa-solid fa-box" style="margin-right:4px;"></i> Producto Existente (Reposición)
                        </button>
                        <button type="button" class="type-toggle-btn" id="btnTipoNuevo" onclick="cambiarTipoIngreso('nuevo')">
                            <i class="fa-solid fa-plus-circle" style="margin-right:4px;"></i> Nuevo Producto (Crear & Comprar)
                        </button>
                    </div>
                    <input type="hidden" name="tipo_ingreso" id="tipoIngresoInput" value="existente">
                </div>

                <div class="comp-form-grid">
                    <div class="comp-col-full">
                        <label class="comp-label required">Proveedor</label>
                        <select name="id_proveedor" id="compra_proveedor" class="comp-select" required>
                            <option value="">-- Seleccionar Proveedor --</option>
                            <?php foreach ($proveedores as $prov): ?>
                                <option value="<?= htmlspecialchars($prov['id_proveedor']) ?>">
                                    <?= htmlspecialchars($prov['razon_social']) ?> (RUC: <?= htmlspecialchars($prov['ruc']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Buscador Producto Existente -->
                    <div class="comp-col-full" id="boxProductoExistente">
                        <label class="comp-label required">Producto a Reponer (Buscar por Nombre, SKU o Código)</label>
                        <div style="position:relative; width:100%;">
                            <input type="text" id="buscadorProductoCompra" class="comp-input" style="padding-right:42px;" placeholder="Escribe el nombre, SKU o escanea el código..." autocomplete="off" oninput="buscarProductoEnModal(this.value)" onfocus="buscarProductoEnModal(this.value)">
                            <button type="button" onclick="abrirCamScannerCompra()" class="btn-inline-input-scanner" title="Escanear con celular o cámara" aria-label="Escanear con cámara">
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
                            <div class="prod-search-dropdown" id="dropdownProductosCompra"></div>
                        </div>
                        <div id="productoSeleccionadoInfo" style="display:none; margin-top:8px; padding:8px 12px; background:#f0fdf4; border:1.5px solid #bbf7d0; border-radius:8px; font-size:0.85rem; color:#166534;">
                            <strong>Seleccionado:</strong> <span id="lblProductoSeleccionado"></span>
                        </div>
                    </div>

                    <!-- Campos Nuevo Producto -->
                    <div class="comp-col-full" id="boxProductoNuevo" style="display:none;">
                        <div style="background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:10px; padding:12px;">
                            <div style="font-size:0.84rem; font-weight:700; color:#15803d; margin-bottom:10px;">Datos del Nuevo Producto:</div>
                            <div class="comp-form-grid">
                                <div>
                                    <label class="comp-label required">Nombre del Producto</label>
                                    <input type="text" name="nombre_nuevo_producto" id="nuevo_nombre" class="comp-input" placeholder="Ej: Aceite Vegetal 1L">
                                </div>
                                <div>
                                    <label class="comp-label">Código SKU / Referencia</label>
                                    <input type="text" name="sku_nuevo_producto" id="nuevo_sku" class="comp-input" placeholder="Auto-generado si vacío">
                                </div>
                                <div>
                                    <label class="comp-label">Código de Barras</label>
                                    <div style="position:relative; width:100%;">
                                        <input type="text" name="nuevo_codigo_barras" id="nuevo_codigo_barras" class="comp-input" style="padding-right:42px;" placeholder="Ej: 7751234567890">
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
                                <!-- RONDA 80: la Subcategoria ya no es un desplegable
                                     simple: es el mismo buscador con ruta que
                                     en Editar Producto (imagen 3). Se escribe
                                     para buscar y se elige de la lista, con
                                     el nombre y la ruta (MOMENTO > GRUPO).
                                     El id elegido va en el campo oculto
                                     id_categoria_nuevo, igual que antes. -->
                                <div>
                                    <label class="comp-label required">Subcategoría</label>
                                    <div class="subcat-combo">
                                        <input type="text" class="subcat-input" id="compraSubcatInput" placeholder="Escribe para buscar la subcategoría..." autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list">
                                        <div class="subcat-dropdown" id="compraSubcatDropdown" role="listbox">
                                            <?php foreach ($categorias as $cat): ?>
                                                <div class="subcat-option" role="option" data-id="<?= htmlspecialchars($cat['id_categoria']) ?>" data-nombre="<?= htmlspecialchars($cat['nombre']) ?>">
                                                    <span class="subcat-opt-name"><?= htmlspecialchars($cat['nombre']) ?></span>
                                                    <?php $__grpNom = $cat['grupo_nombre'] ?? ''; ?>
                                                    <?php $__macroNom = $cat['momento_nombre'] ?? ''; ?>
                                                    <?php if ($__grpNom !== ''): ?><span class="subcat-opt-path"><?= htmlspecialchars(($__macroNom !== '' ? $__macroNom . ' > ' : '') . $__grpNom) ?></span><?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                            <div class="subcat-empty" style="display:none;">Sin resultados para tu búsqueda.</div>
                                        </div>
                                        <input type="hidden" name="id_categoria_nuevo" id="nuevo_categoria" value="">
                                    </div>
                                </div>
                                <!-- RONDA 74: estos dos campos faltaban y el
                                     producto nuevo quedaba siempre en UND y
                                     stock minimo 5. Ahora son iguales que en
                                     el modal Registrar Nuevo Producto. -->
                                <div>
                                    <label class="comp-label">Unidad de Medida</label>
                                    <select name="unidad_medida_nuevo" id="nuevo_unidad_medida" class="comp-select">
                                        <option value="UND">Unidad (UND)</option>
                                        <option value="KG">Kilogramo (KG)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="comp-label">Stock Mínimo Alerta</label>
                                    <input type="number" step="0.01" name="stock_minimo_nuevo" id="nuevo_stock_minimo" class="comp-input" value="5" placeholder="Ej: 5">
                                </div>
                            </div>
                            <!-- RONDA 69: imagenes del producto nuevo. Antes el
                                 formulario de compra no tenia donde subirlas y el
                                 producto quedaba con la imagen por defecto. Son
                                 las mismas 4 imagenes del modal Nuevo Producto. -->
                            <div style="margin-top: 12px;">
                                <label class="comp-label" style="display: block; font-weight: 700; font-size: 0.78rem; color: #334155; text-transform: uppercase; margin-bottom: 8px;">Imágenes del Producto (hasta 4 imágenes)</label>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                    <div style="border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 10px; background: #f8fafc; text-align: center;">
                                        <span style="display:block; font-size: 0.72rem; font-weight: 800; color: #15803d; text-transform: uppercase; margin-bottom: 4px;">1. Imagen Principal</span>
                                        <label for="compraFile1" style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #15803d; color: #fff; font-size: 0.75rem; font-weight: 700; border-radius: 6px; cursor: pointer;">
                                            <span>Subir archivo</span>
                                            <input type="file" id="compraFile1" name="imagen" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="previewImgCompra(this, 'prevCompra1', 'lblCompra1')">
                                        </label>
                                        <span id="lblCompra1" style="display:block; font-size: 0.72rem; color: #64748b; margin-top: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Principal</span>
                                        <img id="prevCompra1" src="" style="display:none; max-height: 48px; border-radius: 6px; margin: 4px auto 0 auto; border: 1px solid #cbd5e1;" alt="">
                                        <input type="text" name="imagen_url" placeholder="o URL directo..." style="width:100%; margin-top: 6px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.78rem; box-sizing: border-box;" oninput="document.getElementById('prevCompra1').src = this.value; document.getElementById('prevCompra1').style.display = 'block';">
                                    </div>
                                    <div style="border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 10px; background: #f8fafc; text-align: center;">
                                        <span style="display:block; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 4px;">2. Imagen 2 (Galería)</span>
                                        <label for="compraFile2" style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #475569; color: #fff; font-size: 0.75rem; font-weight: 700; border-radius: 6px; cursor: pointer;">
                                            <span>Subir archivo</span>
                                            <input type="file" id="compraFile2" name="imagen_2" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="previewImgCompra(this, 'prevCompra2', 'lblCompra2')">
                                        </label>
                                        <span id="lblCompra2" style="display:block; font-size: 0.72rem; color: #64748b; margin-top: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Galería 2</span>
                                        <img id="prevCompra2" src="" style="display:none; max-height: 48px; border-radius: 6px; margin: 4px auto 0 auto; border: 1px solid #cbd5e1;" alt="">
                                        <input type="text" name="imagen_url_2" placeholder="o URL directo..." style="width:100%; margin-top: 6px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.78rem; box-sizing: border-box;" oninput="document.getElementById('prevCompra2').src = this.value; document.getElementById('prevCompra2').style.display = 'block';">
                                    </div>
                                    <div style="border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 10px; background: #f8fafc; text-align: center;">
                                        <span style="display:block; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 4px;">3. Imagen 3 (Galería)</span>
                                        <label for="compraFile3" style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #475569; color: #fff; font-size: 0.75rem; font-weight: 700; border-radius: 6px; cursor: pointer;">
                                            <span>Subir archivo</span>
                                            <input type="file" id="compraFile3" name="imagen_3" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="previewImgCompra(this, 'prevCompra3', 'lblCompra3')">
                                        </label>
                                        <span id="lblCompra3" style="display:block; font-size: 0.72rem; color: #64748b; margin-top: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Galería 3</span>
                                        <img id="prevCompra3" src="" style="display:none; max-height: 48px; border-radius: 6px; margin: 4px auto 0 auto; border: 1px solid #cbd5e1;" alt="">
                                        <input type="text" name="imagen_url_3" placeholder="o URL directo..." style="width:100%; margin-top: 6px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.78rem; box-sizing: border-box;" oninput="document.getElementById('prevCompra3').src = this.value; document.getElementById('prevCompra3').style.display = 'block';">
                                    </div>
                                    <div style="border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 10px; background: #f8fafc; text-align: center;">
                                        <span style="display:block; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 4px;">4. Imagen 4 (Galería)</span>
                                        <label for="compraFile4" style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #475569; color: #fff; font-size: 0.75rem; font-weight: 700; border-radius: 6px; cursor: pointer;">
                                            <span>Subir archivo</span>
                                            <input type="file" id="compraFile4" name="imagen_4" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="previewImgCompra(this, 'prevCompra4', 'lblCompra4')">
                                        </label>
                                        <span id="lblCompra4" style="display:block; font-size: 0.72rem; color: #64748b; margin-top: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Galería 4</span>
                                        <img id="prevCompra4" src="" style="display:none; max-height: 48px; border-radius: 6px; margin: 4px auto 0 auto; border: 1px solid #cbd5e1;" alt="">
                                        <input type="text" name="imagen_url_4" placeholder="o URL directo..." style="width:100%; margin-top: 6px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.78rem; box-sizing: border-box;" oninput="document.getElementById('prevCompra4').src = this.value; document.getElementById('prevCompra4').style.display = 'block';">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Datos Económicos -->
                    <div>
                        <label class="comp-label required">Cantidad a Ingresar</label>
                        <input type="number" name="cantidad" id="compra_cantidad" class="comp-input" min="1" step="1" placeholder="Ej: 24" required oninput="calcularTotalCompra()">
                    </div>
                    <div>
                        <label class="comp-label required">Costo Unitario de Compra (S/)</label>
                        <input type="number" name="costo_unitario" id="compra_costo" class="comp-input" min="0.01" step="0.01" placeholder="Ej: 8.50" required oninput="calcularTotalCompra()">
                    </div>
                    <div class="comp-col-full comp-offer-box">
                        <label class="comp-offer-check">
                            <input type="checkbox" name="en_oferta" id="compra_en_oferta" value="1" onchange="toggleOfertaCompra(this.checked)">
                            <span>¿Aplicar oferta especial o descuento?</span>
                        </label>
                        <input type="hidden" name="actualizar_oferta" id="actualizar_oferta" value="0">
                        <div id="compraOfertaCampos" class="comp-offer-fields comp-offer-single">
                            <div class="comp-offer-col" id="compOfertaInicialWrap" style="display:none;">
                                <label class="comp-label required">PRECIO INICIAL / REAL (S/)</label>
                                <input type="number" name="precio_anterior" id="compra_precio_anterior" class="comp-input" min="0.01" step="0.01" placeholder="Ej. 20.00">
                            </div>
                            <div class="comp-offer-col">
                                <label class="comp-label" id="lblPrecioVentaCompra">PRECIO VENTA (S/)</label>
                                <input type="number" name="precio_venta_sugerido" id="compra_precio_venta" class="comp-input" min="0.01" step="0.01" placeholder="Precio sugerido al cliente">
                                <small style="color:#64748b; font-size:0.75rem;">Actual: S/ <span id="lblPrecioVentaActual">0.00</span></small>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="comp-label">N° de Factura / Guía / Boleta</label>
                        <input type="text" name="nro_comprobante" id="compra_comprobante" class="comp-input" placeholder="Ej: F001-00045231">
                    </div>

                    <!-- Lote & Vencimiento -->
                    <div>
                        <label class="comp-label">N° de Lote</label>
                        <input type="text" name="lote" id="compra_lote" class="comp-input" placeholder="Ej: LOTE-2026-X">
                    </div>
                    <div>
                        <label class="comp-label">Fecha de Vencimiento</label>
                        <input type="date" name="fecha_vencimiento" id="compra_vencimiento" class="comp-input">
                    </div>

                    <!-- Observaciones -->
                    <div class="comp-col-full">
                        <label class="comp-label">Observaciones / Notas</label>
                        <textarea name="observacion" id="compra_observacion" class="comp-input" rows="2" placeholder="Detalles y condiciones de entrega, etc."></textarea>
                    </div>

                    <!-- Total & Caja Chica -->
                    <div class="comp-col-full">
                        <div class="caja-badge-info">
                            <div>
                                <div style="font-size:0.80rem; font-weight:700; color:#64748b;">TOTAL DE ESTA COMPRA:</div>
                                <div style="font-size:1.45rem; font-weight:800; color:#15803d;" id="lblTotalCompraCalculado">S/ 0.00</div>
                            </div>
                            <?php if ($cajaAbierta): ?>
                                <label style="display:flex; align-items:center; gap:8px; font-size:0.85rem; font-weight:700; color:#0f172a; cursor:pointer;">
                                    <input type="checkbox" name="descontar_caja" id="compra_descontar_caja" value="1" style="width:18px; height:18px; accent-color:#15803d;">
                                    <span>Pagar y descontar de Caja Chica (Saldo: S/ <?= number_format($saldoCaja, 2) ?>)</span>
                                </label>
                            <?php else: ?>
                                <small style="color:#94a3b8;"><i class="fa-solid fa-lock"></i> Caja cerrada (No afecta caja chica)</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="comp-modal-footer">
                <button type="submit" class="btn btn-primary" id="btnGuardarCompra" style="background:#15803d; color:#fff; padding:9px 20px; border-radius:8px; border:none; font-weight:700; cursor:pointer; box-shadow:0 2px 8px rgba(21,128,61,0.25);">
                    <!-- RONDA 80: solo "Registrar Compra". Ya se sabe que va al
                         Kardex, no hace falta decirlo en el boton. -->
                    <i class="fa-solid fa-check"></i> Registrar Compra
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Ronda 4 (QA-64): JSON_INVALID_UTF8_SUBSTITUTE para que un byte no
    // UTF-8 en un dato vivo no devuelva false y deje el script en blanco.
    const listaProductos = <?= json_encode($productos, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]' ?>;

    // RONDA 69: vista previa de la imagen elegida en el Nuevo Producto de
    // la compra. Igual que previewImgModal del inventario, pero con los ids
    // de este modal (la pagina de compras no carga inventario.js).
    function previewImgCompra(input, imgId, labelId) {
        if (input.files && input.files[0]) {
            var file = input.files[0];
            var allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            var ext = (file.name.split('.').pop() || '').toLowerCase();
            var lbl = document.getElementById(labelId);
            if (allowedTypes.indexOf(file.type) === -1 && ['jpg', 'jpeg', 'png', 'webp'].indexOf(ext) === -1) {
                input.value = '';
                if (lbl) { lbl.textContent = 'Formato no permitido. Solo JPG, PNG o WebP.'; lbl.style.color = '#dc2626'; }
                return;
            }
            if (file.size > 3145728) {
                input.value = '';
                if (lbl) { lbl.textContent = 'La imagen supera los 3 MB.'; lbl.style.color = '#dc2626'; }
                return;
            }
            var reader = new FileReader();
            reader.onload = function(e) {
                var img = document.getElementById(imgId);
                if (img) { img.src = e.target.result; img.style.display = 'block'; }
                if (lbl) { lbl.textContent = file.name; lbl.style.color = '#64748b'; }
            };
            reader.readAsDataURL(file);
        }
    }

    // RONDA 80: buscador de subcategorias del modal de compra. Igual que
    // el de Editar Producto (inventario.js::initSubcatCombo): filtra por
    // nombre y por ruta, se abre hacia arriba si no cabe abajo y guarda
    // el id elegido en el campo oculto id_categoria_nuevo.
    function initSubcatComboCompra() {
        const input = document.getElementById('compraSubcatInput');
        const dd = document.getElementById('compraSubcatDropdown');
        const idField = document.getElementById('nuevo_categoria');
        if (!input || !dd || !idField) return;
        if (input.dataset.subcatReady === '1') return;
        input.dataset.subcatReady = '1';
        const opciones = Array.from(dd.querySelectorAll('.subcat-option'));
        const vacio = dd.querySelector('.subcat-empty');
        const normaliza = function(txt) {
            return String(txt || '').toLowerCase()
                .normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
        };
        const filtrar = function() {
            const q = normaliza(input.value);
            let visibles = 0;
            opciones.forEach(function(opt) {
                const pathEl = opt.querySelector('.subcat-opt-path');
                const texto = normaliza((opt.dataset.nombre || '') + ' ' + (pathEl ? pathEl.textContent : ''));
                const coincide = !q || texto.indexOf(q) !== -1;
                opt.style.display = coincide ? '' : 'none';
                if (coincide) visibles++;
            });
            if (vacio) vacio.style.display = visibles === 0 ? 'block' : 'none';
        };
        const abrir = function() {
            dd.classList.add('open');
            dd.classList.remove('open-up');
            input.setAttribute('aria-expanded', 'true');
            var rect = input.getBoundingClientRect();
            var alto = dd.offsetHeight || 220;
            if (window.innerHeight - rect.bottom < alto + 8) dd.classList.add('open-up');
        };
        const cerrar = function() {
            dd.classList.remove('open');
            input.setAttribute('aria-expanded', 'false');
        };
        const mostrarTodas = function() {
            opciones.forEach(function(opt) { opt.style.display = ''; });
            if (vacio) vacio.style.display = 'none';
        };
        input.addEventListener('focus', function() { mostrarTodas(); abrir(); });
        input.addEventListener('click', function() { mostrarTodas(); abrir(); });
        input.addEventListener('input', function() {
            idField.value = '';
            input.classList.remove('subcat-invalid');
            input.setCustomValidity('Selecciona una subcategoría de la lista.');
            filtrar();
            abrir();
        });
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') cerrar();
        });
        dd.addEventListener('mousedown', function(e) {
            const opt = e.target.closest('.subcat-option');
            if (!opt) return;
            e.preventDefault();
            idField.value = opt.dataset.id || '';
            input.value = opt.dataset.nombre || '';
            input.classList.remove('subcat-invalid');
            input.setCustomValidity('');
            cerrar();
        });
        document.addEventListener('click', function(e) {
            if (!input.parentElement.contains(e.target)) cerrar();
        });
    }

    function abrirModalCompra() {
        document.getElementById('modalCompra').classList.add('active');
        document.getElementById('formCompra').reset();
        document.getElementById('lblTotalCompraCalculado').textContent = 'S/ 0.00';
        document.getElementById('productoSeleccionadoInfo').style.display = 'none';
        document.getElementById('actualizar_oferta').value = '0';
        cambiarTipoIngreso('existente');
        toggleOfertaCompra(false);
        initSubcatComboCompra();
    }

    function cerrarModalCompra() {
        document.getElementById('modalCompra').classList.remove('active');
    }

    function cambiarTipoIngreso(tipo) {
        document.getElementById('tipoIngresoInput').value = tipo;
        const btnEx = document.getElementById('btnTipoExistente');
        const btnNv = document.getElementById('btnTipoNuevo');
        const boxEx = document.getElementById('boxProductoExistente');
        const boxNv = document.getElementById('boxProductoNuevo');

        if (tipo === 'nuevo') {
            btnNv.classList.add('active');
            btnEx.classList.remove('active');
            boxNv.style.display = 'block';
            boxEx.style.display = 'none';
            document.getElementById('nuevo_nombre').required = true;
            document.getElementById('buscadorProductoCompra').required = false;
            // RONDA 80: el buscador de subcategoria solo es obligatorio
            // en la pestaña Nuevo Producto.
            var subcatCompraInput = document.getElementById('compraSubcatInput');
            if (subcatCompraInput) subcatCompraInput.required = true;
        } else {
            btnEx.classList.add('active');
            btnNv.classList.remove('active');
            boxEx.style.display = 'block';
            boxNv.style.display = 'none';
            document.getElementById('nuevo_nombre').required = false;
            document.getElementById('buscadorProductoCompra').required = true;
            var subcatCompraInput2 = document.getElementById('compraSubcatInput');
            if (subcatCompraInput2) subcatCompraInput2.required = false;
        }
    }

    function buscarProductoEnModal(q) {
        const dd = document.getElementById('dropdownProductosCompra');
        const val = q.trim().toLowerCase();
        if (val.length === 0) {
            dd.classList.remove('show');
            return;
        }
        const matches = listaProductos.filter(p => {
            const nom = (p.nombre || p.titulo || '').toLowerCase();
            const sku = (p.sku || '').toLowerCase();
            const cb = (p.codigo_barras || p.codigo || '').toLowerCase();
            return nom.includes(val) || sku.includes(val) || cb.includes(val);
        }).slice(0, 10);

        if (matches.length === 0) {
            dd.innerHTML = '<div style="padding:10px; color:#64748b; font-size:0.85rem;">No se encontraron productos coincidentes</div>';
        } else {
            dd.innerHTML = matches.map(p => `
                <div class="prod-dropdown-item" onclick="seleccionarProductoCompra(${JSON.stringify(p).replace(/"/g, '&quot;')})">
                    <div>
                        <strong style="color:#0f172a; font-size:0.88rem;">${p.titulo || p.nombre || ''}</strong>
                        <div style="font-size:0.75rem; color:#64748b;">
                            SKU: <strong style="color:#0284c7;">${p.sku || p.codigo || 'S/SKU'}</strong> &bull; Cód: ${p.codigo_barras || 'S/C'}
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span style="font-size:0.80rem; font-weight:700; color:#15803d;">Stock: ${p.stock || 0}</span>
                        <div style="font-size:0.75rem; color:#64748b;">P.Venta: S/ ${parseFloat(p.precio || 0).toFixed(2)}</div>
                    </div>
                </div>
            `).join('');
        }
        dd.classList.add('show');
    }

    function seleccionarProductoCompra(prod) {
        document.getElementById('compra_id_producto').value = prod.id_producto;
        const nombre = prod.nombre || prod.titulo || '';
        document.getElementById('buscadorProductoCompra').value = nombre;
        document.getElementById('dropdownProductosCompra').classList.remove('show');

        const info = document.getElementById('productoSeleccionadoInfo');
        const lbl = document.getElementById('lblProductoSeleccionado');
        lbl.textContent = `${nombre} (SKU: ${prod.sku || prod.codigo || 'S/SKU'} | Código: ${prod.codigo_barras || 'S/C'} | Stock actual: ${prod.stock || 0})`;
        info.style.display = 'block';

        const precioVenta = parseFloat(prod.precio || 0);
        document.getElementById('lblPrecioVentaActual').textContent = precioVenta.toFixed(2);
        document.getElementById('compra_precio_venta').value = precioVenta > 0 ? precioVenta.toFixed(2) : '';

        const precioAnterior = parseFloat(prod.precio_anterior || 0);
        const tieneOferta = precioAnterior > precioVenta;
        document.getElementById('actualizar_oferta').value = '1';
        document.getElementById('compra_en_oferta').checked = tieneOferta;
        document.getElementById('compra_precio_anterior').value = tieneOferta ? precioAnterior.toFixed(2) : '';
        toggleOfertaCompra(tieneOferta);

        if (prod.precio_costo && parseFloat(prod.precio_costo) > 0) {
            document.getElementById('compra_costo').value = parseFloat(prod.precio_costo).toFixed(2);
        }

        calcularTotalCompra();
    }

    function toggleOfertaCompra(activa) {
        const campos = document.getElementById('compraOfertaCampos');
        const inicial = document.getElementById('compOfertaInicialWrap');
        const precioAnterior = document.getElementById('compra_precio_anterior');
        const precioVenta = document.getElementById('compra_precio_venta');
        const etiqueta = document.getElementById('lblPrecioVentaCompra');
        if (!campos || !precioAnterior || !precioVenta || !etiqueta) return;

        if (inicial) inicial.style.display = activa ? 'block' : 'none';
        campos.classList.toggle('comp-offer-double', !!activa);
        campos.classList.toggle('comp-offer-single', !activa);
        precioAnterior.required = activa;
        precioVenta.required = activa;
        etiqueta.textContent = activa ? 'Precio oferta especial (S/)' : 'Precio de venta al público (S/)';
        if (!activa) precioAnterior.value = '';
    }

    function calcularTotalCompra() {
        const cant = parseFloat(document.getElementById('compra_cantidad').value) || 0;
        const costo = parseFloat(document.getElementById('compra_costo').value) || 0;
        const total = (cant * costo).toFixed(2);
        document.getElementById('lblTotalCompraCalculado').textContent = 'S/ ' + total;
    }

    function abrirCamScannerCompra() {
        if (typeof UniversalCameraScanner !== 'undefined' && typeof UniversalCameraScanner.open === 'function') {
            UniversalCameraScanner.open({
                title: 'Compras — Escanear Código de Producto',
                subtitle: 'El celular vinculado lee el código y lo transmite a esta PC',
                continuous: false,
                onScan: function (codigo) {
                    const codLimpio = codigo.trim().toLowerCase();
                    const encontrado = listaProductos.find(p => {
                        const cb = (p.codigo_barras || '').toLowerCase();
                        const cod = (p.codigo || '').toLowerCase();
                        const sku = (p.sku || '').toLowerCase();
                        return cb === codLimpio || cod === codLimpio || sku === codLimpio;
                    });

                    if (encontrado) {
                        seleccionarProductoCompra(encontrado);
                    } else {
                        document.getElementById('buscadorProductoCompra').value = codigo;
                        buscarProductoEnModal(codigo);
                    }
                }
            });
        }
    }

    // Filtrado en vivo de la tabla de compras
    function filtrarComprasEnVivo() {
        const q = (document.getElementById('busquedaCompras').value || '').trim().toLowerCase();
        const provFiltro = (document.getElementById('filtroProveedorSelect').value || 'todos').toLowerCase();
        const filas = document.querySelectorAll('.fila-compra');
        let contador = 0;

        filas.forEach(f => {
            const prod = f.getAttribute('data-producto') || '';
            const prov = f.getAttribute('data-proveedor') || '';
            const comp = f.getAttribute('data-comprobante') || '';

            const coincideTexto = !q || prod.includes(q) || prov.includes(q) || comp.includes(q);
            const coincideProv = provFiltro === 'todos' || prov.includes(provFiltro);
            const visible = coincideTexto && coincideProv;

            f.dataset.match = visible ? '1' : '0';
            if (visible) contador++;
        });

        const lbl = document.getElementById('lblTotalComprasMostradas');
        if (lbl) {
            lbl.textContent = `Mostrando ${contador} compras registradas`;
        }

        paginaActualCompras = 1;
        renderPaginacionCompras();
    }

    // Paginación de compras
    let paginaActualCompras = 1;
    let comprasPageSize = 5;

    function renderPaginacionCompras() {
        const todas = Array.from(document.querySelectorAll('.fila-compra'));
        const filas = todas.filter(f => f.dataset.match !== '0');
        const total = filas.length;
        const totalPags = Math.ceil(total / comprasPageSize) || 1;
        if (paginaActualCompras > totalPags) paginaActualCompras = totalPags;
        if (paginaActualCompras < 1) paginaActualCompras = 1;

        const inicio = (paginaActualCompras - 1) * comprasPageSize;
        const fin = inicio + comprasPageSize;

        todas.forEach(f => { f.style.display = 'none'; });
        filas.forEach((f, idx) => {
            f.style.display = (idx >= inicio && idx < fin) ? '' : 'none';
        });

        const nav = document.getElementById('paginacionComprasNav');
        if (!nav || !window.TblPagination) return;

        window.TblPagination.render(nav, {
            pages: totalPags,
            page: paginaActualCompras,
            size: comprasPageSize,
            onPage: function (p) {
                paginaActualCompras = p;
                renderPaginacionCompras();
            },
            onSize: function (size) {
                comprasPageSize = size;
                paginaActualCompras = 1;
                renderPaginacionCompras();
            }
        });
    }

    function irPaginaCompras(p) {
        paginaActualCompras = p;
        renderPaginacionCompras();
    }

    window.addEventListener('DOMContentLoaded', () => {
        renderPaginacionCompras();

        const idProdUrl = new URLSearchParams(window.location.search).get('producto');
        if (idProdUrl) {
            abrirModalCompra();
            const prod = listaProductos.find(p => String(p.id_producto) === String(idProdUrl));
            if (prod) {
                seleccionarProductoCompra(prod);
            }
        }
    });
</script>

<?php if (!AjaxHelper::isAjax()): ?>
            </div><!-- /#admin-container -->
        </div><!-- /.admin-main -->
    </div><!-- /.admin-layout -->
</body>
</html>
<?php endif; ?>
