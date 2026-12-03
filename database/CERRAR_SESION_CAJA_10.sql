-- ============================================================================
-- La Caserita - database/CERRAR_SESION_CAJA_10.sql
-- Cierre de la sesion de caja heredada del administrador (QA-12 / AGENTS.md)
-- por la LOGICA NORMAL de cierre de caja (misma formula que
-- Models/cajaModel.php::cerrarCaja + calcularResumenCaja), con arqueo.
-- ----------------------------------------------------------------------------
-- SESION A CERRAR: id_sesion = 10, caja_id = CAJA-01, id_usuario = 1 (admin),
-- abierta el 2026-10-01 01:23:22, estado 'abierta'.
-- SESION A PRESERVAR: id_sesion = 12 (cajero, abierta). Este script NO la
-- toca: el UPDATE lleva WHERE id_sesion = 10 y al final se verifica que la
-- 12 sigue 'abierta'. Si la 12 no esta abierta al empezar, el script NO
-- cierra nada (ver guarda @puedo_cerrar).
-- ----------------------------------------------------------------------------
-- !!!!! ANTES DE EJECUTAR !!!!!
--   1. RESPALDO de la BD (mysqldump) y verificar que restaura.
--   2. Rellenar las DOS variables del PASO 1 (dinero contado y observacion).
--      Si se dejan en NULL, el script NO cierra nada (lo indica al final).
--   3. Contar el efectivo FISICO de la gaveta de CAJA-01 antes de ejecutar.
--      NO inventar montos: @dinero_contado es lo contado, no lo esperado.
--   4. Ejecutar en MySQL/MariaDB con el cliente mysql o phpMyAdmin, en
--      horario sin ventas activas en CAJA-01. NO ejecutar dos veces: la
--      segunda vez el UPDATE no afecta a ninguna fila (estado ya 'cerrada')
--      y la verificacion final lo indica.
--   5. Si la sesion 10 tiene una venta en curso (items_json / total_venta),
--      el PASO 2 lo advierte: cobrar o anular esa venta ANTES de cerrar.
-- ============================================================================

-- ============================================================================
-- PASO 1. RELLENAR (obligatorio). Quitar el NULL y poner los valores reales.
-- ============================================================================
SET @dinero_contado = NULL;   /* <-- DINERO CONTADO EN GAVETA (DECIMAL, ej. 152.50). OBLIGATORIO. */
SET @observacion = NULL;      /* <-- OBSERVACION DEL CIERRE (texto, ej. 'Cierre administrativo de sesion heredada del admin, abierta desde 2026-10-01; arqueo realizado el ...'). OBLIGATORIO. */

-- ============================================================================
-- PASO 2. COMPROBACIONES PREVIAS (solo lectura; revisar la salida)
-- ============================================================================
-- 2a. La sesion 10 debe existir, ser CAJA-01, del usuario 1 y estar abierta.
SELECT '2a_sesion_10' AS comprobacion, id_sesion, caja_id, id_usuario,
       estado, estado_conexion, fecha_apertura, fecha_cierre,
       monto_apertura, total_venta, items_json
FROM sesion_caja WHERE id_sesion = 10;

-- 2b. La sesion 12 del cajero debe existir y estar ABIERTA (se preserva).
SELECT '2b_sesion_12_cajero' AS comprobacion, id_sesion, caja_id, id_usuario,
       estado, estado_conexion, fecha_apertura
FROM sesion_caja WHERE id_sesion = 12;

-- 2c. Venta en curso en la sesion 10: si total_venta > 0 o items_json tiene
--     contenido, HAY una venta sin cobrar. Resolverla antes de cerrar.
SELECT '2c_venta_en_curso' AS comprobacion, total_venta,
       CASE WHEN items_json IS NULL OR items_json = '' OR items_json = '[]'
            THEN 'sin items en curso' ELSE 'HAY ITEMS EN CURSO: revisar antes de cerrar' END AS aviso
FROM sesion_caja WHERE id_sesion = 10;

-- ============================================================================
-- PASO 3. RESUMEN DE CAJA (misma formula que cajaModel::calcularResumenCaja)
--   efectivo_esperado = monto_apertura + ventas_efectivo
--                       + ingresos_extra - egresos
--   Ventas por metodo: primero pedido_pago (pagos divididos reales) y, para
--   pedidos sin desglose, pedido.metodo_pago por LIKE. Solo pedidos de la
--   sesion 10 (id_sesion_caja = 10, o POS sin sesion desde fecha_apertura)
--   y estado distinto de 'Cancelado'.
-- ============================================================================
SELECT
    s.monto_apertura,
    s.fecha_apertura
INTO @monto_apertura, @fecha_apertura
FROM sesion_caja s WHERE s.id_sesion = 10;

-- Totales de la sesion (todos los pedidos no cancelados).
SELECT COALESCE(SUM(p.total), 0), COUNT(*)
INTO @total_ventas, @total_tickets
FROM pedido p
WHERE (p.id_sesion_caja = 10
       OR (p.id_sesion_caja IS NULL AND p.canal = 'POS' AND p.fecha >= @fecha_apertura))
  AND p.estado NOT IN ('Cancelado');

-- Desglose por metodo desde pedido_pago (pagos divididos).
SELECT
    COALESCE(SUM(CASE WHEN LOWER(TRIM(pp.metodo)) = 'efectivo' THEN pp.monto ELSE 0 END), 0),
    COALESCE(SUM(CASE WHEN LOWER(TRIM(pp.metodo)) = 'yape' THEN pp.monto ELSE 0 END), 0),
    COALESCE(SUM(CASE WHEN LOWER(TRIM(pp.metodo)) = 'plin' THEN pp.monto ELSE 0 END), 0),
    COALESCE(SUM(CASE WHEN LOWER(TRIM(pp.metodo)) = 'tarjeta' THEN pp.monto ELSE 0 END), 0)
INTO @v_efectivo_pp, @v_yape_pp, @v_plin_pp, @v_tarjeta_pp
FROM pedido_pago pp
JOIN pedido p ON p.id_pedido = pp.id_pedido
WHERE (p.id_sesion_caja = 10
       OR (p.id_sesion_caja IS NULL AND p.canal = 'POS' AND p.fecha >= @fecha_apertura))
  AND p.estado NOT IN ('Cancelado');

-- Desglose por metodo de pedidos SIN desglose en pedido_pago (metodo unico).
SELECT
    COALESCE(SUM(CASE WHEN LOWER(p.metodo_pago) LIKE '%efectivo%' THEN p.total ELSE 0 END), 0),
    COALESCE(SUM(CASE WHEN LOWER(p.metodo_pago) LIKE '%yape%' THEN p.total ELSE 0 END), 0),
    COALESCE(SUM(CASE WHEN LOWER(p.metodo_pago) LIKE '%plin%' THEN p.total ELSE 0 END), 0),
    COALESCE(SUM(CASE WHEN LOWER(p.metodo_pago) LIKE '%tarjeta%' THEN p.total ELSE 0 END), 0)
INTO @v_efectivo_sd, @v_yape_sd, @v_plin_sd, @v_tarjeta_sd
FROM pedido p
WHERE (p.id_sesion_caja = 10
       OR (p.id_sesion_caja IS NULL AND p.canal = 'POS' AND p.fecha >= @fecha_apertura))
  AND p.estado NOT IN ('Cancelado')
  AND NOT EXISTS (SELECT 1 FROM pedido_pago pp2 WHERE pp2.id_pedido = p.id_pedido);

-- Movimientos extra de la sesion.
SELECT
    COALESCE(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0),
    COALESCE(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0)
INTO @ingresos_extra, @egresos
FROM movimiento_caja WHERE id_sesion = 10;

-- Totales por metodo y efectivo esperado.
SET @ventas_efectivo = @v_efectivo_pp + @v_efectivo_sd;
SET @ventas_yape     = @v_yape_pp + @v_yape_sd;
SET @ventas_plin     = @v_plin_pp + @v_plin_sd;
SET @ventas_tarjeta  = @v_tarjeta_pp + @v_tarjeta_sd;
SET @efectivo_esperado = @monto_apertura + @ventas_efectivo + @ingresos_extra - @egresos;
SET @diferencia = CASE WHEN @dinero_contado IS NULL THEN NULL
                       ELSE @dinero_contado - @efectivo_esperado END;

-- Mostrar el resumen calculado ANTES de cerrar (revisar que cuadre).
SELECT '3_resumen_calculado' AS comprobacion,
       @monto_apertura AS monto_apertura,
       @total_ventas AS total_ventas,
       @total_tickets AS total_tickets,
       @ventas_efectivo AS ventas_efectivo,
       @ventas_yape AS ventas_yape,
       @ventas_plin AS ventas_plin,
       @ventas_tarjeta AS ventas_tarjeta,
       @ingresos_extra AS ingresos_extra,
       @egresos AS egresos,
       @efectivo_esperado AS efectivo_esperado,
       @dinero_contado AS dinero_contado,
       @diferencia AS diferencia;

-- ============================================================================
-- PASO 4. GUARDA DE CIERRE. Solo se cierra si TODO esto es cierto:
--   - la sesion 10 existe, es CAJA-01, del usuario 1 y esta 'abierta';
--   - la sesion 12 existe y esta 'abierta' (se preserva);
--   - @dinero_contado es un numero >= 0 (rellenado en el PASO 1);
--   - @observacion no esta vacia (rellenada en el PASO 1).
-- Si algo falla, el UPDATE no afecta a ninguna fila y la verificacion
-- final lo indica. No se sobrescribe un cierre ya hecho (QA-12).
-- ============================================================================
SET @puedo_cerrar = (
    SELECT CASE WHEN
        EXISTS (SELECT 1 FROM sesion_caja
                WHERE id_sesion = 10 AND caja_id = 'CAJA-01'
                  AND id_usuario = 1 AND estado = 'abierta')
        AND EXISTS (SELECT 1 FROM sesion_caja
                    WHERE id_sesion = 12 AND estado = 'abierta')
        AND @dinero_contado IS NOT NULL AND @dinero_contado >= 0
        AND @observacion IS NOT NULL AND TRIM(@observacion) <> ''
    THEN 1 ELSE 0 END
);

START TRANSACTION;

UPDATE sesion_caja SET
    monto_cierre_esperado = @efectivo_esperado,
    monto_cierre_real = @dinero_contado,
    diferencia = @diferencia,
    observacion_cierre = @observacion,
    total_ventas_efectivo = @ventas_efectivo,
    total_ventas_yape = @ventas_yape,
    total_ventas_plin = @ventas_plin,
    total_ventas_tarjeta = @ventas_tarjeta,
    total_ingresos = @ingresos_extra,
    total_egresos = @egresos,
    estado = 'cerrada',
    estado_conexion = 'cerrado',
    fecha_cierre = NOW()
WHERE id_sesion = 10 AND estado = 'abierta' AND @puedo_cerrar = 1;

-- Si el UPDATE afecto a 0 filas, no cerrar nada (rollback de seguridad).
-- (ROW_COUNT() = 1 si se cerro; 0 si alguna guarda fallo o ya estaba cerrada.)
SET @filas_cerradas = ROW_COUNT();

COMMIT;

-- ============================================================================
-- PASO 5. VERIFICACION FINAL (leer la salida)
-- ============================================================================
SELECT '5a_resultado' AS comprobacion,
       @puedo_cerrar AS guardas_ok,
       @filas_cerradas AS filas_cerradas,
       CASE WHEN @filas_cerradas = 1 THEN 'SESION 10 CERRADA'
            WHEN @puedo_cerrar = 0 THEN 'NO SE CERRO: revisar guardas (sesion 10/12, dinero contado u observacion sin rellenar)'
            ELSE 'NO SE CERRO: la sesion 10 ya estaba cerrada o no existe' END AS resultado;

SELECT '5b_sesion_10_final' AS comprobacion, id_sesion, caja_id, id_usuario,
       estado, estado_conexion, fecha_apertura, fecha_cierre,
       monto_apertura, monto_cierre_esperado, monto_cierre_real,
       diferencia, observacion_cierre,
       total_ventas_efectivo, total_ventas_yape,
       total_ventas_plin, total_ventas_tarjeta,
       total_ingresos, total_egresos
FROM sesion_caja WHERE id_sesion = 10;

-- La sesion 12 del cajero DEBE seguir abierta.
SELECT '5c_sesion_12_preservada' AS comprobacion, id_sesion, caja_id, id_usuario,
       estado, estado_conexion, fecha_apertura
FROM sesion_caja WHERE id_sesion = 12;
