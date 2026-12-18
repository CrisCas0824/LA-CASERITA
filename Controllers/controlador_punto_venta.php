<?php
include_once 'Models/modelo_punto_venta.php';
require_once 'Models/cajaModel.php';
require_once 'Core/productoHelper.php';

class ControladorPuntoVenta {
    private $model;
    private $cajaModel;

    public function __construct() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        $this->model = new ModeloPuntoVenta();
        $this->cajaModel = new CajaModel();
    }

    private function verificarRolCajero() {
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: index.php?action=login');
            exit();
        }

        $rol = $_SESSION['usuario_rol'] ?? '';
        if ($rol !== 'cajero' && $rol !== 'admin') {
            $_SESSION['auth_error'] = 'Acceso no autorizado. Debe iniciar sesión como Cajero.';
            header('Location: index.php?action=login');
            exit();
        }
    }

    private function tokenPerteneceCajaActivaDelUsuario($token) {
        if (!isset($_SESSION['usuario_id']) || trim((string)$token) === '') return false;
        $sesion = $this->cajaModel->obtenerSesionActiva((int)$_SESSION['usuario_id']);
        return $sesion
            && ($sesion['estado'] ?? '') === 'abierta'
            && !empty($sesion['token_emparejamiento'])
            && hash_equals((string)$sesion['token_emparejamiento'], (string)$token);
    }

    private function directorioEstadoEscaner() {
        $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
            . 'caserita_scanner_' . hash('sha256', __DIR__);
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        return $dir;
    }

    private function rutaPingEscaner($token) {
        return $this->directorioEstadoEscaner() . DIRECTORY_SEPARATOR
            . 'celular_' . hash('sha256', (string)$token) . '.timestamp';
    }

    private function rutaPingEscanerCompartido() {
        return $this->directorioEstadoEscaner() . DIRECTORY_SEPARATOR . 'celular_activo.timestamp';
    }

    private function guardarEscanerActivo($token, $compartido = true) {
        if ($token === '' || $token === 'general_tienda_pos') return;
        @file_put_contents($this->rutaPingEscaner($token), time());
        if ($compartido) {
            @file_put_contents($this->rutaPingEscanerCompartido(), time());
        }
    }

    public function pos() {
        $this->verificarRolCajero();

        $idUsuario = (int)$_SESSION['usuario_id'];
        $sesionActiva = $this->cajaModel->obtenerSesionActiva($idUsuario);
        $requiereApertura = !$sesionActiva;
        if ($requiereApertura) {
            // Sin turno abierto: se muestra el POS con su modal de apertura
            // en esa misma pestana (no se redirige al Dashboard).
            $sesionCaja = ['token_emparejamiento' => '', 'caja_id' => 'CAJA-01', 'estado_conexion' => 'esperando'];
            $csrfToken = $_SESSION['csrf_token'] ?? '';
            include 'Views/Cajero/caja_punto_venta.php';
            return;
        }

        $sesionCaja = $this->model->obtenerSesionPorToken($sesionActiva['token_emparejamiento']);
        $stampFile = $this->rutaPingEscaner($sesionCaja['token_emparejamiento']);
        $sharedStampFile = $this->rutaPingEscanerCompartido();
        $lastMobilePing = is_file($stampFile) ? (int)@file_get_contents($stampFile) : 0;
        $sharedMobilePing = is_file($sharedStampFile)
            ? (int)@file_get_contents($sharedStampFile)
            : 0;
        $lastMobilePing = max($lastMobilePing, $sharedMobilePing);
        $sesionCaja['estado_conexion'] = time() - $lastMobilePing <= 12 ? 'conectado' : 'esperando';

        include 'Views/Cajero/caja_punto_venta.php';
    }

    private function validarCsrfCaja() {
        $tokenSesion = $_SESSION['csrf_token'] ?? '';
        $tokenRecibido = $_POST['csrf_token'] ?? '';
        if ($tokenSesion === '' || $tokenRecibido === '' || !hash_equals($tokenSesion, (string)$tokenRecibido)) {
            $_SESSION['flash_error'] = 'La sesión de seguridad expiró. Recarga la página.';
            header('Location: index.php?action=arqueo_caja');
            exit();
        }
    }

    public function panelCaja() {
        $this->verificarRolCajero();
        $idUsuario = (int)$_SESSION['usuario_id'];
        $sesionActiva = $this->cajaModel->obtenerSesionActiva($idUsuario);
        $resumen = $sesionActiva ? $this->cajaModel->calcularResumenCaja((int)$sesionActiva['id_sesion']) : null;
        
        $historialVentas = $this->model->obtenerHistorialVentasCajero($idUsuario, 15);
        $totalVentas = $resumen ? (float)$resumen['total_ventas'] : 0.0;
        $totalTickets = $resumen ? (int)$resumen['total_tickets'] : 0;
        $ticketPromedio = $totalTickets > 0 ? ($totalVentas / $totalTickets) : 0.0;

        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Cajero');
        $csrfToken = $_SESSION['csrf_token'] ?? '';
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        include 'Views/Cajero/dashboard_caja.php';
    }

    public function productosCatalogo() {
        $this->verificarRolCajero();
        // Misma consulta que el admin: InventarioModel::getInventario(true)
        // (solo activos; mismo stock COALESCE inventario/producto, mismo
        // stock mínimo, mismo orden: stock bajo primero, nombre A-Z).
        // Antes usaba ModeloPuntoVenta::listarProductosCatalogo (otra consulta
        // con su propio ORDER BY y LIMIT 200) y ya no se usa aquí.
        require_once 'Models/inventoryModel.php';
        $inventarioModel = new InventarioModel();
        $productos = $inventarioModel->getInventario(true);

        // Stock bajo derivado de LA MISMA lista (antes: segunda consulta
        // ProductoModel::getProductosStockBajo, con otro conteo y otro filtro).
        // La vista solo usa count($productosStockBajo) para la tarjeta.
        $productosStockBajo = array_values(array_filter($productos, function ($pr) {
            return ProductoHelper::stockActual($pr) <= ProductoHelper::stockMinimo($pr);
        }));

        include 'Views/Cajero/productos.php';
    }

    public function logisticaCajero() {
        $this->verificarRolCajero();
        require_once 'Models/pedidoModel.php';
        require_once 'Models/deliveryModel.php';
        $pedidoModel = new PedidoModel();

        // Bandeja unificada de despacho y entregas, incluidos los finalizados.
        $bandejaPedidos = $pedidoModel->getPedidosBandeja(true);
        // repartidores para el modal "Asignar repartidor" del cajero.
        $repartidores = (new DeliveryModel())->listarRepartidores();

        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Cajero');
        $csrfToken = $_SESSION['csrf_token'] ?? '';
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        include 'Views/Cajero/logistica.php';
    }

    public function detallePedidoLogisticaCajero() {
        $this->verificarRolCajero();
        header('Content-Type: application/json; charset=utf-8');

        $idPedido = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$idPedido) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Pedido inválido.']);
            exit();
        }

        require_once 'Models/pedidoModel.php';
        $pedidoModel = new PedidoModel();
        $pedido = $pedidoModel->getPedidoByIdAdmin($idPedido);
        if (!$pedido) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Pedido no encontrado.']);
            exit();
        }

        // el historial de estados (seguimiento). El cajero ve
        // TODO el historial (todas las horas de cambio de estado).
        echo json_encode([
            'success' => true,
            'data' => [
                'pedido' => $pedido,
                'detalle' => $pedidoModel->getDetallePedidoAdmin($idPedido),
                'historial' => $pedidoModel->getHistorialEstados($idPedido, 'cajero')
            ]
        ]);
        exit();
    }

    public function actualizarEstadoLogisticaCajero() {
        $this->verificarRolCajero();
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
            exit();
        }

        $csrfSesion = $_SESSION['csrf_token'] ?? '';
        $csrfRecibido = (string)($_POST['csrf_token'] ?? '');
        if ($csrfSesion === '' || !hash_equals($csrfSesion, $csrfRecibido)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'message' => 'La sesión expiró. Recarga la página.']);
            exit();
        }

        $idPedido = filter_input(INPUT_POST, 'id_pedido', FILTER_VALIDATE_INT);
        $estado = trim((string)($_POST['estado'] ?? ''));
        // motivo de cancelacion (lo escribe el cajero en el modal).
        $notas = trim((string)($_POST['notas'] ?? ''));
        if ($estado === 'Cancelado' && $notas === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Describe el motivo de la cancelación.']);
            exit();
        }
        $notasCorreo = $estado === 'Cancelado' ? '[Cancelación: ' . $notas . ']' : '';
        // 'Listo para Envio' (delivery) — antes no estaba y el cajero no lo veia en el modal.
        $permitidos = ['Pendiente', 'En Preparacion', 'Listo para Envio', 'En Camino', 'Listo para Recojo', 'Entregado', 'Cancelado'];
        if (!$idPedido || !in_array($estado, $permitidos, true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Estado o pedido inválido.']);
            exit();
        }

        require_once 'Models/pedidoModel.php';
        require_once 'Models/deliveryModel.php';
        $pedidoModel = new PedidoModel();
        $deliveryModel = new DeliveryModel();
        $pedido = $pedidoModel->getPedidoByIdAdmin($idPedido);
        if (!$pedido) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Pedido no encontrado.']);
            exit();
        }

        $esDelivery = strtolower((string)($pedido['tipo_entrega'] ?? '')) === 'delivery';
        if ($esDelivery && $estado === 'Entregado') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Solo el repartidor puede marcar un delivery como entregado.']);
            exit();
        }
        if ($esDelivery && $estado === 'En Camino' && !$deliveryModel->pedidoTieneRepartidor($idPedido)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Asigna un repartidor antes de marcar el pedido En Ruta.']);
            exit();
        }

        $estadoAnterior = (string)($pedido['estado'] ?? '');

        // updateEstadoPedido devuelve ['ok', 'mensaje'].
        $resEstado = $pedidoModel->updateEstadoPedido($idPedido, $estado);
        if (empty($resEstado['ok'])) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $resEstado['mensaje'] ?? 'No se pudo actualizar el estado.']);
            exit();
        }

        // la sincronizacion pedido<->envio ya la hace
        // updateEstadoPedido dentro de su transaccion; llamar aqui era
        // redundante.

        try {
            require_once __DIR__ . '/../Models/notificacionEmailModel.php';
            (new NotificacionEmailModel())->enviarActualizacionEstado($idPedido, $estado, $notasCorreo, $estadoAnterior);
        } catch (Throwable $e) {
            error_log('No se pudo enviar el aviso de estado del pedido ' . $idPedido . ': ' . $e->getMessage());
        }

        echo json_encode(['success' => true, 'message' => 'Estado actualizado correctamente.']);
        exit();
    }

    public function asignarRepartidorLogisticaCajero() {
        // el cajero asigna repartidor desde su bandeja de Logistica.
        // Toma (POST): id_pedido, id_repartidor, csrf_token. Devuelve: JSON
        // {success, message}. Solo delivery en 'Listo para Envio' ( );
        // el modelo valida que el destino tenga rol 'repartidor' ( ).
        $this->verificarRolCajero();
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
            exit();
        }

        $csrfSesion = $_SESSION['csrf_token'] ?? '';
        $csrfRecibido = (string)($_POST['csrf_token'] ?? '');
        if ($csrfSesion === '' || !hash_equals($csrfSesion, $csrfRecibido)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'message' => 'La sesión expiró. Recarga la página.']);
            exit();
        }

        $idPedido = filter_input(INPUT_POST, 'id_pedido', FILTER_VALIDATE_INT);
        $idRepartidor = filter_input(INPUT_POST, 'id_repartidor', FILTER_VALIDATE_INT);
        if (!$idPedido || !$idRepartidor) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Pedido o repartidor inválido.']);
            exit();
        }

        require_once 'Models/pedidoModel.php';
        require_once 'Models/deliveryModel.php';
        $pedidoModel = new PedidoModel();
        $deliveryModel = new DeliveryModel();
        $pedido = $pedidoModel->getPedidoByIdAdmin($idPedido);
        if (!$pedido) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Pedido no encontrado.']);
            exit();
        }

        $esDelivery = strtolower((string)($pedido['tipo_entrega'] ?? '')) === 'delivery';
        $estado = (string)($pedido['estado'] ?? '');
        if (!$esDelivery || $estado !== 'Listo para Envio') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Solo se puede asignar repartidor cuando el pedido está listo para envío.']);
            exit();
        }

        $envio = $deliveryModel->obtenerEnvioPorPedido($idPedido);
        if (!$envio || empty($envio['id_envio'])) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'El pedido no tiene un envío registrado.']);
            exit();
        }

        $asignado = $deliveryModel->asignarRepartidor((int)$envio['id_envio'], $idRepartidor);
        if (!$asignado) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'El repartidor seleccionado no existe o no tiene el rol de repartidor.']);
            exit();
        }

        echo json_encode(['success' => true, 'message' => 'Repartidor asignado correctamente.']);
        exit();
    }

    public function arqueoCaja() {
        $this->verificarRolCajero();
        $idUsuario = (int)$_SESSION['usuario_id'];
        $sesionActiva = $this->cajaModel->obtenerSesionActiva($idUsuario);
        $resumen = $sesionActiva ? $this->cajaModel->calcularResumenCaja((int)$sesionActiva['id_sesion']) : null;
        $movimientos = $sesionActiva ? $this->cajaModel->listarMovimientos((int)$sesionActiva['id_sesion']) : [];
        $historialSesiones = $this->cajaModel->listarHistorialSesionesUsuario($idUsuario, 20);
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Cajero');
        $csrfToken = $_SESSION['csrf_token'] ?? '';
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        include 'Views/Cajero/panel_caja.php';
    }

    public function abrirCajaCajero() {
        $this->verificarRolCajero();
        $this->validarCsrfCaja();
        $montoRaw = trim((string)($_POST['monto_apertura'] ?? ''));
        $esMontoValido = ($montoRaw !== '' && preg_match('/^\d+(\.\d{1,2})?$/', $montoRaw) === 1);
        $monto = $esMontoValido ? (float)$montoRaw : false;
        if (!$esMontoValido || $monto === false || !is_finite($monto) || $monto < 0) {
            $msg = 'Ingresa un fondo inicial válido (monto numérico mayor o igual a 0, máximo 2 decimales).';
            $_SESSION['flash_error'] = $msg;
            AppLogger::auditBusiness('APERTURA DE CAJA', false, $msg, [
                'CAJA' => 'CAJA-01',
                'MONTO INGRESADO' => $montoRaw === '' ? 'Vacio' : $montoRaw,
            ]);
        } else {
            $idUsuario = (int)$_SESSION['usuario_id'];
            $resultado = $this->cajaModel->abrirCaja($idUsuario, $montoRaw, 'CAJA-01');
            $_SESSION[$resultado['ok'] ? 'flash_success' : 'flash_error'] = $resultado['mensaje'];
            AppLogger::auditBusiness('APERTURA DE CAJA', (bool)$resultado['ok'], (string)$resultado['mensaje'], [
                'CAJA' => 'CAJA-01',
                'ID SESION' => $resultado['id_sesion'] ?? 'No creada',
                'MONTO APERTURA' => 'S/ ' . number_format((float)$monto, 2),
            ]);
        }
        $destinoApertura = (isset($_POST['origen']) && $_POST['origen'] === 'pos') ? 'pos' : 'arqueo_caja';
        header('Location: index.php?action=' . $destinoApertura);
        exit();
    }

    public function registrarMovimientoCajaCajero() {
        $this->verificarRolCajero();
        $this->validarCsrfCaja();
        $sesion = $this->cajaModel->obtenerSesionActiva((int)$_SESSION['usuario_id']);
        $tipo = strtoupper(trim($_POST['tipo'] ?? ''));
        $montoRaw = $_POST['monto'] ?? '';
        $monto = filter_input(INPUT_POST, 'monto', FILTER_VALIDATE_FLOAT);
        $motivo = trim($_POST['motivo'] ?? '');
        if (!$sesion || !in_array($tipo, ['INGRESO', 'EGRESO'], true) || $monto === false || $monto <= 0 || $motivo === '') {
            $msg = 'Completa el tipo, monto y motivo del movimiento.';
            $_SESSION['flash_error'] = $msg;
            AppLogger::auditBusiness('MOVIMIENTO DE CAJA', false, $msg, [
                'CAJA' => $sesion['caja_id'] ?? 'Sin sesion abierta',
                'TIPO' => $tipo ?: 'Invalido',
                'MONTO INGRESADO' => $montoRaw === '' ? 'Vacio' : (string)$montoRaw,
                'MOTIVO' => $motivo ?: 'Vacio',
            ]);
        } else {
            $categoria = trim($_POST['categoria'] ?? 'otro');
            $comprobante = trim($_POST['comprobante'] ?? '');
            $resultado = $this->cajaModel->registrarMovimiento((int)$sesion['id_sesion'], (int)$_SESSION['usuario_id'], $tipo, $categoria, (float)$monto, $motivo, $comprobante);
            $_SESSION[$resultado['ok'] ? 'flash_success' : 'flash_error'] = $resultado['mensaje'];
            AppLogger::auditBusiness('MOVIMIENTO DE CAJA', (bool)$resultado['ok'], (string)$resultado['mensaje'], [
                'CAJA' => $sesion['caja_id'] ?? 'CAJA-01',
                'ID SESION' => (string)$sesion['id_sesion'],
                'TIPO' => $tipo,
                'CATEGORIA' => $categoria,
                'MONTO' => 'S/ ' . number_format((float)$monto, 2),
                'MOTIVO' => $motivo,
            ]);
        }
        header('Location: index.php?action=arqueo_caja');
        exit();
    }

    public function cerrarCajaCajero() {
        $this->verificarRolCajero();
        $this->validarCsrfCaja();
        $sesion = $this->cajaModel->obtenerSesionActiva((int)$_SESSION['usuario_id']);
        $montoRealRaw = $_POST['monto_cierre_real'] ?? '';
        $montoReal = filter_input(INPUT_POST, 'monto_cierre_real', FILTER_VALIDATE_FLOAT);
        $observacion = trim($_POST['observacion_cierre'] ?? '');
        if (!$sesion || $montoReal === false || $montoReal === null || $montoReal < 0) {
            $msg = 'Ingresa el efectivo contado para cerrar tu caja.';
            $_SESSION['flash_error'] = $msg;
            AppLogger::auditBusiness('CIERRE DE CAJA', false, $msg, [
                'CAJA' => $sesion['caja_id'] ?? 'Sin sesion abierta',
                'MONTO CONTADO INGRESADO' => $montoRealRaw === '' ? 'Vacio' : (string)$montoRealRaw,
                'OBSERVACION' => $observacion === '' ? null : $observacion,
            ]);
        } else {
            $resultado = $this->cajaModel->cerrarCaja((int)$sesion['id_sesion'], (float)$montoReal, mb_substr($observacion, 0, 500), (int)$_SESSION['usuario_id']);
            $_SESSION[$resultado['ok'] ? 'flash_success' : 'flash_error'] = $resultado['mensaje'];
            $campos = [
                'CAJA' => $sesion['caja_id'] ?? 'CAJA-01',
                'ID SESION' => (string)$sesion['id_sesion'],
                'MONTO CONTADO' => 'S/ ' . number_format((float)$montoReal, 2),
                'OBSERVACION' => $observacion === '' ? null : $observacion,
            ];
            if (isset($resultado['esperado'])) {
                $campos['MONTO ESPERADO'] = 'S/ ' . number_format((float)$resultado['esperado'], 2);
                $campos['DIFERENCIA'] = 'S/ ' . number_format((float)$resultado['diferencia'], 2);
            }
            AppLogger::auditBusiness('CIERRE DE CAJA', (bool)$resultado['ok'], (string)$resultado['mensaje'], $campos);
        }
        header('Location: index.php?action=arqueo_caja');
        exit();
    }

    public function historial() {
        $this->verificarRolCajero();
        $ventas = $this->model->obtenerHistorialVentasCajero((int)$_SESSION['usuario_id']);
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Cajero');
        include 'Views/Cajero/historial.php';
    }

    public function apiGenerarQR() {
        $this->verificarRolCajero();
        header('Content-Type: application/json');

        $sesion = $this->cajaModel->obtenerSesionActiva((int)$_SESSION['usuario_id']);
        if (!$sesion) {
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => 'Debes abrir la caja desde Arqueo de caja antes de conectar el escáner.']);
            exit();
        }

        $payload = [
            'status' => 'success',
            'caja_id' => $sesion['caja_id'],
            'token' => $sesion['token_emparejamiento'],
            'estado_conexion' => $sesion['estado_conexion'],
            'qr_data' => json_encode([
                'caja_id' => $sesion['caja_id'],
                'token'   => $sesion['token_emparejamiento'],
                'app'     => 'LaCaseritaPOS'
            ])
        ];

        echo json_encode($payload);
        exit();
    }

    public function apiValidarEmparejamiento() {
        header('Content-Type: application/json');
        
        $token = trim($_POST['token'] ?? ($_GET['token'] ?? ''));
        $transporte = strtolower(trim($_POST['transporte'] ?? 'bluetooth'));
        $scannerProbado = filter_var($_POST['scanner_probado'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $camaraActiva = filter_var($_POST['camara_activa'] ?? true, FILTER_VALIDATE_BOOLEAN);
        if (!in_array($transporte, ['bluetooth', 'usb'], true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Tipo de conexión del lector no válido.']);
            exit();
        }
        $dispositivo = 'Celular (' . ($transporte === 'usb' ? 'Cable USB' : 'Bluetooth');
        if ($scannerProbado) $dispositivo .= ' escaneo probado';
        $dispositivo .= ')';

        require_once 'Models/posScannerModel.php';
        $scannerModel = new PosScannerModel();
        try {
            $esSesionAdministrativa = $scannerModel->isAdministrativeScannerToken($token);
        } catch (RuntimeException $e) {
            error_log('Error leyendo la sesión temporal del escáner administrativo: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'No se pudo validar la sesión del escáner.']);
            exit();
        }
        if ($esSesionAdministrativa) {
            try {
                if (!$scannerModel->touchAdministrativeScannerToken($token)) {
                    http_response_code(409);
                    echo json_encode(['status' => 'error', 'message' => 'La sesión temporal del escáner administrativo expiró.']);
                    exit();
                }
                $this->guardarEscanerActivo($token, false);
                $scannerActivo = $scannerModel->isScannerEnabled($token);
            } catch (RuntimeException $e) {
                error_log('Error validando la sesión temporal del escáner administrativo: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => 'No se pudo validar la conexión del escáner administrativo.']);
                exit();
            }
            echo json_encode([
                'status' => 'success',
                'token' => $token,
                'dispositivo_info' => $dispositivo,
                'scanner_activo' => $scannerActivo,
                'camara_activa' => $camaraActiva,
                'message' => 'Escáner administrativo emparejado correctamente'
            ]);
            exit();
        }

        if (empty($token)) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Token de emparejamiento faltante']);
            exit();
        }

        $exito = $this->model->validarEmparejamiento($token, $dispositivo);
        if (!$exito) {
            // Si el celular quedó con un token rotado previo en memoria, resincronizar con la sesión abierta de caja
            $sesionAbierta = $this->cajaModel->obtenerSesionActivaEmpleado();
            if ($sesionAbierta && !empty($sesionAbierta['token_emparejamiento'])) {
                $token = (string)$sesionAbierta['token_emparejamiento'];
                $exito = $this->model->validarEmparejamiento($token, $dispositivo);
            }
        }
        if ($exito) {
            // El token debe mantenerse estable durante la sesión de caja abierta para que la PC
            // (TOKEN_SESION) y la cola de archivos temporales (.queue/.state/.destination) coincidan.
            $tokenActivo = $token;
            $this->guardarEscanerActivo($tokenActivo);
            try {
                $scannerActivo = $scannerModel->isScannerEnabled($tokenActivo);
            } catch (RuntimeException $e) {
                error_log('Error consultando el estado temporal del escáner: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => 'No se pudo consultar el estado del escáner.']);
                exit();
            }
            if (!$scannerActivo || !$camaraActiva) {
                $this->model->desconectarEmparejamiento($tokenActivo);
            }
            echo json_encode([
                'status' => 'success',
                'token' => $tokenActivo,
                'dispositivo_info' => $dispositivo,
                'scanner_activo' => $scannerActivo,
                'camara_activa' => $camaraActiva,
                'message' => 'Escáner emparejado correctamente con la caja'
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Token de caja inválido o expirado']);
        }
        exit();
    }

    public function apiEstadoSesion() {
        header('Content-Type: application/json');

        $token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
        if (isset($_POST['scanner_activo'])) {
            $activo = filter_var($_POST['scanner_activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($activo === null) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'No se pudo actualizar el estado del escáner.']);
                exit();
            }
            $destinoSolicitado = trim((string)($_POST['scanner_destino'] ?? 'pos'));
            if (!in_array($destinoSolicitado, ['pos', 'campo'], true)) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'El destino del escáner no es válido.']);
                exit();
            }
            require_once 'Models/posScannerModel.php';
            $scannerModel = new PosScannerModel();
            $esAdmin = ($_SESSION['usuario_rol'] ?? '') === 'admin';
            $userId = (int)($_SESSION['usuario_id'] ?? 0);

            if ($esAdmin && $destinoSolicitado === 'campo') {
                try {
                    $token = $scannerModel->getOrCreateAdministrativeScannerToken($userId);
                } catch (RuntimeException $e) {
                    error_log('Error creando la sesión temporal del escáner administrativo: ' . $e->getMessage());
                    http_response_code(500);
                    echo json_encode(['status' => 'error', 'message' => 'No se pudo preparar la sesión del escáner administrativo.']);
                    exit();
                }
            }

            try {
                $esSesionAdministrativa = $esAdmin && $scannerModel->isAdministrativeScannerToken($token, $userId);
            } catch (RuntimeException $e) {
                error_log('Error leyendo la sesión administrativa del escáner: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => 'No se pudo validar la sesión del escáner administrativo.']);
                exit();
            }
            if ($esSesionAdministrativa) {
                try {
                    if ($activo) {
                        $scannerModel->setScannerDestination($token, $destinoSolicitado);
                        $scannerModel->setScannerEnabled($token, true);
                        $scannerModel->touchAdministrativeScannerToken($token);
                    } else {
                        $scannerModel->setScannerEnabled($token, false);
                        $scannerModel->setScannerDestination($token, 'pos');
                    }
                } catch (RuntimeException $e) {
                    error_log('Error actualizando la sesión temporal del escáner administrativo: ' . $e->getMessage());
                    http_response_code(500);
                    echo json_encode(['status' => 'error', 'message' => 'No se pudo actualizar el escáner administrativo.']);
                    exit();
                }
                echo json_encode([
                    'status' => 'success',
                    'scanner_activo' => $activo,
                    'scanner_destino' => $activo ? $destinoSolicitado : 'pos',
                    'token' => $token
                ]);
                exit();
            }

            $sesionScanner = $token !== '' ? $this->model->obtenerSesionPorToken($token) : null;
            if (!$sesionScanner || ($sesionScanner['estado'] ?? '') !== 'abierta'
                || (!$esAdmin && !$this->tokenPerteneceCajaActivaDelUsuario($token))) {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'No tienes permiso para cambiar el estado de este escáner.']);
                exit();
            }
            try {
                if ($activo) {
                    $scannerModel->setScannerDestination($token, $destinoSolicitado);
                    $scannerModel->setScannerEnabled($token, true);
                } else {
                    $scannerModel->setScannerEnabled($token, false);
                    $scannerModel->setScannerDestination($token, 'pos');
                    $this->model->desconectarEmparejamiento($token);
                }
            } catch (RuntimeException $e) {
                error_log('Error actualizando el estado temporal del escáner: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => 'No se pudo actualizar el estado del escáner.']);
                exit();
            }
            echo json_encode([
                'status' => 'success',
                'scanner_activo' => $activo,
                'scanner_destino' => $activo ? $destinoSolicitado : 'pos',
                'token' => $token
            ]);
            exit();
        }

        require_once 'Models/posScannerModel.php';
        $scannerModel = new PosScannerModel();
        try {
            $esSesionAdministrativa = $token !== '' && $scannerModel->isAdministrativeScannerToken($token);
        } catch (RuntimeException $e) {
            error_log('Error leyendo la sesión temporal del escáner administrativo: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'No se pudo validar la sesión del escáner administrativo.']);
            exit();
        }
        if ($esSesionAdministrativa) {
            try {
                if (!$scannerModel->touchAdministrativeScannerToken($token)) {
                    http_response_code(409);
                    echo json_encode(['status' => 'error', 'message' => 'La sesión temporal del escáner administrativo expiró.']);
                    exit();
                }
                $scannerActivo = $scannerModel->isScannerEnabled($token);
                $scannerDestino = $scannerModel->getScannerDestination($token);
            } catch (RuntimeException $e) {
                error_log('Error consultando el estado temporal del escáner administrativo: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => 'No se pudo consultar el estado del escáner administrativo.']);
                exit();
            }
            $stampFile = $this->rutaPingEscaner($token);
            $lastMobilePing = is_file($stampFile) ? (int)@file_get_contents($stampFile) : 0;
            // respuesta de solo lectura: no se devuelve el token
            // (quien llamo ya lo conoce; lo envio el mismo).
            echo json_encode([
                'status' => 'success',
                'estado_conexion' => time() - $lastMobilePing <= 12 ? 'conectado' : 'esperando',
                'dispositivo_info' => 'Escáner administrativo',
                'scanner_activo' => $scannerActivo,
                'scanner_destino' => $scannerDestino,
                'total_venta' => 0,
                'items' => []
            ]);
            exit();
        }

        if (empty($token) && isset($_SESSION['usuario_id'])) {
            $sesion = $this->cajaModel->obtenerSesionActiva((int)$_SESSION['usuario_id']);
            if (!$sesion && ($_SESSION['usuario_rol'] ?? '') !== 'admin') {
                http_response_code(409);
                echo json_encode(['status' => 'error', 'message' => 'Debes abrir la caja desde Arqueo de caja antes de vender.']);
                exit();
            }
            if ($sesion) {
                $token = $sesion['token_emparejamiento'] ?? '';
            }
        }

        // sin token no hay sesion. El fallback anterior tomaba el
        // token de la ULTIMA caja abierta y lo devolvia a cualquiera que
        // llamara sin token (cualquier solicitud sin token obtenia y usaba
        // el token de la ultima caja). Sin sesion web propia ni token, error.
        if (empty($token)) {
            echo json_encode(['status' => 'error', 'message' => 'Sin token de sesión']);
            exit();
        }

        $sesionData = $this->model->obtenerSesionPorToken($token);
        if (!$sesionData) {
            echo json_encode(['status' => 'error', 'message' => 'Sesión no encontrada']);
            exit();
        }

        try {
            $scannerActivo = $scannerModel->isScannerEnabled($token);
            $scannerDestino = $scannerModel->getScannerDestination($token);
        } catch (RuntimeException $e) {
            error_log('Error consultando el estado temporal del escáner: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'No se pudo consultar el estado del escáner.']);
            exit();
        }
        $stampFile = $this->rutaPingEscaner($token);
        $sharedStampFile = $this->rutaPingEscanerCompartido();
        $lastMobilePing = is_file($stampFile) ? (int)@file_get_contents($stampFile) : 0;
        $sharedMobilePing = is_file($sharedStampFile)
            ? (int)@file_get_contents($sharedStampFile)
            : 0;
        $lastMobilePing = max($lastMobilePing, $sharedMobilePing);
        $connectionState = time() - $lastMobilePing <= 12 ? $sesionData['estado_conexion'] : 'esperando';

        // Los ítems del carrito POS se gestionan en JavaScript/localStorage en el cliente, no en sesion_caja.
        echo json_encode([
            'status' => 'success',
            'estado_conexion' => $connectionState,
            'dispositivo_info' => $sesionData['dispositivo_info'],
            'scanner_activo' => $scannerActivo,
            'scanner_destino' => $scannerDestino
        ]);
        exit();
    }

    public function apiBuscarProductos() {
        header('Content-Type: application/json');

        $query = trim($_GET['q'] ?? ($_GET['term'] ?? ($_POST['q'] ?? '')));
        if ($query === '') {
            echo json_encode(['status' => 'success', 'data' => []]);
            exit();
        }

        try {
            $productos = $this->model->buscarProductosManual($query);
            echo json_encode([
                'status' => 'success',
                'data' => $productos ?: []
            ]);
        } catch (\Throwable $e) {
            error_log('apiBuscarProductos fallo: ' . $e->getMessage());
            echo json_encode([
                'status' => 'error',
                'message' => 'No se pudieron buscar los productos. Inténtalo de nuevo.'
            ]);
        }
        exit();
    }

    public function apiEscanearProducto() {
        header('Content-Type: application/json');

        $token = filter_input(INPUT_POST, 'token', FILTER_SANITIZE_SPECIAL_CHARS);
        $idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
        $codigoBarras = filter_input(INPUT_POST, 'codigo_barras', FILTER_SANITIZE_SPECIAL_CHARS);
        $cantidadActual = (int)(filter_input(INPUT_POST, 'cantidad_actual', FILTER_VALIDATE_INT) ?: 0);

        $esIdProducto = (bool)$idProducto;
        $origenPost = strtolower(trim((string)($_POST['origen_ingreso'] ?? '')));
        if ($origenPost === 'manual') {
            $esManual = true;
        } elseif ($origenPost === 'lector_optico') {
            $esManual = false;
        } else {
            $esManual = $esIdProducto || !preg_match('/^\d{8,14}$/', (string)$codigoBarras);
        }
        $medioIngreso = $esManual ? 'Búsqueda manual' : 'Lector óptico (Código de barras)';
        $nombreOp = $esManual ? 'BUSQUEDA MANUAL PRODUCTO' : 'ESCANEO OPTICO PRODUCTO';

        if (!$token || (!$codigoBarras && !$idProducto)) {
            $msg = 'Parámetros incompletos (token y código son requeridos)';
            AppLogger::auditBusiness($nombreOp, false, $msg, [
                'MEDIO DE INGRESO' => $medioIngreso,
                'CODIGO INGRESADO' => $codigoBarras ?: ($idProducto ? 'ID #' . $idProducto : 'Vacio'),
            ]);
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        }

        if (!$this->tokenPerteneceCajaActivaDelUsuario($token)) {
            $msg = 'Abre tu caja desde Arqueo de caja antes de agregar productos.';
            AppLogger::auditBusiness($nombreOp, false, $msg, [
                'MEDIO DE INGRESO' => $medioIngreso,
                'CODIGO INGRESADO' => $codigoBarras ?: ('ID #' . $idProducto),
            ]);
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        }

        $resultado = $this->model->agregarProductoPorCodigo($token, $idProducto ?: $codigoBarras, $esIdProducto, max(0, $cantidadActual));
        $esOk = ($resultado['status'] ?? '') === 'success';
        $prod = $resultado['producto'] ?? null;
        $campos = [
            'MEDIO DE INGRESO' => $medioIngreso,
        ];
        if (is_array($prod)) {
            $campos['PRODUCTO'] = ($prod['codigo'] ? $prod['codigo'] . ' - ' : '') . ($prod['nombre'] ?? ('ID #' . ($prod['id_producto'] ?? '')));
            $campos['PRECIO UNITARIO'] = 'S/ ' . number_format((float)($prod['precio'] ?? 0), 2);
            $campos['STOCK DISPONIBLE'] = (string)($prod['stock_disponible'] ?? 0);
            $campos['CANTIDAD EN GRILLA'] = (string)(max(0, $cantidadActual) + 1);
        } else {
            $campos['CODIGO / ID INGRESADO'] = $codigoBarras ?: ('ID #' . $idProducto);
            $campos['CANTIDAD ACTUAL EN GRILLA'] = (string)max(0, $cantidadActual);
        }
        AppLogger::auditBusiness(
            $nombreOp,
            $esOk,
            (string)($resultado['message'] ?? ($esOk ? 'Producto agregado a la venta' : 'No se pudo agregar el producto')),
            $campos
        );
        echo json_encode($resultado);
        exit();
    }

    public function apiActualizarCantidad() {
        header('Content-Type: application/json');

        $token = filter_input(INPUT_POST, 'token', FILTER_SANITIZE_SPECIAL_CHARS);
        $idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
        $cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);

        if (!$token || !$idProducto || $cantidad === null) {
            echo json_encode(['status' => 'error', 'message' => 'Datos de ítem inválidos']);
            exit();
        }

        if (!$this->tokenPerteneceCajaActivaDelUsuario($token)) {
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => 'Abre tu caja desde Arqueo de caja antes de modificar productos.']);
            exit();
        }

        $res = $this->model->actualizarCantidadItem($token, $idProducto, $cantidad);
        if ($res === false) {
            echo json_encode(['status' => 'error', 'message' => 'La caja está cerrada o ya no existe.']);
            exit();
        }
        if (is_array($res) && !empty($res['error'])) {
            echo json_encode(['status' => 'error', 'message' => $res['message'] ?? 'Stock insuficiente']);
            exit();
        }
        echo json_encode(['status' => 'success', 'data' => $res]);
        exit();
    }

    public function apiProcesarVenta() {
        header('Content-Type: application/json');

        $token = filter_input(INPUT_POST, 'token', FILTER_SANITIZE_SPECIAL_CHARS);
        $metodoPago = filter_input(INPUT_POST, 'metodo_pago', FILTER_SANITIZE_SPECIAL_CHARS) ?? 'efectivo';
        $montoRecibido = filter_input(INPUT_POST, 'monto_recibido', FILTER_VALIDATE_FLOAT) ?? 0;
        $clienteDni = filter_input(INPUT_POST, 'cliente_dni', FILTER_SANITIZE_SPECIAL_CHARS) ?? '00000000';
        $clienteNombre = filter_input(INPUT_POST, 'cliente_nombre', FILTER_SANITIZE_SPECIAL_CHARS) ?? 'Público General';

        // Pagos divididos (uno o varios métodos por venta)
        $pagosRaw = $_POST['pagos'] ?? '';
        $pagos = [];
        if (is_string($pagosRaw) && $pagosRaw !== '') {
            $decoded = json_decode($pagosRaw, true);
            if (is_array($decoded)) {
                $pagos = $decoded;
            }
        } elseif (is_array($pagosRaw)) {
            $pagos = $pagosRaw;
        }

        if (!$token) {
            $msg = 'Token de sesión requerido';
            AppLogger::auditBusiness('VENTA POS', false, $msg, ['MOTIVO' => 'Intento de venta sin token de sesion de caja']);
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        }

        if (!$this->tokenPerteneceCajaActivaDelUsuario($token)) {
            $msg = 'Debes abrir tu caja desde Arqueo de caja antes de procesar una venta.';
            AppLogger::auditBusiness('VENTA POS', false, $msg, [
                'CLIENTE' => (string)$clienteNombre,
                'METODO DE PAGO' => strtoupper((string)$metodoPago),
            ]);
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        }

        // CSRF en esta mutacion (la pagina POS envia csrf_token en
        // el FormData; ver Scripts/Vistas/Cajero/caja_punto_venta.js).
        $csrfSesion = $_SESSION['csrf_token'] ?? '';
        $csrfRecibido = (string)($_POST['csrf_token'] ?? '');
        if ($csrfSesion === '' || $csrfRecibido === '' || !hash_equals($csrfSesion, $csrfRecibido)) {
            $msg = 'La sesión de seguridad expiró o el token CSRF fue manipulado. Recarga la página.';
            AppLogger::auditBusiness('VENTA POS', false, $msg, [
                'SEGURIDAD' => 'Token CSRF invalido o ausente',
                'CLIENTE' => (string)$clienteNombre,
            ]);
            http_response_code(419);
            echo json_encode(['status' => 'error', 'message' => 'La sesión de seguridad expiró. Recarga la página.']);
            exit();
        }

        // verificacion explicita del cajero (Yape con codigo,
        // tarjeta en terminal). La valida finalizarVenta().
        $verificacion = [
            'yape_verificado' => filter_var($_POST['yape_verificado'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'yape_codigo' => trim((string)($_POST['yape_codigo'] ?? '')),
            'tarjeta_verificado' => filter_var($_POST['tarjeta_verificado'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'tarjeta_comprobante' => trim((string)($_POST['tarjeta_comprobante'] ?? '')),
        ];

        // Los ítems de la orden llegan desde el estado local (JavaScript) del POS
        $itemsRaw = $_POST['items'] ?? '';
        $items = [];
        if (is_string($itemsRaw) && $itemsRaw !== '') {
            $decodedItems = json_decode($itemsRaw, true);
            if (is_array($decodedItems)) {
                $items = $decodedItems;
            }
        } elseif (is_array($itemsRaw)) {
            $items = $itemsRaw;
        }

        $resultado = $this->model->finalizarVenta($token, $metodoPago, $montoRecibido, $clienteDni, $clienteNombre, $pagos, $verificacion, $items);
        $esVentaOk = ($resultado['status'] ?? '') === 'success' || !empty($resultado['ok']);
        $ventaCampos = [
            'CLIENTE' => (string)$clienteNombre . ' (DNI: ' . (string)$clienteDni . ')',
            'METODO DE PAGO' => strtoupper((string)$metodoPago),
            'CANTIDAD ITEMS' => (string)count($items),
        ];
        if (isset($resultado['id_venta'])) {
            $ventaCampos['ID VENTA'] = (string)$resultado['id_venta'];
        }
        if (isset($resultado['total'])) {
            $ventaCampos['TOTAL VENTA'] = 'S/ ' . number_format((float)$resultado['total'], 2);
        } elseif ($montoRecibido > 0) {
            $ventaCampos['MONTO RECIBIDO'] = 'S/ ' . number_format((float)$montoRecibido, 2);
        }
        AppLogger::auditBusiness(
            'VENTA POS',
            $esVentaOk,
            (string)($resultado['message'] ?? ($resultado['mensaje'] ?? ($esVentaOk ? 'Venta registrada exitosamente' : 'Venta bloqueada por regla de negocio'))),
            $ventaCampos
        );
        echo json_encode($resultado);
        exit();
    }

    public function apiConsultarDni() {
        header('Content-Type: application/json');

         $documento = trim($_GET['documento'] ?? $_GET['dni'] ?? $_POST['documento'] ?? $_POST['dni'] ?? '');

        require_once 'Models/clienteDniModel.php';
        $dniModel = new ClienteDniModel();
         $resultado = $dniModel->consultarDocumento($documento);
        echo json_encode($resultado);
        exit();
    }

    public function vistaEscanerMovil() {
        $token = trim($_GET['token'] ?? ($_GET['amp;token'] ?? ''));
        if ($token === '') {
            http_response_code(403);
        }
        include 'Views/Cajero/escaner_movil.php';
        exit();
    }

    public function apiEscanearMovil() {
        header('Content-Type: application/json');

        $token = trim($_POST['token'] ?? ($_POST['amp;token'] ?? ($_GET['token'] ?? ($_GET['amp;token'] ?? ''))));
        $codigo = trim($_POST['codigo'] ?? ($_POST['codigo_barras'] ?? ($_GET['codigo'] ?? ($_GET['codigo_barras'] ?? ''))));
        $dispositivo = trim($_POST['dispositivo'] ?? 'Celular Lector (Cable USB)');

        require_once 'Models/posScannerModel.php';
        $scannerModel = new PosScannerModel();
        try {
            $esSesionAdministrativa = $scannerModel->isAdministrativeScannerToken($token);
        } catch (RuntimeException $e) {
            error_log('Error validando la sesión temporal del escáner: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'mensaje' => 'No se pudo validar la sesión del escáner.']);
            exit();
        }
        $sesionToken = $token !== '' ? $this->model->obtenerSesionPorToken($token) : null;
        if (!$esSesionAdministrativa && (!$sesionToken || ($sesionToken['estado'] ?? '') !== 'abierta')) {
            $sesionAbierta = $this->cajaModel->obtenerSesionActivaEmpleado();
            if ($sesionAbierta && !empty($sesionAbierta['token_emparejamiento'])) {
                $token = (string)$sesionAbierta['token_emparejamiento'];
                $sesionToken = $this->model->obtenerSesionPorToken($token);
            }
        }
        if (!$esSesionAdministrativa && (!$sesionToken || ($sesionToken['estado'] ?? '') !== 'abierta')) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'La sesión del escáner no es válida o expiró.']);
            exit();
        }

        if (empty($codigo)) {
            echo json_encode(['ok' => false, 'mensaje' => 'Parámetro código requerido']);
            exit();
        }

        try {
            $resultado = $scannerModel->registrarEscaneoRemoto($token, $codigo, $dispositivo);
        } catch (RuntimeException $e) {
            error_log('Error registrando un escaneo temporal: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'mensaje' => 'No se pudo guardar el código escaneado.']);
            exit();
        }
        if (!empty($resultado['ok'])) $this->guardarEscanerActivo($token, !$esSesionAdministrativa);
        echo json_encode($resultado);
        exit();
    }

    public function apiObtenerEscaneosPendientes() {
        header('Content-Type: application/json');

        // el token llega por cuerpo POST o cabecera X-Scanner-Token
        // (el frontend ya no lo pone en la URL); se mantiene $_GET como
        // respaldo para no romper otros llamadores.
        $token = trim($_POST['token'] ?? ($_SERVER['HTTP_X_SCANNER_TOKEN'] ?? ($_GET['token'] ?? ($_GET['amp;token'] ?? ''))));
        if ($token === '') {
            echo json_encode(['status' => 'success', 'data' => []]);
            exit();
        }
        require_once 'Models/posScannerModel.php';
        $scannerModel = new PosScannerModel();
        try {
            $esSesionAdministrativa = $scannerModel->isAdministrativeScannerToken($token);
        } catch (RuntimeException $e) {
            error_log('Error validando la sesión temporal del escáner: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'No se pudo validar la sesión del escáner.']);
            exit();
        }
        $sesion = $esSesionAdministrativa ? null : ($token !== '' ? $this->model->obtenerSesionPorToken($token) : null);
        if (!$esSesionAdministrativa && (!$sesion || ($sesion['estado'] ?? '') !== 'abierta')) {
            echo json_encode(['status' => 'success', 'data' => []]);
            exit();
        }

        $destinoSolicitado = trim((string)($_POST['scanner_destino'] ?? ($_GET['scanner_destino'] ?? 'pos')));
        if (!in_array($destinoSolicitado, ['pos', 'campo'], true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'data' => [], 'message' => 'El destino del escáner no es válido.']);
            exit();
        }
        try {
            if ($scannerModel->getScannerDestination($token) !== $destinoSolicitado) {
                echo json_encode(['status' => 'success', 'data' => []]);
                exit();
            }
            $pendientes = $scannerModel->obtenerEscaneosPendientes($token);
        } catch (RuntimeException $e) {
            error_log('Error leyendo la cola temporal de escaneos: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'No se pudo leer la cola temporal de escaneos.']);
            exit();
        }
        echo json_encode(['status' => 'success', 'data' => $pendientes]);
        exit();
    }

    public function apiAbrirLectorEnCelular() {
        header('Content-Type: application/json');
        $rol = $_SESSION['usuario_rol'] ?? '';
        if (!in_array($rol, ['admin', 'cajero'], true)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'mensaje' => 'No tienes permiso para abrir el escáner en el celular.']);
            exit();
        }

        $transporte = strtolower(trim($_POST['transporte'] ?? ''));
        if ($transporte !== 'usb') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensaje' => 'La apertura automática está disponible solo para conexión por cable USB.']);
            exit();
        }

        $tokenEnviado = trim($_POST['token'] ?? '');
        // el token solo puede ser el de caja (32 hex) o el temporal
        // administrativo (64 hex). Cualquier otra cosa se rechaza antes de
        // usarlo en rutas o comandos.
        if ($tokenEnviado !== '' && !preg_match('/^(?:[a-f0-9]{32}|[a-f0-9]{64})$/', $tokenEnviado)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensaje' => 'Token de emparejamiento no válido.']);
            exit();
        }
        $sesionAdministrativa = false;
        if ($rol === 'admin') {
            require_once 'Models/posScannerModel.php';
            $scannerModel = new PosScannerModel();
            try {
                $userId = (int)($_SESSION['usuario_id'] ?? 0);
                if ($scannerModel->isAdministrativeScannerToken($tokenEnviado, $userId)) {
                    $token = $tokenEnviado;
                } else {
                    $token = $scannerModel->getOrCreateAdministrativeScannerToken($userId);
                }
                $sesionAdministrativa = true;
            } catch (RuntimeException $e) {
                error_log('Error preparando el escáner USB administrativo: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['ok' => false, 'mensaje' => 'No se pudo preparar la sesión temporal del escáner administrativo.']);
                exit();
            }
            $sesion = null;
        } else {
            $sesion = $this->cajaModel->obtenerSesionActiva((int)$_SESSION['usuario_id']);
            if (!$sesion || ($tokenEnviado !== '' && !hash_equals((string)$sesion['token_emparejamiento'], $tokenEnviado))) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'mensaje' => 'Abre tu caja desde Arqueo de caja antes de conectar el escáner.']);
                exit();
            }
            $token = (string)$sesion['token_emparejamiento'];
        }
        if (!$sesion && !$sesionAdministrativa) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'Abre tu caja desde Arqueo de caja antes de conectar el escáner.']);
            exit();
        }

        // la ruta de ADB se lee de ADB_PATH (.env) primero; los
        // candidatos actuales quedan solo como fallback. No ejecutar ADB
        // desde el proceso web en produccion (ver docs): esto existe porque
        // el usuario lo usa para el escaner USB en su PC local.
        $adbCandidates = array_values(array_filter([
            trim((string)(getenv('ADB_PATH') ?: '')),
            'C:\\Users\\smt2d\\AppData\\Local\\Android\\Sdk\\platform-tools\\adb.exe',
            (getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '\\Android\\Sdk\\platform-tools\\adb.exe' : ''),
            'C:\\platform-tools\\adb.exe'
        ]));
        $adb = '';
        foreach ($adbCandidates as $cand) {
            if (!empty($cand) && file_exists($cand)) {
                $adb = $cand;
                break;
            }
        }

        if (empty($adb)) {
            http_response_code(503);
            echo json_encode(['ok' => false, 'mensaje' => 'No se encontró ADB en la PC. Instala Android Platform Tools para abrir el escáner por cable.']);
            exit();
        }

        $adbProfile = dirname($adb, 6);
        $adbKey = $adbProfile . DIRECTORY_SEPARATOR . '.android' . DIRECTORY_SEPARATOR . 'adbkey';
        if (!is_file($adbKey)) {
            http_response_code(503);
            echo json_encode(['ok' => false, 'mensaje' => 'No se encontró la clave ADB del usuario de Windows. Ejecuta adb devices una vez desde la sesión de Windows que usa el teléfono y vuelve a intentar.']);
            exit();
        }

        // Apache puede ejecutarse como LocalSystem; entrega a ADB la clave del usuario que instaló Platform Tools.
        putenv('ADB_VENDOR_KEYS=' . $adbKey);
        putenv('ANDROID_USER_HOME=' . $adbProfile . DIRECTORY_SEPARATOR . '.android');
        // el binario pasa por escapeshellarg() (antes se
        // concatenaba entre comillas sin escapar).
        $adbCommand = escapeshellarg($adb);
        exec($adbCommand . ' devices 2>&1', $devicesOutput, $devicesExitCode);
        $devicesResult = implode("\n", $devicesOutput);
        if ($devicesExitCode !== 0) {
            http_response_code(503);
            echo json_encode(['ok' => false, 'mensaje' => 'ADB no pudo iniciar. Verifica la instalación de Android Platform Tools.']);
            exit();
        }
        if (stripos($devicesResult, 'unauthorized') !== false) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'La depuración USB está activa, pero Android todavía no autorizó esta PC. Desbloquea el celular y acepta “¿Permitir depuración USB?” (marca “Permitir siempre”). Si no aparece el aviso, Apache está ejecutándose como servicio LocalSystem: reinicia ADB desde tu sesión de Windows y vuelve a conectar el cable. También puedes revocar las autorizaciones USB en Opciones de desarrollador y reconectar.']);
            exit();
        }
        if (stripos($devicesResult, 'offline') !== false) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'ADB detecta el teléfono sin conexión. Desconecta y vuelve a conectar el cable USB con el teléfono desbloqueado.']);
            exit();
        }
        if (!preg_match('/^\s*\S+\s+device(?:\s|$)/m', $devicesResult)) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'No se detectó un teléfono autorizado por ADB. Conéctalo con un cable de datos, activa Depuración por USB en Opciones de desarrollador y acepta el aviso en el teléfono.']);
            exit();
        }

        exec($adbCommand . ' reverse tcp:8080 tcp:80 2>&1', $reverseOutput, $reverseExitCode);
        $reverseResult = implode("\n", $reverseOutput);
        if ($reverseExitCode !== 0 || stripos($reverseResult, 'error:') !== false) {
            error_log('ADB reverse falló: ' . $reverseResult);
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'ADB detectó el teléfono, pero no pudo crear el túnel USB. Desbloquea el teléfono, confirma la autorización de depuración y vuelve a conectar el cable.']);
            exit();
        }

        $appPath = parse_url($_SERVER['REQUEST_URI'] ?? '/index.php', PHP_URL_PATH);
        if (!is_string($appPath) || $appPath === '') $appPath = '/index.php';
        $appPath = str_replace(' ', '%20', $appPath);
        $url = 'http://localhost:8080' . $appPath . '?action=pos_escaner_movil&token=' . rawurlencode($token) . '&transporte=usb&scanner_destino=campo';
        // en Windows, escapeshellarg() reemplaza '%' por espacio (rompiendo '%20' en rutas
        // con espacios como 'clonacion%20harol') y el shell de Android corta la URL en '&' si no va
        // entre comillas simples. Se usa proc_open con arreglo de argumentos (sin pasar por cmd.exe)
        // y la URL entre comillas simples para el /system/bin/sh de Android.
        $remoteUrlArg = "'" . str_replace("'", "'\\''", $url) . "'";
        $proc = @proc_open(
            [$adb, 'shell', 'am start -a android.intent.action.VIEW -d ' . $remoteUrlArg],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (is_resource($proc)) {
            $stdout = (string)stream_get_contents($pipes[1]);
            $stderr = (string)stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $openExitCode = proc_close($proc);
            $openResult = trim($stdout . "\n" . $stderr);
        } else {
            $openExitCode = 1;
            $openResult = 'No se pudo iniciar el proceso ADB.';
        }
        if ($openExitCode !== 0 || stripos($openResult, 'Error:') !== false || stripos($openResult, 'Exception') !== false) {
            error_log('ADB no pudo abrir el lector móvil: ' . $openResult);
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'El teléfono está autorizado, pero Android no pudo abrir el lector. Comprueba que tenga un navegador instalado y vuelve a intentarlo.']);
            exit();
        }

        echo json_encode([
            'ok' => true,
            'mensaje' => 'Se solicitó abrir el lector en el teléfono. Acepta el permiso de cámara del navegador si aparece.',
            'url' => $url,
            'token' => $token
        ]);
        exit();
    }
}
?>
