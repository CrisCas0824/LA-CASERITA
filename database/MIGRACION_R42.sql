-- ============================================================
-- MIGRACION_R42.sql — Ronda 42 (QA-186)
-- Nuevo estado 'Listo para Envio' en envio_delivery.
-- APLICAR A LA BD VIVA SOLO DESPUES DE UN RESPALDO
-- (phpMyAdmin > Exportar). NO importar el archivo de BD
-- corregida encima de la BD viva.
-- ============================================================
-- El pedido queda listo para que el repartidor lo reciba:
-- Pendiente -> En Preparacion -> Listo para Envio -> En Ruta -> Entregado.
-- Solo cuando esta en 'Listo para Envio' se puede asignar un
-- repartidor (o el repartidor puede tomarlo).
ALTER TABLE `envio_delivery`
  MODIFY `estado_delivery` enum('Pendiente','En Preparacion','Listo para Envio','En Ruta','Entregado','Fallido') NOT NULL DEFAULT 'Pendiente';
