<?php

require_once 'Core/dataBase.php';
require_once __DIR__ . '/../Core/Cache.php';

class CheckoutModel
{
    private $conn;

    public function __construct(){
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getDireccionesUsuario(int $idUsuario): array
    {
        $sql = "SELECT
                    d.id_direccion,
                    d.id_usuario,
                    COALESCE(dd.nombre, '') AS distrito,
                    d.calle,
                    COALESCE(d.numero, '') AS numero,
                    COALESCE(d.lote_manzana, '') AS lote_manzana,
                    d.referencia,
                    COALESCE(d.id_distrito, 0) AS id_distrito,
                    COALESCE(dd.costo_delivery, 5.00) AS costo_delivery,
                    d.es_principal,
                    d.activo
                FROM direccion d
                LEFT JOIN distrito_delivery dd ON dd.id_distrito = d.id_distrito
                WHERE d.id_usuario = :id_usuario
                  AND d.activo = 1
                ORDER BY d.es_principal DESC, d.id_direccion DESC";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(
            ':id_usuario',
            $idUsuario,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDireccionPrincipal(int $idUsuario)
    {
        $sql = "SELECT
                    d.id_direccion,
                    d.id_usuario,
                    COALESCE(dd.nombre, '') AS distrito,
                    d.calle,
                    COALESCE(d.numero, '') AS numero,
                    COALESCE(d.lote_manzana, '') AS lote_manzana,
                    d.referencia,
                    COALESCE(d.id_distrito, 0) AS id_distrito,
                    COALESCE(dd.costo_delivery, 5.00) AS costo_delivery,
                    d.es_principal,
                    d.activo
                FROM direccion d
                LEFT JOIN distrito_delivery dd ON dd.id_distrito = d.id_distrito
                WHERE d.id_usuario = :id_usuario
                  AND d.activo = 1
                ORDER BY d.es_principal DESC, d.id_direccion DESC
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(
            ':id_usuario',
            $idUsuario,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    public function getMetodosPagoActivos(): array
    {
        $sql = "SELECT
                    id_metodo,
                    nombre,
                    descripcion,
                    activo,
                    -- RONDA 25 (QA-136): la columna codigo_qr se elimino
                    -- (nunca se mostraba; ningun JS leia data-qr).
                    COALESCE(numero_cuenta, '') AS numero_cuenta,
                    COALESCE(titular, '') AS titular,
                    COALESCE(requiere_comprobante, 0) AS requiere_comprobante
                FROM metodo_pago
                WHERE activo = 1
                  -- QA-03 (Ronda 14, QA-102): en el checkout online van Yape, tarjeta
                  -- y Pago en efectivo al recibir (contra entrega). Plin y
                  -- Transferencia siguen fuera (la vista renderiza los metodos
                  -- desde esta lista). Toma: nada. Devuelve: los metodos activos
                  -- permitidos, ordenados por id_metodo.
                  AND (LOWER(nombre) LIKE '%yape%'
                       OR LOWER(nombre) LIKE '%tarjeta%'
                       OR LOWER(nombre) LIKE '%credito%'
                       OR LOWER(nombre) LIKE '%crédito%'
                       OR LOWER(nombre) LIKE '%debito%'
                       OR LOWER(nombre) LIKE '%débito%'
                       OR LOWER(nombre) LIKE '%efectivo%'
                       OR LOWER(nombre) LIKE '%recibir%')
                ORDER BY id_metodo ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDistritosDelivery(): array
    {
        // RONDA 46 (QA-202): cache del servidor (5 distritos, casi no cambian).
        $cached = Cache::get('cfg:distritos');
        if ($cached !== null) {
            return $cached;
        }
        $sql = "SELECT
                    id_distrito,
                    nombre,
                    costo_delivery
                FROM distrito_delivery
                WHERE activo = 1
                ORDER BY orden ASC, nombre ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
        Cache::set('cfg:distritos', $resultado, Cache::TTL_CONFIG);
        return $resultado;
    }

    public function getProductoCheckout(int $idProducto)
    {
        $sql = "SELECT
                    p.id_producto,
                    p.titulo,
                    p.descripcion,
                    p.precio,
                    p.imagen,
                    p.unidad_medida,
                    p.activo,
                    p.stock AS stock_producto,

                    i.stock_actual,
                    i.stock_minimo,
                    i.ubicacion,
                    COALESCE(i.stock_actual, p.stock) AS stock_disponible

                FROM producto p

                LEFT JOIN inventario i
                    ON i.id_producto = p.id_producto

                WHERE p.id_producto = :id_producto
                  AND p.activo = 1

                LIMIT 1";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(
            ':id_producto',
            $idProducto,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * QA-81: TOMA un array de ids de producto y DEVUELVE un mapa
     * [id_producto => fila] con EXACTAMENTE las mismas columnas y el
     * mismo filtro (p.activo = 1) que getProductoCheckout(). Sirve
     * para resolver N+1: una sola consulta IN (...) en vez de una
     * getProductoCheckout() por item del carrito en
     * construirResumenCarrito(). Con lista vacia no consulta la BD.
     */
    public function getProductosCheckoutPorIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $ids = array_filter($ids, function($id) { return $id > 0; });
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT
                    p.id_producto,
                    p.titulo,
                    p.descripcion,
                    p.precio,
                    p.imagen,
                    p.unidad_medida,
                    p.activo,
                    p.stock AS stock_producto,

                    i.stock_actual,
                    i.stock_minimo,
                    i.ubicacion,
                    COALESCE(i.stock_actual, p.stock) AS stock_disponible

                FROM producto p

                LEFT JOIN inventario i
                    ON i.id_producto = p.id_producto

                WHERE p.id_producto IN ($placeholders)
                  AND p.activo = 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($ids);

        $mapa = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $mapa[(int)$fila['id_producto']] = $fila;
        }
        return $mapa;
    }

    public function construirResumenCarrito(array $carrito): array
    {
        // QA-81: N+1 eliminado: antes se hacia 1 getProductoCheckout()
        // por item del carrito (N consultas). Ahora se precargan todos
        // los productos validos en UNA sola consulta IN (...) y el
        // bucle solo busca en el mapa en memoria. El orden de salida,
        // los subtotales y el tratamiento de no-disponibles son
        // identicos: un id ausente del mapa equivale al fetch() vacio
        // de antes (producto inactivo o inexistente).
        $idsValidos = [];
        foreach ($carrito as $item) {
            $idProducto = isset($item['id_producto']) ? (int)$item['id_producto'] : 0;
            $cantidad = isset($item['cantidad']) ? (float)$item['cantidad'] : 0;
            if ($idProducto > 0 && $cantidad > 0) {
                $idsValidos[] = $idProducto;
            }
        }
        $productosPorId = $this->getProductosCheckoutPorIds($idsValidos);

        $productos = [];
        $subtotal = 0.00;
        $cantidadTotal = 0.00;
        $productosNoDisponibles = [];

        foreach ($carrito as $item) {
            $idProducto = isset($item['id_producto'])
                ? (int)$item['id_producto']
                : 0;

            $cantidad = isset($item['cantidad'])
                ? (float)$item['cantidad']
                : 0;

            if ($idProducto <= 0 || $cantidad <= 0) {
                continue;
            }

            $producto = $productosPorId[$idProducto] ?? false;

            if (!$producto) {
                $productosNoDisponibles[] = [
                    'id_producto' => $idProducto,
                    'motivo' => 'El producto ya no está disponible.'
                ];

                continue;
            }

            $stockActual = isset($producto['stock_disponible'])
                ? (float)$producto['stock_disponible']
                : 0.00;

            $precio = (float)$producto['precio'];
            $subtotalProducto = $precio * $cantidad;

            $tieneStock = $cantidad <= $stockActual;

            if (!$tieneStock) {
                $productosNoDisponibles[] = [
                    'id_producto' => $idProducto,
                    'titulo' => $producto['titulo'],
                    'cantidad_solicitada' => $cantidad,
                    'stock_disponible' => $stockActual,
                    'motivo' => 'Stock insuficiente.'
                ];
            }

            $productos[] = [
                'id_producto' => (int)$producto['id_producto'],
                'titulo' => $producto['titulo'],
                'descripcion' => $producto['descripcion'],
                'imagen' => $producto['imagen'],
                'unidad_medida' => $producto['unidad_medida'],
                'precio' => $precio,
                'cantidad' => $cantidad,
                'subtotal' => $subtotalProducto,
                'stock_actual'    => $stockActual,
                'tiene_stock'     => $tieneStock
            ];

            $subtotal += $subtotalProducto;
            $cantidadTotal += $cantidad;
        }

        return [
            'productos' => $productos,
            'cantidad_total' => $cantidadTotal,
            'subtotal' => round($subtotal, 2),
            'productos_no_disponibles' => $productosNoDisponibles,
            'carrito_valido' =>
                !empty($productos) &&
                empty($productosNoDisponibles)
        ];
    }
}
