<?php
require_once __DIR__ . '/../Core/dataBase.php';
require_once __DIR__ . '/../Core/Cache.php';
require_once __DIR__ . '/kardexModel.php';

class VerificacionPagoModel {
    private $conn;
    private $kardexModel;

    public function __construct() {
        $db = new DataBase();
        $this->conn = $db->getConnection();
        $this->kardexModel = new KardexModel($this->conn);
    }

    public function listarVerificaciones($filtro = null) {
        $sql = "SELECT 
                    COALESCE(pv.id_verificacion, p.id_pedido) as id_verificacion,
                    p.id_pedido,
                    p.codigo_pedido,
                    p.total as pedido_total,
                    p.estado as pedido_estado,
                    u.nombre as cliente_nombre,
                    u.apellido as cliente_apellido,
                    u.correo as cliente_correo,
                    COALESCE(u.telefono, pv.celular_remitente, '—') as cliente_telefono,
                    mp.nombre as metodo_nombre,
                    COALESCE(pv.codigo_operacion, CASE WHEN LOWER(mp.nombre) LIKE '%yape%' OR LOWER(mp.nombre) LIKE '%plin%' THEN 'OTP-DIGITAL' ELSE 'AUT-PASARELA' END) as codigo_operacion,
                    COALESCE(pv.celular_remitente, u.telefono, '—') as celular_remitente,
                    COALESCE(pv.titular_origen, CONCAT(u.nombre, ' ', u.apellido)) as titular_origen,
                    COALESCE(pv.monto_reportado, p.total) as monto_reportado,
                    COALESCE(pv.estado_verificacion, CASE WHEN p.estado = 'Cancelado' THEN 'Rechazado' WHEN p.estado IN ('En Preparacion', 'En Camino', 'Entregado') THEN 'Aprobado' ELSE 'Pendiente' END) as estado_verificacion,
                    COALESCE(pv.fecha_envio, p.fecha) as fecha_envio,
                    pv.fecha_verificacion,
                    COALESCE(CONCAT(v.nombre, ' ', v.apellido), 'Sistema Automatizado') as verificador_nombre,
                    pv.motivo_rechazo,
                    CASE 
                        WHEN LOWER(mp.nombre) LIKE '%tarjeta%' THEN 'Pasarela Tarjeta (Aprobación Instantánea)'
                        WHEN LOWER(mp.nombre) LIKE '%yape%' THEN 'Pasarela Yape Directo (Validación OTP)'
                        WHEN LOWER(mp.nombre) LIKE '%plin%' THEN 'Pasarela Plin Directo (Validación OTP)'
                        ELSE 'Procesamiento Digital'
                    END as canal_pasarela
                FROM pedido p
                JOIN metodo_pago mp ON p.id_metodo = mp.id_metodo
                JOIN usuario u ON p.id_usuario = u.id_usuario
                LEFT JOIN pago_verificacion pv ON pv.id_pedido = p.id_pedido
                LEFT JOIN usuario v ON pv.id_usuario_verificador = v.id_usuario
                WHERE LOWER(mp.nombre) NOT LIKE '%efectivo%'";

        if ($filtro && in_array($filtro, ['Pendiente', 'Aprobado', 'Rechazado'], true)) {
            $sql .= " HAVING estado_verificacion = :est";
            $sql .= " ORDER BY fecha_envio DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':est' => $filtro]);
        } else {
            $sql .= " ORDER BY fecha_envio DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function aprobarPago($idVerificacion, $idUsuarioVerificador) {
        try {
            $this->conn->beginTransaction();

            // RONDA 24 (QA-134): la consulta trae tambien el nombre del
            // metodo de pago, porque la prueba valida depende del metodo
            // (Yape: codigo + celular; otros con comprobante: voucher).
            $sqlV = "SELECT pv.*, mp.nombre AS metodo_nombre FROM pago_verificacion pv JOIN metodo_pago mp ON mp.id_metodo = pv.id_metodo WHERE pv.id_verificacion = :id FOR UPDATE";
            $stmtV = $this->conn->prepare($sqlV);
            $stmtV->bindParam(':id', $idVerificacion, PDO::PARAM_INT);
            $stmtV->execute();
            $verif = $stmtV->fetch(PDO::FETCH_ASSOC);

            if (!$verif) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'Verificación no encontrada'];
            }
            if ($verif['estado_verificacion'] !== 'Pendiente') {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'La verificación no está en estado Pendiente'];
            }

            // QA-13 / RONDA 25 (QA-137): no aprobar sin prueba real. La
            // prueba es el codigo de aprobacion de Yape + el celular (la
            // columna captura_voucher se elimino: ningun metodo activo
            // sube comprobante). El codigo 'S/C' sigue siendo "sin codigo".
            $esYape = (stripos((string)($verif['metodo_nombre'] ?? ''), 'yape') !== false);
            $codigoYape = trim((string)($verif['codigo_operacion'] ?? ''));
            $tieneCodigoYape = $esYape
                && $codigoYape !== '' && $codigoYape !== 'S/C'
                && trim((string)($verif['celular_remitente'] ?? '')) !== '';
            if (!$tieneCodigoYape) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'La verificación no tiene un comprobante válido para aprobar.'];
            }

            // QA-13/RONDA 22: el pedido debe existir y estar Pendiente (sin
            // stock descontado aun) o ya En Preparacion (el admin lo acepto
            // antes: el stock ya se desconto al aceptarlo y no se vuelve a
            // descontar). El monto reportado debe coincidir con su total
            // (tolerancia 0,01).
            $sqlP = "SELECT total, estado FROM pedido WHERE id_pedido = :ped FOR UPDATE";
            $stmtP = $this->conn->prepare($sqlP);
            $stmtP->bindParam(':ped', $verif['id_pedido'], PDO::PARAM_INT);
            $stmtP->execute();
            $pedido = $stmtP->fetch(PDO::FETCH_ASSOC);
            if (!$pedido) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'El pedido no existe'];
            }
            if (!in_array($pedido['estado'], ['Pendiente', 'En Preparacion'], true)) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'El pedido no está en estado Pendiente'];
            }
            if (abs((float)$verif['monto_reportado'] - (float)$pedido['total']) > 0.01) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'El monto reportado no coincide con el total del pedido.'];
            }

            // QA-13: unicidad del codigo de operacion entre verificaciones
            // aprobadas (un mismo voucher no paga dos pedidos).
            $sqlU = "SELECT 1 FROM pago_verificacion WHERE codigo_operacion = :cod AND estado_verificacion = 'Aprobado' AND id_verificacion <> :id LIMIT 1";
            $stmtU = $this->conn->prepare($sqlU);
            $stmtU->bindParam(':cod', $verif['codigo_operacion']);
            $stmtU->bindParam(':id', $idVerificacion, PDO::PARAM_INT);
            $stmtU->execute();
            if ($stmtU->fetchColumn()) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'Ese código de operación ya fue usado en otra verificación aprobada.'];
            }

            // 1. Actualizar estado de verificación
            $sqlUpdV = "UPDATE pago_verificacion SET 
                            estado_verificacion = 'Aprobado',
                            id_usuario_verificador = :user,
                            fecha_verificacion = NOW()
                        WHERE id_verificacion = :id";
            $stmtUpdV = $this->conn->prepare($sqlUpdV);
            $stmtUpdV->bindParam(':user', $idUsuarioVerificador, PDO::PARAM_INT);
            $stmtUpdV->bindParam(':id', $idVerificacion, PDO::PARAM_INT);
            $stmtUpdV->execute();

            // RONDA 22 (QA-130): aprobar el pago Yape es la aceptacion de
            // esos pedidos: si el pedido estaba Pendiente, pasa a En
            // Preparacion y se descuenta el stock (paso 2 y 3). Si ya estaba
            // En Preparacion (el admin lo acepto antes), solo se marca el
            // pago como verificado: el stock ya se desconto al aceptarlo.
            $yaAceptado = ($pedido['estado'] === 'En Preparacion');
            $idPedido = $verif['id_pedido'];

            // 2. Actualizar estado del pedido a 'En Preparacion' (solo si estaba Pendiente)
            if (!$yaAceptado) {
                $sqlUpdP = "UPDATE pedido SET estado = 'En Preparacion', leido_cliente = 0 WHERE id_pedido = :ped";
                $stmtUpdP = $this->conn->prepare($sqlUpdP);
                $stmtUpdP->bindParam(':ped', $idPedido, PDO::PARAM_INT);
                $stmtUpdP->execute();
            }

            // 2b. Marcar la venta como pagada (el dinero Yape ya se verifico).
            $this->conn->prepare("UPDATE venta SET estado_pago = 'pagado' WHERE id_pedido = :id")
                       ->execute([':id' => $idPedido]);

            // RONDA 30 (QA-165): la aprobacion Yape ya NO descuenta el stock:
            // se desconto al crear el pedido (QA-165). Solo marca el pago
            // como verificado y el pedido pasa a En Preparacion. (El bloque
            // de descuento que habia aqui se elimino: descontaba dos veces.)

            $this->conn->commit();
            // RONDA 46 (QA-202): la aprobacion cambia el estado del pedido.
            Cache::invalidarPedido();
            $mensajeOk = $yaAceptado
                ? 'Pago validado y aprobado con éxito.'
                : 'Pago validado y aprobado con éxito. Pedido pasó a "En Preparación"';
            return ['ok' => true, 'mensaje' => $mensajeOk, 'id_pedido' => (int)$idPedido];

        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            // QA-32: mensaje generico; el detalle solo en el log.
            error_log('aprobarPago fallo verificacion ' . $idVerificacion . ': ' . $e->getMessage());
            // RONDA 22 (QA-131): si es falta de stock, el admin tiene que
            // saberlo (es un error de negocio, no un detalle interno).
            if (strpos($e->getMessage(), 'Stock insuficiente') === 0) {
                return ['ok' => false, 'mensaje' => $e->getMessage()];
            }
            return ['ok' => false, 'mensaje' => 'No se pudo aprobar el pago. Inténtalo de nuevo.'];
        }
    }

    public function rechazarPago($idVerificacion, $idUsuarioVerificador, $motivo) {
        try {
            $this->conn->beginTransaction();

            $sqlV = "SELECT * FROM pago_verificacion WHERE id_verificacion = :id FOR UPDATE";
            $stmtV = $this->conn->prepare($sqlV);
            $stmtV->bindParam(':id', $idVerificacion, PDO::PARAM_INT);
            $stmtV->execute();
            $verif = $stmtV->fetch(PDO::FETCH_ASSOC);

            if (!$verif) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'Verificación no encontrada'];
            }
            if ($verif['estado_verificacion'] !== 'Pendiente') {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'La verificación no está en estado Pendiente'];
            }

            // 1. Actualizar estado de verificación
            $sqlUpdV = "UPDATE pago_verificacion SET 
                            estado_verificacion = 'Rechazado',
                            id_usuario_verificador = :user,
                            motivo_rechazo = :motivo,
                            fecha_verificacion = NOW()
                        WHERE id_verificacion = :id";
            $stmtUpdV = $this->conn->prepare($sqlUpdV);
            $stmtUpdV->bindParam(':user', $idUsuarioVerificador, PDO::PARAM_INT);
            $stmtUpdV->bindParam(':motivo', $motivo);
            $stmtUpdV->bindParam(':id', $idVerificacion, PDO::PARAM_INT);
            $stmtUpdV->execute();

            // RONDA 30 (QA-165): leer el estado del pedido antes de
            // cancelarlo: el stock se desconto al crear el pedido, asi que
            // al rechazar se restaura tambien desde Pendiente.
            $sqlP = "SELECT estado FROM pedido WHERE id_pedido = :ped FOR UPDATE";
            $stmtP = $this->conn->prepare($sqlP);
            $stmtP->bindParam(':ped', $verif['id_pedido'], PDO::PARAM_INT);
            $stmtP->execute();
            $pedido = $stmtP->fetch(PDO::FETCH_ASSOC);
            $estadoAnterior = $pedido['estado'] ?? null;

            // 2. Marcar pedido como cancelado
            $sqlUpdP = "UPDATE pedido SET estado = 'Cancelado', leido_cliente = 0, observacion = CONCAT(COALESCE(observacion,''), ' [Rechazo comprobante: ', :motivo, ']') WHERE id_pedido = :ped";
            $stmtUpdP = $this->conn->prepare($sqlUpdP);
            $stmtUpdP->bindParam(':motivo', $motivo);
            $stmtUpdP->bindParam(':ped', $verif['id_pedido'], PDO::PARAM_INT);
            $stmtUpdP->execute();

            if (in_array($estadoAnterior, ['Pendiente', 'En Preparacion', 'En Camino', 'Listo para Recojo', 'Entregado'], true)) {
                require_once __DIR__ . '/pedidoModel.php';
                $pedidoModel = new PedidoModel($this->conn);
                if (!$pedidoModel->restaurarStock((int)$verif['id_pedido'], 'Pago rechazado en verificación')) {
                    error_log('rechazarPago: no se pudo restaurar el stock del pedido ' . $verif['id_pedido'] . '.');
                }
            }

            $this->conn->commit();
            // RONDA 46 (QA-202): el rechazo cancela el pedido y restaura el stock.
            Cache::invalidarPedido();
            return ['ok' => true, 'mensaje' => 'Pago rechazado correctamente. El pedido fue marcado como Cancelado.', 'id_pedido' => (int)$verif['id_pedido']];

        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            // QA-32: mensaje generico; el detalle solo en el log.
            error_log('rechazarPago fallo verificacion ' . $idVerificacion . ': ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo rechazar el pago. Inténtalo de nuevo.'];
        }
    }

    /**
     * RONDA 32 (QA-168): simulador Yape — aprueba el pago automaticamente.
     * SOLO se usa cuando el codigo de operacion NO es 000000 (cualquier otro
     * codigo se trata como si la cuenta tuviera saldo). Marca la verificacion
     * como Aprobada y el pedido/venta como pagado, pero el pedido queda
     * 'Pendiente' para que el administrador lo acepte (igual que un pago con
     * tarjeta confirmado por MercadoPago: pagado, pero sin aceptar todavia).
     * NO mueve el pedido a En Preparacion (eso lo hace la aceptacion o la
     * aprobacion manual en aprobarPago). Toma: id del pedido y id del usuario
     * que verifica (0 = sistema). Devuelve: ['ok', 'mensaje', 'id_pedido',
     * 'id_verificacion'].
     */
    public function aprobarPagoSimulador(int $idPedido, int $idUsuarioVerificador): array
    {
        try {
            $this->conn->beginTransaction();

            $sqlV = "SELECT id_verificacion FROM pago_verificacion WHERE id_pedido = :ped AND estado_verificacion = 'Pendiente' LIMIT 1 FOR UPDATE";
            $stmtV = $this->conn->prepare($sqlV);
            $stmtV->bindParam(':ped', $idPedido, PDO::PARAM_INT);
            $stmtV->execute();
            $verif = $stmtV->fetch(PDO::FETCH_ASSOC);
            if (!$verif) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'Verificación no encontrada o ya procesada.'];
            }

            $sqlUpdV = "UPDATE pago_verificacion SET
                            estado_verificacion = 'Aprobado',
                            id_usuario_verificador = :user,
                            fecha_verificacion = NOW()
                        WHERE id_verificacion = :id";
            $stmtUpdV = $this->conn->prepare($sqlUpdV);
            $stmtUpdV->bindParam(':user', $idUsuarioVerificador, PDO::PARAM_INT);
            $stmtUpdV->bindParam(':id', $verif['id_verificacion'], PDO::PARAM_INT);
            $stmtUpdV->execute();

            // QA-168: el estado de pago vive en venta (pedido no tiene
            // columna estado_pago); el pedido queda 'Pendiente'.
            $this->conn->prepare("UPDATE venta SET estado_pago = 'pagado' WHERE id_pedido = :id")
                ->execute([':id' => $idPedido]);

            $this->conn->commit();
            // RONDA 46 (QA-202): el pago Yape cambia el estado del pedido.
            Cache::invalidarPedido();
            return ['ok' => true, 'mensaje' => 'Pago Yape validado (simulador).', 'id_pedido' => $idPedido, 'id_verificacion' => (int)$verif['id_verificacion']];
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('aprobarPagoSimulador fallo pedido ' . $idPedido . ': ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo validar el pago Yape.'];
        }
    }

    /**
     * RONDA 32 (QA-168): simulador Yape — rechaza el pago automaticamente.
     * SOLO se usa cuando el codigo de operacion es 000000 (la cuenta no
     * tiene saldo). Delega en rechazarPago (que cancela el pedido y restaura
     * el stock, igual que un rechazo manual). Toma: id del pedido, id del
     * usuario que verifica (0 = sistema) y motivo. Devuelve: lo mismo que
     * rechazarPago.
     */
    public function rechazarPagoSimulador(int $idPedido, int $idUsuarioVerificador, string $motivo): array
    {
        $sqlV = "SELECT id_verificacion FROM pago_verificacion WHERE id_pedido = :ped AND estado_verificacion = 'Pendiente' LIMIT 1";
        $stmtV = $this->conn->prepare($sqlV);
        $stmtV->bindParam(':ped', $idPedido, PDO::PARAM_INT);
        $stmtV->execute();
        $verif = $stmtV->fetch(PDO::FETCH_ASSOC);
        if (!$verif) {
            return ['ok' => false, 'mensaje' => 'Verificación no encontrada o ya procesada.'];
        }
        return $this->rechazarPago((int)$verif['id_verificacion'], $idUsuarioVerificador, $motivo);
    }
}
