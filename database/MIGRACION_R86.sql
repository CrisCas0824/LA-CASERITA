-- ============================================================================
-- MIGRACION_R86.sql — Historial de estados del pedido (seguimiento)
-- ============================================================================
-- RONDA 86: nueva tabla pedido_historial_estado. Guarda CADA cambio de estado
-- de un pedido con su fecha y hora, quien lo hizo y su rol. Es lo que alimenta
-- el boton "Seguimiento" (admin, cajero y repartidor) y la linea de tiempo del
-- cliente en el detalle de su pedido.
--
-- COMO APLICARLA (igual que MIGRACION_R25.sql):
--   1. Haz una copia de seguridad de la base de datos (phpMyAdmin > Exportar).
--   2. En phpMyAdmin, abre la base de datos de La Caserita, pestaña SQL,
--      pega este archivo y ejecuta.
--   3. NO importes el archivo la-caserita-corregida-db.sql encima de la base
--      de datos real: la base real es mas nueva que ese archivo.
-- La tabla se crea solo si no existe (IF NOT EXISTS), asi que aplicarla dos
-- veces no rompe nada. Los pedidos viejos no tienen historial: el codigo
-- muestra igual su fecha de creacion (Pedido recibido) y su fecha de entrega
-- si ya se entrego.
-- ============================================================================

CREATE TABLE IF NOT EXISTS pedido_historial_estado (
  id_historial    INT AUTO_INCREMENT PRIMARY KEY,
  id_pedido       INT NOT NULL,
  estado_anterior VARCHAR(50) NULL,
  estado_nuevo    VARCHAR(50) NOT NULL,
  fecha_cambio    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_usuario      INT NULL,
  rol_usuario     VARCHAR(30) NULL,
  motivo          TEXT NULL,
  INDEX idx_pedido_fecha (id_pedido, fecha_cambio),
  FOREIGN KEY (id_pedido) REFERENCES pedido (id_pedido) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
