# Correcciones QA del backend — checklist de puesta en marcha

Documento de trabajo de la corrección backend (QA-01 a QA-55) aplicada en
noviembre de 2026 sobre la copia local. No contiene secretos: todos los
valores reales van en `.env` (ver `.env.example`), nunca en archivos.

## Regla de pagos: POS vs ecommerce (decisión del usuario, prevalece)

- **POS (mostrador): el CAJERO valida el pago, Yape y tarjeta.** Yape: el
  cajero verifica el código/voucher en la venta. Tarjeta: el cajero la valida
  en el terminal físico / en mostrador, **NO por MercadoPago online**. La
  venta registra quién (id_usuario del cajero) verificó el pago y con qué
  comprobante/código; solo entonces marca pagado. No hay auto-aprobado: un
  código de 6 dígitos tecleado, o un nombre de tarjeta sin palabras
  prohibidas, NO marca el pedido como pagado.
- **Ecommerce / online: ahí SÍ valida MercadoPago.** Tarjeta online solo vía
  MercadoPago (tokenización en el navegador; el PAN/CVV nunca llega al
  servidor propio; confirmación por webhook + verificación contra la API,
  nunca por `$_GET['status']`). Yape online: con voucher, queda
  "Por Verificar" hasta aprobación manual del administrador.
- **Solo Yape y tarjeta en el checkout online.** Plin, Transferencia y
  Efectivo-contra-entrega están eliminados del checkout online (filtro en
  `Models/checkoutModel.php::getMetodosPagoActivos`). Efectivo solo existe en
  POS (mostrador).

## Antes de poner en producción (checklist)

1. **MercadoPago — secreto del webhook.** En el panel de MercadoPago >
   Webhooks, copiar el secreto y ponerlo en `.env` como
   `MP_WEBHOOK_SECRET`. Sin él, el webhook responde 401 y ningún pago
   online se confirma por esa vía (fail-closed a propósito). El retorno del
   usuario (`mercadopago_retorno`) también verifica contra la API, pero el
   webhook es la vía de confirmación.
2. **Admin inicial por seed/CLI.** Ya no existe promoción automática a admin
   (el primer usuario registrado es `cliente`). Crear el admin inicial con
   un seed o desde la consola, con contraseña generada y cambiada en el
   primer acceso. No escribir hashes en ningún archivo.
3. **Cookies seguras.** En producción, en `.env`:
   `SESSION_COOKIE_SECURE=1` (ver `docs/DESPLIEGUE.md`). En desarrollo local
   por HTTP debe ser `0`, o la sesión no se crea.
4. **Proxies de confianza.** Si hay un proxy/load balancer delante,
   listar sus IPs en `TRUSTED_PROXIES` (coma-separada, en `.env`); si está
   vacío no se confía en ningún `X-Forwarded-Proto`. Sin proxy, dejar vacío.
5. **ADB (escáner móvil).** `ADB_PATH` en `.env` con la ruta al binario
   `adb`. No ejecutar ADB desde el proceso web en producción; es solo un
   puente de desarrollo para abrir el lector en el celular.
6. **Rotar credenciales expuestas (QA-07, fuera del ámbito backend).** Los
   `.env` reales y backups SQL que estaban en Drive contenían credenciales
   reales: rotarlas todas (ver `docs/ROTACION_CREDENCIALES_QA07.md`).
7. **Sesión heredada de caja (id_sesion=10, CAJA-01).** La vista
   `caja_admin` sigue siendo de solo lectura y no muestra botones de caja;
   las rutas `apertura_caja` / `cierre_caja` / `movimiento_caja` existen
   para el admin por lógica normal (POST + CSRF), para cerrar esa sesión
   heredada con dinero contado, diferencia y observación. No tocar la
   sesión abierta del cajero (id_sesion=12).

## Qué cambió (resumen por QA)

| QA | Cambio |
|----|--------|
| QA-01 | Sin `pin_dev_helper` en ningún archivo; PIN solo por correo. |
| QA-02 | Retorno MercadoPago verifica contra la API (nunca `$_GET['status']`); webhook nuevo con firma HMAC. |
| QA-03 | Sin `aprobacion_directa` en ecommerce; Yape online "Por Verificar"; POS con verificación explícita del cajero registrada en la venta. |
| QA-04 | Rutas POS de sesión fuera de públicas; token de emparejamiento de un solo uso (rota al validar); sin fallback a última caja; sin token en respuestas de solo lectura. Los 5 endpoints del teléfono quedan públicos por diseño (el teléfono no tiene sesión web) y se autentican por token. |
| QA-05 | Registro siempre `cliente`; sin promoción a admin. |
| QA-06 | Login Google valida `aud`/`iss`/`exp`; vinculación solo si no hay `google_id` distinto; login por contraseña bloqueado si `password` es NULL. |
| QA-08 | CSRF en todas las mutaciones (helper `Core/Csrf.php`); POST obligatorio; sin `id`/`estado` de `$_GET` en escrituras. |
| QA-10/11 | Stock solo se descuenta al confirmarse el cobro; `restaurarStock()` transaccional al cancelar/rechazar. |
| QA-12 | Caja transaccional (`FOR UPDATE`, estado `abierta`, propietario, whitelist INGRESO/EGRESO, `rowCount()===1`). |
| QA-13 | Endpoints `verificacion_pagos` / `aprobar_verificacion_pago` / `rechazar_verificacion_pago` con CSRF y rol admin; `aprobarPago()` exige monto, unicidad de código y registra quién/cuándo. |
| QA-14 | Logout destruye la sesión; inactividad 30 min (`last_activity`); rotación de CSRF tras login/registro/login Google/cambio de contraseña/logout. |
| QA-21 | SQL parametrizado en verificación, delivery y grupos; decremento atómico de stock con guarda. |
| QA-22 | `reponen_stock` eliminado; rutas de caja y verificación en `$rutasAdmin`; webhook en `$rutasPublicas`. |
| QA-23 | Recuperación con mensaje genérico, rate-limit por sesión, 5 intentos por PIN con bloqueo; cambio de contraseña con contador de PIN (5 intentos, bloqueo 15 min). |
| QA-30 | `X-Forwarded-Proto` solo si la IP está en `TRUSTED_PROXIES`; `SESSION_COOKIE_SECURE` por `.env`. |
| QA-31 | `verificarPasswordActual` real con `password_verify()` + 6 intentos y bloqueo 30 s. |
| QA-32 | Mensajes de BD genéricos al usuario; detalle solo en `error_log()`. |
| QA-43 | `asignarRepartidor` valida rol `repartidor` y existencia; el controlador responde error si el modelo devuelve `false`. |
| QA-44 | ADB por `.env`, token con regex, `escapeshellarg()` en argumentos. |
| QA-45 | `redirect_to` con whitelist (`Core/Csrf.php::redirectSeguro`). |
| QA-46 | Rotación de CSRF tras login/logout/cambio de contraseña. |
| QA-50 | Borrado `Controllers/controllersMomentConsu.php` (0 referencias); borrados `listarUsers()`/`createUser()` de `controllersUser.php`. |
| QA-55 | Dirección en checkout: se puede comprar sin dirección guardada escribiéndola en el checkout; esa dirección es la del pedido y del perfil (una sola fuente, sin duplicar ni divergir). |

## Pendientes conocidos (no hechos en esta corrección)

- **Rate-limit por correo/IP en BD** para recuperación de contraseña: hoy
  es por sesión (best-effort). Con BD, guardar intentos por correo e IP.
- **Expiración del token de emparejamiento de caja**: hoy el token muere al
  cerrar la sesión, pero no tiene expiración temporal; falta columna de
  expiración en el esquema (no se modifica el esquema en esta tarea).
- **QA-17 (cobro directo con token de tarjeta)**: el checkout tokeniza la
  tarjeta en el navegador (SDK MercadoPago v2) pero el servidor sigue el
  flujo de **preferencia** (Checkout Pro) y no consume el token: el token
  caduca sin usarse y la tarjeta se teclea dos veces (form + modal de la
  preferencia). O quitar el paso de tokenización, o implementar el cobro
  directo con el token.
- **`toggleStatus()` / `validarAdmin()` duplicados** en varios
  controladores: `validarCsrf()` ya está centralizado en `Core/Csrf.php`;
  la extracción de los otros dos a una clase base queda pendiente (lógica
  distinta por controlador).
- **`listarRepartidores()`** devuelve también cajeros y administradores
  (la vista filtra por rol); el modelo debería filtrar `rol='repartidor'`.
- **IDs duplicados en el checkout** (`checkoutCalle`, `checkoutNumero`,
  etc. existen en el form principal y en el modal): hoy no rompe la compra
  (el modal usa `form.querySelector`), pero es frágil.
- **Logout por GET**: los enlaces de cierre de sesión siguen siendo GET sin
  CSRF (riesgo bajo: solo cierra la sesión, sin cambio de datos). Si se
  quiere, convertirlos a POST.
- **Cuentas solo-Google y cambio de contraseña**: `verificarPasswordActual`
  no puede verificar una contraseña que no existe; esas cuentas cambian la
  contraseña con el flujo PIN por correo.
- **QA-04 / reserva DeepSeek**: la protección del emparejamiento del
  escáner estaba reservada en `AGENTS.md` para DeepSeek; se aplicó por
  indicación expresa de la tarea. Confirmar con el usuario si se mantiene.
- **Finales de línea mezclados**: la copia mezcla archivos CRLF y LF
  (preexistente); los bloques editados en archivos CRLF usan LF. La
  normalización completa es tarea reservada (ver `AGENTS.md`).
- **Sin columna `stock_descontado` en `pedido`**: la guarda de idempotencia
  del descuento es por `pasarela_status` (ver `Models/pedidoModel.php`).
  Migración opcional (no aplicar sin BD):
  `ALTER TABLE pedido ADD COLUMN stock_descontado TINYINT(1) NOT NULL DEFAULT 0;`

## Cómo verificar sin BD viva

- `grep -rn pin_dev_helper Controllers/ Views/ Models/` → sin resultados.
- `grep -rn aprobacion_directa Controllers/ Models/` → sin resultados.
- `grep -rn "reponen_stock" index.php` → sin resultados.
- `grep -rn "ORDER BY id_sesion DESC LIMIT 1" Controllers/controlador_punto_venta.php` → sin resultados.
- `grep -rn "->query(\".*{\$" Models/verificacionPagoModel.php Models/deliveryModel.php Models/grupoMomentModel.php` → sin resultados.
- `node --check` en cada JS tocado (carrito, inventario, categorias_admin,
  delivery_admin, verificarPin, caja_punto_venta).
- `php -l` en cada view tocada (en el PC con XAMPP: `C:\xampp\php\php.exe -l <view.php>`).
- Flujo QA-55 (con BD de pruebas): usuario nuevo sin direcciones → escribe
  dirección en checkout → compra completa → el pedido, `envio_delivery` y
  el perfil muestran esa misma dirección.
