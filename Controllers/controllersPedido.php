<?php
require_once 'Models/pedidoModel.php';
require_once 'Core/ajaxHelper.php';
require_once 'Core/Csrf.php';

class ControllerPedido{
    private $pedidoModel;

    public function __construct(){
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->pedidoModel = new PedidoModel();
    }

    private function validarSesion(){
        if (!isset($_SESSION['usuario_id'])) {
            if (AjaxHelper::isAjax()) {
                AjaxHelper::jsonError(
                    'Tu sesión ha expirado.',
                    401
                );
            }

            header('Location: index.php?action=login');
            exit();
        }
    }

    public function listarPedidosUsuario(){
        $this->validarSesion();

        $idUsuario =
            (int)$_SESSION['usuario_id'];

        $pedidos = $this->pedidoModel
            ->getPedidosByUsuario($idUsuario);

        if (AjaxHelper::isAjax()) {
            AjaxHelper::jsonResponse(
                true,
                'Pedidos cargados correctamente.',
                [
                    'pedidos' => $pedidos
                ]
            );
        }

        include 'Views/Cuenta/partials/pedidos.php';
    }

    public function marcarPedidoLeido()
    {
        $this->validarSesion();
        // mutacion solo por POST + CSRF (antes aceptaba GET).
        Csrf::requirePostAndToken('home_usuario');
        $idUsuario = (int)$_SESSION['usuario_id'];
        $idPedido = (int)($_POST['id_pedido'] ?? 0);
        if ($idPedido > 0) {
            $this->pedidoModel->marcarPedidoLeido($idPedido, $idUsuario);
        }
        $restantes = $this->pedidoModel->obtenerCantidadPedidosNoLeidos($idUsuario);
        if (AjaxHelper::isAjax()) {
            AjaxHelper::jsonResponse(true, 'Pedido marcado como leído', ['restantes' => $restantes]);
        }
        header('Location: index.php?action=home_usuario');
        exit();
    }

    public function detallePedidoUsuario(){
        $this->validarSesion();

        $idUsuario =
            (int)$_SESSION['usuario_id'];

        $idPedido = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT
        );

        if (!$idPedido) {
            if (AjaxHelper::isAjax()) {
                AjaxHelper::jsonError(
                    'Pedido inválido.',
                    422
                );
            }

            $_SESSION['flash_error'] =
                'Pedido inválido.';

            header('Location: index.php?action=mi_cuenta');
            exit();
        }

        $pedido = $this->pedidoModel
            ->getPedidoByIdAndUsuario(
                (int)$idPedido,
                $idUsuario
            );

        if (!$pedido) {
            if (AjaxHelper::isAjax()) {
                AjaxHelper::jsonError(
                    'El pedido no existe o no te pertenece.',
                    404
                );
            }

            $_SESSION['flash_error'] =
                'Pedido no encontrado.';

            header('Location: index.php?action=mi_cuenta');
            exit();
        }

        // Marcar automáticamente como leído al abrir el detalle
        $this->pedidoModel->marcarPedidoLeido((int)$idPedido, $idUsuario);

        $detalle = $this->pedidoModel
            ->getDetallePedido(
                (int)$idPedido,
                $idUsuario
            );

        // el historial de estados (seguimiento). El cliente ve
        // TODO el historial (todas las horas de cambio de estado).
        $historial = $this->pedidoModel->getHistorialEstados((int)$idPedido, 'cliente');

        if (AjaxHelper::isAjax()) {
            AjaxHelper::jsonResponse(
                true,
                'Detalle del pedido cargado.',
                [
                    'pedido' => $pedido,
                    'detalle' => $detalle,
                    'historial' => $historial
                ]
            );
        }

        include 'Views/Cuenta/detalle_pedido.php';
    }

    // true si alguno de los campos escritos difiere de la dirección
    // guardada (comparación normalizada; null y '' se consideran iguales).
    private function direccionEscritaDifiere(array $guardada, $calle, $numero, $loteManzana, $distrito, $referencia): bool
    {
        $norm = static function ($v) {
            return mb_strtolower(trim((string)($v ?? '')), 'UTF-8');
        };
        $pares = [
            [$guardada['calle'] ?? '', $calle],
            [$guardada['numero'] ?? '', $numero],
            [$guardada['lote_manzana'] ?? '', $loteManzana],
            [$guardada['distrito'] ?? '', $distrito],
            [$guardada['referencia'] ?? '', $referencia],
        ];
        foreach ($pares as [$a, $b]) {
            if ($norm($a) !== $norm($b)) {
                return true;
            }
        }
        return false;
    }

    public function crearPedido(){
        $this->validarSesion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->responderErrorPedido(
                'Método de solicitud no permitido.',
                405
            );
        }

        $tokenSesion =
            $_SESSION['csrf_token'] ?? '';

        $tokenRecibido =
            $_POST['csrf_token'] ?? '';

        if (
            $tokenSesion === '' ||
            $tokenRecibido === '' ||
            !hash_equals(
                $tokenSesion,
                $tokenRecibido
            )
        ) {
            $this->responderErrorPedido(
                'El token de seguridad es inválido o ha expirado.',
                419
            );
        }

        $idUsuario =
            (int)$_SESSION['usuario_id'];

        $idMetodo = filter_input(
            INPUT_POST,
            'id_metodo',
            FILTER_VALIDATE_INT
        ) ?: (isset($_POST['id_metodo']) && is_numeric($_POST['id_metodo']) ? (int)$_POST['id_metodo'] : null);

        $idDireccion = filter_input(
            INPUT_POST,
            'id_direccion',
            FILTER_VALIDATE_INT
        ) ?: (isset($_POST['id_direccion']) && is_numeric($_POST['id_direccion']) ? (int)$_POST['id_direccion'] : null);

        $tipoEntrega = trim(
            $_POST['tipo_entrega'] ?? ''
        );

        $observacion = trim(
            $_POST['observacion'] ?? ''
        );

        if (!in_array(
            $tipoEntrega,
            ['delivery', 'recojo'],
            true
        )) {
            $this->responderErrorPedido(
                'Selecciona un tipo de entrega válido.',
                422
            );
        }

        if (!$idMetodo) {
            $this->responderErrorPedido(
                'Selecciona un método de pago válido.',
                422
            );
        }

        if (strlen($observacion) > 255) {
            $this->responderErrorPedido(
                'La observación no puede superar los 255 caracteres.',
                422
            );
        }

        if ($tipoEntrega === 'delivery') {
            require_once 'Models/direccionModel.php';
            $direccionModel = new DireccionModel();

            $calle = trim($_POST['calle'] ?? '');
            $distrito = trim($_POST['distrito'] ?? '');
            $numero = trim($_POST['numero'] ?? '');
            $loteManzana = trim($_POST['lote_manzana'] ?? '');
            $referencia = trim($_POST['referencia'] ?? '');
            $idDistrito = filter_input(INPUT_POST, 'id_distrito', FILTER_VALIDATE_INT) ?: null;

            // la dirección escrita en el checkout ES la dirección de la
            // venta (una sola fuente en `direccion`). Si el usuario tenía una
            // guardada seleccionada pero escribió otra distinta, la escrita
            // manda y se crea una dirección nueva con ella; nunca se usa la
            // guardada ignorando lo escrito (eso divergía perfil vs venta).
            // Si no tenía principal, la escrita pasa a ser su principal.
            if ($idDireccion) {
                $direccionGuardada = $direccionModel->getDireccionById((int)$idDireccion, $idUsuario);
                if (!$direccionGuardada) {
                    $this->responderErrorPedido(
                        'La dirección no existe o no pertenece a tu cuenta.',
                        403
                    );
                }
                // Solo si escribió calle y distrito: con los campos vacíos se
                // conserva la guardada (el formulario siempre los prellena).
                if (!empty($calle) && !empty($distrito) && $this->direccionEscritaDifiere($direccionGuardada, $calle, $numero, $loteManzana, $distrito, $referencia)) {
                    $idDireccion = null;
                }
            }

            // Si el usuario envió los campos de dirección directamente en el formulario
            if (!$idDireccion && !empty($calle) && !empty($distrito)) {
                if (empty($idDistrito)) {
                    $idDistrito = $direccionModel->obtenerIdDistritoPorNombre($distrito);
                }
                // Reutilizar una dirección idéntica ya guardada para no duplicar
                // filas en cada compra con la misma dirección escrita.
                // la igualdad se compara por id_distrito.
                $direccionIgual = $direccionModel->buscarDireccionIgual($idUsuario, $calle, $numero, $idDistrito, $loteManzana);
                if ($direccionIgual) {
                    $idDireccion = (int)$direccionIgual['id_direccion'];
                    if (!$direccionModel->tieneDireccionPrincipal($idUsuario)) {
                        $direccionModel->marcarComoPrincipal($idDireccion, $idUsuario);
                    }
                }
            }
            if (!$idDireccion && !empty($calle) && !empty($distrito)) {
                $esPrincipal = $direccionModel->tieneDireccionPrincipal($idUsuario) ? 0 : 1;
                // sin departamento/provincia.
                $idNueva = $direccionModel->crearDireccionCompleta(
                    $idUsuario,
                    $calle,
                    $referencia,
                    $esPrincipal,
                    $numero,
                    $loteManzana,
                    $idDistrito
                );
                if ($idNueva) {
                    $idDireccion = $idNueva;
                }
            }

            if (!$idDireccion) {
                $this->responderErrorPedido(
                    'Ingresa o selecciona una dirección de entrega válida.',
                    422
                );
            }

            $direccion = $direccionModel->getDireccionById((int)$idDireccion, $idUsuario);

            if (!$direccion) {
                $this->responderErrorPedido(
                    'La dirección no existe o no pertenece a tu cuenta.',
                    403
                );
            }
        } else {
            $idDireccion = null;
        }

        $carrito =
            isset($_SESSION['carritos'][$idUsuario]) &&
            is_array($_SESSION['carritos'][$idUsuario])
                ? $_SESSION['carritos'][$idUsuario]
                : [];

        if (empty($carrito)) {
            $this->responderErrorPedido(
                'Tu carrito está vacío.',
                422
            );
        }

        // Verificar si el método de pago requiere comprobante o datos directos
        $metodoInfo = $this->pedidoModel->getMetodoPagoById((int)$idMetodo);
        $requiereVoucher = !empty($metodoInfo['requiere_comprobante']);

        // en ecommerce NUNCA llegan datos de tarjeta al backend
        // (cc_numero/cc_cvv no se leen; el frontend tokeniza con el SDK de
        // MercadoPago y la tarjeta se cobra por preferencia). Se eliminan
        // del POST por si algun cliente antiguo los enviara.
        unset($_POST['cc_numero'], $_POST['cc_cvv'], $_POST['cc_vencimiento']);

        $celularYP = trim($_POST['celular_yape_plin'] ?? $_POST['celular_remitente'] ?? '');
        $codigoYP = trim($_POST['codigo_yape_plin'] ?? $_POST['codigo_operacion'] ?? '');

        $nombreMetodo = strtolower($metodoInfo['nombre'] ?? '');

        // / en compras en linea se aceptan Yape,
        // tarjeta y efectivo contra entrega. Plin y Transferencia siguen
        // fuera del checkout online (tambien se filtran en
        // CheckoutModel::getMetodosPagoActivos). El efectivo se excluia
        // aqui desde la y por eso el pedido se rechazaba al
        // confirmar aunque el metodo apareciera activo en el checkout.
        if (strpos($nombreMetodo, 'plin') !== false
            || strpos($nombreMetodo, 'transferencia') !== false) {
            $this->responderErrorPedido('Este método de pago no está disponible para compras en línea. Puedes pagar con Yape, tarjeta o efectivo contra entrega.', 422);
        }

        // el monto en efectivo no puede ser negativo
        // (defensa en el servidor; el cliente ya lo corrige a 0 al teclear).
        if ((strpos($nombreMetodo, 'efectivo') !== false || strpos($nombreMetodo, 'recibir') !== false)
            && isset($_POST['monto_efectivo']) && (float)$_POST['monto_efectivo'] < 0) {
            $this->responderErrorPedido('El monto en efectivo no puede ser negativo.', 422);
        }

        $esYape = strpos($nombreMetodo, 'yape') !== false;
        $esTarjeta = (strpos($nombreMetodo, 'tarjeta') !== false || strpos($nombreMetodo, 'crédito') !== false || strpos($nombreMetodo, 'credito') !== false || strpos($nombreMetodo, 'debito') !== false || strpos($nombreMetodo, 'débito') !== false);

        $datosVoucher = [];
        $celularRemitente = '';
        $codigoOperacion = '';
        $titularOrigen = '';

        if ($esYape) {
            // Yape online: celular + codigo de aprobacion de la app (ver
            // bloque de abajo). ya NO se pide la captura
            // de pantalla: el codigo de 6 digitos de la misma app Yape es
            // la prueba. Queda "Pendiente" hasta que el cajero o el
            // administrador lo acepte ( , ): no hay aprobacion
            // directa (antes un codigo de 6 digitos lo marcaba pagado con
            // un voucher ficticio).
            $celularLimpio = preg_replace('/\D/', '', $celularYP);
            $codigoLimpio = preg_replace('/\D/', '', $codigoYP);

            if (empty($celularLimpio) || strlen($celularLimpio) < 9 || !str_starts_with($celularLimpio, '9')) {
                $this->responderErrorPedido('Ingresa un número de celular válido para Yape (9 dígitos que inicie con 9).', 422);
            }
            if (empty($codigoLimpio) || strlen($codigoLimpio) < 6) {
                $this->responderErrorPedido('Ingresa el código de aprobación de 6 dígitos de tu app Yape.', 422);
            }

            $celularRemitente = $celularLimpio;
            $codigoOperacion = $codigoLimpio;
            $titularOrigen = 'Cliente Yape';
        }
        // Tarjeta online: no se pide ni se usa ningun dato de tarjeta aqui.
        // El pedido nace como pasarela y se cobra con la preferencia de
        // MercadoPago (ver abajo). el frontend envia mp_card_token
        // (tokenizacion en cliente); el flujo de preferencia no lo consume:
        // el token caduca sin usarse y nunca se lee ni se registra. Si se
        // quiere cobrar directo con el token, ver docs (pendiente ).

        // ningun metodo activo sube comprobante (Yape
        // usa codigo + celular desde la ; Transferencia esta
        // inactiva). La columna captura_voucher se elimino de
        // pago_verificacion: ya no se sube ni se guarda ningun archivo.
        // El flujo Yape de codigo + celular NO se toca.
        if ($esYape || $requiereVoucher) {
            if (!$esYape) {
                $celularRemitente = trim($_POST['celular_remitente'] ?? '');
                $codigoOperacion = trim($_POST['codigo_operacion'] ?? '');
                $titularOrigen = trim($_POST['titular_origen'] ?? '');

                if (empty($celularRemitente) || strlen($celularRemitente) < 8) {
                    $this->responderErrorPedido('Ingresa el número celular emisor del pago digital.', 422);
                }
                if (empty($codigoOperacion) || strlen($codigoOperacion) < 3) {
                    $this->responderErrorPedido('Ingresa el código de operación que figura en tu constancia.', 422);
                }
            }

            // Se guarda el codigo + celular para la aprobacion manual
            // (tabla pago_verificacion). Sin archivo de comprobante.
            $datosVoucher = [
                'celular' => $celularRemitente,
                'codigo' => $codigoOperacion,
                'titular' => $titularOrigen,
                'requiere' => true
            ];
        }

        // Horario de entrega (inmediato o programado)
        $horarioTipo = trim($_POST['horario_tipo'] ?? 'inmediato');
        $fechaProgramada = null;
        $horarioTexto = 'Lo antes posible (30-45 min)';

        if ($horarioTipo === 'programado') {
            $fechaInput = trim($_POST['fecha_programada'] ?? '');
            if (!empty($fechaInput)) {
                $ts = strtotime($fechaInput);
                if ($ts && $ts > time()) {
                    $fechaProgramada = date('Y-m-d H:i:s', $ts);
                    $horarioTexto = 'Programado para ' . date('d/m/Y H:i', $ts);
                } else {
                    $fechaProgramada = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    $horarioTexto = 'Programado para ' . date('d/m/Y H:i', strtotime($fechaProgramada));
                }
            } else {
                $horarioTexto = 'Programado para después';
            }
        }

        $resultado =
            $this->pedidoModel->crearPedido(
                $idUsuario,
                (int)$idMetodo,
                $idDireccion !== null
                    ? (int)$idDireccion
                    : null,
                $tipoEntrega,
                $observacion,
                $carrito,
                $datosVoucher,
                $horarioTexto,
                $fechaProgramada
            );

        if (
            !isset($resultado['success']) ||
            !$resultado['success']
        ) {
            $this->responderErrorPedido(
                $resultado['message']
                    ?? 'No se pudo realizar el pedido.',
                422
            );
        }

        // simulador Yape — valida el codigo de
        // aprobacion automaticamente, sin pasarela. Solo para Yape en
        // ecommerce (el POS no pasa por crearPedido). Si el simulador esta
        // activo (YAPE_SIMULADOR=true en .env, por defecto): el codigo
        // 000000 significa que el numero NO tiene saldo -> se rechaza el
        // pago (el pedido se cancela y el stock se restaura) y el cliente
        // ve el error. CUALQUIER OTRO codigo se trata como si tuviera
        // saldo -> se aprueba el pago (el pedido queda 'Pendiente' para que
        // el administrador lo acepte, igual que un pago con tarjeta
        // confirmado). Si el simulador esta apagado, el Yape sigue el flujo
        // manual (el admin aprueba en Verificacion de pagos). Esto es un
        // doble de prueba, NO una consulta real de saldo: ninguna pasarela
        // puede verificar el saldo de un Yape por codigo sin una cuenta.
        if ($esYape && Env::bool('YAPE_SIMULADOR', true)) {
            require_once __DIR__ . '/../Models/verificacionPagoModel.php';
            $verifModel = new VerificacionPagoModel();
            if (($codigoOperacion ?? '') === '000000') {
                $resSim = $verifModel->rechazarPagoSimulador((int)$resultado['id_pedido'], (int)$idUsuario, 'Saldo insuficiente (código de prueba 000000).');
                if (!empty($resSim['ok'])) {
                    $this->responderErrorPedido('El pago con Yape no pudo ser validado: la cuenta no tiene saldo suficiente. Revisa el código e inténtalo de nuevo.', 422);
                }
                error_log('QA-168 simulador Yape: no se pudo rechazar el pedido ' . $resultado['id_pedido'] . ' (queda manual).');
            } else {
                $resSim = $verifModel->aprobarPagoSimulador((int)$resultado['id_pedido'], (int)$idUsuario);
                if (empty($resSim['ok'])) {
                    error_log('QA-168 simulador Yape: no se pudo aprobar el pedido ' . $resultado['id_pedido'] . ' (queda manual): ' . ($resSim['mensaje'] ?? ''));
                }
            }
        }

        // Si es pago digital con Pasarela (Mercado Pago: Tarjetas)
        if (!empty($resultado['es_pasarela'])) {
            $mpCardToken = trim((string)($_POST['mp_card_token'] ?? ''));
            $ccMarca = trim((string)($_POST['cc_marca'] ?? ''));

            if ($mpCardToken !== '') {
                try {
                    require_once __DIR__ . '/../Core/MercadoPagoService.php';
                    $mpService = new MercadoPagoService();
                    $correoCli = $_SESSION['usuario_correo'] ?? 'cliente@lacaserita.com';

                    $pagoApi = $mpService->crearPagoConToken(
                        $mpCardToken,
                        (float)$resultado['total'],
                        (string)$resultado['codigo_pedido'],
                        (string)$correoCli,
                        $ccMarca,
                        'Pedido ' . $resultado['codigo_pedido'] . ' - La Caserita'
                    );

                    $this->confirmarPagoDesdeApi($pagoApi, $mpService);
                    $statusApi = (string)($pagoApi['status'] ?? '');

                    if ($statusApi === 'approved' || $statusApi === 'in_process' || $statusApi === 'pending') {
                        $_SESSION['carritos'][$idUsuario] = [];
                        if ($statusApi === 'approved') {
                            try {
                                require_once __DIR__ . '/../Models/notificacionEmailModel.php';
                                $notifEmail = new NotificacionEmailModel();
                                $notifEmail->enviarConfirmacionCompra((int)$resultado['id_pedido']);
                            } catch (Throwable $eMail) {
                                error_log("Error enviando correo de confirmación de pedido: " . $eMail->getMessage());
                            }
                        }

                        $redirect = 'index.php?action=pedido_confirmado&id=' . (int)$resultado['id_pedido'];
                        if (AjaxHelper::isAjax()) {
                            AjaxHelper::jsonResponse(true, 'Pago procesado correctamente.', [
                                'es_pasarela' => false,
                                'redirect'    => $redirect,
                                'pedido'      => $resultado
                            ]);
                        }
                        header('Location: ' . $redirect);
                        exit();
                    }

                    $detalleRechazo = trim((string)($pagoApi['status_detail'] ?? 'rechazado'));
                    $this->responderErrorPedido('El pago con tarjeta no fue aprobado (' . $detalleRechazo . '). Verifica los datos o intenta con otra tarjeta.', 400);

                } catch (Throwable $e) {
                    error_log("Error en pago directo con tarjeta Mercado Pago: " . $e->getMessage());
                    $this->pedidoModel->cancelarPedidoPasarela((int)$resultado['id_pedido'], 'rejected');
                    $this->responderErrorPedido('No se pudo procesar el pago con tu tarjeta. Verifica los datos e inténtalo de nuevo.', 400);
                }
            }

            try {
                require_once __DIR__ . '/../Core/MercadoPagoService.php';
                require_once __DIR__ . '/../Models/checkoutModel.php';

                $mpService = new MercadoPagoService();
                $checkoutModel = new CheckoutModel();
                $resumenCarrito = $checkoutModel->construirResumenCarrito($carrito);
                $productosCheckout = $resumenCarrito['productos'];

                $clienteInfo = [
                    'nombre'   => $_SESSION['usuario_nombre'] ?? 'Cliente',
                    'apellido' => $_SESSION['usuario_apellido'] ?? '',
                    'correo'   => $_SESSION['usuario_correo'] ?? 'cliente@lacaserita.com',
                    'telefono' => $_SESSION['usuario_telefono'] ?? '999999999'
                ];

                $pref = $mpService->crearPreferencia(
                    $resultado['codigo_pedido'],
                    $productosCheckout,
                    (float)$resultado['costo_envio'],
                    $clienteInfo,
                    $tipoEntrega
                );

                $this->pedidoModel->actualizarPreferenciaPasarela((int)$resultado['id_pedido'], $pref['preference_id']);

                if (AjaxHelper::isAjax()) {
                    AjaxHelper::jsonResponse(true, 'Preferencia de pago generada.', [
                        'es_pasarela'    => true,
                        'preference_id'  => $pref['preference_id'],
                        'checkout_url'   => $pref['checkout_url'],
                        'public_key'     => $mpService->getPublicKey(),
                        'id_pedido'      => $resultado['id_pedido'],
                        'codigo_pedido'  => $resultado['codigo_pedido']
                    ]);
                }

                header('Location: ' . $pref['checkout_url']);
                exit();

            } catch (Throwable $e) {
                error_log("Error creando preferencia Mercado Pago: " . $e->getMessage());
                $this->responderErrorPedido('Error al conectar con la pasarela de pagos. Inténtalo de nuevo.', 500);
            }
        }

        // Si es pago en efectivo: confirmar de inmediato
        $_SESSION['carritos'][$idUsuario] = [];

        // Notificación por correo
        try {
            require_once __DIR__ . '/../Models/notificacionEmailModel.php';
            $notifEmail = new NotificacionEmailModel();
            $notifEmail->enviarConfirmacionCompra((int)$resultado['id_pedido']);
        } catch (Throwable $e) {
            error_log("Error enviando correo de confirmación de pedido: " . $e->getMessage());
        }

        $redirect =
            'index.php?action=pedido_confirmado&id=' .
            (int)$resultado['id_pedido'];

        if (AjaxHelper::isAjax()) {
            AjaxHelper::jsonResponse(
                true,
                'Pedido realizado correctamente.',
                [
                    'es_pasarela' => false,
                    'redirect'    => $redirect,
                    'pedido'      => $resultado
                ]
            );
        }

        $_SESSION['flash_success'] =
            'Pedido realizado correctamente.';

        header('Location: ' . $redirect);
        exit();
    }

    public function mercadopagoRetorno()
    {
        $this->validarSesion();
        $idUsuario = (int)$_SESSION['usuario_id'];

        // nunca se confia en $_GET['status']: la decision sale de
        // consultar la API de MercadoPago con el payment_id.
        $paymentId   = trim($_GET['payment_id'] ?? ($_GET['collection_id'] ?? ''));
        $prefId      = trim($_GET['preference_id'] ?? '');
        $externalRef = trim($_GET['external_reference'] ?? '');

        require_once __DIR__ . '/../Core/MercadoPagoService.php';
        $mpService = new MercadoPagoService();

        $pedido = null;
        if (!empty($externalRef)) {
            $pedido = $this->pedidoModel->getPedidoByCodigo($externalRef);
        } elseif (!empty($prefId)) {
            $pedido = $this->pedidoModel->getPedidoByPreferenceId($prefId);
        }

        if (!$pedido || (int)$pedido['id_usuario'] !== $idUsuario) {
            $_SESSION['flash_error'] = 'No se pudo identificar el pedido asociado a la pasarela.';
            header('Location: index.php?action=home_usuario');
            exit();
        }

        $idPedido = (int)$pedido['id_pedido'];

        // Sin payment_id el usuario cancelo en el checkout (o la
        // redireccion llego sin pago): el pedido NO debe quedar Pendiente
        // como si fuera una compra valida. Se cancela si es un pedido de
        // pasarela (tiene preference_id), sigue Pendiente y el pago nunca
        // se aprobo.
        // antes solo se cancelaba si pasarela_status
        // era 'pending', pero un pedido recien creado tiene pasarela_status
        // NULL, asi que quedaba Pendiente con cualquier estado de pago
        // (rechazado, cancelado, sin pago). Ahora se cancela siempre que
        // el pago no se haya aprobado.
        if ($paymentId === '') {
            $esPasarela = !empty($pedido['pasarela_preference_id']);
            $nuncaAprobado = ($pedido['pasarela_status'] ?? '') !== 'approved';
            if ($esPasarela && $nuncaAprobado && ($pedido['estado'] ?? '') === 'Pendiente') {
                $this->pedidoModel->cancelarPedidoPasarela($idPedido, 'cancelled');
            }
            $_SESSION['flash_error'] = 'El pago fue cancelado o rechazado por la pasarela de pagos. Por favor intenta de nuevo.';
            header('Location: index.php?action=checkout');
            exit();
        }

        $pagoApi = $mpService->consultarPago($paymentId);
        if (!$pagoApi) {
            $_SESSION['flash_error'] = 'No se pudo verificar el pago con la pasarela. Tu pedido sigue pendiente; revisa su estado en Mis pedidos.';
            header('Location: index.php?action=pedido_confirmado&id=' . $idPedido);
            exit();
        }

        $pedidoConfirmado = $this->confirmarPagoDesdeApi($pagoApi, $mpService);
        if ($pedidoConfirmado === null) {
            error_log('mercadopagoRetorno: verificacion fallida para payment ' . $paymentId . ' pedido ' . $idPedido . '.');
            $_SESSION['flash_error'] = 'No se pudo verificar el pago con la pasarela. Tu pedido sigue pendiente; revisa su estado en Mis pedidos.';
            header('Location: index.php?action=pedido_confirmado&id=' . $idPedido);
            exit();
        }

        $statusApi = $pagoApi['status'] ?? '';
        if ($statusApi === 'approved') {
            $_SESSION['carritos'][$idUsuario] = [];
            try {
                require_once __DIR__ . '/../Models/notificacionEmailModel.php';
                $notifEmail = new NotificacionEmailModel();
                $notifEmail->enviarConfirmacionCompra($idPedido);
            } catch (Throwable $e) {
                error_log("Error enviando correo de confirmación de pedido: " . $e->getMessage());
            }
            $_SESSION['flash_success'] = '¡Tu pago ha sido aprobado exitosamente! Tu pedido ya está en preparación.';
            header('Location: index.php?action=pedido_confirmado&id=' . $idPedido);
            exit();
        } elseif ($statusApi === 'in_process' || $statusApi === 'pending') {
            $_SESSION['carritos'][$idUsuario] = [];
            $_SESSION['flash_info'] = 'Tu pago está en proceso de verificación por la entidad financiera.';
            header('Location: index.php?action=pedido_confirmado&id=' . $idPedido);
            exit();
        } else {
            $_SESSION['flash_error'] = 'El pago fue cancelado o rechazado por la pasarela de pagos. Por favor intenta de nuevo.';
            header('Location: index.php?action=checkout');
            exit();
        }
    }

    /*
*
     * webhook de MercadoPago (confirmacion oficial). Sin sesion: se
     * autentica por la firma HMAC (x-signature + x-request-id) contra el
     * secreto MP_WEBHOOK_SECRET; sin secreto configurado falla cerrado.
     * Despues de verificar la firma se consulta la API y se confirma con la
     * misma logica compartida del retorno.
*/
    public function mercadopagoWebhook()
    {
        $raw = file_get_contents('php://input');
        $datos = is_string($raw) ? json_decode($raw, true) : null;
        $signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
        $requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
        $dataId = (string)($datos['data']['id'] ?? '');

        require_once __DIR__ . '/../Core/MercadoPagoService.php';
        $mpService = new MercadoPagoService();

        if ($dataId === '' || !$mpService->verificarFirmaWebhook($dataId, $requestId, $signature)) {
            http_response_code(401);
            echo json_encode(['ok' => false]);
            exit();
        }

        if (($datos['type'] ?? '') !== 'payment') {
            http_response_code(200);
            echo json_encode(['ok' => true]);
            exit();
        }

        $pagoApi = $mpService->consultarPago($dataId);
        if (!$pagoApi) {
            http_response_code(200);
            echo json_encode(['ok' => false]);
            exit();
        }

        if ($this->confirmarPagoDesdeApi($pagoApi, $mpService) === null) {
            error_log('mercadopagoWebhook: verificacion fallida para payment ' . $dataId . '.');
        }

        http_response_code(200);
        echo json_encode(['ok' => true]);
        exit();
    }

    /*
*
     * confirmacion compartida retorno/webhook a partir del pago de la
     * API (nunca de $_GET). Verifica external_reference, monto, moneda y no
     * reutilizacion del payment_id. Devuelve el pedido o null si algo falla.
*/
    private function confirmarPagoDesdeApi(array $pagoApi, MercadoPagoService $mpService): ?array
    {
        $paymentId = (string)($pagoApi['id'] ?? '');
        $externalRef = (string)($pagoApi['external_reference'] ?? '');
        if ($paymentId === '' || $externalRef === '') {
            return null;
        }
        $pedido = $this->pedidoModel->getPedidoByCodigo($externalRef);
        if (!$pedido || ($pedido['estado'] ?? '') === 'Cancelado') {
            return null;
        }
        if (($pagoApi['currency_id'] ?? '') !== $mpService->getCurrencyId()) {
            return null;
        }
        if (abs((float)($pagoApi['transaction_amount'] ?? 0) - (float)$pedido['total']) > 0.01) {
            return null;
        }
        $otro = $this->pedidoModel->getPedidoByPaymentId($paymentId);
        if ($otro && (int)$otro['id_pedido'] !== (int)$pedido['id_pedido']) {
            return null;
        }

        $status = $pagoApi['status'] ?? '';
        $paymentType = $pagoApi['payment_type_id'] ?? 'credit_card';
        $idPedido = (int)$pedido['id_pedido'];
        if ($status === 'approved') {
            $this->pedidoModel->confirmarPagoPasarela($idPedido, $paymentId, 'approved', $paymentType);
        } elseif ($status === 'pending' || $status === 'in_process') {
            $this->pedidoModel->confirmarPagoPasarela($idPedido, $paymentId, 'pending', $paymentType);
        } elseif (in_array($status, ['rejected', 'cancelled', 'refunded', 'charged_back'], true)) {
            $this->pedidoModel->cancelarPedidoPasarela($idPedido, 'rejected');
        } else {
            return null;
        }
        return $pedido;
    }

    private function responderErrorPedido(
        $mensaje,
        $status = 422
    ) {
        if (AjaxHelper::isAjax()) {
            AjaxHelper::jsonError(
                $mensaje,
                $status
            );
        }

        $_SESSION['flash_error'] = $mensaje;

        header('Location: index.php?action=checkout');
        exit();
    }

    public function pedidoConfirmado(){
        $this->validarSesion();

        $idPedido = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT
        );

        if (!$idPedido) {

            $_SESSION['flash_error'] =
                'Pedido inválido.';

            header(
                'Location: index.php?action=home_usuario'
            );

            exit();
        }

        $pedido =
            $this->pedidoModel
                ->getPedidoConfirmado(
                    $idPedido,
                    $_SESSION['usuario_id']
                );

        if (!$pedido) {

            $_SESSION['flash_error'] =
                'El pedido no existe.';

            header(
                'Location: index.php?action=home_usuario'
            );

            exit();
        }

        $detalle =
            $this->pedidoModel
                ->getDetallePedido(
                    $idPedido,
                    $_SESSION['usuario_id']
                );

        include
            'Views/Pedido/pedido_confirmado.php';
    }

    private function validarAdmin()
    {
        $this->validarSesion();
        if (($_SESSION['usuario_rol'] ?? '') !== 'admin') {
            if (AjaxHelper::isAjax()) {
                AjaxHelper::jsonError('Acceso no autorizado.', 403);
            }
            header('Location: index.php?action=home_usuario');
            exit();
        }
    }

    public function listarVentasAdmin()
    {
        $this->validarAdmin();
        $ventas = $this->pedidoModel->getAllPedidosAdmin();
        $nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Admin');
        include 'Views/Admin/ventas_admin.php';
    }

    public function detallePedidoAdmin()
    {
        $this->validarAdmin();

        $idPedido = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$idPedido) {
            AjaxHelper::jsonError('ID de pedido inválido.', 422);
        }

        $pedido  = $this->pedidoModel->getPedidoByIdAdmin($idPedido);
        $detalle = $this->pedidoModel->getDetallePedidoAdmin($idPedido);

        if (!$pedido) {
            AjaxHelper::jsonError('Pedido no encontrado.', 404);
        }

        // el historial de estados (seguimiento), ya filtrado
        // segun el rol de quien lo mira.
        $rolViewer = $_SESSION['usuario_rol'] ?? 'admin';
        AjaxHelper::jsonResponse(true, 'Detalle cargado.', [
            'pedido'    => $pedido,
            'detalle'   => $detalle,
            'historial' => $this->pedidoModel->getHistorialEstados($idPedido, $rolViewer)
        ]);
    }

    /*
*
     * seguimiento de un pedido (boton "Seguimiento" en Logistica
     * de admin y cajero, y en el detalle del repartidor solo si es delivery).
     * Toma: el id del pedido por GET. Devuelve (JSON): el codigo, el estado
     * y el tipo de entrega del pedido, mas el historial de cambios de estado
     * ya filtrado segun el rol de quien lo mira (admin/cajero/cliente: todo;
     * repartidor: solo salio, entrego y cancelo). El repartidor solo puede
     * ver pedidos que tiene asignados; el cliente solo los suyos.
*/
    public function seguimientoPedido()
    {
        $this->validarSesion();

        $idPedido = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$idPedido) {
            AjaxHelper::jsonError('ID de pedido inválido.', 422);
        }

        $rol = $_SESSION['usuario_rol'] ?? '';
        $idUsuario = (int)($_SESSION['usuario_id'] ?? 0);

        if ($rol === 'repartidor') {
            // Solo sus entregas asignadas.
            require_once __DIR__ . '/../Models/deliveryModel.php';
            $envio = (new DeliveryModel())->obtenerEnvioPorPedido((int)$idPedido);
            if (!$envio || (int)($envio['id_repartidor'] ?? 0) !== $idUsuario) {
                AjaxHelper::jsonError('Este pedido no está asignado a tu cuenta.', 403);
            }
            $pedido = $this->pedidoModel->getPedidoByIdAdmin((int)$idPedido);
            if (!$pedido) {
                AjaxHelper::jsonError('Pedido no encontrado.', 404);
            }
        } elseif ($rol === 'cliente') {
            $pedido = $this->pedidoModel->getPedidoByIdAndUsuario((int)$idPedido, $idUsuario);
            if (!$pedido) {
                AjaxHelper::jsonError('El pedido no existe o no te pertenece.', 404);
            }
        } else {
            // admin y cajero ven cualquier pedido.
            $pedido = $this->pedidoModel->getPedidoByIdAdmin((int)$idPedido);
            if (!$pedido) {
                AjaxHelper::jsonError('Pedido no encontrado.', 404);
            }
        }

        AjaxHelper::jsonResponse(true, 'Seguimiento cargado.', [
            'pedido' => [
                'id_pedido' => (int)$pedido['id_pedido'],
                'codigo_pedido' => $pedido['codigo_pedido'] ?? '',
                'estado' => $pedido['estado'] ?? '',
                'tipo_entrega' => $pedido['tipo_entrega'] ?? '',
            ],
            'historial' => $this->pedidoModel->getHistorialEstados((int)$idPedido, $rol)
        ]);
    }

    public function actualizarEstadoPedido()
    {
        $this->validarAdmin();

        // POST + CSRF (antes solo exigia POST).
        Csrf::requirePostAndToken();

        $idPedido    = filter_input(INPUT_POST, 'id_pedido', FILTER_VALIDATE_INT);
        $nuevoEstado = trim($_POST['estado'] ?? '');

        if (!$idPedido || empty($nuevoEstado)) {
            AjaxHelper::jsonError('Datos incompletos.', 422);
        }

        $pedido = $this->pedidoModel->getPedidoByIdAdmin($idPedido);
        if (!$pedido) {
            AjaxHelper::jsonError('Pedido no encontrado.', 404);
        }

        $estadoAnterior = (string)($pedido['estado'] ?? '');
        $esDelivery = strtolower((string)($pedido['tipo_entrega'] ?? '')) === 'delivery';
        if ($esDelivery) {
            $estadoNormalizado = strtolower(trim(str_replace(['_', '-'], ' ', $nuevoEstado)));
            if (strpos($estadoNormalizado, 'entreg') !== false) {
                AjaxHelper::jsonError('Solo el repartidor puede marcar un delivery como entregado.', 422);
            }

            require_once 'Models/deliveryModel.php';
            $deliveryModel = new DeliveryModel();

            if ((strpos($estadoNormalizado, 'camino') !== false || strpos($estadoNormalizado, 'ruta') !== false)
                && !$deliveryModel->pedidoTieneRepartidor($idPedido)) {
                AjaxHelper::jsonError('Asigna un repartidor antes de marcar el pedido En Ruta.', 422);
            }
        }

        // updateEstadoPedido devuelve ['ok', 'mensaje']
        // (al aceptar sin stock, el mensaje dice que producto falta).
        $resEstado = $this->pedidoModel->updateEstadoPedido($idPedido, $nuevoEstado);

        if (!empty($resEstado['ok'])) {
            // la sincronizacion pedido<->envio ya la
            // hace updateEstadoPedido dentro de su transaccion; llamar aqui
            // era redundante (y con el texto crudo el switch no reconocia
            // algunos estados).

            try {
                require_once __DIR__ . '/../Models/notificacionEmailModel.php';
                (new NotificacionEmailModel())->enviarActualizacionEstado($idPedido, $nuevoEstado, '', $estadoAnterior);
            } catch (Throwable $e) {
                error_log('No se pudo enviar el aviso de estado del pedido ' . $idPedido . ': ' . $e->getMessage());
            }

            AjaxHelper::jsonResponse(true, 'Estado actualizado correctamente.', [
                'id_pedido' => $idPedido,
                'estado'    => $nuevoEstado
            ]);
        } else {
            AjaxHelper::jsonError($resEstado['mensaje'] ?? 'No se pudo actualizar el estado.', 422);
        }
    }

    // bandeja de verificacion de pagos (antes la vista
    // Views/Admin/verificacion_pagos.php era inalcanzable: no existia ruta).
    public function verificacionPagos()
    {
        $this->validarAdmin();
        require_once 'Models/verificacionPagoModel.php';
        $verifModel = new VerificacionPagoModel();
        $filtro = $_GET['estado'] ?? null;
        $verificaciones = $verifModel->listarVerificaciones($filtro);
        include 'Views/Admin/verificacion_pagos.php';
    }

    public function aprobarVerificacionPago()
    {
        $this->validarAdmin();
        Csrf::requirePostAndToken('verificacion_pagos');
        $idVerificacion = filter_input(INPUT_POST, 'id_verificacion', FILTER_VALIDATE_INT);
        if (!$idVerificacion) {
            AjaxHelper::jsonError('Verificación inválida.', 422);
        }
        require_once 'Models/verificacionPagoModel.php';
        $verifModel = new VerificacionPagoModel();
        $res = $verifModel->aprobarPago((int)$idVerificacion, (int)$_SESSION['usuario_id']);
        if (!empty($res['ok'])) {
            AjaxHelper::jsonResponse(true, $res['mensaje'], ['id_pedido' => $res['id_pedido'] ?? null]);
        }
        AjaxHelper::jsonError($res['mensaje'] ?? 'No se pudo aprobar el pago.', 422);
    }

    public function rechazarVerificacionPago()
    {
        $this->validarAdmin();
        Csrf::requirePostAndToken('verificacion_pagos');
        $idVerificacion = filter_input(INPUT_POST, 'id_verificacion', FILTER_VALIDATE_INT);
        $motivo = trim($_POST['motivo_rechazo'] ?? $_POST['motivo'] ?? '');
        if (!$idVerificacion || $motivo === '') {
            AjaxHelper::jsonError('Indica el motivo del rechazo.', 422);
        }
        require_once 'Models/verificacionPagoModel.php';
        $verifModel = new VerificacionPagoModel();
        $res = $verifModel->rechazarPago((int)$idVerificacion, (int)$_SESSION['usuario_id'], mb_substr($motivo, 0, 500));
        if (!empty($res['ok'])) {
            AjaxHelper::jsonResponse(true, $res['mensaje'], ['id_pedido' => $res['id_pedido'] ?? null]);
        }
        AjaxHelper::jsonError($res['mensaje'] ?? 'No se pudo rechazar el pago.', 422);
    }

}
