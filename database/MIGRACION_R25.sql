-- ============================================================================
-- La Caserita - database/MIGRACION_R25.sql  (Ronda 25, 2026-11-08)
-- Limpieza de columnas confusas/redundantes del esquema (QA-135 a QA-148).
-- Para aplicar SOBRE LA BASE DE DATOS VIVA (la que tiene los pedidos
-- #00002-#00004 y los 7 usuarios). NO es para una instalacion nueva: para
-- eso esta la-caserita-corregida-db.sql, que ya trae el esquema limpio.
--
-- ANTES DE NADA: HACER RESPALDO COMPLETO desde phpMyAdmin (Exportar).
-- Si algo falla a mitad, restaurar el respaldo y avisar.
--
-- QUE SE PIERDE: las columnas que se borran estan vacias o muertas en la
-- BD viva, asi que no se pierde dato util:
--   - producto.imagen_url: NULL en todos los productos (QA-135).
--   - metodo_pago.codigo_qr: solo guardaba la ruta del QR de Yape
--     (uploads/qr/qr_yape.svg), que nunca se muestra en la tienda
--     (QA-136). El archivo queda huerfano; no se borra aqui.
--   - pago_verificacion.captura_voucher: vacio en las filas Yape
--     (QA-137; Yape se verifica con codigo de 6 digitos + celular).
--   - configuracion_correo.smtp_*: el SMTP vive SOLO en el .env desde
--     QA-20; la clave real de Gmail sigue habiendo que ROTARLA en
--     Google (QA-07). Borrar las columnas no rota la clave.
--   - direccion.departamento/provincia: valores fijos (Lambayeque/
--     Chiclayo) que nadie pide (QA-140).
--   - direccion.telefono_contacto: siempre NULL; ningun formulario lo
--     escribe (QA-140).
--   - direccion.distrito (texto): se resuelve por id_distrito ->
--     distrito_delivery.nombre (QA-141).
--   - pedido.metodo_pago (texto): se resuelve por id_metodo ->
--     metodo_pago.nombre (QA-142).
--   - pedido.fecha_pedido: duplicado de pedido.fecha (QA-143).
--   - categoria.id_momento: se resuelve por id_grupo ->
--     grupo_momento.id_momento (QA-144).
--   - producto.id_grupo: se resuelve por id_categoria ->
--     categoria.id_grupo (QA-145).
--   - producto.nombre: identico a producto.titulo en los 34 productos
--     (QA-146).
--   - reposicion.proveedor (texto): se resuelve por id_proveedor ->
--     proveedor.razon_social (QA-147). ANTES de borrar, el UPDATE de
--     abajo copia el texto a la FK cuando el nombre coincide con un
--     proveedor registrado; los textos que no coincidan con ninguno se
--     pierden (quedan como 'Proveedor Ocasional' / 'Proveedor
--     Desconocido' en las vistas).
--   - pedido_pago.metodo (texto): pasa a id_metodo (FK) (QA-148). El
--     UPDATE de abajo rellena la FK desde el texto antes de borrarlo.
--
-- QUE NO SE TOCA EN ESTA MIGRACION (a proposito):
--   - pedido.direccion_envio (QA-149): es la INSTANTANEA de la
--     direccion del pedido; si el cliente cambia su direccion guardada,
--     el pedido debe conservar la que tenia. No se borra.
--   - producto.stock (QA-150): duplicado con inventario.stock_actual,
--     pero NO se quita en esta ronda: inventario esta vacio en el
--     respaldo y hay productos sin fila de inventario (el codigo lo
--     contempla con COALESCE), asi que todo el stock vive hoy en
--     producto.stock. Quitarlo exige crear la fila de inventario para
--     cada producto y tocar los 7 escritores y los ~30 lectores,
--     incluidos los descuentos atomicos de la R22 y el POS.
--
-- COMPATIBILIDAD: usa DROP COLUMN IF EXISTS (MariaDB 10.0.2+, la BD
-- viva es MariaDB 10.4.32 en XAMPP). Si se aplica sobre MySQL 8, quitar
-- los IF EXISTS.
-- ============================================================================

USE `lacaserita_db`;

-- ----------------------------------------------------------------------------
-- QA-135: producto.imagen_url (una sola columna por imagen: imagen, imagen_2,
-- imagen_3, imagen_4; cada una guarda una direccion URL o ruta).
-- ----------------------------------------------------------------------------
ALTER TABLE `producto` DROP COLUMN IF EXISTS `imagen_url`;

-- ----------------------------------------------------------------------------
-- QA-136: metodo_pago.codigo_qr (dato muerto: nunca se muestra).
-- ----------------------------------------------------------------------------
ALTER TABLE `metodo_pago` DROP COLUMN IF EXISTS `codigo_qr`;

-- ----------------------------------------------------------------------------
-- QA-137: pago_verificacion.captura_voucher (ningun metodo activo sube
-- comprobante; Yape se verifica con codigo + celular).
-- ----------------------------------------------------------------------------
ALTER TABLE `pago_verificacion` DROP COLUMN IF EXISTS `captura_voucher`;

-- ----------------------------------------------------------------------------
-- QA-138: SMTP fuera de la BD (las 5 columnas). El SMTP vive SOLO en .env.
-- ----------------------------------------------------------------------------
ALTER TABLE `configuracion_correo`
  DROP COLUMN IF EXISTS `smtp_host`,
  DROP COLUMN IF EXISTS `smtp_port`,
  DROP COLUMN IF EXISTS `smtp_user`,
  DROP COLUMN IF EXISTS `smtp_pass`,
  DROP COLUMN IF EXISTS `smtp_seguridad`;

-- ----------------------------------------------------------------------------
-- QA-139: distrito_delivery, solo los 5 activos. Borra solo las filas
-- inactivas que NO esten referenciadas por ninguna direccion (pedido no
-- tiene id_distrito: solo direccion.id_distrito referencia esta tabla).
-- Los pedidos en vivo son de La Victoria / Chiclayo, dentro de las 5.
-- ----------------------------------------------------------------------------
DELETE FROM `distrito_delivery`
WHERE `activo` = 0
  AND `id_distrito` NOT IN (SELECT `id_distrito` FROM `direccion` WHERE `id_distrito` IS NOT NULL);

-- ----------------------------------------------------------------------------
-- QA-140: direccion.departamento, provincia, telefono_contacto.
-- ----------------------------------------------------------------------------
ALTER TABLE `direccion`
  DROP COLUMN IF EXISTS `departamento`,
  DROP COLUMN IF EXISTS `provincia`,
  DROP COLUMN IF EXISTS `telefono_contacto`;

-- ----------------------------------------------------------------------------
-- QA-140 (discrepancia lote/manzana): la BD VIVA tiene `lote` y `manzana`
-- como DOS columnas, pero el codigo y el respaldo usan UNA sola columna
-- `lote_manzana`. Este procedimiento crea lote_manzana SOLO si no existe
-- y hay lote+manzana, la rellena con el contenido combinado y luego
-- borra las dos. Si la tabla ya tiene lote_manzana, NO HACE NADA.
-- El formato combinado es "lote manzana" separados por un espacio; si
-- los valores reales usan otro formato (p. ej. "Lt 5 Mz A"), revisar
-- una fila despues de aplicar y ajustar a mano.
-- ----------------------------------------------------------------------------
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS `migrar_lote_manzana_r25`()
BEGIN
  DECLARE v_tiene_lote INT DEFAULT 0;
  DECLARE v_tiene_manzana INT DEFAULT 0;
  DECLARE v_tiene_lote_manzana INT DEFAULT 0;

  SELECT COUNT(*) INTO v_tiene_lote FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'direccion' AND COLUMN_NAME = 'lote';
  SELECT COUNT(*) INTO v_tiene_manzana FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'direccion' AND COLUMN_NAME = 'manzana';
  SELECT COUNT(*) INTO v_tiene_lote_manzana FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'direccion' AND COLUMN_NAME = 'lote_manzana';

  IF v_tiene_lote_manzana = 0 AND v_tiene_lote = 1 AND v_tiene_manzana = 1 THEN
    SET @sql = 'ALTER TABLE `direccion` ADD COLUMN `lote_manzana` VARCHAR(30) DEFAULT NULL AFTER `numero`';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

    SET @sql = 'UPDATE `direccion` SET `lote_manzana` = NULLIF(TRIM(CONCAT_WS('' '', NULLIF(`lote`, ''''), NULLIF(`manzana`, ''''))), '''') WHERE `lote_manzana` IS NULL';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

    SET @sql = 'ALTER TABLE `direccion` DROP COLUMN `lote`, DROP COLUMN `manzana`';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;
END //
DELIMITER ;
CALL `migrar_lote_manzana_r25`();
DROP PROCEDURE IF EXISTS `migrar_lote_manzana_r25`;

-- ----------------------------------------------------------------------------
-- QA-141: direccion.distrito (texto) -> se resuelve por id_distrito.
-- ----------------------------------------------------------------------------
ALTER TABLE `direccion` DROP COLUMN IF EXISTS `distrito`;

-- ----------------------------------------------------------------------------
-- QA-142: pedido.metodo_pago (texto) -> se resuelve por id_metodo.
-- ----------------------------------------------------------------------------
ALTER TABLE `pedido` DROP COLUMN IF EXISTS `metodo_pago`;

-- ----------------------------------------------------------------------------
-- QA-143: pedido.fecha_pedido -> queda solo pedido.fecha (la canonica).
-- ----------------------------------------------------------------------------
ALTER TABLE `pedido` DROP COLUMN IF EXISTS `fecha_pedido`;

-- ----------------------------------------------------------------------------
-- QA-144: categoria.id_momento -> se resuelve por id_grupo.
-- (La FK hay que quitarla antes que la columna.)
-- ----------------------------------------------------------------------------
ALTER TABLE `categoria` DROP FOREIGN KEY `fk_cat_momento`;
ALTER TABLE `categoria` DROP COLUMN IF EXISTS `id_momento`;

-- ----------------------------------------------------------------------------
-- QA-145: producto.id_grupo -> se resuelve por id_categoria.
-- (La FK hay que quitarla antes que la columna.)
-- ----------------------------------------------------------------------------
ALTER TABLE `producto` DROP FOREIGN KEY `fk_prod_grupo`;
ALTER TABLE `producto` DROP COLUMN IF EXISTS `id_grupo`;

-- ----------------------------------------------------------------------------
-- QA-146: producto.nombre -> queda solo producto.titulo.
-- ----------------------------------------------------------------------------
ALTER TABLE `producto` DROP COLUMN IF EXISTS `nombre`;

-- ----------------------------------------------------------------------------
-- QA-147: reposicion.proveedor (texto) -> se resuelve por id_proveedor.
-- Primero se intenta copiar el texto a la FK cuando el nombre coincide
-- con un proveedor registrado (razon_social exacta).
-- ----------------------------------------------------------------------------
UPDATE `reposicion` r
  JOIN `proveedor` pv ON pv.`razon_social` = r.`proveedor`
  SET r.`id_proveedor` = pv.`id_proveedor`
WHERE r.`id_proveedor` IS NULL
  AND r.`proveedor` IS NOT NULL
  AND r.`proveedor` <> '';
ALTER TABLE `reposicion` DROP COLUMN IF EXISTS `proveedor`;

-- ----------------------------------------------------------------------------
-- QA-148: pedido_pago.metodo (texto) -> id_metodo (FK).
-- 1) Se crea la columna. 2) Se rellena desde el texto. 3) Se borra el
-- texto y se crea la FK. Claves conocidas: efectivo=1, Yape=2, Plin=3,
-- tarjeta=4 (ids de metodo_pago en esta instalacion).
-- ----------------------------------------------------------------------------
ALTER TABLE `pedido_pago` ADD COLUMN IF NOT EXISTS `id_metodo` INT(11) DEFAULT NULL AFTER `id_pedido`;
UPDATE `pedido_pago` SET `id_metodo` = 1 WHERE `id_metodo` IS NULL AND LOWER(`metodo`) = 'efectivo';
UPDATE `pedido_pago` SET `id_metodo` = 2 WHERE `id_metodo` IS NULL AND LOWER(`metodo`) IN ('yape', 'yape_plin');
UPDATE `pedido_pago` SET `id_metodo` = 3 WHERE `id_metodo` IS NULL AND LOWER(`metodo`) = 'plin';
UPDATE `pedido_pago` SET `id_metodo` = 4 WHERE `id_metodo` IS NULL AND LOWER(`metodo`) = 'tarjeta';
ALTER TABLE `pedido_pago` DROP COLUMN IF EXISTS `metodo`;
ALTER TABLE `pedido_pago` ADD KEY `fk_pago_metodo` (`id_metodo`);
ALTER TABLE `pedido_pago` ADD CONSTRAINT `fk_pago_metodo` FOREIGN KEY (`id_metodo`) REFERENCES `metodo_pago` (`id_metodo`) ON DELETE SET NULL;

-- ----------------------------------------------------------------------------
-- Verificacion rapida tras aplicar (deben dar 0 filas):
--   SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
--     AND COLUMN_NAME IN ('imagen_url','codigo_qr','captura_voucher','smtp_host',
--       'smtp_port','smtp_user','smtp_pass','smtp_seguridad','departamento',
--       'provincia','telefono_contacto','distrito','metodo_pago','fecha_pedido',
--       'id_momento','nombre','proveedor','metodo')
--     AND TABLE_NAME IN ('producto','metodo_pago','pago_verificacion',
--       'configuracion_correo','direccion','pedido','categoria','reposicion','pedido_pago');
--   SELECT COUNT(*) FROM distrito_delivery WHERE activo = 0;
--   SELECT COUNT(*) FROM pedido_pago WHERE id_metodo IS NULL;
-- ----------------------------------------------------------------------------
