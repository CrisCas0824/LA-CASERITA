<?php
include_once 'Core/dataBase.php';
require_once __DIR__ . '/../Core/Cache.php';
require_once __DIR__ . '/../Core/IgvHelper.php';

class ModeloPuntoVenta {
    private $conn;

    public function __construct() {
        $dataBase = new DataBase();
        $this->conn = $dataBase->getConnection();
    }

    public function buscarProductosManual($term) {
        $termClean = trim($term);
        if ($termClean === '') {
            return [];
        }

        // Dividir en palabras para permitir búsquedas compuestas ("arroz costeño", "leche gloria", etc.)
        $words = preg_split('/\s+/', $termClean, -1, PREG_SPLIT_NO_EMPTY);
        $params = [];
        $whereParts = [];

        $pIndex = 0;
        foreach ($words as $word) {
            $p2 = ":p_{$pIndex}_2";
            $p3 = ":p_{$pIndex}_3";
            $p4 = ":p_{$pIndex}_4";
            $p5 = ":p_{$pIndex}_5";
            $p6 = ":p_{$pIndex}_6";
            $pIndex++;

            $whereParts[] = "(p.titulo LIKE {$p6} OR p.codigo LIKE {$p2} OR p.codigo_barras LIKE {$p3} OR p.marca LIKE {$p4} OR p.descripcion LIKE {$p5})";
            $likeVal = '%' . $word . '%';
            $params[$p2] = $likeVal;
            $params[$p3] = $likeVal;
            $params[$p4] = $likeVal;
            $params[$p5] = $likeVal;
            $params[$p6] = $likeVal;
        }

        $whereSql = !empty($whereParts) ? implode(' AND ', $whereParts) : '1=1';

        $query = "SELECT p.*, COALESCE(i.stock_actual, p.stock, 0) as stock 
                  FROM producto p 
                  LEFT JOIN inventario i ON p.id_producto = i.id_producto 
                  WHERE ({$whereSql} 
                     OR p.codigo_barras = :exactBarcode 
                     OR p.codigo = :exactCode 
                     OR CAST(p.id_producto AS CHAR) = :exactId)
                    AND (p.activo = 1 OR p.activo IS NULL)
                                        ORDER BY CASE
                      WHEN p.codigo_barras = :exactBarcode2 THEN 1
                      WHEN p.codigo = :exactCode2 THEN 2
                                            WHEN p.id_producto = :exactProductId THEN 3
                                            WHEN p.titulo LIKE :startTitle THEN 4
                                            ELSE 5
                    END,
                    p.titulo ASC 
                  LIMIT 25";

        $params[':exactBarcode'] = $termClean;
        $params[':exactBarcode2'] = $termClean;
        $params[':exactCode'] = $termClean;
        $params[':exactCode2'] = $termClean;
        $params[':exactId'] = $termClean;
        $params[':exactProductId'] = ctype_digit($termClean) ? (int)$termClean : 0;
        $params[':startTitle'] = $termClean . '%';

        $stmt = $this->conn->prepare($query);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarProductosCatalogo($limite = 200) {
        $stmt = $this->conn->prepare("SELECT p.*, COALESCE(i.stock_actual, p.stock, 0) AS stock, COALESCE(i.stock_minimo, 5) AS stock_minimo,
                c.nombre AS categoria_nombre, COALESCE(gm.nombre, 'Sin categoría') AS grupo_nombre
            FROM producto p
            LEFT JOIN inventario i ON p.id_producto = i.id_producto
            LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
            LEFT JOIN grupo_momento gm ON gm.id_grupo = c.id_grupo
            WHERE p.activo = 1 OR p.activo IS NULL
            ORDER BY (COALESCE(i.stock_actual, p.stock, 0) <= COALESCE(i.stock_minimo, 5)) DESC,
                     p.titulo ASC
            LIMIT :limite");
        $stmt->bindValue(':limite', max(1, min(500, (int)$limite)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // RONDA 82 (auditoria): obtenerOCrearSesionCaja() eliminado: nadie lo
    // llamaba (la sesion de caja se abre con abrirCaja en CajaModel).
    public function obtenerSesionPorToken($token) {
        $query = "SELECT s.*, u.nombre, u.apellido, u.correo 
                  FROM sesion_caja s 
                  JOIN usuario u ON s.id_usuario = u.id_usuario 
                  WHERE s.token_emparejamiento = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerHistorialVentasCajero($idUsuario, $limite = 100) {
        // RONDA 25 (QA-142): el metodo se resuelve por id_metodo.
        // QA-212 (R51): en el POS el efectivo se muestra como 'Efectivo', no
        // como 'Pago en efectivo al recibir' (ese nombre es del checkout online).
        $sql = "SELECT p.id_pedido, p.codigo_pedido, p.cliente_dni, p.cliente_nombre, p.subtotal, p.total, p.monto_recibido, p.vuelto, CASE WHEN p.id_metodo = 1 THEN 'Efectivo' ELSE COALESCE(mp.nombre, '') END AS metodo_pago, p.fecha,
                       u.nombre AS cajero_nombre, u.apellido AS cajero_apellido,
                       TRIM(CONCAT(COALESCE(u.nombre, ''), ' ', COALESCE(u.apellido, ''))) AS cajero_nombre_completo
                FROM pedido p
                LEFT JOIN metodo_pago mp ON mp.id_metodo = p.id_metodo
                LEFT JOIN usuario u ON COALESCE(p.id_cajero, p.id_usuario) = u.id_usuario
                WHERE p.canal = 'POS'
                  AND (p.id_cajero = :id_cajero OR (p.id_cajero IS NULL AND p.id_usuario = :id_usuario))
                ORDER BY p.id_pedido DESC
                LIMIT :limite";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_cajero', (int)$idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':id_usuario', (int)$idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':limite', (int)$limite, PDO::PARAM_INT);
        $stmt->execute();
        $ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($ventas)) {
            $stmtDet = $this->conn->prepare("SELECT dp.id_producto, dp.cantidad, dp.precio_unitario, dp.subtotal, dp.codigo_afectacion_igv, dp.porcentaje_igv, pr.titulo AS producto_nombre FROM detalle_pedido dp JOIN producto pr ON dp.id_producto = pr.id_producto WHERE dp.id_pedido = :id_ped");
            $stmtPagos = $this->conn->prepare("SELECT pp.id_metodo, pp.monto, CASE WHEN pp.id_metodo = 1 THEN 'Efectivo' ELSE COALESCE(mp.nombre, 'Otro') END AS metodo_nombre FROM pedido_pago pp LEFT JOIN metodo_pago mp ON mp.id_metodo = pp.id_metodo WHERE pp.id_pedido = :id_ped ORDER BY pp.id_pago ASC");
            foreach ($ventas as &$v) {
                $idPed = (int)$v['id_pedido'];
                $stmtDet->bindValue(':id_ped', $idPed, PDO::PARAM_INT);
                $stmtDet->execute();
                $v['items'] = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

                $desgloseIgv = IgvHelper::calcularDesglose($v['items']);
                $v['op_gravada']   = $desgloseIgv['op_gravada'];
                $v['op_exonerada'] = $desgloseIgv['op_exonerada'];
                $v['op_inafecta']  = $desgloseIgv['op_inafecta'];
                $v['op_ivap']      = $desgloseIgv['op_ivap'];
                $v['igv']          = $desgloseIgv['igv'];

                $stmtPagos->bindValue(':id_ped', $idPed, PDO::PARAM_INT);
                $stmtPagos->execute();
                $pagosPed = $stmtPagos->fetchAll(PDO::FETCH_ASSOC);
                $v['pagos'] = $pagosPed;

                $montoEfectivo = 0.0;
                $montoDigital = 0.0;
                // Si el pedido tiene múltiples pagos en pedido_pago (o id_metodo es NULL en pedido), usar el desglose de pedido_pago.
                // Si el pedido tiene un único método y se editó pedido.id_metodo o pedido.total directamente en la BD, respetar lo que dice la tabla pedido.
                if (count($pagosPed) > 1 || (empty($v['metodo_pago']) && !empty($pagosPed))) {
                    $nombresCortos = [];
                    $nombresDetalle = [];
                    foreach ($pagosPed as $pp) {
                        $nom = trim((string)($pp['metodo_nombre'] ?? 'Efectivo'));
                        $mMonto = round((float)($pp['monto'] ?? 0), 2);
                        $nombresCortos[] = $nom;
                        $nombresDetalle[] = mb_strtoupper($nom, 'UTF-8') . ' (S/ ' . number_format($mMonto, 2) . ')';
                        if ((int)($pp['id_metodo'] ?? 0) === 1 || stripos($nom, 'efectivo') !== false) {
                            $montoEfectivo += $mMonto;
                        } else {
                            $montoDigital += $mMonto;
                        }
                    }
                    $v['metodo_pago'] = implode(' + ', $nombresCortos);
                    $v['metodo_pago_detalle'] = count($pagosPed) > 1 ? implode(' + ', $nombresDetalle) : mb_strtoupper($v['metodo_pago'], 'UTF-8');
                } else {
                    $nomUnico = trim((string)($v['metodo_pago'] ?? '')) ?: 'Efectivo';
                    $v['metodo_pago'] = $nomUnico;
                    $v['metodo_pago_detalle'] = mb_strtoupper($nomUnico, 'UTF-8');
                    if (stripos($nomUnico, 'efectivo') !== false) {
                        $montoEfectivo = (float)$v['total'];
                    } else {
                        $montoDigital = (float)$v['total'];
                    }
                }
                $v['monto_efectivo'] = round($montoEfectivo, 2);
                $v['monto_digital'] = round($montoDigital, 2);
            }
            unset($v);
        }
        return $ventas;
    }

    public function validarEmparejamiento($token, $dispositivoInfo = 'Escáner Móvil Android') {
        $sesion = $this->obtenerSesionPorToken($token);
        if (!$sesion || ($sesion['estado'] ?? '') !== 'abierta') {
            return false;
        }

        $query = "UPDATE sesion_caja 
                  SET estado_conexion = 'conectado', dispositivo_info = :info 
                  WHERE token_emparejamiento = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':info', $dispositivoInfo);
        $stmt->bindParam(':token', $token);
        $stmt->execute();

        return true;
    }

    public function desconectarEmparejamiento($token) {
        $query = "UPDATE sesion_caja
                  SET estado_conexion = 'esperando'
                  WHERE token_emparejamiento = :token AND estado = 'abierta'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();
    }

    public function agregarProductoPorCodigo($token, $codigoOId, $esIdProducto = false, $cantidadActual = 0) {
        $sesion = $this->obtenerSesionPorToken($token);
        if (!$sesion) {
            return ['status' => 'error', 'message' => 'Sesión de caja no válida o no encontrada'];
        }
        if (($sesion['estado'] ?? '') !== 'abierta') {
            return ['status' => 'error', 'message' => 'La caja está cerrada. Abre un nuevo turno para continuar.'];
        }

        if ($esIdProducto) {
            $stmtProd = $this->conn->prepare("SELECT p.*, COALESCE(i.stock_actual, p.stock, 0) AS stock_disponible
                FROM producto p LEFT JOIN inventario i ON p.id_producto = i.id_producto
                WHERE p.id_producto = :id AND (p.activo = 1 OR p.activo IS NULL) LIMIT 1");
            $stmtProd->bindValue(':id', (int)$codigoOId, PDO::PARAM_INT);
            $stmtProd->execute();
            $producto = $stmtProd->fetch(PDO::FETCH_ASSOC);
        } else {
            $queryProd = "SELECT p.*, COALESCE(i.stock_actual, p.stock, 0) as stock_disponible 
                      FROM producto p 
                      LEFT JOIN inventario i ON p.id_producto = i.id_producto 
                      WHERE p.codigo_barras = :codigo1 
                                 OR p.codigo = :codigo2
                             ORDER BY CASE WHEN p.codigo_barras = :codigo_prioridad THEN 1 ELSE 2 END
                             LIMIT 1";
            $stmtProd = $this->conn->prepare($queryProd);
            $stmtProd->bindParam(':codigo1', $codigoOId);
            $stmtProd->bindParam(':codigo2', $codigoOId);
            $stmtProd->bindParam(':codigo_prioridad', $codigoOId);
            $stmtProd->execute();
            $producto = $stmtProd->fetch(PDO::FETCH_ASSOC);
            if (!$producto && ctype_digit((string)$codigoOId)) {
                $stmtId = $this->conn->prepare("SELECT p.*, COALESCE(i.stock_actual, p.stock, 0) AS stock_disponible
                    FROM producto p LEFT JOIN inventario i ON p.id_producto = i.id_producto
                    WHERE p.id_producto = :id AND (p.activo = 1 OR p.activo IS NULL) LIMIT 1");
                $stmtId->bindValue(':id', (int)$codigoOId, PDO::PARAM_INT);
                $stmtId->execute();
                $producto = $stmtId->fetch(PDO::FETCH_ASSOC);
            }
            if (!$producto) {
                $candidatos = $this->buscarProductosManual($codigoOId);
                if (!empty($candidatos)) {
                    $producto = $candidatos[0];
                    $producto['stock_disponible'] = $producto['stock'] ?? 0;
                }
            }
        }

        if (!$producto) {
            return ['status' => 'error', 'message' => "Producto con código o nombre '{$codigoOId}' no encontrado"];
        }

        $stockDisponible = (int)($producto['stock_disponible'] ?? $producto['stock'] ?? 0);
        $nombreProducto = trim((string)($producto['titulo'] ?? ''));
        if ($nombreProducto === '') {
            $nombreProducto = 'Producto #' . (int)$producto['id_producto'];
        }
        if ($stockDisponible <= 0) {
            return ['status' => 'error', 'message' => "El producto '{$nombreProducto}' no cuenta con stock disponible"];
        }
        if ((int)$cantidadActual + 1 > $stockDisponible) {
            return ['status' => 'error', 'message' => "Stock insuficiente para agregar más unidades de '{$nombreProducto}'"];
        }

        $imgProd = !empty($producto['imagen']) ? $producto['imagen'] : '';
        $precio = (float)$producto['precio'];

        return [
            'status' => 'success',
            'message' => "Producto '{$nombreProducto}' agregado a la venta",
            'producto' => [
                'id_producto'           => (int)$producto['id_producto'],
                'codigo'                => $producto['codigo_barras'] ?: $producto['codigo'],
                'nombre'                => $nombreProducto,
                'precio'                => $precio,
                'precio_anterior'       => isset($producto['precio_anterior']) ? (float)$producto['precio_anterior'] : null,
                'stock_disponible'      => $stockDisponible,
                'imagen'                => $imgProd,
                'codigo_afectacion_igv' => $producto['codigo_afectacion_igv'] ?? '10',
                'porcentaje_igv'        => isset($producto['porcentaje_igv']) ? (float)$producto['porcentaje_igv'] : 18.00
            ],
            'producto_reciente' => $nombreProducto
        ];
    }

    public function actualizarCantidadItem($token, $idProducto, $nuevaCantidad) {
        $sesion = $this->obtenerSesionPorToken($token);
        if (!$sesion) return false;
        if (($sesion['estado'] ?? '') !== 'abierta') return false;

        $nuevaCantidad = (int)$nuevaCantidad;
        if ($nuevaCantidad <= 0) {
            return ['id_producto' => (int)$idProducto, 'cantidad' => 0];
        }

        $stmtStk = $this->conn->prepare("SELECT p.titulo, p.precio, p.precio_anterior, p.imagen, p.codigo, p.codigo_barras, p.codigo_afectacion_igv, p.porcentaje_igv, COALESCE(i.stock_actual, p.stock, 0) AS stock_disponible
            FROM producto p LEFT JOIN inventario i ON p.id_producto = i.id_producto
            WHERE p.id_producto = :id LIMIT 1");
        $stmtStk->bindValue(':id', (int)$idProducto, PDO::PARAM_INT);
        $stmtStk->execute();
        $prodRow = $stmtStk->fetch(PDO::FETCH_ASSOC);
        $stk = (int)($prodRow['stock_disponible'] ?? 0);
        $nombreProd = trim((string)($prodRow['titulo'] ?? ''));
        if ($nombreProd === '') {
            $nombreProd = 'Producto';
        }

        if ($nuevaCantidad > $stk) {
            return [
                'error' => true,
                'message' => "Stock insuficiente para '{$nombreProd}'. Máximo disponible: {$stk} unidades."
            ];
        }

        return [
            'id_producto' => (int)$idProducto,
            'cantidad' => $nuevaCantidad,
            'precio' => (float)($prodRow['precio'] ?? 0),
            'precio_anterior' => isset($prodRow['precio_anterior']) ? (float)$prodRow['precio_anterior'] : null,
            'nombre' => $nombreProd,
            'imagen' => (string)($prodRow['imagen'] ?? ''),
            'codigo' => ($prodRow['codigo_barras'] ?? '') ?: ($prodRow['codigo'] ?? ''),
            'stock_disponible' => $stk,
            'codigo_afectacion_igv' => $prodRow['codigo_afectacion_igv'] ?? '10',
            'porcentaje_igv' => isset($prodRow['porcentaje_igv']) ? (float)$prodRow['porcentaje_igv'] : 18.00
        ];
    }

    public function finalizarVenta($token, $metodoPago = 'efectivo', $montoRecibido = 0, $clienteDni = '00000000', $clienteNombre = 'Público General', $pagos = [], $verificacion = [], $items = []) {
        $sesion = $this->obtenerSesionPorToken($token);
        if (!$sesion) {
            return ['status' => 'error', 'message' => 'Sesión de caja no encontrada'];
        }
        if (($sesion['estado'] ?? '') !== 'abierta') {
            return ['status' => 'error', 'message' => 'La caja está cerrada. No se pueden procesar más ventas en este turno.'];
        }

        if (!is_array($items) || empty($items)) {
            return ['status' => 'error', 'message' => 'No hay productos en la orden de cobro'];
        }

        $itemsNormalizados = [];
        $totalVenta = 0.0;
        foreach ($items as $it) {
            $idP = (int)($it['id_producto'] ?? 0);
            $cantP = (int)($it['cantidad'] ?? 0);
            if ($idP <= 0 || $cantP <= 0) {
                continue;
            }
            $precioP = round((float)($it['precio'] ?? 0), 2);
            $subP = round($precioP * $cantP, 2);
            $itemsNormalizados[] = [
                'id_producto' => $idP,
                'codigo'      => (string)($it['codigo'] ?? ''),
                'nombre'      => (string)($it['nombre'] ?? ''),
                'precio'      => $precioP,
                'cantidad'    => $cantP,
                'subtotal'    => $subP,
                'imagen'      => (string)($it['imagen'] ?? '')
            ];
            $totalVenta += $subP;
        }
        $items = $itemsNormalizados;
        $totalVenta = round($totalVenta, 2);
        if (empty($items) || $totalVenta <= 0) {
            return ['status' => 'error', 'message' => 'No hay productos en la orden de cobro'];
        }

        $clienteDni = trim($clienteDni ?: '00000000');
        $clienteNombre = trim($clienteNombre ?: 'Público General');
        $montoRecibidoRaw = trim((string)($_POST['monto_recibido'] ?? $montoRecibido));
        if (preg_match('/^-/', $montoRecibidoRaw) || (float)$montoRecibido < 0) {
            return ['status' => 'error', 'message' => 'No se permiten montos negativos en el pago.'];
        }
        if (preg_match('/^\d+[.,]\d{3,}$/', $montoRecibidoRaw)) {
            return ['status' => 'error', 'message' => 'El monto recibido solo permite hasta 2 decimales.'];
        }
        $montoRecibido = (float)$montoRecibido;
        $metodosPermitidos = ['efectivo', 'tarjeta', 'yape'];

        // Pagos divididos: normalizar la lista de pagos recibida del POS
        $pagosLimpios = [];
        if (is_array($pagos)) {
            foreach ($pagos as $p) {
                $m = strtolower(trim((string)($p['metodo'] ?? '')));
                $montoRaw = trim((string)($p['monto'] ?? ''));
                if ($montoRaw !== '' && (preg_match('/^-/', $montoRaw) || (float)$montoRaw < 0)) {
                    return ['status' => 'error', 'message' => 'No se permiten montos negativos en los métodos de pago.'];
                }
                if ($montoRaw !== '' && preg_match('/^\d+[.,]\d{3,}$/', $montoRaw)) {
                    return ['status' => 'error', 'message' => 'Los montos de pago solo permiten hasta 2 decimales.'];
                }
                $monto = round((float)($p['monto'] ?? 0), 2);
                if ($m === 'yape_plin') {
                    $m = 'yape';
                }
                if ($m === '' || $monto <= 0) {
                    continue;
                }
                if (!in_array($m, $metodosPermitidos, true)) {
                    return ['status' => 'error', 'message' => 'Método de pago no permitido: ' . $m];
                }
                $pagosLimpios[] = ['metodo' => $m, 'monto' => $monto];
            }
        }

        // Compatibilidad: si no llega desglose, se arma un único pago con metodo_pago
        if (empty($pagosLimpios)) {
            $metodoPago = strtolower(trim((string)$metodoPago));
            if ($metodoPago === 'yape_plin') {
                $metodoPago = 'yape';
            }
            if (!in_array($metodoPago, $metodosPermitidos, true)) {
                return ['status' => 'error', 'message' => 'Selecciona un método de pago válido.'];
            }
            $pagosLimpios[] = ['metodo' => $metodoPago, 'monto' => round($totalVenta, 2)];
        }

        // Totales por método y validación de la suma (si el cliente entrega más en efectivo, la diferencia es vuelto)
        $totalesPorMetodo = [];
        foreach ($pagosLimpios as $p) {
            $totalesPorMetodo[$p['metodo']] = round(($totalesPorMetodo[$p['metodo']] ?? 0) + $p['monto'], 2);
        }
        $sumaNoEfectivo = round(($totalesPorMetodo['tarjeta'] ?? 0) + ($totalesPorMetodo['yape'] ?? 0), 2);
        if (!empty($totalesPorMetodo['efectivo'])) {
            $efectivoIngresado = (float)$totalesPorMetodo['efectivo'];
            $saldoEfectivo = max(0, round($totalVenta - $sumaNoEfectivo, 2));
            if ($efectivoIngresado > $saldoEfectivo) {
                $montoRecibido = max($montoRecibido, $efectivoIngresado);
                $totalesPorMetodo['efectivo'] = $saldoEfectivo;
                foreach ($pagosLimpios as &$pl) {
                    if ($pl['metodo'] === 'efectivo') {
                        $pl['monto'] = $saldoEfectivo;
                        break;
                    }
                }
                unset($pl);
            }
        }
        $sumaPagos = round(array_sum($totalesPorMetodo), 2);
        if (abs($sumaPagos - round($totalVenta, 2)) > 0.001) {
            return ['status' => 'error', 'message' => 'La suma de los pagos (S/ ' . number_format($sumaPagos, 2) . ') no cubre el total de la venta (S/ ' . number_format($totalVenta, 2) . ').'];
        }

        // Vueltos: solo aplican a la porción pagada en efectivo
        $efectivoAplicado = round($totalesPorMetodo['efectivo'] ?? 0, 2);
        if ($efectivoAplicado > 0) {
            if ($efectivoAplicado - round($montoRecibido, 2) > 0.001) {
                return ['status' => 'error', 'message' => 'El monto recibido en efectivo no cubre la parte en efectivo de la venta.'];
            }
            $vueltas = round($montoRecibido - $efectivoAplicado, 2);
        } else {
            $montoRecibido = round($totalVenta, 2);
            $vueltas = 0;
        }

        $metodosUsados = array_keys($totalesPorMetodo);
        $metodoPago = (count($metodosUsados) === 1) ? $metodosUsados[0] : 'mixto';

        // QA-03 (POS): el CAJERO verifica el pago en mostrador. Yape exige
        // codigo de operacion verificado por el cajero; tarjeta exige
        // verificacion explicita en el terminal. Sin verificacion, la venta
        // no se registra como pagada. Efectivo no requiere verificacion.
        // (En ecommerce la validacion es distinta: tarjeta por MercadoPago
        // y Yape con voucher y aprobacion manual. Ver
        // docs/CORRECCIONES_QA_BACKEND.md.)
        // En POS, el botón Confirmar en el modal de confirmación valida tanto Tarjeta como Yape.
        $yapeVerificado = !empty($verificacion['yape_verificado']);
        $yapeCodigo = trim((string)($verificacion['yape_codigo'] ?? ''));
        $tarjetaVerificada = !empty($verificacion['tarjeta_verificado']);

        try {
            $this->conn->beginTransaction();

            // Bloquear la sesión de caja para evitar doble venta concurrente (doble clic / doble F9)
            $stSesionLock = $this->conn->prepare("SELECT id_sesion, estado FROM sesion_caja WHERE token_emparejamiento = :token FOR UPDATE");
            $stSesionLock->execute([':token' => $token]);
            $sesionLock = $stSesionLock->fetch(PDO::FETCH_ASSOC);
            if (!$sesionLock || ($sesionLock['estado'] ?? '') !== 'abierta') {
                $this->conn->rollBack();
                return ['status' => 'error', 'message' => 'La sesión de caja ya no está abierta.'];
            }

            // QA-81: el prepare() se hace UNA sola vez antes del bucle
            // (antes se preparaba en cada iteracion). La consulta, los
            // binds y el bloqueo FOR UPDATE por fila son identicos.
            $stLock = $this->conn->prepare("SELECT p.titulo, p.stock, p.precio_costo, COALESCE(i.stock_actual, p.stock, 0) AS stock_inv
                    FROM producto p
                    LEFT JOIN inventario i ON p.id_producto = i.id_producto
                    WHERE p.id_producto = :id FOR UPDATE");
            foreach ($items as $item) {
                $stLock->bindValue(':id', (int)$item['id_producto'], PDO::PARAM_INT);
                $stLock->execute();
                $prodData = $stLock->fetch(PDO::FETCH_ASSOC);

                if (!$prodData) {
                    $nombreItem = trim((string)($item['nombre'] ?? ''));
                    if ($nombreItem === '') {
                        $nombreItem = 'Producto #' . (int)$item['id_producto'];
                    }
                    $this->conn->rollBack();
                    return ['status' => 'error', 'message' => "El producto '{$nombreItem}' ya no existe en el catálogo."];
                }

                $nombreProdData = trim((string)($prodData['titulo'] ?? ''));
                if ($nombreProdData === '') {
                    $nombreProdData = 'Producto #' . (int)$item['id_producto'];
                }

                $stockActual = (int)min($prodData['stock'], $prodData['stock_inv']);
                if ($stockActual < (int)$item['cantidad']) {
                    $this->conn->rollBack();
                    return [
                        'status' => 'error',
                        'message' => "Stock insuficiente para '{$nombreProdData}'. Disponible: {$stockActual}, solicitado: {$item['cantidad']}."
                    ];
                }
            }

            $codigoPedido = 'POS-' . date('Ymd-His') . '-' . rand(10, 99);
            $idCajero = (int)$sesion['id_usuario'];
            $idSesion = (int)$sesion['id_sesion'];

            // RONDA 25 (QA-142): el metodo queda como id_metodo (FK); el
            // texto se elimino. 'mixto' no tiene un solo metodo: NULL.
            $idMetodoPos = null;
            if ($metodoPago !== 'mixto') {
                $stmtMet = $this->conn->prepare("SELECT id_metodo FROM metodo_pago WHERE LOWER(nombre) LIKE :pat AND activo = 1 LIMIT 1");
                $stmtMet->execute([':pat' => '%' . $metodoPago . '%']);
                $idMetodoPos = $stmtMet->fetchColumn();
                if ($idMetodoPos === false) $idMetodoPos = null;
            }
            // RONDA 25 (QA-143): solo queda fecha (la canonica); fecha_pedido se elimino.
            $queryPedido = "INSERT INTO pedido (codigo_pedido, id_usuario, cliente_dni, cliente_nombre, id_cajero, id_sesion_caja, canal, tipo_entrega, subtotal, total, monto_recibido, vuelto, estado, fecha, direccion_envio, id_metodo, observacion)
                            VALUES (:cod, :id_usuario, :cliente_dni, :cliente_nombre, :id_cajero, :id_sesion, 'POS', 'tienda', :subtotal, :total, :recibido, :vuelto, 'Entregado', NOW(), 'Venta Presencial - Mostrador POS', :id_metodo, :observacion)";
            $stmtPedido = $this->conn->prepare($queryPedido);
            $stmtPedido->bindParam(':cod', $codigoPedido);
            $stmtPedido->bindParam(':id_usuario', $idCajero, PDO::PARAM_INT);
            $stmtPedido->bindParam(':cliente_dni', $clienteDni);
            $stmtPedido->bindParam(':cliente_nombre', $clienteNombre);
            $stmtPedido->bindParam(':id_cajero', $idCajero, PDO::PARAM_INT);
            $stmtPedido->bindParam(':id_sesion', $idSesion, PDO::PARAM_INT);
            $stmtPedido->bindParam(':subtotal', $totalVenta);
            $stmtPedido->bindParam(':total', $totalVenta);
            $stmtPedido->bindParam(':recibido', $montoRecibido);
            $stmtPedido->bindParam(':vuelto', $vueltas);
            if ($idMetodoPos === null) {
                $stmtPedido->bindValue(':id_metodo', null, PDO::PARAM_NULL);
            } else {
                $stmtPedido->bindValue(':id_metodo', (int)$idMetodoPos, PDO::PARAM_INT);
            }
            // QA-03: registrar quien verifico el pago y con que comprobante.
            $partesVerif = [];
            if (!empty($totalesPorMetodo['yape'])) {
                $partesVerif[] = 'Yape verificado por cajero #' . $idCajero . ' (cód. ' . substr($yapeCodigo, 0, 64) . ')';
            }
            if (!empty($totalesPorMetodo['tarjeta'])) {
                $compTarjeta = trim((string)($verificacion['tarjeta_comprobante'] ?? ''));
                $partesVerif[] = 'Tarjeta verificada en terminal por cajero #' . $idCajero . ($compTarjeta !== '' ? ' (comp. ' . substr($compTarjeta, 0, 64) . ')' : '');
            }
            $observacionVerificacion = implode('; ', $partesVerif);
            $stmtPedido->bindParam(':observacion', $observacionVerificacion);
            $stmtPedido->execute();
            $idPedido = $this->conn->lastInsertId();

            $queryDetalle = "INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario, costo_unitario, subtotal, codigo_afectacion_igv, porcentaje_igv) 
                             VALUES (:id_pedido, :id_producto, :cantidad, :precio, :costo, :subtotal, :cod_igv, :pct_igv)";
            $stmtDetalle = $this->conn->prepare($queryDetalle);

            $queryStockProd = "UPDATE producto SET stock = stock - :cant_restar WHERE id_producto = :id_prod AND stock >= :cant_validar";
            $stmtStockProd = $this->conn->prepare($queryStockProd);

            $queryStockInv = "UPDATE inventario i JOIN producto p ON i.id_producto = p.id_producto SET i.stock_actual = p.stock WHERE i.id_producto = :id_prod";
            $stmtStockInv = $this->conn->prepare($queryStockInv);

            $queryKardex = "INSERT INTO kardex (id_producto, id_usuario, tipo_movimiento, motivo, cantidad, costo_unitario, precio_unitario, stock_anterior, stock_actual, referencia_id, referencia_tipo, fecha)
                            VALUES (:id_prod, :id_user, 'SALIDA', :motivo, :cant, :costo, :precio, :stk_ant, :stk_act, :ref_id, 'pedido', NOW())";
            $stmtKardex = $this->conn->prepare($queryKardex);

            $itemsParaIgv = [];
            foreach ($items as &$item) {
                // Obtener costo actual, stock anterior y afectación IGV desde BD
                $stProd = $this->conn->query("SELECT stock, precio_costo, codigo_afectacion_igv, porcentaje_igv FROM producto WHERE id_producto = " . (int)$item['id_producto'])->fetch(PDO::FETCH_ASSOC);
                $costoUnit = (float)($stProd['precio_costo'] ?? 0);
                $stkAnt = (int)($stProd['stock'] ?? 0);
                $stkAct = max(0, $stkAnt - (int)$item['cantidad']);
                $codIgv = $stProd['codigo_afectacion_igv'] ?? '10';
                $pctIgv = isset($stProd['porcentaje_igv']) ? (float)$stProd['porcentaje_igv'] : 18.00;
                $item['codigo_afectacion_igv'] = $codIgv;
                $item['porcentaje_igv'] = $pctIgv;
                $itemsParaIgv[] = [
                    'subtotal'              => (float)$item['subtotal'],
                    'codigo_afectacion_igv' => $codIgv,
                    'porcentaje_igv'        => $pctIgv
                ];

                $stmtDetalle->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
                $stmtDetalle->bindValue(':id_producto', $item['id_producto'], PDO::PARAM_INT);
                $stmtDetalle->bindValue(':cantidad', $item['cantidad'], PDO::PARAM_INT);
                $stmtDetalle->bindValue(':precio', $item['precio']);
                $stmtDetalle->bindValue(':costo', $costoUnit);
                $stmtDetalle->bindValue(':subtotal', $item['subtotal']);
                $stmtDetalle->bindValue(':cod_igv', $codIgv);
                $stmtDetalle->bindValue(':pct_igv', $pctIgv);
                $stmtDetalle->execute();

                $stmtStockProd->bindValue(':cant_restar', $item['cantidad'], PDO::PARAM_INT);
                $stmtStockProd->bindValue(':id_prod', $item['id_producto'], PDO::PARAM_INT);
                $stmtStockProd->bindValue(':cant_validar', $item['cantidad'], PDO::PARAM_INT);
                $stmtStockProd->execute();

                $stmtStockInv->bindValue(':id_prod', $item['id_producto'], PDO::PARAM_INT);
                $stmtStockInv->execute();

                $motivo = "Venta POS {$codigoPedido}";
                $stmtKardex->bindValue(':id_prod', $item['id_producto'], PDO::PARAM_INT);
                $stmtKardex->bindValue(':id_user', $idCajero, PDO::PARAM_INT);
                $stmtKardex->bindValue(':motivo', $motivo);
                $stmtKardex->bindValue(':cant', $item['cantidad'], PDO::PARAM_INT);
                $stmtKardex->bindValue(':costo', $costoUnit);
                $stmtKardex->bindValue(':precio', $item['precio']);
                $stmtKardex->bindValue(':stk_ant', $stkAnt, PDO::PARAM_INT);
                $stmtKardex->bindValue(':stk_act', $stkAct, PDO::PARAM_INT);
                $stmtKardex->bindValue(':ref_id', $idPedido, PDO::PARAM_INT);
                $stmtKardex->execute();
            }

            // RONDA 25 (QA-148): el desglose de pagos guarda id_metodo
            // (FK a metodo_pago), no el texto; la clave ('efectivo' /
            // 'yape' / 'tarjeta') se resuelve igual que en QA-142.
            if (!isset($stmtMet)) {
                $stmtMet = $this->conn->prepare("SELECT id_metodo FROM metodo_pago WHERE LOWER(nombre) LIKE :pat AND activo = 1 LIMIT 1");
            }
            $stmtPago = $this->conn->prepare("INSERT INTO pedido_pago (id_pedido, id_metodo, monto) VALUES (:id_pedido, :id_metodo, :monto)");
            foreach ($pagosLimpios as $p) {
                $stmtMet->execute([':pat' => '%' . $p['metodo'] . '%']);
                $idMetPago = $stmtMet->fetchColumn();
                $stmtPago->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
                if ($idMetPago === false) {
                    $stmtPago->bindValue(':id_metodo', null, PDO::PARAM_NULL);
                } else {
                    $stmtPago->bindValue(':id_metodo', (int)$idMetPago, PDO::PARAM_INT);
                }
                $stmtPago->bindValue(':monto', $p['monto']);
                $stmtPago->execute();
            }

            // Actualizar acumuladores en la sesión de caja (reparte el monto por método)
            $columnasMetodo = [
                'efectivo' => 'total_ventas_efectivo',
                'yape' => 'total_ventas_yape',
                'tarjeta' => 'total_ventas_tarjeta'
            ];
            $setParts = ["total_venta = 0.00"];
            $bindCaja = [':token' => $token];
            foreach ($totalesPorMetodo as $metodo => $montoMetodo) {
                if (!isset($columnasMetodo[$metodo])) {
                    continue;
                }
                $col = $columnasMetodo[$metodo];
                $ph = ':m_' . $metodo;
                $setParts[] = "{$col} = {$col} + {$ph}";
                $bindCaja[$ph] = $montoMetodo;
            }
            $queryCaja = "UPDATE sesion_caja SET " . implode(', ', $setParts) . " WHERE token_emparejamiento = :token";
            $stmtCaja = $this->conn->prepare($queryCaja);
            foreach ($bindCaja as $ph => $valor) {
                $stmtCaja->bindValue($ph, $valor);
            }
            $stmtCaja->execute();

            $this->conn->commit();
            // RONDA 46 (QA-202): la venta POS cambia el dashboard y el stock.
            Cache::invalidarPedido();

            unset($item);
            $desgloseIgv = IgvHelper::calcularDesglose($itemsParaIgv);
            return [
                'status' => 'success',
                'message' => '¡Venta procesada con éxito!',
                'id_pedido' => $idPedido,
                'codigo_pedido' => $codigoPedido,
                'cliente_dni' => $clienteDni,
                'cliente_nombre' => $clienteNombre,
                'total' => $totalVenta,
                'subtotal' => $desgloseIgv['subtotal'],
                'op_gravada' => $desgloseIgv['op_gravada'],
                'op_exonerada' => $desgloseIgv['op_exonerada'],
                'op_inafecta' => $desgloseIgv['op_inafecta'],
                'op_ivap' => $desgloseIgv['op_ivap'],
                'igv' => $desgloseIgv['igv'],
                'vueltas' => max(0, $vueltas),
                'monto_recibido' => $montoRecibido,
                'metodo_pago' => implode(' + ', array_map('strtoupper', $metodosUsados)),
                'pagos' => $pagosLimpios,
                'fecha' => date('d/m/Y H:i:s'),
                'cajero' => ($sesion['nombre'] ?? 'Cajero') . ' ' . ($sesion['apellido'] ?? ''),
                'items' => $items
            ];

        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            // QA-32: el detalle de BD no llega al usuario; queda en el log.
            error_log('finalizarVenta error BD: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Error al procesar la venta. Inténtalo de nuevo.'];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('finalizarVenta fallo: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Error al procesar la venta. Inténtalo de nuevo.'];
        }
    }
}
?>
