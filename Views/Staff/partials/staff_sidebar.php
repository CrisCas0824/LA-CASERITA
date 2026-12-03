<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$rolPanelStaff = $_SESSION['usuario_rol'] ?? '';
$nombrePanelStaff = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Personal');
$paginaPanelStaff = $paginaPanelStaff ?? '';
$activeTab = $_GET['tab'] ?? ($paginaPanelStaff === 'entregas' ? 'assigned' : '');
$rutaPerfilPanelStaff = $rolPanelStaff === 'admin'
    ? 'index.php?action=mi_perfil_admin'
    : 'index.php?action=mi_perfil_staff';

if (!isset($cantAsignados) || !isset($cantDisponibles) || !isset($cantHistorial)) {
    $cantAsignados = 0;
    $cantDisponibles = 0;
    $cantHistorial = 0;

    if ($rolPanelStaff === 'repartidor') {
        try {
            require_once __DIR__ . '/../../../Models/deliveryModel.php';
            $dm = new DeliveryModel();
            $misEnv = $dm->listarEnvios(null, (int)($_SESSION['usuario_id'] ?? 0));
            $dispEnv = $dm->listarEnvios(null, null, true);
            $cantAsignados = count(array_filter($misEnv, function($e) { 
                $est = strtolower($e['estado_delivery'] ?? '');
                return !in_array($est, ['entregado', 'fallido', 'cancelado'], true); 
            }));
            $cantHistorial = count(array_filter($misEnv, function($e) { 
                $est = strtolower($e['estado_delivery'] ?? '');
                return in_array($est, ['entregado', 'fallido', 'cancelado'], true); 
            }));
            $cantDisponibles = count($dispEnv);
        } catch (Throwable $e) {}
    }
}

$rolLabel = ($rolPanelStaff === 'cajero') ? 'Cajero' : 'Repartidor';
?>
<script src="Scripts/pagination.js?v=90"></script>
<script src="Scripts/normalizador-modales.js?v=90" defer></script>
<link rel="stylesheet" href="Styles/Vistas/Staff/partials/staff_sidebar.css?v=90">

<div class="staff-sidebar-overlay" id="staffSidebarOverlay"></div>

<aside class="staff-sidebar" id="staffSidebar" aria-label="Navegación del personal">
    <!-- Header Móvil (Imagen 5) -->
    <!-- RONDA 43 (QA-192): el encabezado movil dice "La Caserita" en todos
         los roles (antes: el nombre de quien inicio sesion). El fondo con
         el usuario y "Salir" se mantiene como esta (imagen 152).
         RONDA 44 (QA-199): el logo de La Caserita (antes el icono de usuario). -->
    <div class="sidebar-header-mobile">
        <div class="sidebar-mobile-heading">
            <img src="Images/logo.png" alt="La Caserita" class="sidebar-mobile-brand-img">
            <span>La Caserita</span>
        </div>
        <button type="button" class="sidebar-close-btn btn-close-universal" id="staffSidebarClose" aria-label="Cerrar Menú"><span class="x-glyph" aria-hidden="true">&times;</span></button>
    </div>

    <!-- Brand Desktop -->
    <a href="index.php?action=<?= ($rolPanelStaff === 'repartidor') ? 'panel_repartidor' : 'panel_cajero'; ?>" class="sidebar-brand hide-on-mobile">
        <img src="Images/logo_backup.png" alt="La Caserita" class="sidebar-brand-img">
        <div class="sidebar-brand-text">
            <span>La Caserita</span>
        </div>
    </a>

    <!-- Menú de Navegación -->
    <nav class="sidebar-nav">
        <div class="sidebar-nav-title">OPERACIONES</div>
        <ul class="sidebar-menu">
            <?php if ($rolPanelStaff === 'cajero'): ?>
                <li>
                    <a href="index.php?action=panel_cajero" class="sidebar-link <?= ($paginaPanelStaff === 'caja') ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        Dashboard de caja
                    </a>
                </li>
                <li>
                    <a href="index.php?action=pos" class="sidebar-link <?= ($paginaPanelStaff === 'pos') ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                            <line x1="8" y1="21" x2="16" y2="21"></line>
                            <line x1="12" y1="17" x2="12" y2="21"></line>
                        </svg>
                        Caja POS
                    </a>
                </li>
                    <li>
                      <a href="index.php?action=productos_cajero" class="sidebar-link <?= ($paginaPanelStaff === 'productos') ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                        Productos
                      </a>
                    </li>
                    <li>
                      <a href="index.php?action=logistica_cajero" class="sidebar-link <?= ($paginaPanelStaff === 'logistica') ? 'active' : ''; ?>">
                        <svg class="icon-fill" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 640 512" fill="currentColor" aria-hidden="true"><path d="M48 0C21.5 0 0 21.5 0 48V368c0 26.5 21.5 48 48 48H64c0 53 43 96 96 96s96-43 96-96H384c0 53 43 96 96 96s96-43 96-96h32c17.7 0 32-14.3 32-32s-14.3-32-32-32V288 256 237.3c0-17-6.7-33.3-18.7-45.3L512 114.7c-12-12-28.3-18.7-45.3-18.7H416V48c0-26.5-21.5-48-48-48H48zM416 160h50.7L544 237.3V256H416V160zM112 416a48 48 0 1 1 96 0 48 48 0 1 1 -96 0zm368-48a48 48 0 1 1 0 96 48 48 0 1 1 0-96z"/></svg>
                        Logística y Despacho
                      </a>
                    </li>
                <li>
                    <a href="index.php?action=arqueo_caja" class="sidebar-link <?= ($paginaPanelStaff === 'arqueo') ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 16l3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1z"></path>
                            <path d="M2 16l3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1z"></path>
                            <path d="M7 21h10"></path>
                            <path d="M12 3v18"></path>
                            <path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"></path>
                        </svg>
                        Arqueo de caja
                    </a>
                </li>
                <li>
                    <a href="index.php?action=historial_pos" class="sidebar-link <?= ($paginaPanelStaff === 'historial') ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Historial de ventas
                    </a>
                </li>
            <?php elseif ($rolPanelStaff === 'repartidor'): ?>
                <li>
                    <a href="index.php?action=panel_repartidor&tab=assigned" class="sidebar-link <?= ($paginaPanelStaff === 'entregas' && ($activeTab === 'assigned' || ($activeTab === 'detail' && ($_GET['origen'] ?? 'assigned') === 'assigned'))) ? 'active' : ''; ?>">
                        <svg class="icon-fill" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 640 512" fill="currentColor" aria-hidden="true"><path d="M48 0C21.5 0 0 21.5 0 48V368c0 26.5 21.5 48 48 48H64c0 53 43 96 96 96s96-43 96-96H384c0 53 43 96 96 96s96-43 96-96h32c17.7 0 32-14.3 32-32s-14.3-32-32-32V288 256 237.3c0-17-6.7-33.3-18.7-45.3L512 114.7c-12-12-28.3-18.7-45.3-18.7H416V48c0-26.5-21.5-48-48-48H48zM416 160h50.7L544 237.3V256H416V160zM112 416a48 48 0 1 1 96 0 48 48 0 1 1 -96 0zm368-48a48 48 0 1 1 0 96 48 48 0 1 1 0-96z"/></svg>
                        Asignados
                        <span class="sidebar-badge"><?= $cantAsignados ?></span>
                    </a>
                </li>
                <li>
                    <a href="index.php?action=panel_repartidor&tab=available" class="sidebar-link <?= ($paginaPanelStaff === 'entregas' && ($activeTab === 'available' || ($activeTab === 'detail' && ($_GET['origen'] ?? '') === 'available'))) ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Tomar pedidos
                        <span class="sidebar-badge"><?= $cantDisponibles ?></span>
                    </a>
                </li>
                <li>
                    <a href="index.php?action=panel_repartidor&tab=history" class="sidebar-link <?= ($paginaPanelStaff === 'entregas' && ($activeTab === 'history' || ($activeTab === 'detail' && ($_GET['origen'] ?? '') === 'history'))) ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Historial
                        <span class="sidebar-badge"><?= $cantHistorial ?></span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- RONDA 43 (QA-194): boton para plegar el menu (solo iconos) o
         desplegarlo (iconos + texto). Solo en escritorio; en movil el menu
         es un cajon. RONDA 62: tambien en el POS (sidebar fijo como las
         demas vistas, sin hamburguesa en escritorio). -->
    <button type="button" class="sidebar-collapse-btn" aria-label="Contraer menú" title="Contraer menú">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="11 17 6 12 11 7"></polyline><polyline points="18 17 13 12 18 7"></polyline></svg>
        <span>Contraer menú</span>
    </button>

    <!-- Footer Sidebar (Estilo Referencia: Avatar, Nombre, Rol, Salir) -->
    <div class="sidebar-footer-user">
        <a href="<?= htmlspecialchars($rutaPerfilPanelStaff) ?>" class="sidebar-user-info" aria-label="Ir a mi perfil" title="Mi perfil">
            <div class="sidebar-user-avatar">
                <?= strtoupper(substr($nombrePanelStaff, 0, 1)); ?>
            </div>
            <div class="sidebar-user-meta">
                <span class="sidebar-user-name"><?= $nombrePanelStaff; ?></span>
                <span class="sidebar-user-role"><?= htmlspecialchars(strtolower($rolLabel ?: 'personal')); ?></span>
            </div>
        </a>
        <a href="index.php?action=logout" class="sidebar-user-exit" title="Cerrar sesión">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"></path>
                <polyline points="10 17 15 12 10 7"></polyline>
                <line x1="15" y1="12" x2="3" y2="12"></line>
            </svg>
            <span>Salir</span>
        </a>
    </div>
</aside>

<script src="Scripts/Vistas/Staff/partials/staff_sidebar.js?v=90"></script>
<script src="Scripts/sidebar-collapse.js?v=90"></script>
<script src="Scripts/table-kebab-menu.js?v=90" defer></script>
<script>
// Cierre automático por inactividad para proteger las operaciones del personal.
(function () {
    const LIMITE_INACTIVIDAD = 30 * 60 * 1000;
    let temporizador;
    const reiniciar = function () {
        clearTimeout(temporizador);
        temporizador = setTimeout(function () {
            window.location.href = 'index.php?action=logout&motivo=inactividad';
        }, LIMITE_INACTIVIDAD);
    };
    ['pointerdown', 'keydown', 'touchstart'].forEach(function (evento) {
        document.addEventListener(evento, reiniciar, { passive: true });
    });
    reiniciar();
})();
</script>
