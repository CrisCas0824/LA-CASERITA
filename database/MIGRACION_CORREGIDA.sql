-- ============================================================================
-- La Caserita - database/MIGRACION_CORREGIDA.sql
-- Migracion para aplicar sobre una BASE DE DATOS EXISTENTE, SIN borrar datos.
-- Reune y corrige: QA-25 (FK venta->pedido), QA-34 (ids de metodo_pago por
-- subconsulta), QA-53 (indices redundantes), QA-20 (smtp_pass a NULL),
-- QA-28 (deriva distrito_delivery) y QA-55 (direccion unica / envio_delivery).
-- ----------------------------------------------------------------------------
-- REQUISITOS ANTES DE EJECUTAR:
--   1. RESPALDO COMPLETO de la BD (mysqldump) y verificar que restaura.
--   2. Ejecutar en horario sin ventas activas; cerrar las cajas abiertas o
--      avisar a los cajeros (la migracion no toca sesiones, pero evita
--      escribir mientras se migran las FK).
--   3. Ejecutar con un usuario MySQL con permisos ALTER, INDEX, UPDATE.
--   4. Es REITERABLE: cada paso consulta information_schema antes de actuar;
--      se puede ejecutar varias veces sin efectos secundarios.
--   5. NO es para instalaciones nuevas: para una BD vacia usar
--      database/lacaserita_db_CORREGIDA.sql (que ya trae todo esto).
--   6. NUNCA ejecutar sobre la BD viva el archivo lacaserita_db_CORREGIDA.sql
--      ni schema.sql como "restore": son para BD nuevas (ver su cabecera).
-- ----------------------------------------------------------------------------
-- Si algun paso se salta (SELECT 1), leer el diagnostico previo: el motivo
-- esta en los SELECT de verificacion del final y en los comentarios.
-- ============================================================================

-- ============================================================================
-- PASO 0. DIAGNOSTICO PREVIO (solo lectura; revisar la salida antes de seguir)
-- ============================================================================
-- 0a. Ventas huerfanas: impiden la FK venta->pedido (QA-25). Si hay filas,
--     el paso 4 se salta solo; archivarlas primero (ver bloque comentado
--     en el paso 4) y re-ejecutar esta migracion.
SELECT '0a_ventas_huerfanas' AS comprobacion, COUNT(*) AS filas
FROM venta v LEFT JOIN pedido p ON p.id_pedido = v.id_pedido
WHERE p.id_pedido IS NULL;

-- 0b. Comprobantes duplicados (numero_comprobante, tipo_comprobante).
--     Si hay filas, NO se puede crear el UNIQUE opcional del paso 9.
SELECT '0b_comprobantes_duplicados' AS comprobacion, COUNT(*) AS filas
FROM (SELECT numero_comprobante, tipo_comprobante, COUNT(*) c
      FROM venta GROUP BY numero_comprobante, tipo_comprobante HAVING c > 1) d;

-- 0c. Usuarios con mas de una direccion principal (QA-55). El paso 1 las
--     resuelve quedandose con la mas reciente (mayor id_direccion).
SELECT '0c_usuarios_multi_principal' AS comprobacion, COUNT(*) AS filas
FROM (SELECT id_usuario FROM direccion WHERE es_principal = 1
      GROUP BY id_usuario HAVING COUNT(*) > 1) d;

-- 0d. Envios delivery sin id_direccion (QA-55). El paso 3 los rellena desde
--     el pedido cuando este la tiene.
SELECT '0d_envios_sin_id_direccion' AS comprobacion, COUNT(*) AS filas
FROM envio_delivery WHERE id_direccion IS NULL;

-- 0e. Pedidos delivery (WEB) sin id_direccion: no se pueden rellenar solos;
--     son pedidos antiguos o de recojo mal clasificados. Revisar a mano.
SELECT '0e_pedidos_delivery_sin_direccion' AS comprobacion, COUNT(*) AS filas
FROM pedido WHERE canal = 'WEB' AND tipo_entrega = 'delivery' AND id_direccion IS NULL;

-- ============================================================================
-- PASO 1. QA-55: una sola direccion principal por usuario.
-- Se conserva la principal mas reciente (mayor id_direccion); las demas
-- pasan a es_principal = 0. No borra ninguna direccion.
-- ============================================================================
UPDATE direccion d
JOIN (
    SELECT id_usuario, MAX(id_direccion) AS conservar_id
    FROM direccion
    WHERE es_principal = 1
    GROUP BY id_usuario
    HAVING COUNT(*) > 1
) k ON k.id_usuario = d.id_usuario
SET d.es_principal = 0
WHERE d.es_principal = 1 AND d.id_direccion <> k.conservar_id;

-- Columna generada + UNIQUE (mismo patron que sesion_caja.usuario_sesion_abierta).
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'direccion'
       AND COLUMN_NAME = 'usuario_principal') = 0,
    'ALTER TABLE direccion ADD COLUMN usuario_principal INT GENERATED ALWAYS AS (CASE WHEN es_principal = 1 THEN id_usuario ELSE NULL END) STORED',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'direccion'
       AND INDEX_NAME = 'uq_direccion_principal_usuario') = 0,
    'CREATE UNIQUE INDEX uq_direccion_principal_usuario ON direccion (usuario_principal)',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- PASO 2. QA-55: envio_delivery referencia la misma direccion del pedido.
-- ============================================================================
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'envio_delivery'
       AND COLUMN_NAME = 'id_direccion') = 0,
    'ALTER TABLE envio_delivery ADD COLUMN id_direccion INT DEFAULT NULL AFTER id_repartidor',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Relleno desde el pedido (pedido.id_direccion ya tiene FK a direccion, asi
-- que los valores copiados existen). No toca los envios que ya la tienen.
UPDATE envio_delivery ed
JOIN pedido p ON p.id_pedido = ed.id_pedido
SET ed.id_direccion = p.id_direccion
WHERE ed.id_direccion IS NULL AND p.id_direccion IS NOT NULL;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE()
       AND TABLE_NAME = 'envio_delivery'
       AND CONSTRAINT_NAME = 'fk_envio_direccion') = 0,
    'ALTER TABLE envio_delivery ADD CONSTRAINT fk_envio_direccion FOREIGN KEY (id_direccion) REFERENCES direccion (id_direccion) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- PASO 3. QA-34: completar pedido.id_metodo en pedidos antiguos con
-- subconsulta a metodo_pago (sin literales 1-5). Solo para BDs existentes.
-- Plin y Transferencia NO se mapean: son metodos retirados; esos pedidos
-- quedan con id_metodo NULL y se listan en la verificacion final.
-- ============================================================================
UPDATE pedido
SET id_metodo = CASE
    WHEN LOWER(metodo_pago) LIKE '%yape%'
        THEN (SELECT id_metodo FROM metodo_pago WHERE LOWER(nombre) LIKE '%yape%' LIMIT 1)
    WHEN LOWER(metodo_pago) LIKE '%tarjeta%'
        THEN (SELECT id_metodo FROM metodo_pago WHERE LOWER(nombre) LIKE '%tarjeta%' LIMIT 1)
    WHEN LOWER(metodo_pago) LIKE '%efectivo%'
        THEN (SELECT id_metodo FROM metodo_pago WHERE LOWER(nombre) LIKE '%efectivo%' LIMIT 1)
    ELSE id_metodo
END
WHERE id_metodo IS NULL AND metodo_pago IS NOT NULL AND metodo_pago <> '';

-- ============================================================================
-- PASO 4. QA-25: FK venta -> pedido (ON DELETE RESTRICT).
-- Solo se crea si NO hay ventas huerfanas. Si el diagnostico 0a tenia filas,
-- este paso se salta solo: archivar primero las huerfanas y re-ejecutar.
-- ----------------------------------------------------------------------------
-- Archivo sugerido (NO se ejecuta aqui; hacerlo a mano y con respaldo):
--   CREATE TABLE IF NOT EXISTS venta_huerfana_archivo LIKE venta;
--   INSERT INTO venta_huerfana_archivo
--     SELECT v.* FROM venta v
--     LEFT JOIN pedido p ON p.id_pedido = v.id_pedido
--     WHERE p.id_pedido IS NULL;
--   DELETE v FROM venta v
--     LEFT JOIN pedido p ON p.id_pedido = v.id_pedido
--     WHERE p.id_pedido IS NULL;
--   -- La venta huerfana conocida es id_venta=15, id_pedido=25 (pedido 25
--   -- inexistente; pedido salta del 24 al 26). NO inventar el pedido 25.
-- ============================================================================
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE()
       AND TABLE_NAME = 'venta'
       AND CONSTRAINT_NAME = 'fk_venta_pedido') = 0
    AND (SELECT COUNT(*) FROM venta v
         LEFT JOIN pedido p ON p.id_pedido = v.id_pedido
         WHERE p.id_pedido IS NULL) = 0,
    'ALTER TABLE venta ADD CONSTRAINT fk_venta_pedido FOREIGN KEY (id_pedido) REFERENCES pedido (id_pedido) ON DELETE RESTRICT',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- PASO 5. QA-53: eliminar indices redundantes (ya cubiertos por los UNIQUE).
-- ============================================================================
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuario'
       AND INDEX_NAME = 'idx_usuario_correo') > 0,
    'ALTER TABLE usuario DROP INDEX idx_usuario_correo',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'producto'
       AND INDEX_NAME = 'idx_producto_codigo_barras') > 0,
    'ALTER TABLE producto DROP INDEX idx_producto_codigo_barras',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- PASO 6. QA-20 (solo-BD): la contrasena SMTP sale de la BD.
-- smtp_pass y smtp_user quedan a NULL; el correo se configura SOLO por .env
-- (MailHelper.php ya no lee configuracion_correo). ROTAR la contrasena SMTP
-- actual en el proveedor: la anterior estuvo expuesta en volcados.
-- ============================================================================
UPDATE configuracion_correo
SET smtp_pass = NULL, smtp_user = NULL
WHERE smtp_pass IS NOT NULL OR smtp_user IS NOT NULL;

-- ============================================================================
-- PASO 7. Metodos de pago (decision del usuario): sin Plin/Transferencia.
-- Se DESACTIVAN (no se borran: pedido y pago_verificacion pueden
-- referenciarlos por FK). Yape queda con requiere_comprobante=1 (voucher
-- Por Verificar online; en POS lo verifica el cajero). Efectivo y tarjeta
-- se conservan. numero_cuenta/titular NO se tocan en la BD viva: son el
-- numero de cuenta del comercio y hacen falta para cobrar por Yape.
-- ============================================================================
UPDATE metodo_pago
SET activo = 0, codigo_qr = NULL
WHERE LOWER(nombre) LIKE '%plin%' OR LOWER(nombre) LIKE '%transfer%';

UPDATE metodo_pago
SET requiere_comprobante = 1
WHERE LOWER(nombre) LIKE '%yape%';

-- ============================================================================
-- PASO 8. QA-28: corregir la deriva de distrito_delivery hacia schema.sql
-- (nombre VARCHAR(80), orden DEFAULT 0). Solo si los datos lo permiten.
-- ============================================================================
SET @sql = IF(
    (SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'distrito_delivery'
       AND COLUMN_NAME = 'nombre') <> 80
    AND (SELECT COALESCE(MAX(CHAR_LENGTH(nombre)), 0) FROM distrito_delivery) <= 80,
    'ALTER TABLE distrito_delivery MODIFY COLUMN nombre VARCHAR(80) NOT NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'distrito_delivery'
       AND COLUMN_NAME = 'orden') <> '0',
    'ALTER TABLE distrito_delivery MODIFY COLUMN orden INT NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- PASO 9. OPCIONAL (NO se ejecuta; pendiente documentado QA-35).
-- UNIQUE(numero_comprobante, tipo_comprobante) en venta: solo si el
-- diagnostico 0b es 0. Descomentar y ejecutar aparte tras revisarlo.
-- ============================================================================
-- SELECT numero_comprobante, tipo_comprobante, COUNT(*) AS repetidos
-- FROM venta GROUP BY numero_comprobante, tipo_comprobante HAVING repetidos > 1;
-- ALTER TABLE venta ADD UNIQUE KEY uq_venta_comprobante (numero_comprobante, tipo_comprobante);

-- ============================================================================
-- VERIFICACION FINAL (leer la salida; todo debe ser coherente con lo esperado)
-- ============================================================================
-- FK venta->pedido creada (1 = si; 0 = no: revisar ventas huerfanas, paso 0a).
SELECT 'verif_fk_venta_pedido' AS comprobacion,
       COUNT(*) AS existe
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND TABLE_NAME = 'venta' AND CONSTRAINT_NAME = 'fk_venta_pedido';

-- FK envio_delivery->direccion creada.
SELECT 'verif_fk_envio_direccion' AS comprobacion,
       COUNT(*) AS existe
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND TABLE_NAME = 'envio_delivery' AND CONSTRAINT_NAME = 'fk_envio_direccion';

-- Unique de principal unica creada.
SELECT 'verif_uq_principal' AS comprobacion,
       COUNT(*) AS existe
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'direccion' AND INDEX_NAME = 'uq_direccion_principal_usuario';

-- Metodos de pago tras la limpieza (Plin/Transferencia deben salir activo=0).
SELECT id_metodo, nombre, activo, requiere_comprobante FROM metodo_pago ORDER BY id_metodo;

-- SMTP en BD (ambos deben ser NULL).
SELECT 'verif_smtp_null' AS comprobacion,
       COUNT(*) AS filas_con_credencial
FROM configuracion_correo WHERE smtp_pass IS NOT NULL OR smtp_user IS NOT NULL;

-- Pedidos antiguos con texto de metodo sin resolver (Plin/Transferencia).
SELECT 'verif_pedidos_sin_id_metodo' AS comprobacion, COUNT(*) AS filas
FROM pedido WHERE id_metodo IS NULL AND metodo_pago IS NOT NULL AND metodo_pago <> '';
