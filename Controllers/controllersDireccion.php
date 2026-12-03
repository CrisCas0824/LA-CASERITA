<?php
require_once 'Models/direccionModel.php';
require_once 'Core/ajaxHelper.php';

class ControllerDireccion
{
    private $direccionModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->direccionModel =
            new DireccionModel();
    }

    private function validarSesion()
    {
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

    private function validarMetodoPost()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if (AjaxHelper::isAjax()) {
                AjaxHelper::jsonError(
                    'Método no permitido.',
                    405
                );
            }

            header('Location: index.php?action=mi_cuenta');
            exit();
        }
    }

    private function validarCsrf()
    {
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
            if (AjaxHelper::isAjax()) {
                AjaxHelper::jsonError(
                    'Token de seguridad inválido.',
                    419
                );
            }

            $_SESSION['flash_error'] =
                'La solicitud ha expirado.';

            header('Location: index.php?action=mi_cuenta');
            exit();
        }
    }

    // RONDA 25 (QA-140): sin departamento/provincia (valores fijos
    // Lambayeque/Chiclayo que nadie pide: la tienda solo reparte ahi).
    // El número es obligatorio igual que en el checkout.
    private function validarDatosDireccion($distrito, $calle, $numero = '') {
        $errores = [];

        if ($distrito === '') {
            $errores['distrito'] = 'El distrito es obligatorio.';
        }

        if ($calle === '') {
            $errores['calle'] = 'La dirección es obligatoria.';
        }

        if ($numero === '') {
            $errores['numero'] = 'El número es obligatorio.';
        }

        if (strlen($calle) > 200) {
            $errores['calle'] = 'La dirección es demasiado extensa.';
        }

        return $errores;
    }

    // Ronda 3: si el hidden id_distrito viene vacío (o desactualizado),
    // se resuelve por el nombre del distrito elegido, igual que hace
    // controllersPedido.php. Sin id_distrito el checkout no puede calcular
    // el costo de delivery (LEFT JOIN distrito_delivery).
    private function resolverIdDistrito($distrito, $idDistrito) {
        if (!empty($idDistrito)) {
            return (int)$idDistrito;
        }

        if ($distrito === '') {
            return null;
        }

        return $this->direccionModel->obtenerIdDistritoPorNombre($distrito);
    }

    private function responderValidacion($mensaje, $errores) {
        if (AjaxHelper::isAjax()) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');

            echo json_encode([
                'success' => false,
                'message' => $mensaje,
                'data' => [],
                'errors' => $errores
            ]);

            exit();
        }

        $_SESSION['flash_error'] = $mensaje;

        header('Location: index.php?action=mi_cuenta');
        exit();
    }

    private function responderResultado($ok, $mensajeExito, $mensajeError, $idUsuario, $idDireccion = null) {
        if (AjaxHelper::isAjax()) {
            if ($ok) {
                // QA-55: el modal del checkout lee data.id_direccion para fijar
                // el hidden checkoutDireccionId sin salir del checkout.
                $datos = [
                    'direcciones' =>
                    $this->direccionModel
                        ->getDireccionesByUsuario(
                            $idUsuario
                        )
                ];
                if ($idDireccion !== null) {
                    $datos['id_direccion'] = (int)$idDireccion;
                }
                AjaxHelper::jsonResponse(
                    true,
                    $mensajeExito,
                    $datos
                );
            }

            AjaxHelper::jsonError(
                $mensajeError,
                500
            );
        }

        $_SESSION[$ok ? 'flash_success' : 'flash_error'] = $ok ? $mensajeExito : $mensajeError;

        header('Location: index.php?action=mi_cuenta');
        exit();
    }

    public function crearDireccion(){
        $this->validarSesion();
        $this->validarMetodoPost();
        $this->validarCsrf();

        $idUsuario = (int)$_SESSION['usuario_id'];
        // RONDA 25 (QA-140): el formulario ya no pide departamento ni
        // provincia (la tienda solo reparte en Chiclayo, Lambayeque).
        $distrito = trim($_POST['distrito'] ?? '');
        $calle = trim($_POST['calle'] ?? '');
        $referencia = trim($_POST['referencia'] ?? '');
        // QA-55: antes se ignoraban y la dirección se guardaba sin número,
        // lote ni distrito (se perdían datos del modal del checkout).
        $numero = trim($_POST['numero'] ?? '');
        $loteManzana = trim($_POST['lote_manzana'] ?? '');
        $idDistrito = filter_input(INPUT_POST, 'id_distrito', FILTER_VALIDATE_INT) ?: null;
        $idDistrito = $this->resolverIdDistrito($distrito, $idDistrito);
        $esPrincipal = isset($_POST['es_principal']) ? 1 : 0;

        $errores = $this->validarDatosDireccion(
            $distrito,
            $calle,
            $numero
        );

        if (!empty($errores)) {
            $this->responderValidacion(
                'Completa correctamente la dirección.',
                $errores
            );
        }

        $direccionesActuales =
            $this->direccionModel
            ->getDireccionesByUsuario(
                $idUsuario
            );

        if (empty($direccionesActuales)) {
            $esPrincipal = 1;
        }

        // QA-55: crearDireccionCompleta guarda también numero, lote e
        // id_distrito y devuelve el id creado (o false), igual que el
        // crearDireccion que usaba antes este controlador.
        $idNuevaDireccion = $this->direccionModel
            ->crearDireccionCompleta(
                $idUsuario,
                $calle,
                $referencia,
                $esPrincipal,
                $numero !== '' ? $numero : null,
                $loteManzana !== '' ? $loteManzana : null,
                $idDistrito
            );

        $this->responderResultado(
            !empty($idNuevaDireccion),
            'Dirección registrada correctamente.',
            'No se pudo registrar la dirección.',
            $idUsuario,
            !empty($idNuevaDireccion) ? (int)$idNuevaDireccion : null
        );
    }

    public function actualizarDireccion()
    {
        $this->validarSesion();
        $this->validarMetodoPost();
        $this->validarCsrf();

        $idUsuario =
            (int)$_SESSION['usuario_id'];

        $idDireccion = filter_input(
            INPUT_POST,
            'id_direccion',
            FILTER_VALIDATE_INT
        );

        if (!$idDireccion) {
            $this->responderValidacion(
                'La dirección seleccionada no es válida.',
                [
                    'id_direccion' =>
                    'Identificador inválido.'
                ]
            );
        }

        $direccion =
            $this->direccionModel
            ->getDireccionById(
                (int)$idDireccion,
                $idUsuario
            );

        if (!$direccion) {
            if (AjaxHelper::isAjax()) {
                AjaxHelper::jsonError(
                    'La dirección no existe o no te pertenece.',
                    404
                );
            }

            $_SESSION['flash_error'] =
                'Dirección no encontrada.';

            header('Location: index.php?action=mi_cuenta');
            exit();
        }

        // RONDA 25 (QA-140): sin departamento/provincia (ver crear).
        $distrito =
            trim($_POST['distrito'] ?? '');

        $calle =
            trim($_POST['calle'] ?? '');

        $referencia =
            trim($_POST['referencia'] ?? '');

        // Ronda 3: la edición usa el mismo formulario que la creación, así
        // que también lee número, lote e id_distrito (antes se ignoraban y
        // la edición no podía cambiar el distrito ni el costo de delivery).
        $numero =
            trim($_POST['numero'] ?? '');

        $loteManzana =
            trim($_POST['lote_manzana'] ?? '');

        $idDistrito = filter_input(
            INPUT_POST,
            'id_distrito',
            FILTER_VALIDATE_INT
        ) ?: null;

        $idDistrito = $this->resolverIdDistrito(
            $distrito,
            $idDistrito
        );

        $esPrincipal =
            isset($_POST['es_principal'])
            ? 1
            : 0;

        $errores = $this->validarDatosDireccion(
            $distrito,
            $calle,
            $numero
        );

        if (!empty($errores)) {
            $this->responderValidacion(
                'Completa correctamente la dirección.',
                $errores
            );
        }

        $ok = $this->direccionModel
            ->actualizarDireccion(
                (int)$idDireccion,
                $idUsuario,
                $calle,
                $referencia,
                $esPrincipal,
                $numero !== '' ? $numero : null,
                $loteManzana !== '' ? $loteManzana : null,
                $idDistrito
            );

        $this->responderResultado(
            $ok,
            'Dirección actualizada correctamente.',
            'No se pudo actualizar la dirección.',
            $idUsuario
        );
    }

    public function marcarPrincipal()
    {
        $this->validarSesion();
        $this->validarMetodoPost();
        $this->validarCsrf();

        $idUsuario =
            (int)$_SESSION['usuario_id'];

        $idDireccion = filter_input(
            INPUT_POST,
            'id_direccion',
            FILTER_VALIDATE_INT
        );

        if (!$idDireccion) {
            $this->responderValidacion(
                'Selecciona una dirección válida.',
                [
                    'id_direccion' =>
                    'Dirección no válida.'
                ]
            );
        }

        $direccion =
            $this->direccionModel
            ->getDireccionById(
                (int)$idDireccion,
                $idUsuario
            );

        if (!$direccion) {
            if (AjaxHelper::isAjax()) {
                AjaxHelper::jsonError(
                    'La dirección no existe o no te pertenece.',
                    404
                );
            }

            $_SESSION['flash_error'] =
                'Dirección no encontrada.';

            header('Location: index.php?action=mi_cuenta');
            exit();
        }

        $ok = $this->direccionModel
            ->marcarComoPrincipal(
                (int)$idDireccion,
                $idUsuario
            );

        $this->responderResultado(
            $ok,
            'Dirección principal actualizada.',
            'No se pudo actualizar la dirección principal.',
            $idUsuario
        );
    }

    public function desactivarDireccion()
    {
        $this->validarSesion();
        $this->validarMetodoPost();
        $this->validarCsrf();

        $idUsuario =
            (int)$_SESSION['usuario_id'];

        $idDireccion = filter_input(
            INPUT_POST,
            'id_direccion',
            FILTER_VALIDATE_INT
        );

        if (!$idDireccion) {
            $this->responderValidacion(
                'Selecciona una dirección válida.',
                [
                    'id_direccion' =>
                    'Dirección no válida.'
                ]
            );
        }

        $direccion =
            $this->direccionModel
            ->getDireccionById(
                (int)$idDireccion,
                $idUsuario
            );

        if (!$direccion) {
            if (AjaxHelper::isAjax()) {
                AjaxHelper::jsonError(
                    'La dirección no existe o no te pertenece.',
                    404
                );
            }

            $_SESSION['flash_error'] =
                'Dirección no encontrada.';

            header('Location: index.php?action=mi_cuenta');
            exit();
        }

        $eraPrincipal =
            (int)$direccion['es_principal'] === 1;

        $ok = $this->direccionModel
            ->desactivarDireccion(
                (int)$idDireccion,
                $idUsuario
            );

        if ($ok && $eraPrincipal) {
            $restantes =
                $this->direccionModel
                ->getDireccionesByUsuario(
                    $idUsuario
                );

            if (!empty($restantes)) {
                $this->direccionModel
                    ->marcarComoPrincipal(
                        (int)$restantes[0]['id_direccion'],
                        $idUsuario
                    );
            }
        }

        $this->responderResultado(
            $ok,
            'Dirección eliminada de tu cuenta.',
            'No se pudo eliminar la dirección.',
            $idUsuario
        );
    }
}
