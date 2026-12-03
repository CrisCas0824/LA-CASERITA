# Base de datos

Motor local: MariaDB 10.4 (`lacaserita_db`). El acceso se hace con PDO y
prepared statements.

`database/schema.sql` es la referencia versionada y solo contiene estructura:
**ya no hace `DROP TABLE`** (usa `CREATE TABLE IF NOT EXISTS`, QA-27). Ni
`schema.sql` ni `database/lacaserita_db_CORREGIDA.sql` deben importarse sobre
una BD con datos (ver `docs/DESPLIEGUE.md`).

`database/lacaserita_db_CORREGIDA.sql` es el esquema + seed limpio desde el
dump del 2026-10-24, **solo para BD nuevas y vacías** (ver su cabecera: la BD
viva es más nueva — 7 usuarios frente a 6 del dump — y no debe
sobrescribirse). Para actualizar una BD existente sin borrar datos usar
`database/MIGRACION_CORREGIDA.sql`.

Los volcados con datos reales (`database/database.sql`, respaldos en
`database/backups/`) **se eliminaron de esta copia** (QA-07): contenían PII y
credenciales. Tampoco existe ya `database/local_staff_users.sql` (contenía
hashes): el admin inicial se crea por CLI según
`database/SEED_ADMIN_POR_CLI.md`, con contraseña temporal de cambio
obligatorio. Ninguno de estos archivos debe volver al repositorio.

## Cambios de integridad aplicados

Migración: `database/migracion_normalizacion_segura.sql` (para BDs legacy;
en instalaciones nuevas es un no-op porque `schema.sql` ya trae estos
objetos). Sus ids de `metodo_pago` se resuelven con subconsulta a
`metodo_pago` (QA-34), no con literales.

1. Se completó `pedido.id_metodo` para pedidos POS antiguos que solo tenían el
   texto `metodo_pago`.
2. Se agregó `fk_pago_pedido` (`pedido_pago.id_pedido -> pedido.id_pedido`).
3. Se agregó `fk_dir_distrito` (`direccion.id_distrito -> distrito_delivery`).
4. Se agregó `fk_venta_usuario` (`venta.id_usuario -> usuario`), con
   `ON DELETE RESTRICT`.
5. Se agregó el índice `venta (id_usuario, fecha)`.
6. Se agregó la columna generada `sesion_caja.usuario_sesion_abierta` y el
   índice único `uq_sesion_abierta_usuario`, que impide dos cajas abiertas para
   el mismo usuario.

Migración: `database/MIGRACION_CORREGIDA.sql` (reiterable, con guardas
`information_schema`; solo para BDs existentes):

7. Se agregó `fk_venta_pedido` (`venta.id_pedido -> pedido.id_pedido`,
   `ON DELETE RESTRICT`, QA-25), solo si no hay ventas huérfanas.
8. Se eliminaron los índices redundantes `idx_usuario_correo` e
   `idx_producto_codigo_barras` (QA-53; ya cubiertos por los UNIQUE).
9. `configuracion_correo.smtp_pass` y `smtp_user` a NULL (QA-20).
10. Métodos de pago: Plin y Transferencia desactivados (QA-03 / decisión del
    usuario); Yape con `requiere_comprobante = 1`.
11. `distrito_delivery` reconciliado con `schema.sql` (nombre `VARCHAR(80)`,
    `orden DEFAULT 0`, QA-28).
12. QA-55 (dirección única): columna generada
    `direccion.usuario_principal` + UNIQUE `uq_direccion_principal_usuario`
    (una sola principal por usuario) y `envio_delivery.id_direccion` con FK
    a `direccion` (misma dirección que el pedido).

La migración es reiterable: consulta `information_schema` antes de crear cada
objeto. No elimina columnas ni registros.

## Venta huérfana (QA-25, resuelto)

En los 4 respaldos del 2026-10-19 existía la venta `id_venta=15` con
`id_pedido=25`, y el pedido 25 **no existe** (pedido salta del 24 al 26).
Decisión: **no se inventa el pedido 25**. Esa fila no está en el dump del
2026-10-24 (venta vacía) y no se siembra en `lacaserita_db_CORREGIDA.sql`.
La FK `fk_venta_pedido` impide que se vuelva a crear una venta huérfana. Si
la BD viva aún la tiene, archivarla antes de aplicar
`MIGRACION_CORREGIDA.sql` (ver el bloque comentado de su paso 4).

## Regla de pagos POS vs ecommerce (decisión del usuario)

- **Venta POS (mostrador): el cajero valida el pago.** Yape: código/voucher
  verificado en la venta. Tarjeta: terminal físico en mostrador, NUNCA por
  MercadoPago online. La venta POS registra quién verificó el pago
  (`pedido.id_cajero`) y con qué comprobante/código
  (`pago_verificacion.codigo_operacion` + `id_usuario_verificador`). No se
  elimina la validación manual del cajero; solo se elimina el auto-aprobado
  (QA-03, backend).
- **Venta ecommerce / online: valida MercadoPago.** Tarjeta online solo vía
  MercadoPago (tokenización, sin PAN/CVV al servidor propio). Yape online con
  voucher queda `Por Verificar` hasta aprobación manual.
- **Efectivo** (`Pago en efectivo al recibir`) existe **solo en POS**; no se
  ofrece en el checkout online (efectivo-contra-entrega fuera).
- **Sin Plin ni Transferencia** en ningún canal. En el seed se eliminan los
  métodos (ids 3 y 5, que quedan libres y no se reutilizan); en BDs vivas se
  desactivan. El QR de Plin (`uploads/qr/qr_plin.svg`) se eliminó de la copia;
  solo queda el QR de Yape (`uploads/qr/qr_yape.svg`).

## Dirección única (QA-55)

La dirección de la venta se guarda **una sola vez en `direccion`** y es la
misma para el pedido y el perfil:

- `pedido.id_direccion` apunta a esa fila; `envio_delivery.id_direccion`
  (nuevo) apunta a la **misma** fila (FK `fk_envio_direccion`).
- Si el usuario no tenía principal, la dirección escrita en checkout pasa a
  ser su principal. La BD lo garantiza con la columna generada
  `direccion.usuario_principal` + UNIQUE `uq_direccion_principal_usuario`:
  una sola principal por usuario (mismo patrón que
  `sesion_caja.usuario_sesion_abierta`).
- Si ya tenía principal, la venta usa la escrita sin duplicar la fila si es
  idéntica (misma calle+número+distrito del mismo usuario).
- `pedido.direccion_envio` y `envio_delivery.direccion_destino` son
  **snapshots derivados de esa fila** (comprobante histórico), no una segunda
  entrada independiente: se generan desde `direccion`, nunca desde un texto
  libre distinto.
- El flujo de checkout que escribe esa dirección es corrección de backend
  (ver informe QA-55): hoy el controlador (`Controllers/controllersPedido.php`,
  crearPedido) ya crea la dirección desde los campos del checkout, pero la
  vista/JS la desvían por un formulario separado a perfil
  (`Views/Checkout/checkout.php:849`, `formNuevaDireccionCheckout` →
  `crear_direccion`) y hay ids duplicados (`checkoutCalle`,
  `checkoutNumero`, `checkoutDistrito`, `checkoutReferencia` en dos
  formularios). El fix debe: usar un solo formulario, crear la dirección en
  `direccion` desde el checkout, fijar `pedido.id_direccion` y
  `envio_delivery.id_direccion` a esa fila, y marcarla principal solo si el
  usuario no tenía ninguna (no demoler la principal existente en cada compra).

## Normalización: criterio aplicado

No se hicieron eliminaciones destructivas porque el código actual depende de
varias columnas históricas. Se priorizó integridad y compatibilidad:

| Caso | Decisión |
| --- | --- |
| `producto.stock` + `inventario.stock_actual` | Se mantienen sincronizados; unificarlos exige cambiar inventario, POS, kardex y auditoría en una misma fase. Diagnóstico periódico en `database/diagnostico_integridad.sql` (en el dump 2026-10-24: 0 descuadres en 34/34). |
| `producto.imagen`, `imagen_2..4` | Se conservan; migrarlos a `producto_imagen` requiere adaptar altas, ediciones, catálogo y carrito. |
| `pedido.metodo_pago` + `id_metodo` | Se conserva el texto como snapshot histórico; se completó la FK cuando fue posible. |
| `pedido`, `detalle_pedido`, `envio_delivery` | Duplican datos del catálogo/usuario a propósito: son comprobantes históricos y no deben cambiar si el producto o la dirección cambian. |
| `venta` | Duplica totales del pedido; se conserva para compatibilidad. La venta huérfana (15/25) quedó fuera del seed y la FK `fk_venta_pedido` impide otra. |
| `reposicion.proveedor` | Texto histórico de proveedor; se conserva junto a `id_proveedor`. |
| `sesion_caja.items_json` | LONGTEXT con el JSON de la venta en curso del escáner. Sin validación ni índice: es estado transitorio, se sobrescribe en cada escaneo y se vacía al cerrar; no se indexa ni se cifra (no es PII persistente). No sembrar sesiones: contienen tokens. |
| `sys_sessions.data` | LONGTEXT con la sesión PHP serializada (handler de sesión en BD). Sin cifrado declarado: no guardar datos sensibles en `$_SESSION` más allá de lo necesario; las filas caducan por `last_accessed`. No sembrar sesiones. |
| `configuracion_tienda.stock_minimo_global` | `DECIMAL(10,2)` para un conteo entero (QA-35): se conserva por compatibilidad; el código lo trata como entero. Pendiente: cambiar a `INT` en una fase con el backend. |
| `pedido.fecha` + `fecha_pedido` | Ambas `DEFAULT current_timestamp()`: se conservan; `fecha_pedido` es la usada por reportes. Pendiente: dejar una sola en una fase con el backend. |
| `pedido_pago.metodo` | `varchar(20)` sin FK a `metodo_pago` (QA-35): no se puede referenciar por nombre sin UNIQUE; pendiente (ENUM o `id_metodo`). No se fuerza. |
| `venta.numero_comprobante` | Sin UNIQUE (QA-35): el UNIQUE `(numero_comprobante, tipo_comprobante)` queda como paso opcional comentado en `MIGRACION_CORREGIDA.sql` (paso 9), solo si no hay duplicados. No se fuerza. |

## SMTP (QA-20)

La contraseña SMTP **no vive en la BD**: `configuracion_correo.smtp_pass` y
`smtp_user` quedan a NULL (seed y migración). `Models/MailHelper.php` ya no
tiene fallback a BD (ni a `Config/mail.php`): credenciales solo por `.env`
(`SMTP_USERNAME` / `SMTP_PASSWORD`). **Rotar la contraseña SMTP actual**: la
anterior estuvo expuesta en volcados. Pendiente (backend):
`Models/configuracionModel.php` aún permite guardar `smtp_pass` desde el
admin; hay que quitar ese campo del formulario/guardado para que no se
reintroduzca el secreto.

## Cierre de caja heredado

La sesión `id_sesion = 10` (admin, `CAJA-01`, abierta 2026-10-01) se cierra
con `database/CERRAR_SESION_CAJA_10.sql`, por la lógica normal de cierre con
arqueo (misma fórmula que `cajaModel::cerrarCaja`), con placeholders para el
dinero contado y la observación. Preserva la sesión 12 del cajero. Ver su
cabecera antes de ejecutar. `caja_admin` sigue siendo solo lectura (AGENTS.md).

## Fases futuras sugeridas

1. **Imágenes de producto**: crear `producto_imagen` con `id_producto`, `ruta`,
   `orden` y `es_principal`; migrar las 4 columnas y adaptar las lecturas.
2. **Stock único**: definir `inventario` como fuente de verdad y dejar
   `producto.stock` como columna calculada/compatibilidad.
3. **Venta/pedido**: decidir si `venta` sigue siendo una entidad separada o una
   vista de `pedido` (la FK ya está; el huérfano está resuelto).
4. **Método de pago**: dejar `pedido.id_metodo` como fuente y `metodo_pago` como
   snapshot de texto.
5. **Configuración SMTP**: hecho en BD y MailHelper; falta quitar el guardado
   de `smtp_pass` en `configuracionModel.php` (backend).

Cada fase debe incluir respaldo, migración reversible y pruebas de POS,
checkout, reportes y logística.

## Consultas de diagnóstico

Ver `database/diagnostico_integridad.sql` (solo lectura): stock (QA-35),
direcciones (QA-55), ventas huérfanas (QA-25), comprobantes duplicados,
métodos de pago y SMTP en BD. Resumen de las mismas consultas:

```sql
-- Pedidos sin método normalizado
SELECT COUNT(*) FROM pedido WHERE id_metodo IS NULL;

-- Ventas sin pedido
SELECT v.* FROM venta v LEFT JOIN pedido p ON p.id_pedido = v.id_pedido
WHERE p.id_pedido IS NULL;

-- Cajas abiertas duplicadas por usuario (debe devolver 0 filas)
SELECT id_usuario, COUNT(*) c FROM sesion_caja
WHERE estado = 'abierta' GROUP BY id_usuario HAVING c > 1;

-- Diferencias de stock entre producto e inventario
SELECT p.id_producto, p.stock, i.stock_actual
FROM producto p JOIN inventario i ON i.id_producto = p.id_producto
WHERE p.stock <> i.stock_actual;

-- Usuarios con mas de una direccion principal (QA-55, debe ser 0)
SELECT id_usuario, COUNT(*) c FROM direccion
WHERE es_principal = 1 GROUP BY id_usuario HAVING c > 1;

-- Envios cuya direccion difiere de la del pedido (QA-55, debe ser 0)
SELECT ed.id_envio, ed.id_pedido, ed.id_direccion, p.id_direccion
FROM envio_delivery ed JOIN pedido p ON p.id_pedido = ed.id_pedido
WHERE ed.id_direccion IS NULL OR ed.id_direccion <> p.id_direccion;
```
