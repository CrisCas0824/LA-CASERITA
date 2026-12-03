<?php
require_once 'Models/checkoutModel.php';
require_once 'Core/MercadoPagoService.php';

class ControllerCheckout{
    private $checkoutModel;

    public function __construct(){
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->checkoutModel = new CheckoutModel();
    }

    private function validarSesion(){
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: index.php?action=login');
            exit();
        }
    }

    private function generarCsrfToken(){
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public function mostrarCheckout(){
        $this->validarSesion();

        $idUsuario = (int)$_SESSION['usuario_id'];

        $carrito = isset($_SESSION['carritos'][$idUsuario]) && is_array($_SESSION['carritos'][$idUsuario])
                ? $_SESSION['carritos'][$idUsuario] : [];

        if (empty($carrito)){
            $_SESSION['flash_error'] = 'Tu carrito está vacío. Agrega productos antes de continuar.';

            header('Location: index.php?action=home_usuario');
            exit();
        }

        // QA-81: $direccionSeleccionada es la primera fila de
        // $direcciones: getDireccionPrincipal() ejecuta la MISMA consulta
        // (mismo WHERE id_usuario/activo=1 y mismo ORDER BY
        // es_principal DESC, id_direccion DESC) con LIMIT 1, asi que
        // llamar a ambos era 2 consultas identicas por checkout. Se
        // reutiliza la lista ya cargada; el resultado es identico
        // (null si no hay direcciones, igual que fetch() sin filas).
        $direcciones = $this->checkoutModel->getDireccionesUsuario($idUsuario);
        $direccionSeleccionada = $direcciones[0] ?? null;
        $metodosPago = $this->checkoutModel->getMetodosPagoActivos();
        $resumenCarrito = $this->checkoutModel->construirResumenCarrito($carrito);
        $productosCheckout = $resumenCarrito['productos'];
        $productosNoDisponibles = $resumenCarrito['productos_no_disponibles'];
        $carritoValido = $resumenCarrito['carrito_valido'];
        $cantidadTotal = (float)$resumenCarrito['cantidad_total'];
        $subtotal = (float)$resumenCarrito['subtotal'];

        $distritos = $this->checkoutModel->getDistritosDelivery();

        $tipoEntrega = 'delivery';
        $costoEnvio = 5.00;

        // Usar el costo del distrito de la dirección principal si está disponible
        if ($direccionSeleccionada && !empty($direccionSeleccionada['costo_delivery'])) {
            $costoEnvio = (float)$direccionSeleccionada['costo_delivery'];
        }

        $total = $subtotal + $costoEnvio;
        $csrf_token = $this->generarCsrfToken();

        // QA-17: clave pública de MercadoPago para tokenizar la tarjeta en
        // el cliente (nunca se envían PAN/CVV al servidor propio).
        // RONDA 28 (QA-160) / RONDA 29 (QA-163): solo se pasa el modo
        // sandbox para el distintivo de pruebas. El aviso de claves NO va
        // en el checkout (es la vista del cliente): se muestra en el panel
        // del administrador (dashboard_ganancias).
        $mpPublicKey = '';
        $mpSandbox = false;
        try {
            $mpService = new MercadoPagoService();
            $mpPublicKey = $mpService->getPublicKey();
            $mpSandbox = $mpService->isSandbox();
        } catch (Throwable $e) {
            $mpPublicKey = '';
        }

        // RONDA 34 (QA-172): documento del cliente para tokenizar la
        // tarjeta. MercadoPago valida los estados de la tarjeta (APRO,
        // OTHE, etc.) segun el titular y exige el documento de identidad
        // al tokenizar en Peru; sin el documento, createCardToken rechaza
        // la tarjeta. Se usa el DNI de la cuenta del cliente; si no tiene
        // DNI registrado, el documento de prueba de MercadoPago (123456789,
        // el que usa la tarjeta APRO en sandbox).
        $mpDocType = 'DNI';
        $mpDocNumber = '123456789';
        try {
            require_once __DIR__ . '/../Core/dataBase.php';
            $dbDoc = (new DataBase())->getConnection();
            $stmtDoc = $dbDoc->prepare("SELECT dni, tipo_documento FROM usuario WHERE id_usuario = :id LIMIT 1");
            $stmtDoc->bindParam(':id', $idUsuario, PDO::PARAM_INT);
            $stmtDoc->execute();
            $rowDoc = $stmtDoc->fetch(PDO::FETCH_ASSOC);
            if ($rowDoc) {
                $dniLimpio = preg_replace('/\D/', '', (string)($rowDoc['dni'] ?? ''));
                if ($dniLimpio !== '') {
                    $mpDocNumber = $dniLimpio;
                    $tipoDoc = trim((string)($rowDoc['tipo_documento'] ?? 'DNI'));
                    if ($tipoDoc !== '') {
                        $mpDocType = $tipoDoc;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('QA-172 no se pudo leer el DNI del usuario ' . $idUsuario . ': ' . $e->getMessage());
        }

        $nombreUsuario = trim(
            ($_SESSION['usuario_nombre'] ?? 'Usuario')
        );

        include 'Views/Checkout/checkout.php';
    }
}