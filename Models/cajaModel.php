<?php
require_once __DIR__ . '/../Core/dataBase.php';
require_once __DIR__ . '/../Core/Cache.php';

class CajaModel {
    private $conn;

    public function __construct() {
        $db = new DataBase();
        $this->conn = $db->getConnection();
    }

    /**
     * Obtiene la sesión de caja actualmente abierta para el usuario o caja
     */
    public function obtenerSesionActiva($idUsuario = null, $cajaId = 'CAJA-01') {
        $sql = "SELECT s.*, u.nombre as cajero_nombre, u.apellido as cajero_apellido 
                FROM sesion_caja s
                JOIN usuario u ON s.id_usuario = u.id_usuario
                WHERE s.estado = 'abierta'";
        $params = [];
        if ($idUsuario !== null) {
            $sql .= " AND s.id_usuario = :id_usuario";
            $params[':id_usuario'] = $idUsuario;
        } else {
            $sql .= " AND s.caja_id = :caja_id";
            $params[':caja_id'] = $cajaId;
        }
        $sql .= " ORDER BY s.id_sesion DESC LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene la sesión de caja abierta de un cajero
     */
    public function obtenerSesionActivaEmpleado() {
        $sql = "SELECT s.*, u.nombre as cajero_nombre, u.apellido as cajero_apellido, u.rol as cajero_rol
                FROM sesion_caja s
                JOIN usuario u ON s.id_usuario = u.id_usuario
                WHERE s.estado = 'abierta' AND u.rol = 'cajero'
                ORDER BY s.id_sesion DESC LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Apertura de nueva sesión de caja
     */
    public function abrirCaja($idUsuario, $montoApertura, $cajaId = 'CAJA-01') {
        if (is_string($montoApertura)) {
            $montoStr = trim($montoApertura);
            if ($montoStr === '' || preg_match('/^\d+(\.\d{1,2})?$/', $montoStr) !== 1) {
                return ['ok' => false, 'mensaje' => 'Ingresa un fondo inicial válido (monto numérico mayor o igual a 0, máximo 2 decimales).'];
            }
            $montoApertura = round((float)$montoStr, 2);
        } else {
            if (!is_numeric($montoApertura) || !is_finite((float)$montoApertura) || (float)$montoApertura < 0) {
                return ['ok' => false, 'mensaje' => 'Ingresa un fondo inicial válido (monto numérico mayor o igual a 0, máximo 2 decimales).'];
            }
            $montoApertura = round((float)$montoApertura, 2);
        }

        // transaccion + bloqueo de la ultima sesion de la caja para
        // que dos aperturas concurrentes no creen dos sesiones abiertas.
        // (Si la caja no tiene historial, el bloqueo no tiene fila que
        // tomar: la unicidad uq_sesion_abierta_usuario sigue siendo la
        // ultima defensa para el mismo usuario.)
        try {
            $this->conn->beginTransaction();

            $stmtBloq = $this->conn->prepare("SELECT id_sesion, estado FROM sesion_caja WHERE caja_id = :caja ORDER BY id_sesion DESC LIMIT 1 FOR UPDATE");
            $stmtBloq->bindParam(':caja', $cajaId);
            $stmtBloq->execute();
            $ultima = $stmtBloq->fetch(PDO::FETCH_ASSOC);
            if ($ultima && $ultima['estado'] === 'abierta') {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'Ya existe una sesión de caja abierta (' . $cajaId . '). Debe cerrarla primero.'];
            }

            $token = bin2hex(random_bytes(16));
            $sql = "INSERT INTO sesion_caja (caja_id, id_usuario, token_emparejamiento, estado_conexion, monto_apertura, total_venta, estado, fecha_apertura) 
                    VALUES (:caja_id, :id_usuario, :token, 'esperando', :monto_apertura, 0.00, 'abierta', NOW())";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':caja_id', $cajaId);
            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':monto_apertura', $montoApertura);

            if ($stmt->execute()) {
                $idSesion = $this->conn->lastInsertId();
                $this->conn->commit();
                return ['ok' => true, 'id_sesion' => $idSesion, 'mensaje' => 'Caja aperturada exitosamente'];
            }
            $this->conn->rollBack();
            return ['ok' => false, 'mensaje' => 'Error al aperturar la caja en la base de datos'];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('abrirCaja fallo caja ' . $cajaId . ': ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo aperturar la caja. Inténtalo de nuevo.'];
        }
    }

    /*
*
     * / rota el token de emparejamiento de una sesion abierta.
     * Solo rota si la sesion esta abierta y pertenece al usuario
     * (rowCount() === 1). Al cerrar la sesion el token muere con ella
     * (estado 'cerrada'), asi que no hay token valido fuera de sesion.
     * Sin columna de expiracion en el esquema, la expiracion se documenta
     * como pendiente de migracion (ver docs/CORRECCIONES_QA_BACKEND.md).
*/
    public function rotarToken($idSesion, $idUsuario) {
        $nuevoToken = bin2hex(random_bytes(16));
        $sql = "UPDATE sesion_caja SET token_emparejamiento = :token WHERE id_sesion = :id AND id_usuario = :user AND estado = 'abierta'";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':token', $nuevoToken);
        $stmt->bindParam(':id', $idSesion, PDO::PARAM_INT);
        $stmt->bindParam(':user', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() !== 1) {
            return ['ok' => false, 'mensaje' => 'No se pudo rotar el token: la sesión no está abierta o no te pertenece.'];
        }
        return ['ok' => true, 'token' => $nuevoToken];
    }

    /**
     * Registra un movimiento de caja chica (Ingreso o Egreso)
     */
    public function registrarMovimiento($idSesion, $idUsuario, $tipo, $categoria, $monto, $motivo, $comprobante = '', $esAdmin = false) {
        $monto = (float)$monto;
        if ($monto <= 0) {
            return ['ok' => false, 'mensaje' => 'El monto debe ser mayor a 0'];
        }

        // whitelist de tipo (antes cualquier valor distinto de
        // INGRESO se trataba como egreso).
        $tipo = strtoupper(trim((string)$tipo));
        if (!in_array($tipo, ['INGRESO', 'EGRESO'], true)) {
            return ['ok' => false, 'mensaje' => 'El tipo de movimiento debe ser INGRESO o EGRESO'];
        }

        // Normalizar y validar categoria permitida en movimiento_caja
        $categoria = strtolower(trim((string)$categoria));
        $categoriasPermitidas = ['insumos', 'servicios', 'proveedor', 'adelanto', 'fondo_extra', 'compra_menor', 'ajuste', 'otro'];
        if (!in_array($categoria, $categoriasPermitidas, true)) {
            $categoria = 'otro';
        }

        try {
            $this->conn->beginTransaction();

            // bloquear la sesion, validar que sigue abierta y que
            // pertenece al usuario (salvo admin, que registra movimientos
            // sobre la sesion del cajero desde caja_admin).
            $stmtSes = $this->conn->prepare("SELECT id_usuario, estado FROM sesion_caja WHERE id_sesion = :id FOR UPDATE");
            $stmtSes->bindParam(':id', $idSesion, PDO::PARAM_INT);
            $stmtSes->execute();
            $sesion = $stmtSes->fetch(PDO::FETCH_ASSOC);
            if (!$sesion) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'Sesión de caja no encontrada'];
            }
            if ($sesion['estado'] !== 'abierta') {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'La sesión de caja no está abierta'];
            }
            if (!$esAdmin && (int)$sesion['id_usuario'] !== (int)$idUsuario) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'La sesión de caja pertenece a otro usuario'];
            }

            if ($tipo === 'EGRESO') {
                $resumenActual = $this->calcularResumenCaja((int)$idSesion);
                $efectivoDisponible = round((float)($resumenActual['efectivo_esperado'] ?? 0), 2);
                if (round($monto, 2) - $efectivoDisponible > 0.001) {
                    $this->conn->rollBack();
                    return [
                        'ok' => false,
                        'mensaje' => 'Saldo insuficiente en gaveta. Efectivo disponible: S/ ' . number_format($efectivoDisponible, 2) . ', egreso solicitado: S/ ' . number_format($monto, 2) . '.'
                    ];
                }
            }

            $sql = "INSERT INTO movimiento_caja (id_sesion, id_usuario, tipo, categoria, monto, motivo, comprobante_ref, fecha)
                    VALUES (:id_sesion, :id_usuario, :tipo, :categoria, :monto, :motivo, :comprobante, NOW())";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':id_sesion', $idSesion, PDO::PARAM_INT);
            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindParam(':tipo', $tipo);
            $stmt->bindParam(':categoria', $categoria);
            $stmt->bindParam(':monto', $monto);
            $stmt->bindParam(':motivo', $motivo);
            $stmt->bindParam(':comprobante', $comprobante);

            if (!$stmt->execute()) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'No se pudo registrar el movimiento'];
            }

            // Actualizar acumuladores en la sesión (solo si sigue abierta).
            if ($tipo === 'INGRESO') {
                $upd = "UPDATE sesion_caja SET total_ingresos = total_ingresos + :monto WHERE id_sesion = :id AND estado = 'abierta'";
            } else {
                $upd = "UPDATE sesion_caja SET total_egresos = total_egresos + :monto WHERE id_sesion = :id AND estado = 'abierta'";
            }
            $stmtUpd = $this->conn->prepare($upd);
            $stmtUpd->bindParam(':monto', $monto);
            $stmtUpd->bindParam(':id', $idSesion, PDO::PARAM_INT);
            $stmtUpd->execute();
            if ($stmtUpd->rowCount() !== 1) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'La sesión de caja ya no está abierta'];
            }

            $this->conn->commit();
            // el egreso cambia las metricas del dashboard.
            Cache::delete('dash:metricas');
            return ['ok' => true, 'mensaje' => 'Movimiento de ' . $tipo . ' registrado con éxito'];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('registrarMovimiento fallo sesion ' . $idSesion . ': ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo registrar el movimiento'];
        }
    }

    /**
     * Lista los movimientos de una sesión
     */
    public function listarMovimientos($idSesion) {
        $sql = "SELECT m.*, u.nombre as usuario_nombre, u.apellido as usuario_apellido 
                FROM movimiento_caja m
                JOIN usuario u ON m.id_usuario = u.id_usuario
                WHERE m.id_sesion = :id_sesion
                ORDER BY m.id_movimiento DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_sesion', $idSesion, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Calcula el arqueo esperado de la sesión de caja
     */
    public function calcularResumenCaja($idSesion) {
        $sqlSesion = "SELECT * FROM sesion_caja WHERE id_sesion = :id";
        $stmt = $this->conn->prepare($sqlSesion);
        $stmt->bindParam(':id', $idSesion, PDO::PARAM_INT);
        $stmt->execute();
        $sesion = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sesion) return null;

        $cierreCondition = !empty($sesion['fecha_cierre']) ? " AND p.fecha <= :fecha_cierre" : "";
        $sesionCondition = "(p.id_sesion_caja = :id OR (p.id_sesion_caja IS NULL AND p.canal = 'POS' AND p.fecha >= :fecha_apertura {$cierreCondition})) AND p.estado NOT IN ('Cancelado')";

        $sqlVentas = "SELECT 
                        COALESCE(SUM(p.total), 0) as total_ventas,
                        COUNT(*) as total_tickets
                      FROM pedido p 
                      WHERE {$sesionCondition}";
        $stmtV = $this->conn->prepare($sqlVentas);
        $stmtV->bindParam(':id', $idSesion, PDO::PARAM_INT);
        $stmtV->bindParam(':fecha_apertura', $sesion['fecha_apertura']);
        if (!empty($sesion['fecha_cierre'])) {
            $stmtV->bindParam(':fecha_cierre', $sesion['fecha_cierre']);
        }
        $stmtV->execute();
        $ventas = $stmtV->fetch(PDO::FETCH_ASSOC);

        // Desglose por método: primero los montos reales de pagos divididos (pedido_pago)
        // y, para pedidos sin desglose (previos a esta función), el método único guardado.
        $this->aplicarDesgloseVentas($ventas, $sesionCondition, $idSesion, $sesion);

        // Movimientos
        $sqlMov = "SELECT 
                    COALESCE(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) as ingresos_extra,
                    COALESCE(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) as egresos
                   FROM movimiento_caja WHERE id_sesion = :id";
        $stmtM = $this->conn->prepare($sqlMov);
        $stmtM->bindParam(':id', $idSesion, PDO::PARAM_INT);
        $stmtM->execute();
        $movs = $stmtM->fetch(PDO::FETCH_ASSOC);

        $apertura = (float)$sesion['monto_apertura'];
        $ventasEfectivo = (float)$ventas['efectivo'];
        $ingresosExtra = (float)$movs['ingresos_extra'];
        $egresos = (float)$movs['egresos'];

        // Saldo esperado en efectivo físico en gaveta:
        $efectivoEsperado = $apertura + $ventasEfectivo + $ingresosExtra - $egresos;

        return [
            'sesion' => $sesion,
            'apertura' => $apertura,
            'ventas_efectivo' => $ventasEfectivo,
            'ventas_yape' => (float)$ventas['yape'],
            'ventas_tarjeta' => (float)$ventas['tarjeta'],
            'total_ventas' => (float)$ventas['total_ventas'],
            'total_tickets' => (int)($ventas['total_tickets'] ?? 0),
            'ingresos_extra' => $ingresosExtra,
            'egresos' => $egresos,
            'efectivo_esperado' => $efectivoEsperado
        ];
    }

    /**
     * Reparte el total de ventas de la sesión por método de pago.
     * Usa los montos reales de pagos divididos (pedido_pago) y, para pedidos
     * sin desglose, el metodo unico de pedido.id_metodo (1 efectivo, 2 Yape, 4 tarjeta).
     */
    private function aplicarDesgloseVentas(&$ventas, $sesionCondition, $idSesion, $sesion) {
        $metodos = ['efectivo', 'yape', 'tarjeta'];
        $desglose = array_fill_keys($metodos, 0.0);

        try {
            $sqlDesglose = "SELECT CASE WHEN LOWER(mp.nombre) LIKE '%efectivo%' THEN 'efectivo'
                                WHEN LOWER(mp.nombre) LIKE '%yape%' THEN 'yape'
                                WHEN LOWER(mp.nombre) LIKE '%tarjeta%' THEN 'tarjeta'
                                ELSE 'otro' END AS metodo, COALESCE(SUM(pp.monto), 0) AS monto
                            FROM pedido_pago pp
                            JOIN pedido p ON p.id_pedido = pp.id_pedido
                            LEFT JOIN metodo_pago mp ON mp.id_metodo = pp.id_metodo
                            WHERE {$sesionCondition}
                            GROUP BY mp.id_metodo, mp.nombre";
            $stmtD = $this->conn->prepare($sqlDesglose);
            $stmtD->bindParam(':id', $idSesion, PDO::PARAM_INT);
            $stmtD->bindParam(':fecha_apertura', $sesion['fecha_apertura']);
            if (!empty($sesion['fecha_cierre'])) {
                $stmtD->bindParam(':fecha_cierre', $sesion['fecha_cierre']);
            }
            $stmtD->execute();
            foreach ($stmtD->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $m = strtolower(trim((string)$fila['metodo']));
                if (isset($desglose[$m])) {
                    $desglose[$m] += (float)$fila['monto'];
                }
            }

            $sqlSinDesglose = "SELECT 
                        COALESCE(SUM(CASE WHEN p.id_metodo = 1 THEN p.total ELSE 0 END), 0) as efectivo,
                        COALESCE(SUM(CASE WHEN p.id_metodo = 2 THEN p.total ELSE 0 END), 0) as yape,
                        COALESCE(SUM(CASE WHEN p.id_metodo = 4 THEN p.total ELSE 0 END), 0) as tarjeta
                      FROM pedido p 
                      WHERE {$sesionCondition}
                        AND NOT EXISTS (SELECT 1 FROM pedido_pago pp2 WHERE pp2.id_pedido = p.id_pedido)";
            $stmtS = $this->conn->prepare($sqlSinDesglose);
            $stmtS->bindParam(':id', $idSesion, PDO::PARAM_INT);
            $stmtS->bindParam(':fecha_apertura', $sesion['fecha_apertura']);
            if (!empty($sesion['fecha_cierre'])) {
                $stmtS->bindParam(':fecha_cierre', $sesion['fecha_cierre']);
            }
            $stmtS->execute();
            $sin = $stmtS->fetch(PDO::FETCH_ASSOC) ?: [];
            foreach ($metodos as $m) {
                $desglose[$m] += (float)($sin[$m] ?? 0);
            }

            foreach ($metodos as $m) {
                $ventas[$m] = $desglose[$m];
            }
        } catch (Throwable $e) {
            $sqlFallback = "SELECT 
                        COALESCE(SUM(CASE WHEN p.id_metodo = 1 THEN p.total ELSE 0 END), 0) as efectivo,
                        COALESCE(SUM(CASE WHEN p.id_metodo = 2 THEN p.total ELSE 0 END), 0) as yape,
                        COALESCE(SUM(CASE WHEN p.id_metodo = 4 THEN p.total ELSE 0 END), 0) as tarjeta
                      FROM pedido p 
                      WHERE {$sesionCondition}";
            $stmtF = $this->conn->prepare($sqlFallback);
            $stmtF->bindParam(':id', $idSesion, PDO::PARAM_INT);
            $stmtF->bindParam(':fecha_apertura', $sesion['fecha_apertura']);
            if (!empty($sesion['fecha_cierre'])) {
                $stmtF->bindParam(':fecha_cierre', $sesion['fecha_cierre']);
            }
            $stmtF->execute();
            $fb = $stmtF->fetch(PDO::FETCH_ASSOC) ?: [];
            foreach ($metodos as $m) {
                $ventas[$m] = (float)($fb[$m] ?? 0);
            }
        }
    }

    /**
     * Cierre de caja con Arqueo
     */
    public function cerrarCaja($idSesion, $montoRealContado, $observacion, $idUsuario = null, $esAdmin = false) {
        try {
            $this->conn->beginTransaction();

            // bloquear la sesion y validar que sigue abierta (y que
            // pertenece al usuario, salvo admin que cierra sesiones
            // heredadas desde caja_admin).
            $stmtSes = $this->conn->prepare("SELECT id_usuario, estado FROM sesion_caja WHERE id_sesion = :id FOR UPDATE");
            $stmtSes->bindParam(':id', $idSesion, PDO::PARAM_INT);
            $stmtSes->execute();
            $sesion = $stmtSes->fetch(PDO::FETCH_ASSOC);
            if (!$sesion) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'Sesión no encontrada'];
            }
            if ($sesion['estado'] !== 'abierta') {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'La sesión de caja ya está cerrada'];
            }
            if (!$esAdmin && $idUsuario !== null && (int)$sesion['id_usuario'] !== (int)$idUsuario) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'La sesión de caja pertenece a otro usuario'];
            }

            $resumen = $this->calcularResumenCaja($idSesion);
            if (!$resumen) {
                $this->conn->rollBack();
                return ['ok' => false, 'mensaje' => 'Sesión no encontrada'];
            }

            $esperado = $resumen['efectivo_esperado'];
            $diferencia = (float)$montoRealContado - $esperado;

        $sql = "UPDATE sesion_caja SET
                    monto_cierre_esperado = :esperado,
                    monto_cierre_real = :real,
                    diferencia = :diferencia,
                    observacion_cierre = :observacion,
                    total_ventas_efectivo = :v_efectivo,
                    total_ventas_yape = :v_yape,
                    total_ventas_tarjeta = :v_tarjeta,
                    total_ingresos = :ingresos,
                    total_egresos = :egresos,
                    estado = 'cerrada',
                    estado_conexion = 'cerrado',
                    fecha_cierre = NOW()
                WHERE id_sesion = :id AND estado = 'abierta'";
        $observacionLimpia = $observacion !== null ? trim((string)$observacion) : '';
        $observacionVal = $observacionLimpia === '' ? null : $observacionLimpia;

        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':esperado', $esperado);
        $stmt->bindParam(':real', $montoRealContado);
        $stmt->bindParam(':diferencia', $diferencia);
        $stmt->bindValue(':observacion', $observacionVal, $observacionVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindParam(':v_efectivo', $resumen['ventas_efectivo']);
        $stmt->bindParam(':v_yape', $resumen['ventas_yape']);
        $stmt->bindParam(':v_tarjeta', $resumen['ventas_tarjeta']);
        $stmt->bindParam(':ingresos', $resumen['ingresos_extra']);
        $stmt->bindParam(':egresos', $resumen['egresos']);
        $stmt->bindParam(':id', $idSesion, PDO::PARAM_INT);

        // rowCount() === 1 garantiza que la sesion seguia
        // abierta en el momento del cierre (doble cierre concurrente
        // imposible: el segundo obtiene 0 filas).
        if ($stmt->execute() && $stmt->rowCount() === 1) {
            $this->conn->commit();
            return [
                'ok' => true,
                'mensaje' => 'Caja cerrada exitosamente',
                'esperado' => $esperado,
                'real' => $montoRealContado,
                'diferencia' => $diferencia
            ];
        }
        $this->conn->rollBack();
        return ['ok' => false, 'mensaje' => 'Error al cerrar la sesión de caja'];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('cerrarCaja fallo sesion ' . $idSesion . ': ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo cerrar la caja. Inténtalo de nuevo.'];
        }
    }

    /**
     * Historial de sesiones de caja
     */
    public function listarHistorialSesiones($limite = 20) {
        $sql = "SELECT s.*, u.nombre as cajero_nombre, u.apellido as cajero_apellido 
                FROM sesion_caja s
                JOIN usuario u ON s.id_usuario = u.id_usuario
                WHERE u.rol = 'cajero'
                ORDER BY s.id_sesion DESC LIMIT :limite";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limite', (int)$limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarHistorialSesionesUsuario($idUsuario, $limite = 20) {
        $sql = "SELECT s.*, u.nombre AS cajero_nombre, u.apellido AS cajero_apellido
                FROM sesion_caja s
                JOIN usuario u ON s.id_usuario = u.id_usuario
                WHERE s.id_usuario = :id_usuario
                ORDER BY s.id_sesion DESC
                LIMIT :limite";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', (int)$idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':limite', (int)$limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
