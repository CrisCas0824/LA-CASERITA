<?php

date_default_timezone_set('America/Lima');
error_reporting(E_ALL);
ini_set('display_errors', 0); 
ini_set('log_errors', 1); 

require_once __DIR__ . '/Core/AppLogger.php';
AppLogger::bootstrap(); 

require_once __DIR__ . '/Core/Security.php';
require_once __DIR__ . '/Core/Csrf.php';
require_once __DIR__ . '/Core/UploadHelper.php';
Security::bootstrap();

// APP_DEBUG (de .env) gobierna display_errors. En produccion debe
// ser 0: display_errors ya quedo en 0 arriba y aqui solo se abre a 1 cuando
// el entorno lo pide de forma explicita (APP_DEBUG=1). No tocar a mano.
if (Env::get('APP_DEBUG', '0') === '1') {
    ini_set('display_errors', '1');
}

require_once __DIR__ . '/Core/SessionManager.php';
session_set_save_handler(new DatabaseSessionHandler(), true);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
AppLogger::captureSessionUser();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// inactividad de 30 minutos: destruir la sesion y avisar antes de ir al login.
if (isset($_SESSION['usuario_id'])) {
    $ultimaActividad = (int)($_SESSION['last_activity'] ?? 0);
    if ($ultimaActividad > 0 && (time() - $ultimaActividad) > 1800) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
        $mensajeExp = 'Tu sesión expiró por inactividad. Haz clic en Continuar para volver a iniciar sesión.';
        $_SESSION['auth_error'] = $mensajeExp;

        $esAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos((string)$_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

        if ($esAjax) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status'          => 'error',
                'session_expired' => true,
                'message'         => $mensajeExp,
            ]);
            exit();
        }

        http_response_code(401);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">'
            . '<title>Sesión expirada - La Caserita</title></head>'
            . '<body style="margin:0;min-height:100vh;background:rgba(15,23,42,0.72);display:flex;align-items:center;justify-content:center;padding:16px;font-family:Inter,system-ui,-apple-system,sans-serif;">'
            . '<div style="background:#fff;border-radius:18px;width:min(420px,94vw);padding:28px 24px;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,0.3);">'
            . '<div style="width:58px;height:58px;border-radius:50%;background:#fef3c7;color:#b45309;display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;">'
            . '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>'
            . '</div>'
            . '<h3 style="margin:0 0 8px;font-size:1.25rem;font-weight:800;color:#0f172a;">Tu sesión expiró</h3>'
            . '<p style="margin:0 0 22px;font-size:0.92rem;color:#475569;line-height:1.5;">' . htmlspecialchars($mensajeExp, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<a href="index.php?action=login" style="display:block;width:100%;box-sizing:border-box;padding:12px 24px;border-radius:10px;background:#15803d;color:#fff;font-weight:700;font-size:0.95rem;text-decoration:none;">Continuar</a>'
            . '</div></body></html>';
        exit();
    }
}
$_SESSION['last_activity'] = time();

require_once 'Core/AuthMiddleware.php';

require_once 'Controllers/controllersUser.php';
require_once 'Controllers/controllersCategory.php';
require_once 'Controllers/controllersGrupMoment.php';
require_once 'Controllers/controllersProduct.php';
require_once 'Controllers/controllersInventory.php';
require_once 'Controllers/controllersCarrito.php';
require_once 'Controllers/controllersCuenta.php';
require_once 'Controllers/controllersDireccion.php';
require_once 'Controllers/controllersPedido.php';
require_once 'Controllers/controllersUserAdmin.php';
require_once 'Controllers/controllersCheckout.php';
require_once 'Controllers/controlador_punto_venta.php';
require_once 'Controllers/controllersAdminERP.php';
require_once 'Controllers/controllersRepartidor.php';
require_once 'Controllers/controllersPerfilStaff.php';

$controller = new UserController();
$catController = new ControllerCategory();
$grupController = new ControllerGrupMoment();
$producto = new controllerProducto();
$inventario = new ControllerInventario();
$controllerCarrito = new ControllerCarrito();
$userAdminController = new ControllerUserAdmin();
$cuentaController = new ControllerCuenta();
$direccionController = new ControllerDireccion();
$pedidoController = new ControllerPedido();
$checkoutController = new ControllerCheckout();
$posController = new ControladorPuntoVenta();
$adminERP = new ControllerAdminERP();
$repartidorController = new ControllerRepartidor();
$perfilStaffController = new ControllerPerfilStaff();

$action = isset($_GET['action']) ? trim($_GET['action']) : 'home_usuario';
$rolSesion = $_SESSION['usuario_rol'] ?? '';
$panelPorRol = [
    'admin' => 'dashboard_ganancias',
    'cajero' => 'panel_cajero',
    'repartidor' => 'panel_repartidor',
];
$rutaSeguraSesion = $panelPorRol[$rolSesion] ?? 'home_usuario';

// El personal trabaja exclusivamente desde su panel, nunca desde la tienda.
if ($action === 'home_usuario' && isset($panelPorRol[$rolSesion])) {
    header('Location: index.php?action=' . $rutaSeguraSesion);
    exit();
}

$rutasPublicas = [
    'home_usuario',
    'detalle_producto',
    'ver_categoria',
    // pagina estatica de Terminos y Condiciones,
    // publica como el home (sin login ni BD).
    'terminos_condiciones',
    // paginas de Ayuda del pie, publicas como Terminos.
    'preguntas_frecuentes',
    'zonas_delivery',
    'preferencias_cookies',
    'agregar_carrito',
    'listar_carrito',
    'actualizar_carrito',
    'eliminar_carrito',
    'vaciar_carrito',
    'login',
    'login_google',
    'registro',
    'recuperar',
    'verificar_pin',
    'reenviar_pin',
    'nueva_password',
    'pos_escaner_movil',
    'pos_escanear_movil',
    'pos_validar_emparejamiento',
    'pos_estado_sesion',
    'pos_escaneos_pendientes',
    'logout',
    // el webhook de MercadoPago no tiene sesion web; se autentica
    // por firma HMAC (ver ControllerPedido::mercadopagoWebhook).
    'mercadopago_webhook',
];

$rutasAdmin = [
    'home_admin',
    'usuarios_admin',
    'mi_perfil_admin',
    'actualizar_perfil_admin',
    'cambiar_password_admin',
    'verificar_password_actual_admin',
    'crear_administrador',
    'crear_cajero',
    'crear_repartidor',
    'actualizar_usuario',
    'cambiar_estado_usuario',
    'eliminar_usuario',
    'crear_categoria',
    'actualizar_categoria',
    'toggle_categoria',
    'toggle_grupo',
    'crear_producto',
    'eliminar_producto',
    'actualizar_producto',
    'toggle_status',
    'categorias_admin',
    'productos_admin',
    'inventario',
    'reponer_stock',
    'ventas_admin',
    'detalle_pedido_admin',
    'actualizar_estado_pedido',
    'caja_admin',
    // ERP Modules
    'dashboard_ganancias',
    'reportes_admin',
    'exportar_reporte_ventas',
    'configuracion_admin',
    'guardar_configuracion',
    'kardex_admin',
    'ajustar_kardex',
    'compras_admin',
    'proveedores_admin',
    'guardar_proveedor',
    'actualizar_proveedor',
    'toggle_proveedor',
    'eliminar_proveedor',
    'guardar_compra',
    'delivery_admin',
    'delivery_admin_datos',
    'asignar_repartidor',
    'actualizar_estado_delivery',
    'guardar_carrusel',
    'carrusel_admin',
    // rutas de caja por logica normal (la vista caja_admin sigue
    // siendo solo lectura y no renderiza estos botones; las rutas existen
    // para el cierre de sesiones heredadas y el uso por POST directo).
    'apertura_caja',
    'cierre_caja',
    'movimiento_caja',
    // bandeja de verificacion de pagos.
    'verificacion_pagos',
    'aprobar_verificacion_pago',
    'rechazar_verificacion_pago',
];

$rutasCajero = [
    'panel_cajero',
    'productos_cajero',
    'logistica_cajero',
    'logistica_detalle_cajero',
    'logistica_estado_cajero',
    'logistica_asignar_cajero',
    'arqueo_caja',
    'abrir_caja_cajero',
    'movimiento_caja_cajero',
    'cerrar_caja_cajero',
    'pos',
    'historial_pos',
    'pos_generar_qr',
    'pos_validar_emparejamiento',
    'pos_estado_sesion',
    'pos_escanear_producto',
    'pos_actualizar_cantidad',
    'pos_procesar_venta',
    'pos_buscar_productos',
    'pos_consultar_dni',
    'pos_escaneos_pendientes',
    'pos_escaner_movil',
    'pos_escanear_movil',
    'pos_abrir_lector_celular',
];

$rutasRepartidor = [
    'panel_repartidor',
    'actualizar_entrega_repartidor',
    'tomar_entrega_repartidor',
    'editar_incidencia_repartidor',
];

$rutasStaff = [
    'mi_perfil_staff',
    'actualizar_perfil_staff',
    'cambiar_password_staff',
    'verificar_password_actual_staff',
];

$rutasAutenticado = [
    'home_usuario',
    'agregar_carrito',
    'listar_carrito',
    'actualizar_carrito',
    'eliminar_carrito',
    'mi_cuenta',
    'actualizar_perfil',
    'enviar_pin_seguridad',
    'cambiar_password',
    'verificar_password_actual',
    'crear_direccion',
    'actualizar_direccion',
    'direccion_principal',
    'eliminar_direccion',
    'listar_pedidos_usuario',
    'detalle_pedido_usuario',
    'seguimiento_pedido',
    'marcar_pedido_leido',
    'crear_pedido',
    'pedido_confirmado',
    'mercadopago_retorno',
    'checkout',
    'logout',
];

if (in_array($_SESSION['usuario_rol'] ?? '', ['admin', 'cajero', 'repartidor'], true)
    && in_array($action, [
        'agregar_carrito', 'actualizar_carrito', 'eliminar_carrito', 'vaciar_carrito',
        'crear_direccion', 'actualizar_direccion', 'direccion_principal', 'eliminar_direccion',
        'listar_pedidos_usuario', 'detalle_pedido_usuario', 'checkout', 'crear_pedido', 'pedido_confirmado'
    ], true)) {
    if (AjaxHelper::isAjax()) {
        AjaxHelper::jsonError('Las cuentas de personal no pueden realizar compras.', 403);
    }
    header('Location: index.php?action=' . $rutaSeguraSesion);
    exit();
}

if (in_array($action, $rutasPublicas, true)) {
    
} elseif (in_array($action, ['pos'], true)) {
    AuthMiddleware::verificarAcceso(['cajero', 'admin']);
} elseif (in_array($action, $rutasAdmin, true)) {
    AuthMiddleware::verificarAcceso(['admin']);
} elseif (in_array($action, $rutasCajero, true)) {
    AuthMiddleware::verificarAcceso(['cajero', 'admin']);
} elseif (in_array($action, $rutasRepartidor, true)) {
    AuthMiddleware::verificarAcceso(['repartidor']);
} elseif (in_array($action, $rutasStaff, true)) {
    AuthMiddleware::verificarAcceso(['cajero', 'repartidor']);
} elseif (in_array($action, $rutasAutenticado, true)) {
    AuthMiddleware::verificarAcceso(['cliente', 'admin', 'cajero', 'repartidor']);
} else {
    // Si la acción solicitada no existe, redirigir siempre al Home público
    header('Location: index.php?action=' . $rutaSeguraSesion);
    exit();
}

switch($action) {
    
    case 'pos':
        $posController->pos();
        break;
    case 'panel_cajero':
        $posController->panelCaja();
        break;
    case 'productos_cajero':
        $posController->productosCatalogo();
        break;
    case 'logistica_cajero':
        $posController->logisticaCajero();
        break;
    case 'logistica_detalle_cajero':
        $posController->detallePedidoLogisticaCajero();
        break;
    case 'logistica_estado_cajero':
        $posController->actualizarEstadoLogisticaCajero();
        break;
    case 'logistica_asignar_cajero':
        $posController->asignarRepartidorLogisticaCajero();
        break;
    case 'arqueo_caja':
        $posController->arqueoCaja();
        break;
    case 'abrir_caja_cajero':
        $posController->abrirCajaCajero();
        break;
    case 'movimiento_caja_cajero':
        $posController->registrarMovimientoCajaCajero();
        break;
    case 'cerrar_caja_cajero':
        $posController->cerrarCajaCajero();
        break;
    case 'historial_pos':
        $posController->historial();
        break;
    case 'panel_repartidor':
        $repartidorController->panel();
        break;
    case 'actualizar_entrega_repartidor':
        $repartidorController->actualizarEntrega();
        break;
    case 'tomar_entrega_repartidor':
        $repartidorController->tomarEntrega();
        break;
    case 'editar_incidencia_repartidor':
        $repartidorController->editarIncidencia();
        break;
    case 'mi_perfil_staff':
        $perfilStaffController->miPerfilStaff();
        break;
    case 'actualizar_perfil_staff':
        $perfilStaffController->actualizarPerfilStaff();
        break;
    case 'cambiar_password_staff':
        $perfilStaffController->cambiarPasswordStaff();
        break;
    case 'verificar_password_actual_staff':
        $perfilStaffController->verificarPasswordActualStaff();
        break;
    case 'pos_generar_qr':
        $posController->apiGenerarQR();
        break;
    case 'pos_validar_emparejamiento':
        $posController->apiValidarEmparejamiento();
        break;
    case 'pos_estado_sesion':
        $posController->apiEstadoSesion();
        break;
    case 'pos_escanear_producto':
        $posController->apiEscanearProducto();
        break;
    case 'pos_actualizar_cantidad':
        $posController->apiActualizarCantidad();
        break;
    case 'pos_procesar_venta':
        $posController->apiProcesarVenta();
        break;
    case 'pos_buscar_productos':
        $posController->apiBuscarProductos();
        break;
    case 'pos_consultar_dni':
        $posController->apiConsultarDni();
        break;
    case 'pos_escaner_movil':
        $posController->vistaEscanerMovil();
        break;
    case 'pos_escanear_movil':
        $posController->apiEscanearMovil();
        break;
    case 'pos_escaneos_pendientes':
        $posController->apiObtenerEscaneosPendientes();
        break;
    case 'pos_abrir_lector_celular':
        $posController->apiAbrirLectorEnCelular();
        break;

    case 'login':
        $controller->login();
        break;
    case 'login_google':
        $controller->loginGoogle();
        break;
    case 'registro':
        $controller->registro();
        break;
    case 'recuperar':
        $controller->recuperarPassword();
        break;
    case 'verificar_pin':
        $controller->verificarPin();
        break;
    case 'reenviar_pin':
        $controller->reenviarPin();
        break;
    case 'nueva_password':
        $controller->nuevaPassword();
        break;
    case 'home_usuario':
        $controller->homeUsuario();
        break;
    case 'terminos_condiciones':
        // pagina estatica, sin BD ni login.
        // Se incluye la vista directamente, sin controlador.
        include 'Views/Home/terminos_condiciones.php';
        break;
    case 'preguntas_frecuentes':
        // pagina estatica, sin BD ni login.
        include 'Views/Home/preguntas_frecuentes.php';
        break;
    case 'zonas_delivery':
        // pagina con los distritos de distrito_delivery
        // (la consulta vive en la vista, con respaldo fijo si falla la BD).
        include 'Views/Home/zonas_delivery.php';
        break;
    case 'preferencias_cookies':
        // pagina estatica, sin BD ni login.
        include 'Views/Home/preferencias_cookies.php';
        break;
    case 'home_admin':
        $controller->homeAdmin();
        break;
    case 'ver_categoria':
        $catController->verCategoria();
        break;
    case 'logout':
        $controller->logout();
        break;

    case 'usuarios_admin':
        $userAdminController->listarUsuarios();
        break;
    case 'mi_perfil_admin':
        $userAdminController->miPerfilAdmin();
        break;
    case 'actualizar_perfil_admin':
        $userAdminController->actualizarPerfilAdmin();
        break;
    case 'cambiar_password_admin':
        $userAdminController->cambiarPasswordAdmin();
        break;
    case 'verificar_password_actual_admin':
        $userAdminController->verificarPasswordActualAdmin();
        break;
    case 'crear_administrador':
        $userAdminController->crearAdministrador();
        break;
    case 'crear_cajero':
        $userAdminController->crearCajero();
        break;
    case 'crear_repartidor':
        $userAdminController->crearRepartidor();
        break;
    case 'actualizar_usuario':
        $userAdminController->actualizarUsuario();
        break;
    case 'cambiar_estado_usuario':
        $userAdminController->cambiarEstadoUsuario();
        break;
    case 'eliminar_usuario':
        $userAdminController->eliminarUsuario();
        break;

    case 'categorias_admin':
        $catController->vistaAdminCategorias();
        break;
    case 'crear_categoria':
        $catController->createCategoria();
        break;
    case 'actualizar_categoria':
        $catController->actualizarCategoria();
        break;
    case 'toggle_categoria':
        $catController->toggleStatus();
        break;

    case 'toggle_grupo':
        $grupController->toggleStatus();
        break;

    case 'crear_producto':
        $producto->crearProducto();
        break;
    case 'detalle_producto':
        $producto->detalleProducto();
        break;
    case 'eliminar_producto':
        $producto->eliminarProducto();
        break;
    case 'actualizar_producto':
        $producto->actualizarProducto();
        break;
    case 'toggle_status':
        $producto->toggleStatus();
        break;

    case 'productos_admin':
    case 'inventario':
        $inventario->inventario();
        break;
    case 'reponer_stock':
        $inventario->reponerStock();
        break;

    case 'agregar_carrito':
        $controllerCarrito->agregar();
        break;
    case 'listar_carrito':
        $controllerCarrito->listar();
        break;
    case 'actualizar_carrito':
        $controllerCarrito->actualizarCantidad();
        break;
    case 'eliminar_carrito':
        $controllerCarrito->eliminar();
        break;
    case 'vaciar_carrito':
        $controllerCarrito->vaciar();
        break;

    case 'mi_cuenta':
        $cuentaController->mostrarCuenta();
        break;
    case 'actualizar_perfil':
        $cuentaController->actualizarPerfil();
        break;
    case 'enviar_pin_seguridad':
        $cuentaController->enviarPinSeguridad();
        break;
    case 'cambiar_password':
        $cuentaController->cambiarPassword();
        break;
    case 'verificar_password_actual':
        $cuentaController->verificarPasswordActual();
        break;

    case 'crear_direccion':
        $direccionController->crearDireccion();
        break;
    case 'actualizar_direccion':
        $direccionController->actualizarDireccion();
        break;
    case 'direccion_principal':
        $direccionController->marcarPrincipal();
        break;
    case 'eliminar_direccion':
        $direccionController->desactivarDireccion();
        break;

    case 'listar_pedidos_usuario':
        $pedidoController->listarPedidosUsuario();
        break;
    case 'detalle_pedido_usuario':
        $pedidoController->detallePedidoUsuario();
        break;
    case 'marcar_pedido_leido':
        $pedidoController->marcarPedidoLeido();
        break;
    case 'crear_pedido':
        $pedidoController->crearPedido();
        break;
    case 'mercadopago_retorno':
        $pedidoController->mercadopagoRetorno();
        break;
    case 'mercadopago_webhook':
        $pedidoController->mercadopagoWebhook();
        break;
    case 'verificacion_pagos':
        $pedidoController->verificacionPagos();
        break;
    case 'aprobar_verificacion_pago':
        $pedidoController->aprobarVerificacionPago();
        break;
    case 'rechazar_verificacion_pago':
        $pedidoController->rechazarVerificacionPago();
        break;
    case 'pedido_confirmado':
        $pedidoController->pedidoConfirmado();
        break;

    case 'checkout':
        $checkoutController->mostrarCheckout();
        break;

    case 'ventas_admin':
        $pedidoController->listarVentasAdmin();
        break;
    case 'detalle_pedido_admin':
        $pedidoController->detallePedidoAdmin();
        break;
    case 'seguimiento_pedido':
        $pedidoController->seguimientoPedido();
        break;
    case 'actualizar_estado_pedido':
        $pedidoController->actualizarEstadoPedido();
        break;

    // ERP Modules
    case 'dashboard_ganancias':
        $adminERP->dashboardGanancias();
        break;
    case 'reportes_admin':
        $adminERP->reportesAdmin();
        break;
    case 'exportar_reporte_ventas':
        $adminERP->exportarReporteVentas();
        break;
    case 'configuracion_admin':
        $adminERP->configuracionAdmin();
        break;
    case 'guardar_configuracion':
        $adminERP->guardarConfiguracion();
        break;
    case 'kardex_admin':
        $adminERP->kardexAdmin();
        break;
    case 'ajustar_kardex':
        $adminERP->ajustarKardex();
        break;
    case 'compras_admin':
        $adminERP->comprasAdmin();
        break;
    case 'proveedores_admin':
        $adminERP->proveedoresAdmin();
        break;
    case 'guardar_proveedor':
        $adminERP->crearProveedor();
        break;
    case 'actualizar_proveedor':
        $adminERP->actualizarProveedor();
        break;
    case 'toggle_proveedor':
        $adminERP->toggleProveedor();
        break;
    case 'eliminar_proveedor':
        $adminERP->eliminarProveedor();
        break;
    case 'guardar_compra':
        $adminERP->registrarCompraProveedor();
        break;
    case 'caja_admin':
        $adminERP->cajaAdmin();
        break;
    case 'apertura_caja':
        $adminERP->aperturaCaja();
        break;
    case 'cierre_caja':
        $adminERP->cierreCaja();
        break;
    case 'movimiento_caja':
        $adminERP->movimientoCaja();
        break;
    case 'delivery_admin':
        $adminERP->deliveryAdmin();
        break;
    case 'delivery_admin_datos':
        $adminERP->deliveryAdminDatos();
        break;
    case 'asignar_repartidor':
        $adminERP->asignarRepartidor();
        break;
    case 'actualizar_estado_delivery':
        $adminERP->actualizarEstadoDelivery();
        break;
    case 'carrusel_admin':
        $adminERP->carruselAdmin();
        break;
    case 'guardar_carrusel':
        $adminERP->guardarCarrusel();
        break;

    default:
        $controller->login();
        break;
}
?>
