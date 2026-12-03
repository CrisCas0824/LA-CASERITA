<?php
    require_once 'Core/ajaxHelper.php';
    if(session_status() == PHP_SESSION_NONE){
        session_start(); 
    }
    if(!isset($_SESSION['usuario_id'])){
        header('Location: index.php?action=login');
        exit(); 
    }
    if($_SESSION['usuario_rol'] !== 'admin'){
        header('Location: index.php?action=home_usuario');
        exit();
    }
    $nombre = htmlspecialchars($_SESSION['usuario_nombre']);
    $flash_success = $_SESSION['flash_success'] ?? null;
    $flash_error = $_SESSION['flash_error'] ?? null;
    unset($_SESSION['flash_success'], $_SESSION['flash_error']);

    if(!isset($usuarios)){
        $usuarios = [];
    }

    $total_usuarios = isset($total_usuarios) ? (int)$total_usuarios : count($usuarios);
    $activos = isset($activos) ? (int)$activos : 0;
    $admin = isset($admin) ? (int)$admin : 0;
    $desactivados = isset($desactivados) ? (int)$desactivados : 0;
    $cajeros = isset($cajeros) ? (int)$cajeros : 0;
    $repartidores = isset($repartidores) ? (int)$repartidores : 0;
    $clientes = isset($clientes) ? (int)$clientes : 0;
    $csrf_token = isset($csrf_token) ? $csrf_token : ($_SESSION['csrf_token'] ?? '');
?>
<?php if (!AjaxHelper::isAjax()):?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios — Admin</title>
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="stylesheet" href="Styles/global.css?v=90">
    <link rel="stylesheet" href="Styles/styles-home.css?v=90">
    <link rel="stylesheet" href="Styles/styles-users-admin.css?v=90">
    <link rel="stylesheet" href="Styles/admin-spa.css?v=90">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK" crossorigin="anonymous"></script>
    <script src="Scripts/admin-spa.js?v=90" defer></script>
</head>
<body>
    
    <div class="admin-layout">
        <?php include __DIR__ . '/../Admin/partials/admin_sidebar.php'; ?>

        
        <div class="admin-main">
            
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button type="button" class="admin-hamburger-btn hide-on-desktop" id="openAdminSidebar" aria-label="Abrir Menú">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <div class="admin-topbar-brand">
                        <span class="brand-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        </span>
                        <span class="brand-title">Usuarios</span>
                    </div>
                </div>
                <div class="admin-topbar-actions">
                    <?php include __DIR__ . '/../Admin/partials/admin_topbar_actions.php'; ?>
                </div>
            </header>

            <div id="admin-container">
<?php endif; ?>

    <div class="main-content" style="padding-top: 30px; padding-bottom: 50px;">
        <div class="container-admin admin-fullwidth">
            <?php if ($flash_success || $flash_error): 
                $esError = !empty($flash_error);
                $msgFlash = $flash_error ?: $flash_success;
            ?>
                <!-- QA-19/QA-38: datos flash para Scripts/flash-toast.js (sin JS inline). -->
                <div id="flashToastData" hidden data-tipo="<?= $esError ? 'error' : 'success'; ?>" data-mensaje="<?= htmlspecialchars($msgFlash, ENT_QUOTES, 'UTF-8'); ?>"></div>
                <script src="Scripts/flash-toast.js?v=90"></script>
            <?php endif; ?>

            <!-- TARJETAS FUNCIONALES SIN ICONOS: TOTAL, ACTIVOS, INACTIVOS, ADMINS, CAJA POS, REPARTIDOR, CLIENTE -->
            <div class="stats-grid users-stats-grid">
                <div class="stat-card active-stat-card" id="cardFilterTotal" onclick="filtrarUsuariosPor('todos')" title="Ver todos los usuarios">
                    <div class="stat-info">
                        <h3>Total</h3>
                        <p><?php echo $total_usuarios; ?></p>
                    </div>
                </div>
                <div class="stat-card" id="cardFilterActivos" onclick="filtrarUsuariosPor('activos')" title="Filtrar usuarios activos">
                    <div class="stat-info">
                        <h3>Activos</h3>
                        <p><?php echo $activos; ?></p>
                    </div>
                </div>
                <div class="stat-card" id="cardFilterInactivos" onclick="filtrarUsuariosPor('inactivos')" title="Filtrar usuarios inactivos">
                    <div class="stat-info">
                        <h3>Inactivos</h3>
                        <p><?php echo $desactivados; ?></p>
                    </div>
                </div>
                <div class="stat-card" id="cardFilterAdmins" onclick="filtrarUsuariosPor('admins')" title="Filtrar administradores">
                    <div class="stat-info">
                        <h3>Admins</h3>
                        <p><?php echo $admin; ?></p>
                    </div>
                </div>
                <div class="stat-card" id="cardFilterCajeros" onclick="filtrarUsuariosPor('cajeros')" title="Filtrar cajeros POS">
                    <div class="stat-info">
                        <h3>Caja POS</h3>
                        <p><?php echo $cajeros; ?></p>
                    </div>
                </div>
                <div class="stat-card" id="cardFilterRepartidores" onclick="filtrarUsuariosPor('repartidores')" title="Filtrar repartidores">
                    <div class="stat-info">
                        <h3>Repartidor</h3>
                        <p><?php echo $repartidores; ?></p>
                    </div>
                </div>
                <div class="stat-card" id="cardFilterClientes" onclick="filtrarUsuariosPor('clientes')" title="Filtrar clientes">
                    <div class="stat-info">
                        <h3>Cliente</h3>
                        <p><?php echo $clientes; ?></p>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                    <h2>Lista de Usuarios</h2>
                    <div class="panel-filters" style="display: flex; gap: 10px; align-items: center;">
                        <input type="text" id="searchUser" class="search-input" placeholder="Buscar por nombre o correo...">
                        <button type="button" class="btn btn-primary" onclick="abrirModalUsuario('nuevo')" style="background: #15803d; color: #ffffff; border: none; font-weight: 700; padding: 8px 16px; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; font-size: 0.88rem; box-shadow: 0 2px 8px rgba(21,128,61,0.25); white-space: nowrap;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                            <span>Crear Usuario</span>
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table" id="usersTable">
                        <thead>
                            <tr>
                                <th>USUARIO</th>
                                <th>CORREO</th>
                                <th>TELÉFONO</th>
                                <th>ROL</th>
                                <th>ESTADO</th>
                                <th>REGISTRO</th>
                                <th style="width: 48px; text-align: center;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $u): 
                                $rol = isset($u['rol']) ? strtolower($u['rol']) : 'cliente';
                                $rolNombre = 'Cliente';
                                if ($rol === 'admin') $rolNombre = 'Administrador';
                                elseif ($rol === 'cajero') $rolNombre = 'Cajero POS';
                                elseif ($rol === 'repartidor') $rolNombre = 'Repartidor Delivery';

                                $activo = isset($u['activo']) ? (int)$u['activo'] : 1;
                                $totalActividad = (int)($u['total_actividad'] ?? 0);
                                $tieneActividad = $totalActividad > 0;
                                $esPropiaCuenta = ((int)$_SESSION['usuario_id'] === (int)$u['id_usuario']);
                                $nombreCompleto = trim($u['nombre'] . ' ' . $u['apellido']);
                                $searchData = strtolower($nombreCompleto . ' ' . $u['correo'] . ' ' . ($u['telefono'] ?? '') . ' #' . $u['id_usuario']);
                                // QA-18: solo los campos que usa el modal de edición. $u viene de
                                // SELECT u.* e incluye el hash de contraseña: nunca se incrusta
                                // el registro completo en el HTML.
                                $uSeguro = [
                                    'id_usuario' => (int)$u['id_usuario'],
                                    'nombre' => $u['nombre'] ?? '',
                                    'apellido' => $u['apellido'] ?? '',
                                    'correo' => $u['correo'] ?? '',
                                    'telefono' => $u['telefono'] ?? '',
                                    'rol' => $rol,
                                    'activo' => $activo,
                                ];
                            ?>
                            <tr class="user-row" 
                                data-id="<?= $u['id_usuario']; ?>" 
                                data-estado="<?= $activo === 1 ? 'activo' : 'inactivo'; ?>" 
                                data-rol="<?= htmlspecialchars($rol); ?>" 
                                data-search="<?= htmlspecialchars($searchData); ?>">
                                <td>
                                    <div class="user-avatar-group">
                                        <div class="avatar"><?php echo strtoupper(substr($u['nombre'], 0, 1)); ?></div>
                                        <div class="user-details">
                                            <strong><?php echo htmlspecialchars($nombreCompleto); ?></strong>
                                            <span class="user-id">ID: #<?php echo $u['id_usuario']; ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($u['correo']); ?></td>
                                <td><?php echo htmlspecialchars($u['telefono'] ?? '-'); ?></td>
                                <td>
                                    <!-- ROL SIN BACKGROUND NI COLOR -->
                                    <span style="font-weight: 600; color: #0f172a; font-size: 0.875rem;"><?= $rolNombre; ?></span>
                                </td>
                                <td>
                                    <span class="status-pill <?= $activo === 1 ? 'activo' : 'inactivo'; ?>">
                                        <?= $activo === 1 ? 'Activo' : 'Inactivo'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($u['fecha_registro'])); ?></td>
                                <td class="actions-col" style="text-align: right; white-space: nowrap;">
                                    <div class="table-kebab-container">
                                        <button type="button" class="table-kebab-btn" aria-label="Acciones de usuario" title="Opciones">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                                        </button>
                                        <div class="table-kebab-menu">
                                            <button type="button" class="table-kebab-item" data-accion-usuario="editar" data-usuario='<?= htmlspecialchars(json_encode($uSeguro, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8'); ?>'>
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                                Editar
                                            </button>
                                            <?php if (!$esPropiaCuenta): ?>
                                                <!-- RONDA 74: Desactivar/Activar sale siempre (antes
                                                     solo salia si el usuario tenia actividad, y si
                                                     no la tenia solo salia Eliminar). Ahora se puede
                                                     desactivar a cualquiera, y Eliminar solo sale
                                                     si no tiene actividad (no se puede borrar a
                                                     alguien con historial). -->
                                                <?php if ($activo === 1): ?>
                                                    <!-- RONDA 77: Desactivar en rojo (danger),
                                                         igual que en Proveedores y Productos. -->
                                                    <button type="button" class="table-kebab-item danger" data-accion-usuario="toggle" data-id-usuario="<?= (int)$u['id_usuario']; ?>" data-nuevo-estado="0" data-nombre="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                                                        Desactivar
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" class="table-kebab-item" data-accion-usuario="toggle" data-id-usuario="<?= (int)$u['id_usuario']; ?>" data-nuevo-estado="1" data-nombre="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="16 9 10 15 8 13"/></svg>
                                                        Activar
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (!$tieneActividad): ?>
                                                    <button type="button" class="table-kebab-item danger" data-accion-usuario="eliminar" data-id-usuario="<?= (int)$u['id_usuario']; ?>" data-nombre="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                                        Eliminar
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr id="noUsersRow" style="<?= empty($usuarios) ? '' : 'display:none;'; ?>">
                                <td colspan="7" class="text-center" style="padding: 40px; color:#64748b; text-align:center;">No se encontraron usuarios coincidentes.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL CREAR / EDITAR USUARIO -->
    <div class="modal-overlay" id="modalUsuario">
        <div class="modal-content">
            <div class="modal-header">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" class="btn-modal-back" id="btnBackModalUsuario" onclick="regresarAModalDetalles()" title="Volver" style="display: none;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    </button>
                    <h3 id="modalUsuarioTitle" style="margin: 0;">Crear Administrador</h3>
                </div>
                <!-- RONDA 75: la X es igual a la del login: el × va en un
                     <span class="x-glyph">; en hover solo gira el glifo, el
                     círculo queda quieto. Antes era un SVG. -->
                <button type="button" class="modal-close" onclick="cerrarModalUsuario()" aria-label="Cerrar">
                    <span class="x-glyph" aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formUsuario" method="POST" action="index.php?action=crear_administrador">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="id_usuario" id="formIdUsuario" value="">
                    
                    <div class="form-grid">
                        <div class="grupo">
                            <label class="label">Nombre *</label>
                            <input type="text" name="nombre" id="formNombre" class="input-modern" required>
                        </div>
                        <div class="grupo">
                            <label class="label">Apellido</label>
                            <input type="text" name="apellido" id="formApellido" class="input-modern">
                        </div>
                    </div>

                    <div class="grupo">
                        <label class="label">Correo Electrónico *</label>
                        <input type="email" name="correo" id="formCorreo" class="input-modern" required>
                    </div>

                    <div class="grupo">
                        <label class="label">Teléfono</label>
                        <input type="text" name="telefono" id="formTelefono" class="input-modern">
                    </div>

                    <div class="form-grid">
                        <div class="grupo">
                            <label class="label">Rol</label>
                            <select name="rol" id="formRol" class="input-modern">
                                <option value="admin">Administrador</option>
                                <option value="cajero">Cajero POS</option>
                                <option value="repartidor">Repartidor Delivery</option>
                                <option value="cliente">Cliente</option>
                            </select>
                            <small class="helper-text" id="rolHelper">Por seguridad, crearás un Administrador.</small>
                        </div>
                        <div class="grupo" id="estadoGroup" style="display:none;">
                            <label class="label">Estado</label>
                            <select name="activo" id="formActivo" class="input-modern">
                                <option value="1">Activo</option>
                                <option value="0">Desactivado</option>
                            </select>
                        </div>
                    </div>

                    <!-- RONDA 74: al editar, la contraseña no se muestra (esta
                         cifrada y no se puede ver). Si el admin necesita
                         cambiarla, marca esta casilla y aparecen los campos
                         con la misma validacion que al crear. Sin marcarla,
                         la contraseña no cambia. -->
                    <div class="grupo" id="cambiarPassGroup" style="display: none;">
                        <label style="display: flex; align-items: center; gap: 8px; font-weight: 600; color: #334155; font-size: 0.9rem; cursor: pointer;">
                            <input type="checkbox" id="chkCambiarPass" onchange="toggleCambiarPassUsuario(this.checked)" style="width: 18px; height: 18px; accent-color: #15803d;">
                            Cambiar contraseña
                        </label>
                    </div>
                    <div id="passwordSection">
                        <div class="grupo">
                            <label class="label" id="passwordLabel">Contraseña *</label>
                            <!-- RONDA 84: el candado a la izquierda de la contrasena,
                                 igual que en el registro desde el login. -->
                            <div class="user-pass-wrap">
                                <span class="user-pass-lock" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg></span>
                                <input type="password" name="password" id="formPassword" class="input-modern" required autocomplete="new-password" oninput="validarPasswordUsuario(this.value)" onfocus="mostrarRequisitosPassUsuario()" onblur="ocultarRequisitosPassUsuario()">
                                <button type="button" class="user-pass-toggle" onclick="toggleUserPass('formPassword', this)" aria-label="Mostrar u ocultar contraseña">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </button>
                            </div>
                            <!-- RONDA 71: la lista de requisitos de la contraseña.
                                 Antes el modal Crear Usuario no validaba nada:
                                 aceptaba cualquier contraseña. Ahora es igual
                                 que el registro desde el login. -->
                            <div class="user-pass-checklist-card" id="userPassChecklist" style="display: none;">
                                <div class="user-pass-checklist-title">La contraseña debe tener:</div>
                                <div class="user-pass-checklist-item" id="userChkMinChar">
                                    <span class="user-chk-icon"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
                                    <span class="user-chk-text">Mínimo 8 caracteres</span>
                                </div>
                                <div class="user-pass-checklist-item" id="userChkUpper">
                                    <span class="user-chk-icon"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
                                    <span class="user-chk-text">Al menos 1 letra mayúscula</span>
                                </div>
                                <div class="user-pass-checklist-item" id="userChkNum">
                                    <span class="user-chk-icon"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
                                    <span class="user-chk-text">Al menos 1 número</span>
                                </div>
                                <div class="user-pass-checklist-item" id="userChkSpecial">
                                    <span class="user-chk-icon"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
                                    <span class="user-chk-text">Al menos 1 carácter especial (@, #, $, %, etc.)</span>
                                </div>
                            </div>
                        </div>

                        <div class="grupo" id="confirmPasswordGroup">
                            <label class="label">Confirmar Contraseña *</label>
                            <!-- RONDA 85: Confirmar lleva un icono de estado a la
                                 izquierda (igual que el registro): check gris si
                                 esta vacio, check verde si coincide, X roja si
                                 no. La Contraseña si lleva el candado (R84). -->
                            <div class="user-pass-wrap">
                                <span class="user-pass-status" id="userConfirmIcon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></span>
                                <input type="password" name="confirm_password" id="formConfirmPassword" class="input-modern" required autocomplete="new-password" oninput="validarConfirmUsuario()">
                                <button type="button" class="user-pass-toggle" onclick="toggleUserPass('formConfirmPassword', this)" aria-label="Mostrar u ocultar contraseña">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </button>
                            </div>
                            <div id="userConfirmFeedback" class="user-confirm-msg" style="display: none;"></div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary" id="btnSubmitUsuario">Guardar Administrador</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL CONFIRMAR ACTIVAR / INACTIVAR USUARIO -->
    <!-- RONDA 74: sin X y con boton Cerrar (regla QA-82: los modales con
         boton de cerrar no llevan X). Estilo igual al de proveedores:
         icono centrado, titulo, mensaje y dos botones. -->
    <div class="modal-overlay" id="modalConfirmarEstadoUser">
        <div class="modal-content" style="max-width: 440px; text-align: center; padding: 28px 24px; position: relative;">
            <div style="width: 58px; height: 58px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px auto;" id="confEstadoUserIconWrapper">
                <svg id="confEstadoUserIcon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></svg>
            </div>
            <h3 id="confEstadoUserTitulo" style="margin: 0 0 8px; color: #0f172a; font-size: 1.2rem;">Inactivar usuario</h3>
            <p id="confEstadoUserMensaje" style="margin: 0 0 22px; color: #64748b; font-size: 0.92rem;">¿Confirmas inactivar a este usuario?</p>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button type="button" class="modal-confirm-cancel" onclick="cerrarModalConfirmarEstado()">Cancelar</button>
                <!-- RONDA 77: botones equilibrados como el modal
                     "Vaciar carrito": sin flex:1, los dos con el mismo
                     ancho de relleno. Antes el de confirmar ocupaba
                     casi todo el ancho y Cerrar quedaba chico. -->
                <button type="button" class="btn" id="confBtnProcederEstado" onclick="ejecutarCambioEstadoUsuario()" style="padding: 10px 22px; border-radius: 8px; color: #ffffff; border: none; font-weight: 700; cursor: pointer;">Proceder</button>
            </div>
        </div>
    </div>

    <!-- MODAL CONFIRMAR ELIMINAR USUARIO (SIN ACTIVIDAD) -->
    <!-- RONDA 74: sin X y con boton Cerrar, igual que el de Inactivar. -->
    <div class="modal-overlay" id="modalConfirmarEliminarUser">
        <div class="modal-content" style="max-width: 440px; text-align: center; padding: 28px 24px; position: relative;">
            <div style="width: 58px; height: 58px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px auto;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
            </div>
            <h3 style="margin: 0 0 8px; color: #0f172a; font-size: 1.2rem;">Eliminar usuario</h3>
            <p id="confEliminarUserMensaje" style="margin: 0 0 22px; color: #64748b; font-size: 0.92rem;">¿Confirmas eliminar permanentemente a este usuario? Esta acción no se puede deshacer.</p>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button type="button" class="modal-confirm-cancel" onclick="cerrarModalEliminarUsuario()">Cancelar</button>
                <button type="button" class="btn" id="confBtnProcederEliminar" onclick="ejecutarEliminacionUsuario()" style="padding: 10px 22px; border-radius: 8px; background: #dc2626; color: #ffffff; border: none; font-weight: 700; cursor: pointer;">Sí, eliminar</button>
            </div>
        </div>
    </div>

    <!-- MODAL DETALLES USUARIO -->
    <div class="modal-overlay" id="modalDetallesUsuario">
        <div class="modal-content" style="max-width: 460px;">
            <div class="modal-header">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" class="btn-modal-back" onclick="cerrarModalDetalles()" title="Volver">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    </button>
                    <h3 style="margin: 0;">Ficha de Usuario</h3>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalDetalles()" aria-label="Cerrar">
                    <span class="x-glyph" aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="detallesUsuarioBody"></div>
        </div>
    </div>

    <script src="Scripts/users-admin.js?v=90"></script>

    <!-- QA-204: datos del servidor para usuarios_admin.js (sin JS inline). -->
    <div id="usuariosConfigData" hidden data-csrf="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>"></div>
    <script src="Scripts/Vistas/Admin/usuarios_admin.js?v=90"></script>

<?php if (!AjaxHelper::isAjax()): ?>
            </div>
        </div>
    </div>
</body>
</html>
<?php endif; ?>

