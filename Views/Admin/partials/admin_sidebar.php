<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    return;
}
$currentPage = $_GET['action'] ?? 'home_admin';
$adminNombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
$adminInicial = strtoupper(substr($adminNombre, 0, 1));
?>

<script src="Scripts/normalizador-modales.js?v=90" defer></script>
<script src="Scripts/table-kebab-menu.js?v=90" defer></script>

<div class="admin-sidebar-overlay" id="adminSidebarOverlay"></div>

<aside class="admin-sidebar" id="adminSidebar">
    <!-- Header Móvil -->
    <!-- RONDA 43 (QA-192): dice "La Caserita" en todos los roles (antes:
         "Panel ERP (Admin)"). RONDA 44 (QA-199): el logo de La Caserita
         (antes el icono de usuario). -->
    <div class="sidebar-header-mobile hide-on-desktop">
        <div class="sidebar-mobile-heading">
            <img src="Images/logo.png" alt="La Caserita" class="sidebar-mobile-brand-img">
            <span>La Caserita</span>
        </div>
        <button type="button" class="sidebar-close-btn" id="closeAdminSidebar" aria-label="Cerrar Menú"><span class="x-glyph" aria-hidden="true">&times;</span></button>
    </div>
    <!-- Brand Desktop -->
    <a href="index.php?action=dashboard_ganancias" class="sidebar-brand hide-on-mobile">
        <img src="Images/logo_backup.png" alt="La Caserita" class="sidebar-brand-img">
        <div class="sidebar-brand-text">
            <span>La Caserita</span>
        </div>
    </a>

    <!-- Menú de Navegación ERP -->
    <nav class="sidebar-nav">
        <div class="sidebar-nav-title sidebar-mobile-menu-title">MENÚ PRINCIPAL</div>
        <div class="sidebar-nav-title">ANÁLISIS</div>
        <ul class="sidebar-menu">
            <li>
                <a href="index.php?action=dashboard_ganancias" class="sidebar-link <?= $currentPage === 'dashboard_ganancias' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                    Dashboard Financiero
                </a>
            </li>
            <li>
                <a href="index.php?action=reportes_admin" class="sidebar-link <?= $currentPage === 'reportes_admin' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="18" x2="8" y2="12"></line><line x1="12" y1="18" x2="12" y2="9"></line><line x1="16" y1="18" x2="16" y2="15"></line></svg>
                    Reportes
                </a>
            </li>
        </ul>
        <div class="sidebar-nav-title">OPERACIONES</div>
        <ul class="sidebar-menu">
            <li>
                <a href="index.php?action=ventas_admin" class="sidebar-link <?= $currentPage === 'ventas_admin' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                    Ventas
                </a>
            </li>
            <li>
                <a href="index.php?action=caja_admin" class="sidebar-link <?= $currentPage === 'caja_admin' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                    Supervisión de caja
                </a>
            </li>
            <li>
                <a href="index.php?action=compras_admin" class="sidebar-link <?= $currentPage === 'compras_admin' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><path d="M17 13V7"></path><path d="m14 10 3-3 3 3"></path><rect x="2" y="10" width="12" height="4" rx="1"></rect><path d="M3 14v6a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-6"></path><line x1="6.5" y1="17" x2="9.5" y2="17"></line></svg>
                    Compras y Reposición
                </a>
            </li>
            <li>
                <a href="index.php?action=delivery_admin" class="sidebar-link <?= $currentPage === 'delivery_admin' ? 'active' : ''; ?>">
                    <svg class="icon-fill" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 640 512" fill="currentColor" aria-hidden="true"><path d="M48 0C21.5 0 0 21.5 0 48V368c0 26.5 21.5 48 48 48H64c0 53 43 96 96 96s96-43 96-96H384c0 53 43 96 96 96s96-43 96-96h32c17.7 0 32-14.3 32-32s-14.3-32-32-32V288 256 237.3c0-17-6.7-33.3-18.7-45.3L512 114.7c-12-12-28.3-18.7-45.3-18.7H416V48c0-26.5-21.5-48-48-48H48zM416 160h50.7L544 237.3V256H416V160zM112 416a48 48 0 1 1 96 0 48 48 0 1 1 -96 0zm368-48a48 48 0 1 1 0 96 48 48 0 1 1 0-96z"/></svg>
                    Logística y Despacho
                </a>
            </li>
        </ul>
        <div class="sidebar-nav-title">INVENTARIO</div>
        <ul class="sidebar-menu">
            <li>
                <a href="index.php?action=inventario" class="sidebar-link sidebar-link-subitem <?= ($currentPage === 'inventario' || $currentPage === 'productos_admin') ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                    Productos
                </a>
            </li>
            <li>
                <a href="index.php?action=categorias_admin" class="sidebar-link sidebar-link-subitem <?= $currentPage === 'categorias_admin' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    Subcategorías
                </a>
            </li>
            <li>
                <a href="index.php?action=kardex_admin" class="sidebar-link sidebar-link-subitem <?= $currentPage === 'kardex_admin' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                    Kardex Valorizado
                </a>
            </li>
            <li>
                <a href="index.php?action=proveedores_admin" class="sidebar-link sidebar-link-subitem <?= $currentPage === 'proveedores_admin' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 17h-6"></path><path d="M19 14v6"></path></svg>
                    Proveedores
                </a>
            </li>
        </ul>
        <div class="sidebar-nav-title">SISTEMA</div>
        <ul class="sidebar-menu">
            <li>
                <a href="index.php?action=carrusel_admin" class="sidebar-link <?= $currentPage === 'carrusel_admin' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                    Banners & Carrusel
                </a>
            </li>
            <li>
                <a href="index.php?action=usuarios_admin" class="sidebar-link <?= $currentPage === 'usuarios_admin' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    Gestión de Usuarios
                </a>
            </li>
            <li>
                <a href="index.php?action=configuracion_admin" class="sidebar-link <?= $currentPage === 'configuracion_admin' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                    Configuración
                </a>
            </li>
        </ul>
</nav>

    <!-- RONDA 43 (QA-194): boton para plegar el menu (solo iconos) o
         desplegarlo (iconos + texto). Solo en escritorio; en movil el menu
         es un cajon y en el POS se abre/cierra con la hamburguesa. -->
    <button type="button" class="sidebar-collapse-btn" aria-label="Contraer menú" title="Contraer menú">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="11 17 6 12 11 7"></polyline><polyline points="18 17 13 12 18 7"></polyline></svg>
        <span>Contraer menú</span>
    </button>

    <!-- Footer Sidebar (Estilo Referencia: Avatar, Nombre, Rol y Salir) -->
    <div class="sidebar-footer-user">
        <a href="index.php?action=mi_perfil_admin" class="sidebar-user-info" title="Mi Perfil">
            <div class="sidebar-user-avatar">
                <?= $adminInicial; ?>
            </div>
            <div class="sidebar-user-meta">
                <span class="sidebar-user-name"><?= htmlspecialchars($adminNombre ?: 'Admin'); ?></span>
                <span class="sidebar-user-role"><?= htmlspecialchars(strtolower($_SESSION['usuario_rol'] ?? 'administrador')); ?></span>
            </div>
        </a>
        <a href="index.php?action=logout" onclick="window.location.href='index.php?action=logout'; return false;" class="sidebar-user-exit" title="Cerrar sesión">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"></path>
                <polyline points="10 17 15 12 10 7"></polyline>
                <line x1="15" y1="12" x2="3" y2="12"></line>
            </svg>
            <span>Salir</span>
        </a>
    </div>
</aside>
<script src="Scripts/sidebar-collapse.js?v=90"></script>
