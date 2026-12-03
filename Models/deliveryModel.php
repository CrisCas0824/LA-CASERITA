<?php
require_once __DIR__ . '/../Core/dataBase.php';
require_once __DIR__ . '/../Core/PedidoHistorial.php';

class DeliveryModel {
    private $conn;

    // RONDA 82 (auditoria): la conexion es opcional. Si se pasa una, se
    // usa esa (asi updateEstadoPedido puede sincronizar pedido y envio
    // dentro de la MISMA transaccion); si no, se crea una propia como
    // antes. Toma: una conexion PDO o null. Devuelve: nada.
    public function __construct($conn = null) {
        if ($conn instanceof PDO) {
            $this->conn = $conn;
        } else {
            $db = new DataBase();
            $this->conn = $db->getConnection();
        }
    }

    public function listarEnvios($filtroEstado = null, $idRepartidor = null, $soloDisponibles = false) {
        // RONDA 88: en recojo sin envio, el respaldo del destinatario era la
        // cuenta del pedido; en ventas POS esa cuenta es la del cajero
        // (Cajero 1) y salia como cliente. En POS el cliente es el nombre del
        // pedido (Público General); en web sigue siendo el titular.
        $sql = "SELECT 
                    p.id_pedido,
                    p.codigo_pedido,
                    p.total AS pedido_total,
                    COALESCE(mp.nombre, '') AS metodo_pago,
                    p.estado AS pedido_estado,
                    p.tipo_entrega,
                    CASE 
                        WHEN LOWER(p.tipo_entrega) = 'delivery' THEN 'delivery'
                        ELSE 'recojo'
                    END AS tipo_entrega_norm,
                    p.fecha AS pedido_fecha,
                    GREATEST(TIMESTAMPDIFF(MINUTE, p.fecha, NOW()), 0) AS minutos_espera,
                    p.horario_entrega,
                    p.observacion,
                    COALESCE(ed.id_envio, 0) AS id_envio,
                    COALESCE(NULLIF(ed.nombre_destinatario, ''),
                             CASE WHEN LOWER(p.canal) = 'pos' THEN NULLIF(p.cliente_nombre, '')
                                  ELSE NULLIF(TRIM(CONCAT(COALESCE(u.nombre,''), ' ', COALESCE(u.apellido,''))), '') END,
                             NULLIF(p.cliente_nombre, ''), 'Cliente') AS nombre_destinatario,
                    COALESCE(NULLIF(ed.celular_contacto, ''), NULLIF(u.telefono, ''), 'Sin cel.') AS celular_contacto,
                    COALESCE(
                        NULLIF(ed.direccion_destino, ''),
                        NULLIF(p.direccion_envio, ''),
                        CASE 
                            WHEN LOWER(p.tipo_entrega) = 'delivery' THEN 'Dirección de entrega no especificada'
                            ELSE 'Recojo en Tienda (Local Principal)'
                        END
                    ) AS direccion_destino,
                    COALESCE(ed.referencia, d.referencia, '') AS referencia,
                    COALESCE(ed.costo_delivery, p.costo_envio, 0.00) AS costo_delivery,
                    COALESCE(ed.estado_delivery, p.estado, 'Pendiente') AS estado_delivery,
                    ed.id_repartidor,
                    COALESCE(ed.cobrado_por_repartidor, 0) AS cobrado_por_repartidor,
                    COALESCE(ed.liquidado_en_caja, 0) AS liquidado_en_caja,
                    COALESCE(ed.notas_entrega, '') AS notas_entrega,
                    u.nombre AS cliente_nombre,
                    u.apellido AS cliente_apellido,
                    u.correo AS cliente_correo,
                    u.telefono AS cliente_telefono,
                    r.nombre AS repartidor_nombre,
                    r.apellido AS repartidor_apellido,
                    r.telefono AS repartidor_telefono
                FROM pedido p
                LEFT JOIN metodo_pago mp ON mp.id_metodo = p.id_metodo
                LEFT JOIN envio_delivery ed ON p.id_pedido = ed.id_pedido
                LEFT JOIN direccion d ON p.id_direccion = d.id_direccion
                LEFT JOIN usuario u ON p.id_usuario = u.id_usuario
                LEFT JOIN usuario r ON ed.id_repartidor = r.id_usuario
                WHERE (p.canal != 'POS' OR p.canal IS NULL OR ed.id_envio IS NOT NULL)";
        $params = [];
        // RONDA 87: 'todos' es el centinela de la vista ("Todos los Estados"),
        // no un estado real. La actualizacion automatica (QA-203) lo enviaba
        // como ?estado=todos y este filtro no coincidia con ningun envio, asi
        // que la tabla se vaciaba sola a los 30 s. Se trata como sin filtro.
        // Toma: el estado a filtrar o 'todos'. Devuelve: nada (solo filtra).
        if ($filtroEstado && $filtroEstado !== 'todos') {
            // RONDA 82 (auditoria): el marcador :est aparecia dos veces en la
            // misma sentencia y con prepares nativos PDO lo rechaza
            // (SQLSTATE[HY093]). Por eso el filtro "Todos los Estados" de
            // Logistica admin lanzaba excepcion. Ahora son dos marcadores
            // distintos con el mismo valor (mismo patron del QA-162).
            $sql .= " AND (ed.estado_delivery = :est1 OR (ed.estado_delivery IS NULL AND p.estado = :est2))";
            $params[':est1'] = $filtroEstado;
            $params[':est2'] = $filtroEstado;
        }
        if ($idRepartidor !== null) {
            $sql .= " AND ed.id_repartidor = :id_repartidor";
            $params[':id_repartidor'] = (int)$idRepartidor;
        }
        if ($soloDisponibles) {
            // RONDA 42 (QA-186): el repartidor solo ve pedidos LISTOS para envio
            // (antes veia los 'Pendiente'). Solo un pedido listo se puede tomar.
            $sql .= " AND ed.id_envio IS NOT NULL AND ed.id_repartidor IS NULL AND ed.estado_delivery = 'Listo para Envio' AND LOWER(p.tipo_entrega) = 'delivery'";
        }
        $sql .= " ORDER BY p.id_pedido DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // QA-206: solo usuarios con rol 'repartidor'. Antes incluia cajero y admin
    // y el desplegable "Asignar Repartidor" los mostraba (Admin, Cajero 1).
    public function listarRepartidores() {
        $sql = "SELECT id_usuario, nombre, apellido, telefono, correo 
                FROM usuario 
                WHERE rol = 'repartidor' AND activo = 1 
                ORDER BY nombre ASC";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerEnvioPorPedido($idPedido) {
        // RONDA 63: devuelve el envio (id_envio, id_repartidor, estado_delivery)
        // de un pedido, para asignar repartidor desde la bandeja del cajero.
        // Toma: id del pedido. Devuelve: fila del envio o null si no existe.
        $stmt = $this->conn->prepare("SELECT id_envio, id_repartidor, estado_delivery FROM envio_delivery WHERE id_pedido = :p LIMIT 1");
        $stmt->bindValue(':p', (int)$idPedido, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function asignarRepartidor($idEnvio, $idRepartidor) {
        // QA-43: validar antes del UPDATE que el usuario existe y su rol
        // es 'repartidor'. Sin esto, un cajero o un admin podia quedar
        // asignado como repartidor del envio.
        $stmtRol = $this->conn->prepare("SELECT rol FROM usuario WHERE id_usuario = :rep LIMIT 1");
        $stmtRol->bindValue(':rep', (int)$idRepartidor, PDO::PARAM_INT);
        $stmtRol->execute();
        if ($stmtRol->fetchColumn() !== 'repartidor') {
            return false;
        }

        $sql = "UPDATE envio_delivery SET 
                    id_repartidor = :rep, 
                    estado_delivery = CASE 
                        WHEN estado_delivery = 'Asignado' OR estado_delivery = '' OR estado_delivery IS NULL 
                        THEN 'Pendiente' 
                        ELSE estado_delivery 
                    END,
                    fecha_asignacion = NOW() 
                WHERE id_envio = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':rep', $idRepartidor, PDO::PARAM_INT);
        $stmt->bindParam(':id', $idEnvio, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function tomarEnvioDisponible($idEnvio, $idRepartidor) {
        $sql = "UPDATE envio_delivery
                SET id_repartidor = :repartidor, fecha_asignacion = NOW()
                WHERE id_envio = :envio AND id_repartidor IS NULL AND estado_delivery = 'Listo para Envio'";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':repartidor', (int)$idRepartidor, PDO::PARAM_INT);
        $stmt->bindValue(':envio', (int)$idEnvio, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // RONDA 42 (QA-186): devuelve el estado_delivery de un envio
    // ('Pendiente', 'En Preparacion', 'Listo para Envio', ...). Recibe el
    // id_envio y devuelve el estado como texto o null si no existe.
    public function obtenerEstadoEnvio($idEnvio) {
        $stmt = $this->conn->prepare("SELECT estado_delivery FROM envio_delivery WHERE id_envio = :id LIMIT 1");
        $stmt->bindValue(':id', (int)$idEnvio, PDO::PARAM_INT);
        $stmt->execute();
        $est = $stmt->fetchColumn();
        return ($est === false) ? null : (string)$est;
    }

    public function envioTieneRepartidor($idEnvio) {
        $stmt = $this->conn->prepare("SELECT id_repartidor FROM envio_delivery WHERE id_envio = :id LIMIT 1");
        $stmt->bindValue(':id', (int)$idEnvio, PDO::PARAM_INT);
        $stmt->execute();
        $idRepartidor = $stmt->fetchColumn();
        return $idRepartidor !== false && $idRepartidor !== null && (int)$idRepartidor > 0;
    }

    public function pedidoTieneRepartidor($idPedido) {
        $stmt = $this->conn->prepare("SELECT id_repartidor FROM envio_delivery WHERE id_pedido = :id LIMIT 1");
        $stmt->bindValue(':id', (int)$idPedido, PDO::PARAM_INT);
        $stmt->execute();
        $idRepartidor = $stmt->fetchColumn();
        return $idRepartidor !== false && $idRepartidor !== null && (int)$idRepartidor > 0;
    }

    public function sincronizarEstadoPorPedido($idPedido, $nuevoEstado) {
        switch ($nuevoEstado) {
            case 'Pendiente':
                $estadoEnvio = 'Pendiente';
                break;
            case 'En Preparacion':
                $estadoEnvio = 'En Preparacion';
                break;
            // RONDA 42 (QA-186): el pedido listo se refleja igual en el envio.
            case 'Listo para Envio':
                $estadoEnvio = 'Listo para Envio';
                break;
            case 'En Camino':
            case 'En Ruta':
                $estadoEnvio = 'En Ruta';
                break;
            case 'Entregado':
                $estadoEnvio = 'Entregado';
                break;
            case 'Cancelado':
            case 'Fallido':
                $estadoEnvio = 'Fallido';
                break;
            default:
                return true;
        }

        $sql = "UPDATE envio_delivery SET estado_delivery = :est";
        if ($estadoEnvio === 'Entregado') {
            $sql .= ", fecha_entrega = NOW()";
        }
        $sql .= " WHERE id_pedido = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':est', $estadoEnvio);
        $stmt->bindValue(':id', (int)$idPedido, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function actualizarEstadoDelivery($idEnvio, $nuevoEstado, $cobrado = null, $liquidado = null, $notas = '', $idPedido = 0) {
        $idEnvio = (int)$idEnvio;
        $idPedido = (int)$idPedido;
        $res = false;

        // Si existe registro en envio_delivery, actualizarlo
        if ($idEnvio > 0) {
            if ($nuevoEstado === 'En Ruta' && !$this->envioTieneRepartidor($idEnvio)) {
                return false;
            }
            $sql = "UPDATE envio_delivery SET 
                        estado_delivery = :est";
            if ($notas !== '') {
                $sql .= ", notas_entrega = CONCAT(COALESCE(notas_entrega, ''), '\n', :notas)";
            }
            if ($nuevoEstado === 'Entregado') {
                $sql .= ", fecha_entrega = NOW()";
            }
            if ($cobrado !== null) {
                $sql .= ", cobrado_por_repartidor = :cobrado";
            }
            if ($liquidado !== null) {
                $sql .= ", liquidado_en_caja = :liquidado";
            }
            $sql .= " WHERE id_envio = :id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':est', $nuevoEstado);
            if ($notas !== '') $stmt->bindParam(':notas', $notas);
            $stmt->bindParam(':id', $idEnvio, PDO::PARAM_INT);
            if ($cobrado !== null) $stmt->bindParam(':cobrado', $cobrado, PDO::PARAM_INT);
            if ($liquidado !== null) $stmt->bindParam(':liquidado', $liquidado, PDO::PARAM_INT);
            $res = $stmt->execute();
        }

        // Actualizar tabla pedido
        if ($idPedido > 0) {
            $estadoPedido = $nuevoEstado;
            if ($nuevoEstado === 'En Ruta') {
                $estadoPedido = 'En Camino';
            } elseif ($nuevoEstado === 'Fallido') {
                $estadoPedido = 'Cancelado';
            }

            // RONDA 86: leer el estado anterior para registrar el cambio
            // en el historial (seguimiento).
            $estadoAnteriorPedido = null;
            try {
                $stmtAnt = $this->conn->prepare("SELECT estado FROM pedido WHERE id_pedido = :id LIMIT 1");
                $stmtAnt->bindValue(':id', $idPedido, PDO::PARAM_INT);
                $stmtAnt->execute();
                $estadoAnteriorPedido = $stmtAnt->fetchColumn();
                if ($estadoAnteriorPedido === false) $estadoAnteriorPedido = null;
            } catch (Throwable $e) {
                $estadoAnteriorPedido = null;
            }

            $sqlP = "UPDATE pedido SET estado = :est, leido_cliente = 0";
            if (!empty($notas)) {
                $sqlP .= ", observacion = CONCAT(COALESCE(observacion, ''), ' | ', :notas)";
            }
            $sqlP .= " WHERE id_pedido = :id_ped";
            $stmtP = $this->conn->prepare($sqlP);
            $stmtP->bindValue(':est', $estadoPedido);
            if (!empty($notas)) {
                $stmtP->bindValue(':notas', $notas);
            }
            $stmtP->bindValue(':id_ped', $idPedido, PDO::PARAM_INT);
            $res = $stmtP->execute();
            // RONDA 86: registrar el cambio de estado en el historial.
            PedidoHistorial::registrar($this->conn, $idPedido, $estadoAnteriorPedido !== null ? (string)$estadoAnteriorPedido : null, $estadoPedido, $notas !== '' ? $notas : null);
        } elseif ($idEnvio > 0) {
            // Sincronizar por id_envio si no se pasó id_pedido
            // QA-21: id_envio parametrizado (antes interpolado en query()).
            $estadoSync = null;
            if ($nuevoEstado === 'Entregado') {
                $estadoSync = 'Entregado';
            } elseif ($nuevoEstado === 'En Ruta') {
                $estadoSync = 'En Camino';
            } elseif ($nuevoEstado === 'Fallido') {
                $estadoSync = 'Cancelado';
            }
            if ($estadoSync !== null) {
                // RONDA 86: buscar el pedido y su estado anterior para
                // registrar el cambio en el historial (seguimiento).
                $idPedidoSync = 0;
                $estadoAnteriorSync = null;
                try {
                    $stmtAnt2 = $this->conn->prepare("SELECT p.id_pedido, p.estado FROM pedido p JOIN envio_delivery ed ON p.id_pedido = ed.id_pedido WHERE ed.id_envio = :id_envio LIMIT 1");
                    $stmtAnt2->bindValue(':id_envio', (int)$idEnvio, PDO::PARAM_INT);
                    $stmtAnt2->execute();
                    $filaSync = $stmtAnt2->fetch(PDO::FETCH_ASSOC);
                    if ($filaSync) {
                        $idPedidoSync = (int)$filaSync['id_pedido'];
                        $estadoAnteriorSync = $filaSync['estado'];
                    }
                } catch (Throwable $e) {
                    $idPedidoSync = 0;
                }
                $stmtSync = $this->conn->prepare("UPDATE pedido p JOIN envio_delivery ed ON p.id_pedido = ed.id_pedido SET p.estado = :est, p.leido_cliente = 0 WHERE ed.id_envio = :id_envio");
                $stmtSync->bindValue(':est', $estadoSync);
                $stmtSync->bindValue(':id_envio', (int)$idEnvio, PDO::PARAM_INT);
                $res = $stmtSync->execute();
                if ($idPedidoSync > 0) {
                    PedidoHistorial::registrar($this->conn, $idPedidoSync, $estadoAnteriorSync !== null ? (string)$estadoAnteriorSync : null, $estadoSync, $notas !== '' ? $notas : null);
                }
            }
        }

        return $res;
    }

    public function actualizarIncidenciaEntrega($idEnvio, $notas) {
        $idEnvio = (int)$idEnvio;
        $notas = trim((string)$notas);
        if ($idEnvio <= 0 || $notas === '') {
            return false;
        }

        $stmt = $this->conn->prepare("SELECT ed.notas_entrega, p.observacion
            FROM envio_delivery ed
            JOIN pedido p ON p.id_pedido = ed.id_pedido
            WHERE ed.id_envio = :id AND ed.estado_delivery = 'Fallido'
            LIMIT 1");
        $stmt->bindValue(':id', $idEnvio, PDO::PARAM_INT);
        $stmt->execute();
        $envio = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$envio) {
            return false;
        }

        $anteriores = (string)($envio['notas_entrega'] ?? '');
        $observacion = (string)($envio['observacion'] ?? '');
        $lineas = preg_split('/\r?\n/', $anteriores) ?: [];
        $conservar = [];
        $ultimaMeta = -1;
        foreach ($lineas as $indice => $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }
            if (preg_match('/^(Horario|Programado)\s*:/iu', $linea)) {
                if (!in_array($linea, $conservar, true)) {
                    $conservar[] = $linea;
                }
                $ultimaMeta = $indice;
            }
        }
        $anteriorMotivo = trim(implode("\n", array_slice($lineas, $ultimaMeta + 1)));
        $nuevasNotas = implode("\n", array_merge($conservar, [$notas]));

        try {
            $this->conn->beginTransaction();
            $actualizar = $this->conn->prepare("UPDATE envio_delivery SET notas_entrega = :notas WHERE id_envio = :id AND estado_delivery = 'Fallido'");
            $actualizar->bindValue(':notas', $nuevasNotas);
            $actualizar->bindValue(':id', $idEnvio, PDO::PARAM_INT);
            $actualizar->execute();

            if ($anteriorMotivo !== '' && $observacion !== '') {
                $observacionNueva = str_replace($anteriorMotivo, $notas, $observacion, $reemplazos);
                if ($reemplazos > 0) {
                    $actualizarPedido = $this->conn->prepare("UPDATE pedido p JOIN envio_delivery ed ON p.id_pedido = ed.id_pedido SET p.observacion = :observacion WHERE ed.id_envio = :id");
                    $actualizarPedido->bindValue(':observacion', $observacionNueva);
                    $actualizarPedido->bindValue(':id', $idEnvio, PDO::PARAM_INT);
                    $actualizarPedido->execute();
                }
            }
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return false;
        }
    }
}
