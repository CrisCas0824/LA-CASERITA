-- ============================================================================
-- La Caserita - lacaserita_db_CORREGIDA.sql
-- Esquema limpio + seed desde el dump lacaserita_db.sql del 2026-10-24.
-- Generado a partir de database/schema.sql (corregido) + dump, con las
-- correcciones QA-25, QA-27, QA-35, QA-53 y QA-20 (solo-BD).
-- ============================================================================
-- !!!!! ADVERTENCIAS - LEER ANTES DE IMPORTAR !!!!!
-- 1. ESTO NO ES UN RESTORE DE LA BASE DE DATOS VIVA. La BD viva es MAS NUEVA
--    que el dump del 2026-10-24: la captura del usuario muestra 7 usuarios
--    (ids 1,2,3,4,5,6,8) y el dump solo trae 6 (falta el id 8, cliente2).
--    Importar este archivo SOBRE la BD viva la SOBRESCRIBIRIA con datos
--    viejos y PERDERIA el usuario 8 y todo lo creado despues del 2026-10-24.
--    Usar SOLO en una base de datos NUEVA y VACIA (o de pruebas).
--    Para actualizar una BD existente SIN borrar datos usar
--    database/MIGRACION_CORREGIDA.sql (ALTERs con guarda information_schema).
-- 2. HACER RESPALDO ANTES de cualquier importacion. Nunca importar
--    schema.sql / lacaserita_db_CORREGIDA.sql sobre una BD con datos
--    (vease docs/DESPLIEGUE.md).
-- 3. SIN SECRETOS: no hay contrasenas, hashes, tokens ni claves en este
--    archivo. Los 6 usuarios seed quedan con password NULL: NO pueden entrar
--    con contrasena hasta fijarla por CLI (vease
--    database/SEED_ADMIN_POR_CLI.md). Los 2 usuarios solo-Google conservan
--    su google_id y entran por Google Sign-In. Rotar la contrasena SMTP:
--    en configuracion_correo smtp_user y smtp_pass quedan a NULL y el correo
--    solo se configura por .env (MailHelper ya no lee la BD: QA-20).
-- 4. METODOS DE PAGO (regla POS vs ecommerce, decision del usuario):
--    - Yape (id 2): activo, requiere_comprobante=1. Online queda
--      "Por Verificar" hasta aprobacion manual; en POS lo verifica el
--      cajero en la venta (codigo/voucher + id_cajero en pedido).
--    - Tarjeta (id 4): activa. Online SOLO por MercadoPago (tokenizacion,
--      sin PAN/CVV al servidor propio); en POS por terminal fisico en
--      mostrador, NUNCA por MercadoPago online.
--    - Efectivo al recibir (id 1): activo SOLO para POS (ventas en tienda).
--      NO se ofrece en el checkout online (efectivo-contra-entrega fuera).
--    - Plin (id 3) y Transferencia Bancaria (id 5): ELIMINADOS del seed
--      (ya inactivos en el dump; fuera del checkout por decision del usuario).
--      Los ids 3 y 5 quedan libres y NO se reutilizan.
--    - numero_cuenta y titular quedan a NULL: son datos de cuenta del
--      comercio; se reintroducen por el admin tras la instalacion.
--    - El QR de Yape es uploads/qr/qr_yape.svg (el archivo existe en la
--      copia). El QR de Plin (uploads/qr/qr_plin.svg) se ELIMINO de la copia.
-- 5. VENTA HUERFANA (QA-25): en los 4 respaldos del 2026-10-19 existia la
--    venta id_venta=15 con id_pedido=25, y el pedido 25 NO existe (pedido
--    salta del 24 al 26). Esa fila NO esta en el dump del 2026-10-24 (venta
--    vacia) y NO se siembra aqui: no se inventa el pedido 25. La FK nueva
--    venta.id_pedido -> pedido.id_pedido ON DELETE RESTRICT impide que se
--    vuelva a crear una venta huerfana. Si la BD viva aun la tiene, archivarla
--    antes de aplicar MIGRACION_CORREGIDA.sql (ver su cabecera).
-- 6. SESIONES DE CAJA: el dump trae 2 sesiones (1 cerrada y 1 abierta) que
--    NO se siembran: contienen tokens de emparejamiento y son estado en
--    caliente. Las sesiones se abren de nuevo tras instalar. La sesion 10
--    del admin (abierta 2026-10-01) y la 12 del cajero son de la BD VIVA,
--    no de este dump: se cierran con database/CERRAR_SESION_CAJA_10.sql.
-- 7. NORMALIZACION '' -> NULL: los '' del dump en columnas anulables pasan
--    a NULL (producto.descripcion, usuario.telefono, metodo_pago.descripcion).
--    No se invento ningun dato personal: lo que no tenia dato real queda NULL.
-- 8. Tablas vacias en el dump (10) y por tanto vacias en el seed:
--    detalle_pedido, direccion, envio_delivery, kardex, movimiento_caja,
--    pago_verificacion, pedido, pedido_pago, reposicion, venta.
--    (La preferencia del usuario por "la BD anterior sin cosas vacias" se
--    cumple en estructura: el esquema es el mismo, sin campos vacios
--    incoherentes; las 10 tablas vacias son tablas de movimientos, vacias
--    por fecha de corte, no por diseno.)
-- 9. Stock: en el dump producto.stock == inventario.stock_actual en los
--    34/34 productos (0 descuadres). Verificacion periodica en
--    database/diagnostico_integridad.sql (QA-35).
-- 10. QA-55 DIRECCION UNICA (venta online): la direccion de la venta se guarda
--    UNA sola vez en `direccion` y es la misma para el pedido y el perfil:
--    `pedido.id_direccion` apunta a esa fila y `envio_delivery.id_direccion`
--    (nuevo, FK a direccion) apunta a la MISMA fila. Si el usuario no tenia
--    principal, la direccion escrita en checkout pasa a ser su principal
--    (garantizado en BD por la columna generada `usuario_principal` + UNIQUE
--    `uq_direccion_principal_usuario`: una sola principal por usuario). Si ya
--    tenia principal, la venta usa la escrita sin duplicar la fila si es
--    identica. Los textos `pedido.direccion_envio` y
--    `envio_delivery.direccion_destino` son snapshots derivados de esa fila,
--    no una segunda entrada independiente. El flujo de checkout que escribe
--    esa direccion es correccion de backend (ver docs/BASE_DATOS.md, QA-55);
--    la BD ya no permite la divergencia perfil-vs-venta.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `lacaserita_db`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `lacaserita_db`;

SET FOREIGN_KEY_CHECKS = 0;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `categoria` (
  `id_categoria` int(11) NOT NULL AUTO_INCREMENT,
  `id_momento` int(11) DEFAULT NULL,
  `id_grupo` int(11) DEFAULT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_categoria`),
  KEY `fk_cat_momento` (`id_momento`),
  KEY `fk_cat_grupo` (`id_grupo`),
  CONSTRAINT `fk_cat_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupo_momento` (`id_grupo`) ON DELETE SET NULL,
  CONSTRAINT `fk_cat_momento` FOREIGN KEY (`id_momento`) REFERENCES `momento_consumo` (`id_momento`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `configuracion_correo` (
  `id_config` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_empresa` varchar(150) NOT NULL DEFAULT 'La Caserita',
  `logo_url` varchar(255) DEFAULT 'Images/logo.png',
  `cabecera_correo_url` varchar(255) DEFAULT NULL,
  `telefono_whatsapp` varchar(30) DEFAULT '+51 987654321',
  `correo_soporte` varchar(150) DEFAULT 'contacto@lacaserita.com',
  `enlace_seguimiento` varchar(255) DEFAULT 'index.php?action=mi_cuenta',
  `direccion_fisica` varchar(255) DEFAULT 'Av. Principal 123, Lima - Perú',
  `color_primario` varchar(20) NOT NULL DEFAULT '#0d5f6e',
  `color_secundario` varchar(20) NOT NULL DEFAULT '#ff7f00',
  `smtp_host` varchar(150) DEFAULT NULL,
  `smtp_port` int(11) DEFAULT 587,
  `smtp_user` varchar(150) DEFAULT NULL,
  `smtp_pass` varchar(255) DEFAULT NULL,
  `smtp_seguridad` varchar(10) NOT NULL DEFAULT 'tls',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_config`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `configuracion_tienda` (
  `id_config` int(11) NOT NULL AUTO_INCREMENT,
  `horario_apertura` time DEFAULT NULL,
  `horario_cierre` time DEFAULT NULL,
  `delivery_activo` tinyint(1) NOT NULL DEFAULT 1,
  `delivery_costo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `delivery_gratis_desde` decimal(10,2) NOT NULL DEFAULT 0.00,
  `impuesto_porcentaje` decimal(5,2) NOT NULL DEFAULT 0.00,
  `stock_minimo_global` decimal(10,2) NOT NULL DEFAULT 5.00,
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_config`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `detalle_pedido` (
  `id_detalle` int(11) NOT NULL AUTO_INCREMENT,
  `id_pedido` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `titulo_producto` varchar(150) DEFAULT NULL,
  `unidad_medida` varchar(30) DEFAULT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `costo_unitario` decimal(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `fk_det_pedido` (`id_pedido`),
  KEY `fk_det_producto` (`id_producto`),
  CONSTRAINT `fk_det_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`) ON DELETE CASCADE,
  CONSTRAINT `fk_det_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `direccion` (
  `id_direccion` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `departamento` varchar(50) NOT NULL DEFAULT 'Lambayeque',
  `provincia` varchar(50) NOT NULL DEFAULT 'Chiclayo',
  `distrito` varchar(50) NOT NULL,
  `calle` varchar(150) NOT NULL,
  `numero` varchar(20) DEFAULT NULL,
  `lote_manzana` varchar(30) DEFAULT NULL,
  `id_distrito` int(11) DEFAULT NULL,
  `referencia` text DEFAULT NULL,
  `telefono_contacto` varchar(20) DEFAULT NULL,
  `es_principal` tinyint(1) NOT NULL DEFAULT 0,
  `usuario_principal` int(11) GENERATED ALWAYS AS (case when `es_principal` = 1 then `id_usuario` else NULL end) STORED,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_direccion`),
  UNIQUE KEY `uq_direccion_principal_usuario` (`usuario_principal`),
  KEY `fk_dir_usuario` (`id_usuario`),
  KEY `fk_dir_distrito` (`id_distrito`),
  CONSTRAINT `fk_dir_distrito` FOREIGN KEY (`id_distrito`) REFERENCES `distrito_delivery` (`id_distrito`) ON DELETE SET NULL,
  CONSTRAINT `fk_dir_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `distrito_delivery` (
  `id_distrito` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `costo_delivery` decimal(10,2) NOT NULL DEFAULT 5.00,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_distrito`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `envio_delivery` (
  `id_envio` int(11) NOT NULL AUTO_INCREMENT,
  `id_pedido` int(11) NOT NULL,
  `id_repartidor` int(11) DEFAULT NULL,
  `id_direccion` int(11) DEFAULT NULL,
  `nombre_destinatario` varchar(100) NOT NULL,
  `celular_contacto` varchar(20) NOT NULL,
  `direccion_destino` text NOT NULL,
  `referencia` text DEFAULT NULL,
  `costo_delivery` decimal(10,2) NOT NULL DEFAULT 5.00,
  `estado_delivery` enum('Pendiente','En Preparacion','Listo para Envio','En Ruta','Entregado','Fallido') NOT NULL DEFAULT 'Pendiente',
  `cobrado_por_repartidor` tinyint(1) NOT NULL DEFAULT 0,
  `liquidado_en_caja` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_asignacion` datetime DEFAULT NULL,
  `fecha_entrega` datetime DEFAULT NULL,
  `notas_entrega` text DEFAULT NULL,
  PRIMARY KEY (`id_envio`),
  UNIQUE KEY `id_pedido` (`id_pedido`),
  KEY `fk_envio_repartidor` (`id_repartidor`),
  KEY `fk_envio_direccion` (`id_direccion`),
  CONSTRAINT `fk_envio_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`) ON DELETE CASCADE,
  CONSTRAINT `fk_envio_direccion` FOREIGN KEY (`id_direccion`) REFERENCES `direccion` (`id_direccion`) ON DELETE SET NULL,
  CONSTRAINT `fk_envio_repartidor` FOREIGN KEY (`id_repartidor`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `grupo_momento` (
  `id_grupo` int(11) NOT NULL AUTO_INCREMENT,
  `id_momento` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `color` varchar(30) DEFAULT '#ff7f00',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_grupo`),
  KEY `fk_gm_momento` (`id_momento`),
  CONSTRAINT `fk_gm_momento` FOREIGN KEY (`id_momento`) REFERENCES `momento_consumo` (`id_momento`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `inventario` (
  `id_inventario` int(11) NOT NULL AUTO_INCREMENT,
  `id_producto` int(11) NOT NULL,
  `stock_actual` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) NOT NULL DEFAULT 5,
  `ubicacion` varchar(100) NOT NULL DEFAULT 'Almacén principal',
  `ultima_act` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_inventario`),
  UNIQUE KEY `id_producto` (`id_producto`),
  CONSTRAINT `fk_inv_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `kardex` (
  `id_kardex` int(11) NOT NULL AUTO_INCREMENT,
  `id_producto` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo_movimiento` enum('ENTRADA','SALIDA','AJUSTE') NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `costo_unitario` decimal(10,2) NOT NULL DEFAULT 0.00,
  `precio_unitario` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock_anterior` int(11) NOT NULL,
  `stock_actual` int(11) NOT NULL,
  `referencia_id` int(11) DEFAULT NULL,
  `referencia_tipo` varchar(50) DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_kardex`),
  KEY `fk_kardex_usuario` (`id_usuario`),
  KEY `idx_kardex_producto_fecha` (`id_producto`,`fecha`),
  CONSTRAINT `fk_kardex_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  CONSTRAINT `fk_kardex_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `metodo_pago` (
  `id_metodo` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  `codigo_qr` varchar(255) DEFAULT NULL,
  `numero_cuenta` varchar(50) DEFAULT NULL,
  `titular` varchar(100) DEFAULT NULL,
  `requiere_comprobante` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_metodo`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `momento_consumo` (
  `id_momento` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_momento`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `movimiento_caja` (
  `id_movimiento` int(11) NOT NULL AUTO_INCREMENT,
  `id_sesion` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo` enum('INGRESO','EGRESO') NOT NULL,
  `categoria` enum('insumos','servicios','proveedor','adelanto','fondo_extra','otro') NOT NULL DEFAULT 'otro',
  `monto` decimal(10,2) NOT NULL,
  `motivo` varchar(255) NOT NULL,
  `comprobante_ref` varchar(100) DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_movimiento`),
  KEY `fk_mov_sesion` (`id_sesion`),
  KEY `fk_mov_usuario` (`id_usuario`),
  CONSTRAINT `fk_mov_sesion` FOREIGN KEY (`id_sesion`) REFERENCES `sesion_caja` (`id_sesion`) ON DELETE CASCADE,
  CONSTRAINT `fk_mov_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `pago_verificacion` (
  `id_verificacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_pedido` int(11) NOT NULL,
  `id_metodo` int(11) NOT NULL,
  `codigo_operacion` varchar(50) NOT NULL,
  `celular_remitente` varchar(20) NOT NULL,
  `titular_origen` varchar(100) DEFAULT NULL,
  `captura_voucher` varchar(255) NOT NULL,
  `monto_reportado` decimal(10,2) NOT NULL,
  `estado_verificacion` enum('Pendiente','Aprobado','Rechazado') NOT NULL DEFAULT 'Pendiente',
  `id_usuario_verificador` int(11) DEFAULT NULL,
  `motivo_rechazo` varchar(255) DEFAULT NULL,
  `fecha_envio` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_verificacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_verificacion`),
  KEY `fk_verif_pedido` (`id_pedido`),
  KEY `fk_verif_metodo` (`id_metodo`),
  KEY `fk_verif_usuario` (`id_usuario_verificador`),
  KEY `idx_verif_codigo` (`codigo_operacion`),
  CONSTRAINT `fk_verif_metodo` FOREIGN KEY (`id_metodo`) REFERENCES `metodo_pago` (`id_metodo`),
  CONSTRAINT `fk_verif_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`) ON DELETE CASCADE,
  CONSTRAINT `fk_verif_usuario` FOREIGN KEY (`id_usuario_verificador`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `pedido` (
  `id_pedido` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_pedido` varchar(30) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `cliente_dni` varchar(15) DEFAULT '00000000',
  `cliente_tipo_doc` varchar(20) NOT NULL DEFAULT 'DNI',
  `cliente_nombre` varchar(150) DEFAULT 'Público General',
  `id_cajero` int(11) DEFAULT NULL,
  `id_sesion_caja` int(11) DEFAULT NULL,
  `id_metodo` int(11) DEFAULT NULL,
  `id_direccion` int(11) DEFAULT NULL,
  `canal` enum('POS','WEB') NOT NULL DEFAULT 'POS',
  `tipo_entrega` enum('tienda','delivery') NOT NULL DEFAULT 'tienda',
  `horario_entrega` varchar(60) DEFAULT 'Lo antes posible (30-45 min)',
  `fecha_programada` datetime DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `costo_envio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `monto_recibido` decimal(10,2) DEFAULT NULL,
  `vuelto` decimal(10,2) DEFAULT NULL,
  `estado` varchar(50) NOT NULL DEFAULT 'Pendiente',
  `leido_cliente` tinyint(1) NOT NULL DEFAULT 0,
  `metodo_pago` varchar(50) DEFAULT NULL,
  `pasarela_id` varchar(50) DEFAULT NULL,
  `pasarela_preference_id` varchar(150) DEFAULT NULL,
  `pasarela_payment_id` varchar(100) DEFAULT NULL,
  `pasarela_status` varchar(50) DEFAULT NULL,
  `pasarela_payment_type` varchar(50) DEFAULT NULL,
  `direccion_envio` text DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_pedido` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_pedido`),
  UNIQUE KEY `codigo_pedido` (`codigo_pedido`),
  KEY `fk_ped_usuario` (`id_usuario`),
  KEY `fk_ped_cajero` (`id_cajero`),
  KEY `fk_ped_caja` (`id_sesion_caja`),
  KEY `fk_ped_metodo` (`id_metodo`),
  KEY `fk_ped_direccion` (`id_direccion`),
  KEY `idx_pedido_canal_fecha` (`canal`,`fecha`),
  KEY `idx_pedido_estado` (`estado`),
  CONSTRAINT `fk_ped_caja` FOREIGN KEY (`id_sesion_caja`) REFERENCES `sesion_caja` (`id_sesion`) ON DELETE SET NULL,
  CONSTRAINT `fk_ped_cajero` FOREIGN KEY (`id_cajero`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL,
  CONSTRAINT `fk_ped_direccion` FOREIGN KEY (`id_direccion`) REFERENCES `direccion` (`id_direccion`) ON DELETE SET NULL,
  CONSTRAINT `fk_ped_metodo` FOREIGN KEY (`id_metodo`) REFERENCES `metodo_pago` (`id_metodo`) ON DELETE SET NULL,
  CONSTRAINT `fk_ped_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `pedido_pago` (
  `id_pago` int(11) NOT NULL AUTO_INCREMENT,
  `id_pedido` int(11) NOT NULL,
  `metodo` varchar(20) NOT NULL,
  `monto` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_pago`),
  KEY `idx_pedido_pago_pedido` (`id_pedido`),
  CONSTRAINT `fk_pago_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `producto` (
  `id_producto` int(11) NOT NULL AUTO_INCREMENT,
  `id_categoria` int(11) DEFAULT NULL,
  `id_grupo` int(11) DEFAULT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `codigo_barras` varchar(100) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `precio_costo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `precio` decimal(10,2) NOT NULL,
  `precio_anterior` decimal(10,2) DEFAULT NULL,
  `unidad_medida` varchar(30) NOT NULL DEFAULT 'Unidad',
  `stock` int(11) NOT NULL DEFAULT 0,
  `imagen` varchar(255) DEFAULT NULL,
  `imagen_url` varchar(255) DEFAULT NULL,
  `imagen_2` varchar(255) DEFAULT NULL,
  `imagen_3` varchar(255) DEFAULT NULL,
  `imagen_4` varchar(255) DEFAULT NULL,
  `es_sugerencia` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_producto`),
  UNIQUE KEY `codigo` (`codigo`),
  UNIQUE KEY `codigo_barras` (`codigo_barras`),
  KEY `fk_prod_categoria` (`id_categoria`),
  KEY `fk_prod_grupo` (`id_grupo`),
  KEY `idx_producto_titulo` (`titulo`),
  CONSTRAINT `fk_prod_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id_categoria`) ON DELETE SET NULL,
  CONSTRAINT `fk_prod_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupo_momento` (`id_grupo`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `proveedor` (
  `id_proveedor` int(11) NOT NULL AUTO_INCREMENT,
  `ruc` varchar(20) DEFAULT NULL,
  `razon_social` varchar(150) NOT NULL,
  `contacto_nombre` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `correo` varchar(150) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_proveedor`),
  UNIQUE KEY `ruc` (`ruc`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `reposicion` (
  `id_reposicion` int(11) NOT NULL AUTO_INCREMENT,
  `id_producto` int(11) NOT NULL,
  `id_proveedor` int(11) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `costo_unitario` decimal(10,2) NOT NULL,
  `precio_venta_sugerido` decimal(10,2) DEFAULT NULL,
  `proveedor` varchar(150) DEFAULT NULL,
  `nro_comprobante` varchar(50) DEFAULT NULL,
  `lote` varchar(50) DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_reposicion`),
  KEY `fk_repo_producto` (`id_producto`),
  KEY `fk_repo_proveedor` (`id_proveedor`),
  KEY `fk_repo_usuario` (`id_usuario`),
  CONSTRAINT `fk_repo_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  CONSTRAINT `fk_repo_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedor` (`id_proveedor`) ON DELETE SET NULL,
  CONSTRAINT `fk_repo_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `sesion_caja` (
  `id_sesion` int(11) NOT NULL AUTO_INCREMENT,
  `caja_id` varchar(50) NOT NULL DEFAULT 'CAJA-01',
  `id_usuario` int(11) NOT NULL,
  `token_emparejamiento` varchar(64) NOT NULL,
  `estado_conexion` enum('esperando','conectado','cerrado') NOT NULL DEFAULT 'esperando',
  `dispositivo_info` varchar(150) DEFAULT 'Escáner Móvil Android',
  `items_json` longtext DEFAULT NULL,
  `total_venta` decimal(10,2) NOT NULL DEFAULT 0.00,
  `monto_apertura` decimal(10,2) NOT NULL DEFAULT 0.00,
  `monto_cierre_esperado` decimal(10,2) DEFAULT NULL,
  `monto_cierre_real` decimal(10,2) DEFAULT NULL,
  `diferencia` decimal(10,2) DEFAULT NULL,
  `observacion_cierre` varchar(500) DEFAULT NULL,
  `total_ventas_efectivo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_ventas_yape` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_ventas_plin` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_ventas_tarjeta` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_ingresos` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_egresos` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estado` enum('abierta','cerrada') NOT NULL DEFAULT 'abierta',
  `fecha_apertura` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_cierre` datetime DEFAULT NULL,
  `usuario_sesion_abierta` int(11) GENERATED ALWAYS AS (case when `estado` = 'abierta' then `id_usuario` else NULL end) STORED,
  PRIMARY KEY (`id_sesion`),
  UNIQUE KEY `token_emparejamiento` (`token_emparejamiento`),
  UNIQUE KEY `uq_sesion_abierta_usuario` (`usuario_sesion_abierta`),
  KEY `fk_caja_usuario` (`id_usuario`),
  CONSTRAINT `fk_caja_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `sys_sessions` (
  `id` varchar(255) NOT NULL,
  `data` longtext NOT NULL,
  `last_accessed` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_session_access` (`last_accessed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `usuario` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) DEFAULT NULL,
  `correo` varchar(150) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `dni` varchar(15) DEFAULT NULL,
  `tipo_documento` varchar(20) NOT NULL DEFAULT 'DNI',
  `rol` enum('admin','cajero','cliente','repartidor') NOT NULL DEFAULT 'cliente',
  `auth_provider` varchar(20) NOT NULL DEFAULT 'local',
  `google_id` varchar(255) DEFAULT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `intentos_fallidos` int(11) NOT NULL DEFAULT 0,
  `bloqueo_until` datetime DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `correo` (`correo`),
  UNIQUE KEY `dni` (`dni`),
  UNIQUE KEY `google_id` (`google_id`),
  KEY `idx_usuario_rol` (`rol`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `venta` (
  `id_venta` int(11) NOT NULL AUTO_INCREMENT,
  `id_pedido` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `costo_envio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `igv` decimal(10,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `tipo_comprobante` varchar(30) NOT NULL DEFAULT 'boleta',
  `numero_comprobante` varchar(50) NOT NULL,
  `estado_pago` varchar(50) NOT NULL DEFAULT 'pendiente',
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_venta`),
  KEY `idx_venta_pedido` (`id_pedido`),
  KEY `idx_venta_usuario_fecha` (`id_usuario`,`fecha`),
  CONSTRAINT `fk_venta_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `fk_venta_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- ----------------------------------------------------------------------------
-- SEED (desde dump 2026-10-24, limpio, sin secretos)
-- ----------------------------------------------------------------------------

INSERT INTO `usuario` (`id_usuario`, `nombre`, `apellido`, `correo`, `password`, `telefono`, `dni`, `tipo_documento`, `rol`, `auth_provider`, `google_id`, `avatar_url`, `activo`, `intentos_fallidos`, `bloqueo_until`, `fecha_registro`) VALUES
(1, 'Admin', NULL, 'admin@lacaserita.com', NULL, NULL, NULL, 'DNI', 'admin', 'local', NULL, NULL, 1, 0, NULL, '2026-09-24 12:39:43'),
(2, 'Erik', 'Carrasco', 'erikcarrasco455@gmail.com', NULL, '942337947', NULL, 'DNI', 'cliente', 'google', '117023226088641828483', 'https://lh3.googleusercontent.com/a/ACg8ocK-a0aRUxlf3EsWHWHwejni1AAN_eaX0P29mQq_L3mSeh8o=s96-c', 1, 0, NULL, '2026-09-24 15:32:30'),
(3, 'Cajero', '1', 'cajero@lacaserita.com', NULL, NULL, NULL, 'DNI', 'cajero', 'local', NULL, NULL, 1, 0, NULL, '2026-09-28 01:10:04'),
(4, 'Repartidor', '1', 'repartidor@lacaserita.com', NULL, NULL, NULL, 'DNI', 'repartidor', 'local', NULL, NULL, 1, 0, NULL, '2026-09-28 01:10:46'),
(5, 'cristian manuel', 'castro barrios', 'smt2dob03@gmail.com', NULL, NULL, NULL, 'DNI', 'cliente', 'google', '105578320743969996621', 'https://lh3.googleusercontent.com/a/ACg8ocJ-ShlnfZ7xwPcFIej09qXt24Kvw_TEDP73Q3rjshlotoUUrw=s96-c', 1, 0, NULL, '2026-09-28 16:57:21'),
(6, 'cliente', NULL, 'cliente@lacaserita.com', NULL, NULL, NULL, 'DNI', 'cliente', 'local', NULL, NULL, 1, 0, NULL, '2026-10-01 14:12:51');

INSERT INTO `momento_consumo` (`id_momento`, `nombre`, `descripcion`, `imagen`, `activo`) VALUES
(1, 'Frescos y Proteínas', 'Frutas, verduras, carnes, aves, pescados y mariscos', 'https://images.unsplash.com/photo-1610832958506-aa56368176cf?w=600&auto=format&fit=crop&q=80', 1),
(2, 'Lácteos y Huevos', 'Leches, yogures, quesos, embutidos, huevos y panadería', 'https://images.unsplash.com/photo-1528750997573-59b89d56f4f7?w=600&auto=format&fit=crop&q=80', 1),
(3, 'Abarrotes y Despensa', 'Arroz, menestras, aceites, condimentos, pastas y conservas', 'https://images.unsplash.com/photo-1588964895597-cfccd6e2dbf9?w=600&auto=format&fit=crop&q=80', 1),
(4, 'Bebidas y Snacks', 'Gaseosas, aguas, jugos, galletas, chocolates y piqueos', 'https://images.unsplash.com/photo-1527661591475-527312dd65f5?w=600&auto=format&fit=crop&q=80', 1),
(5, 'Otros', 'Limpieza del hogar, cuidado personal y mascotas', 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=600&auto=format&fit=crop&q=80', 1);

INSERT INTO `grupo_momento` (`id_grupo`, `id_momento`, `nombre`, `descripcion`, `imagen`, `color`, `activo`) VALUES
(1, 1, 'Frutas y Verduras', 'Frutas frescas y verduras de temporada', 'https://images.unsplash.com/photo-1610832958506-aa56368176cf?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(2, 1, 'Carnes y Aves', 'Pollo, res, cerdo y cortes frescos', 'https://images.unsplash.com/photo-1604503468506-a8da13d82791?w=500&auto=format&fit=crop&q=80', '#15803d', 1),
(3, 1, 'Pescados y Mariscos', 'Pescados y mariscos frescos del día', 'https://images.unsplash.com/photo-1534422298391-e4f8c172dddb?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(4, 2, 'Lácteos', 'Leches, yogures, mantequillas y derivados', 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(5, 2, 'Quesos y Embutidos', 'Quesos frescos, madurados, jamones y embutidos', 'https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(6, 2, 'Huevos y Panadería', 'Huevos de corral, panes y tostadas', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(7, 3, 'Granos y Menestras', 'Arroz, lentejas, frijoles y legumbres', 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(8, 3, 'Aceites y Condimentos', 'Aceites vegetales, de oliva, salsas y especias', 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(9, 3, 'Pastas y Conservas', 'Fideos, salsas rojas y conservas', 'https://images.unsplash.com/photo-1551462147-ff29053bfc14?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(10, 4, 'Bebidas', 'Gaseosas, aguas, jugos e hidratantes', 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(11, 4, 'Snacks y Golosinas', 'Papas, piqueos, galletas, chocolates y dulces', 'https://images.unsplash.com/photo-1621996346565-e3d5d6281699?w=500&auto=format&fit=crop&q=80', '#15803d', 1),
(12, 5, 'Limpieza del Hogar', 'Detergentes, desinfectantes y lavavajillas', 'https://images.unsplash.com/photo-1583947215259-38e31be8751f?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(13, 5, 'Cuidado Personal', 'Jabones, shampoo e higiene oral', 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1),
(15, 5, 'Mascotas', 'Alimentos y accesorios para mascotas', 'https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?w=500&auto=format&fit=crop&q=80', '#ff7f00', 1);

INSERT INTO `categoria` (`id_categoria`, `id_momento`, `id_grupo`, `nombre`, `descripcion`, `imagen`, `activo`, `fecha_creacion`) VALUES
(1, 1, 1, 'Frutas', 'Frutas frescas de temporada', 'https://images.unsplash.com/photo-1619566636858-adf3ef46400b?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:56:03'),
(2, 1, 1, 'Verduras', 'Verduras y hortalizas frescas', 'https://images.unsplash.com/photo-1566385101042-1a0aa0c1268c?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(3, 1, 2, 'Pollo', 'Pollo entero y en piezas frescas', 'https://images.unsplash.com/photo-1604503468506-a8da13d82791?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(4, 1, 2, 'Res', 'Cortes de res y carne de vacuno', 'https://images.unsplash.com/photo-1588168333986-5078d3ae3976?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(5, 1, 2, 'Cerdo', 'Cerdo y cortes frescos', 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(6, 1, 3, 'Pescados', 'Pescados frescos del mar y río', 'https://images.unsplash.com/photo-1534422298391-e4f8c172dddb?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(7, 1, 3, 'Mariscos', 'Camarones, conchas y mariscos frescos', 'https://images.unsplash.com/photo-1565680018434-b513d5e5fd47?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(8, 2, 4, 'Leches', 'Leches pasteurizadas, UHT y evaporadas', 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(9, 2, 4, 'Yogures', 'Yogures naturales y con sabor', 'https://images.unsplash.com/photo-1488477181946-6428a0291777?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(10, 2, 4, 'Mantequillas', 'Mantequillas y margarinas', 'https://images.unsplash.com/photo-1589985270826-4b7bb135bc9d?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(11, 2, 5, 'Quesos', 'Quesos frescos, madurados y procesados', 'https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(12, 2, 5, 'Jamones y Embutidos', 'Jamones, salchichas y chorizos', 'https://images.unsplash.com/photo-1544025162-d76694265947?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(13, 2, 6, 'Huevos', 'Huevos de gallina y codorniz', 'https://images.unsplash.com/photo-1516448620398-c5f44bf9f441?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(14, 2, 6, 'Panes y Tostadas', 'Panes de molde, tostadas y baguetes', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(15, 3, 7, 'Arroz', 'Arroz blanco, integral y extra', 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(16, 3, 7, 'Menestras y Legumbres', 'Lentejas, frijoles, garbanzos y más', 'https://images.unsplash.com/photo-1515543237350-b3eea1ec8082?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(17, 3, 8, 'Aceites', 'Aceites vegetales, de oliva y de maíz', 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(18, 3, 8, 'Salsas y Especias', 'Salsas, aderezos y sazonadores', 'https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(19, 3, 9, 'Fideos', 'Fideos y pastas de trigo', 'https://images.unsplash.com/photo-1551462147-ff29053bfc14?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(20, 3, 9, 'Conservas de Pescado', 'Atún, sardinas y conservas en lata', 'https://images.unsplash.com/photo-1628268909376-e8c44bb3067f?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(21, 4, 10, 'Gaseosas', 'Gaseosas y refrescos carbonatados', 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(22, 4, 10, 'Aguas', 'Aguas de mesa y minerales', 'https://images.unsplash.com/photo-1548839140-29a749e1bc4e?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(23, 4, 10, 'Frugos y Jugos', 'Jugos naturales, néctares y frugos', 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(24, 4, 10, 'Energizantes', 'Bebidas energéticas e isotónicas', 'https://images.unsplash.com/photo-1622543925917-763c34d1a86e?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(25, 4, 11, 'Papas y Piqueos', 'Papas fritas, chifles y snacks salados', 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(26, 4, 11, 'Galletas', 'Galletas dulces, saladas y crackers', 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(27, 4, 11, 'Chocolates', 'Chocolates, bombones y golosinas', 'https://images.unsplash.com/photo-1549007994-cb92caebd54b?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(28, 5, 12, 'Detergentes', 'Detergentes en polvo y líquido para ropa', 'https://images.unsplash.com/photo-1583947215259-38e31be8751f?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(29, 5, 12, 'Lavavajillas', 'Lavavajillas y desengrasantes', 'https://images.unsplash.com/photo-1585421514284-efb74c2b69ba?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(30, 5, 12, 'Desinfectantes', 'Lejías, desinfectantes y limpiadores', 'https://images.unsplash.com/photo-1585421514738-01798e348b17?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(31, 5, 13, 'Jabones', 'Jabones de tocador y antibacteriales', 'https://images.unsplash.com/photo-1600857544200-b2f666a9a2ec?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(32, 5, 13, 'Shampoo y Acondicionador', 'Shampoos, acondicionadores y tratamientos', 'https://images.unsplash.com/photo-1535585209827-a15fcdbc4c2d?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(33, 5, 13, 'Higiene Oral', 'Cepillos, pastas dentales y enjuagues', 'https://images.unsplash.com/photo-1559599101-f09722fb4948?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 13:52:37'),
(35, 5, 15, 'Alimento para Perros', 'Comida seca, húmeda y snacks para perros', 'https://images.unsplash.com/photo-1589924691995-400dc9ecc119?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 15:12:51'),
(36, 5, 15, 'Alimento para Gatos', 'Comida seca, húmeda y snacks para gatos', 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=400&auto=format&fit=crop&q=80', 1, '2026-09-29 15:12:51');

INSERT INTO `distrito_delivery` (`id_distrito`, `nombre`, `costo_delivery`, `activo`, `orden`) VALUES
(1, 'Chiclayo Centro', 5.00, 1, 1),
(2, 'La Victoria', 7.00, 1, 2),
(3, 'José Leonardo Ortiz', 8.00, 1, 3),
(4, 'Pimentel', 12.00, 1, 4),
(5, 'Santa Victoria', 6.00, 1, 5),
(6, 'Reque', 10.00, 0, 6),
(7, 'Monsefu', 10.00, 0, 7),
(8, 'Eten', 12.00, 0, 8),
(9, 'Pomalca', 9.00, 0, 9),
(10, 'Tuman', 10.00, 0, 10),
(11, 'Lambayeque', 12.00, 0, 11),
(12, 'San Jose', 11.00, 0, 12),
(13, 'Ferrenafe', 15.00, 0, 13),
(14, 'Otros distritos', 15.00, 0, 99);

INSERT INTO `metodo_pago` (`id_metodo`, `nombre`, `descripcion`, `codigo_qr`, `numero_cuenta`, `titular`, `requiere_comprobante`, `activo`) VALUES
(1, 'Pago en efectivo al recibir', NULL, NULL, NULL, NULL, 0, 1),
(2, 'Yape', NULL, 'uploads/qr/qr_yape.svg', NULL, NULL, 1, 1),
(4, 'Tarjeta de crédito / débito', NULL, NULL, NULL, NULL, 0, 1);

INSERT INTO `proveedor` (`id_proveedor`, `ruc`, `razon_social`, `contacto_nombre`, `telefono`, `correo`, `direccion`, `activo`, `fecha_registro`) VALUES
(1, '20512345678', 'Distribuidora Alimentos del Norte S.A.C.', 'Sr. Roberto Gómez', '944555666', 'ventas@alimentosnorte.com', 'Av. Central 1234, Lima', 1, '2026-09-24 11:37:25'),
(2, '20609876543', 'Bebidas y Lácteos del Perú E.I.R.L.', 'Sra. Patricia Vega', '933222111', 'pedidos@lacteosperu.com', 'Jr. Los Cedros 450, Lima', 1, '2026-09-24 11:37:25');

INSERT INTO `producto` (`id_producto`, `id_categoria`, `id_grupo`, `codigo`, `codigo_barras`, `nombre`, `titulo`, `marca`, `descripcion`, `precio_costo`, `precio`, `precio_anterior`, `unidad_medida`, `stock`, `imagen`, `imagen_url`, `imagen_2`, `imagen_3`, `imagen_4`, `es_sugerencia`, `activo`, `fecha_creacion`) VALUES
(1, 15, 7, 'PROD-0001', '7750123000018', 'Arroz Superior Costeño 1kg', 'Arroz Superior Costeño 1kg', 'Costeño', 'Arroz seleccionado extra grano largo', 3.80, 4.80, 6.00, 'Bolsa 1kg', 75, 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=600&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-24 11:37:25'),
(2, 17, 8, NULL, NULL, 'Aceite Vegetal Primor 900ml', 'Aceite Vegetal Primor 900ml', 'Primor', 'Aceite vegetal refinado sin colesterol', 7.50, 9.50, NULL, 'UND', 7, 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=600&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 0, 1, '2026-09-24 11:37:25'),
(3, 8, 4, 'PROD-0003', '7750123000032', 'Leche Evaporada Gloria Azul 400g', 'Leche Evaporada Gloria Azul 400g', 'Gloria', 'Leche entera con vitaminas A y D', 3.20, 4.20, 5.25, 'Lata', 126, 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=600&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-24 11:37:25'),
(4, 21, 10, 'PROD-0004', '7750123000049', 'Gaseosa Inca Kola 500ml', 'Gaseosa Inca Kola 500ml', 'Caserita Selección', 'Bebida gaseosa sabor nacional personal', 2.00, 3.00, NULL, 'Botella', 60, 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?w=600&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 0, 1, '2026-09-24 11:37:25'),
(5, 2, 1, 'PROD-0005', NULL, 'Tomate Italiano Seleccionado 1kg', 'Tomate Italiano Seleccionado 1kg', 'Del Huerto', NULL, 0.00, 3.80, 4.50, 'UND', 50, 'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(6, 2, 1, 'PROD-0006', NULL, 'Limón Sutil Premium 1kg', 'Limón Sutil Premium 1kg', 'Del Huerto', NULL, 0.00, 4.80, NULL, 'UND', 80, 'https://images.unsplash.com/photo-1533083441298-0236a6f60ee2?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(7, 2, 1, 'PROD-0007', NULL, 'Cebolla Roja Fresca 1kg', 'Cebolla Roja Fresca 1kg', 'Del Huerto', NULL, 0.00, 3.20, 4.00, 'UND', 48, 'https://images.unsplash.com/photo-1618512496248-a07fe83aa8cb?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(8, 1, 1, NULL, NULL, 'Manzana Delicia Seleccionada 1kg', 'Manzana Delicia Seleccionada 1kg', 'La Caserita', NULL, 0.00, 5.40, NULL, 'UND', 9, 'https://images.unsplash.com/photo-1560806887-1e4cd0b6cbd6?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 0, 1, '2026-09-27 19:10:30'),
(9, 1, 1, 'PROD-0009', NULL, 'Plátano de Seda de Chanchamayo (Mano)', 'Plátano de Seda de Chanchamayo (Mano)', 'Selva Alta', NULL, 0.00, 4.50, 5.50, 'UND', 35, 'https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(10, 1, 1, 'PROD-0010', NULL, 'Mandarina Sin Pepa Dulce 1kg', 'Mandarina Sin Pepa Dulce 1kg', 'La Caserita', NULL, 0.00, 4.20, 5.20, 'UND', 64, 'https://images.unsplash.com/photo-1611080626919-7cf5a9dbab5b?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(11, 3, 2, 'PROD-0011', NULL, 'Pollo Entero Fresco con Menudencia 2.2kg', 'Pollo Entero Fresco con Menudencia 2.2kg', 'San Fernando', NULL, 0.00, 21.50, 24.90, 'UND', 30, 'https://images.unsplash.com/photo-1587593810167-a84920ea0781?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(12, 3, 2, 'PROD-0012', NULL, 'Pechuga de Pollo Especial 1kg', 'Pechuga de Pollo Especial 1kg', 'San Fernando', NULL, 0.00, 15.90, NULL, 'UND', 25, 'https://images.unsplash.com/photo-1604503468506-a8da13d82791?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(13, 6, 3, 'PROD-0013', NULL, 'Filete de Bonito Fresco del Día 1kg', 'Filete de Bonito Fresco del Día 1kg', 'Pesca Fresca', NULL, 0.00, 18.00, 22.00, 'UND', 20, 'https://images.unsplash.com/photo-1534422298391-e4f8c172dddb?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(14, 8, 4, 'PROD-0014', NULL, 'Leche Entera Gloria UHT Pack 6 und', 'Leche Entera Gloria UHT Pack 6 und', 'Gloria', NULL, 0.00, 23.90, 26.50, 'UND', 45, 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(15, 9, 4, 'PROD-0015', NULL, 'Yogurt Fresa Gloria 1kg', 'Yogurt Fresa Gloria 1kg', 'Gloria', NULL, 0.00, 6.80, NULL, 'UND', 35, 'https://images.unsplash.com/photo-1488477181946-6428a0291777?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(16, 14, 6, 'PROD-0016', NULL, 'Pan de Molde Blanco Bimbo Grande 650g', 'Pan de Molde Blanco Bimbo Grande 650g', 'Bimbo', NULL, 0.00, 8.90, 10.50, 'UND', 40, 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(17, 14, 6, 'PROD-0017', NULL, 'Bolsa de Pan Francés Calientito 10 und', 'Bolsa de Pan Francés Calientito 10 und', 'La Caserita', NULL, 0.00, 4.00, NULL, 'UND', 50, 'https://images.unsplash.com/photo-1586444248902-2f64eddc13df?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(18, 15, 7, 'PROD-0018', NULL, 'Arroz Extra Premium Costeño Saco 5kg', 'Arroz Extra Premium Costeño Saco 5kg', 'Costeño', NULL, 0.00, 18.50, 22.90, 'UND', 54, 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(19, 26, 11, NULL, NULL, 'Aceite de Girasol Primor Botella 1L', 'Black Out', 'Primor', NULL, 0.00, 2.50, NULL, 'UND', 20, 'uploads/productos/prod_1790792360_153_imagen.png', NULL, NULL, NULL, NULL, 0, 1, '2026-09-27 19:10:30'),
(20, 19, 9, 'PROD-0020', NULL, 'Fideos Spaghetti Don Vittorio 500g', 'Fideos Spaghetti Don Vittorio 500g', 'Don Vittorio', NULL, 0.00, 3.40, NULL, 'UND', 89, 'https://images.unsplash.com/photo-1551462147-ff29053bfc14?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(21, 21, 10, 'PROD-0021', NULL, 'Gaseosa Coca Cola Sabor Original 1.5L', 'Gaseosa Coca Cola Sabor Original 1.5L', 'Coca Cola', NULL, 0.00, 6.50, 7.80, 'UND', 50, 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(22, 22, 10, 'PROD-0022', NULL, 'Agua San Luis Sin Gas 2.5L', 'Agua San Luis Sin Gas 2.5L', 'San Luis', NULL, 0.00, 3.50, NULL, 'UND', 70, 'https://images.unsplash.com/photo-1548839140-29a749e1bc4e?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(23, 26, 11, 'PROD-0023', NULL, 'Galletas de Chocolate Casino Pack 8 und', 'Galletas de Chocolate Casino Pack 8 und', 'Casino', NULL, 0.00, 6.50, 7.50, 'UND', 60, 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(24, 25, 11, 'PROD-0024', NULL, 'Papas Lays Clásicas Bolsa Grande 160g', 'Papas Lays Clásicas Bolsa Grande 160g', 'Lays', NULL, 0.00, 5.80, NULL, 'UND', 45, 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(25, 28, 12, 'PROD-0025', NULL, 'Detergente en Polvo Bolívar Flores 2.6kg', 'Detergente en Polvo Bolívar Flores 2.6kg', 'Bolívar', NULL, 0.00, 24.90, 29.90, 'UND', 30, 'https://images.unsplash.com/photo-1583947215259-38e31be8751f?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(26, 30, 12, 'PROD-0026', NULL, 'Lejía Clorox Tradicional Botella 1L', 'Lejía Clorox Tradicional Botella 1L', 'Clorox', NULL, 0.00, 4.20, NULL, 'UND', 50, 'https://images.unsplash.com/photo-1585421514738-01798e348b17?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(27, 31, 13, 'PROD-0027', NULL, 'Pañales Pampers Confort Sec Talla M 44 und', 'Pañales Pampers Confort Sec Talla M 44 und', 'Pampers', NULL, 0.00, 38.50, 43.80, 'UND', 35, 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(28, 32, 13, 'PROD-0028', NULL, 'Shampoo Head & Shoulders Limpieza Renovadora 375ml', 'Shampoo Head & Shoulders Limpieza Renovadora 375ml', 'Head & Shoulders', NULL, 0.00, 16.90, NULL, 'UND', 40, 'https://images.unsplash.com/photo-1535585209827-a15fcdbc4c2d?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(29, 35, 15, 'PROD-0029', NULL, 'Comida para Perro Adulto Ricocan Carne 3kg', 'Comida para Perro Adulto Ricocan Carne 3kg', 'Ricocan', NULL, 0.00, 27.90, 32.50, 'UND', 25, 'https://images.unsplash.com/photo-1589924691995-400dc9ecc119?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(30, 36, 15, 'PROD-0030', NULL, 'Comida para Gato Whiskas Pescado 1kg', 'Comida para Gato Whiskas Pescado 1kg', 'Whiskas', NULL, 0.00, 14.50, NULL, 'UND', 30, 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=400&auto=format&fit=crop&q=80', NULL, NULL, NULL, NULL, 1, 1, '2026-09-27 19:10:30'),
(31, 35, 15, 'PROD-0031', 'ARR2026 238', 'laptop', 'laptop', NULL, NULL, 0.00, 15000.00, NULL, 'UND', 9, 'uploads/productos/prod_1790987861_624_imagen.png', NULL, NULL, NULL, NULL, 0, 1, '2026-10-02 19:37:41'),
(32, 26, 11, 'PROD-0032', '7750106002486', 'Galleta Yefri', 'Galleta Yefri', NULL, NULL, 0.00, 2.00, 3.00, 'UND', 10, 'uploads/productos/prod_1790988103_910_imagen.png', NULL, NULL, NULL, NULL, 0, 1, '2026-10-02 19:41:43'),
(33, 26, 11, 'PROD-0033', '7750727014240', 'Binboletas', 'Binboletas', NULL, NULL, 0.00, 2.50, NULL, 'UND', 15, 'uploads/productos/prod_1790988526_804_imagen.png', NULL, NULL, NULL, NULL, 0, 1, '2026-10-02 19:48:46'),
(34, 23, 10, 'PROD-0034', '7750182005982', 'Valle', 'Valle', NULL, NULL, 0.00, 3.50, NULL, 'UND', 9, 'uploads/productos/prod_1790988646_212_imagen.png', NULL, NULL, NULL, NULL, 0, 1, '2026-10-02 19:50:46');

INSERT INTO `inventario` (`id_inventario`, `id_producto`, `stock_actual`, `stock_minimo`, `ubicacion`, `ultima_act`) VALUES
(1, 1, 75, 10, 'Pasillo 1 - Estante A', '2026-10-15 22:31:48'),
(2, 2, 7, 10, 'Pasillo 1 - Estante B', '2026-10-16 17:02:22'),
(3, 3, 126, 20, 'Pasillo 2 - Estante A', '2026-10-10 11:38:12'),
(4, 4, 60, 15, 'Refrigerador 1', '2026-09-24 11:37:25'),
(5, 19, 20, 5, 'Almacén principal', '2026-09-30 13:26:50'),
(6, 31, 9, 5, '', '2026-10-03 10:12:59'),
(7, 32, 10, 5, '', '2026-10-02 19:41:43'),
(8, 33, 15, 5, '', '2026-10-02 19:48:46'),
(9, 34, 9, 5, '', '2026-10-02 19:50:46'),
(10, 5, 50, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(11, 6, 80, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(12, 7, 48, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(13, 8, 9, 10, 'Almacén principal', '2026-10-16 17:26:24'),
(14, 9, 35, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(15, 10, 64, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(16, 11, 30, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(17, 12, 25, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(18, 13, 20, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(19, 14, 45, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(20, 15, 35, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(21, 16, 40, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(22, 17, 50, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(23, 18, 54, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(24, 20, 89, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(25, 21, 50, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(26, 22, 70, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(27, 23, 60, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(28, 24, 45, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(29, 25, 30, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(30, 26, 50, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(31, 27, 35, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(32, 28, 40, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(33, 29, 25, 5, 'Almacén principal', '2026-10-16 16:53:15'),
(34, 30, 30, 5, 'Almacén principal', '2026-10-16 16:53:15');

INSERT INTO `configuracion_correo` (`id_config`, `nombre_empresa`, `logo_url`, `cabecera_correo_url`, `telefono_whatsapp`, `correo_soporte`, `enlace_seguimiento`, `direccion_fisica`, `color_primario`, `color_secundario`, `smtp_host`, `smtp_port`, `smtp_user`, `smtp_pass`, `smtp_seguridad`, `activo`) VALUES
(1, 'Tienda La Caserita', 'Images/logo.png', 'Images/abarrotes-banner.png', '+51 987654321', 'erikcarrasco455@gmail.com', 'index.php?action=mi_cuenta', 'Av. Central 450, Lima', '#0d5f6e', '#ff7f00', 'smtp.gmail.com', 587, NULL, NULL, 'tls', 1);

INSERT INTO `configuracion_tienda` (`id_config`, `horario_apertura`, `horario_cierre`, `delivery_activo`, `delivery_costo`, `delivery_gratis_desde`, `impuesto_porcentaje`, `stock_minimo_global`, `actualizado_en`) VALUES
(1, '08:00:00', '21:00:00', 1, 0.00, 0.00, 0.00, 5.00, '2026-10-20 04:23:34');

SET FOREIGN_KEY_CHECKS = 1;

-- Verificacion rapida tras importar (deben coincidir con el seed):
-- SELECT 'usuario', COUNT(*) FROM usuario;            -- esperado: 6
-- SELECT 'categoria', COUNT(*) FROM categoria;        -- esperado: 35
-- SELECT 'producto', COUNT(*) FROM producto;          -- esperado: 34
-- SELECT 'inventario', COUNT(*) FROM inventario;      -- esperado: 34
-- SELECT 'metodo_pago', COUNT(*) FROM metodo_pago;    -- esperado: 3
-- SELECT 'pedido', COUNT(*) FROM pedido;              -- esperado: 0
-- SELECT 'venta', COUNT(*) FROM venta;                -- esperado: 0
-- SELECT 'sesion_caja', COUNT(*) FROM sesion_caja;    -- esperado: 0
-- SELECT id_metodo, nombre, activo, requiere_comprobante FROM metodo_pago;
-- SELECT id_usuario, rol, auth_provider, password IS NULL AS pass_null
--   FROM usuario;
