<?php
include_once 'Models/categoryModel.php';
include_once 'Models/momentConModel.php';
include_once 'Models/grupoMomentModel.php';
require_once __DIR__ . '/../Core/UploadHelper.php';
require_once 'Core/ajaxHelper.php';
require_once 'Core/Csrf.php';

class ControllerCategory {
    private $model;

    public function __construct() {
        $this->model = new CategoryModel();
    }

    public function vistaAdminCategorias() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'admin') {
            header('Location: index.php?action=login');
            exit();
        }

        $categorias_bd = $this->model->getCategoria();

        $momentModel = new MomentConModel();
        $moments_bd = $momentModel->getMomento();

        $grupModel = new GrupMomentModel();
        $grupMomento_bd = $grupModel->getGrupo();

        $flash_success = $_SESSION['flash_success'] ?? null;
        $flash_error   = $_SESSION['flash_error']   ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        include 'Views/Admin/categorias_admin.php';
    }

    public function verCategoria() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }

        $id_categoria = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['id_categoria']) ? (int)$_GET['id_categoria'] : null);
        $id_momento = isset($_GET['id_momento']) ? (int)$_GET['id_momento'] : (isset($_GET['momento']) ? (int)$_GET['momento'] : null);
        $nombre = isset($_GET['nombre']) ? trim($_GET['nombre']) : null;
        $ids = isset($_GET['ids']) ? trim($_GET['ids']) : null;
        $sub = isset($_GET['sub']) ? trim($_GET['sub']) : null;
        $id_grupo = isset($_GET['grupo']) ? (int)$_GET['grupo'] : (isset($_GET['id_grupo']) ? (int)$_GET['id_grupo'] : null);
        $esOfertas = (isset($_GET['ofertas']) && $_GET['ofertas'] == '1') || (isset($_GET['descuentos']) && $_GET['descuentos'] == '1');
        $busquedaSolicitada = array_key_exists('buscar', $_GET) || array_key_exists('q', $_GET);
        $buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : (isset($_GET['q']) ? trim($_GET['q']) : null);

        // Modelos necesarios
        require_once 'Models/productModel.php';
        require_once 'Models/momentConModel.php';
        require_once 'Models/grupoMomentModel.php';
        require_once 'Models/pedidoModel.php';

        $prodModel = new ProductoModel();
        $momentModel = new MomentConModel();
        $grupModel = new GrupMomentModel();

        $categorias_bd = $this->model->getCategoria();
        $moments_bd = $momentModel->getMomento();
        $grupMomento_bd = $grupModel->getGrupo();

        // Obtener todos los productos para filtrar y para alimentar el modal de detalles
        $todosProductos = $prodModel->getProductofull();
        if (empty($todosProductos)) {
            $todosProductos = $prodModel->getProduct();
        }

        $categoriaActual = null;
        $tituloCategoria = 'Categoría';
        $descripcionCategoria = '';
        $iconoCategoria = '??';
        $productosFiltrados = [];
        $busquedaJerarquia = null;

        if ($esOfertas || ($nombre && in_array(mb_strtolower($nombre), ['ofertas', 'descuentos', 'oferta', 'descuento']))) {
            $tituloCategoria = 'Ofertas del Día';
            $descripcionCategoria = 'Productos seleccionados con los mejores descuentos y promociones de La Caserita.';
            $productosFiltrados = array_filter($todosProductos, function($p) {
                return !empty($p['precio_anterior']) && ((float)$p['precio_anterior'] > (float)$p['precio']);
            });
            // Si por alguna razón no hubiese ninguno con precio_anterior > precio, usar es_sugerencia
            if (empty($productosFiltrados)) {
                $productosFiltrados = array_filter($todosProductos, function($p) {
                    return !empty($p['es_sugerencia']);
                });
            }
            // Ordenar por mayor porcentaje de descuento de forma descendente
            usort($productosFiltrados, function($a, $b) {
                $antA = (float)($a['precio_anterior'] ?? 0);
                $antB = (float)($b['precio_anterior'] ?? 0);
                $pctA = ($antA > (float)$a['precio']) ? (($antA - (float)$a['precio']) / $antA) : 0;
                $pctB = ($antB > (float)$b['precio']) ? (($antB - (float)$b['precio']) / $antB) : 0;
                return $pctB <=> $pctA;
            });
        } elseif ($busquedaSolicitada && ($buscar === null || $buscar === '')) {
            $tituloCategoria = 'Búsqueda';
            $descripcionCategoria = 'Debe ingresar un término de búsqueda';
            $productosFiltrados = [];
        } elseif (!empty($buscar)) {
            $term = mb_strtolower(trim($buscar));
            $tituloCategoria = $buscar;

            // 1. Mostrar todos los productos que coincidan con el término escrito
            $productosFiltrados = array_filter($todosProductos, function($p) use ($term) {
                $tit = mb_strtolower(trim($p['titulo'] ?? ''));
                return strpos($tit, $term) !== false;
            });

            // 2. Si no hubo coincidencia directa por título, buscar por nombre de subcategoría
            if (empty($productosFiltrados)) {
                $productosFiltrados = array_filter($todosProductos, function($p) use ($term) {
                    $catNom = mb_strtolower(trim($p['categoria_nombre'] ?? ''));
                    return strpos($catNom, $term) !== false;
                });
            }

            // 3. Fallback en grupo o código exacto
            if (empty($productosFiltrados)) {
                $productosFiltrados = array_filter($todosProductos, function($p) use ($term) {
                    $grpNom = mb_strtolower(trim($p['grupo_nombre'] ?? ''));
                    $cod = mb_strtolower(trim($p['codigo'] ?? ''));
                    $sku = mb_strtolower(trim($p['codigo_barras'] ?? ''));
                    return (strpos($grpNom, $term) !== false || $cod === $term || $sku === $term);
                });
            }

            // 4. Si todos los resultados comparten jerarquía, se usa esa ruta; si no, se usa el término buscado
            if (!empty($productosFiltrados)) {
                $macros = [];
                $grupos = [];
                $subcategorias = [];

                foreach ($productosFiltrados as $p) {
                    $macroId = (int)($p['id_momento'] ?? 0);
                    $macroNombre = trim((string)($p['momento_nombre'] ?? ''));
                    if ($macroNombre !== '') {
                        $macros[$macroId . '|' . mb_strtolower($macroNombre)] = ['id' => $macroId, 'nombre' => $macroNombre];
                    }

                    $grupoId = (int)($p['id_grupo'] ?? 0);
                    $grupoNombre = trim((string)($p['grupo_nombre'] ?? ''));
                    if ($grupoNombre !== '') {
                        $grupos[$grupoId . '|' . mb_strtolower($grupoNombre)] = ['id' => $grupoId, 'nombre' => $grupoNombre];
                    }

                    $subId = (int)($p['id_categoria'] ?? 0);
                    $subNombre = trim((string)($p['categoria_nombre'] ?? ''));
                    if ($subNombre !== '') {
                        $subcategorias[$subId . '|' . mb_strtolower($subNombre)] = ['id' => $subId, 'nombre' => $subNombre];
                    }
                }

                $macro = count($macros) === 1 ? reset($macros) : null;
                $grupo = count($grupos) === 1 ? reset($grupos) : null;
                $subcategoria = count($subcategorias) === 1 ? reset($subcategorias) : null;

                if ($subcategoria !== null) {
                    $busquedaJerarquia = [
                        'nivel' => 'subcategoria',
                        'macro' => $macro,
                        'grupo' => $grupo,
                        'subcategoria' => $subcategoria
                    ];
                } elseif ($grupo !== null) {
                    $busquedaJerarquia = [
                        'nivel' => 'categoria',
                        'macro' => $macro,
                        'grupo' => $grupo
                    ];
                } elseif ($macro !== null) {
                    $busquedaJerarquia = [
                        'nivel' => 'macro',
                        'macro' => $macro
                    ];
                }
            }
        } elseif ($id_momento) {
            $momentoActual = $momentModel->getMomentoById($id_momento);
            if ($momentoActual) {
                $tituloCategoria = $nombre ?: $momentoActual['nombre'];
            } elseif ($nombre) {
                $tituloCategoria = $nombre;
            }
            $productosFiltrados = array_filter($todosProductos, function($p) use ($id_momento) {
                return (int)($p['id_momento'] ?? 0) === $id_momento;
            });
        } elseif ($id_categoria) {
            $categoriaActual = $this->model->getCategoryById($id_categoria);
            if ($categoriaActual) {
                $tituloCategoria = $nombre ?: $categoriaActual['nombre'];
                $descripcionCategoria = $categoriaActual['descripcion'] ?? '';
            } elseif ($nombre) {
                $tituloCategoria = $nombre;
            }
            $productosFiltrados = array_filter($todosProductos, function($p) use ($id_categoria, $sub) {
                $match = (int)($p['id_categoria'] ?? 0) === $id_categoria;
                if ($match && $sub) {
                    return (stripos($p['titulo'] ?? '', $sub) !== false || stripos($p['descripcion'] ?? '', $sub) !== false);
                }
                return $match;
            });
            if ($sub && empty($productosFiltrados)) {
                $productosFiltrados = array_filter($todosProductos, function($p) use ($id_categoria) {
                    return (int)($p['id_categoria'] ?? 0) === $id_categoria;
                });
            }
        } elseif ($ids) {
            $idList = array_map('intval', explode(',', $ids));
            $tituloCategoria = $nombre ?: 'Categoría';
            $productosFiltrados = array_filter($todosProductos, function($p) use ($idList, $sub) {
                $catId = (int)($p['id_categoria'] ?? 0);
                $grpId = (int)($p['id_grupo'] ?? 0);
                $momId = (int)($p['id_momento'] ?? 0);
                $match = in_array($catId, $idList, true) || in_array($grpId, $idList, true) || in_array($momId, $idList, true);
                if ($match && $sub) {
                    return (stripos($p['titulo'] ?? '', $sub) !== false || stripos($p['descripcion'] ?? '', $sub) !== false);
                }
                return $match;
            });
            if (empty($productosFiltrados) && $nombre) {
                $term = mb_strtolower(trim($nombre));
                $productosFiltrados = array_filter($todosProductos, function($p) use ($term) {
                    $momNom = mb_strtolower(trim($p['momento_nombre'] ?? ''));
                    $grpNom = mb_strtolower(trim($p['grupo_nombre'] ?? ''));
                    $catNom = mb_strtolower(trim($p['categoria_nombre'] ?? ''));
                    $tit = mb_strtolower(trim($p['titulo'] ?? ''));
                    return (strpos($momNom, $term) !== false || strpos($grpNom, $term) !== false || strpos($catNom, $term) !== false || strpos($tit, $term) !== false);
                });
            }
        } elseif ($id_grupo) {
            $grupoActual = $grupModel->getGrupoById($id_grupo);
            if ($grupoActual) {
                $tituloCategoria = $grupoActual['nombre'];
                $descripcionCategoria = $grupoActual['descripcion'] ?? '';
            }
            $productosFiltrados = array_filter($todosProductos, function($p) use ($id_grupo) {
                return (int)($p['id_grupo'] ?? 0) === $id_grupo;
            });
        } elseif ($nombre) {
            $tituloCategoria = $nombre;
            $term = mb_strtolower(trim($nombre));
            $productosFiltrados = array_filter($todosProductos, function($p) use ($term, $sub) {
                $momNom = mb_strtolower(trim($p['momento_nombre'] ?? ''));
                $grpNom = mb_strtolower(trim($p['grupo_nombre'] ?? ''));
                $catNom = mb_strtolower(trim($p['categoria_nombre'] ?? ''));
                $tit = mb_strtolower(trim($p['titulo'] ?? ''));

                $match = (
                    strpos($momNom, $term) !== false || 
                    strpos($grpNom, $term) !== false || 
                    strpos($catNom, $term) !== false || 
                    strpos($tit, $term) !== false
                );
                if ($match && $sub) {
                    return (stripos($p['titulo'] ?? '', $sub) !== false || stripos($p['categoria_nombre'] ?? '', $sub) !== false);
                }
                return $match;
            });
            if (empty($productosFiltrados)) {
                $words = explode(' ', $term);
                $firstWord = reset($words);
                if (mb_strlen($firstWord) >= 3) {
                    $productosFiltrados = array_filter($todosProductos, function($p) use ($firstWord) {
                        $momNom = mb_strtolower(trim($p['momento_nombre'] ?? ''));
                        $grpNom = mb_strtolower(trim($p['grupo_nombre'] ?? ''));
                        $catNom = mb_strtolower(trim($p['categoria_nombre'] ?? ''));
                        $tit = mb_strtolower(trim($p['titulo'] ?? ''));
                        return (strpos($momNom, $firstWord) !== false || strpos($grpNom, $firstWord) !== false || strpos($catNom, $firstWord) !== false || strpos($tit, $firstWord) !== false);
                    });
                }
            }
        } else {
            $tituloCategoria = 'Catálogo de Productos';
            $productosFiltrados = $todosProductos;
        }

        // Reindexar
        $product_bd = array_values($productosFiltrados);

        // Datos del usuario logueado
        $estaAutenticado = isset($_SESSION['usuario_id']);
        $rolUsuario = $_SESSION['usuario_rol'] ?? 'cliente';
        $esAdmin = ($rolUsuario === 'admin');
        $nombre = $_SESSION['usuario_nombre'] ?? 'Invitado';

        $cantPedidosActivos = 0;
        $pedidosUsuario = [];
        if ($estaAutenticado) {
            $pedidoModel = new PedidoModel();
            $pedidosUsuario = $pedidoModel->getPedidosByUsuario($_SESSION['usuario_id']);
            if (!empty($pedidosUsuario)) {
                foreach ($pedidosUsuario as $ped) {
                    if ((int)($ped['leido_cliente'] ?? 0) === 0) {
                        $cantPedidosActivos++;
                    }
                }
            }
        }

        // Configuración de banners de carrusel (si la vista los referencia)
        $carruselConfigFile = __DIR__ . '/../Config/carrusel.json';
        $slidesCarrusel = file_exists($carruselConfigFile) ? json_decode(file_get_contents($carruselConfigFile), true) : [];

        include 'Views/Home/categoria_productos.php';
    }

    public function createCategoria() {
        // solo POST + token CSRF; redirect_to con whitelist.
        Csrf::requirePostAndToken('categorias_admin');
        $redirectTo = Csrf::redirectSeguro($_POST['redirect_to'] ?? 'categorias_admin', ['categorias_admin'], 'categorias_admin');

        if (session_status() == PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'admin') {
            header('Location: index.php?action=login');
            exit();
        }

        $nombre = trim(filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_SPECIAL_CHARS));
        $descripcion = trim(filter_input(INPUT_POST, 'descripcion', FILTER_SANITIZE_SPECIAL_CHARS));
        $id_grupo   = filter_input(INPUT_POST, 'id_grupo', FILTER_VALIDATE_INT) ?: null;
        $imagen = null;

        // MIME real con finfo + getimagesize, extension derivada del
        // MIME, nombre aleatorio y maximo 2 MB (limite original).
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $subida = UploadHelper::saveImageUpload($_FILES['imagen'], './uploads/categorias/', 'uploads/categorias/', 'cat', 2097152);
            if ($subida !== null) {
                $imagen = $subida;
            }
        }

        if ($imagen === null) {
            $imagenUrl = trim(filter_input(INPUT_POST, 'imagen_url', FILTER_SANITIZE_URL));
            // URL externa solo si pasa la allowlist (sin javascript:/data:).
            $imagen = UploadHelper::validateImageUrl($imagenUrl);
        }

        if ($nombre !== '') {
            // el momento sale del grupo elegido.
            $result = $this->model->createCategory($nombre, $descripcion, $imagen, $id_grupo);
            if ($result) {
                if (AjaxHelper::isAjax()) AjaxHelper::jsonResponse(true, "Subcategoría \"$nombre\" registrada correctamente.");
                $_SESSION['flash_success'] = "Subcategoría \"$nombre\" registrada correctamente.";
            } else {
                if (AjaxHelper::isAjax()) AjaxHelper::jsonError("Error al registrar la subcategoría.", 500);
                $_SESSION['flash_error'] = "Error al registrar la subcategoría. Inténtalo de nuevo.";
            }
        } else {
            if (AjaxHelper::isAjax()) AjaxHelper::jsonError("El nombre de la subcategoría es obligatorio.", 422);
            $_SESSION['flash_error'] = "El nombre de la subcategoría es obligatorio.";
        }

        header("Location: index.php?action=$redirectTo");
        exit();
    }

    public function toggleStatus(){
        if (session_status() == PHP_SESSION_NONE) session_start();
        // antes se podia cambiar el estado por GET sin token CSRF.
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
                if (AjaxHelper::isAjax()) AjaxHelper::jsonResponse(true, "Estado de la subcategoría actualizado.");
                $_SESSION['flash_success'] = "Estado de la subcategoría actualizado.";
            } else {
                if (AjaxHelper::isAjax()) AjaxHelper::jsonError("No se pudo actualizar el estado de la subcategoría.", 500);
                $_SESSION['flash_error'] = "No se pudo actualizar el estado de la subcategoría.";
            }
        } else {
            if (AjaxHelper::isAjax()) AjaxHelper::jsonError("ID inválido.", 422);
            $_SESSION['flash_error'] = "ID inválido.";
        }

        header("Location: index.php?action=$redirectTo&aviso=$avisoAccion");
        exit();
    }

    public function actualizarCategoria() {
        // solo POST + token CSRF; redirect_to con whitelist.
        Csrf::requirePostAndToken('categorias_admin');
        $redirectTo = Csrf::redirectSeguro($_POST['redirect_to'] ?? 'categorias_admin', ['categorias_admin'], 'categorias_admin');

        if (session_status() == PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'admin') {
            if (AjaxHelper::isAjax()) AjaxHelper::jsonError("Acceso denegado.", 403);
            header('Location: index.php?action=login');
            exit();
        }

        $id = filter_input(INPUT_POST, 'id_categoria', FILTER_VALIDATE_INT);
        $nombre = trim(filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_SPECIAL_CHARS));
        $descripcion = trim(filter_input(INPUT_POST, 'descripcion', FILTER_SANITIZE_SPECIAL_CHARS));
        $id_grupo   = filter_input(INPUT_POST, 'id_grupo', FILTER_VALIDATE_INT) ?: null;
        $imagen = null;

        // MIME real con finfo + getimagesize, extension derivada del
        // MIME, nombre aleatorio y maximo 2 MB (limite original).
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $subida = UploadHelper::saveImageUpload($_FILES['imagen'], './uploads/categorias/', 'uploads/categorias/', 'cat', 2097152);
            if ($subida !== null) {
                $imagen = $subida;
            }
        }

        if ($imagen === null) {
            $imagenUrl = trim(filter_input(INPUT_POST, 'imagen_url', FILTER_SANITIZE_URL));
            // URL externa solo si pasa la allowlist (sin javascript:/data:).
            $imagen = UploadHelper::validateImageUrl($imagenUrl);
        }

        if ($id && $nombre !== '') {
            $result = $this->model->updateCategory($id, $nombre, $descripcion, $imagen, $id_grupo);
            if ($result) {
                if (AjaxHelper::isAjax()) AjaxHelper::jsonResponse(true, "Subcategoría \"$nombre\" actualizada correctamente.");
                $_SESSION['flash_success'] = "Subcategoría \"$nombre\" actualizada correctamente.";
            } else {
                if (AjaxHelper::isAjax()) AjaxHelper::jsonError("Error al actualizar la subcategoría.", 500);
                $_SESSION['flash_error'] = "Error al actualizar la subcategoría.";
            }
        } else {
            if (AjaxHelper::isAjax()) AjaxHelper::jsonError("Datos inválidos para actualizar la subcategoría.", 422);
            $_SESSION['flash_error'] = "Datos inválidos para actualizar la subcategoría.";
        }

        header("Location: index.php?action=$redirectTo");
        exit();
    }
}
?>
