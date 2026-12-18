<?php
require_once __DIR__ . '/../Core/AuthMiddleware.php';
require_once __DIR__ . '/../Core/Csrf.php';
require_once __DIR__ . '/../Core/UploadHelper.php';
require_once __DIR__ . '/../Core/ajaxHelper.php';
require_once __DIR__ . '/../Models/reportesModel.php';
require_once __DIR__ . '/../Models/configuracionModel.php';
require_once __DIR__ . '/../Models/kardexModel.php';
require_once __DIR__ . '/../Models/proveedorModel.php';
require_once __DIR__ . '/../Models/cajaModel.php';
require_once __DIR__ . '/../Models/deliveryModel.php';
require_once __DIR__ . '/../Models/productModel.php';
require_once __DIR__ . '/../Models/categoryModel.php';
require_once __DIR__ . '/../Models/pedidoModel.php';

class ControllerAdminERP {
    private $reportesModel;
    private $configuracionModel;
    private $kardexModel;
    private $proveedorModel;
    private $cajaModel;
    private $deliveryModel;
    private $productoModel;
    private $categoriaModel;
    private $pedidoModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->reportesModel = new ReportesModel();
        $this->configuracionModel = new ConfiguracionModel();
        $this->kardexModel = new KardexModel();
        $this->proveedorModel = new ProveedorModel();
        $this->cajaModel = new CajaModel();
        $this->deliveryModel = new DeliveryModel();
        $this->productoModel = new ProductoModel();
        $this->categoriaModel = new CategoryModel();
        $this->pedidoModel = new PedidoModel();
    }

    private function verificarAdmin() {
        AuthMiddleware::verificarAcceso(['admin']);
    }

    // diagnostico del 500 de Proveedores. Con
    // display_errors=0 un fallo de BD (p. ej. PDOException por columna
    // inexistente en la BD viva) llegaba al SPA como un 500 vacio y el toast
    // solo podia mostrar el mensaje generico. Esto NO tapa el error: sigue
    // siendo HTTP 500, se registra en el log de PHP y la ejecucion termina;
    // solo hace que el motivo real viaje en la respuesta (JSON si es AJAX,
    // para que handleHttpError lo muestre en el toast; texto plano si es
    // carga directa), de modo que el siguiente 500 se pueda diagnosticar sin
    // adivinar. Solo lo ve el administrador (verificarAdmin ya paso).
    private function responderErrorCargaModulo(string $modulo, Throwable $e): void {
        error_log($modulo . ': error al cargar datos: ' . $e->getMessage());
        $mensaje = 'No se pudo cargar ' . $modulo . ': ' . $e->getMessage();
        if (AjaxHelper::isAjax()) {
            AjaxHelper::jsonError($mensaje, 500);
        }
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo $mensaje;
        exit();
    }

    // =========================================================================
    // 1. DASHBOARD DE GANANCIAS & MÉTRICAS FINANCIERAS
    // =========================================================================
    public function dashboardGanancias() {
        $this->verificarAdmin();
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
        $metricas = $this->reportesModel->obtenerMetricasFinancieras();
        $valorizacion = $this->kardexModel->obtenerValorizacionInventario();

        // el aviso de claves de MercadoPago vive aqui
        // (panel del administrador), no en el checkout del cliente. Si las
        // claves no son del modo configurado, la tarjeta no se puede validar.
        $mpConfigMsg = '';
        try {
            require_once __DIR__ . '/../Core/MercadoPagoService.php';
            $mpVal = (new MercadoPagoService())->validarConfiguracion();
            if (!$mpVal['coincide']) {
                $mpConfigMsg = $mpVal['mensaje'];
            }
        } catch (Throwable $e) {
            $mpConfigMsg = '';
        }

        include __DIR__ . '/../Views/Admin/dashboard_ganancias.php';
    }

    private function filtrosReporte() {
        $desde = trim((string)($_GET['desde'] ?? ''));
        $hasta = trim((string)($_GET['hasta'] ?? ''));
        $canal = strtoupper(trim((string)($_GET['canal'] ?? 'all')));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $desde = date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $hasta = date('Y-m-d');
        }
        if (strtotime($desde) > strtotime($hasta)) {
            $temporal = $desde;
            $desde = $hasta;
            $hasta = $temporal;
        }
        if (!in_array($canal, ['POS', 'WEB'], true)) {
            $canal = 'all';
        }

        return [$desde, $hasta, $canal];
    }

    public function reportesAdmin() {
        $this->verificarAdmin();
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
        [$desde, $hasta, $canal] = $this->filtrosReporte();
        $reporte = $this->reportesModel->obtenerReporteVentas($desde, $hasta, $canal);

        include __DIR__ . '/../Views/Admin/reportes_admin.php';
    }

    public function exportarReporteVentas() {
        $this->verificarAdmin();
        [$desde, $hasta, $canal] = $this->filtrosReporte();
        $reporte = $this->reportesModel->obtenerReporteVentas($desde, $hasta, $canal);

        $nombreArchivo = 'reporte_ventas_' . $desde . '_' . $hasta . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $salida = fopen('php://output', 'w');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, ['Reporte de ventas', $desde . ' al ' . $hasta, 'Canal: ' . ($canal === 'all' ? 'Todos' : $canal)], ';');
        fputcsv($salida, [], ';');
        fputcsv($salida, ['Resumen'], ';');
        fputcsv($salida, ['Ventas totales', number_format((float)$reporte['total_ventas'], 2, '.', '')], ';');
        fputcsv($salida, ['Pedidos', (int)$reporte['total_pedidos']], ';');
        fputcsv($salida, ['Ticket promedio', number_format((float)$reporte['ticket_promedio'], 2, '.', '')], ';');
        fputcsv($salida, ['Costo de ventas', number_format((float)$reporte['cogs'], 2, '.', '')], ';');
        fputcsv($salida, ['Ganancia bruta', number_format((float)$reporte['ganancia_bruta'], 2, '.', '')], ';');
        fputcsv($salida, ['Margen bruto (%)', number_format((float)$reporte['margen_bruto'], 1, '.', '')], ';');
        fputcsv($salida, [], ';');

        fputcsv($salida, ['Ventas por día'], ';');
        fputcsv($salida, ['Fecha', 'Pedidos', 'Ventas', 'Costo', 'Ganancia'], ';');
        foreach ($reporte['por_dia'] as $fila) {
            fputcsv($salida, [$fila['fecha'], $fila['pedidos'], number_format((float)$fila['total'], 2, '.', ''), number_format((float)$fila['costo'], 2, '.', ''), number_format((float)$fila['ganancia'], 2, '.', '')], ';');
        }
        fputcsv($salida, [], ';');

        fputcsv($salida, ['Ventas por producto'], ';');
        fputcsv($salida, ['Producto', 'Subcategoría', 'Unidades', 'Ingresos', 'Costo', 'Ganancia', 'Margen (%)'], ';');
        foreach ($reporte['por_producto'] as $fila) {
            fputcsv($salida, [$fila['producto'], $fila['categoria'], $fila['unidades'], number_format((float)$fila['ingresos'], 2, '.', ''), number_format((float)$fila['costo'], 2, '.', ''), number_format((float)$fila['ganancia'], 2, '.', ''), number_format((float)$fila['margen'], 1, '.', '')], ';');
        }
        fputcsv($salida, [], ';');

        fputcsv($salida, ['Ventas por subcategoría'], ';');
        fputcsv($salida, ['Subcategoría', 'Unidades', 'Ingresos', 'Costo', 'Ganancia'], ';');
        foreach ($reporte['por_categoria'] as $fila) {
            fputcsv($salida, [$fila['categoria'], $fila['unidades'], number_format((float)$fila['ingresos'], 2, '.', ''), number_format((float)$fila['costo'], 2, '.', ''),number_format((float)$fila['ganancia'], 2, '.', '')], ';');
        }
        fputcsv($salida, [], ';');

        fputcsv($salida, ['Ventas por método de pago'], ';');
        fputcsv($salida, ['Método', 'Pedidos', 'Total'], ';');
        foreach ($reporte['por_metodo'] as $fila) {
            fputcsv($salida, [$fila['metodo'], $fila['pedidos'], number_format((float)$fila['total'], 2, '.', '')], ';');
        }

        fclose($salida);
        exit();
    }

    private function tokenConfiguracion() {
        if (empty($_SESSION['csrf_configuracion'])) {
            $_SESSION['csrf_configuracion'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_configuracion'];
    }

    public function configuracionAdmin() {
        $this->verificarAdmin();
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
        $configTienda = $this->configuracionModel->obtenerTienda();
        $configOperativa = $this->configuracionModel->obtenerOperativa();
        $csrfToken = $this->tokenConfiguracion();
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        include __DIR__ . '/../Views/Admin/configuracion_admin.php';
    }

    public function guardarConfiguracion() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=configuracion_admin');
            exit();
        }

        $token = (string)($_POST['csrf_token'] ?? '');
        if (!hash_equals((string)($_SESSION['csrf_configuracion'] ?? ''), $token)) {
            $_SESSION['flash_error'] = 'La sesión expiró. Vuelve a intentarlo.';
            header('Location: index.php?action=configuracion_admin');
            exit();
        }

        $guardadoTienda = $this->configuracionModel->guardarTienda($_POST);
        $datosOperativa = array_merge($this->configuracionModel->obtenerOperativa(), $_POST);
        $guardadoOperativa = $this->configuracionModel->guardarOperativa($datosOperativa);

        if ($guardadoTienda && $guardadoOperativa) {
            $_SESSION['flash_success'] = 'Configuración actualizada correctamente.';
        } else {
            $_SESSION['flash_error'] = 'No se pudo guardar la configuración. Revisa los datos e inténtalo de nuevo.';
        }

        header('Location: index.php?action=configuracion_admin');
        exit();
    }

    // =========================================================================
    // 2. KARDEX VALORIZADO
    // =========================================================================
    public function kardexAdmin() {
        $this->verificarAdmin();
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
        $idProdFiltro = isset($_GET['id_producto']) ? (int)$_GET['id_producto'] : null;
        $fechaDesde = trim($_GET['fecha_desde'] ?? '');
        $fechaHasta = trim($_GET['fecha_hasta'] ?? '');
        $orden = ($_GET['orden'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $porPagina = 1000;
        $totalMovimientos = $this->kardexModel->contarMovimientos($idProdFiltro, $fechaDesde, $fechaHasta);
        $totalPaginas = max(1, (int)ceil($totalMovimientos / 5));
        $pagina = 1;
        $movimientos = $this->kardexModel->listarMovimientos(
            $idProdFiltro,
            $porPagina,
            0,
            $fechaDesde,
            $fechaHasta,
            $orden
        );
        $productos = $this->productoModel->obtenerTodos();
        $valorizacion = $this->kardexModel->obtenerValorizacionInventario();

        include __DIR__ . '/../Views/Admin/kardex_admin.php';
    }

    public function ajustarKardex() {
        $this->verificarAdmin();
        // antes solo se exigia POST; ahora tambien token CSRF.
        Csrf::requirePostAndToken('kardex_admin');

        $idProducto = (int)($_POST['id_producto'] ?? 0);
        $tipoOperacion = trim($_POST['tipo_operacion'] ?? 'ajuste');
        $cantidad = (int)($_POST['cantidad'] ?? 0);
        $nuevoStock = isset($_POST['nuevo_stock']) ? (int)$_POST['nuevo_stock'] : 0;
        $motivo = trim($_POST['motivo'] ?? 'Ajuste manual de inventario');
        $idUsuario = (int)$_SESSION['usuario_id'];

        $res = $this->kardexModel->ajustarStockFlexible($idProducto, $tipoOperacion, $cantidad, $nuevoStock, $motivo, $idUsuario);
        if ($res['ok']) {
            $_SESSION['flash_success'] = $res['mensaje'];
        } else {
            $_SESSION['flash_error'] = $res['mensaje'];
        }
        header('Location: index.php?action=kardex_admin');
        exit();
    }

    // =========================================================================
    // 3. COMPRAS & REPOSICIONES (Módulo Operativo)
    // =========================================================================
    public function comprasAdmin() {
        $this->verificarAdmin();
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
        try {
            $proveedores = $this->proveedorModel->listarProveedores(true);
            $reposiciones = $this->proveedorModel->listarReposiciones(500);
            $productos = $this->productoModel->obtenerTodos();
            $categorias = $this->categoriaModel->getCategoria();
            $sesionCajaActiva = $this->cajaModel->obtenerSesionActiva();
            $estadisticas = $this->proveedorModel->obtenerEstadisticasProveedores();
        } catch (Throwable $e) {
            $this->responderErrorCargaModulo('Compras', $e);
        }
        $historial = $reposiciones;
        $saldoCaja = 0.00;
        if ($sesionCajaActiva) {
            $saldoCaja = (float)$sesionCajaActiva['monto_apertura'] + (float)$sesionCajaActiva['total_venta'] + (float)$sesionCajaActiva['total_ingresos'] - (float)$sesionCajaActiva['total_egresos'];
        }

        include __DIR__ . '/../Views/Admin/compras_admin.php';
    }

    // =========================================================================
    // 3.1 PROVEEDORES (Directorio & Catálogo Maestro)
    // =========================================================================
    public function proveedoresAdmin() {
        $this->verificarAdmin();
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
        try {
            $proveedores = $this->proveedorModel->listarProveedores(false);
            $reposiciones = $this->proveedorModel->listarReposiciones(500);
            $productos = $this->productoModel->obtenerTodos();
            $categorias = $this->categoriaModel->getCategoria();
            $sesionCajaActiva = $this->cajaModel->obtenerSesionActiva();
            $estadisticas = $this->proveedorModel->obtenerEstadisticasProveedores();
        } catch (Throwable $e) {
            $this->responderErrorCargaModulo('Proveedores', $e);
        }
        $saldoCaja = 0.00;
        if ($sesionCajaActiva) {
            $saldoCaja = (float)$sesionCajaActiva['monto_apertura'] + (float)$sesionCajaActiva['total_venta'] + (float)$sesionCajaActiva['total_ingresos'] - (float)$sesionCajaActiva['total_egresos'];
        }

        include __DIR__ . '/../Views/Admin/proveedores_admin.php';
    }

    public function crearProveedor() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // token CSRF (el form lleva Csrf::field()).
            Csrf::requirePostAndToken('proveedores_admin');
            // el modal de proveedores postea SIEMPRE a
            // guardar_proveedor, tambien al editar (el JS rellena prov_id
            // pero no cambia el action). El despacho crear/editar se hace
            // aqui, en servidor: con id_proveedor valido se actualiza y
            // NUNCA se inserta un duplicado.
            $id = (int)($_POST['id_proveedor'] ?? 0);
            $ruc = trim($_POST['ruc'] ?? '');
            $razon = trim($_POST['razon_social'] ?? '');
            $contacto = trim($_POST['contacto_nombre'] ?? '');
            // telefono de Peru: se guardan solo digitos; si viene
            // con valor debe ser 9 digitos y empezar con 9 (ej: 914412241).
            $telefono = preg_replace('/\D/', '', trim($_POST['telefono'] ?? ''));
            $correo = trim($_POST['correo'] ?? '');
            $direccion = trim($_POST['direccion'] ?? '');

            if (empty($razon)) {
                $_SESSION['flash_error'] = 'La Razón Social es obligatoria';
            } elseif ($telefono !== '' && !preg_match('/^9\d{8}$/', $telefono)) {
                $_SESSION['flash_error'] = 'El teléfono debe ser un número de Perú: 9 dígitos y empezar con 9 (ej: 914 412 241).';
            } elseif ($id > 0) {
                // Edicion: id existente -> UPDATE; id inexistente -> error, sin INSERT.
                try {
                    if (!$this->proveedorModel->obtenerProveedor($id)) {
                        $_SESSION['flash_error'] = 'Proveedor no encontrado: no se ha creado ningún proveedor nuevo';
                    } elseif ($this->proveedorModel->actualizarProveedor($id, $ruc, $razon, $contacto, $telefono, $correo, $direccion)) {
                        $_SESSION['flash_success'] = 'Proveedor actualizado con éxito';
                    } else {
                        $_SESSION['flash_error'] = 'Proveedor no encontrado: no se ha creado ningún proveedor nuevo';
                    }
                } catch (PDOException $e) {
                    $_SESSION['flash_error'] = ($e->getCode() === '23000')
                        ? 'Ya existe un proveedor con ese RUC'
                        : 'No se pudo actualizar el proveedor';
                }
            } else {
                // el modelo ahora devuelve false con
                // RUC duplicado (antes lanzaba la excepcion). Se comprueba
                // el valor devuelto, no solo la excepcion.
                try {
                    if ($this->proveedorModel->crearProveedor($ruc, $razon, $contacto, $telefono, $correo, $direccion)) {
                        $_SESSION['flash_success'] = 'Proveedor registrado con éxito';
                    } else {
                        $_SESSION['flash_error'] = 'Ya existe un proveedor con ese RUC';
                    }
                } catch (PDOException $e) {
                    $_SESSION['flash_error'] = ($e->getCode() === '23000')
                        ? 'Ya existe un proveedor con ese RUC'
                        : 'No se pudo registrar el proveedor';
                }
            }
        }
        header('Location: index.php?action=proveedores_admin');
        exit();
    }

    public function actualizarProveedor() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // token CSRF (el form lleva Csrf::field()).
            Csrf::requirePostAndToken('proveedores_admin');
            $id = (int)($_POST['id_proveedor'] ?? 0);
            $ruc = trim($_POST['ruc'] ?? '');
            $razon = trim($_POST['razon_social'] ?? '');
            $contacto = trim($_POST['contacto_nombre'] ?? '');
            // telefono de Peru: solo digitos; 9 digitos y empezar con 9.
            $telefono = preg_replace('/\D/', '', trim($_POST['telefono'] ?? ''));
            $correo = trim($_POST['correo'] ?? '');
            $direccion = trim($_POST['direccion'] ?? '');

            if ($id <= 0 || empty($razon)) {
                $_SESSION['flash_error'] = 'Datos inválidos para actualizar proveedor';
            } elseif ($telefono !== '' && !preg_match('/^9\d{8}$/', $telefono)) {
                $_SESSION['flash_error'] = 'El teléfono debe ser un número de Perú: 9 dígitos y empezar con 9 (ej: 914 412 241).';
            } elseif ($id > 0 && !empty($razon)) {
                // actualizarProveedor() devuelve false si el
                // id no existe; un RUC duplicado lanza PDOException (23000).
                try {
                    if ($this->proveedorModel->actualizarProveedor($id, $ruc, $razon, $contacto, $telefono, $correo, $direccion)) {
                        $_SESSION['flash_success'] = 'Proveedor actualizado con éxito';
                    } else {
                        $_SESSION['flash_error'] = 'Proveedor no encontrado: no se ha creado ningún proveedor nuevo';
                    }
                } catch (PDOException $e) {
                    $_SESSION['flash_error'] = ($e->getCode() === '23000')
                        ? 'Ya existe un proveedor con ese RUC'
                        : 'No se pudo actualizar el proveedor';
                }
            }
        }
        header('Location: index.php?action=proveedores_admin');
        exit();
    }

    // elimina un proveedor (solo admin, POST con CSRF).
    // El modelo rechaza borrarlo si tiene compras registradas.
    public function eliminarProveedor() {
        $this->verificarAdmin();
        Csrf::requirePostAndToken('proveedores_admin');
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            if (AjaxHelper::isAjax()) AjaxHelper::jsonError('ID de proveedor inválido', 422);
            $_SESSION['flash_error'] = 'ID de proveedor inválido';
            header("Location: index.php?action=proveedores_admin");
            exit();
        }
        $prov = $this->proveedorModel->obtenerProveedor($id);
        if (!$prov) {
            if (AjaxHelper::isAjax()) AjaxHelper::jsonError('Proveedor no encontrado', 404);
            $_SESSION['flash_error'] = 'Proveedor no encontrado';
            header("Location: index.php?action=proveedores_admin");
            exit();
        }
        if (!$this->proveedorModel->eliminarProveedor($id)) {
            $msg = 'No se puede eliminar el proveedor porque tiene compras registradas. Solo se puede inactivar.';
            if (AjaxHelper::isAjax()) AjaxHelper::jsonError($msg, 422);
            $_SESSION['flash_error'] = $msg;
            header("Location: index.php?action=proveedores_admin");
            exit();
        }
        $msg = 'Proveedor "' . htmlspecialchars($prov['razon_social']) . '" eliminado correctamente.';
        $_SESSION['flash_success'] = $msg;
        if (AjaxHelper::isAjax()) AjaxHelper::jsonResponse(true, $msg, []);
        header("Location: index.php?action=proveedores_admin");
        exit();
    }

    public function toggleProveedor() {
        $this->verificarAdmin();
        // antes se podia cambiar el estado por GET sin token CSRF.
        Csrf::requirePostAndToken('proveedores_admin');
        // las dos lecturas directas de $_POST
        // que quedaban en el proyecto ahora usan filter_input, como el
        // resto del codigo. El valor se reduce igual a 1/0 por el ternario.
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $estado = filter_input(INPUT_POST, 'estado', FILTER_VALIDATE_INT);
        if ($estado === null) {
            $nuevoEstado = filter_input(INPUT_POST, 'nuevo_estado', FILTER_SANITIZE_STRING);
            if ($nuevoEstado !== null) {
                $estado = strtolower($nuevoEstado) === 'activo' ? 1 : 0;
            }
        }

        if ($id) {
            $prov = $this->proveedorModel->obtenerProveedor($id);
            if ($prov) {
                $nuevoEstado = $estado !== null ? $estado : ($prov['activo'] ? 0 : 1);
                $this->proveedorModel->cambiarEstado($id, $nuevoEstado);
                $accionTexto = $nuevoEstado ? 'activado' : 'inactivado';
                $msg = 'Proveedor "' . htmlspecialchars($prov['razon_social']) . '" ' . $accionTexto . ' correctamente.';
                $_SESSION['flash_success'] = $msg;
                if (AjaxHelper::isAjax()) {
                    AjaxHelper::jsonResponse(true, $msg, ['nuevo_estado' => $nuevoEstado]);
                }
            } else {
                $_SESSION['flash_error'] = 'Proveedor no encontrado';
                if (AjaxHelper::isAjax()) AjaxHelper::jsonError('Proveedor no encontrado', 404);
            }
        } else {
            $_SESSION['flash_error'] = 'ID de proveedor inválido';
            if (AjaxHelper::isAjax()) AjaxHelper::jsonError('ID de proveedor inválido', 422);
        }
        header('Location: index.php?action=proveedores_admin');
        exit();
    }

    // procesa una imagen del producto nuevo de la compra.
    // Toma el archivo subido (si hay) o una URL valida; devuelve la ruta
    // a guardar en producto.imagen o null si no se subio ninguna.
    private function procesarImagenCompra($fileKey, $urlKey) {
        if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
            $subida = UploadHelper::saveImageUpload($_FILES[$fileKey], './uploads/productos/', 'uploads/productos/', 'prod', UploadHelper::MAX_IMAGE_BYTES);
            if ($subida !== null) {
                return $subida;
            }
        }
        $url = trim(filter_input(INPUT_POST, $urlKey, FILTER_SANITIZE_URL) ?? '');
        $urlValida = UploadHelper::validateImageUrl($url);
        if ($urlValida !== null) {
            return $urlValida;
        }
        return null;
    }

    public function registrarCompraProveedor() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // token CSRF (el form lleva Csrf::field()).
            Csrf::requirePostAndToken('compras_admin');
            $tipoIngreso = $_POST['tipo_ingreso'] ?? 'existente';
            $esNuevoProd = ($tipoIngreso === 'nuevo') || (isset($_POST['es_nuevo_producto']) && $_POST['es_nuevo_producto'] == '1');
            $idProducto = (int)($_POST['id_producto'] ?? 0);
            $idProveedor = !empty($_POST['id_proveedor']) ? (int)$_POST['id_proveedor'] : null;
            $idUsuario = (int)($_SESSION['usuario_id'] ?? 1);
            $cantidad = (int)($_POST['cantidad'] ?? 0);
            $costoUnit = (float)($_POST['costo_unitario'] ?? ($_POST['precio_unitario'] ?? 0));
            $precioSugerido = !empty($_POST['precio_venta_sugerido']) ? (float)$_POST['precio_venta_sugerido'] : (!empty($_POST['precio_venta']) ? (float)$_POST['precio_venta'] : null);
            $actualizarOferta = isset($_POST['actualizar_oferta']) && $_POST['actualizar_oferta'] == '1';
            $precioAnterior = null;
            if ($actualizarOferta && isset($_POST['en_oferta']) && $_POST['en_oferta'] == '1' && !empty($_POST['precio_anterior'])) {
                $precioAnterior = (float)$_POST['precio_anterior'];
            }
            $comprobante = trim($_POST['nro_comprobante'] ?? ($_POST['numero_comprobante'] ?? ''));
            $lote = trim($_POST['lote'] ?? '');
            $vencimiento = !empty($_POST['fecha_vencimiento']) ? trim($_POST['fecha_vencimiento']) : null;
            $observacion = trim($_POST['observacion'] ?? ($_POST['observaciones'] ?? ''));
            $descontarDeCaja = isset($_POST['descontar_caja']) && $_POST['descontar_caja'] == '1';

            $datosNuevoProd = null;
            if ($esNuevoProd) {
                // sin categoría elegida no se crea el producto.
                // Antes caía en id 1 (Frutas) y quedaba invisible en su pestaña.
                if (empty($_POST['id_categoria_nuevo']) && empty($_POST['nuevo_categoria'])) {
                    $_SESSION['flash_error'] = 'Elige la categoría del producto nuevo. Sin categoría, quedaría clasificado en Frutas.';
                    header('Location: index.php?action=compras_admin');
                    exit();
                }
                if (empty($precioSugerido) && !empty($_POST['nuevo_precio_venta'])) {
                    $precioSugerido = (float)$_POST['nuevo_precio_venta'];
                }
                $datosNuevoProd = [
                    'nombre' => trim($_POST['nombre_nuevo_producto'] ?? ($_POST['nuevo_nombre'] ?? '')),
                    'sku' => trim($_POST['sku_nuevo_producto'] ?? ($_POST['nuevo_sku'] ?? '')),
                    'codigo_barras' => trim($_POST['nuevo_codigo_barras'] ?? ($_POST['codigo_barras'] ?? '')),
                    'id_categoria' => (int)($_POST['id_categoria_nuevo'] ?? ($_POST['nuevo_categoria'] ?? 1)),
                    // unidad de medida y stock minimo del producto
                    // nuevo (igual que en el modal Registrar Nuevo Producto).
                    // Antes quedaban fijos en UND y 5.
                    'unidad_medida' => trim($_POST['unidad_medida_nuevo'] ?? 'UND') ?: 'UND',
                    'stock_minimo' => (float)($_POST['stock_minimo_nuevo'] ?? 5),
                    // imagenes del producto nuevo. Antes el formulario
                    // de compra no tenia donde subirlas y el producto quedaba
                    // con la imagen por defecto. Igual que
                    // ControllerProducto::processImageUpload: archivo subido
                    // (MIME real con finfo, max. 3 MB) o URL valida; si no hay
                    // ninguna, queda null y el modelo usa la imagen por defecto.
                    'imagen' => $this->procesarImagenCompra('imagen', 'imagen_url'),
                    'imagen_2' => $this->procesarImagenCompra('imagen_2', 'imagen_url_2'),
                    'imagen_3' => $this->procesarImagenCompra('imagen_3', 'imagen_url_3'),
                    'imagen_4' => $this->procesarImagenCompra('imagen_4', 'imagen_url_4')
                ];
            }

            $sesionActiva = $this->cajaModel->obtenerSesionActiva();
            $idSesion = $sesionActiva ? (int)$sesionActiva['id_sesion'] : null;

            $res = $this->proveedorModel->registrarCompraReposicion(
                $idProducto,
                $idProveedor,
                $idUsuario,
                $cantidad,
                $costoUnit,
                $precioSugerido,
                $comprobante,
                $lote,
                $vencimiento,
                $observacion,
                $descontarDeCaja,
                $idSesion,
                $datosNuevoProd,
                $precioAnterior,
                $actualizarOferta
            );

            if ($res['ok']) {
                $_SESSION['flash_success'] = $res['mensaje'];
            } else {
                $_SESSION['flash_error'] = $res['mensaje'];
            }
        }
        // redirect_to solo con whitelist.
        $dest = Csrf::redirectSeguro($_POST['redirect_to'] ?? 'compras_admin', ['compras_admin', 'proveedores_admin'], 'compras_admin');
        header('Location: index.php?action=' . $dest);
        exit();
    }

    // =========================================================================
    // 4. CONTROL DE CAJA CHICA & ARQUEO
    // =========================================================================
    public function cajaAdmin() {
        $this->verificarAdmin();
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
        $idUsuario = (int)$_SESSION['usuario_id'];
        
        $sesionActiva = $this->cajaModel->obtenerSesionActivaEmpleado();
        $resumen = null;
        $movimientos = [];

        if ($sesionActiva) {
            $resumen = $this->cajaModel->calcularResumenCaja($sesionActiva['id_sesion']);
            $movimientos = $this->cajaModel->listarMovimientos($sesionActiva['id_sesion']);
        }

        $historialSesiones = $this->cajaModel->listarHistorialSesiones(50);
        $soloLectura = true;

        include __DIR__ . '/../Views/Admin/caja_admin.php';
    }

    public function aperturaCaja() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // token CSRF.
            Csrf::requirePostAndToken('caja_admin');
            $montoRaw = trim((string)($_POST['monto_apertura'] ?? ''));
            if ($montoRaw === '' || preg_match('/^\d+(\.\d{1,2})?$/', $montoRaw) !== 1) {
                $_SESSION['flash_error'] = 'Ingresa un fondo inicial válido (monto numérico mayor o igual a 0, máximo 2 decimales).';
                header('Location: index.php?action=caja_admin');
                exit();
            }
            $idUsuario = (int)$_SESSION['usuario_id'];
            $cajaId = trim($_POST['caja_id'] ?? 'CAJA-01');

            $res = $this->cajaModel->abrirCaja($idUsuario, $montoRaw, $cajaId);
            if ($res['ok']) {
                $_SESSION['flash_success'] = $res['mensaje'];
            } else {
                $_SESSION['flash_error'] = $res['mensaje'];
            }
        }
        header('Location: index.php?action=caja_admin');
        exit();
    }

    public function movimientoCaja() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // token CSRF.
            Csrf::requirePostAndToken('caja_admin');
            $idSesion = (int)($_POST['id_sesion'] ?? 0);
            $tipo = trim($_POST['tipo'] ?? 'EGRESO');
            $categoria = trim($_POST['categoria'] ?? 'otro');
            $monto = (float)($_POST['monto'] ?? 0);
            $motivo = trim($_POST['motivo'] ?? '');
            $comprobante = trim($_POST['comprobante'] ?? '');
            $idUsuario = (int)$_SESSION['usuario_id'];

            if ($idSesion <= 0 || $monto <= 0 || empty($motivo)) {
                $_SESSION['flash_error'] = 'Por favor complete todos los datos del movimiento';
            } else {
                $res = $this->cajaModel->registrarMovimiento($idSesion, $idUsuario, $tipo, $categoria, $monto, $motivo, $comprobante, true);
                if ($res['ok']) {
                    $_SESSION['flash_success'] = $res['mensaje'];
                } else {
                    $_SESSION['flash_error'] = $res['mensaje'];
                }
            }
        }
        header('Location: index.php?action=caja_admin');
        exit();
    }

    public function cierreCaja() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // token CSRF.
            Csrf::requirePostAndToken('caja_admin');
            $idSesion = (int)($_POST['id_sesion'] ?? 0);
            $montoReal = (float)($_POST['monto_cierre_real'] ?? 0);
            $observacion = trim($_POST['observacion_cierre'] ?? '');

            if ($idSesion <= 0 || $observacion === '') {
                $msg = 'Indica la sesión y una observación para cerrar la caja';
                $_SESSION['flash_error'] = $msg;
                AppLogger::auditBusiness('CIERRE DE CAJA ADMIN', false, $msg, [
                    'ID SESION' => (string)$idSesion,
                    'MONTO CONTADO' => 'S/ ' . number_format($montoReal, 2),
                    'OBSERVACION' => $observacion === '' ? null : $observacion,
                ]);
            } else {
                $res = $this->cajaModel->cerrarCaja($idSesion, $montoReal, mb_substr($observacion, 0, 500), null, true);
                if ($res['ok']) {
                    $_SESSION['flash_success'] = $res['mensaje'] . '. Esperado: S/ ' . number_format($res['esperado'], 2) . ' | Contado: S/ ' . number_format($res['real'], 2) . ' | Diferencia: S/ ' . number_format($res['diferencia'], 2);
                } else {
                    $_SESSION['flash_error'] = $res['mensaje'];
                }
                $campos = [
                    'ID SESION' => (string)$idSesion,
                    'MONTO CONTADO' => 'S/ ' . number_format($montoReal, 2),
                    'OBSERVACION' => $observacion,
                ];
                if (isset($res['esperado'])) {
                    $campos['MONTO ESPERADO'] = 'S/ ' . number_format((float)$res['esperado'], 2);
                    $campos['DIFERENCIA'] = 'S/ ' . number_format((float)$res['diferencia'], 2);
                }
                AppLogger::auditBusiness('CIERRE DE CAJA ADMIN', (bool)$res['ok'], (string)$res['mensaje'], $campos);
            }
        }
        header('Location: index.php?action=caja_admin');
        exit();
    }

    // =========================================================================
    // 5. DELIVERY & DESPACHO
    // =========================================================================
    public function deliveryAdmin() {
        $this->verificarAdmin();
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
        $filtroEstado = $_GET['estado'] ?? null;
        $envios = $this->deliveryModel->listarEnvios($filtroEstado);
        $repartidores = $this->deliveryModel->listarRepartidores();

        // HU33: Bandeja de Pedidos Pendientes (dentro de Logística y Despacho)
        include __DIR__ . '/../Views/Admin/delivery_admin.php';
    }

    // envios de Logistica en JSON para que la
    // vista se actualice sola sin recargar. Recibe: nada por POST (GET de
    // lectura, mismo filtro ?estado= que deliveryAdmin). Devuelve: {ok, envios[]}
    // con la misma estructura que deliveryAdmin() (listarEnvios). Solo admin.
    public function deliveryAdminDatos() {
        $this->verificarAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $filtroEstado = $_GET['estado'] ?? null;
        $envios = $this->deliveryModel->listarEnvios($filtroEstado);
        echo json_encode(['ok' => true, 'envios' => $envios], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit();
    }

    public function asignarRepartidor() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // token CSRF.
            Csrf::requirePostAndToken('delivery_admin');
            $idEnvio = (int)($_POST['id_envio'] ?? 0);
            $idRepartidor = (int)($_POST['id_repartidor'] ?? 0);
            $esAjax = AjaxHelper::isAjax() || !empty($_POST['is_ajax']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

            if ($idEnvio > 0 && $idRepartidor > 0) {
                // solo se puede asignar repartidor cuando
                // el pedido ya esta listo para envio. Recibe el estado actual
                // y rechaza con un mensaje claro si aun no esta listo.
                $estadoActual = $this->deliveryModel->obtenerEstadoEnvio($idEnvio);
                if ($estadoActual !== 'Listo para Envio') {
                    $msg = 'Solo se puede asignar un repartidor cuando el pedido está listo para envío.';
                    if ($esAjax) {
                        AjaxHelper::jsonError($msg, 422);
                    }
                    $_SESSION['flash_error'] = $msg;
                    header('Location: index.php?action=delivery_admin');
                    exit();
                }
                // el modelo devuelve false si el usuario no existe
                // o no tiene rol repartidor; antes se respondia exito igual.
                $asignado = $this->deliveryModel->asignarRepartidor($idEnvio, $idRepartidor);
                if (!$asignado) {
                    if ($esAjax) {
                        AjaxHelper::jsonError('El repartidor seleccionado no existe o no tiene el rol de repartidor.', 422);
                    }
                    $_SESSION['flash_error'] = 'El repartidor seleccionado no existe o no tiene el rol de repartidor.';
                    header('Location: index.php?action=delivery_admin');
                    exit();
                }
                if ($esAjax) {
                    AjaxHelper::jsonResponse(true, 'Repartidor asignado con éxito');
                }
                $_SESSION['flash_success'] = 'Repartidor asignado con éxito';
            } else {
                if ($esAjax) {
                    AjaxHelper::jsonError('Seleccione un repartidor válido', 422);
                }
                $_SESSION['flash_error'] = 'Seleccione un repartidor válido';
            }
        }
        header('Location: index.php?action=delivery_admin');
        exit();
    }

    public function actualizarEstadoDelivery() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // token CSRF.
            Csrf::requirePostAndToken('delivery_admin');
            $idEnvio = (int)($_POST['id_envio'] ?? 0);
            $idPedido = (int)($_POST['id_pedido'] ?? 0);
            $nuevoEstado = trim($_POST['nuevo_estado'] ?? '');
            $cobrado = isset($_POST['cobrado']) ? (int)$_POST['cobrado'] : null;
            $liquidado = isset($_POST['liquidado']) ? (int)$_POST['liquidado'] : null;
            $notas = trim($_POST['notas'] ?? '');
            $esAjax = AjaxHelper::isAjax() || !empty($_POST['is_ajax']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

            // 'Listo para Envio' es el estado en que el pedido
            // ya esta preparado y listo para que el repartidor lo reciba.
            $estadosPermitidos = $idEnvio > 0
                ? ['Pendiente', 'En Preparacion', 'Listo para Envio', 'En Ruta', 'Fallido']
                : ['Pendiente', 'En Preparacion', 'Listo para Recojo', 'Entregado', 'Cancelado'];
            if (!in_array($nuevoEstado, $estadosPermitidos, true)) {
                if ($esAjax) {
                    AjaxHelper::jsonError('El estado seleccionado no es válido para este pedido.', 422);
                }
                $_SESSION['flash_error'] = 'El estado seleccionado no es válido para este pedido.';
                header('Location: index.php?action=delivery_admin');
                exit();
            }

            if ($nuevoEstado === 'En Ruta' && $idEnvio > 0 && !$this->deliveryModel->envioTieneRepartidor($idEnvio)) {
                if ($esAjax) {
                    AjaxHelper::jsonError('Asigna un repartidor antes de marcar el envío como En Ruta.', 422);
                }
                $_SESSION['flash_error'] = 'Asigna un repartidor antes de marcar el envío como En Ruta.';
                header('Location: index.php?action=delivery_admin');
                exit();
            }

            $esCancelacion = in_array($nuevoEstado, ['Fallido', 'Cancelado'], true);
            if ($esCancelacion) {
                if ($notas === '') {
                    if ($esAjax) {
                        AjaxHelper::jsonError('Indica el motivo de la cancelación.', 422);
                    }
                    $_SESSION['flash_error'] = 'Indica el motivo de la cancelación.';
                    header('Location: index.php?action=delivery_admin');
                    exit();
                }
                $notas = '[Cancelación: ' . $notas . ']';
            } else {
                $notas = '';
            }

            if (($idEnvio > 0 || $idPedido > 0) && !empty($nuevoEstado)) {
                $estadoAnterior = '';
                if ($idPedido > 0) {
                    $pedidoAntes = $this->pedidoModel->getPedidoByIdAdmin($idPedido);
                    $estadoAnterior = (string)($pedidoAntes['estado'] ?? '');
                }

                $this->deliveryModel->actualizarEstadoDelivery($idEnvio, $nuevoEstado, $cobrado, $liquidado, $notas, $idPedido);

                if ($idPedido > 0) {
                    try {
                        require_once __DIR__ . '/../Models/notificacionEmailModel.php';
                        (new NotificacionEmailModel())->enviarActualizacionEstado($idPedido, $nuevoEstado, $notas, $estadoAnterior);
                    } catch (Throwable $e) {
                        error_log('No se pudo enviar el aviso de estado del pedido ' . $idPedido . ': ' . $e->getMessage());
                    }
                }

                if ($esAjax) {
                    AjaxHelper::jsonResponse(true, 'Estado actualizado a: ' . $nuevoEstado);
                }
                $_SESSION['flash_success'] = 'Estado actualizado a: ' . $nuevoEstado;
            } else {
                if ($esAjax) {
                    AjaxHelper::jsonError('Datos insuficientes para actualizar el pedido/envío', 422);
                }
                $_SESSION['flash_error'] = 'Datos insuficientes para actualizar el pedido/envío';
            }
        }
        header('Location: index.php?action=delivery_admin');
        exit();
    }

    // =========================================================================
    // 7. EDICIÓN DE CARRUSEL & BANNERS
    // =========================================================================
    public function carruselAdmin() {
        $this->verificarAdmin();
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador');
        $carruselConfigFile = __DIR__ . '/../Config/carrusel.json';
        $slidesCarrusel = file_exists($carruselConfigFile) ? json_decode(file_get_contents($carruselConfigFile), true) : [];
        if (empty($slidesCarrusel) || !is_array($slidesCarrusel)) {
            $slidesCarrusel = [
                [
                    "tag" => "OFERTA DE LA SEMANA",
                    "titulo" => "Abarrotes y Productos Frescos al Mejor Precio",
                    "descripcion" => "Aprovecha descuentos de hasta 25% en tu primera compra en línea.",
                    "boton" => "Ver Ofertas",
                    "link" => "#catalogo",
                    "bg" => "#15803D",
                    "imagen" => "Images/123.webp"
                ],
                [
                    "tag" => "LÁCTEOS Y BEBIDAS",
                    "titulo" => "Calidad y Frescura Directo a tu Hogar",
                    "descripcion" => "Leche gloria, jugos naturales y bebidas con entrega rápida garantizada.",
                    "boton" => "Comprar Ahora",
                    "link" => "#catalogo",
                    "bg" => "#1e3a8a",
                    "imagen" => "Images/123.webp"
                ],
                [
                    "tag" => "DELIVERY GRATIS",
                    "titulo" => "Envíos Inmediatos en Todo el Distrito",
                    "descripcion" => "Haz tu pedido hoy y recíbelo en la puerta de tu casa en menos de 45 minutos.",
                    "boton" => "Hacer Pedido",
                    "link" => "#catalogo",
                    "bg" => "#065f46",
                    "imagen" => "Images/123.webp"
                ],
                [
                    "tag" => "PAGO SEGURO",
                    "titulo" => "Paga Fácil con Yape, Plin o Tarjeta",
                    "descripcion" => "Validación automática de tus pagos al instante sin esperas.",
                    "boton" => "Explorar Tienda",
                    "link" => "#catalogo",
                    "bg" => "#4c1d95",
                    "imagen" => "Images/123.webp"
                ]
            ];
        }
        $flash_success = $_SESSION['flash_success'] ?? null;
        $flash_error = $_SESSION['flash_error'] ?? null;
        require_once 'Models/momentConModel.php';
        require_once 'Models/grupoMomentModel.php';
        require_once 'Models/categoryModel.php';

        $momentModel = new MomentConModel();
        $grupoModel  = new GrupMomentModel();
        $catModel    = new CategoryModel();

        $macrocategorias = $momentModel->getMomento();
        $gruposCategorias = $grupoModel->getGrupo();
        $subcategorias    = $catModel->getCategoria();

        include 'Views/Admin/carrusel_admin.php';
    }

    public function guardarCarrusel() {
        $this->verificarAdmin();

        $isFormSubmit = isset($_POST['guardar_form_carrusel']);
        // el form lleva Csrf::field(); el fallback JSON envia el
        // token en la cabecera X-CSRF-Token (o en csrf_token del POST).
        if ($isFormSubmit) {
            Csrf::requirePostAndToken('carrusel_admin');
        } else {
            $tokenJson = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
            if (!Csrf::validate($tokenJson)) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(419);
                echo json_encode(['ok' => false, 'mensaje' => 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.']);
                exit();
            }
        }
        $isAjaxRequest = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
        $file = __DIR__ . '/../Config/carrusel.json';
        $currentSlides = file_exists($file) ? json_decode(file_get_contents($file), true) : [];

        if ($isFormSubmit) {
            $slides = [];
            $uploadsDir = 'uploads/banners/';
            UploadHelper::ensureUploadDir($uploadsDir);

            $indices = $_POST['slide_indices'] ?? [];
            if (empty($indices) || !is_array($indices)) {
                $indices = range(0, count($currentSlides) > 0 ? count($currentSlides) - 1 : 3);
            }

            foreach ($indices as $i) {
                $link = trim($_POST["link_$i"] ?? ($_POST["enlace_$i"] ?? '#sugerenciasGrid'));
                if (empty($link)) $link = '#sugerenciasGrid';
                // la URL heredada tambien se valida (allowlist, sin javascript:/data:).
                $imagen = UploadHelper::validateImageUrl($_POST["imagen_url_$i"] ?? ($currentSlides[$i]['imagen'] ?? ''));
                if ($imagen === null) {
                    $imagen = '';
                }

                if (isset($_FILES["imagen_file_$i"]) && $_FILES["imagen_file_$i"]['error'] === UPLOAD_ERR_OK) {
                    // MIME real con finfo, extension derivada del MIME,
                    // nombre aleatorio y maximo 3 MB (patron del voucher).
                    $subida = UploadHelper::saveImageUpload($_FILES["imagen_file_$i"], $uploadsDir, 'uploads/banners/', 'banner', UploadHelper::MAX_IMAGE_BYTES);
                    if ($subida !== null) {
                        $imagen = $subida;
                    }
                }

                if ($imagen !== '') {
                    $slides[] = [
                        'imagen' => $imagen,
                        'link' => $link,
                        'enlace' => $link,
                        'boton' => 'Ver más',
                        'tag' => '',
                        'titulo' => '',
                        'descripcion' => '',
                        'bg' => 'transparent'
                    ];
                }
            }

            UploadHelper::ensureUploadDir(dirname($file));
            file_put_contents($file, json_encode($slides, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            if (!$isAjaxRequest) {
                $_SESSION['flash_success'] = '¡Banners del carrusel actualizados exitosamente!';
            }
            if ($isAjaxRequest) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok' => true,
                    'mensaje' => 'Carrusel actualizado con éxito',
                    'total' => count($slides)
                ]);
                exit();
            }

            header('Location: index.php?action=carrusel_admin');
            exit();
        }

        // AJAX / JSON fallback
        header('Content-Type: application/json');
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        // la lectura directa de $_POST['slides']
        // ahora usa filter_input (FILTER_UNSAFE_RAW: es JSON, no se
        // sanitiza; solo se lee el valor crudo como el resto del codigo).
        $slidesRaw = filter_input(INPUT_POST, 'slides', FILTER_UNSAFE_RAW);
        if (!$data && $slidesRaw !== null && $slidesRaw !== '') {
            $data = json_decode($slidesRaw, true);
        }

        if (is_array($data) && count($data) > 0) {
            $slides = [];
            foreach ($data as $s) {
                // la imagen por JSON tambien pasa la allowlist de URL.
                $img = UploadHelper::validateImageUrl($s['imagen'] ?? '') ?? '';
                $lnk = trim($s['link'] ?? ($s['enlace'] ?? '#sugerenciasGrid'));
                if (empty($lnk)) $lnk = '#sugerenciasGrid';
                if ($img !== '') {
                    $slides[] = [
                        'imagen' => $img,
                        'link' => $lnk,
                        'enlace' => $lnk,
                        'boton' => 'Ver más',
                        'tag' => '',
                        'titulo' => '',
                        'descripcion' => '',
                        'bg' => 'transparent'
                    ];
                }
            }

            UploadHelper::ensureUploadDir(dirname($file));
            file_put_contents($file, json_encode($slides, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            echo json_encode(['ok' => true, 'mensaje' => 'Carrusel actualizado con éxito']);
        } else {
            echo json_encode(['ok' => false, 'mensaje' => 'Datos inválidos para actualizar el carrusel']);
        }
        exit();
    }
}

