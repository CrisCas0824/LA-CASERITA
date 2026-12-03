<?php
include_once 'Models/grupoMomentModel.php';
require_once __DIR__ . '/../Core/UploadHelper.php';
require_once 'Core/ajaxHelper.php';
require_once 'Core/Csrf.php';

class ControllerGrupMoment{
    private $model;

    public function __construct() {
        $this->model = new GrupMomentModel();
    }


    public function toggleStatus() {
        if (session_status() == PHP_SESSION_NONE) session_start();
        // QA-08: antes se podia cambiar el estado por GET sin token CSRF.
        Csrf::requirePostAndToken('categorias_admin');
        $redirectTo = Csrf::redirectSeguro($_POST['redirect_to'] ?? 'categorias_admin', ['categorias_admin'], 'categorias_admin');

        if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'admin') {
            if (AjaxHelper::isAjax()) AjaxHelper::jsonError("Acceso denegado.", 403);
            header('Location: index.php?action=login');
            exit();
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $estado = isset($_POST['estado']) ? (int)$_POST['estado'] : null;
        $avisoAccion = 'estado_error';
        if ($id) {
            $actualizado = $this->model->toggleStatus($id, $estado);
            if ($actualizado) {
            $avisoAccion = 'estado_actualizado';
                if (AjaxHelper::isAjax()) AjaxHelper::jsonResponse(true, "Estado de la categoría actualizado.");
                $_SESSION['flash_success'] = "Estado de la categoría actualizado.";
            } else {
                if (AjaxHelper::isAjax()) AjaxHelper::jsonError("No se pudo actualizar el estado de la categoría.", 500);
                $_SESSION['flash_error'] = "No se pudo actualizar el estado de la categoría.";
            }
        } else {
            if (AjaxHelper::isAjax()) AjaxHelper::jsonError("ID de categoría inválido.", 422);
            $_SESSION['flash_error'] = "ID de categoría inválido.";
        }

        header("Location: index.php?action=$redirectTo&aviso=$avisoAccion");
        exit();
    }
}
?>
