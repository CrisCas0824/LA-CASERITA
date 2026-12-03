<?php
/**
 * RONDA 86: historial de estados del pedido (seguimiento).
 *
 * Guarda CADA cambio de estado de un pedido con su fecha y hora, quien lo
 * hizo y su rol, en la tabla pedido_historial_estado (ver
 * database/MIGRACION_R86.sql). Es lo que alimenta el boton "Seguimiento"
 * (admin, cajero y repartidor) y la linea de tiempo del cliente.
 *
 * Toma: la conexion PDO (participa en la transaccion del llamador, asi el
 *   historial se guarda o se revierte junto con el cambio de estado),
 *   el id del pedido, el estado anterior y el nuevo (y el motivo, opcional).
 * Devuelve: true si se guardo, false si no hubo cambio o si la tabla aun
 *   no existe (la migracion no se aplico todavia: el cambio de estado
 *   NO se rompe por eso, solo queda sin registrar).
 */
class PedidoHistorial
{
    /**
     * Registra un cambio de estado.
     */
    public static function registrar(PDO $conn, int $idPedido, ?string $estadoAnterior, string $estadoNuevo, ?string $motivo = null): bool
    {
        // Sin cambio real no se registra nada (evita duplicados si se
        // guarda dos veces el mismo estado).
        if ($estadoAnterior !== null && strcasecmp(trim($estadoAnterior), trim($estadoNuevo)) === 0) {
            return false;
        }

        $idUsuario = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
        $rol = isset($_SESSION['usuario_rol']) ? (string)$_SESSION['usuario_rol'] : null;

        try {
            $stmt = $conn->prepare(
                "INSERT INTO pedido_historial_estado
                    (id_pedido, estado_anterior, estado_nuevo, fecha_cambio, id_usuario, rol_usuario, motivo)
                 VALUES (:id_pedido, :estado_anterior, :estado_nuevo, NOW(), :id_usuario, :rol, :motivo)"
            );
            $stmt->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
            $stmt->bindValue(':estado_anterior', $estadoAnterior, $estadoAnterior === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':estado_nuevo', $estadoNuevo, PDO::PARAM_STR);
            $stmt->bindValue(':id_usuario', $idUsuario, $idUsuario === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':rol', $rol, $rol === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':motivo', $motivo, $motivo === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            return $stmt->execute();
        } catch (Throwable $e) {
            // La tabla no existe todavia (migracion sin aplicar) o fallo el
            // registro: el cambio de estado sigue adelante, solo queda sin
            // historial. Se deja en el log para revisarlo.
            error_log('PedidoHistorial::registrar pedido ' . $idPedido . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Lista el historial de un pedido, ya filtrado segun quien lo mira.
     *
     * Toma: la conexion PDO, el id del pedido y el rol de quien lo mira.
     * Devuelve: un arreglo de filas (estado_anterior, estado_nuevo,
     *   fecha_cambio, id_usuario, rol_usuario, motivo), ordenadas de la
     *   mas vieja a la mas nueva.
     * - admin, cajero y cliente ven TODO el historial.
     * - repartidor ve SOLO cuando salio (En Ruta), cuando entrego
     *   (Entregado) y cuando se cancelo (Cancelado).
     * Si el pedido es viejo (sin historial registrado), se agregan dos
     * entradas de respaldo: "Pedido recibido" con la fecha de creacion
     * del pedido, y "Entregado" con la fecha de entrega del envio si
     * ya se entrego. Asi los pedidos viejos tambien muestran sus horas.
     */
    public static function listar(PDO $conn, int $idPedido, string $rolViewer): array
    {
        $esRepartidor = (strtolower(trim($rolViewer)) === 'repartidor');

        try {
            $sql = "SELECT estado_anterior, estado_nuevo, fecha_cambio, id_usuario, rol_usuario, motivo
                    FROM pedido_historial_estado
                    WHERE id_pedido = :id_pedido";
            if ($esRepartidor) {
                // 'En Camino' es el estado del PEDIDO cuando el envio esta
                // 'En Ruta' (el repartidor cambia el envio y se sincroniza
                // al pedido como En Camino). Sin el, la hora de salida no
                // le salia al repartidor.
                $sql .= " AND estado_nuevo IN ('En Ruta', 'En Camino', 'Entregado', 'Cancelado')";
            }
            $sql .= " ORDER BY fecha_cambio ASC, id_historial ASC";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
            $stmt->execute();
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            // Sin tabla no hay historial: se devuelven solo los respaldos.
            $filas = [];
        }

        // Respaldos para pedidos viejos (sin historial registrado).
        $tieneRecibido = false;
        $tieneEntregado = false;
        foreach ($filas as $f) {
            if (strcasecmp((string)($f['estado_nuevo'] ?? ''), 'Pendiente') === 0) $tieneRecibido = true;
            if (strcasecmp((string)($f['estado_nuevo'] ?? ''), 'Entregado') === 0) $tieneEntregado = true;
        }

        try {
            $stmt = $conn->prepare(
                "SELECT p.fecha AS fecha_pedido, ed.fecha_entrega AS fecha_entrega
                 FROM pedido p
                 LEFT JOIN envio_delivery ed ON ed.id_pedido = p.id_pedido
                 WHERE p.id_pedido = :id_pedido LIMIT 1"
            );
            $stmt->bindValue(':id_pedido', $idPedido, PDO::PARAM_INT);
            $stmt->execute();
            $base = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $base = [];
        }

        // "Pedido recibido" con la fecha de creacion (solo si no hay
        // entrada Pendiente y quien mira ve el historial completo, o si
        // es repartidor no se muestra: el repartidor solo ve salio,
        // entrego y cancelo).
        if (!$esRepartidor && !$tieneRecibido && !empty($base['fecha_pedido'])) {
            array_unshift($filas, [
                'estado_anterior' => null,
                'estado_nuevo' => 'Pendiente',
                'fecha_cambio' => $base['fecha_pedido'],
                'id_usuario' => null,
                'rol_usuario' => null,
                'motivo' => null,
            ]);
        }

        // "Entregado" con la fecha de entrega del envio (si ya se entrego
        // y no hay entrada Entregado). Para el repartidor tambien vale:
        // es una de las tres horas que si ve.
        if (!$tieneEntregado && !empty($base['fecha_entrega'])) {
            $filas[] = [
                'estado_anterior' => null,
                'estado_nuevo' => 'Entregado',
                'fecha_cambio' => $base['fecha_entrega'],
                'id_usuario' => null,
                'rol_usuario' => null,
                'motivo' => null,
            ];
        }

        return $filas;
    }
}
