<?php
include_once 'Core/dataBase.php';
require_once __DIR__ . '/../Core/Cache.php';

class ProductoModel{
    private $conn;

    public function __construct(){
        $dataBase = new DataBase();
        $this->conn = $dataBase->getConnection();
    }

    public function existeCodigoBarras($codigoBarras, $excluirId = null) {
        $codigoBarras = trim((string)$codigoBarras);
        if ($codigoBarras === '') return false;

        $sql = "SELECT 1 FROM producto WHERE codigo_barras = :codigo_barras";
        $params = [':codigo_barras' => $codigoBarras];
        if ($excluirId !== null) {
            $sql .= " AND id_producto <> :id_producto";
            $params[':id_producto'] = (int)$excluirId;
        }
        $sql .= " LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (bool)$stmt->fetchColumn();
    }

    private function obtenerFirmaCatalogoDb() {
        try {
            $st = $this->conn->query("SELECT COUNT(*), COALESCE(SUM(p.stock), 0), COALESCE(SUM(inv.stock_actual), 0), COALESCE(SUM(p.precio), 0), COALESCE(SUM(p.activo), 0), COALESCE(MAX(inv.ultima_act), '') FROM producto p LEFT JOIN inventario inv ON p.id_producto = inv.id_producto");
            return md5(json_encode($st->fetch(PDO::FETCH_NUM)));
        } catch (Throwable $e) {
            return '';
        }
    }

    public function getProduct(){
        $firmaDb = $this->obtenerFirmaCatalogoDb();
        $cached = Cache::get('cat:productos_todos');
        if (is_array($cached) && isset($cached['firma'], $cached['rows']) && $firmaDb !== '' && $cached['firma'] === $firmaDb) {
            return $cached['rows'];
        }
        // RONDA 25 (QA-145): id_grupo sale de categoria por el JOIN.
        $query = "SELECT p.*, c.id_grupo AS id_grupo, COALESCE(inv.stock_minimo, 5) AS stock_minimo,
                         COALESCE(inv.stock_actual, p.stock, 0) AS stock,
                         COALESCE(inv.stock_actual, p.stock, 0) AS stock_actual
                  FROM producto p
                  LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
                  LEFT JOIN inventario inv ON p.id_producto = inv.id_producto";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
        Cache::set('cat:productos_todos', ['firma' => $firmaDb, 'rows' => $resultado]);
        return $resultado;
    }

    public function obtenerTodos(){
        return $this->getProduct();
    }

    // RONDA 25 (QA-145): sin $id_grupo (se resuelve por id_categoria ->
    // categoria.id_grupo); el grupo sale del JOIN, no de la columna.
    public function createProduct($id_categoria, $titulo, $descripcion, $precio, $unidad_medida, $stock, $imagen, $es_sugerencia, $stock_minimo = 5, $ubicacion = 'Almacén principal', $codigo = null, $precio_anterior = null, $imagen_2 = null, $imagen_3 = null, $imagen_4 = null, $codigo_barras = null, $id_usuario = null, $precio_costo = 0){
        try {
            $this->conn->beginTransaction();

            // RONDA 81: se guarda el precio_costo del producto nuevo.
            $query = "INSERT INTO producto (id_categoria, titulo, descripcion, precio, precio_costo, precio_anterior, unidad_medida, stock, imagen, imagen_2, imagen_3, imagen_4, es_sugerencia, codigo, codigo_barras, activo) 
                VALUES (:id_categoria, :titulo, :descripcion, :precio, :precio_costo, :precio_anterior, :unidad_medida, :stock, :imagen, :imagen_2, :imagen_3, :imagen_4, :es_sugerencia, :codigo, :codigo_barras, 1)";

            $stmt = $this->conn->prepare($query);

            $stmt->bindValue(':id_categoria', $id_categoria ?: null, PDO::PARAM_INT);
            $stmt->bindParam(':titulo', $titulo);
            $stmt->bindParam(':descripcion', $descripcion);
            $stmt->bindParam(':precio', $precio);
            $stmt->bindValue(':precio_costo', ($precio_costo === null || $precio_costo === false || $precio_costo < 0) ? 0 : $precio_costo);
            $stmt->bindValue(':precio_anterior', ($precio_anterior !== null && $precio_anterior !== '') ? $precio_anterior : null);
            $stmt->bindParam(':unidad_medida', $unidad_medida);
            $stmt->bindParam(':stock', $stock);
            $stmt->bindParam(':imagen', $imagen);
            $stmt->bindValue(':imagen_2', $imagen_2 ?: null);
            $stmt->bindValue(':imagen_3', $imagen_3 ?: null);
            $stmt->bindValue(':imagen_4', $imagen_4 ?: null);
            $stmt->bindParam(':es_sugerencia', $es_sugerencia, PDO::PARAM_INT);
            $stmt->bindValue(':codigo', ($codigo !== null && $codigo !== '') ? $codigo : null);
            $valCodigoBarras = ($codigo_barras !== null && trim($codigo_barras) !== '') ? trim($codigo_barras) : null;
            $stmt->bindValue(':codigo_barras', $valCodigoBarras);
            $stmt->execute();

            $id_producto = $this->conn->lastInsertId();

            if (empty($codigo)) {
                $autoSku = 'PROD-' . str_pad($id_producto, 4, '0', STR_PAD_LEFT);
                $stmtSku = $this->conn->prepare("UPDATE producto SET codigo = :sku WHERE id_producto = :id");
                $stmtSku->execute([':sku' => $autoSku, ':id' => $id_producto]);
            }

            $queryInv = "INSERT INTO inventario
                (id_producto, stock_actual, stock_minimo, ubicacion, ultima_act)
                VALUES
                (:id_producto, :stock_actual, :stock_minimo, :ubicacion, NOW())";

            $stmtInv = $this->conn->prepare($queryInv);
            $stmtInv->bindParam(':id_producto', $id_producto, PDO::PARAM_INT);
            $stmtInv->bindParam(':stock_actual', $stock);
            $stmtInv->bindParam(':stock_minimo', $stock_minimo);
            $stmtInv->bindParam(':ubicacion', $ubicacion);
            $stmtInv->execute();

            $stockInicial = (int)$stock;
            if ($stockInicial > 0) {
                $idUserKardex = (int)$id_usuario;
                if ($idUserKardex <= 0) {
                    try {
                        $stmtUser = $this->conn->query("SELECT id_usuario FROM usuario WHERE rol = 'admin' ORDER BY id_usuario ASC LIMIT 1");
                        $idUserKardex = (int)$stmtUser->fetchColumn();
                    } catch (Exception $eUser) {
                        $idUserKardex = 0;
                    }
                }
                if ($idUserKardex > 0) {
                    // RONDA 81: el stock inicial ya lleva su costo real (antes 0).
                    $stmtKdx = $this->conn->prepare("INSERT INTO kardex (id_producto, id_usuario, tipo_movimiento, motivo, cantidad, costo_unitario, precio_unitario, stock_anterior, stock_actual, referencia_id, referencia_tipo, fecha)
                                                     VALUES (:id_producto, :id_usuario, 'ENTRADA', 'Stock inicial - Registro de producto', :cantidad, :costo, :precio, 0, :stock_actual, NULL, 'registro_producto', NOW())");
                    $stmtKdx->bindParam(':id_producto', $id_producto, PDO::PARAM_INT);
                    $stmtKdx->bindParam(':id_usuario', $idUserKardex, PDO::PARAM_INT);
                    $stmtKdx->bindParam(':cantidad', $stockInicial, PDO::PARAM_INT);
                    $stmtKdx->bindValue(':costo', ($precio_costo === null || $precio_costo === false || $precio_costo < 0) ? 0 : $precio_costo);
                    $stmtKdx->bindValue(':precio', $precio);
                    $stmtKdx->bindParam(':stock_actual', $stockInicial, PDO::PARAM_INT);
                    $stmtKdx->execute();
                }
            }

            $this->conn->commit();
            // RONDA 46 (QA-202): el producto nuevo cambia el catalogo.
            Cache::invalidarProducto();
            return true;

        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    public function getProductofull(){
        $firmaDb = $this->obtenerFirmaCatalogoDb();
        $cached = Cache::get('cat:productos_full');
        if (is_array($cached) && isset($cached['firma'], $cached['rows']) && $firmaDb !== '' && $cached['firma'] === $firmaDb) {
            return $cached['rows'];
        }
        $query = "SELECT p.*, c.id_grupo AS id_grupo, c.nombre AS categoria_nombre, gm.nombre AS grupo_nombre, gm.color AS grupo_color, gm.imagen AS grupo_imagen,
                mc.nombre AS momento_nombre, mc.id_momento,
                COALESCE(inv.stock_minimo, 5) AS stock_minimo,
                COALESCE(inv.stock_actual, p.stock, 0) AS stock,
                COALESCE(inv.stock_actual, p.stock, 0) AS stock_actual
                FROM producto p
                LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
                LEFT JOIN grupo_momento gm ON gm.id_grupo = c.id_grupo
                LEFT JOIN momento_consumo mc ON gm.id_momento = mc.id_momento
                LEFT JOIN inventario inv ON p.id_producto = inv.id_producto
                WHERE p.activo = 1
                ORDER BY p.fecha_creacion DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
        Cache::set('cat:productos_full', ['firma' => $firmaDb, 'rows' => $resultado]);
        return $resultado;
    }

    public function deleteProduct($id_producto) {
        try {
            $this->conn->beginTransaction();

            $stmtProducto = $this->conn->prepare(
                "SELECT imagen FROM producto WHERE id_producto = :id_producto FOR UPDATE"
            );
            $stmtProducto->bindValue(':id_producto', $id_producto, PDO::PARAM_INT);
            $stmtProducto->execute();
            $producto = $stmtProducto->fetch(PDO::FETCH_ASSOC);

            if (!$producto) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'El producto ya no existe.'];
            }

            $stmtReferencias = $this->conn->prepare(
                "SELECT
                    (SELECT COUNT(*) FROM detalle_pedido WHERE id_producto = :id_ventas) AS ventas,
                    (SELECT COUNT(*) FROM kardex WHERE id_producto = :id_kardex) AS movimientos,
                    (SELECT COUNT(*) FROM reposicion WHERE id_producto = :id_reposicion) AS reposiciones"
            );
            $stmtReferencias->execute([
                ':id_ventas' => $id_producto,
                ':id_kardex' => $id_producto,
                ':id_reposicion' => $id_producto
            ]);
            $referencias = $stmtReferencias->fetch(PDO::FETCH_ASSOC);

            if ((int)$referencias['ventas'] > 0) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'El producto tiene ventas registradas y no se puede eliminar.'];
            }
            if ((int)$referencias['movimientos'] > 0 || (int)$referencias['reposiciones'] > 0) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'El producto tiene movimientos de inventario o reposiciones. Inactívalo para conservar su historial.'];
            }

            $stmtEliminar = $this->conn->prepare(
                "DELETE FROM producto WHERE id_producto = :id_producto"
            );
            $stmtEliminar->bindValue(':id_producto', $id_producto, PDO::PARAM_INT);
            $stmtEliminar->execute();
            $this->conn->commit();
            // RONDA 46 (QA-202): el producto borrado cambia el catalogo.
            Cache::invalidarProducto();

            $rutaImagen = $producto['imagen'] ?? '';
            if ($rutaImagen !== '' && strpos($rutaImagen, 'http') !== 0 && is_file($rutaImagen)) {
                unlink($rutaImagen);
            }

            return ['ok' => true, 'mensaje' => 'Producto eliminado correctamente.'];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('Error al eliminar producto: ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo eliminar el producto. Si tiene historial, puedes inactivarlo.'];
        }
    }

    public function getProductosRelacionados($id_producto, $id_categoria) {
        $query = "SELECT * FROM producto WHERE activo = 1
                AND id_producto != :id_producto
                AND id_categoria = :id_categoria
                LIMIT 10";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_producto', $id_producto, PDO::PARAM_INT);
        $stmt->bindParam(':id_categoria', $id_categoria, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // RONDA 82 (auditoria): getProductosStockBajo() eliminado: nadie lo
    // llamaba (el aviso de stock bajo se calcula en el inventario).
    public function updateProducto($id_producto, $id_categoria, $titulo, $descripcion, $precio, $unidad_medida, $stock, $imagen, $es_sugerencia, $stock_minimo = null, $ubicacion = null, $codigo = null, $precio_anterior = null, $imagen_2 = null, $imagen_3 = null, $imagen_4 = null, $codigo_barras = null, $precio_costo = null) {
        try {
            $this->conn->beginTransaction();

            // RONDA 81: el costo se actualiza solo cuando el formulario lo trae
            // (si es null, se deja el que ya tenia el producto).
            $query = "UPDATE producto SET id_categoria = :id_categoria, titulo = :titulo,
                        descripcion = :descripcion, precio = :precio, precio_anterior = :precio_anterior, unidad_medida = :unidad_medida, stock = :stock,
                        imagen = :imagen, imagen_2 = :imagen_2, imagen_3 = :imagen_3, imagen_4 = :imagen_4, es_sugerencia = :es_sugerencia, codigo = :codigo, codigo_barras = :codigo_barras" . ($precio_costo !== null ? ", precio_costo = :precio_costo" : "") . " WHERE id_producto = :id_producto";

            $stmt = $this->conn->prepare($query);

            $stmt->bindValue(':id_categoria', $id_categoria ?: null, PDO::PARAM_INT);
            $stmt->bindParam(':titulo', $titulo);
            $stmt->bindParam(':descripcion', $descripcion);
            $stmt->bindParam(':precio', $precio);
            if ($precio_costo !== null) {
                $stmt->bindValue(':precio_costo', ($precio_costo === false || $precio_costo < 0) ? 0 : $precio_costo);
            }
            $stmt->bindValue(':precio_anterior', ($precio_anterior !== null && $precio_anterior !== '') ? $precio_anterior : null);
            $stmt->bindParam(':unidad_medida', $unidad_medida);
            $stmt->bindParam(':stock', $stock);
            $stmt->bindParam(':imagen', $imagen);
            $stmt->bindValue(':imagen_2', $imagen_2 ?: null);
            $stmt->bindValue(':imagen_3', $imagen_3 ?: null);
            $stmt->bindValue(':imagen_4', $imagen_4 ?: null);
            $stmt->bindParam(':es_sugerencia', $es_sugerencia, PDO::PARAM_INT);
            $stmt->bindValue(':codigo', ($codigo !== null && $codigo !== '') ? $codigo : null);
            $valCodigoBarras = ($codigo_barras !== null && trim($codigo_barras) !== '') ? trim($codigo_barras) : null;
            $stmt->bindValue(':codigo_barras', $valCodigoBarras);
            $stmt->bindParam(':id_producto', $id_producto, PDO::PARAM_INT);
            $stmt->execute();

            // Synchronize with inventario table
            $queryInv = "UPDATE inventario SET stock_actual = :stock, ultima_act = NOW()";
            $paramsInv = [':stock' => $stock, ':id_producto' => $id_producto];
            if ($stock_minimo !== null && $stock_minimo !== '') {
                $queryInv .= ", stock_minimo = :stock_minimo";
                $paramsInv[':stock_minimo'] = $stock_minimo;
            }
            if ($ubicacion !== null && trim($ubicacion) !== '') {
                $queryInv .= ", ubicacion = :ubicacion";
                $paramsInv[':ubicacion'] = trim($ubicacion);
            }
            $queryInv .= " WHERE id_producto = :id_producto";
            $stmtInv = $this->conn->prepare($queryInv);
            $stmtInv->execute($paramsInv);

            // If product was not in inventario yet, create row
            $chk = $this->conn->prepare("SELECT id_producto FROM inventario WHERE id_producto = :id_producto");
            $chk->execute([':id_producto' => $id_producto]);
            if (!$chk->fetch()) {
                $ins = $this->conn->prepare("INSERT INTO inventario (id_producto, stock_actual, stock_minimo, ubicacion, ultima_act) VALUES (:id_producto, :stock, :min, :ubi, NOW())");
                $ins->execute([
                    ':id_producto' => $id_producto,
                    ':stock' => $stock,
                    ':min' => ($stock_minimo !== null && $stock_minimo !== '') ? $stock_minimo : 5,
                    ':ubi' => ($ubicacion !== null && trim($ubicacion) !== '') ? trim($ubicacion) : 'Almacén principal'
                ]);
            }

            $this->conn->commit();
            // RONDA 46 (QA-202): el producto editado cambia el catalogo.
            Cache::invalidarProducto();
            return true;
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return false;
        }
    }

    public function getProductoById($idProducto){
        $query = "SELECT p.*, c.id_grupo AS id_grupo, c.nombre AS categoria_nombre, c.nombre AS nombre_categoria, gm.nombre AS grupo_nombre,
                         gm.id_momento, mc.nombre AS momento_nombre,
                         COALESCE(inv.stock_minimo, 5) AS stock_minimo,
                         COALESCE(inv.stock_actual, p.stock) AS stock_actual
                  FROM producto p 
                  LEFT JOIN categoria c ON p.id_categoria = c.id_categoria 
                  LEFT JOIN grupo_momento gm ON gm.id_grupo = c.id_grupo 
                  LEFT JOIN momento_consumo mc ON gm.id_momento = mc.id_momento
                  LEFT JOIN inventario inv ON p.id_producto = inv.id_producto
                  WHERE p.id_producto = :id_producto LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id_producto', $idProducto, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * QA-81: TOMA un array de ids de producto y DEVUELVE un mapa
     * [id_producto => fila] con EXACTAMENTE las mismas columnas que
     * getProductoById() (p.* + categoria/grupo/momento + stock de
     * inventario). Sirve para resolver N+1: una sola consulta IN (...)
     * en vez de una getProductoById() por item del carrito. Los ids
     * inexistentes o inactivos simplemente no aparecen en el mapa; el
     * llamador conserva su comportamiento (saltar el item). Con lista
     * vacia no consulta la BD y devuelve [].
     */
    public function getProductosByIds(array $ids) {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $ids = array_filter($ids, function($id) { return $id > 0; });
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $query = "SELECT p.*, c.id_grupo AS id_grupo, c.nombre AS categoria_nombre, c.nombre AS nombre_categoria, gm.nombre AS grupo_nombre,
                         gm.id_momento, mc.nombre AS momento_nombre,
                         COALESCE(inv.stock_minimo, 5) AS stock_minimo,
                         COALESCE(inv.stock_actual, p.stock) AS stock_actual
                  FROM producto p
                  LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
                  LEFT JOIN grupo_momento gm ON gm.id_grupo = c.id_grupo
                  LEFT JOIN momento_consumo mc ON gm.id_momento = mc.id_momento
                  LEFT JOIN inventario inv ON p.id_producto = inv.id_producto
                  WHERE p.id_producto IN ($placeholders)";
        $stmt = $this->conn->prepare($query);
        $stmt->execute($ids);
        $mapa = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $mapa[(int)$fila['id_producto']] = $fila;
        }
        return $mapa;
    }

    public function getVentasCount($id_producto) {
        $query = "SELECT COUNT(*) FROM detalle_pedido WHERE id_producto = :id_producto";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id_producto', $id_producto, PDO::PARAM_INT);
        $stmt->execute();
        return (float)$stmt->fetchColumn();
    }

    public function toggleStatus($id_producto, $estado = null) {
        if ($estado === null) {
            $query = "UPDATE producto SET activo = IF(activo = 1, 0, 1) WHERE id_producto = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':id', $id_producto, PDO::PARAM_INT);
            $ok = $stmt->execute();
            if ($ok) {
                // RONDA 46 (QA-202): activar/desactivar cambia el catalogo.
                Cache::invalidarProducto();
            }
            return $ok;
        } else {
            $query = "UPDATE producto SET activo = :est WHERE id_producto = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':est', (int)$estado, PDO::PARAM_INT);
            $stmt->bindValue(':id', $id_producto, PDO::PARAM_INT);
            $ok = $stmt->execute();
            if ($ok) {
                // RONDA 46 (QA-202): activar/desactivar cambia el catalogo.
                Cache::invalidarProducto();
            }
            return $ok;
        }
    }
}
?>
