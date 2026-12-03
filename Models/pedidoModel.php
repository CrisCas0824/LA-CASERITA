<?php
require_once 'Core/dataBase.php';
require_once __DIR__ . '/../Core/Cache.php';
require_once __DIR__ . '/../Core/PedidoHistorial.php';

class PedidoModel{
    private $conn;

    public function __construct($conn = null){
        // QA-11: si se inyecta una PDO se usa (asi restaurarStock participa
        // en la transaccion del llamador); si no, comportamiento anterior.
        if ($conn instanceof PDO) {
            $this->conn = $conn;
            return;
        }
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getPedidosByUsuario($idUsuario){
        // RONDA 25 (QA-140): sin departamento/provincia en la direccion.
        $sql = "SELECT p.id_pedido, p.total, p.estado, p.tipo_entrega, p.observacion, p.fecha, p.leido_cliente, mp.nombre AS metodo_pago,
                    COALESCE(dd.nombre, '') AS distrito, d.calle, d.referencia
                FROM pedido p LEFT JOIN metodo_pago mp ON mp.id_metodo = p.id_metodo
                LEFT JOIN direccion d ON d.id_direccion = p.id_direccion
                LEFT JOIN distrito_delivery dd ON dd.id_distrito = d.id_distrito
                WHERE p.id_usuario = :id_usuario ORDER BY p.fecha DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function obtenerCantidadPedidosNoLeidos($idUsuario){
        $sql = "SELECT COUNT(*) FROM pedido 
                WHERE id_usuario = :id_usuario 
                  AND leido_cliente = 0";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', (int)$idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function marcarPedidoLeido($idPedido, $idUsuario){
        $sql = "UPDATE pedido SET leido_cliente = 1 WHERE id_pedido = :id_pedido AND id_usuario = :id_usuario";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_pedido', (int)$idPedido, PDO::PARAM_INT);
        $stmt->bindValue(':id_usuario', (int)$idUsuario, PDO::PARAM_INT);
        return $stmt->execute();
    }


    public function getPedidoByIdAndUsuario($idPedido, $idUsuario){
        // RONDA 86: el envio y el repartidor asignado (para el detalle del
        // cliente: "Repartidor" y "Delivery"). costo_envio ya viene en p.*.
        $sql = "SELECT p.*, mp.nombre AS metodo_pago, COALESCE(dd.nombre, '') AS distrito, d.calle, d.referencia,
                    ed.id_envio, ed.id_repartidor, ed.estado_delivery, ed.costo_delivery AS envio_costo_delivery,
                    ed.fecha_asignacion, ed.fecha_entrega,
                    ur.nombre AS repartidor_nombre, ur.apellido AS repartidor_apellido
                FROM pedido p LEFT JOIN metodo_pago mp ON mp.id_metodo = p.id_metodo
                LEFT JOIN direccion d ON d.id_direccion = p.id_direccion
                LEFT JOIN distrito_delivery dd ON dd.id_distrito = d.id_distrito
                LEFT JOIN envio_delivery ed ON ed.id_pedido = p.id_pedido
                LEFT JOIN usuario ur ON ur.id_usuario = ed.id_repartidor
                WHERE p.id_pedido = :id_pedido AND p.id_usuario = :id_usuario LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getDetallePedido($idPedido, $idUsuario){
        $sql = "SELECT dp.id_detalle, dp.id_pedido, dp.id_producto, dp.cantidad, dp.precio_unitario, dp.subtotal, dp.codigo_afectacion_igv, dp.porcentaje_igv, pr.titulo, pr.imagen, pr.unidad_medida
                FROM detalle_pedido dp
                INNER JOIN pedido p ON p.id_pedido = dp.id_pedido
                INNER JOIN producto pr ON pr.id_producto = dp.id_producto
                WHERE dp.id_pedido = :id_pedido AND p.id_usuario = :id_usuario ORDER BY dp.id_detalle ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMetodoPagoById($idMetodo){
        $sql = "SELECT * FROM metodo_pago WHERE id_metodo = :id_metodo AND activo = 1 LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_metodo', (int)$idMetodo, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crearPedido($idUsuario, $idMetodo, $idDireccion, $tipoEntrega, $observacion, $carrito, $datosVoucher = [], $horarioEntrega = 'Lo antes posible (30-45 min)', $fechaProgramada = null){
        try {
            $this->conn->beginTransaction();
            $subtotal = 0.00;
            $costoEnvio = 0.00;
            $detalles = [];

            if ($tipoEntrega === 'delivery') {
                $costoEnvio = 5.00;
                if ($idDireccion) {
                    // RONDA 28 (QA-158): el JOIN usaba d.distrito (columna de
                    // texto eliminada en la Ronda 25, QA-141) y TODOS los
                    // pedidos delivery fallaban con 1054 Unknown column.
                    // El costo se resuelve SOLO por id_distrito.
                    $stmtCost = $this->conn->prepare("SELECT COALESCE(dd.costo_delivery, 5.00) AS costo
                        FROM direccion d
                        LEFT JOIN distrito_delivery dd ON dd.id_distrito = d.id_distrito
                        WHERE d.id_direccion = :id LIMIT 1");
                    $stmtCost->execute([':id' => $idDireccion]);
                    $rowCost = $stmtCost->fetch(PDO::FETCH_ASSOC);
                    if ($rowCost && !empty($rowCost['costo'])) {
                        $costoEnvio = (float)$rowCost['costo'];
                    }
                }
            }

            $sqlMetodo = "SELECT * FROM metodo_pago
                        WHERE id_metodo = :id_metodo AND activo = 1 LIMIT 1";

            $stmtMetodo = $this->conn->prepare($sqlMetodo);
            $stmtMetodo->bindValue(':id_metodo', $idMetodo, PDO::PARAM_INT);
            $stmtMetodo->execute();
            $metodoPago = $stmtMetodo->fetch(PDO::FETCH_ASSOC);

            if (!$metodoPago) {
                throw new Exception('El método de pago seleccionado no está disponible.');
            }

            // QA-81: el prepare() se hace UNA sola vez antes del bucle
            // (antes se preparaba en cada iteracion: N prepares del
            // servidor para la misma SQL). La consulta, los binds y el
            // bloqueo FOR UPDATE por fila son identicos en cada vuelta.
            $sqlProducto = "SELECT p.id_producto, p.titulo, p.precio, COALESCE(p.precio_costo, 0.00) AS precio_costo, p.unidad_medida, p.activo,
                                    p.stock AS stock_producto, i.id_inventario, COALESCE(i.stock_actual, p.stock) AS stock_actual
                                FROM producto p LEFT JOIN inventario i ON i.id_producto = p.id_producto
                                WHERE p.id_producto = :id_producto AND p.activo = 1 LIMIT 1 FOR UPDATE";
            $stmtProducto = $this->conn->prepare($sqlProducto);

            foreach ($carrito as $item) {
                $idProducto = isset($item['id_producto']) ? (int) $item['id_producto'] : 0;
                $cantidad = isset($item['cantidad']) ? (float) $item['cantidad'] : 0;

                if ($idProducto <= 0 || $cantidad <= 0) {
                    throw new Exception('El carrito contiene información inválida.');
                }

                $stmtProducto->bindValue(':id_producto', $idProducto, PDO::PARAM_INT);
                $stmtProducto->execute();
                $producto = $stmtProducto->fetch(PDO::FETCH_ASSOC);

                if (!$producto) {
                    throw new Exception('Uno de los productos ya no está disponible.');
                }

                $stockActual = (float) $producto['stock_actual'];

                if ($cantidad > $stockActual) {
                    throw new Exception(
                        'Stock insuficiente para "' . $producto['titulo'] . '". Disponible: ' . $stockActual . '.'
                    );
                }

                $precioUnitario = (float) $producto['precio'];
                $precioCosto = (float) $producto['precio_costo'];
                $subtotalDetalle = round($precioUnitario * $cantidad, 2);
                $subtotal += $subtotalDetalle;

                $detalles[] = [
                    'id_producto' => $idProducto,
                    'titulo_producto' => $producto['titulo'],
                    'unidad_medida' => strtoupper($producto['unidad_medida']),
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precioUnitario,
                    'precio_costo' => $precioCosto,
                    'subtotal' => $subtotalDetalle,
                    'stock_actual' => $stockActual,
                    'tiene_inventario' => !empty($producto['id_inventario'])
                ];
            }

            if (empty($detalles)) {
                throw new Exception('El carrito está vacío.');
            }

            $subtotal = round($subtotal, 2);
            $total = round($subtotal + $costoEnvio, 2);

            // Generar código de pedido único
            $codigoPedido = 'PED-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

            $nombreMetodo = strtolower(trim($metodoPago['nombre']));
            $esEfectivo = (strpos($nombreMetodo, 'efectivo') !== false || strpos($nombreMetodo, 'recibir') !== false);
            // RONDA 16 (QA-109): Yape siempre queda "Por Verificar" (la
            // aprobacion manual es por el codigo de la app), aunque su fila
            // no tenga requiere_comprobante=1: nunca va a pasarela.
            $esYape = (strpos($nombreMetodo, 'yape') !== false);
            $requiereVerificacion = !empty($metodoPago['requiere_comprobante']) || $esYape;
            $esPasarela = !$esEfectivo && !$requiereVerificacion && !empty($metodoPago['activo']);

            // RONDA 22 (QA-130): TODOS los pedidos nacen "Pendiente": el
            // cajero o el administrador tiene que ACEPTARLOS antes de que
            // pasen a "En Preparacion" (antes el efectivo iba directo a
            // preparacion y el Yape quedaba "Por Verificar"). El estado del
            // PAGO sigue distinto por metodo: ahi se sabe si falta verificar
            // el codigo Yape, si falta que MercadoPago confirme la tarjeta o
            // si se paga en efectivo al recibir. La aprobacion directa
            // (auto-aprobado sin verificacion) esta eliminada: ningun pedido
            // nace pagado sin cobro real. El stock se descuenta AL CREAR el
            // pedido (RONDA 30, QA-165) y al cancelar se restaura
            // (updateEstadoPedido). El comentario anterior decia lo
            // contrario y estaba obsoleto (corregido en RONDA 82).
            $estadoPedido = 'Pendiente';
            if ($requiereVerificacion) {
                $estadoPago = 'pendiente_verificacion';
                $pasarelaId = null;
                $pasarelaStatus = null;
                $pasarelaPaymentId = null;
                $pasarelaPaymentType = null;
            } elseif ($esPasarela) {
                $estadoPago = 'pendiente_pasarela';
                $pasarelaId = 'mercadopago';
                $pasarelaStatus = 'pending';
                $pasarelaPaymentId = null;
                $pasarelaPaymentType = null;
            } else {
                $estadoPago = ($tipoEntrega === 'delivery') ? 'pendiente' : 'pagado';
                $pasarelaId = null;
                $pasarelaStatus = null;
                $pasarelaPaymentId = null;
                $pasarelaPaymentType = null;
            }

            $tipoEntregaBD = ($tipoEntrega === 'delivery') ? 'delivery' : 'tienda';

            // Datos de entrega
            $direccionTexto = 'Recojo en tienda';
            $nombreDestinatario = 'Cliente';
            $celularContacto = '999999999';
            $referenciaEnvio = $observacion;

            if ($tipoEntrega === 'delivery' && $idDireccion) {
                // RONDA 25 (QA-141): el nombre del distrito viene del JOIN.
                $stmtD = $this->conn->prepare("SELECT d.*, COALESCE(dd.nombre, '') AS distrito FROM direccion d LEFT JOIN distrito_delivery dd ON dd.id_distrito = d.id_distrito WHERE d.id_direccion = :id LIMIT 1");
                $stmtD->execute([':id' => $idDireccion]);
                $dir = $stmtD->fetch(PDO::FETCH_ASSOC);
                if ($dir) {
                    // RONDA 28 (QA-159): "Lote Lote 13": el campo ya trae
                    // "Lote 13" y se le anteponia otro "Lote ". Solo se
                    // antepone si el valor no empieza por Lote/Manzana.
                    $loteTxt = '';
                    if (!empty($dir['lote_manzana'])) {
                        $loteTxt = preg_match('/^(lote|manzana|mz\.?|mzn\.?)\b/i', trim($dir['lote_manzana'])) ? trim($dir['lote_manzana']) : 'Lote ' . trim($dir['lote_manzana']);
                    }
                    $partes = array_filter([$dir['calle'], !empty($dir['numero']) ? '#' . $dir['numero'] : '', $loteTxt, $dir['distrito'], 'Chiclayo']);
                    $direccionTexto = implode(', ', $partes);
                    $referenciaEnvio = !empty($dir['referencia']) ? $dir['referencia'] : $observacion;
                    // RONDA 25 (QA-140): sin telefono_contacto (columna
                    // eliminada: ningun formulario lo escribe, siempre era
                    // NULL; el celular sale del telefono del usuario).
                }

                $stmtU = $this->conn->prepare("SELECT nombre, apellido, telefono FROM usuario WHERE id_usuario = :id LIMIT 1");
                $stmtU->execute([':id' => $idUsuario]);
                $usr = $stmtU->fetch(PDO::FETCH_ASSOC);
                if ($usr) {
                    $nombreDestinatario = trim(($usr['nombre'] ?? '') . ' ' . ($usr['apellido'] ?? ''));
                    if (!empty($usr['telefono']) && $celularContacto === '999999999') {
                        $celularContacto = $usr['telefono'];
                    }
                }
            }

            $sqlPedido = "INSERT INTO pedido (
                            codigo_pedido,
                            id_usuario,
                            id_metodo,
                            id_direccion,
                            canal,
                            tipo_entrega,
                            horario_entrega,
                            fecha_programada,
                            subtotal,
                            costo_envio,
                            total,
                            estado,
                            pasarela_id,
                            pasarela_status,
                            pasarela_payment_id,
                            pasarela_payment_type,
                            direccion_envio,
                            observacion,
                            fecha
                        ) VALUES (
                            :codigo_pedido,
                            :id_usuario,
                            :id_metodo,
                            :id_direccion,
                            'WEB',
                            :tipo_entrega,
                            :horario_entrega,
                            :fecha_programada,
                            :subtotal,
                            :costo_envio,
                            :total,
                            :estado,
                            :pasarela_id,
                            :pasarela_status,
                            :pasarela_payment_id,
                            :pasarela_payment_type,
                            :direccion_envio,
                            :observacion,
                            NOW()
                        )";

            $stmtPedido = $this->conn->prepare($sqlPedido);
            $stmtPedido->bindValue(':codigo_pedido', $codigoPedido);
            $stmtPedido->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmtPedido->bindValue(':id_metodo', $idMetodo, PDO::PARAM_INT);

            if ($idDireccion === null) {
                $stmtPedido->bindValue(':id_direccion', null, PDO::PARAM_NULL);
            } else {
                $stmtPedido->bindValue(':id_direccion', $idDireccion, PDO::PARAM_INT);
            }

            $stmtPedido->bindValue(':tipo_entrega', $tipoEntregaBD);
            $stmtPedido->bindValue(':horario_entrega', $horarioEntrega);
            $stmtPedido->bindValue(':fecha_programada', $fechaProgramada);
            $stmtPedido->bindValue(':subtotal', $subtotal);
            $stmtPedido->bindValue(':costo_envio', $costoEnvio);
            $stmtPedido->bindValue(':total', $total);
            $stmtPedido->bindValue(':estado', $estadoPedido);
            $stmtPedido->bindValue(':pasarela_id', $pasarelaId);
            $stmtPedido->bindValue(':pasarela_status', $pasarelaStatus);
            $stmtPedido->bindValue(':pasarela_payment_id', $pasarelaPaymentId);
            $stmtPedido->bindValue(':pasarela_payment_type', $pasarelaPaymentType);
            $stmtPedido->bindValue(':direccion_envio', $direccionTexto);
            $stmtPedido->bindValue(':observacion', $observacion);
            $stmtPedido->execute();

            $idPedido = (int) $this->conn->lastInsertId();

            $sqlDetalle = "INSERT INTO detalle_pedido (
                            id_pedido,
                            id_producto,
                            titulo_producto,
                            unidad_medida,
                            cantidad,
                            precio_unitario,
                            costo_unitario,
                            subtotal
                        ) VALUES (
                            :id_pedido,
                            :id_producto,
                            :titulo_producto,
                            :unidad_medida,
                            :cantidad,
                            :precio_unitario,
                            :costo_unitario,
                            :subtotal
                        )";

            $stmtDetalle = $this->conn->prepare($sqlDetalle);

            foreach ($detalles as $detalle) {
                $stmtDetalle->execute([
                    ':id_pedido' => $idPedido,
                    ':id_producto' => $detalle['id_producto'],
                    ':titulo_producto' => $detalle['titulo_producto'],
                    ':unidad_medida' => $detalle['unidad_medida'],
                    ':cantidad' => $detalle['cantidad'],
                    ':precio_unitario' => $detalle['precio_unitario'],
                    ':costo_unitario' => $detalle['precio_costo'],
                    ':subtotal' => $detalle['subtotal']
                ]);
            }

            // RONDA 30 (QA-165): el stock se descuenta AL CREAR el pedido
            // (regla del usuario: un pedido registrado ya es una venta).
            // Es el mismo descuento atomico de la aceptacion (QA-131), pero
            // en el registro: si falta stock aqui, la transaccion se revierte
            // y el pedido no se crea. La aceptacion y la aprobacion Yape ya
            // NO descuentan (evitar doble descuento).
            $resDesc = $this->descontarStockAceptacion($idPedido, ['id_usuario' => $idUsuario, 'codigo_pedido' => $codigoPedido], 'Pedido creado #' . $codigoPedido);
            if (empty($resDesc['ok'])) {
                throw new Exception($resDesc['mensaje'] ?? 'No se pudo descontar el stock.');
            }

            // QA-03: pago con comprobante (Yape): siempre queda Pendiente
            // hasta la aprobacion manual; fecha_verificacion NULL.
            if (!empty($datosVoucher['celular']) || !empty($datosVoucher['codigo'])) {
                // RONDA 25 (QA-137): sin captura_voucher (columna
                // eliminada: ningun metodo activo sube comprobante).
                $sqlPV = "INSERT INTO pago_verificacion (
                            id_pedido, id_metodo, codigo_operacion, celular_remitente, titular_origen, monto_reportado, estado_verificacion, fecha_envio, fecha_verificacion
                          ) VALUES (
                            :id_pedido, :id_metodo, :cod, :cel, :tit, :monto, :estado_v, NOW(), NULL
                          )";
                $stmtPV = $this->conn->prepare($sqlPV);
                $stmtPV->execute([
                    ':id_pedido' => $idPedido,
                    ':id_metodo' => $idMetodo,
                    ':cod' => $datosVoucher['codigo'] ?? 'S/C',
                    ':cel' => $datosVoucher['celular'] ?? '',
                    ':tit' => $datosVoucher['titular'] ?? 'Cliente Web',
                    ':monto' => $total,
                    ':estado_v' => 'Pendiente'
                ]);
            }

            // RONDA 82 (auditoria): el comentario anterior (QA-10) estaba
            // obsoleto: decia que el stock NO se descuenta al crear el
            // pedido y que solo se descontaba al confirmarse el cobro.
            // Desde la RONDA 30 (QA-165) el stock se descuenta AL CREAR el
            // pedido (linea de arriba: descontarStockAceptacion) y al
            // cancelar se restaura (updateEstadoPedido).

            // Si es Delivery: Registrar en la cola de logística y envíos
            if ($tipoEntrega === 'delivery') {
                $sqlEnvio = "INSERT INTO envio_delivery (
                                id_pedido, nombre_destinatario, celular_contacto, direccion_destino, referencia, costo_delivery, estado_delivery, notas_entrega
                             ) VALUES (
                                :id_pedido, :nombre_destinatario, :celular_contacto, :direccion_destino, :referencia, :costo_delivery, 'Pendiente', :notas_entrega
                             )";
                $stmtEnvio = $this->conn->prepare($sqlEnvio);
                $stmtEnvio->execute([
                    ':id_pedido' => $idPedido,
                    ':nombre_destinatario' => $nombreDestinatario,
                    ':celular_contacto' => $celularContacto,
                    ':direccion_destino' => $direccionTexto,
                    ':referencia' => $referenciaEnvio,
                    ':costo_delivery' => $costoEnvio,
                    ':notas_entrega' => 'Horario: ' . $horarioEntrega . ($fechaProgramada ? ' | Programado: ' . $fechaProgramada : '')
                ]);
            }

            // Comprobante de venta
            $numeroComprobante = 'B001-' . str_pad((string) $idPedido, 8, '0', STR_PAD_LEFT);
            require_once __DIR__ . '/../Core/IgvHelper.php';
            $stmtDetIgv = $this->conn->prepare("SELECT subtotal, codigo_afectacion_igv, porcentaje_igv FROM detalle_pedido WHERE id_pedido = :id_ped");
            $stmtDetIgv->execute([':id_ped' => $idPedido]);
            $desgloseVenta = IgvHelper::calcularDesglose($stmtDetIgv->fetchAll(PDO::FETCH_ASSOC));
            $igvVenta = $desgloseVenta['igv'];

            $sqlVenta = "INSERT INTO venta (
                            id_pedido,
                            id_usuario,
                            subtotal,
                            costo_envio,
                            igv,
                            descuento,
                            total,
                            tipo_comprobante,
                            numero_comprobante,
                            estado_pago,
                            fecha
                        ) VALUES (
                            :id_pedido,
                            :id_usuario,
                            :subtotal,
                            :costo_envio,
                            :igv,
                            0.00,
                            :total,
                            'boleta',
                            :numero_comprobante,
                            :estado_pago,
                            NOW()
                        )";

            $stmtVenta = $this->conn->prepare($sqlVenta);
            $stmtVenta->execute([
                ':id_pedido' => $idPedido,
                ':id_usuario' => $idUsuario,
                ':subtotal' => $subtotal,
                ':costo_envio' => $costoEnvio,
                ':igv' => $igvVenta,
                ':total' => $total,
                ':numero_comprobante' => $numeroComprobante,
                ':estado_pago' => $estadoPago
            ]);

            $idVenta = (int) $this->conn->lastInsertId();

            // RONDA 86: registrar el estado inicial 'Pendiente' en el
            // historial (seguimiento). Es la primera entrada de la linea
            // de tiempo del pedido.
            PedidoHistorial::registrar($this->conn, (int)$idPedido, null, 'Pendiente');

            $this->conn->commit();
            // RONDA 46 (QA-202): el pedido nuevo cambia el dashboard y el stock.
            Cache::invalidarPedido();

            return [
                'success' => true,
                'id_pedido' => $idPedido,
                'codigo_pedido' => $codigoPedido,
                'id_venta' => $idVenta,
                'subtotal' => $subtotal,
                'costo_envio' => $costoEnvio,
                'total' => $total,
                'estado' => $estadoPedido,
                'estado_pago' => $estadoPago,
                'numero_comprobante' => $numeroComprobante,
                'es_pasarela' => $esPasarela
            ];
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            // QA-32: el detalle de BD (nombres de tabla, SQL) no llega al
            // usuario; queda solo en el log del servidor.
            error_log('crearPedido error BD usuario ' . $idUsuario . ': ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'No se pudo crear el pedido. Inténtalo de nuevo.'
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function getPedidoConfirmado($idPedido, $idUsuario){
        $sql = "SELECT
                    p.*,
                    mp.nombre AS metodo_pago,
                    v.numero_comprobante,

                    COALESCE(dd.nombre, '') AS distrito,
                    d.calle,
                    d.referencia,

                    u.nombre,
                    u.apellido,
                    u.correo,
                    u.telefono

                FROM pedido p

                INNER JOIN usuario u
                    ON u.id_usuario = p.id_usuario

                LEFT JOIN metodo_pago mp
                    ON mp.id_metodo = p.id_metodo

                LEFT JOIN direccion d
                    ON d.id_direccion = p.id_direccion

                LEFT JOIN distrito_delivery dd
                    ON dd.id_distrito = d.id_distrito

                LEFT JOIN venta v
                    ON v.id_pedido = p.id_pedido

                WHERE
                    p.id_pedido = :id_pedido
                AND
                    p.id_usuario = :id_usuario

                LIMIT 1";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(
            ':id_pedido',
            $idPedido,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':id_usuario',
            $idUsuario,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllPedidosAdmin(): array
    {
        $sql = "SELECT
                    p.id_pedido,
                    p.canal,
                    p.total,
                    p.estado,
                    p.tipo_entrega,
                    p.fecha,
                    p.observacion,
                    mp.nombre AS metodo_pago,
                    u.nombre  AS usuario_nombre,
                    u.apellido AS usuario_apellido,
                    u.correo  AS usuario_correo
                FROM pedido p
                LEFT JOIN metodo_pago mp ON mp.id_metodo = p.id_metodo
                LEFT JOIN usuario u      ON u.id_usuario = p.id_usuario
                ORDER BY p.fecha DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDetallePedidoAdmin($idPedido): array
    {
        $sql = "SELECT dp.*, pr.titulo, pr.imagen, pr.unidad_medida
                FROM detalle_pedido dp
                INNER JOIN producto pr ON pr.id_producto = dp.id_producto
                WHERE dp.id_pedido = :id_pedido
                ORDER BY dp.id_detalle ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPedidoByIdAdmin($idPedido)
    {
        // RONDA 86: el envio y el repartidor asignado (para el detalle /
        // boleta: "Repartidor" y "Delivery"). costo_envio ya viene en p.*.
        $sql = "SELECT p.*, mp.nombre AS metodo_pago,
                    COALESCE(dd.nombre, '') AS distrito, d.calle, d.referencia,
                    u.nombre AS usuario_nombre, u.apellido AS usuario_apellido, u.correo AS usuario_correo,
                    ed.id_envio, ed.id_repartidor, ed.estado_delivery, ed.costo_delivery AS envio_costo_delivery,
                    ed.fecha_asignacion, ed.fecha_entrega,
                    ur.nombre AS repartidor_nombre, ur.apellido AS repartidor_apellido
                FROM pedido p
                LEFT JOIN metodo_pago mp ON mp.id_metodo = p.id_metodo
                LEFT JOIN direccion d    ON d.id_direccion = p.id_direccion
                LEFT JOIN distrito_delivery dd ON dd.id_distrito = d.id_distrito
                LEFT JOIN usuario u      ON u.id_usuario = p.id_usuario
                LEFT JOIN envio_delivery ed ON ed.id_pedido = p.id_pedido
                LEFT JOIN usuario ur     ON ur.id_usuario = ed.id_repartidor
                WHERE p.id_pedido = :id_pedido LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * RONDA 86: devuelve el historial de cambios de estado de un pedido,
     * ya filtrado segun quien lo mira (ver Core/PedidoHistorial.php).
     * Toma: el id del pedido y el rol de quien lo mira.
     * Devuelve: un arreglo de filas (estado_anterior, estado_nuevo,
     * fecha_cambio, id_usuario, rol_usuario, motivo), de la mas vieja
     * a la mas nueva. Repartidor: solo En Ruta, Entregado y Cancelado.
     */
    public function getHistorialEstados($idPedido, $rolViewer): array
    {
        return PedidoHistorial::listar($this->conn, (int)$idPedido, (string)$rolViewer);
    }

    /**
     * RONDA 22 (QA-130/QA-131): cambia el estado de un pedido.
     * Devuelve ['ok' => bool, 'mensaje' => string].
     * - Aceptar (Pendiente -> En Preparacion) descuenta el stock de forma
     *   atomica (decremento con guarda stock >= cantidad en producto e
     *   inventario, con Kardex SALIDA): si falta stock, la transicion
     *   falla y el pedido sigue Pendiente. Asi dos compras a la vez (web
     *   contra web, o web contra caja/POS) no venden mas de lo que hay:
     *   solo una consigue el stock y la otra recibe "Stock insuficiente".
     * - Al cancelar desde un estado con stock ya descontado, lo devuelve.
     */
    public function updateEstadoPedido($idPedido, $nuevoEstado): array
    {
        $map = [
            'pendiente'         => 'Pendiente',
            'en preparacion'    => 'En Preparacion',
            'preparacion'       => 'En Preparacion',
            'en camino'         => 'En Camino',
            'camino'            => 'En Camino',
            'listo para recojo' => 'Listo para Recojo',
            'listo recojo'      => 'Listo para Recojo',
            // QA-205: 'Listo para Envio' (delivery, R42) — antes no estaba y el
            // cajero no podia marcar un pedido como listo para envio.
            'listo para envio'  => 'Listo para Envio',
            'listo envio'       => 'Listo para Envio',
            'entregado'         => 'Entregado',
            'cancelado'         => 'Cancelado'
        ];

        $key = strtolower(trim(str_replace(['_', '-'], ' ', $nuevoEstado)));
        $estadoFinal = $map[$key] ?? null;
        if (!$estadoFinal) {
            foreach ($map as $val) {
                if (strcasecmp($val, $nuevoEstado) === 0) {
                    $estadoFinal = $val;
                    break;
                }
            }
        }

        if (!$estadoFinal) {
            return ['ok' => false, 'mensaje' => 'Estado no válido.'];
        }

        try {
            $this->conn->beginTransaction();

            // QA-11: leer el estado actual antes de cambiarlo (bloqueado):
            // al pasar a Cancelado desde un estado con stock ya descontado
            // hay que devolver el stock.
            $stmtActual = $this->conn->prepare("SELECT estado, codigo_pedido, id_usuario FROM pedido WHERE id_pedido = :id_pedido FOR UPDATE");
            $stmtActual->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
            $stmtActual->execute();
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);
            if (!$actual) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'Pedido no encontrado.'];
            }
            $estadoAnterior = $actual['estado'];

            // RONDA 30 (QA-165): la aceptacion ya NO descuenta el stock: se
            // desconto al crear el pedido (QA-165). Solo cambia el estado.

            $sql = "UPDATE pedido
                    SET leido_cliente = CASE
                            WHEN LOWER(estado) <> LOWER(:estado_comparar) THEN 0
                            ELSE leido_cliente
                        END,
                        estado = :estado
                    WHERE id_pedido = :id_pedido";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':estado_comparar', $estadoFinal, PDO::PARAM_STR);
            $stmt->bindValue(':estado', $estadoFinal, PDO::PARAM_STR);
            $stmt->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
            $ok = $stmt->execute();
            if (!$ok) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'No se pudo actualizar el estado.'];
            }

            // RONDA 86: registrar el cambio de estado en el historial
            // (seguimiento). Queda dentro de la misma transaccion, asi se
            // guarda o se revierte junto con el cambio. Si el estado no
            // cambio, registrar() no guarda nada.
            PedidoHistorial::registrar($this->conn, (int)$idPedido, $estadoAnterior, $estadoFinal);

            // RONDA 30 (QA-165): al cancelar se restaura el stock tambien
            // desde Pendiente, porque el stock se desconto al crear el pedido
            // (antes Pendiente no descontaba y no se restauraba).
            // QA-205: 'Listo para Envio' tambien tenia el stock descontado (QA-165), asi que al cancelar desde ahi se restaura.
            if ($estadoFinal === 'Cancelado' && in_array($estadoAnterior, ['Pendiente', 'En Preparacion', 'Listo para Envio', 'En Camino', 'Listo para Recojo', 'Entregado'], true)) {
                if (!$this->restaurarStock((int)$idPedido, 'Pedido cancelado desde ' . $estadoAnterior)) {
                    error_log('updateEstadoPedido: no se pudo restaurar el stock del pedido ' . $idPedido . ' cancelado desde ' . $estadoAnterior . '.');
                }
            }

            // RONDA 82 (auditoria): pedido y envio se sincronizan AQUI, en la
            // misma transaccion. Antes la sincronizacion vivia solo en los
            // controladores (controllersPedido y controlador_punto_venta) y
            // cualquier llamada directa a este metodo dejaba pedido y envio
            // desincronizados. Ademas se pasa $estadoFinal (normalizado) y
            // no el texto crudo, que el switch de sincronizar no reconocia.
            // Si el pedido no es delivery, el UPDATE no toca ninguna fila.
            require_once __DIR__ . '/deliveryModel.php';
            (new DeliveryModel($this->conn))->sincronizarEstadoPorPedido((int)$idPedido, $estadoFinal);

            $this->conn->commit();
            // RONDA 46 (QA-202): el cambio de estado cambia el dashboard y (al cancelar) el stock.
            Cache::invalidarPedido();
            return ['ok' => true, 'mensaje' => 'Estado actualizado correctamente.'];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('updateEstadoPedido fallo pedido ' . $idPedido . ': ' . $e->getMessage());
            if (strpos($e->getMessage(), 'Stock insuficiente') === 0) {
                return ['ok' => false, 'mensaje' => $e->getMessage()];
            }
            return ['ok' => false, 'mensaje' => 'No se pudo actualizar el estado.'];
        }
    }

    /**
     * RONDA 22 (QA-131): descuenta el stock al aceptar un pedido
     * (Pendiente -> En Preparacion). Corre DENTRO de la transaccion del
     * llamador (el pedido ya esta bloqueado FOR UPDATE). Decremento
     * atomico con guarda (stock >= cantidad) en producto e inventario,
     * con Kardex SALIDA por item. Si falta stock en un producto, lanza
     * excepcion y el llamador revierte todo (el pedido sigue Pendiente).
     * Devuelve ['ok' => true] si desconto todo.
     */
    private function descontarStockAceptacion(int $idPedido, array $pedido, string $motivo = ''): array
    {
        require_once __DIR__ . '/kardexModel.php';
        $kardex = new KardexModel($this->conn);
        // RONDA 30 (QA-165): el motivo distingue el descuento al crear el
        // pedido ("Pedido creado #...") del de la aceptacion (antes, Ronda 22).
        if ($motivo === '') {
            $motivo = 'Pedido aceptado #' . ($pedido['codigo_pedido'] ?? $idPedido);
        }

        $sqlDet = "SELECT dp.*, p.stock, p.titulo, COALESCE(p.precio_costo, 0.00) AS precio_costo, i.id_inventario, COALESCE(i.stock_actual, p.stock) AS stock_actual
                   FROM detalle_pedido dp
                   JOIN producto p ON dp.id_producto = p.id_producto
                   LEFT JOIN inventario i ON i.id_producto = p.id_producto
                   WHERE dp.id_pedido = :id
                   ORDER BY dp.id_producto FOR UPDATE";
        $stmtDet = $this->conn->prepare($sqlDet);
        $stmtDet->execute([':id' => $idPedido]);
        $detalles = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

        // RONDA 29 (QA-162): el parametro :cantidad estaba dos veces en
        // cada sentencia (restar y guarda) y con prepares nativos PDO
        // rechaza el parametro repetido (HY093). Por eso aceptar un pedido
        // fallaba con "No se pudo actualizar el estado" y el stock nunca
        // bajaba. Se usan dos nombres distintos, como el POS.
        $sqlInv = "UPDATE inventario i JOIN producto p ON i.id_producto = p.id_producto SET i.stock_actual = p.stock WHERE i.id_producto = :id_producto";
        $stmtInv = $this->conn->prepare($sqlInv);

        $sqlProd = "UPDATE producto SET stock = stock - :cantidad WHERE id_producto = :id_producto AND stock >= :cantidad_min";
        $stmtProd = $this->conn->prepare($sqlProd);

        foreach ($detalles as $det) {
            $cant = (float)$det['cantidad'];
            $nombre = trim((string)($det['titulo'] ?? ''));
            if ($nombre === '') $nombre = 'Producto #' . (int)$det['id_producto'];
            $stockActual = (float)$det['stock_actual'];

            $stmtProd->execute([':cantidad' => $cant, ':cantidad_min' => $cant, ':id_producto' => $det['id_producto']]);
            if ($stmtProd->rowCount() === 0) {
                throw new Exception('Stock insuficiente para "' . $nombre . '". Disponible: ' . $stockActual . '.');
            }
            if (!empty($det['id_inventario'])) {
                $stmtInv->execute([':id_producto' => $det['id_producto']]);
            }

            $stockAnt = (float)$det['stock_actual'];
            $stockNuevo = max(0, $stockAnt - $cant);

            $kardex->registrarMovimiento(
                $det['id_producto'],
                $pedido['id_usuario'],
                'SALIDA',
                $motivo,
                $cant,
                (float)$det['precio_costo'],
                (float)$det['precio_unitario'],
                $stockAnt,
                $stockNuevo,
                $idPedido,
                'pedido'
            );
        }

        return ['ok' => true, 'mensaje' => ''];
    }

    public function getPedidoByCodigo(string $codigoPedido)
    {
        $sql = "SELECT p.*, mp.nombre AS metodo_pago, u.nombre, u.apellido, u.correo, u.telefono
                FROM pedido p
                INNER JOIN usuario u ON u.id_usuario = p.id_usuario
                LEFT JOIN metodo_pago mp ON mp.id_metodo = p.id_metodo
                WHERE p.codigo_pedido = :codigo LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':codigo' => $codigoPedido]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getPedidoByPreferenceId(string $preferenceId)
    {
        $sql = "SELECT p.*, mp.nombre AS metodo_pago, u.nombre, u.apellido, u.correo, u.telefono
                FROM pedido p
                INNER JOIN usuario u ON u.id_usuario = p.id_usuario
                LEFT JOIN metodo_pago mp ON mp.id_metodo = p.id_metodo
                WHERE p.pasarela_preference_id = :pref LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':pref' => $preferenceId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function actualizarPreferenciaPasarela(int $idPedido, string $preferenceId): bool
    {
        $sql = "UPDATE pedido SET pasarela_preference_id = :pref WHERE id_pedido = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':pref' => $preferenceId, ':id' => $idPedido]);
    }

    public function confirmarPagoPasarela(int $idPedido, string $paymentId, string $status = 'approved', string $paymentType = 'credit_card'): bool
    {
        try {
            $this->conn->beginTransaction();

            $stmtP = $this->conn->prepare("SELECT * FROM pedido WHERE id_pedido = :id FOR UPDATE");
            $stmtP->execute([':id' => $idPedido]);
            $pedido = $stmtP->fetch(PDO::FETCH_ASSOC);

            if (!$pedido) {
                $this->conn->rollBack();
                return false;
            }

            // QA-10: si ya fue aprobado, retornar true sin duplicar nada
            // (webhook/retorno duplicado). La guarda es solo
            // pasarela_status: el estado puede haber avanzado a En
            // Preparacion o En Camino (la aceptacion descuenta el stock,
            // no esta funcion: RONDA 22, QA-130/QA-131).
            if (($pedido['pasarela_status'] ?? null) === 'approved') {
                $this->conn->commit();
                return true;
            }

            // QA-10: 'pending'/'in_process' NO es un cobro: solo se registra
            // el estado de la pasarela. No se cambia el estado del pedido,
            // no se marca pagado en venta y NO se descuenta stock.
            if ($status === 'pending' || $status === 'in_process') {
                $stmtPend = $this->conn->prepare("UPDATE pedido SET pasarela_id = 'mercadopago', pasarela_payment_id = :payment_id, pasarela_status = :status, pasarela_payment_type = :payment_type WHERE id_pedido = :id");
                $stmtPend->execute([
                    ':payment_id'   => $paymentId,
                    ':status'       => $status,
                    ':payment_type' => $paymentType,
                    ':id'           => $idPedido
                ]);
                $this->conn->commit();
                return true;
            }

            // Cualquier otro estado que no sea 'approved' (rejected,
            // cancelled, refunded...) tampoco confirma el cobro.
            if ($status !== 'approved') {
                $stmtOtro = $this->conn->prepare("UPDATE pedido SET pasarela_id = 'mercadopago', pasarela_payment_id = :payment_id, pasarela_status = :status, pasarela_payment_type = :payment_type WHERE id_pedido = :id");
                $stmtOtro->execute([
                    ':payment_id'   => $paymentId,
                    ':status'       => $status,
                    ':payment_type' => $paymentType,
                    ':id'           => $idPedido
                ]);
                $this->conn->commit();
                return false;
            }

            // RONDA 22 (QA-130): MercadoPago confirmo el cobro, pero el
            // pedido NO pasa a preparacion: queda "Pendiente" hasta que el
            // cajero o el administrador lo acepte (ahi se descuenta el
            // stock, QA-131). Antes se ponia "En Preparacion" y se
            // descontaba el stock aqui mismo.
            // 1. Actualizar estado del pedido (queda Pendiente) y de la pasarela
            $sqlUpd = "UPDATE pedido SET 
                        estado = 'Pendiente',
                        leido_cliente = 0,
                        pasarela_id = 'mercadopago',
                        pasarela_payment_id = :payment_id,
                        pasarela_status = :status,
                        pasarela_payment_type = :payment_type
                       WHERE id_pedido = :id";
            $stmtUpd = $this->conn->prepare($sqlUpd);
            $stmtUpd->execute([
                ':payment_id'   => $paymentId,
                ':status'       => $status,
                ':payment_type' => $paymentType,
                ':id'           => $idPedido
            ]);

            // 2. Actualizar estado de pago en venta
            $this->conn->prepare("UPDATE venta SET estado_pago = 'pagado' WHERE id_pedido = :id")
                       ->execute([':id' => $idPedido]);

            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Error confirmando pago pasarela: " . $e->getMessage());
            return false;
        }
    }

    public function cancelarPedidoPasarela(int $idPedido, string $status = 'rejected'): bool
    {
        try {
            $this->conn->beginTransaction();

            $stmtP = $this->conn->prepare("SELECT pasarela_status, estado FROM pedido WHERE id_pedido = :id FOR UPDATE");
            $stmtP->execute([':id' => $idPedido]);
            $pedido = $stmtP->fetch(PDO::FETCH_ASSOC);
            if (!$pedido) {
                $this->conn->rollBack();
                return false;
            }
            // RONDA 30 (QA-165): el stock se desconto al crear el pedido,
            // asi que al cancelar se restaura desde cualquier estado (tambien
            // Pendiente, aunque el pago nunca se haya aprobado). Antes solo se
            // restauraba si el cobro se aprobo y el pedido fue aceptado.
            $teniaStock = in_array($pedido['estado'] ?? '', ['Pendiente', 'En Preparacion', 'En Camino', 'Listo para Recojo', 'Entregado'], true);

            $sql = "UPDATE pedido SET estado = 'Cancelado', leido_cliente = 0, pasarela_status = :status WHERE id_pedido = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':status' => $status, ':id' => $idPedido]);

            if ($teniaStock) {
                // restaurarStock participa en esta transaccion (inTransaction).
                $this->restaurarStock($idPedido, 'Pedido pasarela cancelado');
            }

            $this->conn->commit();
            // RONDA 46 (QA-202): la cancelacion cambia el dashboard y el stock.
            Cache::invalidarPedido();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('cancelarPedidoPasarela fallo pedido ' . $idPedido . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * QA-02: busca un pedido por el id de pago de MercadoPago, para no
     * reutilizar un mismo payment_id en dos pedidos.
     */
    public function getPedidoByPaymentId(string $paymentId)
    {
        $sql = "SELECT p.*, mp.nombre AS metodo_pago, u.nombre, u.apellido, u.correo, u.telefono
                FROM pedido p
                INNER JOIN usuario u ON u.id_usuario = p.id_usuario
                LEFT JOIN metodo_pago mp ON mp.id_metodo = p.id_metodo
                WHERE p.pasarela_payment_id = :pid LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':pid' => $paymentId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * QA-11: devuelve al stock las cantidades de un pedido cuyo stock ya
     * estaba descontado (aprobacion de pasarela o de voucher). Registra
     * Kardex ENTRADA con la misma conexion. Si ya hay una transaccion
     * abierta (la del llamador), participa en ella en vez de crear una
     * propia; si no, crea la suya.
     */
    public function restaurarStock(int $idPedido, string $motivo = 'Devolución de stock'): bool
    {
        $externa = $this->conn->inTransaction();
        try {
            if (!$externa) {
                $this->conn->beginTransaction();
            }

            $sqlDet = "SELECT dp.*, COALESCE(p.precio_costo, 0.00) AS precio_costo, i.id_inventario, COALESCE(i.stock_actual, p.stock) AS stock_actual
                       FROM detalle_pedido dp
                       JOIN producto p ON dp.id_producto = p.id_producto
                       LEFT JOIN inventario i ON i.id_producto = p.id_producto
                       WHERE dp.id_pedido = :id";
            $stmtDet = $this->conn->prepare($sqlDet);
            $stmtDet->execute([':id' => $idPedido]);
            $detalles = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

            $stmtPedido = $this->conn->prepare("SELECT codigo_pedido, id_usuario FROM pedido WHERE id_pedido = :id");
            $stmtPedido->execute([':id' => $idPedido]);
            $pedido = $stmtPedido->fetch(PDO::FETCH_ASSOC);

            require_once __DIR__ . '/kardexModel.php';
            $kardex = new KardexModel($this->conn);

            $stmtInv = $this->conn->prepare("UPDATE inventario i JOIN producto p ON i.id_producto = p.id_producto SET i.stock_actual = p.stock WHERE i.id_producto = :id_producto");
            $stmtProd = $this->conn->prepare("UPDATE producto SET stock = stock + :cantidad WHERE id_producto = :id_producto");

            foreach ($detalles as $det) {
                $cant = (float)$det['cantidad'];
                $stmtProd->execute([':cantidad' => $cant, ':id_producto' => $det['id_producto']]);
                if (!empty($det['id_inventario'])) {
                    $stmtInv->execute([':id_producto' => $det['id_producto']]);
                }

                $stockAnt = (float)$det['stock_actual'];
                $kardex->registrarMovimiento(
                    $det['id_producto'],
                    (int)($pedido['id_usuario'] ?? 0),
                    'ENTRADA',
                    $motivo . ' #' . ($pedido['codigo_pedido'] ?? $idPedido),
                    $cant,
                    (float)$det['precio_costo'],
                    (float)$det['precio_unitario'],
                    $stockAnt,
                    $stockAnt + $cant,
                    $idPedido,
                    'pedido'
                );
            }

            if (!$externa) {
                $this->conn->commit();
            }
            return true;
        } catch (Throwable $e) {
            if (!$externa && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('restaurarStock fallo pedido ' . $idPedido . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Bandeja de pedidos ordenada FIFO con datos de pago, despacho y entrega.
     * Puede incluir los pedidos finalizados para la vista unificada de Cajero.
     */
    public function getPedidosBandeja(bool $incluirFinalizados = false): array
    {
        $filtroEstado = $incluirFinalizados ? '' : "WHERE p.estado NOT IN ('Entregado', 'Cancelado')";
        $orden = $incluirFinalizados
            ? "ORDER BY CASE
                    WHEN LOWER(p.estado) LIKE '%pend%' THEN 1
                    WHEN LOWER(p.estado) LIKE '%prep%' THEN 2
                    WHEN LOWER(p.estado) LIKE '%camin%' OR LOWER(p.estado) LIKE '%recoj%' THEN 3
                    WHEN LOWER(p.estado) LIKE '%cancel%' THEN 4
                    WHEN LOWER(p.estado) LIKE '%entreg%' THEN 5
                    ELSE 6
                END,
                CASE WHEN p.estado IN ('Entregado', 'Cancelado') THEN p.fecha END DESC,
                p.fecha ASC"
            : 'ORDER BY p.fecha ASC, p.id_pedido ASC';

        $sql = "SELECT
                    p.id_pedido,
                    p.codigo_pedido,
                    p.canal,
                    p.estado,
                    p.tipo_entrega,
                    p.direccion_envio,
                    p.observacion,
                    p.total,
                    p.fecha,
                    p.id_cajero,
                    COALESCE(mp.nombre, '—') AS metodo_pago,
                    p.cliente_nombre AS pedido_cliente_nombre,
                    u.nombre    AS cliente_nombre,
                    u.apellido  AS cliente_apellido,
                    u.correo    AS cliente_correo,
                    u.telefono  AS cliente_telefono,
                    ed.id_envio,
                    ed.id_repartidor,
                    ed.estado_delivery,
                    COALESCE(ed.cobrado_por_repartidor, 0) AS cobrado_por_repartidor,
                    rep.nombre  AS repartidor_nombre,
                    rep.apellido AS repartidor_apellido,
                    TIMESTAMPDIFF(MINUTE, p.fecha, NOW()) AS minutos_espera,
                    (SELECT pv.estado_verificacion
                        FROM pago_verificacion pv
                        WHERE pv.id_pedido = p.id_pedido
                        ORDER BY pv.id_verificacion DESC
                        LIMIT 1) AS pago_estado
                FROM pedido p
                LEFT JOIN metodo_pago mp       ON mp.id_metodo = p.id_metodo
                LEFT JOIN usuario u            ON u.id_usuario = p.id_usuario
                LEFT JOIN envio_delivery ed    ON ed.id_pedido = p.id_pedido
                LEFT JOIN usuario rep          ON rep.id_usuario = ed.id_repartidor
                {$filtroEstado}
                {$orden}";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}
