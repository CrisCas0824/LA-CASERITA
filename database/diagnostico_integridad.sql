-- ============================================================================
-- La Caserita - database/diagnostico_integridad.sql
-- Consultas de diagnostico de SOLO LECTURA (no modifican nada). Ejecutar
-- periodicamente (p. ej. cada semana) y tras cada migracion.
-- Cubre: QA-35 (stock, duplicidades), QA-55 (direccion unica) y QA-25
-- (ventas huerfanas). Todo lo que devuelva filas hay que revisarlo a mano.
-- ============================================================================

-- ============================================================================
-- A. STOCK (QA-35): producto.stock debe coincidir con inventario.stock_actual
-- ============================================================================
-- A1. Descuadres stock (esperado: 0 filas).
SELECT 'A1_stock_descuadre' AS comprobacion,
       p.id_producto, p.nombre, p.stock AS producto_stock,
       i.stock_actual AS inventario_stock_actual,
       (p.stock - i.stock_actual) AS diferencia
FROM producto p
JOIN inventario i ON i.id_producto = p.id_producto
WHERE p.stock <> i.stock_actual;

-- A2. Productos sin fila en inventario (esperado: 0 filas).
SELECT 'A2_producto_sin_inventario' AS comprobacion, p.id_producto, p.nombre
FROM producto p
LEFT JOIN inventario i ON i.id_producto = p.id_producto
WHERE i.id_producto IS NULL;

-- A3. Filas de inventario sin producto (esperado: 0 filas).
SELECT 'A3_inventario_sin_producto' AS comprobacion, i.id_inventario, i.id_producto
FROM inventario i
LEFT JOIN producto p ON p.id_producto = i.id_producto
WHERE p.id_producto IS NULL;

-- A4. Resumen: cuantos productos y cuantos descuadres.
SELECT 'A4_resumen_stock' AS comprobacion,
       (SELECT COUNT(*) FROM producto) AS productos,
       (SELECT COUNT(*) FROM inventario) AS inventario_filas,
       (SELECT COUNT(*) FROM producto p
        JOIN inventario i ON i.id_producto = p.id_producto
        WHERE p.stock <> i.stock_actual) AS descuadres;

-- ============================================================================
-- B. DIRECCIONES (QA-55): una sola fuente (direccion); pedido y envio
--    referencian la MISMA id_direccion; una sola principal por usuario.
-- ============================================================================
-- B1. Usuarios con mas de una direccion principal (esperado: 0 filas).
SELECT 'B1_multi_principal' AS comprobacion, id_usuario,
       COUNT(*) AS principales, GROUP_CONCAT(id_direccion) AS ids
FROM direccion WHERE es_principal = 1
GROUP BY id_usuario HAVING COUNT(*) > 1;

-- B2. Pedidos delivery sin id_direccion (esperado: 0 filas).
SELECT 'B2_pedido_delivery_sin_direccion' AS comprobacion,
       id_pedido, codigo_pedido, id_usuario, canal, tipo_entrega, fecha
FROM pedido
WHERE tipo_entrega = 'delivery' AND id_direccion IS NULL;

-- B3. Envios delivery sin id_direccion o con una distinta a la del pedido
--     (esperado: 0 filas).
SELECT 'B3_envio_direccion_divergente' AS comprobacion,
       ed.id_envio, ed.id_pedido, ed.id_direccion AS envio_id_direccion,
       p.id_direccion AS pedido_id_direccion
FROM envio_delivery ed
JOIN pedido p ON p.id_pedido = ed.id_pedido
WHERE ed.id_direccion IS NULL OR ed.id_direccion <> p.id_direccion;

-- B4. Direcciones duplicadas del mismo usuario (misma calle+numero+distrito,
--     activas): la venta no debe duplicar la fila si es identica
--     (esperado: 0 filas).
SELECT 'B4_direccion_duplicada' AS comprobacion, id_usuario, calle, numero,
       distrito, COUNT(*) AS veces, GROUP_CONCAT(id_direccion) AS ids
FROM direccion
WHERE activo = 1
GROUP BY id_usuario, calle, numero, distrito
HAVING COUNT(*) > 1;

-- ============================================================================
-- C. INTEGRIDAD REFERENCIAL (QA-25) Y METODOS DE PAGO
-- ============================================================================
-- C1. Ventas huerfanas (esperado: 0 filas). Si hay, ver MIGRACION_CORREGIDA.sql.
SELECT 'C1_venta_huerfana' AS comprobacion, v.id_venta, v.id_pedido,
       v.numero_comprobante, v.total, v.fecha
FROM venta v
LEFT JOIN pedido p ON p.id_pedido = v.id_pedido
WHERE p.id_pedido IS NULL;

-- C2. Comprobantes duplicados (numero_comprobante, tipo_comprobante).
SELECT 'C2_comprobante_duplicado' AS comprobacion,
       numero_comprobante, tipo_comprobante, COUNT(*) AS veces
FROM venta
GROUP BY numero_comprobante, tipo_comprobante HAVING COUNT(*) > 1;

-- C3. Pedidos con texto de metodo de pago sin id_metodo resuelto.
SELECT 'C3_pedido_sin_id_metodo' AS comprobacion, id_pedido, codigo_pedido,
       metodo_pago, id_metodo
FROM pedido
WHERE id_metodo IS NULL AND metodo_pago IS NOT NULL AND metodo_pago <> '';

-- C4. Metodos de pago: deben ser solo efectivo, Yape y tarjeta activos;
--     Plin/Transferencia inactivos (o ausentes en instalaciones nuevas).
SELECT 'C4_metodo_pago' AS comprobacion, id_metodo, nombre, activo,
       requiere_comprobante
FROM metodo_pago ORDER BY id_metodo;

-- C5. SMTP en BD: debe ser NULL (QA-20).
SELECT 'C5_smtp_en_bd' AS comprobacion, id_config,
       (smtp_user IS NOT NULL) AS tiene_smtp_user,
       (smtp_pass IS NOT NULL) AS tiene_smtp_pass
FROM configuracion_correo
WHERE smtp_user IS NOT NULL OR smtp_pass IS NOT NULL;
