<?php
include_once 'Core/dataBase.php';
require_once __DIR__ . '/../Core/Cache.php';

class InventarioModel {
    private $conn;

    public function __construct() {
        $database = new dataBase();
        $this->conn = $database->getConnection();
    }

    /**
     * Lista de productos del admin (acciones productos_admin / inventario).
     * Misma consulta que usa el cajero (ControladorPuntoVenta::productosCatalogo):
     * stock_actual = inventario.stock_actual o producto.stock, stock_minimo
     * con defecto 5, stock bajo primero y nombre A-Z. Con $soloActivos solo
     * trae productos activos (o con activo NULL), que es el filtro del cajero;
     * el admin por defecto trae todos (activos e inactivos).
     * Incluye p.titulo y p.marca para que el nombre y la búsqueda sean los
     * mismos en ambas vistas (antes el admin no los seleccionaba).
     */
    public function getInventario($soloActivos = false) {
        $where = $soloActivos ? "WHERE (p.activo = 1 OR p.activo IS NULL)" : "";
        $query = "SELECT COALESCE(i.id_inventario, 0) as id_inventario,
                         p.id_producto,
                         COALESCE(i.stock_actual, p.stock, 0) as stock_actual,
                         COALESCE(i.stock_minimo, 5) as stock_minimo,
                         COALESCE(i.ubicacion, 'Almacén principal') as ubicacion,
                         COALESCE(i.ultima_act, NOW()) as ultima_act,
                         p.codigo, p.codigo_barras, p.precio_anterior, p.es_sugerencia, p.imagen_2, p.imagen_3, p.imagen_4,
                         p.marca,
                         p.titulo, p.descripcion, p.imagen, p.precio, p.precio_costo, p.unidad_medida, p.activo, p.id_categoria, c.id_grupo AS id_grupo,
                         c.nombre AS categoria_nombre,
                         gm.nombre AS grupo_nombre,
                         gm.id_momento,
                         mc.nombre AS momento_nombre,
                         (SELECT COALESCE(SUM(dp.cantidad), 0) FROM detalle_pedido dp WHERE dp.id_producto = p.id_producto) AS ventas_count,
                         (SELECT COUNT(*) FROM detalle_pedido dp WHERE dp.id_producto = p.id_producto) AS ventas_registradas,
                         (SELECT COUNT(*) FROM kardex k WHERE k.id_producto = p.id_producto) AS movimientos_count,
                         (SELECT COUNT(*) FROM reposicion r WHERE r.id_producto = p.id_producto) AS reposiciones_count
                  FROM producto p
                  LEFT JOIN inventario i ON p.id_producto = i.id_producto
                  LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
                  LEFT JOIN grupo_momento gm ON gm.id_grupo = c.id_grupo
                  LEFT JOIN momento_consumo mc ON gm.id_momento = mc.id_momento
                  $where
                  ORDER BY (COALESCE(i.stock_actual, p.stock, 0) <= COALESCE(i.stock_minimo, 5)) DESC, p.titulo ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMasVendidos($limit = 5) {
        $query = "SELECT p.id_producto, p.titulo, p.imagen, p.precio, p.unidad_medida,
                         COALESCE(SUM(dp.cantidad), 0) AS total_vendido
                  FROM producto p
                  INNER JOIN detalle_pedido dp ON p.id_producto = dp.id_producto
                  WHERE p.activo = 1
                  GROUP BY p.id_producto, p.titulo, p.imagen, p.precio, p.unidad_medida
                  HAVING total_vendido > 0
                  ORDER BY total_vendido DESC
                  LIMIT :lim";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMenosVendidos($limit = 5) {
        $query = "SELECT p.id_producto, p.titulo, p.imagen, p.precio, p.unidad_medida,
                         COALESCE(SUM(dp.cantidad), 0) AS total_vendido
                  FROM producto p
                  LEFT JOIN detalle_pedido dp ON p.id_producto = dp.id_producto
                  WHERE p.activo = 1
                  GROUP BY p.id_producto, p.titulo, p.imagen, p.precio, p.unidad_medida
                  ORDER BY total_vendido ASC, p.titulo ASC
                  LIMIT :lim";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function reponerStock($id_producto, $id_usuario, $cantidad, $costo_unitario, $proveedor, $observacion) {
        require_once __DIR__ . '/entradaMercanciaModel.php';
        $servicio = new EntradaMercanciaModel();
        $res = $servicio->registrarEntradaMercancia([
            'id_producto' => $id_producto,
            'id_usuario' => $id_usuario,
            'cantidad' => $cantidad,
            'costo_unitario' => $costo_unitario,
            'proveedor' => $proveedor,
            'observacion' => $observacion,
            'tipo' => 'reposicion'
        ]);
        $ok = !empty($res['ok']);
        if ($ok) {
            // RONDA 46 (QA-202): la reposicion cambia el stock del catalogo.
            Cache::invalidarProducto();
        }
        return $ok;
    }

    public function getHistorialReposicion() {
        $query = "SELECT r.*, p.titulo, p.imagen, p.unidad_medida, u.nombre AS usuario_nombre
                  FROM reposicion r
                  INNER JOIN producto p ON r.id_producto = p.id_producto
                  INNER JOIN usuario u ON r.id_usuario = u.id_usuario
                  ORDER BY r.fecha DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
