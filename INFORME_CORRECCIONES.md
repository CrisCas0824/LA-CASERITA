# INFORME DE CORRECCIONES — LA CASERITA (QA-01 a QA-55)

**Fecha:** 2026-11-06 · **Alcance:** corrección de los 54 hallazgos del informe QA
(`~/workspace/la-caserita-corregido-trabajo/INFORME_QA.md`) + el bug nuevo QA-55,
aplicada solo sobre la copia local `~/workspace/la-caserita-corregido/`.
**Nada modificado en Drive, nada ejecutado contra ninguna BD viva.**
**Sin PHP en esta VM** (`php: command not found`): la sintaxis PHP no pudo
verificarse con `php -l` aquí; queda pendiente en el PC con XAMPP/PHP 8.3.
**Node v24:** `node --check` OK en todos los JS propios.
**Sin secretos** en este informe ni en el entregable (sin contraseñas, tokens,
claves ni hashes).

## ⚠️ Advertencias — leer antes de usar este entregable

1. **NO importar `database/lacaserita_db_CORREGIDA.sql` sobre la BD viva sin
   backup previo.** La BD viva es MÁS NUEVA que el dump del 2026-10-24 (7
   usuarios en la captura del usuario, ids 1,2,3,4,5,6,8, frente a 6 en el
   dump, sin el id 8 cliente2). La SQL corregida es para instalación nueva
   (BD vacía). Para la BD viva, usar solo `database/MIGRACION_CORREGIDA.sql`
   (ALTERs sin borrar datos) y con respaldo previo.
2. **Rotar TODAS las credenciales** (QA-07): BD Wasmer, MercadoPago, SMTP,
   RENIEC y Google OAuth, en ese orden. Detalle en
   `docs/ROTACION_CREDENCIALES_QA07.md`. Borrar de Drive: `.env`,
   `.env.wasmer`, `database/backups/` (4 ficheros) y
   `database/local_staff_users.sql`.
3. **Poner `MP_WEBHOOK_SECRET` en el `.env` real** (panel MercadoPago >
   Webhooks) y `SESSION_COOKIE_SECURE=1` en producción.
4. **Crear el admin inicial por CLI** según `database/SEED_ADMIN_POR_CLI.md`
   (contraseña temporal de cambio obligatorio). El primer registro ya no es
   admin (QA-05).
5. **Probar en staging con BD de pruebas** antes de publicar: flujos QA-55,
   QA-02 (webhook), QA-03 (Yape Por Verificar), QA-13 (aprobar/rechazar
   verificación) y escáner POS. Ver "Cómo verificar" al final.

## Reglas del usuario aplicadas (prevalecen sobre el informe QA)

### Regla POS vs ecommerce (pagos)

- **Venta POS (mostrador): el CAJERO valida el pago, Yape y tarjeta.** Yape:
  el cajero verifica el código/voucher en la venta. Tarjeta: el cajero la
  valida en el terminal físico / en mostrador, **NO por MercadoPago online**.
  La venta registra quién (`id_usuario` del cajero) verificó el pago y con
  qué comprobante/código; solo entonces marca pagado. No hay auto-aprobado.
- **Venta ecommerce / online: ahí SÍ valida MercadoPago.** Tarjeta online
  solo vía MercadoPago (tokenización en navegador; PAN/CVV nunca llegan al
  servidor propio; confirmación por webhook + verificación contra la API,
  nunca por `$_GET['status']`). Yape online: con voucher, "Por Verificar"
  hasta aprobación manual.
- **Solo Yape y tarjeta.** Plin, Transferencia y Efectivo-contra-entrega
  eliminados del checkout online. Efectivo solo existe en POS.

### Regla 1 — No cambiar lo visual

Conservados diseño, textos, flujos visibles y pantallas tal como están. Las
correcciones son de lógica, seguridad y datos por debajo. Excepciones
imprescindibles, con mismo aspecto y mismos campos: campo de código Yape +
checkbox de verificación de tarjeta en los modales POS existentes; campo
oculto CSRF (invisible) en formularios; se eliminó de la UI la línea que
mostraba el prefijo del token del escáner (QA-42); el texto de estado del
carrusel ahora indica los formatos permitidos (QA-09).

### Contraseñas de usuario

Ya eran bcrypt (verificado por captura: 5 con hash, 2 NULL = cuentas solo
Google). **No se tocó el hashing.** NULL password = solo login con Google;
el login por contraseña está bloqueado para esas cuentas (QA-06). QA-20
sigue vigente SOLO para `smtp_pass` en texto plano en BD (ver QA-20).

## Estado por hallazgo

| QA | Severidad | Estado | Resumen |
|---|---|---|---|
| QA-01 | Crítica | HECHO | PIN de recuperación ya no se muestra en pantalla; CSRF + rate-limit en reenvío |
| QA-02 | Crítica | HECHO | Retorno MercadoPago nunca confía en `$_GET['status']`; webhook con firma HMAC |
| QA-03 | Crítica | HECHO | Eliminada `aprobacion_directa` en ecommerce; POS con verificación explícita del cajero |
| QA-04 | Crítica | HECHO* | Sin fallback a última caja; token rotado y fuera de lecturas; *5 rutas `pos_*` del teléfono siguen en `$rutasPublicas` por diseño (ver detalle) |
| QA-05 | Crítica | HECHO | Primer registro ya no es admin |
| QA-06 | Crítica | HECHO | Login Google valida `aud`/`iss`/`exp`; sin vinculación por correo solo |
| QA-07 | Crítica | DOCUMENTADO | Sacar de Drive + rotar (no se arregla en código); copia limpia verificada |
| QA-08 | Alta | HECHO | CSRF en todas las mutaciones; POST obligatorio; sin `id`/`estado` por GET en escrituras |
| QA-09 | Alta | HECHO | Carrusel con allowlist + MIME real + nombre aleatorio + `uploads/.htaccess` |
| QA-10 | Alta | HECHO | `pending` no descuenta stock ni pone "En Preparación"; descuento solo al aprobar, idempotente |
| QA-11 | Alta | HECHO | Sin descuento anticipado; `restaurarStock()` transaccional al cancelar/rechazar |
| QA-12 | Alta | HECHO | Caja transaccional con `FOR UPDATE`, propietario y `rowCount()===1` |
| QA-13 | Alta | HECHO | Endpoints aprobar/rechazar verificación implementados (antes no existían) |
| QA-14 | Alta | HECHO | Logout destruye la sesión; timeout de inactividad 30 min; CSRF rota |
| QA-15 | Crítica (frontend) | HECHO | XSS Logística Admin: flags HEX + `escDelivTicket()` en todo el render |
| QA-16 | Alta | HECHO | XSS buscador/tarjetas: `escH` + `escRegExp` |
| QA-17 | Alta | HECHO (frontend) / PENDIENTE (backend) | Sin PAN/CVV al servidor; tokenización en cliente; falta consumir el token en servidor (ver pendientes) |
| QA-18 | Alta | HECHO | 26 `json_encode` con 4 flags HEX; `onclick` → `data-*` + listener |
| QA-19 | Alta | HECHO | Eliminado `window.eval` del SPA; solo scripts con `src` de lista blanca |
| QA-20 | Alta | PARCIAL | Fallback a BD eliminado en `MailHelper`; `smtp_pass` a NULL; PENDIENTE: quitar el guardado en `configuracionModel.php` y rotar SMTP |
| QA-21 | Media | HECHO | Los 3 SQL interpolados parametrizados; decremento atómico de stock |
| QA-22 | Alta | HECHO | Sin alias `reponen_stock`; caja en `$rutasAdmin`; `verificacion_pagos` y webhook enrutados |
| QA-23 | Media | HECHO | Recuperación con CSRF, mensaje genérico, 5 intentos, misma política de contraseña |
| QA-24 | Media | HECHO | `.htaccess` y `router.php` bloquean md/yaml/toml/json/txt/csv; regla PHP con `[NC]` |
| QA-25 | Alta | HECHO | FK `venta→pedido`; huérfana documentada, no sembrada |
| QA-26 | Alta | HECHO | `import_db.php` reescrito (CLI, `CREATE DATABASE` + `USE`) |
| QA-27 | Alta | HECHO | Sin `DROP TABLE`; `import_db.php` exige `--confirm` y respaldo |
| QA-28 | Alta | HECHO | Migraciones PHP ya no crean tablas inline; usan SQL con guarda |
| QA-29 | Alta | HECHO | Distritos/QR con transacción, `--confirm` y validación de archivos |
| QA-30 | Media | HECHO | `X-Forwarded-Proto` solo con proxy de confianza; `SESSION_COOKIE_SECURE` por `.env` |
| QA-31 | Media | HECHO | `verificar_password_actual` real con `password_verify()` + intentos |
| QA-32 | Media | HECHO | Errores de BD genéricos al usuario; detalle solo en `error_log()` |
| QA-33 | Media | PARCIAL | `.gitignore` ampliado; PENDIENTE `git ls-files` en el repo real |
| QA-34 | Media | HECHO | Migración segura resuelve ids por subconsulta a `metodo_pago` |
| QA-35 | Media | HECHO (diagnóstico) / PENDIENTE (unificación) | `diagnostico_integridad.sql`; 0 descuadres en el dump; unificación de esquema pendiente documentada |
| QA-36 | Media | HECHO (parcial) | `APIS_NET_PE_TOKEN` en `.env.example`; `APP_DEBUG` leído en `index.php` |
| QA-37 | Media | HECHO | `verificacion_pagos` y `usuarios_admin` en el mapa de estilos del SPA |
| QA-38 | Media | PARCIAL | Extraídos `delivery_admin` y `caja_punto_venta` a JS; quedan 8 bloques inline pendientes |
| QA-39 | Media | HECHO | Eliminado `Scripts/inventario.js` duplicado (funciones portadas) |
| QA-40 | Media | HECHO | Borrados `home-spa.js` y `checkout_new.php` |
| QA-41 | Media | HECHO | SRI + `crossorigin` en 32 etiquetas CDN (+ 2 cargadas por JS) |
| QA-42 | Media | HECHO | Token del escáner fuera de la URL (POST + cabecera); CSP añadida |
| QA-43 | Media | HECHO | `asignarRepartidor` valida existencia y rol repartidor |
| QA-44 | Media | HECHO | ADB por `.env`, token con regex, `escapeshellarg()` |
| QA-45 | Baja | HECHO | `redirect_to` con whitelist por controlador |
| QA-46 | Baja | HECHO | CSRF rota tras login/logout/cambio de contraseña |
| QA-47 | Baja | HECHO | Subidas con MIME real, nombre aleatorio, permisos 0755/0644; URL validada |
| QA-48 | Baja | HECHO | Eliminados 166 `?v=time()`; versión por `filemtime` |
| QA-49 | Baja | HECHO | `type="button"` en botones; `alt` en imágenes; sin `value` en passwords |
| QA-50 | Baja | HECHO | Borrados `controllersMomentConsu.php` y `createUser()`/`listarUsers()` muertos |
| QA-51 | Baja | HECHO (verificación) | `app.yaml`/`wasmer.toml` sin secretos; verificación por curl documentada |
| QA-52 | Baja | HECHO (documentación) | PHPMailer 7.1.1 vendoreado; procedimiento de actualización en `Models/PHPMailer/ACTUALIZACION.md` |
| QA-53 | Baja | HECHO | Índices redundantes eliminados |
| QA-54 | Baja | HECHO (verificación) | 49 assets locales existentes, 0 rotos; 7 rutas de `Images/` sin verificar (carpeta no descargada) |
| QA-55 | Alta (nuevo) | HECHO | Dirección del checkout: una sola fuente, pedido y perfil con la misma dirección |

## Detalle de los fixes críticos

### QA-01 — PIN de recuperación visible en pantalla — HECHO
- Eliminado `pin_dev_helper` de `Controllers/controllersUser.php` y de
  `Views/Login/verificarPin.php` (grep limpio en Controllers/Views/Models).
- El PIN solo existe en el correo. `recuperarPassword`/`reenviarPin` con CSRF
  y rate-limit por sesión (máx. 3/hora, enfriamiento 60 s, sin resetear
  intentos). Mensaje de éxito genérico, sin enumeración de cuentas.
- Limitación: el destino de redirección difiere según exista el correo
  (indistinguibilidad total requeriría sesión PIN ficticia).

### QA-02 — Retorno de MercadoPago aprobable por GET — HECHO
- `Controllers/controllersPedido.php::mercadopagoRetorno()` reescrito: nunca
  confía en `$_GET['status']`; exige `payment_id`, `consultarPago()` no
  null, `external_reference === codigo_pedido`, `transaction_amount == total`
  (±0,01), `currency_id === 'PEN'`, no reutilización de `payment_id`, y no
  resucita pedidos `Cancelado`.
- Nuevo `mercadopagoWebhook()` con verificación de firma HMAC
  (`x-signature` + `x-request-id`, 401 si falla; fail-closed sin
  `MP_WEBHOOK_SECRET`), lógica compartida en `confirmarPagoDesdeApi()`.
- `index.php` añade `mercadopago_webhook` a `$rutasPublicas` (sin sesión,
  autenticado por firma) y su `case`. `Core/MercadoPagoService.php`:
  `verificarFirmaWebhook()`, `consultarPago()`, `getCurrencyId()`,
  `notification_url` en `crearPreferencia()`. `Config/mercadopago.php` +
  `.env.example` con `MP_WEBHOOK_SECRET`.

### QA-03 — Aprobación directa Yape/Plin/tarjeta — HECHO
- Sin `aprobacion_directa` en ecommerce (grep limpio en Controllers/Models).
  `crearPedido()` hace `unset($_POST['cc_numero'], $_POST['cc_cvv'],
  $_POST['cc_vencimiento'])` al inicio.
- Yape online nace "Por Verificar" con voucher obligatorio; tarjeta online
  solo vía preferencia MercadoPago. `Models/checkoutModel.php:130`
  `getMetodosPagoActivos()` filtra a solo Yape y tarjeta en el checkout
  online. `Models/pedidoModel.php`: clasificación reordenada (Yape → Por
  Verificar antes de la rama pasarela; sin descuento de stock al crear).
- **POS (no se rompió):** `Models/modelo_punto_venta.php::finalizarVenta(...,
  $verificacion)` exige `yape_verificado` + `yape_codigo` o
  `tarjeta_verificado`, y registra en `observacion` quién verificó
  ("Yape verificado por cajero #N (cód. …)" / "Tarjeta verificada en
  terminal por cajero #N (comp. …)").
  `Controllers/controlador_punto_venta.php::apiProcesarVenta()` lee esos
  campos + CSRF. Vista POS con campo de código Yape y checkbox de
  verificación de tarjeta en los modales existentes (mismo aspecto).

### QA-04 — Endpoints POS públicos — HECHO (con una desviación documentada)
- `apiEstadoSesion()` sin fallback a última caja abierta y sin `token` en
  respuestas de solo lectura; `apiValidarEmparejamiento()` rota el token
  (un solo uso, `CajaModel::rotarToken()`); `apiAbrirLectorEnCelular()`
  valida token con regex y usa ADB por `.env` + `escapeshellarg()`.
- `pos_abrir_lector_celular` sale de `$rutasPublicas` (ya estaba en
  `$rutasCajero`).
- **Desviación a confirmar:** las otras 5 rutas `pos_*` del teléfono
  (`pos_escaner_movil`, `pos_escanear_movil`, `pos_validar_emparejamiento`,
  `pos_estado_sesion`, `pos_escaneos_pendientes`) **se quedan en
  `$rutasPublicas` a propósito**: el teléfono no tiene sesión web y se
  autentica por token de emparejamiento; sacarlas de públicas rompería el
  escáner móvil (el middleware de `$rutasCajero` exige sesión de
  cajero/admin). Quedan endurecidas por token (sin fallback, rotación, sin
  token en lecturas). Esta protección estaba reservada en `AGENTS.md` para
  DeepSeek; se aplicó por indicación expresa del encargo.

### QA-05 — Primer registro = admin — HECHO
- `Models/userModel.php`: `registrarUsuario()` y `crearUsuarioGoogle()`
  siempre `'cliente'`; sin promoción a admin. Admin inicial por seed/CLI
  (`database/SEED_ADMIN_POR_CLI.md`, sin hashes en archivos).

### QA-06 — Login Google sin validar `aud` — HECHO
- `Controllers/controllersUser.php::loginGoogle()`: valida
  `aud === GOOGLE_CLIENT_ID` (fail-closed si vacío), `iss` y `exp`;
  vinculación por correo solo si no hay `google_id` distinto y sin
  contraseña local; `Models/userModel.php::vincularGoogleId()` con guarda.
- `login()` bloquea cuentas con `password` NULL/vacío ("inicia sesión con
  Google").

### QA-07 — Secretos y volcados en Drive — DOCUMENTADO (no se arregla en código)
- Borrar de Drive: `.env` (24 claves), `.env.wasmer` (24 claves),
  `database/backups/database_sql_previo_20261019.sql`,
  `database/backups/database_sql_previo_20261019_145318.sql`,
  `database/backups/lacaserita_db_20261019_143542.sql`,
  `database/backups/lacaserita_db_20261019_145318_delivery.sql`,
  `database/local_staff_users.sql` (1 `INSERT` en `usuario`, 3 filas).
- Rotar, en este orden: 1) BD Wasmer, 2) MercadoPago, 3) SMTP (y poner a
  nulo `smtp_pass` en `configuracion_correo`, QA-20), 4) RENIEC, 5) Google
  OAuth. Detalle en `docs/ROTACION_CREDENCIALES_QA07.md`.
- Verificado en la copia corregida: ningún `.env`/`.env.wasmer`, solo
  `.env.example` con valores de secretos vacíos; 0 archivos `.log`/`.zip`/
  `.token`/`.timestamp`/`.bak`/`.sqlite`/`.db`; 0 secretos hardcodeados en PHP.

### QA-08 — CSRF ausente — HECHO
- Helper centralizado `Core/Csrf.php` (`requirePostAndToken`, `validate`,
  `rotate`, `redirectSeguro`); `index.php` lo requiere antes de despachar.
- POST + CSRF exigidos en productos (4 métodos), categorías (4), grupos (4),
  inventario, carrito (4 mutaciones), AdminERP (11), pedidos, usuarios y
  cuentas. Sin `id`/`estado` de `$_GET` en escrituras (los GET restantes son
  solo lectura). `Core/Security.php::validateSameOrigin()` rechaza POST sin
  Origin/Referer (salvo webhook, autenticado por firma).
- `<?= Csrf::field() ?>` en 11 formularios; JS cableado (`carrito.js`,
  `Vistas/Inventario/inventario.js`, `Admin/categorias_admin.js`,
  `proveedores_admin.php`, `carrusel_admin.php`, `Vistas/Admin/delivery_admin.js`).
- Hallazgo al cablear: `Views/Home/home_usuario.php:1279` llamaba a
  `confirmarEliminar()`, función que **no existía en ningún archivo**
  (botón de eliminar de admin roto desde antes); se definió para eliminar
  por POST + CSRF (sin cambiar lo visible).

### QA-09 / QA-47 — Subidas — HECHO
- Nuevo `Core/UploadHelper.php` (finfo + getimagesize, extensión derivada
  del MIME, nombre `random_bytes()`, máx. 3 MB, 0755/0644) aplicado al
  carrusel, producto (3 MB), categoría y grupo (2 MB). `imagen_url`
  validada contra allowlist (relativa `uploads/`/`Images/`/`Imagenes/` o
  http(s) del propio dominio o `images.unsplash.com`; prohibidos
  `javascript:`/`data:`). 0 `mkdir 0777` restantes en código propio.
- `uploads/.htaccess` con `php_flag engine off` + `FilesMatch` que niega
  `.php/.phtml/.phar/.cgi/.pl/.py/.sh/.exe` + `Options -ExecCGI`.
- Frontend: `accept="image/jpeg,image/png,image/webp"` en carrusel,
  inventario y categorías; validación cliente (tipo + 3 MB).
- Nota: en categoría se deja de aceptar `gif` (allowlist jpg/jpeg/png/webp,
  igual que el voucher); los gif ya guardados siguen sirviéndose.

### QA-10 / QA-11 — Stock — HECHO
- `crearPedido()` no descuenta stock; `confirmarPagoPasarela()` descuenta
  solo en `approved` con guarda por `pasarela_status` (idempotente);
  `pending`/`in_process` solo actualiza estado de pasarela.
- `updateEstadoPedido()` y `cancelarPedidoPasarela()` restauran stock con
  `restaurarStock()` transaccional + Kardex ENTRADA.
  `verificacionPagoModel.php::aprobarPago()` descuenta atómicamente
  (`stock >= cantidad`); `rechazarPago()` restaura solo si había descuento.
- Sin columna `stock_descontado` (no se modifica el esquema en esta tarea;
  migración opcional documentada).

### QA-12 — Caja — HECHO
- `Models/cajaModel.php`: `abrirCaja`/`registrarMovimiento`/`cerrarCaja`
  transaccionales con `FOR UPDATE`, validación de `abierta` + propietario,
  whitelist INGRESO/EGRESO, `UPDATE ... WHERE estado='abierta'` con
  `rowCount()===1`; nuevo `rotarToken()`.

### QA-13 — Verificación de pagos huérfana — HECHO
- `Controllers/controllersPedido.php`: `verificacionPagos()` (admin),
  `aprobarVerificacionPago()` y `rechazarVerificacionPago()` (POST + CSRF +
  rol admin + JSON; motivo obligatorio al rechazar). `index.php`: rutas en
  `$rutasAdmin` y sus `case`.
- `Views/Admin/verificacion_pagos.php`: token CSRF en ambos fetch.
  `verificacionPagoModel.php::aprobarPago()` exige monto == total (±0,01),
  unicidad de `codigo_operacion`, rechaza vouchers marcador y registra
  quién/cuándo.

### QA-14 — Logout — HECHO
- `logout()` destruye la sesión de verdad (vacía `$_SESSION`, expira
  cookie, `session_destroy()`, nueva sesión + `session_regenerate_id(true)`
  + `Csrf::rotate()`; solo conserva el carrito).
- `index.php`: `last_activity` con timeout de 30 min. Rotación de CSRF tras
  login, registro, login Google y cambio de contraseña. Logout sigue siendo
  GET-compatible (enlaces en sidebars): sin CSRF por decisión documentada
  (riesgo residual bajo: solo cierra sesión).

### QA-15 / QA-16 / QA-18 — XSS — HECHO
- Logística Admin: `json_encode` con 4 flags HEX; render con
  `escDelivTicket()` en todos los campos; `onclick` → `data-deliv-envio` +
  listener delegado. Script extraído a
  `Scripts/Vistas/Admin/delivery_admin.js`.
- Buscador/tarjetas (`Scripts/app.js`): `escH`, `escRegExp`,
  `resaltarTermino`, `imgSegura`.
- 26 `json_encode` con 4 flags HEX en `Views/`; usuarios admin con `data-*`
  + listener; solo se incrustan 7 campos seguros del usuario (antes el
  registro completo, incluido el hash, iba en el HTML).

### QA-17 — Tarjeta y CVV al servidor propio — HECHO (frontend) / PENDIENTE (backend)
- Frontend: campos `cc_numero`/`cc_cvv` sin `name` (no se envían),
  hidden `mp_card_token`, SDK MercadoPago + `MP_PUBLIC_KEY`,
  `Scripts/checkout.js` tokeniza con `createCardToken` (fail-closed).
  Verificado por grep: `cc_cvv` nunca se lee en servidor; `cc_numero` solo
  queda en `Controllers/controllersPedido.php:357` (rama `aprobacion_directa`
  eliminada; solo comentario + `unset`).
- **Pendiente:** el servidor usa preferencia (Checkout Pro) y no consume el
  token: la tarjeta se teclea dos veces. O quitar la tokenización, o
  implementar cobro directo con el token (ver "Pendientes").

### QA-19 — `window.eval` en el SPA — HECHO
- `Scripts/admin-spa.js`: eliminado `window.eval(scriptCode)`,
  `$.parseHTML(..., true)` y la inyección de `<style>`. Ahora
  `$.parseHTML(..., false)`; solo scripts con `src` de lista blanca
  (`Scripts/Admin/`, `Scripts/Vistas/`, `users-admin.js`,
  `scanner-camara.js`, `table-kebab-menu.js`, `normalizador-modales.js`,
  `flash-toast.js`), cargados en orden con elementos `<script>`.
- Comportamiento interino: si el fragmento trae JS inline no vacío, carga
  completa (`window.location.href`, misma URL y mismo contenido) hasta que
  esa vista se extraiga (QA-38). Navegación SPA limpia: `delivery_admin`,
  `pos`, `inventario`, `caja_admin`, `ventas_admin`, `kardex_admin`,
  `configuracion_admin`, `dashboard_ganancias`, `reportes_admin`,
  `mi_perfil_admin`, `productos_admin`. Fallback: `carrusel_admin`,
  `categorias_admin`, `compras_admin`, `proveedores_admin`,
  `verificacion_pagos`, `usuarios_admin`.
- Tras quitar el eval, se quitó `'unsafe-eval'` de la CSP
  (`'unsafe-inline'` sigue porque quedan JS/CSS inline, QA-38).

### QA-20 — Contraseña SMTP en texto plano — PARCIAL
- **Hecho (BD):** `smtp_pass` y `smtp_user` a NULL en seed y migración.
  `Models/MailHelper.php`: eliminados el fallback a BD **y** el de
  `Config/mail.php`; credenciales solo por `.env`.
- **Pendiente:** `Models/configuracionModel.php` aún permite guardar
  `smtp_pass` desde el admin (hay que quitar ese campo para no reintroducir
  el secreto) y **rotar la contraseña SMTP actual** (estuvo expuesta).

### QA-21 / QA-22 / QA-23 / QA-30 / QA-31 / QA-32 / QA-43 / QA-44 / QA-45 / QA-46 — HECHO
- QA-21: los 3 SQL interpolados parametrizados; decremento atómico de stock.
- QA-22: eliminado el alias `reponen_stock`; `apertura_caja`/`cierre_caja`/
  `movimiento_caja` en `$rutasAdmin` (la vista `caja_admin` sigue siendo
  solo lectura, sin botones; las rutas existen para el cierre de la sesión
  heredada id 10 por lógica normal); `home_admin` sí tenía `case`
  (corrección de un análisis previo).
- QA-23: CSRF en las 4 acciones de recuperación, mensaje genérico idéntico,
  5 intentos por PIN con bloqueo, misma política de contraseña que en
  registro (8+, mayúscula, número, especial). `cambiarPassword()` con
  contador de intentos del PIN (5 intentos → bloqueo 15 min).
  Rate-limit por correo/IP sigue siendo por sesión (best-effort); el de BD
  queda pendiente.
- QA-30: `isHttps()` solo confía en `X-Forwarded-Proto` si `REMOTE_ADDR`
  está en `TRUSTED_PROXIES` (por `.env`; vacía = ningún proxy).
- QA-31: `verificarPasswordActual()` real con `password_verify()` +
  intentos (cuentas solo-Google cambian la contraseña por el flujo PIN).
- QA-32: mensajes genéricos al usuario; detalle solo en `error_log()`.
- QA-43: `asignarRepartidor` valida existencia y `rol='repartidor'`
  (error 422 si no). Pendiente menor: `listarRepartidores()` sigue
  devolviendo también cajero/admin (la vista filtra).
- QA-44: ADB por `ADB_PATH` (`.env`), token con regex, `escapeshellarg()`.
  Documentado no ejecutar ADB desde el proceso web en producción.
- QA-45: `redirect_to` con whitelist por controlador.
- QA-46: CSRF rota tras login, registro, login Google, logout y cambio de
  contraseña.

### QA-24 / QA-42 / QA-51 / QA-52 / QA-54 — HECHO (verificación/documentación)
- QA-24: `.htaccess` ampliado a `.(md|yaml|yml|toml|json|txt|csv)` y
  `RewriteRule \.(php[0-9]*|phtml|phar)$ - [R=404,L,NC]`; `router.php`
  ampliado a `json|txt|csv`. Protección ideal: document root público
  separado.
- QA-42: token del escáner fuera de la URL (6 fetches a POST con cuerpo
  `FormData` + cabecera `X-Scanner-Token`; 0 fetches con token en URL);
  sin prefijo en UI; CSP restrictiva en `Core/Security.php::sendHeaders()`
  (`default-src 'self'`, excepciones para Google/MercadoPago/CDN;
  `'unsafe-inline'` transitorio, `'unsafe-eval'` eliminado).
  Excepción documentada: la URL de emparejamiento del QR/enlace móvil sí
  lleva el token porque el teléfono lo necesita; eliminarlo exige un
  intercambio por código de emparejamiento en backend.
- QA-51: `app.yaml`/`wasmer.toml` sin secretos; `router.php` es la única
  capa en Wasmer (verificación por curl en despliegue real).
- QA-52: PHPMailer 7.1.1 vendoreado; procedimiento en
  `Models/PHPMailer/ACTUALIZACION.md`; pendiente recomendado: Composer +
  `composer audit`.
- QA-54: 49 assets locales existentes, 0 rotos; 7 rutas de `Images/` sin
  verificar (carpeta no descargada).

### QA-25 a QA-29, QA-33 a QA-36, QA-53 — Base de datos — HECHO (salvo lo indicado)
- QA-25: FK `venta.id_pedido → pedido.id_pedido ON DELETE RESTRICT` en
  `schema.sql`, CORREGIDA y MIGRACION (con guarda de huérfanos). La venta
  huérfana (id_venta=15, id_pedido=25) solo existía en los 4 respaldos
  2026-10-19 (eliminados); no existe en el dump 2026-10-24 (venta vacía);
  no se siembra y no se inventa el pedido 25.
- QA-26: `import_db.php` reescrito (solo CLI, `CREATE DATABASE IF NOT
  EXISTS` + `USE`, docstring corregido).
- QA-27: `schema.sql` y CORREGIDA sin `DROP TABLE` (23× `CREATE TABLE IF
  NOT EXISTS`); `import_db.php` exige `--confirm` y `--force` si la BD ya
  tiene tablas, con aviso de respaldo.
- QA-28: `patch_tables.php`, `migracion_pedido_pago.php` y
  `update_distritos_chiclayo.php` ya no crean tablas inline: invocan
  `migracion_venta.sql`, `migracion_pedido_pago.sql` y
  `migracion_distritos_chiclayo.sql` (definiciones exactas de `schema.sql`).
- QA-29: distritos/QR con transacción, `--confirm` obligatorio, la
  desactivación `id>5` solo con `--incluir-desactivar-distritos`, registro
  de lo cambiado. `update_qr_paths.php` valida que
  `uploads/qr/qr_yape.svg` exista antes del UPDATE. QR de Plin eliminado
  (`uploads/qr/qr_plin.svg` borrado; Plin fuera del checkout).
- QA-33: `.gitignore` con `/uploads/*` (y `!/uploads/.gitkeep`) y
  excepciones para los 4 SQL nuevos. Pendiente: `git ls-files` en el repo
  real (sin `.git` en esta copia).
- QA-34: migración segura resuelve ids por subconsulta a `metodo_pago`
  (`WHERE LOWER(nombre) LIKE …`); Plin/Transferencia quedan
  `id_metodo NULL`, listados en la verificación.
- QA-35: `diagnostico_integridad.sql` (stock, direcciones, huérfanos,
  comprobantes, métodos, SMTP). En el dump: **0 descuadres (34/34)**.
  Unificación de esquema pendiente documentada en `BASE_DATOS.md`
  (rompería código existente).
- QA-36: `APIS_NET_PE_TOKEN=` en `.env.example`; `APP_DEBUG` leído en
  `index.php` (líneas 13–17; `display_errors` solo con `APP_DEBUG=1`).
- QA-53: índices redundantes eliminados (`idx_usuario_correo`,
  `idx_producto_codigo_barras`).

### QA-37 / QA-38 / QA-39 / QA-40 / QA-41 / QA-48 / QA-49 — Frontend — HECHO (salvo QA-38 parcial)
- QA-37: `verificacion_pagos` y `usuarios_admin` en el mapa
  `actionStylesheets` de `admin-spa.js`.
- QA-38 — PARCIAL: extraídos `delivery_admin.php` (~44,7 k caracteres) →
  `Scripts/Vistas/Admin/delivery_admin.js` (886 líneas) y
  `caja_punto_venta.php` (~70,6 k) → `Scripts/Vistas/Cajero/caja_punto_venta.js`
  (1.464 líneas); config por `data-*` con JSON HEX; 4 bloques flash a
  `Scripts/flash-toast.js`; `header_principal.php` ya no instancia
  `PedidoModel`. Los 3 `<link>` citados estaban dentro de `doc.write()` de
  iframes de impresión (ya correctos). **Pendientes:** extraer 8 bloques
  inline restantes (`carrusel_admin` 19,6 k, `categorias_admin`,
  `compras_admin` 10,9 k, `proveedores_admin` 29,1 k,
  `verificacion_pagos` 15,6 k, `usuarios_admin` 13,9 k, `checkout` 17,5 k,
  `home_usuario` 130 caracteres) — volumen y riesgo de regresión sin
  PHP/navegador en esta VM; el fallback de QA-19 los mantiene funcionando
  con carga completa.
- QA-39: eliminado `Scripts/inventario.js` (funciones portadas a
  `Scripts/Vistas/Inventario/inventario.js`; 4 funciones sin referencias
  no portadas).
- QA-40: borrados `Scripts/home-spa.js` y `Views/Checkout/checkout_new.php`.
- QA-41: SRI + `crossorigin` en 32 etiquetas CDN (+ 2 cargadas por JS).
  Sin SRI (no admiten hash estable): Google GSI ×3, Google Fonts y SDK
  MercadoPago.
- QA-48: eliminados 166 `?v=time()`; quedan 0.
- QA-49: `type="button"` en los 8 botones que quedaban sin `type`;
  `alt=""` en 12 imágenes; sin `value` en inputs de contraseña.

### QA-55 — Bug de dirección en compra online — HECHO
**Causa raíz:** `Views/Checkout/checkout.php:53` exigía `$tieneDireccion` y
el botón "Hacer pedido" nacía `disabled` sin que ningún JS lo re-habilitara
al escribir la dirección (la rama de creación en
`controllersPedido.php:192-266` nunca se alcanzaba). Además el checkout
tenía dos formularios (`formCheckout` → `crear_pedido` y
`formNuevaDireccionCheckout` → `crear_direccion`, el flujo "regístrala en
perfil primero") con IDs duplicados, y `Scripts/checkout.js:377-416`
creaba la dirección por AJAX separado y solo entonces fijaba el
`id_direccion` oculto. Y `crearDireccionCompleta` usaba `esPrincipal=1`
siempre (desplazaría la principal existente en cada compra) sin deduplicar.

**Corrección aplicada:**
- `Views/Checkout/checkout.php`: `$puedeContinuar` ya no exige
  `$tieneDireccion`; IDs del modal renombrados a `md*`; hidden
  `id_distrito` por defecto `''`.
- `Scripts/checkout.js`: sincroniza `mdIdDistrito`; vacía `id_direccion`
  si lo escrito difiere de la guardada.
- `Controllers/controllersPedido.php::crearPedido`: rama delivery
  reescrita (`direccionEscritaDifiere()`): si lo escrito no difiere de la
  guardada se usa; si difiere se reutiliza una idéntica
  (`buscarDireccionIgual`) o se crea con `esPrincipal=1` **solo si no
  tenía ninguna** (la principal existente no se desplaza).
- `Models/direccionModel.php`: `buscarDireccionIgual()`,
  `obtenerIdDistritoPorNombre()`, `tieneDireccionPrincipal()`,
  `marcarComoPrincipal()`, `crearDireccion` devuelve `int|false`.
- `Controllers/controllersDireccion.php::responderResultado()` devuelve
  `id_direccion` en el AJAX.
- **BD:** `direccion.usuario_principal` (columna generada) + UNIQUE
  `uq_direccion_principal_usuario` (una sola principal por usuario);
  `envio_delivery.id_direccion` nuevo + FK `fk_envio_direccion` a la
  misma dirección del pedido; migración con resolución de multi-principal
  (conserva la más reciente) y relleno de `envio_delivery.id_direccion`
  desde `pedido.id_direccion`; diagnósticos B1–B4 en
  `diagnostico_integridad.sql`.

**Prueba:** 1) usuario nuevo sin ninguna dirección → 2) escribe
calle/número/distrito en el checkout → 3) compra completa sin ir al perfil
→ 4) comprobar que el pedido y `envio_delivery` tienen esa dirección y que
el perfil muestra esa misma dirección (y que queda como principal).
**Latente (no cambiado, por la regla de no tocar lo visual):** IDs
duplicados en el checkout (`checkoutCalle`, `checkoutNumero`, etc. en form
principal y modal).

## Base de datos corregida

### `database/lacaserita_db_CORREGIDA.sql` (60 KB)
Esquema limpio + seed del dump 2026-10-24. Sin `DROP TABLE` (23× `CREATE
TABLE IF NOT EXISTS`), con `CREATE DATABASE IF NOT EXISTS lacaserita_db` +
`USE`, FK `venta→pedido`, sin secretos ni hashes, `smtp_pass`/`smtp_user`
NULL, 3 métodos de pago (efectivo, Yape, tarjeta), sin Plin/Transferencia,
sin sesiones sembradas. Cabecera con 10 advertencias (incl. no importar
sobre BD viva).

Seed: 11 INSERTs — usuario 6, momento_consumo 5, grupo_momento 14,
categoría 35, distrito_delivery 14, metodo_pago 3, proveedor 2, producto
34, inventario 34, configuracion_correo 1, configuracion_tienda 1. Las 10
tablas de movimientos quedan vacías (detalle_pedido, direccion,
envio_delivery, kardex, movimiento_caja, pago_verificacion, pedido,
pedido_pago, reposicion, venta), como en el dump.

Normalizaciones (sin inventar datos personales):
- `''` → NULL (anulables): `producto.descripcion` ×6,
  `usuario.telefono` ×2, `metodo_pago.descripcion` ×3.
- `usuario.password`: 4 hashes → NULL (los 2 usuarios solo-Google ya
  tenían NULL y conservan su `google_id`; los 4 locales quedan sin acceso
  por contraseña hasta fijarla por CLI).
- `configuracion_correo.smtp_user` y `smtp_pass` → NULL (credenciales).
- `metodo_pago.numero_cuenta` y `titular` → NULL (datos de cuenta del
  comercio; se reintroducen por admin tras instalar). Yape
  `requiere_comprobante` 0 → 1 (voucher Por Verificar).
- Eliminadas del seed: Plin (id 3) y Transferencia Bancaria (id 5); ids 3
  y 5 libres, no se reutilizan. `AUTO_INCREMENT` de `metodo_pago` queda
  en 6.
- No sembradas: `sesion_caja` (2 filas del dump, con tokens) y
  `sys_sessions` (0 filas) — estado en caliente, no seed.
- Quedó NULL como en el dump (sin dato real, sin inventar): apellidos /
  teléfonos / DNI / `google_id` / `avatar_url` / `bloqueo_until` de
  usuarios, `imagen_url` / `imagen_2..4` de productos. Los apellidos `1`
  de cajero/repartidor se conservan tal cual vienen del dump (placeholder
  de origen, no corregido).

### `database/MIGRACION_CORREGIDA.sql`
ALTERs reiterables para BD existente sin borrar datos: diagnóstico previo
(huérfanos, duplicados, multi-principal), resolución de multi-principal,
`usuario_principal` + UNIQUE, `envio_delivery.id_direccion` + FK +
relleno desde pedido, FK `venta→pedido` (solo si no hay huérfanos, con
bloque de archivado comentado), borrado de índices redundantes, SMTP a
NULL, limpieza de métodos, deriva `distrito_delivery`, UNIQUE de
comprobante opcional comentado, verificación final con SELECTs.

### `database/CERRAR_SESION_CAJA_10.sql`
Cierre de la sesión 10 (admin, `CAJA-01`, abierta 2026-10-01) por lógica
normal con arqueo, misma fórmula que `cajaModel::cerrarCaja`
(`efectivo_esperado = monto_apertura + ventas_efectivo + ingresos_extra −
egresos`, desglose por `pedido_pago` + pedidos sin desglose).
Placeholders obligatorios `@dinero_contado` y `@observacion` (NULL = no se
cierra nada), guardas (sesión 10 abierta y sesión 12 abierta),
`WHERE id_sesion=10 AND estado='abierta'`, verificación final de que la 12
sigue abierta. Sin ejecutar contra nada; sin montos inventados.

### Discrepancia dump (6 usuarios) vs captura (7 usuarios)
El dump 2026-10-24 trae 6 usuarios (ids 1–6); la captura del usuario
muestra 7 (ids 1,2,3,4,5,6,8 — falta el id 8, cliente2). La BD viva es
más nueva. El seed conserva los 6 del dump y lo advierte en su cabecera,
en `BASE_DATOS.md` y en `DESPLIEGUE.md`: **nunca importar el seed sobre la
BD viva**; para la viva solo `MIGRACION_CORREGIDA.sql`.

## Archivos borrados (código muerto, con evidencia grep)

| Archivo | Evidencia |
|---|---|
| `Controllers/controllersMomentConsu.php` | Clase con typo `moentoController`, nunca instanciada; grep en todo el árbol: 0 referencias |
| `Views/Checkout/checkout_new.php` | Placeholder de 16 bytes; grep: 0 referencias |
| `Scripts/home-spa.js` | grep en todo el árbol: 0 referencias |
| `Scripts/inventario.js` (437 líneas) | Duplicado de `Scripts/Vistas/Inventario/inventario.js`; funciones portadas; 4 funciones sin referencias no portadas |
| `database/backups/` (4 ficheros) | Datos reales; eliminados de la copia (no del Drive — eso lo hace el usuario, QA-07) |
| `database/local_staff_users.sql` | Contenía hashes; sustituido por `database/SEED_ADMIN_POR_CLI.md` |
| `uploads/qr/qr_plin.svg` | Plin fuera del checkout; su QR ya no se referencia |
| `createUser()` / `listarUsers()` en `Controllers/controllersUser.php` | Métodos muertos; grep: 0 referencias (el `createUser` de `Models/userModel.php` es otro método, en uso) |

Verificado tras los borrados: 0 referencias a `controllersMomentConsu`,
`home-spa.js`, `checkout_new.php`, `local_staff_users`,
`database/backups` en `index.php`/`Views`/`Scripts`/`Controllers`/`Core`/
`Config`.

## Archivos creados / modificados (resumen)

- Creados: `Core/Csrf.php`, `Core/UploadHelper.php`, `uploads/.htaccess`,
  `database/lacaserita_db_CORREGIDA.sql`,
  `database/MIGRACION_CORREGIDA.sql`,
  `database/CERRAR_SESION_CAJA_10.sql`,
  `database/diagnostico_integridad.sql`,
  `database/migracion_venta.sql`, `database/migracion_pedido_pago.sql`,
  `database/migracion_distritos_chiclayo.sql`,
  `database/SEED_ADMIN_POR_CLI.md`, `docs/ROTACION_CREDENCIALES_QA07.md`,
  `docs/CORRECCIONES_QA_BACKEND.md`,
  `Models/PHPMailer/ACTUALIZACION.md`,
  `Scripts/Vistas/Admin/delivery_admin.js`,
  `Scripts/Vistas/Cajero/caja_punto_venta.js`, `Scripts/flash-toast.js`.
- Modificados principales: `index.php`, `Controllers/controllersPedido.php`,
  `controllersUser.php`, `controllersCuenta.php`, `controlador_punto_venta.php`,
  `controllersAdminERP.php`, `controllersProduct.php`,
  `controllersCategory.php`, `controllersGrupMoment.php`,
  `controllersInventory.php`, `controllersCarrito.php`,
  `controllersCheckout.php`, `controllersDireccion.php`,
  `Models/pedidoModel.php`, `modelo_punto_venta.php`, `cajaModel.php`,
  `userModel.php`, `direccionModel.php`, `verificacionPagoModel.php`,
  `deliveryModel.php`, `grupoMomentModel.php`, `MailHelper.php`,
  `Core/Security.php`, `Core/MercadoPagoService.php`,
  `Config/mercadopago.php`, `.env.example`, `.htaccess`, `router.php`,
  `database/schema.sql`, `database/import_db.php`,
  `database/migracion_normalizacion_segura.sql`,
  `docs/BASE_DATOS.md`, `docs/DESPLIEGUE.md`.
- Inventario final del árbol: 216 archivos (115 PHP, 31 JS, 40 CSS, resto
  SQL/MD/config).

## Pendientes y por qué

1. **QA-17 (backend):** el checkout tokeniza la tarjeta (SDK MercadoPago
   v2) pero el servidor usa preferencia (Checkout Pro) y no consume el
   token: la tarjeta se teclea dos veces. Decidir: o quitar la
   tokenización, o implementar cobro directo con el token.
2. **QA-20 (resto):** `Models/configuracionModel.php` aún permite guardar
   `smtp_pass` desde el admin; hay que quitar ese campo. Rotar la
   contraseña SMTP actual (estuvo expuesta).
3. **QA-04 (confirmar):** las 5 rutas `pos_*` del teléfono siguen en
   `$rutasPublicas` por diseño (el teléfono no tiene sesión web; se
   autentica por token endurecido). Si se exige sacarlas, hay que cambiar
   el middleware para aceptar token de emparejamiento como sesión.
4. **QA-38 (resto):** 8 bloques JS inline pendientes de extraer
   (`carrusel_admin`, `categorias_admin`, `compras_admin`,
   `proveedores_admin`, `verificacion_pagos`, `usuarios_admin`, `checkout`,
   `home_usuario`). El fallback de QA-19 los mantiene funcionando.
5. **QA-33:** ejecutar `git ls-files` en el repo real para verificar si
   `.env`/`database.sql` están en el historial; purgar con `git filter-repo`
   o recrear el repositorio si hace falta.
6. **QA-07 (usuario):** borrar los 7 archivos de Drive y rotar todas las
   credenciales (ver lista arriba).
7. **Voucher en checkout:** el input `captura_voucher` NO existe en
   `Views/Checkout/checkout.php` (solo quedan las funciones JS
   `previewVoucherImage`/`removeVoucherImage` que referencian un
   `#captura_voucher` inexistente); el backend sí lo espera en
   `controllersPedido.php:433-437` (valida con `finfo`). Si el voucher
   debe subirse en checkout, falta el input en la vista (o se sube en otro
   flujo). No se tocó por la regla de no cambiar lo visual/flujo.
8. **Varios menores:** rate-limit por correo/IP en BD; expiración temporal
   del token de caja (falta columna en esquema); extracción de
   `toggleStatus()`/`validarAdmin()` a clase base; `listarRepartidores()`
   con filtro de rol; IDs duplicados en checkout; logout GET→POST
   (opcional); `Images/` (7 rutas sin verificar, carpeta no descargada);
   expiración/rotación del token de caja; `mostrarToast` en
   `Scripts/checkout.js` interpola mensajes del servidor en `innerHTML`
   (vector XSS menor, observación).
9. **Puesta en marcha:** `MP_WEBHOOK_SECRET` en `.env`, admin inicial por
   seed/CLI, `SESSION_COOKIE_SECURE=1` en producción, `TRUSTED_PROXIES` si
   hay proxy.

## Cómo verificar

### Sin BD viva (ya comprobado en esta VM)
- `grep -rn pin_dev_helper Controllers/ Views/ Models/` → limpio.
- `grep -rn aprobacion_directa Controllers/ Models/` → limpio.
- `grep -rn reponen_stock index.php` → limpio.
- `grep -rn "ORDER BY id_sesion DESC LIMIT 1" Controllers/controlador_punto_venta.php` → limpio.
- `grep -rn '\$2y\$' database/*.sql` → 0 (sin hashes en SQL).
- `node --check` OK en todos los JS propios (31 archivos).
- Balance `{}`/`()` verificado con Python en los PHP editados por backend.

### En el PC del usuario (XAMPP/PHP 8.3, BD de pruebas)
1. `C:\xampp\php\php.exe -l <archivo.php>` por cada PHP tocado (no hay PHP
   en esta VM; es obligatorio antes de desplegar).
2. Instalación nueva: `php database/import_db.php --confirm
   --file=database/lacaserita_db_CORREGIDA.sql` en BD vacía; verificar:
   usuario 6, categoría 35, producto 34, inventario 34, metodo_pago 3,
   pedido 0, venta 0, sesion_caja 0. Ejecutar
   `database/diagnostico_integridad.sql`: todo 0 filas salvo C4 (3 métodos).
3. **QA-55:** usuario nuevo sin direcciones → escribe dirección en
   checkout → compra completa sin ir al perfil → pedido,
   `envio_delivery` y perfil muestran esa misma dirección (y queda como
   principal).
4. **QA-02:** pagar con tarjeta en sandbox; comprobar que el pedido se
   confirma por webhook (DevTools → Network: el POST a `crear_pedido` no
   contiene `cc_numero`/`cc_cvv`) y que visitar el retorno con
   `status=approved` y sin `payment_id` válido NO marca pagado.
5. **QA-03:** intentar Yape online con código inventado → debe quedar "Por
   Verificar", no pagado. En POS: venta Yape sin código verificado → debe
   rechazar; con código + verificación del cajero → pagado con registro de
   quién verificó.
6. **QA-13:** aprobar/rechazar verificación como admin (monto distinto al
   total → debe rechazar; código duplicado → debe rechazar).
7. **QA-04:** escáner por QR y polling del POS sin token en URL (DevTools →
   Network: ningún `pos_estado_sesion`/`pos_escaneos_pendientes` con
   `token=` en la URL); sin token → 403, sin datos de otra caja.
8. **QA-01:** pedir reset con cualquier correo → el PIN no aparece en
   pantalla; reenviar más de 3 veces en una hora → bloqueado.
9. **QA-08:** intentar borrar un producto por GET con sesión admin → debe
   fallar (POST + CSRF obligatorios).
10. **Curl en Apache/XAMPP:** `/.env`, `/Config/apis.php`,
    `/database/schema.sql`, `/app.yaml`, `/wasmer.toml`,
    `/docs/SEGURIDAD.md`, `/README.md`, `/uploads/banners/x.php`,
    `/AGENTS.md` → 404/403. En Wasmer, además `/.git/config`.
11. **QA-07:** borrar los 7 archivos de Drive y rotar claves en el orden
    indicado; `git ls-files` para el historial.
12. **QA-55 + QA-03 + QA-10:** pedido Yape online aprobado manualmente →
    stock descuenta una sola vez; pedido rechazado/cancelado → stock
    restaurado.


---

# Ronda 2 (QA-56/57/58 + espejo completo + limpieza profunda) — 2026-11-06

**Motivo:** el usuario probó el ZIP de la Ronda 1 en `localhost/clonacion harol/la-caserita-corregido/` y reportó: carrusel no visible, imágenes sin mostrar en home ni en las pestañas, y pidió que la X del login se aplicara a todos los modales y cero `!important`. Después amplió: descargar TODO lo de Drive para que no falte nada, y borrar código muerto y cosas innecesarias.

## QA-56 — Carrusel e imágenes — HECHO

- **Causa verificada:** `Config/carrusel.json` apunta a `Images/123456.webp`, `1234567.webp`, `12345678.webp`, `123.webp`, etc., pero la carpeta `Images/` nunca se había descargado a la copia (advertencia QA-54). Lo mismo el logo del header (`Images/logo.png`). Las fotos de producto sí se veían porque son URLs de Unsplash en la BD. La franja gris del carrusel era solo por los archivos ausentes: el markup y el JS del carrusel estaban correctos.
- **Descargado de Drive:** `Images/` 49/49 archivos (15 MB, incluye los 7 del carrusel y `logo.png`/`icono.png`) y `uploads/` 23/23 (banners 3, productos 14, categorías 2, grupos 3, `qr_yape.svg`). Antes de descargar `uploads/` se listó su contenido: no había vouchers, capturas ni datos personales. `qr_plin.svg` se excluyó a propósito (Plin fuera de alcance).
- **Banner PACKS** = `Images/12345678.webp` (slide 3 del carrusel), verificado visualmente por descripción.
- **Sustitución declarada:** la carpeta `Imagenes/` no existe en Drive (0 resultados), pero 6 referencias la usan como placeholder. Se crearon 3 archivos como copias byte-idénticas de `Images/logo.png` (el fallback que el home ya usaba): `Imagenes/producto-placeholder.png`, `Imagenes/sin-imagen.png`, `Images/productos/default.png`. No se inventó ninguna imagen nueva.
- **Referencias faltantes (5, solo fallbacks del admin, no afectan al storefront mientras exista `carrusel.json`):** `Images/abarrotes-banner.png`, `Images/delivery-banner.png`, `Images/yape-banner.png`, `uploads/productos/leche_gloria.png`, `uploads/qr/qr_plin.svg` (excluido por decisión).
- **Subcarpeta:** no existe `BASE_URL` y no hay ninguna ruta absoluta con `/` inicial en Views/Scripts/Styles; todo es relativo y se sirve vía `index.php`, así que funciona en `localhost/clonacion harol/la-caserita-corregido/`. No hizo falta corregir ninguna ruta.
- **Duplicados en Drive (no deduplicados):** `banner_2_1790490316_736.png` y 3 `prod_*.png` son el mismo archivo; los 7 `.jpeg` con hash de `uploads/productos/` son 7 copias byte-idénticas.

## QA-57 — X de cierre unificada en TODOS los modales — HECHO

- **Causa de fondo encontrada:** `Styles/global.css` (se carga en todas las vistas) tenía la X pequeña (30–34 px) y en verde permanente sin giro, con un selector de especificidad (1,0,2) que ninguna otra hoja podía vencer. Es decir, hoy ninguna X se veía como la del login. Corregido en `global.css` (reposo gris `#f1f5f9/#64748b`, hover verde + `rotate(90deg)`), y creada la variante de peligro que `AGENTS.md` documentaba pero no existía como regla.
- **55 modales unificados** (36–44 px, círculo, gris en reposo, verde + giro 90° en hover), **6 X nuevas** (checkout confirmar pedido, cuenta eliminar dirección, carrito confirmar, repartidor ×3), **12 botones de pie eliminados** ("Cancelar"/"Cerrar"/"Seguir revisando"), **7 X en rojo** (`is-danger`: eliminar usuario, eliminar producto, eliminar dirección, confirmar carrito, rechazar comprobante + 2 del POS que ya tenían la clase). Excepción conservada: X blanca sobre cabecera verde en Compras.
- **19 archivos tocados:** 7 CSS, 11 vistas, 1 JS (`Scripts/carrito.js`, cableado de la X nueva; el guard que exigía el botón Cancelar eliminado habría roto el diálogo y se corrigió). Tabla modal por modal (archivo + clase antes/después + hoja) en el informe del trabajador QA-57 entregado al coordinador.
- **Cableado verificado:** repartidor (`panel.js` ya enlaza `[data-close-*]`), checkout/cuenta (delegación `[data-close-modal]`), panel caja (`data-cash-close`). `node --check` OK en los JS tocados.
- **Decisión para el usuario:** la X de "Rechazar comprobante" se marcó roja por ser modal destructivo; si la quiere gris, quitar `is-danger` en `Views/Admin/verificacion_pagos.php:180`.

## QA-58 — Cero `!important` — HECHO

- Eliminados los 4 `!important` reales de `Scripts/scanner-camara.js:311-316` (CSS inyectado por JS) con el patrón `html body`. Reescrito el comentario de `Styles/Vistas/Perfil/mi_perfil.css:4` para que no contenga la cadena literal.
- **Verificación del coordinador: `grep -rn "!important"` en Styles/Scripts/Views/Controllers/Core/Config = 0.** Quedan 3 menciones solo en documentación (`AGENTS.md`, `docs/README.md`), donde se escribe la prohibición misma.
- Matiz: `#ucsCameraReader` no existe hoy en el DOM (escáner actual por celular remoto); las reglas son defensivas/legado.

## Espejo completo de Drive — HECHO

- Descarga recursiva completa de la raíz `1pliGI5x7wBZ1EcRAiKKV6W7icrOtTcRM` a `~/workspace/la-caserita-corregido-trabajo/drive-completo/`: **413 archivos, 91 carpetas, 80.037.114 bytes (78 MB en disco). 413/413 archivos y 91/91 carpetas** verificados contra Drive. Inventario en `drive-completo/INVENTARIO_ESPEJO.md`, manifiesto en `~/workspace/la-caserita-corregido-trabajo/manifest_drive.json`, script en `download_mirror_parallel.py`.
- Las más pesadas: `scratch` 27 MB, `.git` 19 MB, `Images` 15 MB, `uploads` 6,6 MB. Archivos Google-native no descargables: 0.
- Casos especiales: `.vscode/settings.json` y `Config/carrusel.json` se recuperaron re-pidiendo el contenido (el CLI inyectaba una clave `retrieved_at`); verificados por parseo JSON. `uploads/.gitkeep` 0 bytes es así en Drive.
- **Regla de seguridad que se mantiene:** `.env`, `.env.wasmer`, `database/backups/`, `.git` (historial contaminado), `scratch/` y `.agents/` están en el espejo local para que nada se pierda, pero **NO entran en el ZIP** que se entrega al usuario (el usuario ya los tiene en su PC/Drive). El ZIP sí lleva `.env.example` y todo lo necesario para correr. No se abrió el contenido de ningún archivo con secretos: solo nombres y tamaños.

## Limpieza profunda (Ampliación 2) — HECHO

- **37 bloques + 11 líneas eliminados (≈ 840 líneas):** 2 archivos (`Views/Login/login.php` 317 l., `Views/Login/registro.php` 106 l. — el login/registro vive en el modal `auth_modal.php`; en GET, `login()`/`registro()` redirigen a `home_usuario&open_auth=1`; verificado por el coordinador: ningún controlador incluye esos archivos), 10 rutas `case` en `index.php` (0 llamadores `action=`, verificado: `cajero_pos`, `cajero_arqueo`, `toggle_producto`, `crear_proveedor`, `registrar_compra_proveedor`, `eliminar_categoria`, `agregar_grupo`, `eliminar_grupo`, `actualizar_grupo`, `marcar_todos_pedidos_leidos`; casos 126 → 116), 9 métodos de controladores y 16 de modelos. Duplicados vivos no consolidados (refactor que exige `php -l`).
- Registro completo con evidencia grep en `ELIMINADOS_RONDA2.md` (en el ZIP). Nada de lo borrado se pierde: está en el espejo.
- **Verificación del coordinador:** re-grep de rutas borradas = 0 llamadores; `grep login.php/registro.php` = 0 fuera del propio informe; `node --check` 30/30 JS OK; `grep "!important"` = 0; sin `.env` reales en el árbol (290 archivos).

## Hallazgos NUEVOS de la limpieza (pendientes, no corregidos en Ronda 2)

1. **Editar proveedor crea un duplicado en vez de actualizar (funcional, alta) — HECHO en Ronda 3 como QA-59:** el modal envía `id_proveedor` a `guardar_proveedor` y `crearProveedor()` lo ignoraba. Corrección al apunte de Ronda 2: la ruta `actualizar_proveedor` NO se eliminó, existe (`index.php:172` y `case :636`) y `actualizarProveedor()` existe (`controllersAdminERP.php:307`); lo que fallaba era que el JS del modal nunca cambiaba el `action`. Solución: despacho en servidor dentro de `guardar_proveedor` (ver sección Ronda 3 / QA-59).
2. **`Views/Cuenta/partials/pedidos.php` no existe pero `controllersPedido.php:50` lo incluye** (rama no-AJAX; la rama AJAX devuelve JSON antes, por eso no se ha visto el fallo). Pendiente: crear el partial o quitar el include.
3. **`verificacion_pagos` sin enlace en el sidebar** (solo se llega por URL).
4. **`pos_generar_qr`, `posScannerModel::procesarEscaneoMovil()` y `modelo_punto_venta::obtenerOCrearSesionCaja()`** con 0 llamadas — área escáner reservada a DeepSeek en `AGENTS.md`; no se tocaron.
5. **35 `Images/*.webp` de producto + 2 variantes de icono sin referencia** — protegidas por QA-56, posible uso futuro; no borradas.

## Pendiente de la Ronda 2 (además de lo pendiente de la Ronda 1)

- **`php -l` de cada PHP tocado en el PC del usuario** (XAMPP/PHP 8.3): no hay PHP en esta VM. Incluye `index.php` y los 15 archivos editados en la limpieza.
- **Verificación visual en localhost** (`localhost/clonacion harol/la-caserita-corregido/`): carrusel con 7 slides (PACKS en el 3.º), logo del header, pestañas de categoría, y abrir cada modal comprobando la X (tamaño, giro en hover, **verde en reposo y en hover en todos, incluida Compras** — cambio de regla de la Ronda 3, QA-63) y que ningún modal quedara sin cierre.
- **Decisiones del usuario:** qué hacer con los 4 banners del fallback admin (¿subir imágenes reales o cambiar el fallback a banners existentes?); confirmar que el QR de Plin no se necesita; ~~X roja de "Rechazar comprobante" (¿gris?)~~ — resuelto en Ronda 3 (QA-63: todas las X verdes); conectar o no la edición de proveedor — resuelto en Ronda 3 (QA-59); crear o no el partial `pedidos.php` — resuelto en Ronda 3 (QA-60, creado).
- Sigue pendiente de la Ronda 1: QA-17 backend (Checkout Pro no consume el token), QA-20 resto (configuracionModel + rotar SMTP), QA-38 (8 bloques JS inline), QA-07/QA-33 (borrar 7 archivos de Drive, rotar credenciales, `git ls-files`), voucher input en checkout.

# Ronda 3 — QA-59: editar proveedor duplicaba en vez de actualizar — HECHO (2026-11-06)

- **Causa verificada:** `actualizarProveedor()` SÍ existe (`Controllers/controllersAdminERP.php:307`, con `UPDATE` en `Models/proveedorModel.php`) y la ruta `actualizar_proveedor` SÍ existe (`index.php:172`, `case :636`). El bug era más estrecho: el modal de `Views/Admin/proveedores_admin.php:206` postea SIEMPRE a `action=guardar_proveedor`, y `crearProveedor()` (`controllersAdminERP.php:284`) SIEMPRE hacía `INSERT`, ignorando el `id_proveedor` oculto (`prov_id`) que el modal sí manda. Verificado en el JS: `abrirModalEditarProveedor()` rellena `prov_id` y cambia el título a «Editar Proveedor» y el botón a «Actualizar Proveedor», pero NO cambia el `action` del form.
- **Decisión: despacho en servidor, JS sin tocar (sin cambio visual).** `guardar_proveedor` decide: `id_proveedor > 0` y existe en BD → `UPDATE`; `id` vacío/0 → `INSERT` (crear, como antes); `id > 0` inexistente → flash de error, NUNCA se inserta. La ruta `actualizar_proveedor` queda viva y endurecida con la misma lógica, por si se usa en el futuro.
- **Archivos y líneas tocados:**
  - `Controllers/controllersAdminERP.php` — `crearProveedor()` (~284-333): lee `id_proveedor`, rama editar/crear, mantiene `verificarAdmin()`, `POST + Csrf::requirePostAndToken('proveedores_admin')` y la validación de razón social obligatoria; `catch (PDOException)` con código `23000` → «Ya existe un proveedor con ese RUC».
  - `Controllers/controllersAdminERP.php` — `actualizarProveedor()` (~335-367): si el modelo devuelve `false` → «Proveedor no encontrado: no se ha creado ningún proveedor nuevo»; mismo `catch` de RUC duplicado.
  - `Models/proveedorModel.php` — `actualizarProveedor()` (~60-75): comprueba la existencia con `SELECT` (`obtenerProveedor()`) antes del `UPDATE`; devuelve `false` si no existe, sin insertar nada. No se usa `rowCount() === 0` como comprobación: también es 0 cuando se guarda sin cambiar ningún valor. Con PDO en `ERRMODE_EXCEPTION` (`Core/dataBase.php:35`), un fallo del `UPDATE` lanza `PDOException`.
  - `Views/Admin/proveedores_admin.php` — SIN TOCAR (modal, form y JS iguales; el `action` sigue siendo `guardar_proveedor`).
- **UNIQUE en `ruc`: NO se añadió nada, ya existe.** `database/schema.sql:403` y `database/lacaserita_db_CORREGIDA.sql:470` ya tienen `UNIQUE KEY ruc (ruc)`. La semilla tiene 2 proveedores con RUC distintos (`20512345678`, `20609876543`), sin duplicados. Por eso el código ahora captura el error `23000` y lo convierte en flash en vez de un 500.
- **Verificación en esta VM (sin PHP, sin BD viva):** revisión manual de sintaxis; balance de llaves y paréntesis equilibrado en los dos PHP tocados (`controllersAdminERP.php` 131/131, `proveedorModel.php` 12/12); finales de línea CRLF preservados. **Pendiente en el PC del usuario: `php -l` de los dos archivos y la prueba funcional de abajo.**
- **Prueba lógica (sin ejecutar contra BD viva):** editar un proveedor 2 veces seguidas ejecuta 2 `UPDATE` sobre el mismo `id`, 0 `INSERT` nuevos; editar con un `id` inexistente (p. ej. `999999`) devuelve `false` → flash de error y 0 filas creadas; crear sin `id` (`prov_id` vacío) sigue haciendo `INSERT` y muestra «Proveedor registrado con éxito».
- **Cómo probarlo en localhost (XAMPP / PHP 8.3):** (1) `C:\xampp\php\php.exe -l Controllers\controllersAdminERP.php` y `C:\xampp\php\php.exe -l Models\proveedorModel.php` (deben decir «No syntax errors detected»); (2) entrar como admin a `Proveedores`, anotar el total de la tarjeta «TOTAL PROVEEDORES»; (3) abrir el menú ⋮ de un proveedor → Editar, cambiar solo el teléfono, Guardar → debe decir «Proveedor actualizado con éxito» y el total NO debe subir; repetir la edición otra vez → el total sigue igual; (4) crear uno nuevo con el botón «Nuevo Proveedor» → «Proveedor registrado con éxito» y el total sube en 1; (5) intentar crear/editar con un RUC ya existente → «Ya existe un proveedor con ese RUC», sin duplicado ni error 500.

# Ronda 3 — QA-59 a QA-63 (2026-11-06)

Verificación del coordinador: `grep "!important"` en Styles/Scripts/Views/Controllers/Core/Config = **0**; `node --check` OK en `Scripts/admin-spa.js`, `Scripts/Admin/categorias_admin.js` y `Scripts/cuenta.js`; `grep is-danger` en X de cierre = 0; `frame-src` de la CSP incluye `https://www.google.com`; el include de `pedidos.php` resuelve; 291 archivos en la copia. Sin PHP en esta VM: `php -l` de todos los PHP tocados queda pendiente en el PC del usuario.

## QA-59 — Editar proveedor duplicaba — HECHO

Ver sección propia arriba ("Ronda 3 — QA-59"). Resumen: despacho en servidor en `guardar_proveedor` (`Controllers/controllersAdminERP.php:284-333`): id válido y existente → `UPDATE`; id vacío/0 → `INSERT`; id inexistente → error, nunca inserta. `Models/proveedorModel.php:60-75` verifica existencia con `SELECT` antes del `UPDATE`. Modal y JS sin tocar (cero cambio visual). `UNIQUE KEY ruc` ya existía en el esquema; el error 23000 se convierte en flash.

## QA-60 — Crear `Views/Cuenta/partials/pedidos.php` — HECHO

Archivo nuevo (398 líneas). El controlador `Controllers/controllersPedido.php:50` lo incluye en la rama no-AJAX y ahora resuelve. Copia la estructura de `mi_cuenta.php` (cabecera, tarjeta, tabla de 7 columnas: N.º pedido, fecha, tipo de entrega, pago, total, estado, acciones) y `detalle_pedido.php`; usa solo los 13 campos de `getPedidosByUsuario()` (`Models/pedidoModel.php:18-30`), sin inventar otros. Estado vacío: "Aún no tienes pedidos" + "Ir a comprar". No leídos (`leido_cliente=0`): píldora verde "Nuevo". Todo escapado con `htmlspecialchars`. Reutiliza los IDs de filtros de `mi_cuenta.php`, así `Scripts/cuenta.js` funciona sin cambios. Ruta: `index.php?action=listar_pedidos_usuario` (case :558). Sin modales → sin X. Pendiente: `php -l` y prueba visual (cuenta con pedidos y cuenta sin pedidos).

## QA-61 — Formulario de dirección único (el del checkout) — HECHO

El modal de perfil "Nueva dirección" (`Views/Cuenta/mi_cuenta.php:1095-1210`) ya no pide Departamento/Provincia/Distrito en texto/Dirección completa: pide lo mismo que el checkout (imagen 12): Calle/Avenida, Número, Lote/Manzana, Distrito (desplegable con los 5 distritos activos de `distrito_delivery` y su costo) y Referencia. Mismo modal, mismo título, mismo botón "Guardar dirección", mismo checkbox "Usar como dirección principal", misma acción `crear_direccion`. Regla QA-55 intacta: la dirección guardada es la misma fila para pedido, `envio_delivery` y perfil (principal si no tenía ninguna). Hallazgo: `distrito_delivery` no tiene columnas de provincia/departamento, así que se envían fijos en hidden (`Lambayeque`/`Chiclayo`), igual que ya hacía el checkout. Backend: `Controllers/controllersDireccion.php` (validación exige `numero`; `resolverIdDistrito()` por hidden o por nombre) y `Models/direccionModel.php` (`actualizarDireccion()` ahora escribe también `numero`, `lote_manzana` e `id_distrito` — antes la edición ignoraba esos tres campos y el costo no se recalculaba). `Scripts/cuenta.js`: sincroniza distrito → hidden `id_distrito` y aviso "Costo de delivery: S/ X". El checkout no se tocó.
**Colores (solo este formulario):** el teal era el degradado `var(--cuenta-primary) → var(--cuenta-secondary)` (`#176e76`, sombras `rgba(13,95,110)` = `#0d5f6e`) del botón y el checkbox `#10b981`. Ahora botón con degradado `var(--lc-primary, #15803d) → var(--lc-secondary, #16a34a)`, focus y checkbox en `#15803d` (`Styles/styles-cuenta.css:1525-1605`, solo bajo `html body #modalDireccion`). `Styles/Vistas/Cajero/catalogo_productos.css` no se tocó.

## QA-62 — Mapa, pestañas y admin SPA — HECHO

- **(a) Mapa "Encuéntranos":** causa confirmada: el iframe de Google Maps (`Views/Home/home_usuario.php:742-745`) lo bloqueaba la propia CSP de la Ronda 1 (`Core/Security.php:74`, `frame-src` sin `https://www.google.com`). Corrección: `frame-src https://accounts.google.com https://www.google.com https://www.mercadopago.com`, sin debilitar nada más. Causa secundaria anotada: Brave con shields activos puede bloquear el embed aunque la CSP lo permita.
- **(b) Admin SPA "Categorías" mostraba Kardex:** 3 defectos en `Scripts/admin-spa.js`: `loadModule` no tenía `.fail()` (el contenedor quedaba invisible con `opacity: 0` para siempre), `setupNavigation` marcaba el enlace activo antes de cargar, y `Views/Admin/categorias_admin.php:278-292` tenía el único `<script>` inline del módulo, que forzaba recarga completa tras desvanecer el contenedor. Corrección: nuevo `setSidebarActive()` llamado en `.done`, nuevo `.fail()` que restaura visibilidad/título/activo anterior sin cambiar la URL, y los datos de subcategorías pasan a `<div hidden data-json>` leídos por `leerSubcategoriasData()` (`Scripts/Admin/categorias_admin.js:286-292`); `grep "<script>"` en esa vista = 0.
- **(c) Kardex en blanco + toast "Error":** el blanco era el mismo `.fail()` ausente; el render de Kardex es íntegramente de servidor y sus consultas cuadran con el esquema corregido. El toast era genérico porque `handleHttpError` sobrescribía el mensaje real del servidor en 403/500; ahora el genérico solo se usa si no hay mensaje del servidor. Límite honesto: el 500 concreto de la captura no es reproducible sin PHP/BD viva; si reaparece, el toast dirá el motivo real y hay que mirar el log de XAMPP.
- **(d) Imágenes de pestañas:** 7 rutas estáticas en `Views/Home/` y todas existen en disco (`Images/logo.png`, `logo_backup.png`, `123.webp`, `1234.webp`, `12345.webp`, `123456.webp`, `Imagenes/producto-placeholder.png`); cero referencias estáticas a `uploads/...`. Las imágenes de categorías son dinámicas (vienen de la BD viva, por defecto Unsplash): no verificables desde disco; en el informe del trabajador hay las consultas SQL para que el usuario compruebe en su BD qué valores locales no existen como archivo.

## QA-63 — X del login para todos, verde en los dos estados — HECHO (ampliación; cambia la regla de Ronda 2)

Nueva regla del usuario, que prevalece: TODAS las X de cierre son la X del login, **verde en reposo y en hover**, sin excepciones. Se eliminan la X roja de peligro (7) y la X blanca de la cabecera verde de Compras. Geometría sin cambios (círculo `clamp(36px, 8vw, 44px)`, arriba a la derecha, giro 90° en hover). Referencia: capturas 14 (Compras) y 15 (zoom de la X del login: círculo claro, borde y X verdes).
- Regla unificada y copias pasadas a verde en reposo (`background: #f0fdf4; color: #15803d; border: 2px solid #15803d`): `Styles/styles-users-admin.css:481-506` y `:3356-3399`, `Styles/global.css:557-591` y `:1054-1074`, `Styles/styles-auth-modal.css:45-76` (la propia X del login), `Styles/styles-login.css:615-657`, más 13 hojas por vista (compras, categorías, proveedores, ventas, checkout, carrito, home, staff).
- Reglas eliminadas: rojas de X en `styles-users-admin.css` (antes :3401-3422) y `global.css` (antes :1084-1114), blanca de X en `global.css` (antes :612-621, la que hacía blanca la X de Compras), hover rojo en `ventas_admin.css` y `styles-checkout.css`. Clase `is-danger` quitada de 7 botones X en Views (caen en la regla verde). `AGENTS.md:18-40` actualizado (decía conservar el color propio de cada modal; ahora dice verde en ambos estados, sin excepciones).
- Verificado: `grep "is-danger"` en X de cierre = 0 (queda solo `.catalog-stat-card.is-danger`, que no es una X); auditoría por bloques CSS de X con color no verde = 0; llaves balanceadas en los 13 CSS editados; `grep "!important"` = 0.
- **Pendiente — X del modal del escáner (teal, no verde):** `.ucs-btn-close` es teal `#0d5f6e` y sus reglas se inyectan desde `Scripts/scanner-camara.js:126-143,418-430`; cambiar solo el CSS no surte efecto y el escáner es tarea reservada a DeepSeek según `AGENTS.md`. Decisión aparte del usuario. Tampoco son X de modal y se dejan: la X blanca del sidebar oscuro de admin (contraste necesario) y las × pequeñas de los toasts.

## Ronda 4 (2026-11-06) — Proveedores 500, Productos/Categorías, favicon, imágenes, lógica en Cajero, colores sólidos, versión — HECHO (QA-64 a QA-69)

El usuario probó el ZIP v3 y reportó: Proveedores en blanco + "Error interno del servidor"; Productos y Categorías "siguen sin arreglarse"; las imágenes deben verse en todas las pestañas; la lógica de productos del admin debe verse en Cajero con otras columnas; los botones de Mis direcciones seguían teal; y creía estar corriendo la versión original.

### QA-64 — Proveedores en blanco + "Error interno del servidor" — HECHO (causa exacta pendiente del error.log)

- **Causa raíz, con honestidad:** no hay defecto estático determinista en la cadena `case :630 → proveedoresAdmin() → modelos → vista` (columnas, métodos, includes y sintaxis verificados; `php-parser` 0 errores en los 108 PHP del proyecto). El 500 exacto solo se confirma con `C:\xampp\apache\logs\error.log`. Candidatos, en orden: (1) deriva del esquema en la BD viva (más nueva que el dump); (2) fallo de conexión MySQL en ese momento; (3) copia mezclada original+v3 en el PC del usuario (el usuario ya dijo que ejecuta la original; `Core/Csrf.php` solo existe en la corregida).
- **Defectos reales corregidos (contrato de datos modelo↔vista, preexistentes):** la tarjeta "MONTO TOTAL COMPRADO" leía `$stats['monto_comprado']` pero el controlador devuelve `monto_total_compras` → siempre S/ 0.00; cada fila leía `p.monto_total` pero el alias del modelo es `monto_comprado` → monto por proveedor siempre 0.00; el historial JS leía `fecha_compra`, `numero_comprobante`, `proveedor_nombre` y `total`, pero la consulta devolvía `fecha`, `nro_comprobante`, `proveedor_razon_social` y ningún total → todas las filas "Reciente", "Compra - S/N", "Proveedor Desconocido", "S/ 0.00". Corrección: alias aditivos en `Models/proveedorModel.php` (`listarReposiciones()`, ~142-170: `proveedor_nombre`, `fecha_compra`, `numero_comprobante`, `total` = cantidad*costo_unitario; los alias viejos se conservan para `compras_admin.php`); la vista lee los nombres correctos con respaldo; `json_encode` ×3 con `JSON_INVALID_UTF8_SUBSTITUTE` y `?: '[]'` (un byte no UTF-8 dejaba `const lista… = ;` y la tabla en blanco); los botones Editar/Desactivar pasan solo el `id` y buscan el objeto en `listaProveedores` (una razón con apóstrofe, p. ej. `D'Agostino`, rompía el `onclick`).
- **Endurecimiento:** nuevo `responderErrorCargaModulo()` y `try/catch` en `proveedoresAdmin()` y `comprasAdmin()` (`Controllers/controllersAdminERP.php:46-66, ~267-305`): sigue siendo HTTP 500, se registra con `error_log`, pero el motivo real viaja en la respuesta (JSON si es AJAX, para que el toast de Ronda 3 lo muestre; texto plano si es carga directa). Solo lo ve el administrador.
- **Módulos admin revisados (misma pasada case → controlador → consulta):** Productos/Inventario, Categorías, Kardex, Ventas, Reparto/Logística, Dashboard/Reportes — sanos en código. No revisados a fondo: Caja admin, Configuración, Carrusel, Usuarios, Verificación de pagos. Nota: `tipo_comprobante` y `estado` del historial no tienen columna en `reposicion` (el formulario de compra no los persiste); el JS conserva sus valores por defecto (`'Compra'` / `'Procesada'`).
- **Prueba discriminadora para el usuario:** abrir **Compras**. Si carga bien, las 5 llamadas compartidas quedan exoneradas y el 500 era propio de la vista de Proveedores o de la copia mezclada; si Compras también da 500, es la BD viva o la conexión.

### QA-65 — Productos admin vs cajero: lógica unificada, columnas distintas — HECHO

- **Los JOINs son correctos.** "Aceite de Girasol en Galletas" y "Sin SKU" son **DATOS de la BD viva, no un JOIN roto**: id 19 tiene `id_categoria = 26` (Galletas), `id_grupo = 11` (Snacks y Golosinas), `codigo = NULL`, `titulo = 'Black Out'`, `nombre` correcto. La subcategoría y el grupo son coherentes entre sí; simplemente se eligió mal al registrarlo. SQL de comprobación y corrección (con backup previo, confirmar que el id 19 sigue siendo el Girasol en la BD viva):
  ```sql
  SELECT p.id_producto, p.nombre, p.titulo, p.codigo, p.id_categoria, c.nombre AS subcategoria, p.id_grupo, gm.nombre AS grupo
  FROM producto p LEFT JOIN categoria c ON p.id_categoria = c.id_categoria LEFT JOIN grupo_momento gm ON p.id_grupo = gm.id_grupo
  WHERE p.codigo IS NULL OR p.codigo = '' OR c.id_grupo <> p.id_grupo OR p.id_producto = 19;
  UPDATE producto SET id_categoria = 17, id_grupo = 8 WHERE id_producto = 19;
  UPDATE producto SET titulo = nombre WHERE id_producto = 19;
  UPDATE producto SET codigo = CONCAT('PROD-', LPAD(id_producto, 4, '0')) WHERE codigo IS NULL OR codigo = '';
  ```
- **Nuevo `Core/productoHelper.php`** (única fuente de la lógica): `nombre()` (nombre, si no titulo), `skuTexto()` (`Sin SKU` si no hay código), `unidad()`, `stockActual()`/`stockMinimo()` (mismo COALESCE, defecto 5), `estadoStock()` (Agotado ≤0 / Poco stock ≤mín / Disponible), `descuento()`, `textoBusqueda()`.
- **Admin y cajero unificados:** `Controllers/controlador_punto_venta.php:120-139` (`productosCatalogo()`) usa `getInventario(true)` (misma consulta que el admin, `Models/inventoryModel.php:22,31,47`, ahora con `p.nombre, p.marca`); el contador "Stock bajo" se deriva de la misma lista (se eliminan la segunda consulta `getProductosStockBajo()` y el reordenado manual del controlador). `Views/Inventario/inventario.php` y `Views/Cajero/productos.php` pre-calculan todo con el helper; búsqueda por `data-search` (nombre+SKU+código+marca+subcat+grupo) y orden A-Z por `data-name` en ambos.
- **Columnas distintas a propósito (no se tocan):** admin conserva precio de compra, stock mínimo y última act.; cajero conserva subcategoría y estado de stock; el cajero **no** ve `precio_costo` aunque la consulta lo devuelva. Formato de stock distinto por vista (admin 2 decimales, cajero 0) y paginación distinta (admin 5, cajero 10) se mantienen.
- **Cambios visibles simulados contra el dump (34 productos):** id 19 pasa de `Black Out` a `Aceite de Girasol…` (y sube en el orden); ids 2, 8, 19 pasan de `PROD-xxxx` inventado a `Sin SKU`; unidades reales (`bolsa 1kg`, `lata`, `botella` en ids 1, 3, 4); el cajero solo cambia `und` → `und.`. El estado de stock unificado vive en la fila (rosa + stock en rojo), contadores y filtros; la columna ESTADO del admin sigue siendo Activo/Inactivo (es visibilidad, no stock).
- **Tienda (aplicado por el coordinador al cerrar la ronda):** `Views/Home/home_usuario.php`, `Views/Home/categoria_productos.php` y `Views/Home/detalle_producto.php` usan `ProductoHelper::nombre()` y `skuTexto()` en tarjetas, alt, títulos, breadcrumb y h1 (con `require_once 'Core/productoHelper.php'`). `formatearSkuImg4` (PHP) y `obtenerSkuImg4` (JS) ya no inventan SKU (`'001929'`, `'000002'`, `'00'+pad4`) ni leen `codigo_sku` (columna que no existe; siempre caía al respaldo); si no hay código, `'Sin SKU'`. La heurística de unidad usa el nombre real, no el título heredado.
- **Bugs reales corregidos:** Compras creaba productos sin `id_grupo` (NULL) y con `id_categoria = 1` (Frutas) si no se elegía → invisibles en las pestañas de la tienda y "Sin categoría" en cajero (`Models/entradaMercanciaModel.php:105-135`: el grupo se deriva de la categoría; el SKU ya no es `PROD-<6 aleatorios>` sino `PROD-<id>` tras el INSERT, mismo formato que `createProduct()`, en la misma transacción). Crear/editar producto valida la subcategoría en el servidor (`Controllers/controllersProduct.php:25-48,130-137,309-316`: `resolverGrupoDeCategoria()` deriva `id_grupo` de la categoría; 422 + flash si no existe; el `id_grupo` del POST se ignora).
- **Código muerto eliminado (ver `ELIMINADOS_RONDA2.md`):** el modal `#modalDetalleProducto` de `home_usuario.php` (111 líneas, SKU fijo `001928` y título fijo "Arroz Extra Premium Costeño", sin ningún abridor en todo el proyecto) y la función JS `renderAlsoLikeGrid` (0 llamadas; su destino `#alsoLikeGrid4` vivía dentro de ese modal). El detalle de producto abre como página propia (`detalle_producto`), no con ese modal.
- **`json_encode` embebido endurecido en todas las vistas** (mismo patrón de QA-64: `JSON_INVALID_UTF8_SUBSTITUTE` añadido): carrusel, categorías, delivery, verificación de pagos, home, categoría, detalle, checkout, cajero, usuarios, inventario y buscador global. Verificado: 0 `json_encode` embebidos sin el flag en `Views/`.

### QA-66 — Compras sin categoría elegida caía en Frutas — HECHO

- En `registrarCompraProveedor()` (`Controllers/controllersAdminERP.php`, bloque `$esNuevoProd`): si no viene `id_categoria_nuevo` ni `nuevo_categoria`, ahora da `flash_error = 'Elige la categoría del producto nuevo. Sin categoría, quedaría clasificado en Frutas.'` y redirige a `compras_admin` **sin insertar**. Antes el fallback `?? 1` lo clasificaba en Frutas en silencio.

### QA-67 — Favicon: la casita en todas las pestañas del navegador — HECHO

- **Aclaración del usuario:** "pestañas" = pestañas del **navegador**, no las de categoría de la tienda. La pestaña "Tienda" mostraba el globo (sin favicon) mientras "Productos" y "Banners" sí mostraban la casita.
- **Verificado con los píxeles:** `Images/logo.png` (515×528) e `Images/icono.png` son la casita **blanca sobre transparente** (invisible sobre fondo blanco); `Images/logo_backup.png` (512×512) es la misma casita en **negro** (visible en pestañas claras); `Images/icono_backup_orig.png` es la casita blanca sobre fondo teal. Los archivos son idénticos (mismo MD5) a los del espejo de Drive: la casita sí está en Drive, como decía el usuario.
- **Causa del globo:** caché de Brave — la pestaña "Tienda" se abrió en la época del ZIP v1, cuando `Images/` **no existía** y el favicon daba 404, y Brave guardó la ausencia (los favicones se cachean mucho); las otras pestañas se abrieron después, cuando `Images/` ya existía. Agravante: no existía `favicon.ico` en la raíz, que es lo que el navegador pide por defecto. El `<link>` ya estaba declarado en las 3 vistas (`home_usuario.php:118-120` y las de cajero/admin).
- **Corrección:** nuevo `favicon.ico` en la raíz (4 KB, 16/32/48 px, casita negra sobre blanco, mismo glifo, sin rediseñar nada); `?v=2` en los 38 `<link rel="icon">` de las **35 vistas** (verificadas una a una) + línea `favicon.ico?v=2` en las 35. Los 3 archivos con `<head` sin icono son parciales sin `<head>` real (no lo necesitan). **El usuario debe CERRAR la pestaña vieja de "Tienda" y abrirla de nuevo** (o Ctrl+F5); si el globo persiste: Brave → `brave://settings/clearBrowserData` → solo "Imágenes y archivos en caché" → reabrir.
- **Imágenes de producto (mismo trabajo):** dos etiquetas `<img>` con el cierre PHP roto (`<?= htmlspecialchars($catImg); ? alt="">"` — falta el `>` del `?>`) en `Views/Admin/categorias_admin.php:155` y `Views/Inventario/inventario.php:269` — **error de parseo (500)** introducido en las rondas 1–3 (el original de Drive tiene la sintaxis correcta; barrido: no hay más casos, `grep '; ?'` = 0). Esto explica el "Categorías sigue sin arreglarse / en blanco" de la Ronda 4: el ZIP v3 contenía esas dos líneas rotas, así que las capturas 19/20 con las tablas visibles venían de la app original u otra build anterior, no de v3. Defaults del carrusel que apuntaban a las 4 imágenes inexistentes (`abarrotes-banner.png`, `delivery-banner.png`, `yape-banner.png`, `leche_gloria.png`) cambiados a `Images/123.webp` (`controllersAdminERP.php` ~716/725/734/743 y `carrusel_admin.php:22`); 0 referencias restantes a esas 4 rutas. **Hallazgo del fallback invisible:** `Images/logo.png` es la casita blanca; como fallback de miniaturas sobre fondo blanco cargaba pero no se veía nada (p. ej. "Agua San Luis" en la captura 19: su Unsplash falla → casita blanca → hueco). 44 ocurrencias de fallback pasaron a `Images/logo_backup.png` (casita negra); `onerror` añadidos o con guarda anti-bucle en home, checkout, POS, ventas, kardex, pedido confirmado y detalle de pedido. No se tocó `auth_modal.php` (la blanca es correcta sobre el panel teal) ni el `logo_url` de emails (fondo desconocido — pendiente). Ningún archivo de imagen nuevo desde el espejo (los únicos que faltan son renders de `scratch/`, un PNG sin referencias y `qr_plin.svg`, excluido por decisión — Plin fuera de alcance).
- **Dato de BD viva (del dump, solo lectura):** 29/33 `producto.imagen` son URLs de Unsplash (cargan solo con internet; la CSP las permite) y solo 4 son locales (`uploads/productos/prod_*.png`, existen los 4). Categorías 34/34 y grupos 13/13 también son Unsplash. Consultas de comprobación (solo lectura): `SELECT id_producto, titulo, imagen FROM producto WHERE imagen IS NOT NULL AND imagen NOT LIKE 'http%' ORDER BY id_producto;` / `SELECT CASE WHEN imagen LIKE 'http%' THEN 'URL externa' ELSE 'local' END AS tipo, COUNT(*) FROM producto GROUP BY tipo;` / `SELECT id_categoria, nombre, imagen FROM categoria ORDER BY id_categoria;` / `SELECT id_grupo, nombre, imagen FROM grupo_momento ORDER BY id_grupo;` / `SELECT id_metodo, nombre, codigo_qr FROM metodo_pago;` (Yape → `uploads/qr/qr_yape.svg` existe; Plin → `uploads/qr/qr_plin.svg` falta).

### QA-68 — Colores principales y sólidos en el perfil — HECHO

- **Causa raíz:** `Styles/styles-cuenta.css:6` definía `--cuenta-secondary: #176e76` (teal); su único uso real era el degradado de `.cuenta-primary-button`, así que TODOS los botones verdes de Cuenta/Direcciones salían teal oscuro. La Ronda 3 solo había corregido el botón dentro del modal `#modalDireccion`, no los botones de la página. Los tres botones de la captura 27 (`+ Nueva dirección` en `mi_cuenta.php:523`, `Agregar dirección` en `:700`, `Guardar dirección` en `:1254`) usan esa misma clase.
- **Verde:** `--cuenta-secondary` `#176e76` → `#16a34a`; degradado `.cuenta-primary-button` ahora `#15803D → #16a34a`; sombras teal `rgba(13,95,110)` → `rgba(21,128,61)`; lo mismo en móvil (`@media 950px` menú activo y `@media 700px` botones de pedido).
- **Rojo:** unificados a `var(--cuenta-danger)` = `#C62828` (variable canónica, sin hex nuevos): `.cuenta-alert-error` (`#b91c1c`), botón "Cerrar sesión" (`mi_cuenta.php:310`, `#c62828` → variable), punto de estado cancelado, "Eliminar" dirección, mensajes de contraseña, `.field-error-msg`, sombras `#ef4444` → `rgba(198,40,40)`. Excepción justificada: el hover de "Cerrar sesión" queda en `#a81e1e` (oscurecimiento del propio `#C62828`; `--lc-danger-dark` `#dc2626` es más clara y aclararía el botón en hover).
- **Nueva regla del usuario (anula el degradado): en el PERFIL, color ENTERO, no degradado.** 14 gradientes reemplazados por sólidos `#15803d`: 10 en `styles-cuenta.css` (incl. el botón del modal de dirección de Ronda 3 y el botón "Verificar" de Seguridad, que era teal `#14b8a6`), 3 en `Styles/Vistas/Perfil/mi_perfil.css` (héroe y botones primarios), 1 en `Styles/Vistas/Cuenta/detalle_pedido.css` (banner de estado), y el botón "Ver mis pedidos" del drawer de notificaciones (`Views/Home/partials/notificaciones_drawer.php:113`, lleva a Mi cuenta). El `::after` radial del héroe se eliminó (era solo un brillo blanco; un sólido habría dejado un círculo de bordes duros). Sin degradados rojos en el perfil (ya eran sólidos). Verificado: `grep linear-gradient|radial-gradient` en perfil = 0; `grep "!important"` = 0; llaves balanceadas. **El home conserva sus degradados** (`styles-home.css:1821, :1957, :4073, :4988`); el teal queda solo en acentos no-botón (focos, sombras, avatar) y en POS/Cajero/escáner (fuera de alcance / reservado a DeepSeek).

### QA-69 — Marcador de versión ("estoy corriendo la versión vieja") — HECHO

- **Matiz confirmado:** la captura 28 muestra el carrusel COMBOS funcionando, así que la copia que corre NO es la original pura (la original no tenía `Images/` y el carrusel salía gris); los botones teal eran un hueco real de la Ronda 3, y sin marcador no había forma de distinguir v2 de v3 a simple vista.
- **Creado `VERSION.txt`** en la raíz ("La Caserita — versión corregida v4 — 2026-11-06 — Rondas 1-4", con historial v1→v4 e instrucciones) y comentario HTML con la versión (visible en "Ver código fuente", nada cambia en pantalla) en `Views/Home/home_usuario.php:115`, `Views/Cuenta/mi_cuenta.php:140`, `Views/Cuenta/detalle_pedido.php:82`, `Views/Cuenta/partials/pedidos.php:155` y `Views/Admin/dashboard_ganancias.php:74` (entrada del admin). `?v=4` en los enlaces CSS de esas 5 vistas (sin tocar lo que ya lleva `filemtime` ni las líneas de favicon `?v=2`).
- **Cómo saber qué versión estás corriendo:** (1) existe `VERSION.txt` en la raíz de la carpeta que abre; (2) existe `Views/Cuenta/partials/pedidos.php`; (3) la X del login es verde ya en reposo; (4) los botones `+ Nueva dirección` y `Agregar dirección` son verdes sólidos; (5) "Ver código fuente" y buscar `v4`. **Instrucción clave: descomprimir el ZIP en una CARPETA NUEVA (p. ej. `la-caserita-corregido-v4`) y abrir esa; NO descomprimir encima de la carpeta vieja (eso deja archivos borrados y copias viejas mezcladas); luego Ctrl+F5.**

## Pendiente tras la Ronda 4 (para el PC del usuario / decisiones)

- `php -l` de cada PHP tocado en Ronda 4 (no hay PHP en esta VM; verificado aquí con `php-parser` 0 errores en los 108 PHP, `node --check` OK en los JS tocados y balance de llaves): `Models/proveedorModel.php`, `Controllers/controllersAdminERP.php`, `Controllers/controllersProduct.php`, `Models/entradaMercanciaModel.php`, `Models/inventoryModel.php`, `Controllers/controlador_punto_venta.php`, `Views/Cajero/productos.php`, `Views/Inventario/inventario.php`, `Views/Admin/categorias_admin.php`, `Views/Admin/carrusel_admin.php`, `Views/Home/home_usuario.php`, `Views/Home/categoria_productos.php`, `Views/Home/detalle_producto.php`, `Views/Cuenta/mi_cuenta.php`, `Views/Home/partials/notificaciones_drawer.php`, `Core/productoHelper.php` (nuevo).
- **Confirmar el 500 de Proveedores:** mirar `C:\xampp\apache\logs\error.log` (línea `PHP Fatal error` con la hora del clic) o el toast, que ahora muestra el motivo real; prueba discriminadora: abrir **Compras** (si carga bien, las 5 llamadas compartidas quedan exoneradas).
- Pruebas en localhost (`localhost/clonacion harol/la-caserita-corregido-v4/`): Proveedores lista con montos reales (no 0.00) y el historial con fecha/comprobante/proveedor/total reales; Inventario y Categorías cargan con miniaturas; la pestaña "Tienda" muestra la casita (cerrar la pestaña vieja y abrirla nueva); Mis direcciones con botones verdes sólidos; `VERSION.txt` existe en la carpeta; crear un producto desde Inventario y desde Compras (con y sin categoría) y comprobar su grupo y su pestaña en la tienda.
- **Datos de BD viva (no en código):** corregir el id 19 (Galletas → Aceites, título, SKU) y el backfill de SKU con el SQL de QA-65, con backup previo.
- Decisiones: columna ESTADO del admin (Activo/Inactivo vs estado de stock); "Cantidad / Agregar a la venta" en el catálogo del cajero (hoy es solo lectura; la venta vive en Caja POS y toca el área reservada a DeepSeek); `tipo_comprobante`/`estado` del historial de reposiciones (sin columna — migración si se quiere el tipo real); `logo_url` de los emails (casita blanca, fondo desconocido); X del escáner a verde (requiere tocar `scanner-camara.js`, reservado a DeepSeek); si el toast de Kardex reaparece, anotar su texto exacto y revisar el log de XAMPP.
- Sigue pendiente de rondas anteriores: QA-17 backend (Checkout Pro no consume el token), QA-20 resto (configuracionModel + rotar SMTP), QA-38 (8 bloques JS inline), QA-07/QA-33 (borrar 7 archivos de Drive, rotar credenciales, `git ls-files`), voucher input en checkout, `verificacion_pagos` sin enlace en el sidebar.

## Ronda 5 (2026-11-06) — Un solo login, panel verde, Términos, cero nativos, X para todos, responsivo — HECHO (QA-70 a QA-75)

### QA-70 — Un solo modal de login en todas partes — HECHO

- **El usuario:** "cuando estoy dentro de un producto y quiero logearme me sale otro". En el home el modal se veía con X gris y verde más claro (imagen 30); en el detalle de producto, con X verde y verde más oscuro (imagen 37).
- **Causa raíz (no había un segundo modal):** `INICIAR SESIÓN` existe en un solo archivo (`Views/Login/auth_modal.php:49`). El mismo `auth_modal.php` se incluía **3 veces por página** (`header_principal.php:188` con `include_once` + `home_usuario.php:1516` + `detalle_producto.php:326`): en home y en detalle el modal estaba **duplicado en el DOM** (dos `#authModal`, dos `<link>` al CSS, dos `<script>` al JS). Además `home_usuario.php:1270-1297` tenía una copia muerta de `abrirModalAuth` / `cerrarModalAuth` / `toggleModoAuth` que apuntaba a `#modalAuthCliente` (inexistente, 0 resultados de markup): el login funcionaba "de milagro" gracias al duplicado, porque el include de `:1516` volvía a cargar `auth_modal.js` y la función buena ganaba. Quitar solo el duplicado habría roto el login; había que quitar ambas cosas juntas.
- **La X gris + verde claro de la imagen 30 no la produce ninguna regla del código actual** (todas las reglas `.btn-close-cart` son verdes `#15803d` en reposo y hover; `.auth-visual` es `#15803D` sólido en la copia corregida y en el espejo original). Era la regla de la Ronda 2 (gris en reposo), cambiada a verde en reposo por la Ampliación X. Y el enlace a `styles-auth-modal.css` en `auth_modal.php:17` **no tenía `?v=`** (la R4 puso `?v=4` a los CSS principales de `home_usuario.php`, pero no a este): una pestaña de Tienda abierta antes del cambio sigue sirviendo el CSS viejo en caché (X gris), mientras una pestaña de detalle abierta después descarga el actual (X verde). **Causa raíz: caché del navegador por falta de cache-buster.**
- **Corrección:** `auth_modal.php:17` CSS a `?v=5` y `:220` JS a `?v=5`; eliminado el include duplicado en `home_usuario.php:1516` y en `detalle_producto.php:326` (queda el único en `header_principal.php:188`, que lo llevan home, detalle, categorías y términos); eliminadas las 3 funciones muertas de `home_usuario.php:~1267-1270`. Checkout no necesita el modal: sin sesión redirige a `index.php?action=login` y el controlador redirige a `home_usuario&open_auth=1`, que abre este mismo modal. Carrito lo abre con el mismo `abrirModalAuth('login')` (`Scripts/carrito.js:1004`). Verificado: `grep modalAuthCliente|formAuthLogin|toggleModoAuth` = 0; `grep include.*auth_modal` = un solo include real; `node --check` OK; llaves CSS balanceadas (68/68 y 109/109).

### QA-71 — Panel verde al lado en todos los modales de acceso — HECHO

- **El usuario:** "cuando voy a poner el correo tiene que estar lo verde al lado y cuando estoy en movil ahi si no". El modal RECUPERAR CONTRASEÑA (imagen 31) se veía blanco, sin panel.
- **Causa:** el markup ya tenía el `.left-panel` (`Views/Login/recuperarPassword.php:11-16`), pero `Styles/styles-login.css:732-738` lo anulaba en **todos** los anchos (`.auth-recovery-container { grid-template-columns: 1fr; }` + `.left-panel { display: none; }`).
- **Corrección:** eliminadas esas dos reglas de escritorio (con comentario `RONDA 5 (QA-70)` en el código) y añadidas dentro de `@media (max-width: 768px)` (`styles-login.css:~748-756`), igual que ya hacía el PIN: **en escritorio el panel se ve; en móvil se oculta** y el formulario va a ancho completo. Registro es pestaña dentro de `auth_modal.php` (ya tenía panel); PIN ya estaba bien (imagen 32). `Views/Login/nuevaPassword.php` usa la misma clase `auth-recovery-container`, así que también mostrará el panel en escritorio (coherente; confirmar visualmente).
- **Degradado escondido, eliminado:** `.auth-visual` en `Styles/styles-auth-modal.css:95-106` tenía un `::before` con `radial-gradient(circle at center, rgba(255,255,255,0.08) 0%, transparent 60%)` (brillo decorativo). Eliminado; el panel es ahora verde sólido `#15803d` puro. El `.left-panel` de `styles-login.css` ya era sólido. Grep de `gradient` sobre ambos paneles = 0. Comentario actualizado (antes decía "Panel Verde Petróleo / Teal").

### QA-72 — Página de Términos y Condiciones — HECHO

- **El usuario:** "creame una pestaña de terminos y condiciones". Hoy NO existía una página de términos: el pie llamaba a `mostrarModalAyuda('terminos')` y el registro usaba un `alert()` nativo.
- **Creado:** ruta pública nueva en `index.php:110` (`'terminos_condiciones'` en `$rutasPublicas` — sin esto el guardia de `:275-295` redirigiría al home antes de llegar al `switch`) y case `:422-426` (incluye la vista directamente, sin controlador ni modelo: página estática, sin BD ni login). Vista nueva `Views/Home/terminos_condiciones.php` con el mismo diseño del sitio (mismo `<head>` que `detalle_producto.php`, header con menú verde, pie canónico, sidebar móvil, sidebar del carrito y modal de login) y hoja pequeña nueva `Styles/Vistas/Home/terminos_condiciones.css` (17 reglas, selectores `html body`, colores sólidos, sin `!important`; no existía ninguna clase reutilizable para una página legal).
- **Texto real en español, 9 secciones numeradas:** 1. Quiénes somos (La Caserita, **Av. Grau #156, Chiclayo - Perú**; tel. **074 618512** / **969 329 854**; lun-dom 7:00 a. m.–10:00 p. m.); 2. Venta online y delivery en distritos autorizados de Chiclayo; 3. Formas de pago — solo **Yape y tarjeta vía MercadoPago**; Yape con voucher queda **"Por Verificar"** hasta aprobación manual; nunca se pide ni almacena número de tarjeta ni CVV; 4. Precios y stock; 5. Pedidos y entregas; 6. Devoluciones y reclamos (24 h); 7. Datos personales y uso de la cuenta; 8. Uso aceptable; 9. Cambios de los términos. Última actualización: 6 de noviembre de 2026. Sin lorem ipsum; no se menciona Plin (regla Yape + tarjeta).
- **Enlaces (misma pestaña):** pie de página `Views/Home/partials/footer.php:43` (columna AYUDA; FAQ y Zonas de Delivery siguen con `mostrarModalAyuda`, intactos) y checkbox de registro `Views/Login/auth_modal.php:188` (el `alert()` nativo ya no existe). Enlace «← Volver a la tienda» (al home de cliente o de admin según el rol). **URL directa:** `index.php?action=terminos_condiciones` (ruta pública, sin login).
- **Limpieza del coordinador:** la rama muerta `else if (tipo === 'terminos')` de `mostrarModalAyuda` (`home_usuario.php:1359-1371`) se eliminó (ELIMINADOS ítem 17); la función sigue en uso para FAQ y Delivery.

### QA-73 — Cero confirm()/alert() nativos: todas las confirmaciones son modales propios — HECHO

- **El usuario:** "lo de confirmacion tiene que ser modales no decir localhost asi como eso para todos, ya que todos tenian confirmacion". La imagen 35 mostraba el diálogo nativo "localhost dice / Se quitará 'Plátano de Seda de Chanchamayo (Mano)' del carrito."; la imagen 36 muestra el patrón correcto ("¿Eliminar producto?", Cancelar gris + Eliminar rojo).
- **Verificado:** `grep -rnP "(?<![\w.])confirm\s*\(|(?<![\w.])alert\s*\(|window\.confirm\s*\(|window\.alert\s*\(" Scripts/ Views/` = **0**; `grep -rn "confirm(\|alert(" Scripts/ Views/` = **0 líneas**. Solo quedan nombres propios (`confirmarEliminar`, `confirmarCambioEstado*`, `modalConfirmar*`), que son modales propios y se quedan. `node --check` OK en los 11 JS tocados.
- **No hizo falta crear un modal genérico nuevo:** se reutilizaron los modales propios de cada contexto y solo se añadió una pieza: creación en caliente del modal del carrito en `Scripts/carrito.js:41-69` (`crearModalConfirmacionCarrito()`). Si el parcial del sidebar no está en el DOM, el helper construye el mismo modal (mismas clases/IDs, X `btn-close-universal` verde, Cancelar gris + Eliminar rojo); si ni eso es posible, la Promise se resuelve con `false` y **la acción no se ejecuta** (nunca se borra nada sin confirmación visible). El helper sigue devolviendo `Promise<boolean>` y sus llamadores (`actualizarCantidad`, `eliminarProducto`, `vaciarCarritoCompleto`, `cambiarCardQty`) funcionan igual. El modal del carrito ahora tiene botón **Cancelar** visible (`Views/Carrito/partials/carrito_sidebar.php:130`; la clase `.cart-confirm-cancel` gris ya existía) y su botón de peligro pasa de `#dc2626` a rojo sólido `#C62828` (`Styles/styles-carrito.css:100-104`).
- **Confirmaciones reemplazadas:** `carrito.js:38` (`window.confirm` en Promise) → `:71-76`; `home_usuario.php:883` (`window.confirmarEliminar`) → `:880-903` (abre `window.solicitarConfirmacionCarrito` y solo entonces POST con CSRF y recarga; sin modal, toast de error y no se elimina nada); `detalle_producto.php:446` (rama cuando `carrito.js` no cargó) → `:446-452` (`aceptada = false` + toast de error; la rama normal ya usaba el modal del carrito); `proveedores_admin.php:865` (código de barras no encontrado, ¿registrar?) → `:878-903` (reutiliza el modal propio `modalConfirmacion` de la vista, botón verde sólido `#15803d` "Registrar producto"; al aceptar, `registrarNuevoProductoPorCodigo` rellena código/SKU y abre el formulario; `confirmarCambioEstado` restaura `btn.onclick` a `ejecutarCambioEstadoProveedor` en `:1014`).
- **Alertas de error/información → toast o aviso en línea del propio sitio (sin inventar infra):** "Próximamente disponible" (`home_usuario.php:678`) → `mostrarToast(..., 'info')`; 3 alert de Google (`home_usuario.php:1287,1305,1311` y `auth_modal.js:360-368`, nuevo helper `avisarErrorGoogle`) → `mostrarToast(..., 'error')`; PIN incompleto (`verificarPin.js:126`) → mensaje en línea con `.auth-global-error` (se borra al seguir escribiendo); checkout fecha/hora (`checkout.php:1188,1210`) → `mostrarToast`; Ventas/Kardex/Categorías/Inventario/Usuarios (exportar PDF, sin movimientos) → `SPA.toast` o `window.mostrarAvisoToast` (respaldado por `Scripts/flash-toast.js:79-91`, que expone el global solo cuando la vista no define el suyo); Delivery sin repartidor → `mostrarDelivToast`; Caja POS → `mostrarNotificacionCaja`; Carrusel único banner → `mostrarCarruselToast`.

### QA-74 — La X, diseño y todo, para todos (ampliación) — HECHO

- **Nueva regla del usuario (amplía la Ronda 3 y prevalece sobre sus excepciones):** la X del login — círculo `clamp(36px, 8vw, 44px)`, borde 2px `#15803d`, fondo `#f0fdf4`, X verde `#15803d`, giro 90° en hover, igual en reposo y en hover — aplica a TODOS los lugares donde aparezca una X de cierre: modales, drawers (carrito, notificaciones), banners, menú móvil, buscador, toasts y cualquier vista.
- **Inventario completo:** ya estaban verdes y no se tocaron (login/auth, carrito, notificaciones, detalle de producto, menú móvil, filtros móviles, modales de Cuenta/Checkout/Admin, menú staff, ~50 botones `×` con `btn-close-universal`/`btn-close-cart`). **Corregidas (antes → después):** (1) X del escáner en `Scripts/scanner-camara.js:130-158` (blanca sin borde, 34px) y `:436-460` (teal `#0d5f6e`) → diseño login completo; (2) duplicado POS en `Styles/Vistas/Cajero/catalogo_productos.css:118-148` (teal) → diseño login; (3) sidebar admin móvil `styles-users-admin.css:1125-1160` (blanca, hover rojizo) → diseño login, 36px; (4) sidebar admin escritorio `styles-users-admin.css:1342-1373` (gris `#cbd5e1` sobre fondo oscuro) → diseño login, 38px; (5) `.sidebar-close-btn` añadido a la regla unificada admin (`:3385`); (6) toasts SPA (`admin-spa.css:101-129`), checkout (`styles-checkout.css:1834-1861`), verificación/delivery/carrusel (`verificacion_pagos.css`, `delivery_admin.css`, `carrusel_admin.css`, `:59-92` c/u), ventas (`ventas_admin.css:531-558`) y tienda (`styles-home.css:4427-4455`) — × gris `#94a3b8`/`#9ca3af` sin borde → diseño login completo; (7) `Scripts/carrito.js:762` (style inline gris que tapaba la clase) eliminado; (8) banners de Kardex/Compras (`kardex_admin.php:70`, `compras_admin.php:87`, × con `color:inherit` → roja en banner de error) → clase `btn-close-universal`, style eliminado; (9) las 6 clases de toast/escáner añadidas a las 4 listas unificadas de `Styles/global.css` (~557, ~586, ~1054, ~1068). **La X del escáner a verde se hizo por instrucción explícita del usuario, que prevalece sobre la reserva de esa zona a DeepSeek en AGENTS.md** (el resto del escáner sigue reservado).
- **Excepciones justificadas (mismo diseño, 22px):** solo 3, todas X que viven **dentro de un input** (un círculo de 36px desbordaría el pill y taparía el texto): buscador de la tienda (`.search-clear`, `styles-home.css:295-331`), limpiar búsqueda de Kardex (`.kardex-clear-search`, `kardex_admin.css:208-242`) y quitar producto seleccionado (`.kardex-prod-clear`, `kardex_admin.css:960-991`). Mismo círculo `#f0fdf4`, borde 2px `#15803d`, X `#15803d`, giro 90° en hover. **Excluido (no es X de cierre):** la × como signo de multiplicar en cantidades, botones de texto "Cerrar/Cancelar", el título teal del modal del escáner (no la X), iconos de estado de los toasts, y `.cl-toast` (sin botón de cierre).
- **Verificado:** grep de reglas de X con color distinto de `#15803d`/`#f0fdf4` en `Styles/` y JS inyectado = 0 (solo falsos positivos: `box-sizing: border-box` y formularios de cierre de caja); `grep "!important"` = 0 en los 16 archivos tocados; `node --check` OK en `scanner-camara.js` y `carrito.js`; llaves balanceadas en las 12 hojas CSS tocadas. `AGENTS.md` actualizado con el apartado «Ampliación Ronda 5» (cobertura total + excepción de 22px).

### QA-75 — Panel verde en móvil, responsivo — HECHO

- **Regla acordada:** en escritorio el panel verde va al lado; en móvil se oculta, PERO el modal queda perfectamente responsivo: a ancho completo, sin scroll horizontal, sin huecos vacíos donde estaba el panel, campos y botones usables, y la X verde visible y tocable.
- **Revisado y sin defecto:** `auth_modal.php` (`styles-auth-modal.css` `@media 768px:537`): grid a 1 columna, `.auth-visual { display: none; }` (sin columna vacía), `max-width: 440px`, padding `32px 24px`, botones a ancho completo (`.auth-btn`, `.auth-google-btn` son `width: 100%`), inputs `width: 100%` con `box-sizing: border-box`. A 360px el modal ocupa 328px (91% del ancho), sin scroll horizontal; los títulos no llegan a la X (terminan ~241px, la X empieza ~276px). En PIN/Recuperar/Nueva contraseña (`styles-login.css` `@media 768px:739`): grid 1fr, panel oculto, `.login-card` `max-width: min(480px, 100%)`, `.titulo` con `padding-inline` anti-solape con la X. Comprobado por cálculo a 360px y a 320px (6 dígitos PIN: 259px frente a 284px útiles a 360px; 230px frente a 240px a 320px). Escritorio intacto.
- **Defecto real encontrado y corregido — `Styles/styles-auth-modal.css:547` (dentro de `@media 768px`):** el `min-height: 520px` de escritorio seguía vigente en móvil; en pantallas bajas (móvil apaisado, alto < ~565px) la caja superaba la ventana y la **X quedaba fuera de la vista**, inalcanzable. Ahora `min-height: 0` junto al `max-height: 92vh` + `overflow-y: auto` ya existentes; el contenido desplaza dentro del modal y la X queda siempre visible y tocable.

### Versión v5

- `VERSION.txt` actualizado a **v5** (Rondas 1-5, con historial v1→v5) y comentarios HTML de versión en las 6 vistas (de `v4` a `v5`). `auth_modal.php` lleva `?v=5` en su CSS y JS. **Instrucción clave: descomprimir el ZIP en una CARPETA NUEVA (p. ej. `la-caserita-corregido-v5`), NO encima de la carpeta vieja; luego Ctrl+F5.** Cómo comprobar la versión: `VERSION.txt` existe, `Views/Cuenta/partials/pedidos.php` existe, X verde en reposo en todos lados, botones de Mis direcciones verdes sólidos, "Ver código fuente" → `v5`.

## Ronda 6 (2026-11-06) — Panel verde en Recuperar, X idéntica a la del login, ?v=6 en acceso, código documentado — HECHO (QA-76 a QA-78)

### QA-76 — Panel verde en Recuperar contraseña (escritorio) — HECHO

- **El usuario:** "no sale la pantalla verde, tiene que salir asi" (imagen 38: Recuperar sin panel; imagen 39: PIN sí con panel, que es la referencia: "tiene que salir asi").
- **Causa raíz, verificada contra el original de Drive (no supuesta), en dos capas:**
  1. El CSS original sí ocultaba el panel solo en Recuperar: `Styles/styles-login.css:732-738` del espejo (`.auth-recovery-container { grid-template-columns: 1fr; }` + `.left-panel { display: none; }`) lo anulaba en **todos** los anchos; el PIN nunca se ocultó en escritorio (solo en la media query de móvil). La Ronda 5 quitó esas dos reglas en la copia corregida (solo quedan dentro de `@media (max-width: 768px)`), así que en el código v5 el panel DEBERÍA salir.
  2. Pero las 3 páginas standalone cargaban sus hojas **SIN `?v=`** (`recuperarPassword.php:7-9`, `nuevaPassword.php:7-9`, `verificarPin.php:13-16`): el navegador sirve el CSS viejo en caché y la corrección de la Ronda 5 nunca llega a pantalla. Prueba de que el CSS que pintó la imagen 38 es uno **intermedio (era v2–v4)**, no el original ni el v5: la X de la imagen 38 YA tiene fondo `#f0fdf4` y borde `#15803d` (muestreo de píxeles del círculo: `#f0fdf4` dominante, `#15803d` en borde y aspa), mientras el original tenía la X gris en reposo (`background: #f1f5f9; color: #64748b; border: transparent`, verde solo en hover). Y el PIN muestra el panel con ese mismo CSS cacheado porque ese archivo nunca ocultó el PIN. **Un solo archivo en caché explica las dos capturas.**
- **Corrección:** (a) `?v=6` en todos los CSS/JS de las 3 páginas (QA-78), que es lo que obliga al navegador a descargar el CSS actual; (b) rejilla explícita de 2 columnas en escritorio en `Styles/styles-login.css` (nueva regla `.auth-recovery-container, .auth-pin-container { grid-template-columns: minmax(280px, 1fr) minmax(340px, 1.05fr); }` + `.left-panel { display: flex; }`, mismos mínimos que `.auth-container-redesign` del login), porque la rejilla base `.container` usa `auto-fit` y la columna del panel no estaba garantizada. A propósito **SIN** el prefijo `html body` (documentado en el comentario del código: con más especificidad esa regla ganaría también dentro de la media query de móvil y el panel no se ocultaría). En móvil (≤768px) sigue 1 columna + panel oculto, sin cambios.
- **Documentación en código:** comentario "Hace:" en la regla (qué hace, y por qué va sin `html body`).

### QA-77 — X de Recuperar idéntica a la del login — HECHO

- **El usuario:** "la x no es lo mismo de login aqui, es una x diferente".
- **Diagnóstico:** en el código v5 las reglas ya convergían a los mismos valores (`styles-login.css:607-645`, `styles-carrito.css:189`, `global.css:557` y `:1054`), y la X de la imagen 38 ya lleva fondo `#f0fdf4` y borde `#15803d` (muestreo de píxeles). La diferencia que ve el usuario es el mismo CSS viejo en caché de QA-76: el original tenía la X gris en reposo y la página de Recuperar **no carga `styles-auth-modal.css`**, donde vive la X del login. O sea: no había una regla distinta, había una hoja distinta y vieja.
- **Corrección:** (a) la regla unificada ya vive en `Styles/global.css` (`:is(...)` en `:557` y `html body :is(...)` en `:1054`, cubre `.btn-close-cart`), hoja que cargan **ambas** páginas — añadido comentario Ronda 6 explicando por qué esa regla NO pone la posición (si forzara `position:absolute` rompería las X que van en flex/grid: toasts, drawers); (b) quitado el `style` inline de posición del enlace de cierre en las 3 páginas (lo cubre `.login-card .btn-close-cart` en `styles-login.css`: `position:absolute; top/right:16px; z-index:50`, `text-decoration:none`) y el `style="position: relative;"` de la tarjeta (ahora `.login-card { position: relative; }` en `styles-login.css`, con comentario "Hace:"); misma clase `btn-close-cart` que el login en los 3 sitios; (c) `?v=6` también en las vistas que alojan el modal de login (`home_usuario.php`, `detalle_producto.php` — que cargaba sus 4 CSS **sin versión** — y `terminos_condiciones.php`) para que la X del login tampoco pueda salir de un CSS viejo. Valores finales idénticos en login y en las 3 páginas: círculo `clamp(36px, 8vw, 44px)`, borde 2px `#15803d`, fondo `#f0fdf4`, X `#15803d`, giro 90° en hover, en reposo y en hover.
- **Revisadas `nuevaPassword.php` y `verificarPin.php`:** tenían el mismo fallo (sin `?v=`, X con style inline) y la misma corrección; el PIN ya mostraba el panel, ahora además tiene la X unificada y `?v=6`.

### QA-78 — ?v=6 anti-caché en acceso (y en las vistas del modal) — HECHO

- **Archivos y líneas:** `Views/Login/recuperarPassword.php:7-13` (3 CSS + 2 favicon a `?v=6`); `Views/Login/nuevaPassword.php:7-13` (3 CSS + 2 favicon) y `:80` (JS a `?v=6`); `Views/Login/verificarPin.php:13-20` (4 CSS + 2 favicon) y `:96` (JS a `?v=6`); `Views/Login/auth_modal.php:17` (CSS `?v=5` → `?v=6`) y `:220` (JS `?v=5` → `?v=6`); `Views/Home/home_usuario.php:127-129` (3 CSS `?v=4` → `?v=6`) y favicon `?v=2` → `?v=6`; `Views/Home/detalle_producto.php:69-74` (4 CSS sin versión → `?v=6`); `Views/Home/terminos_condiciones.php:23-28` (3 CSS `?v=4` → `?v=6` + hoja propia a `?v=6`).
- **Por qué hacía falta (una línea por comentario en cada `<head>`):** sin versión en la URL, el navegador sirve el CSS viejo en caché — el que ocultaba el panel verde de Recuperar en todos los anchos — y la corrección no llega a pantalla aunque el archivo en disco esté bien; con `?v=6` descarga el actual. Es el mismo fallo que la Ronda 5 ya encontró en `auth_modal.php` (QA-70: X gris por falta de `?v=`), esta vez en las páginas standalone.
- **Verificado:** `grep 'href="Styles/'` sin `?v=` en las 3 páginas standalone = 0; `?v=5` ya no queda en `auth_modal.php`; `?v=4` ya no queda en home/términos; `detalle_producto.php` ya no tiene CSS sin versión. (El resto de vistas del proyecto — Cajero, Repartidor, Admin, Pedido — siguen con sus enlaces como estaban; no son páginas de acceso ni alojan el modal de login, y tocarlas queda fuera de esta ronda.)

### Documentación del código (petición del usuario: "codigo documentado")

- **Formato aplicado:** en CSS, cada bloque tocado en esta ronda lleva un comentario breve en español que explica qué **HACE** (p. ej. "Hace: en escritorio, Recuperar y PIN son una rejilla de 2 columnas..."); en PHP/JS, cada función tocada llevaría "Toma: ... Devuelve: ..." — **en esta ronda no se tocó ni se creó ninguna función PHP/JS** (solo enlaces `<link>`/`<script>` y reglas CSS), así que no hay docblocks nuevos de función; los enlaces llevan comentario HTML explicando el `?v=6` y la X lleva comentario explicando que comparte clase y regla con el login. Solo se documentó lo tocado en esta ronda; no se reescribieron comentarios de todo el proyecto. Este informe sigue siendo la documentación de los cambios (lista de archivos con qué cambió y por qué, arriba).

### Versión v6

- `VERSION.txt` actualizado a **v6** (Rondas 1-6, historial v1→v6, comprobación 6: panel verde en Recuperar en escritorio y X igual que la del login) y `AGENTS.md` con el apartado «Ronda 6» (rejilla de 2 columnas sin `html body`, X sin style inline, `?v=6` en acceso y en vistas del modal). **Entrega: ZIP completo v6** (el usuario pidió primero solo los archivos modificados y minutos después cambió al ZIP completo; el paquete pequeño no se entrega).
- **Archivos tocados en la Ronda 6 (11):** `Styles/styles-login.css`, `Styles/global.css`, `Views/Login/recuperarPassword.php`, `Views/Login/nuevaPassword.php`, `Views/Login/verificarPin.php`, `Views/Login/auth_modal.php`, `Views/Home/home_usuario.php`, `Views/Home/detalle_producto.php`, `Views/Home/terminos_condiciones.php`, `VERSION.txt`, `AGENTS.md` (+ este informe).
- **Verificación hecha en esta VM (sin PHP, sin navegador):** `grep "!important"` en `Styles/ Scripts/ Views/ Controllers/ Core/ Config/` = **0**; `grep` de `confirm()`/`alert()` nativos = **0** (solo nombres propios como `confirmarEliminar`); `grep 'href="Styles/'` sin `?v=` en las 3 páginas standalone = **0**; `node --check` OK en `Scripts/Vistas/Login/nuevaPassword.js` y `verificarPin.js` (sin cambios de lógica, solo `?v=6` en su `<script>`); llaves `{}` balanceadas en las 2 hojas CSS tocadas. `php -l` queda para el PC del usuario (no hay PHP en esta VM).

## Ronda 7 (2026-11-06) — La X de Recuperar/PIN/Nueva por fin idéntica a la del login, también en el glifo × — HECHO (QA-79)

- **Lo que pidió el usuario:** probó el ZIP v6 y confirmó que el panel verde YA sale bien en Recuperar (captura image-40) y en el PIN (image-41), pero la X seguía viéndose distinta a la del login. Después envió la captura image-42 y dijo: "ese es la x del login" — esa captura es la referencia que había que copiar. También pidió esta vez **SOLO los archivos modificados**, no el ZIP completo.
- **Medición (muestreo de píxeles en las 3 capturas, no a ojo):**

  | | image-40 Recuperar | image-41 PIN | image-42 login (referencia) |
  |---|---|---|---|
  | Círculo (diámetro) | 49px | 49px | 49px |
  | Relleno interior | #f0fdf4 | #f0fdf4 | #f0fdf4 |
  | Anillo | 2px | 2px | 2px |
  | Hueco al borde de la tarjeta/modal | 18px arriba y derecha | 18px arriba y derecha | 18px arriba, 19px derecha |
  | Glifo × (píxeles verdes sólidos) | 23 | 23 | 64 |
  | Trazo del × (fila central) | 1px | 1px | 3px |

  En el recorte ampliado se ve además que el × de Recuperar/PIN sale fino y con franjas de color por el antialiasing, mientras el del login sale grueso y sólido.
- **Diagnóstico — la diferencia exacta (archivo:línea):** solo el glifo ×. El círculo, el relleno, el anillo y la posición YA eran idénticos en las 3 capturas (la posición NO era parte de la diferencia: las 3 X están a top/right 16px de su tarjeta/modal, hueco medido 18px; lo que cambia es el contexto: el modal del login llena la ventana y su esquina tiene radio 24px, así que su X parece pegada a la esquina, mientras la tarjeta de Recuperar está centrada en la mitad derecha con blanco alrededor y radio 20px). **Causa raíz:** ninguna regla que toca `.btn-close-cart` fijaba `font-family`, así que cada elemento usaba la suya: el login es un `<button>` (`Views/Login/auth_modal.php:28`) y conserva la fuente del navegador (Arial, por el `font` del UA stylesheet del navegador), mientras Recuperar/PIN/Nueva son `<a href="index.php">` y heredan Inter del body (`Styles/global.css:85`; Inter se carga solo con pesos 400-900, ver `Styles/global.css:1`, sin 200). El `font-weight: 200` que pide la regla unificada `:is(...)` (`Styles/global.css:565-590`) no existe ni en Arial ni en Inter, así que en ambos casos el navegador usa el 400: el peso final era el mismo, la **FAMILIA** era la diferencia (el × U+00D7 de Arial es más grueso y grande que el de Inter al mismo tamaño: 64 px verdes y trazo de 3px contra 23 px y trazo de 1px).
- **Cascada completa de reglas que tocan `.btn-close-cart` (orden de carga en las páginas standalone: global.css → styles-login.css → styles-carrito.css; en el login: global.css → styles-home.css → styles-carrito.css → styles-auth-modal.css, inyectada en el body):**

  | # | Hoja:línea | Selector | Especif. | Qué fija | ¿Qué gana? |
  |---|---|---|---|---|---|
  | 1 | `Styles/global.css:565` | `:is(...)` (todas las X) | (0,1,0) | geometría, fondo #f0fdf4, color, font-size, **font-weight: 200**, line-height, transición | El peso 200, pero sin font-family no decide el glifo |
  | 2 | `Styles/global.css:594` | `:is(...):hover` | (0,2,0) | hover (giro 90°) | — |
  | 3 | `Styles/global.css:599` | `html body a[aria-label*="Cerrar"]` y `button[...]` | (0,3,3) | solo tamaño/padding/borde redondeado/centrado/line-height | No toca fondo, borde, color ni fuente |
  | 4 | `Styles/global.css:1062` | `html body :is(...)` | (0,1,2) | geometría, padding 0, borde, fondo, color | — |
  | 5 | `Styles/global.css:1076` | `html body :is(...):hover/:active` | (0,2,2) | hover/activo | — |
  | 6 | **`Styles/global.css:1085` (NUEVA R7)** | `html body .auth-container-redesign/.login-card .btn-close-cart` (+ `.btn-close-universal`, `.auth-modal-close-btn`) | **(0,2,2)** | **TODO lo visual, incluido font-family: Arial y font-weight: 400** | **GANA: es la única regla (0,2,2) en reposo que fija la fuente; manda cargue la hoja que cargue cada página** |
  | 7 | `Styles/styles-login.css:629` | `.btn-close-cart, .login-card .btn-close-cart, ...` | (0,2,0) | geometría, fondo, color, font-size, line-height | No fija font-family/weight: no decide el glifo |
  | 8 | `Styles/styles-login.css:663` | `:hover` | (0,3,0) | hover (giro 90°) | — |
  | 9 | `Styles/styles-login.css:808` | `html body .login-card .btn-close-cart:active` (solo móvil ≤768px) | (0,3,2) | solo fondo/color/borde en :active | No toca la fuente |
  | 10 | `Styles/styles-carrito.css:189` | `.btn-close-cart` | (0,1,0) | geometría, fondo, color, font-size, line-height | Carga DESPUÉS de styles-login.css pero con MENOR especificidad que (0,2,0): no gana nada en la X de acceso (sospecha descartada) |
  | 11 | `Styles/styles-auth-modal.css:45` | `.auth-container-redesign .btn-close-cart, ...` | (0,2,0) | geometría, fondo, color, font-size | No fija font-family/weight; solo carga en la página del login |
  | 12 | `Styles/global.css:147` | `button:not([class*="close"])...` | — | min-height 44px | **NO aplica**: el `:not([class*="close"])` excluye a `.btn-close-cart` |
  | 13 | UA stylesheet del navegador | `button { font: 400 13.3333px Arial }` | 0 | familia Arial en el `<button>` | Sobrevivía porque ninguna regla de autor fijaba font-family |

- **Corrección:** (a) **regla única compartida** en `Styles/global.css` (Ronda 7, QA-79, comentario "Hace:" completo): `html body .auth-container-redesign .btn-close-cart` y `html body .login-card .btn-close-cart` (+ `.btn-close-universal` y `.auth-modal-close-btn`), especificidad (0,2,2), que define TODO lo visual de la X de acceso/login — círculo clamp(36px, 8vw, 44px), anillo 2px #15803d, fondo #f0fdf4, color #15803d, `font-family: Arial` y `font-weight: 400` (reproduce el × del login), `line-height: 1`, centrado flex, posición absolute top/right 16px, giro 90° en hover — más los reseteos que igualan `<a>` y `<button>` (`appearance: none`, `padding: 0`, `margin: 0`). Alcance: SOLO la X de acceso/login (dentro de `.auth-container-redesign` o `.login-card`); la X del carrito usa `.btn-close-cart` FUERA de esos contenedores y no la toca esta regla: sigue con su regla propia. El `<a>` sigue yendo a `index.php` y el `<button>` sigue cerrando el modal. (b) Comentarios actualizados en `Styles/styles-login.css` (regla R6) y `Styles/styles-auth-modal.css` (regla de la X): remiten a la regla compartida para el glifo; no se fijó font-family/font-weight en esas reglas, o divergirían otra vez. (c) `?v=7` en TODOS los CSS/JS de las 7 páginas tocadas (standalone de acceso + vistas que alojan el modal: home, detalle, términos) y `VERSION.txt` a **v7**.
- **Formato aplicado:** en CSS, cada bloque tocado en esta ronda lleva un comentario breve en español que explica qué **HACE** y por qué (la regla compartida documenta la medición, la causa y la especificidad); en PHP/JS, cada función tocada llevaría "Toma: ... Devuelve: ..." — **en esta ronda no se tocó ni se creó ninguna función PHP/JS** (solo la regla CSS, comentarios y enlaces `<link>`/`<script>` con `?v=7`), así que no hay docblocks nuevos de función; los enlaces llevan comentario HTML explicando el `?v=7`. Solo se documentó lo tocado en esta ronda; no se reescribieron comentarios de todo el proyecto. Este informe sigue siendo la documentación de los cambios (lista de archivos con qué cambió y por qué, arriba).
- **Entrega — SOLO los archivos modificados (ZIP pequeño + manifiesto), no el ZIP completo:** el usuario lo pidió así esta vez. Paquete: `la-caserita-ronda7-archivos.zip` con ÚNICAMENTE los 14 archivos tocados en la Ronda 7 conservando su estructura de carpetas, más el manifiesto `ARCHIVOS_MODIFICADOS_RONDA7.md` (dentro del paquete) con cada archivo, su ruta de destino y qué cambió. **Aviso: como solo se pegan estos archivos, los cambios de las rondas 1-6 que no se toquen aquí NO vienen en este paquete; hay que pegarlo sobre la copia v6 (o sobre la carpeta con el ZIP v6 ya descomprimido), no sobre la original.** `VERSION.txt` actualizado a **v7** (Rondas 1-7, historial v1→v7, comprobación 6: panel verde en Recuperar y X igual que la del login incluido el glifo ×) y `AGENTS.md` con el apartado «Ronda 7» (regla única compartida, glifo Arial 400, `?v=7`).
- **Archivos tocados en la Ronda 7 (14):** `Styles/global.css`, `Styles/styles-login.css`, `Styles/styles-auth-modal.css`, `Views/Login/recuperarPassword.php`, `Views/Login/verificarPin.php`, `Views/Login/nuevaPassword.php`, `Views/Login/auth_modal.php`, `Views/Home/home_usuario.php`, `Views/Home/detalle_producto.php`, `Views/Home/terminos_condiciones.php`, `VERSION.txt`, `AGENTS.md`, `ARCHIVOS_MODIFICADOS_RONDA7.md` (+ este informe).
- **Verificación hecha en esta VM (sin PHP, sin navegador):** `grep "!important"` en `Styles/ Scripts/ Views/ Controllers/ Core/ Config/` = **0**; `grep` de `confirm()`/`alert()` nativos = **0** (solo nombres propios como `confirmarEliminar`); `grep 'href="Styles/'` sin `?v=` en las 3 páginas standalone = **0**; `node --check` no aplica (ningún JS tocado en esta ronda, solo `?v=7` en sus `<script>`); llaves `{}` balanceadas en las 3 hojas CSS tocadas; cascada comprobada regla por regla (tabla de arriba: la regla compartida (0,2,2) es la de mayor especificidad que fija font-family/font-weight, y ninguna regla posterior la sobreescribe en esas propiedades); ZIP pequeño verificado íntegro (`testzip`), con solo los 14 archivos de la Ronda 7 y sin secretos (solo CSS/PHP/texto). `php -l` queda para el PC del usuario (no hay PHP en esta VM).


## Pendiente tras la Ronda 7 (para el PC del usuario / decisiones)

- `php -l` de cada PHP tocado en Ronda 7 (no hay PHP en esta VM; verificado aquí con balance de llaves y grep): `Views/Login/recuperarPassword.php`, `Views/Login/nuevaPassword.php`, `Views/Login/verificarPin.php`, `Views/Login/auth_modal.php`, `Views/Home/home_usuario.php`, `Views/Home/detalle_producto.php`, `Views/Home/terminos_condiciones.php`.
- **Verificación visual en localhost** (pegar los 14 archivos del ZIP pequeño sobre la copia v6 — o en carpeta NUEVA con v6 + archivos pegados — y Ctrl+F5): la X de Recuperar contraseña, PIN y Nueva contraseña idéntica a la del login (mismo círculo, mismo relleno verde claro, mismo × GRUESO, mismo giro en hover); panel verde en Recuperar en escritorio, igual que el PIN; en móvil ≤768px (sin panel, formulario a ancho completo, sin scroll horizontal); abrir el login desde home y desde un producto (mismo modal, X verde); comprobar `VERSION.txt` = v7 y "Ver código fuente" → `v7`. Si la X sigue fina, cerrar la pestaña vieja y abrir una nueva (la pestaña vieja puede seguir sirviendo el CSS cacheado anterior a v7).
- **Decisiones del usuario:** `Views/Login/nuevaPassword.php` ahora muestra el panel verde en escritorio por compartir clase con Recuperar (confirmar visualmente si así lo quiere); flujo de código de barras de Proveedores solo comprobable con el escáner real; ruta de creación en caliente del modal del carrito (`carrito.js:41`) solo se activa si el sidebar no está en el DOM (en home/detalle/categoría no cambia nada).
- Sigue pendiente de rondas anteriores: confirmar el 500 de Proveedores con el `error.log` o el toast (prueba discriminadora: abrir Compras); corregir el id 19 y el backfill de SKU con el SQL de QA-65 (con backup previo); QA-17 backend (Checkout Pro no consume el token), QA-20 resto (configuracionModel + rotar SMTP), QA-38 (8 bloques JS inline), QA-07/QA-33 (borrar 7 archivos de Drive, rotar credenciales, `git ls-files`), voucher input en checkout, `verificacion_pagos` sin enlace en el sidebar, cajero "Cantidad/Agregar" solo lectura (venta en Caja POS, área DeepSeek), `logo_url` de los emails (casita blanca).

## Ronda 8 (2026-11-06) — En hover solo gira el ×, el círculo queda quieto — HECHO (QA-80)

**Petición del usuario (tras probar el ZIP v7):** "pero el circulo no se debe agrandar solo la x debe girar". Al pasar el mouse sobre la X, el círculo parecía agrandarse; debe quedar EXACTAMENTE igual en reposo y en hover, y solo el símbolo × debe girar 90°.

### Mecanismo exacto encontrado

En código **ningún valor cambiaba el tamaño del círculo en hover** (ni width/height, ni padding, ni borde, ni sombra, ni font-size, ni `scale()`). Lo que giraba era **EL BOTÓN ENTERO**: un cuadrado de `clamp(36px, 8vw, 44px)` con `border-radius: 50%`, con `transform: rotate(90deg)` y una transición de 0.2s. Al girar el cuadrado completo, sus esquinas barren una diagonal ~41% mayor que el diámetro del círculo y los trazos del glifo barren en diagonal, y el ojo lo lee como que el círculo "se agranda/respira". La corrección elimina ese mecanismo de raíz: el botón no se mueve nada y solo gira el glifo.

Reglas que giraban el botón entero (todas verificadas antes de tocar nada):

- `Styles/global.css:594-599` — `:is(...):hover` (especificidad (0,2,0)).
- `Styles/global.css:1076-1082` — `html body :is(...):hover, :active` (especificidad (0,2,2)).
- `Styles/global.css:1164-1175` (antes de la Ronda 8) — hover de la regla compartida R7 (especificidad (0,3,2)).
- `Styles/styles-login.css:669-678` (antes) — hover por hoja (especificidad (0,3,0) como máximo).
- `Styles/styles-auth-modal.css:82-88` (antes) — hover por hoja (especificidad (0,3,0)).
- `Styles/styles-carrito.css:210-216` — `.btn-close-cart:hover` (especificidad (0,2,0)): sigue igual, ver "Pendiente" abajo.

Verificado además y NO tocado (no era la causa):

- El único `scale(1.08)` del proyecto es `.cart-remove-btn:hover` (`Styles/styles-carrito.css:436`): ese botón **NO es una X en círculo** — es el botón de quitar producto del carrito, un cuadrado redondeado (border-radius 8px, borde 1px #fca5a5, fondo transparente, 30-36px) con un icono SVG de PAPELERA (`Scripts/carrito.js:656-665`). No se toca: no es el mismo problema y está fuera de alcance.
- `:focus-visible` (`Styles/global.css:246-249`) añade outline 2px + offset 2px, pero SOLO con teclado; con mouse no hay outline (`button:focus:not(:focus-visible), a:focus:not(:focus-visible)` → outline none). No es la causa del hover; no se toca.
- Los `scale(1.02)`/`scale(0.98)` de `Styles/global.css:543-546` son de `.link-volver` (enlace "volver"), no de ninguna X.

### Qué se corrigió

1. **Markup (4 sitios, únicos `&times;` de cierre en `Views/Login/`):** el `&times;` va ahora dentro de `<span class="x-glyph" aria-hidden="true">&times;</span>` (el × es decorativo; el botón/enlace ya tiene `aria-label`). La clase `.x-glyph` NO existía en el proyecto (grep limpio antes de la ronda).
   - `Views/Login/auth_modal.php:30` — `<button ... onclick="cerrarModalAuth();">` intacto, solo cambia el contenido.
   - `Views/Login/recuperarPassword.php:33`, `Views/Login/verificarPin.php:40`, `Views/Login/nuevaPassword.php:31` — `<a href="index.php" ...>` intactos, solo cambia el contenido.
2. **`Styles/global.css` (regla compartida R7, ahora Rondas 7-8):**
   - Comentario de la regla actualizado (líneas ~1085-1137) con el mecanismo y la corrección.
   - Hover del BOTÓN (~1196): `transform: rotate(90deg)` → **`transform: none`** explícito, con comentario "Hace:" que explica por qué (el círculo no debe moverse en ningún estado).
   - Transición del botón (~1172-1178): ya no anima `transform` (solo background/color/border-color); solo el glifo anima su giro.
   - Reglas nuevas del span (~1199-1236): `html body .auth-container-redesign .btn-close-cart .x-glyph` y `html body .login-card .btn-close-cart .x-glyph` (+ `.btn-close-universal`, `.auth-modal-close-btn`): `display: inline-flex`, centrado, `width/height: 100%` (su centro es el centro exacto del círculo), `line-height: 1`, fuente heredada del botón (`font-family: inherit; font-weight: inherit` — Arial 400, Ronda 7), `transform-origin: center`, `transition: transform 0.2s ease`; en hover del botón, el span hace `transform: rotate(90deg)` (especificidad (0,4,2); ninguna otra regla toca `.x-glyph`).
   - Regla `:active` compartida (~1244-1257): comentario añadido; ya no tenía transform y sigue sin tenerlo.
3. **`Styles/styles-login.css:669-688` y `Styles/styles-auth-modal.css:82-101`:** sus hover de la X de acceso/login pasaron a `transform: none` + comentario remitiendo a la regla compartida y al span. Se conservan por si `global.css` no carga, pero la compartida (0,3,2) manda sobre ellas (0,3,0).
4. **Anti-caché `?v=7` → `?v=8` SOLO en los enlaces CSS/JS (y favicon, como en la Ronda 7) de los 4 archivos de login** (`auth_modal.php`, `recuperarPassword.php`, `verificarPin.php`, `nuevaPassword.php`), incluidos sus JS (`auth_modal.js`, `verificarPin.js`, `nuevaPassword.js`), que no cambian en esta ronda pero suben de versión con todo lo demás. Los comentarios `?v=7` de esos archivos se actualizaron a Ronda 8.
5. **`VERSION.txt` → v8** (línea de historial de la Ronda 8 + punto 7 de comprobación: el círculo no cambia de tamaño en hover) y **`AGENTS.md`** con apartado «Ronda 8» y la referencia de geometría de la X actualizada (hover del botón: `transform: none`).
6. **Documentación:** comentarios "Hace:" en cada regla CSS tocada, con referencia QA-80. En esta ronda **no se tocó ninguna función PHP/JS, así que no hay docblocks nuevos de "Toma:/Devuelve:"**.

### Tabla de cascada — transform final de la X de acceso/login

| Regla | Especificidad | Transform final |
|---|---|---|
| `global.css:594-599` `:is(...):hover` (todas las X) | (0,2,0) | `rotate(90deg)` en el botón, **pero pierde** contra la compartida |
| `global.css:1076-1082` `html body :is(...):hover, :active` (todas las X) | (0,2,2) | `rotate(90deg)` en el botón, **pero pierde** contra la compartida |
| `global.css:1190-1197` hover compartido del BOTÓN | (0,3,2) | **`none`** — el círculo no se mueve ✅ |
| `global.css:1206-1223` base del span `.x-glyph` | (0,3,2) | sin transform (reposo) |
| `global.css:1229-1236` hover del span `.x-glyph` | (0,4,2) | **`rotate(90deg)` — solo gira el ×** ✅ |
| `global.css:1250-1257` `:active` compartido del botón | (0,3,2) | sin transform |
| `styles-login.css:675-688` hover por hoja | (0,3,0) | **`none`** |
| `styles-login.css:820-826` `:active` en media query | (0,3,2) | sin transform |
| `styles-auth-modal.css:89-95` hover por hoja | (0,3,0) | **`none`** |
| `styles-auth-modal.css:97-102` `:active` por hoja | (0,3,0) | sin transform |
| `styles-carrito.css:210-216` `.btn-close-cart:hover` | (0,2,0) | `rotate(90deg)` en el botón, **pero pierde** contra la compartida para la X de acceso/login |
| `global.css:246-249` `:focus-visible` | — | solo outline (teclado); sin transform ni cambio de tamaño |

Conclusión de la tabla: **ninguna regla cambia el tamaño del círculo en ningún estado** (reposo, hover, active, focus) y **solo el span `.x-glyph` gira** (90° en hover). El círculo queda idéntico: mismo width/height (`clamp(36px, 8vw, 44px)`), mismo borde (2px #15803d), mismo fondo (#f0fdf4), sin escala, sin sombra, sin cambio de padding.

### Verificación (sin reconstruir el ZIP)

- `grep "!important"` en `Styles/ Scripts/ Views/ Controllers/ Core/ Config/` = **0**.
- `grep` de `confirm()`/`alert()` nativos = **0**.
- `grep` de `href="Styles/` sin `?v=` en las 3 páginas standalone = **0**; `?v=7` restante en los 4 archivos de login = **0**.
- **No se tocó ningún JS en esta ronda**, así que no hay `node --check` que pasar.
- Llaves CSS balanceadas en las 3 hojas tocadas: `global.css` 145/145, `styles-login.css` 111/111, `styles-auth-modal.css` 69/69.
- `&times;` sin envolver en `Views/Login/` = **0**; `.x-glyph` presente en los 4 archivos de login.
- `Styles/styles-carrito.css` intacto: sin `x-glyph`, `:210` sigue con `rotate(90deg)`, `scale(1.08)` sigue en `:436`.
- Archivos del otro agente (QA-81) intactos: `Views/Home/home_usuario.php`, `Views/Home/detalle_producto.php`, `Views/Home/terminos_condiciones.php`, `Styles/styles-carrito.css`, `Scripts/carrito.js` no se tocaron. El ZIP **NO** se reconstruyó (lo reconstruye el agente padre cuando terminen los dos trabajos).

### Pendiente tras la Ronda 8 (para el PC del usuario / decisiones)

- `php -l` de cada PHP tocado en Ronda 8 (no hay PHP en esta VM; verificado aquí con balance de llaves y grep): `Views/Login/auth_modal.php`, `Views/Login/recuperarPassword.php`, `Views/Login/verificarPin.php`, `Views/Login/nuevaPassword.php`.
- **Verificación visual en localhost** (carpeta NUEVA, p. ej. `la-caserita-corregido-v8`, con los archivos corregidos + Ctrl+F5): pasar el mouse sobre la X del login (modal) y sobre la X de Recuperar contraseña: **el círculo NO cambia de tamaño, solo el × gira 90°** dentro del círculo quieto. Comprobar `VERSION.txt` = v8 y "Ver código fuente" → `v8`. Si la X siguiera girando con el círculo, cerrar la pestaña vieja y abrir una nueva (la pestaña vieja puede seguir sirviendo el CSS cacheado anterior a v8).
- **X del cajón del carrito con su hover actual (pendiente/decisión):** `Styles/styles-carrito.css:210-216` sigue girando el botón entero (`transform: rotate(90deg)`). No se tocó a propósito: la Ronda 8 cubre solo la X de acceso/login. Si el usuario quiere el mismo trato ahí (círculo quieto, solo gira el ×), es un seguimiento: habría que envolver su `&times;` en `<span class="x-glyph">` en el markup del cajón y añadir la regla del span para ese contenedor. Lo mismo vale para las demás X que aún giran el botón entero (modales de admin vía `Styles/styles-users-admin.css` y la regla unificada `:is(...)` de `global.css`): fuera de esta ronda, pendiente de decisión del usuario.
- **`?v=8` pendiente en las 3 páginas del otro agente:** `Views/Home/home_usuario.php:130`, `Views/Home/detalle_producto.php:73` y `Views/Home/terminos_condiciones.php:25` siguen en `global.css?v=7` (las toca el agente de rendimiento QA-81 en paralelo). El usuario debe hacer Ctrl+F5, y el agente padre aplicará el `?v=8` ahí al reconstruir el ZIP si hace falta. Mientras tanto, el modal de login que se abre desde home/detalle/términos carga su propio CSS (`styles-auth-modal.css?v=8` desde `auth_modal.php`, que sí se tocó), así que la X del modal ya usa la corrección; solo `global.css` puede llegar cacheado en v7 desde esas 3 páginas.
- Sigue pendiente de rondas anteriores: confirmar el 500 de Proveedores con el `error.log` o el toast (prueba discriminadora: abrir Compras); corregir el id 19 y el backfill de SKU con el SQL de QA-65 (con backup previo); QA-17 backend (Checkout Pro no consume el token), QA-20 resto (configuracionModel + rotar SMTP), QA-38 (8 bloques JS inline), QA-07/QA-33 (borrar 7 archivos de Drive, rotar credenciales, `git ls-files`), voucher input en checkout, `verificacion_pagos` sin enlace en el sidebar, cajero "Cantidad/Agregar" solo lectura (venta en Caja POS, área DeepSeek), `logo_url` de los emails (casita blanca).

## Optimización de rendimiento (2026-11-06) — Que la tienda responda rápido, sin cambiar lo que se ve ni lo que hace — HECHO (QA-81)

**Petición del usuario:** "tambien optimizame ya que el tiempo de respuesta debe de ser rapido". **Alcance:** que la tienda responda rápido, sin cambiar lo visual ni el comportamiento. Informe completo en `INFORME_OPTIMIZACION_QA81.md` (en esta misma carpeta) y secciones detalladas por área en el área de trabajo (`optimizacion/frontend_QA81.md`, `backend_QA81.md`, `imagenes_servidor_QA81.md`, `compresion_QA81.json`). **Trabajo en paralelo con la Ronda 8 (QA-80):** esta optimización NO tocó ningún archivo de la Ronda 8 (`Styles/global.css`, `Styles/styles-login.css`, `Styles/styles-auth-modal.css`, los 4 `Views/Login/*`, `VERSION.txt`, `AGENTS.md`, este informe) y NO reconstruyó el ZIP (lo reconstruye el agente padre al final, con las dos rondas dentro). Nada modificado en Drive; ninguna BD tocada; ningún SQL ejecutado.

### Auditoría: qué era lento

- **Imágenes, el mayor coste:** la home descargaba ~15 MB solo en imágenes; `piqueo.webp` solo 4,0 MB; 11 archivos `.webp` contenían en realidad JPEG/PNG; las fotos se sirven a 3200–4096 px para mostrarse a 140 px de alto (tarjeta) / 340 px (detalle); 4 archivos de 1,4 MB byte a byte idénticos (3 productos + 1 banner).
- **Frontend:** Home 151,4 KB CSS + 80,6 KB JS; el héroe 2.056 KB de imágenes, todas eager (más que todo el CSS+JS local de la home junto); jQuery síncrono en `<head>` + `app.js` bloqueando el primer pintado; `window.productosBD` (catálogo JSON) escrito 2 veces por página; `@import` de Inter bloqueante en `global.css:1` (archivo R8, no tocado); `html5-qrcode.min.js` (367 KB) NO es coste del storefront (solo escáner del cajero); no se encontró CSS/JS cargado donde no se usa.
- **Backend:** conexión única por petición (singleton PDO, bien); sesión en BD añade +2 consultas a TODAS las peticiones; `index.php` instancia los 15 controladores por petición; N+1 confirmados en carrito, checkout, crear pedido, POS e inventario; checkout con 2 consultas idénticas de direcciones; detalle con `getProduct()` duplicado; `LIKE '%…%'` en búsqueda POS; 12 índices faltantes verificados contra `schema.sql`.
- **Servidor:** el `.htaccess` YA tenía caché (7 días CSS/JS, 30 días imágenes), Expires, DEFLATE y cabeceras de seguridad; solo faltaban AVIF/GIF/icono/fuentes y tipos de texto en DEFLATE.

### Qué se optimizó (antes → después, medible por código y peso)

| Medida | Antes | Después |
|---|---|---|
| Imágenes `Images/` | 15 MB | **4,0 MB (−73 %)** |
| Imágenes `uploads/` | 6,6 MB | **5,3 MB (−20 %)** |
| Imágenes procesadas (48 archivos) | 21.558 KB | **9.077 KB (−57,9 %)** |
| Héroe / carrusel completo | 2.056 KB / ~3,4 MB | **~1,35 MB (−60 %)** |
| Scripts síncronos home/detalle/categoría/términos | 2 | **1 (solo jQuery)** |
| Scripts síncronos checkout | 2 | **0** |
| Carrito `listar`, N productos | N consultas | **1** (0 si vacío) |
| Checkout, N productos | 4+N consultas | **4** |
| Detalle sin relacionados | 4 / 5 consultas | **3 / 4** |
| `prepare()` crear pedido / POS | N | **1** |

- **Imágenes (28 comprimidas en su sitio, mismas URLs):** WebP calidad 82, PNG sin pérdida, JPEG calidad 82; solo se conserva si ahorra ≥ 10 % y la fidelidad es buena. Mayores ahorros: `piqueo.webp` 4045,7 KB → 194,8 KB (−95,2 %), `GOMITAS-TRULULU.webp` → 329,2 KB, `monster.webp` → 167,5 KB. Los 11 `.webp` falsos ahora son WebP auténtico (`piqueo.webp` conserva su alfa). Los 48 originales están respaldados en el área de trabajo (`optimizacion/backup-originales-QA81/`, NO va en el ZIP).
- **`.htaccess` raíz:** AVIF en caché, `Expires` para gif/avif/x-icon/woff/ttf, DEFLATE con `text/javascript`/XML/manifest, `AddType image/avif`. Sin `immutable` (hay archivos sin `?v=`).
- **Frontend (6 vistas, solo atributos):** `defer` en `app.js` (`header_principal.php:61`), `carrito.js` (4 páginas), `categoria_productos.js`, SDK MercadoPago + `checkout.js`; héroe con `fetchpriority="high"` (1ª) / `"low"` (resto) + `decoding="async"` (sin `lazy` a propósito: rota cada 5 s y se vería el hueco); `decoding="async"` en plantillas de producto, foto principal de detalle (LCP), miniaturas, relacionados y rejilla de categoría; `loading="lazy"` nuevo en la plantilla de búsqueda y en los resúmenes de los pasos 2 y 3 del checkout. Ninguna imagen sobre el pliegue pasó a `lazy`.
- **Backend (7 PHP, resultado idéntico):** `getProductosByIds()` nuevo (`Models/productModel.php:325`) y `getProductosCheckoutPorIds()` nuevo (`Models/checkoutModel.php:180`); dirección principal reutilizada (`controllersCheckout.php:46`); `getProduct()` reutilizado (`controllersProduct.php:393`); `prepare()` fuera del bucle en `pedidoModel.php:123` y `modelo_punto_venta.php:485`. Ninguna firma cambió.
- **Índices:** 12 `CREATE INDEX` en `database/INDICES_RENDIMIENTO_QA81.sql` (nuevo), cada uno con comentario de la consulta que acelera. No ejecutado en ningún sitio.

### Verificación hecha (en esta VM, sin PHP ni servidor)

- `grep "!important"` en todo lo tocado = **0**; `piqueo.webp` 195 KB, `GOMITAS-TRULULU.webp` 330 KB, `123.webp` 254 KB; `Images/` 4,0 MB, `uploads/` 5,3 MB; `defer`/`fetchpriority`/`decoding` presentes en las 5 vistas; los 2 métodos nuevos existen y se usan; 12 `CREATE INDEX` reales en el `.sql`; 8 líneas QA-81 en `.htaccess`; ningún archivo prohibido de la Ronda 8 tocado (0 marcas QA-81 en ellos).

### Pendiente tras QA-81 (para el PC del usuario / decisiones)

- `php -l` de 13 archivos (7 de backend + 6 vistas de frontend; no hay PHP en esta VM) + prueba funcional de carrito, checkout, detalle, pedido y venta POS. Sin `php -l` no se da por bueno el cambio de backend.
- **Índices SQL:** probar en COPIA de la BD con `EXPLAIN` antes de aplicarlos a la viva (con backup justo antes); procedimiento completo en el informe QA-81 §6.4.
- **Tiempos reales** (TTFB, LCP, `DOMContentLoaded`, peso transferido con caché fría/caliente) y que el `.htaccess` se aplica sin errores (`error.log`): solo medibles en localhost; procedimiento en el informe QA-81 §6.3.
- **Choques con la Ronda 8 (no tocados):** quitar el `@import` de Inter de `global.css:1` (la home debe cargar Inter por `<link>`); `defer` en `auth_modal.js` (`auth_modal.php:224`).
- **Decisiones del usuario (documentadas, no aplicadas):** redimensionar las imágenes a tamaño de muestra — la mayor ganancia que queda (carrusel a 1920 px: ~1,35 MB → ~0,5 MB; productos a 800 px: −60–70 % más); deduplicar los 4 PNG idénticos de 1,4 MB; pasarlos a WebP/JPEG (~150–250 KB c/u, cambia formato/URL); FULLTEXT para el `LIKE '%…%'` del POS; filtro de fecha en el dashboard.
- **Pendientes de código (riesgo u otra área):** N+1 del historial POS (1+V), re-lectura por item en `finalizarVenta` (toca el kardex), 4 subconsultas por fila en `getInventario()`, sesión perezosa, 15 controladores por petición, `window.productosBD` duplicado, paginación real, jQuery en `<head>` (no se puede diferir sin reescribir los inline a vanilla), `normalizador-modales.js` en checkout (verificar antes de quitar).

## Ronda 9 (2026-11-06) — Sin X en los modales con Cancelar; X sin círculo en las barras de búsqueda — HECHO (QA-82)

**Petición del usuario (2 capturas):** (1) image-43, modal "¿Eliminar producto?" del carrito: "si tiene el botón de cancelar ya no es necesario la x ahi quitalos, en todos". (2) image-44, barra de búsqueda de la tienda: "en todas las barras de busqueda que salga la x sin circulo al su alrededor". **Alcance:** quitar la X de TODOS los modales con botón Cancelar/Cerrar, y quitar el círculo de la X de limpiar en TODAS las barras de búsqueda. Informe completo de la Ronda 9 en esta sección. Nada modificado en Drive; ninguna BD tocada.

### Regla nueva (reemplaza la anterior, AGENTS.md actualizado)

- **Modal con botón Cancelar/Cerrar al pie → la X SOBRA y se quita.** El cierre es el botón Cancelar (y el clic fuera, donde exista). La regla anterior de AGENTS.md decía lo inverso (si el modal tiene X, quitar el botón de pie); el usuario ordenó lo contrario y esta es la que manda.
- **Modal SIN botón Cancelar/Cerrar → CONSERVA su X** (si no, no habría forma de cerrarlo). El modal de login (INICIAR SESIÓN) no tiene Cancelar: su X se queda.
- **Barras de búsqueda:** la X de limpiar se queda, pero SIN círculo: solo el glifo × verde #15803d, sin fondo, sin borde y sin border-radius (tampoco en hover). La excepción de TAMAÑO (22px en vez de 36-44px) sigue; el área táctil sigue siendo 22px. La X nativa del navegador en los inputs `type="search"` se reestiliza igual (× verde sin círculo); donde ya hay botón propio de limpiar, la nativa se oculta para no duplicarla.

### Auditoría de modales (58 en total)

#### Tienda (14 modales) — X quitada en 3

| Modal | Archivo:línea | ¿Cancelar/Cerrar? | ¿Tenía X? | ¿Cierra fuera? | Decisión |
|---|---|---|---|---|---|
| Confirmar del carrito ("¿Eliminar producto?") — estático | `Views/Carrito/partials/carrito_sidebar.php:122-123` | Sí, "Cancelar" | Sí (`btn-close-universal`, id `cartConfirmCloseX`) | Sí (overlay + Escape) | **X quitada** |
| Confirmar del carrito — construido por JS | `Scripts/carrito.js:41-68` | Sí, "Cancelar" | Sí (misma X, creada en caliente) | Sí (overlay + Escape) | **X quitada** + lógica actualizada |
| Alertas (`#alertModal`) | `Views/Home/home_usuario.php:770-772` | Sí, equivalente: "Entendido" (solo cierra) | Sí | No | **X quitada** |
| Ayuda y políticas (`#modalAyudaDinamico`, JS) | `Views/Home/home_usuario.php:1368-1377` | Sí, equivalente: "Entendido" (solo cierra) | Sí | Sí (overlay) | **X quitada** |
| Configuración de cookies | `Views/Home/home_usuario.php:801-807` | No (pie: solo "Guardar preferencias") | Sí | No | **X conservada** (sin ella no habría forma de cerrar sin guardar) |
| Confirmar pedido | `Views/Checkout/checkout.php:771-779` | No (pie: solo "Sí, hacer pedido") | Sí (`co-modal-close`) | Sí (overlay, `checkout.js:61-63`) | **X conservada** |
| Mis direcciones | `Views/Checkout/checkout.php:797-805` | No (pie: solo "+ Nueva dirección") | Sí | Sí | **X conservada** |
| Nueva dirección | `Views/Checkout/checkout.php:845-853` | No (pie: solo "Guardar dirección") | Sí | Sí | **X conservada** |
| Nueva dirección (Mi cuenta) | `Views/Cuenta/mi_cuenta.php:1054-1072` | No (pie: solo "Guardar dirección") | Sí | Sí (overlay + Escape, `cuenta.js:314-342`) | **X conservada** |
| Detalle del pedido (Mi cuenta) | `Views/Cuenta/mi_cuenta.php:1273-1291` | No (sin botones de pie) | Sí | Sí (overlay + Escape) | **X conservada** |
| ¿Eliminar dirección? (Mi cuenta) | `Views/Cuenta/mi_cuenta.php:1312-1317` | No (pie: solo "Eliminar") | Sí | Sí (overlay + Escape) | **X conservada** |
| Detalle de producto | `Views/Home/categoria_productos.php:613-616` | No (pie: cantidad + "Agregar") | Sí (X en SVG, `product-detail-close`) | Sí (overlay, `categoria_productos.js:27-30`) | **X conservada** |
| Login (`#authModal`) | `Views/Login/auth_modal.php:30` | No | Sí (`btn-close-cart` + `x-glyph`) | Sí (overlay) | **X conservada** — solo auditado, no tocado |
| Recuperar / PIN / Nueva contraseña | `Views/Login/recuperarPassword.php:33`, `verificarPin.php:40`, `nuevaPassword.php:33` | No (son páginas, no modales; la X es enlace a `index.php`) | Sí | N/A | **X conservada** — solo auditado, no tocado |

**Sin modales en:** `Views/Home/detalle_producto.php`, `Views/Home/terminos_condiciones.php`, `Views/Pedido/pedido_confirmado.php`, `Views/Cuenta/detalle_pedido.php`, `Views/Cuenta/partials/pedidos.php`.
**Drawers (cajones, no modales con Cancelar) — X conservada:** carrito (`carrito_sidebar.php:20-24`, cierra también con overlay y "Seguir comprando"), notificaciones (`notificaciones_drawer.php:19`, cierra con overlay), filtros móvil (`categoria_productos.php:546`, X en SVG; pie "Limpiar Filtro"/"Aplicar"), sidebar móvil (`mobile_sidebar.php:81`, `.sidebar-close`). Los toasts tampoco son modales: sus X quedan (`carrito.js:761`, `checkout.js:1229`).

#### Admin / POS / Cajero (44 modales) — X quitada en 0: ninguno tiene botón Cancelar

La regla antigua de AGENTS.md ya había eliminado los botones Cancelar de todos los modales que tenían X, así que en esta área no existe ningún caso que cumpla la condición de la regla nueva. Quitar una X aquí dejaría modales sin forma visible de cerrarse. **Archivos modificados en esta área: 0.**

| Grupo / Modal | Archivo:línea | ¿Cancelar? | ¿X? | ¿Fuera? | Decisión |
|---|---|---|---|---|---|
| Ventas: Detalle del Pedido (`vaModalOverlay`) | `ventas_admin.php:323`, X:329 (SVG) | No (pie inyectado por JS: solo texto informativo) | Sí | Sí | X conservada |
| Ventas: Confirmación cambio de estado (`vaConfirmModalOverlay`) | `ventas_admin.php:342`, X:344 | No (solo "Sí, Guardar Cambio") | Sí | Sí | X conservada |
| Ventas: Ticket / Comprobante (`modalTicketVentaAdmin`) | `ventas_admin.php:361`, X:368 (SVG) | No (pie: Imprimir / Descargar PDF) | Sí | No (solo X y Esc) | X conservada |
| Verificación de pagos: Confirmación reutilizable (`verifConfirmModal`) | `verificacion_pagos.php:87`, X:89 | No (solo "Sí, Confirmar") | Sí | No | X conservada (la X es el único cierre visible) |
| Verificación de pagos: Zoom voucher (`modalZoom`) | `verificacion_pagos.php:169`, X:171 | No | Sí | Sí | X conservada |
| Verificación de pagos: Rechazo (`modalRechazo`) | `verificacion_pagos.php:177`, X:181 | No (solo "Rechazar Pago") | Sí | No | X conservada |
| Proveedores: Nuevo/Editar Proveedor (`modalProveedor`) | `proveedores_admin.php:205`, X:209 | No (solo "Guardar Proveedor") | Sí | No | X conservada |
| Proveedores: Registrar Compra (`modalCompra`) | `proveedores_admin.php:250`, X:254 | No (solo "Procesar & Registrar Entrada") | Sí | No | X conservada |
| Proveedores: Confirmación de estado (`modalConfirmacion`) | `proveedores_admin.php:443`, X:445 | No (solo "Inactivar") | Sí | Sí | X conservada |
| Kardex: Ajuste de stock (`modalAjuste`) | `kardex_admin.php:265`, X:269 | No (solo "Guardar Movimiento") | Sí | No | X conservada |
| Delivery: Confirmación (`delivConfirmModal`) | `delivery_admin.php:123`, X:125 | No (solo "Sí, Confirmar") | Sí | No | X conservada |
| Delivery: Asignar repartidor (`modalAsignar`) | `delivery_admin.php:236`, X:240 | No (solo "Guardar Asignación") | Sí | No | X conservada |
| Delivery: Actualizar estado (`modalEstado`) | `delivery_admin.php:265`, X:269 | No (solo "Guardar Estado") | Sí | No | X conservada (el campo "Detalle de cancelación" es un motivo de cancelación del envío, no un botón Cancelar) |
| Delivery: Comprobante (`modalDetalleDeliv`) | `delivery_admin.php:306`, X:313 | No (pie: Imprimir / Descargar PDF) | Sí | Sí | X conservada |
| Compras: Registrar Compra (`modalCompra`) | `compras_admin.php:226`, X:230 | No (solo "Registrar Compra en Kardex") | Sí | No | X conservada |
| Categorías: Subcategoría (`modalCategoriaAdmin`) | `categorias_admin.php:208`, X:212 (SVG) | No (solo "Guardar Subcategoría") | Sí | Sí | X conservada |
| Categorías: Confirmar estado (`modalConfirmarEstadoCategoria`) | `categorias_admin.php:267`, X:269 | No (solo "Confirmar") | Sí | Sí | X conservada |
| Carrusel: Confirmación (`carruselConfirmModal`) | `carrusel_admin.php:169`, X:171 | No (solo "Sí, Confirmar") | Sí | No | X conservada |
| Carrusel: Editar banner (`modalEditarBanner`) | `carrusel_admin.php:188`, X:192 | No (pie: Eliminar + Guardar) | Sí | No | X conservada |
| Logística: Cambiar estado (`clStateModal`) | `bandeja_logistica.php:184`, X:187 | No (solo "Guardar cambio") | Sí | Sí | X conservada |
| Logística: Comprobante (`clDetailModal`) | `bandeja_logistica.php:199`, X:208 | No (pie: Imprimir / Descargar PDF) | Sí | Sí | X conservada |
| Dashboard caja: Vista previa ticket (`modalTicketPreview`) | `dashboard_caja.php:247`, X:251 | No (pie: Imprimir ticket) | Sí | Sí | X conservada |
| Historial: Vista previa ticket (`modalTicketPreview`) | `historial.php:181`, X:185 | No (pie: Imprimir ticket) | Sí | Sí | X conservada |
| POS: Aviso de validación (`posValidationModal`) | `caja_punto_venta.php:220`, X:222 | No (sin pie; es un aviso) | Sí | No | X conservada (único cierre) |
| POS: Datos del cliente (`posClientModal`) | `caja_punto_venta.php:229`, X:231 | No (solo "Guardar cliente") | Sí | No | X conservada |
| POS: Confirmación de cobro (`posConfirmModal`) | `caja_punto_venta.php:257`, X:259 | No (solo "Confirmar") | Sí | No | X conservada |
| POS: Emparejar escáner QR (`modalLockQR`) | `caja_punto_venta.php:281`, X:283 | No ("Entrar a Caja" es una acción, no un cierre) | Sí | No | X conservada |
| POS: Cobro con Yape (`modalYapePlinPOS`) | `caja_punto_venta.php:330`, X:336 | No (solo "Continuar con el cobro") | Sí | No | X conservada |
| POS: Ticket de venta (`modalTicketVenta`) | `caja_punto_venta.php:360`, X:365 | No (pie: Imprimir / PDF + "Nueva Venta", que cierra E inicia una venta nueva, no es solo cierre) | Sí | No | X conservada |
| POS: Error de conexión escáner | `caja_punto_venta.php:321` | — (sin X; botón "Aceptar") | No | — | N/A |
| Panel de caja: Confirmar operación (`cashConfirmModal`) | `panel_caja.php:164`, X:166 | No (solo "Confirmar") | Sí | Sí | X conservada |
| Inventario: Reponer stock (`modalReposicion`) | `inventario.php:367`, X:371 (SVG) | No (solo "Guardar Reposición") | Sí | Sí | X conservada |
| Inventario: Nuevo producto (`modalNuevoProducto`) | `inventario.php:447`, X:450 | No (solo "Guardar Producto") | Sí | Sí | X conservada |
| Inventario: Editar producto (`modalEditarProducto`) | `inventario.php:622`, X:625 | No (solo "Guardar Cambios") | Sí | Sí | X conservada |
| Inventario: ¿Eliminar producto? (`modalConfirmarEliminarProd`) | `inventario.php:800`, X:803 | No (solo "Sí, Eliminar") | Sí | No | X conservada — mismo patrón que la captura image-43, pero aquí NO hay Cancelar, así que la X debe quedarse |
| Inventario: Confirmar estado (`modalConfirmarEstadoProd`) | `inventario.php:814`, X:817 | No (solo "Confirmar") | Sí | Sí | X conservada |
| Usuarios: Crear/Editar usuario (`modalUsuario`) | `usuarios_admin.php:260`, X:269 (SVG) | No (solo "Guardar Administrador") | Sí | Sí | X conservada (la flecha "Volver" está oculta por defecto y navega a detalles, no es Cancelar) |
| Usuarios: Confirmar estado (`modalConfirmarEstadoUser`) | `usuarios_admin.php:340`, X:342 | No (solo "Proceder") | Sí | Sí | X conservada |
| Usuarios: Eliminar usuario (`modalConfirmarEliminarUser`) | `usuarios_admin.php:355`, X:357 | No (solo "Sí, eliminar") | Sí | Sí | X conservada |
| Usuarios: Ficha de usuario (`modalDetallesUsuario`) | `usuarios_admin.php:377`, X:379 (SVG) | No (ver nota abajo) | Sí | Sí | X conservada |
| Repartidor: Confirmar acción (`deliveryConfirmModal`) | `panel.php:507`, X:509 | No (solo "Confirmar") | Sí | Sí | X conservada |
| Repartidor: Entrega no realizada (`deliveryFailedModal`) | `panel.php:517`, X:519 | No (solo "Confirmar") | Sí | Sí | X conservada |
| Repartidor: Editar incidencia (`deliveryIncidentModal`) | `panel.php:533`, X:535 | No (solo "Guardar cambios") | Sí | Sí | X conservada |
| Escáner: Lector de código de barras (`universalCameraScannerModal`) | `scanner-camara.js:570-585`, X:585 | No (botones: Bluetooth/USB, abrir en celular, Desconectar lector; ninguno es cierre) | Sí | Sí (y Esc) | X conservada; no se tocó nada más del escáner |

**Sin modales en esta área (verificado por grep):** `Views/Admin/caja_admin.php`, `configuracion_admin.php`, `dashboard_ganancias.php`, `reportes_admin.php`, `Views/Cajero/escaner_movil.php`, `logistica.php`, `productos.php`, `Views/Usuarios/mi_perfil_admin.php`, `Views/Staff/mi_perfil_staff.php`, `Views/Usuarios/partials/perfil_contenido.php` (su botón "Cancelar" de la línea 279 es del formulario de cambio de contraseña, no de un modal). `Views/Staff/partials/staff_sidebar.php:52` tiene una X, pero es el cierre del sidebar (drawer), no un modal: fuera de alcance, se conserva.
**Modales construidos por JS (área Admin/POS):** auditados `Scripts/Admin/*.js`, `Scripts/Vistas/Admin/*`, `Scripts/Vistas/Cajero/caja_punto_venta.js`, `Scripts/Vistas/Inventario/inventario.js`, `Scripts/users-admin.js`, `Scripts/logistica-cajero.js`, `Scripts/admin-spa.js`, `Scripts/normalizador-modales.js` y `Scripts/Vistas/Repartidor/panel.js`: ninguno construye un modal con X + Cancelar. Los JS solo rellenan pies sin botón de cierre; `normalizador-modales.js` solo añade la clase `btn-close-universal` a botones de cierre ya existentes.

### Auditoría de barras de búsqueda (con botón de limpiar)

#### Con botón de limpiar propio — corregidas (3 reglas CSS, círculo quitado en reposo y hover)

| Barra | Dónde | Regla CSS | Círculo antes | Qué se hizo |
|---|---|---|---|---|
| Tienda (header) | `Views/Home/partials/header_principal.php:95` (`#searchClear`) | `.search-clear`, `Styles/styles-home.css:299` | Sí (verde `#f0fdf4` + borde verde; en la captura del usuario se ve gris por caché vieja, CSS anterior a la Ronda 5) | Quitado (reposo y hover); `line-height` 18px → 22px (ya no hay borde que restar; el glifo queda centrado exacto en la caja de 22px) |
| Kardex, búsqueda en vivo | `Views/Admin/kardex_admin.php:156` (`#kardexClearSearch`) | `.kardex-clear-search`, `Styles/Vistas/Admin/kardex_admin.css:211` | Sí (verde) | Quitado (reposo y hover); `line-height` 18px → 22px |
| Kardex, quitar producto | `Views/Admin/kardex_admin.php:285` (`#btnClearSelectedProd`) | `.kardex-prod-clear`, `Styles/Vistas/Admin/kardex_admin.css:965` | Sí (verde) | Quitado (reposo y hover); `line-height` 18px → 22px |

#### Con botón de limpiar — corregidas por el coordinador (2 casos)

| Barra | Dónde | Estado |
|---|---|---|
| POS, búsqueda manual (`#posSearchClear`) | `Views/Cajero/caja_punto_venta.php:90-92` | Ya NO tenía círculo (`background: none; border: none;` inline), pero la × era **gris `#94a3b8`** (icono `fa-xmark`), no verde. Corregido por el coordinador: color inline `#94a3b8` → `#15803d` (mismo valor, sin estilo inline nuevo). |
| Botones nativos del navegador en los `type="search"` (Logística `#clSearch`, Catálogo cajero `#cashierProductSearch`, Repartidor ×3, Kardex-producto `#buscarProductoAjuste`) | — | Chrome/Edge/Safari muestran la X nativa en círculo gris; ningún CSS del proyecto la tocaba (grep de `search-cancel` = 0). Decisión del coordinador (la regla del usuario es "en todas"): **reestilizada** a × verde sin círculo vía `::-webkit-search-cancel-button` (SVG verde 16px en caja de 22px) en `Styles/Vistas/Cajero/logistica.css:404`, `Styles/Vistas/Cajero/catalogo_productos.css:266` y `Styles/Vistas/Repartidor/panel.css:199`; **oculta** en Kardex-producto (`Styles/Vistas/Admin/kardex_admin.css:1147`) porque ahí ya existe el botón propio corregido y si no saldrían dos X. En Firefox no hay botón nativo, así que estas reglas no afectan nada. |

#### Barras SIN botón de limpiar — nada que quitar (verificado)

Historial cajero (`Views/Cajero/historial.php:59`, `#filtroTexto`), Usuarios (`Views/Usuarios/usuarios_admin.php:141`, `#searchUser`), Inventario (`Views/Inventario/inventario.php:186`, `#searchInventario` — el botón hermano es el escáner, no limpiar), Verificación de pagos (`Views/Admin/verificacion_pagos.php:139`), Proveedores (`Views/Admin/proveedores_admin.php:134` y `:176`), Delivery (`Views/Admin/delivery_admin.php:202`), Compras (`Views/Admin/compras_admin.php:126`), Ventas (`Views/Admin/ventas_admin.php:166`, `#vaSearch`), Carrusel — buscar destino (`Views/Admin/carrusel_admin.php:237`, `#modalDestSearch`), Mis pedidos (`Views/Cuenta/mi_cuenta.php:359` y `Views/Cuenta/partials/pedidos.php:238`, `#busquedaPedidos`). Todas son `type="text"` sin X. No se encontró ningún botón de limpiar creado por JS (en `Scripts/app.js:35-74` y `Scripts/Admin/kardex_admin.js:34` solo se muestra/oculta con `display` los botones del markup).

#### Botones "Limpiar" de texto — fuera de alcance (no son X de buscador)

`.kardex-btn-clear-date`, `.cl-clear-button`, `.pos-pay-clear`, `.delivery-history-clear`. Son botones rectangulares con texto "Limpiar", no glifos × dentro de un buscador. No se tocaron.

### Qué se corrigió (archivo:línea)

**Modales (área Tienda):**
- `Views/Carrito/partials/carrito_sidebar.php:123` — eliminada la X (`#cartConfirmCloseX`) del diálogo estático "¿Eliminar producto?"; queda comentario QA-82. El diálogo sigue cerrándose con "Cancelar", clic fuera y Escape.
- `Scripts/carrito.js` — eliminada la X del modal construido en caliente (`:50`) y actualizada la lógica, porque antes **exigía** la X: `:34-36` eliminada la variable `confirmCloseX`; `:66` eliminada su reasignación tras crear el modal; `:68` `crearModalConfirmacionCarrito()` ya no exige la X para devolver éxito; `:72` `solicitarConfirmacionCarrito()` ya no exige la X para usar el modal existente; eliminados los `onclick` de la X; `:113-114` el foco inicial, que antes iba a la X, ahora va a **Cancelar** (opción segura por defecto). Sin este ajuste, quitar solo el botón habría roto la eliminación: antes devolvía `false` si no existía la X y ninguna eliminación se habría podido confirmar.
- `Views/Home/home_usuario.php:772` — eliminada la X de `#alertModal`; cierra con "Entendido".
- `Views/Home/home_usuario.php:1373` — eliminada la X de `#modalAyudaDinamico`; cierra con "Entendido" y clic fuera. La cabecera queda solo con el título.
- No se tocó ningún CSS de modales: ninguna regla era exclusiva de una X quitada (`#cartConfirmCloseX` no tenía regla propia; `.btn-close-universal` es compartida y sigue en uso por las X que quedan).
- **La X de la captura (image-43) era `&times;` directo dentro del botón, sin el `<span class="x-glyph">` del login:** el "+" verde que se ve es ese mismo `×`: la regla unificada hace `rotate(90deg)` al botón entero en hover, así que durante la transición de 0,2 s el `×` pasa por 45° y se ve como un `+`. Al quitarse la X de este diálogo, ese efecto desaparece con ella.

**Barras de búsqueda:**
- `Styles/styles-home.css:295-329` (`.search-clear`) y `Styles/Vistas/Admin/kardex_admin.css:208-240` (`.kardex-clear-search`), `:962-992` (`.kardex-prod-clear`) — `background: transparent; border: none;` sin `border-radius`, también en hover (el giro 90° se queda: sin círculo, solo gira el glifo); `line-height` 18px → 22px; comentarios QA-82 en cada regla.
- `Views/Cajero/caja_punto_venta.php:90` — `#posSearchClear`: color `#94a3b8` → `#15803d` (coordinador).
- `Styles/Vistas/Cajero/logistica.css:404`, `Styles/Vistas/Cajero/catalogo_productos.css:266`, `Styles/Vistas/Repartidor/panel.css:199` — X nativa reestilizada a × verde sin círculo (coordinador); `Styles/Vistas/Admin/kardex_admin.css:1147` — X nativa oculta en `#buscarProductoAjuste` (coordinador).
- `Views/Admin/carrusel_admin.php:246` — comentario desactualizado corregido: "Guardar, Cancelar o Eliminar" → "Guardar o Eliminar" (coordinador; no había Cancelar que quitar).

**Documentación y versión:**
- `AGENTS.md` — regla de modales actualizada con la nueva (Ronda 9, QA-82, reemplaza la anterior) y nota de la X de buscadores actualizada (sin círculo; tamaño 22px sigue).
- `VERSION.txt` → v9 (Rondas 1-9) con entrada de historial v9 y puntos 8-9 en la lista de comprobación.
- `?v=8` → `?v=9` en `Views/Home/home_usuario.php`, `Views/Home/detalle_producto.php`, `Views/Home/terminos_condiciones.php` (todos sus enlaces), `Scripts/carrito.js?v=9` en las 4 páginas que lo cargan (`categoria_productos.php:671`, `home_usuario.php:864`, `detalle_producto.php:341`, `terminos_condiciones.php:118` — se cargaba SIN versión), `Styles/Vistas/Cajero/logistica.css?v=9` en `Views/Cajero/logistica.php:16`, `Styles/Vistas/Repartidor/panel.css?v=9` en `Views/Repartidor/panel.php:126`. `kardex_admin.css` y `catalogo_productos.css` se auto-invalidan por `filemtime`, no necesitan versión.

### Verificación hecha (en esta VM, sin PHP ni navegador)

- `grep "!important"` en Styles/Scripts/Views/Controllers/Core/Config = **0**; `confirm()`/`alert()` nativos = **0**; `node --check Scripts/carrito.js` y `Scripts/checkout.js` OK (checkout.js no se tocó); llaves CSS balanceadas en las 6 hojas tocadas (styles-home.css 618/618, kardex_admin.css 166/166, logistica.css 146/146, catalogo_productos.css 94/94, panel.css 314/314, más global.css 145/145 y las de login ya verificadas en R8); 0 referencias a `cartConfirmCloseX` salvo el propio comentario QA-82; X del login intacta (`auth_modal.php:30`, con `x-glyph`); ZIP íntegro (ver abajo).

### Pendiente tras la Ronda 9 (para el PC del usuario / decisiones)

- `php -l` de cada PHP tocado en Ronda 9 (no hay PHP en esta VM): `Views/Carrito/partials/carrito_sidebar.php`, `Views/Home/home_usuario.php`, `Views/Cajero/caja_punto_venta.php`, `Views/Cajero/logistica.php`, `Views/Repartidor/panel.php`, `Views/Admin/carrusel_admin.php`.
- **Verificación visual en localhost** (carpeta NUEVA, p. ej. `la-caserita-corregido-v9`, con los archivos corregidos + Ctrl+F5): abrir el modal "¿Eliminar producto?" del carrito (y vaciar carrito, alertas y Ayuda/Políticas): **sin X** arriba a la derecha; "Cancelar"/"Entendido" cierran; la X del login y las de los modales sin Cancelar siguen ahí. En la barra de búsqueda de la tienda (y Kardex, POS, Logística, Catálogo, Repartidor): al escribir, solo la **× verde sin círculo**; al pasar el ratón gira 90° sin que aparezca fondo. Comprobar `VERSION.txt` = v9 y "Ver código fuente" → `v9`. Si algo siguiera como antes, cerrar la pestaña vieja y abrir una nueva (caché anterior a v9).
- **Decisión del usuario — flecha "Volver" en ficha de usuario (`usuarios_admin.php:377`, `modalDetallesUsuario`):** además de la X tiene una flecha "Volver" (`btn-modal-back`, línea 374) que ejecuta `cerrarModalDetalles()`, igual que la X. Se trató como navegación, no como botón Cancelar/Cerrar, y la X se conservó. Si el usuario considera que esa flecha ya es el cierre, la X de este modal sí se puede quitar — que lo confirme.
- **Referencias muertas (no tocadas, fuera de QA-82):** `Scripts/Admin/ventas_admin.js:203,484` busca `vaBtnConfirmarCancelar`, un botón Cancelar que no existe en el markup (la búsqueda está protegida con `if`, no rompe nada); resto de un Cancelar eliminado en rondas anteriores. `Scripts/checkout.js:807, 809, 834, 836, 858, 860, 863` abre/cierra `modalPagoTarjeta`, `modalPagoYape` y `modalPagoEfectivo`, pero ninguno de los tres existe en el markup de `checkout.php` (solo existen `modalConfirmarPedido`, `modalDireccionesCheckout` y `modalNuevaDireccionCheckout`); `abrirModal()` no hace nada si el id no existe, así que los botones "Editar →" de tarjeta/Yape/efectivo hoy no abren nada. Conviene revisarlo aparte.
- Sigue pendiente de rondas anteriores: confirmar el 500 de Proveedores con el `error.log` o el toast (prueba discriminadora: abrir Compras); corregir el id 19 y el backfill de SKU con el SQL de QA-65 (con backup previo); QA-17 backend (Checkout Pro no consume el token), QA-20 resto (configuracionModel + rotar SMTP), QA-38 (8 bloques JS inline), QA-07/QA-33 (borrar 7 archivos de Drive, rotar credenciales, `git ls-files`), voucher input en checkout, `verificacion_pagos` sin enlace en el sidebar, cajero "Cantidad/Agregar" solo lectura (venta en Caja POS, área DeepSeek), `logo_url` de los emails (casita blanca); decisiones pendientes de QA-81 (redimensionar imágenes, deduplicar 4 PNG idénticos, WebP, FULLTEXT POS, filtro de fecha en dashboard).

## Ronda 10 (2026-11-07) — El normalizador ya no borra botones "Cancelar" — HECHO (QA-83)

**Origen:** revisión del ZIP v9 tras la entrega (2026-11-07): el modal de confirmación del carrito quedó bien, pero `Scripts/normalizador-modales.js` seguía borrando en silencio cualquier botón que dijera exactamente "Cancelar" dentro de los modales del admin. Es la regla vieja, justo la contraria a la nueva de la Ronda 9 (QA-82): en un modal con Cancelar, la X sobra y el cierre ES el Cancelar; el script hacía lo inverso (si el modal tenía X, borraba el Cancelar). Nada modificado en Drive; ninguna BD tocada.

### Qué se corrigió (archivo:línea)

- `Scripts/normalizador-modales.js` — eliminado el bloque de `normalizar()` que recorría los `button`, buscaba el texto exacto "cancelar" y hacía `boton.remove()` cuando el modal contenía un botón de cierre; eliminada también la constante `selectorDialogo`, que solo se usaba en ese bloque. La función ahora solo hace lo que debe: añadir la clase `btn-close-universal` a las X existentes. Comentario QA-83 en el código (qué toma / qué devuelve / por qué se quitó el bloque). No se tocó el resto del script ni las 5 páginas que lo cargan (`Views/Admin/partials/admin_sidebar.php`, `Views/Staff/partials/staff_sidebar.php`, `Views/Home/home_usuario.php`, `Views/Cuenta/mi_cuenta.php`, `Views/Checkout/checkout.php`).
- Corrección a una frase de la Ronda 9: en la auditoría de JS se escribió que `normalizador-modales.js` "solo añade la clase `btn-close-universal`"; era impreciso, porque también borraba los Cancelar. Con QA-83 esa frase ya es cierta.
- `AGENTS.md` — nota de la Ronda 10 junto a la regla de modales: el normalizador ya no borra Cancelar.
- `VERSION.txt` → v10 (Rondas 1-10) con entrada de historial v10 y punto 10 en la lista de comprobación.

### Verificación hecha (en esta VM, sin PHP ni navegador)

- `node --check Scripts/normalizador-modales.js` OK; `grep` de `boton.remove` / `selectorDialogo` en ese archivo = 0; `grep "!important"` en Styles/Scripts/Views/Controllers/Core/Config = **0** (sin cambios).
- Sin cambio de comportamiento hoy: verificado por grep que ningún botón "Cancelar" del v9 cae en el caso que borraba el script — en `Views/Admin/` y `Views/Staff/` no hay ningún botón Cancelar en modales (los 44 modales de Admin/POS/Cajero no tienen Cancelar, como auditó la Ronda 9); los Cancelar que existen están en el carrito (modal ya sin X), Mi cuenta (formulario de contraseña, no modal) y JS que construye modales sin X de cierre en ese selector. Por eso nada cambia en pantalla: QA-83 solo quita la trampa para que un futuro Cancelar de admin no desaparezca en silencio.
- No hay PHP tocado en esta ronda, así que no hay `php -l` pendiente por QA-83. ZIP íntegro (ver abajo).

### Pendiente tras la Ronda 10 (para el PC del usuario / decisiones)

- **Verificación visual en localhost** (carpeta NUEVA, p. ej. `la-caserita-corregido-v10`, con los archivos corregidos + Ctrl+F5): nada tiene que verse distinto respecto al v9 — es una corrección preventiva. Comprobar `VERSION.txt` = v10. Ojo con la caché: `home_usuario.php`, `mi_cuenta.php` y `checkout.php` cargan este script con `?v=filemtime(...)`, así que se invalida solo al cambiar el archivo; los sidebars del admin (`admin_sidebar.php`, `staff_sidebar.php`) lo cargan SIN versión, así que en el admin hace falta Ctrl+F5 (o pestaña nueva) para que llegue el archivo corregido.
- Sigue pendiente de rondas anteriores: confirmar el 500 de Proveedores con el `error.log` o el toast; corregir el id 19 y el backfill de SKU con el SQL de QA-65 (con backup previo); QA-17 backend, QA-20 resto, QA-38, QA-07/QA-33, voucher input en checkout, `verificacion_pagos` sin enlace en el sidebar, cajero "Cantidad/Agregar" solo lectura, `logo_url` de los emails; decisiones pendientes de QA-81 y de la flecha "Volver" en ficha de usuario (`usuarios_admin.php:377`).

## Ronda 11 (2026-11-07) — Notificaciones, buscador, imágenes y favicon — HECHO (QA-84–QA-90)

**Origen:** el usuario probó la tienda en localhost (6 capturas: carrito, búsqueda, categoría, inicio, login) y reportó 7 puntos. Nada modificado en Drive; ninguna BD tocada.

### QA-84 — La notificación ya no tapa el carrito

**Causa:** la pila de toasts tenía z-index 999999 (`Scripts/carrito.js`, estilo inline del contenedor, y `Styles/styles-home.css:4337`), por encima del cajón del carrito (100025), su overlay (100020) y el modal de confirmación (100040). Por eso el "¡Agregado al carrito!" y el "Producto eliminado" salían ENCIMA del carrito abierto.

**Corrección:** z-index de la pila de toasts a **100010** en los dos sitios (JS inline y CSS). Con el carrito abierto la notificación queda debajo (overlay 100020, cajón 100025, confirm 100040) y no se ve; con el carrito cerrado se ve normal por encima de la página. No subir el z-index del toast por encima del carrito.

### QA-85 — Sin aviso al pulsar + / − dentro del carrito

**Causa:** `actualizarCantidad()` (carrito.js) mostraba siempre el toast "¡Cantidad actualizada!" al confirmar el cambio, también cuando el cambio venía de los botones +/− del propio cajón.

**Corrección:** `actualizarCantidad()` tiene ahora el parámetro `silenciarToast` (7.º, opcional, por defecto false); los dos manejadores del cajón (`.cart-plus` y `.cart-minus`) lo pasan en true. La cantidad ya se ve cambiar en vivo en la grilla, así que el aviso sobraba. El aviso de "Producto eliminado" (cantidad 0) y el de error se mantienen siempre. Documentado en el código (qué toma / qué devuelve).

### QA-86 — La página de fondo ya no se mueve con el carrito abierto

**Causa (doble):** (1) `Views/Home/categoria_productos.php` cargaba los CSS SIN `?v=`, así que el navegador podía servir un `styles-carrito.css` viejo sin la regla `body.cart-open { overflow: hidden; }`. (2) El bloqueo solo se aplicaba a `<body>`.

**Corrección:** `abrirCarrito()` / `cerrarCarrito()` (carrito.js, y la ruta de reserva de `Scripts/app.js:573`) añaden/quitan la clase `cart-open` también en `<html>`; `Styles/styles-carrito.css` tiene ahora `html.cart-open, html.cart-open body { overflow: hidden; }`. El cajón sigue desplazando su propia lista (`.cart-items` con overflow-y:auto). Además, todos los CSS/JS de `Views/` llevan ahora `?v=11` (ver QA-89).

### QA-87 — Una sola barra de búsqueda, la de la captura imagen-47

**Causa:** la barra del encabezado es la misma en todas las páginas (`Views/Home/partials/header_principal.php`), pero en categoría se veía OTRA: la página cargaba `styles-home.css` sin versión y el navegador servía el CSS viejo, con la X de limpiar antigua (disco gris). En inicio (`?v=9`) se veía la X nueva sin círculo de la Ronda 9. El usuario pidió que la barra de la captura imagen-47 (con su X) sea la de todas.

**Corrección:** `.search-clear` (`Styles/styles-home.css`) vuelve a ser la X con **disco gris** (#e2e8f0, glifo × #64748b, 22px, gira 90° en hover con fondo #cbd5e1), como en la captura. Es un cambio pedido por el usuario que reemplaza, SOLO para este botón del buscador del encabezado, la regla de la Ronda 9 (QA-82) de X sin círculo; las demás X de limpiar búsqueda (Kardex, POS) siguen sin círculo. `AGENTS.md` actualizado con la excepción.

### QA-88 — Productos desde la BD, una sola imagen de reserva

**Causa (doble):** (1) El fallback de imagen era distinto según la página: home y detalle usaban `Images/logo_backup.png` (casita negra, visible sobre blanco), pero categoría, checkout, cuenta, pedido y la búsqueda usaban `Imagenes/producto-placeholder.png`, que es una copia byte a byte de `Images/logo.png` (casita BLANCA, invisible sobre blanco). El mismo producto con la imagen rota se veía distinto en cada página. (2) En el inicio quedaban 32 URLs estáticas de Unsplash como respaldo de las fichas de categoría (`$subcategoriasSmallList`, `$defaultMomentoImgs` y el mapa por subcategoría), en vez de la BD.

**Corrección:** el ÚNICO fallback de imagen de producto es `Images/logo_backup.png` en todas partes (home, categoría, detalle, búsqueda, checkout, cuenta, pedido; 11 referencias unificadas en 6 archivos). Las 32 URLs estáticas de Unsplash del inicio se reemplazaron por `Images/logo_backup.png`: la imagen la pone la BD cuando existe (el código ya prefería la imagen de la BD en las fichas); si no hay, sale el mismo fallback. Las tarjetas de producto ya usaban la BD (`$producto['imagen']` en "Ofertas del Día", "Populares por Categoría", categoría y detalle); no había datos estáticos de producto, solo estos respaldos.

**Dato (no es código):** la foto del Limón Sutil Premium 1kg (PROD-0006) en la BD es una URL de Unsplash que hoy devuelve 404 (verificado con curl): por eso se ve el icono de reserva. Hay que subirle una foto real en el admin (o corregir la URL en la BD); con el código de esta ronda, cuando la foto exista se verá igual en todas las páginas.

### QA-89 — La X del login ya gira en todas las páginas

**Causa:** la misma que QA-87: `Views/Home/categoria_productos.php` cargaba `Styles/global.css` SIN `?v=`, así que el navegador servía un global.css viejo sin la regla del giro del glifo × (Ronda 8, QA-80, `Styles/global.css:1229-1236`). En inicio y en detalle (con `?v=9`) la X sí giraba. El modal de login es el mismo en todas partes (un solo include en `header_principal.php:192`).

**Corrección:** sin cambio de CSS (la regla ya existía): **todos** los CSS de `Views/` llevan ahora `?v=11` (123 enlaces; 0 sin versión, 0 con otra versión), y `Scripts/carrito.js` y `Scripts/app.js` también (`?v=11`). Así todas las páginas cargan el CSS actual y el login es el mismo que en inicio, incluida la rotación de la X.

### QA-90 — Favicon = Images/logo_backup.png, sin favicon.ico

**Causa:** 73 enlaces `<link rel="icon">` apuntaban a `favicon.ico` (la mayoría `?v=2`) y existía el archivo `favicon.ico` en la raíz; solo categoría y detalle ya usaban `Images/logo_backup.png`.

**Corrección:** todos los enlaces de icono apuntan ahora a `Images/logo_backup.png?v=11` con `type="image/png"`, y el archivo `favicon.ico` de la raíz se eliminó. No volver a crear `favicon.ico` ni a enlazarlo.

### Verificación hecha (en esta VM, sin PHP ni navegador)

- `node --check Scripts/carrito.js` OK; `node --check Scripts/app.js` OK.
- `grep "!important"` en Styles/Scripts/Views/ = **0** (sin cambios).
- Llaves CSS balanceadas: styles-carrito.css 67/67, styles-home.css 618/618.
- Toast: z-index 100010 en carrito.js:747 y styles-home.css:4350; overlay 100020, cajón 100025, confirm 100040 (el toast queda debajo de los tres).
- `silenciarToast` en carrito.js (definición + los dos manejadores del cajón); aviso de "Producto eliminado" y de error intactos.
- `html.cart-open` en styles-carrito.css:23-24 y en carrito.js:124,134.
- `.search-clear` con disco #e2e8f0 y `border-radius: 50%` (styles-home.css:311-313); hover #cbd5e1 con giro 90°.
- Fallbacks: `grep "Imagenes/producto-placeholder.png|Imagenes/sin-imagen.png"` en Views/Scripts = **0**; `grep unsplash` en home_usuario.php = **0**; `grep favicon.ico` en Views/index.php = **0**; CSS sin versión = **0**; CSS con `?v=11` = 123.
- `VERSION.txt` → v11 (Rondas 1-11) con punto 11 de comprobación; `AGENTS.md` con la sección Ronda 11 y la excepción de la X del buscador.
- ZIP íntegro (ver abajo).

### Pendiente tras la Ronda 11 (para el PC del usuario / decisiones)

- `php -l` de cada PHP tocado de fondo en Ronda 11 (no hay PHP en esta VM): `Views/Home/categoria_productos.php`, `Views/Home/home_usuario.php`, `Views/Pedido/pedido_confirmado.php`, `Views/Cuenta/detalle_pedido.php`, `Views/Checkout/checkout.php`. (Los cambios de `?v=11` y de favicon son solo dentro de cadenas entre comillas y no pueden romper la sintaxis.)
- **Verificación visual en localhost** (carpeta NUEVA, p. ej. `la-caserita-corregido-v11`, con los archivos corregidos + Ctrl+F5): agregar un producto y abrir el carrito: la notificación NO debe verse por encima del cajón; quitar un producto con el carrito abierto: tampoco; pulsar +/− dentro del carrito: sin aviso; con el carrito abierto, hacer scroll: el fondo NO se mueve (la lista del carrito sí se desplaza); la barra de búsqueda se ve igual en inicio y en categoría, con la X de disco gris; abrir el login desde una categoría: la X gira 90° al pasar el ratón, igual que en inicio; el icono de la pestaña es la casita negra. Comprobar `VERSION.txt` = v11 y "Ver código fuente" → `v11`. Si algo siguiera como antes, cerrar la pestaña vieja y abrir una nueva (caché anterior a v11).
- **Dato pendiente (usuario):** subir una foto real al Limón Sutil Premium 1kg (PROD-0006) en el admin: su URL de Unsplash en la BD da 404. Lo mismo vale para cualquier otro producto cuya foto de la BD sea un enlace roto: se verá el icono de reserva hasta que tenga foto.
- Sigue pendiente de rondas anteriores: confirmar el 500 de Proveedores con el `error.log` o el toast; corregir el id 19 y el backfill de SKU con el SQL de QA-65 (con backup previo); QA-17 backend, QA-20 resto, QA-38, QA-07/QA-33, voucher input en checkout, `verificacion_pagos` sin enlace en el sidebar, cajero "Cantidad/Agregar" solo lectura, `logo_url` de los emails; decisiones pendientes de QA-81 y de la flecha "Volver" en ficha de usuario (`usuarios_admin.php:377`); los dos ítems aparcados de la Ronda 9 (referencias muertas de `ventas_admin.js` y `checkout.js`).

## Ronda 12 (2026-11-07) — Flechas del carrusel y X de notificación — HECHO (QA-91–QA-92)

**Origen:** el usuario probó la tienda (4 capturas: flechas del carrusel de Ofertas, banner grande y notificación) y reportó 2 puntos: las flechas no funcionan y la X de la notificación debe ser pequeña como en su captura image-54, no la X grande y verde. Nada modificado en Drive; ninguna BD tocada.

### QA-91 — Las flechas del carrusel y del hero no funcionaban

**Causa:** faltaba UNA llave `}` en `Views/Home/home_usuario.php`, en la función `mostrarModalAyuda`: el `else if (tipo === 'delivery') {` nunca se cerraba. Se perdió en la Ronda 5 al quitar la rama 'terminos' de esa función. Sin esa llave, la función no se cerraba y TODO el `<script>` de inicio daba error de sintaxis al cargarse, así que NADA de ese bloque se ejecutaba: ni `moverCarrusel` (flechas de "Ofertas del Día" y de los bloques de categorías), ni las flechas del hero, ni su avance automático cada 5 segundos, ni el sidebar, ni las píldoras de filtro, ni los botones Agregar y +/− de las tarjetas, ni el modal de ayuda, ni el banner de cookies, ni el manejador de Google. El carrusel en sí estaba bien: el contenedor `.populares-productos-row` desplaza con `overflow-x: auto` y `moverCarrusel` usa `scrollBy`; lo que fallaba era que la función ni siquiera existía en la página por el error de sintaxis.

**Corrección:** añadida la llave que cierra el `else if (tipo === 'delivery')` después del contenido del delivery (`home_usuario.php:1364`), con un comentario en español que explica la causa y lo que mataba. Sin cambiar nada más: el resto del código ya estaba bien.

**Verificación hecha (en esta VM, sin PHP ni navegador):** el bloque `<script>` de inicio completo (641 líneas, con las etiquetas PHP sustituidas por valores neutros) pasa `node --check` (antes: `SyntaxError: Unexpected end of input`); los otros 2 bloques inline de la vista también pasan; `Scripts/carrito.js` y `Scripts/app.js` pasan. Además se comprobó `node --check` de TODOS los bloques `<script>` inline de TODAS las vistas: **0 archivos rotos** — el error era solo este. El análisis con el tokenizador de Acorn confirmó que era exactamente UNA llave sin cerrar (`function mostrarModalAyuda`).

### QA-92 — La X de la notificación, pequeña y gris como en la captura image-54

**Causa:** desde la Ronda 5, la X de cierre de las notificaciones llevaba el diseño grande y verde de la X del login (círculo clamp 36-44px, borde 2px #15803d, fondo #f0fdf4, giro 90°), en su propia hoja y además en las reglas unificadas de `Styles/global.css`. En la captura image-54 del usuario la notificación se veía con la × pequeña anterior (CSS viejo en caché en esa página), y el usuario pidió que esa sea la X: pequeña, sin círculo y sin verde.

**Corrección:** las 5 clases de cierre de notificación son ahora una × pequeña y gris (20px, sin círculo, sin borde, sin fondo y sin giro; en hover solo oscurece de #64748b a #0f172a; glifo × en Arial como las demás X):
- `Styles/styles-home.css` — `.caserita-toast-close` (toast de la tienda, el de la captura).
- `Styles/admin-spa.css` — `.toast-close` (toasts del admin).
- `Styles/styles-checkout.css` — `.co-toast-close` (toasts del checkout).
- `Styles/Vistas/Admin/ventas_admin.css` — `.toast-close-top` (toasts de Ventas).
- `Styles/Vistas/Admin/verificacion_pagos.css`, `delivery_admin.css`, `carrusel_admin.css` — `.top-toast-close` (toasts de esos módulos).
- `Styles/global.css` — las 5 clases se quitaron de las 4 reglas unificadas `:is(...)` de la X grande (base, hover y las dos variantes `html body`).

La X del panel de notificaciones (`.btn-close-notif`, el desplegable de la campana) NO cambia: sigue con el diseño del login, porque es el cierre de un panel, no de una notificación. `AGENTS.md` actualizado con la excepción (reemplaza la regla de la Ronda 5 para los toasts).

**Verificación hecha:** `grep "toast-close"` en `Styles/global.css` = **0**; llaves CSS balanceadas en las 8 hojas tocadas (styles-home 618/618, global 145/145, admin-spa 58/58, styles-checkout 268/268, ventas_admin 105/105, verificacion_pagos 56/56, delivery_admin 122/122, carrusel_admin 44/44); `!important` en Styles/ = **0**.

### Anti-caché de la Ronda 12

Como en la Ronda 11, todos los CSS/JS llevan ahora `?v=12` (204 enlaces en Views/ + index.php; 0 con `?v=11`, 0 sin versión). Los CSS de admin que usan `?v=<?= filemtime(...) ?>` se versionan solos y no se tocaron. `VERSION.txt` → v12 (Rondas 1-12) con punto 12 de comprobación.

### Pendiente tras la Ronda 12 (para el PC del usuario / decisiones)

- `php -l` de `Views/Home/home_usuario.php` (único PHP tocado en Ronda 12; no hay PHP en esta VM).
- **Verificación visual en localhost** (carpeta NUEVA, p. ej. `la-caserita-corregido-v12`, con los archivos corregidos + Ctrl+F5): en inicio, pulsar < y > en "Ofertas del Día": las tarjetas se mueven; pulsar < y > en el banner grande: cambia la imagen (y el banner cambia solo cada 5 segundos); la X de la notificación es una × pequeña y gris, sin círculo ni fondo verde. De paso, comprobar lo que también revivió con la llave: los botones "Agregar" y +/− de las tarjetas funcionan, el sidebar abre y cierra, las píldoras de filtro y el banner de cookies aparecen. Comprobar `VERSION.txt` = v12 y "Ver código fuente" → `v12`. Si algo siguiera como antes, cerrar la pestaña vieja y abrir una nueva (caché anterior a v12).
- Sigue pendiente de rondas anteriores: confirmar el 500 de Proveedores con el `error.log` o el toast; corregir el id 19 y el backfill de SKU con el SQL de QA-65 (con backup previo); subir una foto real al Limón Sutil PROD-0006 (su URL de Unsplash en la BD da 404); QA-17 backend, QA-20 resto, QA-38, QA-07/QA-33, voucher input en checkout, `verificacion_pagos` sin enlace en el sidebar, cajero "Cantidad/Agregar" solo lectura, `logo_url` de los emails; decisiones pendientes de QA-81 y de la flecha "Volver" en ficha de usuario (`usuarios_admin.php:377`); los dos ítems aparcados de la Ronda 9 (referencias muertas de `ventas_admin.js` y `checkout.js`).

## Ronda 13 (2026-11-07) — Ofertas, toggle verde, Cerrar sesión y menú activo — HECHO (QA-93–QA-97)

**Origen:** el usuario probó la tienda (3 capturas: carrusel de Ofertas, Mi información y menú móvil) y reportó 5 puntos: las tarjetas de "Ofertas del Día" no se ven como ofertas; un botón no es el verde pedido; "Cerrar sesión" parece activo; el ítem activo no debe ir de verde oscuro (letra verde claro + línea horizontal naranja al costado); "MENÚ PRINCIPAL" e "Inicio" parecen activos. Nada modificado en Drive; ninguna BD tocada.

### QA-93 — "Ofertas del Día" no se veía como ofertas

**Causa:** el carrusel de inicio (`Views/Home/home_usuario.php:227`) mostraba cualquier producto marcado como sugerencia (`es_sugerencia=1`), tenga o no descuento. El Limón Sutil (PROD-0006) es sugerencia pero no tiene `precio_anterior`, así que su tarjeta salía sin la etiqueta de -% ni el precio anterior: no se veía que fuera una oferta. La página de Ofertas (a la que lleva "Ver todos") sí filtra bien: solo `precio_anterior > precio`, ordenado por mayor descuento (`Controllers/controllersCategory.php:78-97`).

**Corrección:** antes del bucle se construye `$ofertasDelDia` con la misma regla de la página de Ofertas (sugerencias CON descuento real, ordenadas por mayor porcentaje) y el bucle ya recorre esa lista. Si ninguna sugerencia tiene descuento, se muestran las sugerencias como antes para no dejar la sección vacía. Sin cambiar la tarjeta: la etiqueta -% y el precio anterior ya existían, ahora salen en todas.

**Verificación hecha:** los 3 bloques `<script>` inline de `home_usuario.php` pasan `node --check` (la corrección es PHP, el JS no se tocó).

### QA-94 — El interruptor "Editar" no era el verde pedido

**Causa:** al activar "Editar" en Mi información, el interruptor se ponía teal `#0d9488` (`Scripts/cuenta.js:52`). El verde pedido es `#15803d` (el mismo teal ya se había rechazado en la Ronda 3 para el botón del modal de dirección). Los botones "Guardar cambios" y "Agregar" ya usaban `#15803d`; el único verde distinto en la captura era el interruptor.

**Corrección:** `cuenta.js:52` → `#15803d`. De paso, el mismo interruptor en Mi perfil de admin/staff (`Styles/Vistas/Perfil/mi_perfil.css:262`, antes `#065f46`) y los bordes de foco teal de los filtros de pedidos en `Styles/styles-cuenta.css` (4 reglas, antes `#0d9488` con sombra `rgba(13,148,136,0.1)`) pasan a `#15803d` con sombra `rgba(21,128,61,0.1)`.

**Verificación hecha:** `node --check Scripts/cuenta.js` OK; `grep #0d9488` en `cuenta.js`, `styles-cuenta.css` y `mi_perfil.css` = 0.

### QA-95 — "Cerrar sesión" del perfil parecía activo

**Causa:** el botón de la barra lateral de Mi cuenta (`.cuenta-logout-sidebar-btn`, `Styles/styles-cuenta.css:454`) iba relleno de rojo (`background: var(--cuenta-danger)`, letra blanca), con la misma forma que el ítem activo "Mi información" relleno de verde: se leía como otro ítem seleccionado.

**Corrección:** fondo transparente, letra y borde en rojo vino `#C62828`, sin sombra; en hover solo un fondo rojo muy claro (`#fef2f2`). Es el mismo aspecto del botón "Cerrar Sesión" del menú móvil (`.btn-logout`: fondo blanco, borde rojo, letra roja). El icono y el subtítulo ("Salir de tu cuenta") también pasan a rojo.

### QA-96 — Ítem activo: letra verde claro + línea horizontal naranja

**Causa:** el ítem activo iba con fondo verde oscuro y letra blanca, tanto en el sidebar de Mi cuenta (`.cuenta-menu-item.active`) como en el menú móvil (`.sidebar-leaf-link.level-1/.level-3.is-active`, `.sidebar-acc-main-link.is-active`, `.sidebar-subacc-link.is-active`, `.sidebar-ofertas-link.is-active`).

**Corrección (estilo nuevo, en los dos menús y en todos los niveles):** fondo transparente, letra en verde claro `#16a34a` y una línea horizontal naranja `#ea580c` al costado: una barrita `::before` de 22×3px con `border-radius: 2px` (en Mi cuenta va antes del icono, en el menú móvil antes del texto). El subtítulo del ítem activo de Mi cuenta pasa a gris `#64748b` para leerse sobre fondo claro. El menú de personal (admin/cajero/repartidor) conserva su activo claro (`#dcfce7` + `#15803d`): es el panel de trabajo, no el menú del cliente, y no se tocó.

### QA-97 — "MENÚ PRINCIPAL" e "Inicio" parecían activos

**Causa:** (1) el título "MENÚ PRINCIPAL" (`.sidebar-title`, `Styles/styles-home.css:2651`) iba en verde `#15803d`, el color de lo activo, así que parecía un ítem seleccionado; lo mismo los dos títulos inline del menú de personal (`Views/Home/partials/mobile_sidebar.php`). (2) En pantallas táctiles el `:hover` se queda pegado tras tocar un enlace y la letra quedaba verde como si el ítem estuviera activo (es lo que se veía en "Pescados y Mariscos", "Otros" y "Mascotas" de la captura image-57: ni el acordeón abierto ni el estado activo pintan la letra de verde, solo el hover).

**Corrección:** el título pasa a gris neutro `#64748b` (CSS y los dos inline de personal). "Inicio" conserva su marca de activo solo cuando se está en inicio, con el estilo nuevo de QA-96. Y los hover de los enlaces del menú se anulan en dispositivos sin hover real (`@media (hover: none)` en `styles-home.css`, con los colores base de cada nivel); en escritorio con ratón el hover verde sigue igual.

**Verificación hecha (Ronda 13):** llaves CSS balanceadas en las 3 hojas tocadas (styles-home 627/627, styles-cuenta 439/439, mi_perfil.css 140/140); `!important` en Styles/ = 0; `node --check` de `Scripts/cuenta.js` y de los 3 bloques inline de `home_usuario.php` OK; `?v=13` en los 204 enlaces de Views/ + index.php (0 con `?v=12`, 0 sin versión). `AGENTS.md` actualizado con el estilo de ítem activo y el verde pedido.

### Pendiente tras la Ronda 13 (para el PC del usuario / decisiones)

- `php -l` de `Views/Home/home_usuario.php` (único PHP con lógica tocada en Ronda 13; `mobile_sidebar.php` solo cambió un color inline) y de `Views/Cuenta/mi_cuenta.php` si se quiere re-confirmar (no se tocó en R13).
- **Verificación visual en localhost** (carpeta NUEVA, p. ej. `la-caserita-corregido-v13`, con los archivos corregidos + Ctrl+F5): en inicio, "Ofertas del Día" muestra solo productos con -% y precio anterior (el Limón ya no sale ahí si no tiene descuento; si se le pone precio anterior en el admin, vuelve a salir con su -%); en Mi cuenta, el interruptor "Editar" se pone verde #15803d al activarlo, "Cerrar sesión" ya no va relleno de rojo, y el ítem activo ("Mi información") tiene la letra verde claro con la línea naranja al costado; en el menú móvil, "MENÚ PRINCIPAL" va en gris, "Inicio" solo se marca cuando se está en inicio (letra verde claro + línea naranja) y al tocar una categoría en el móvil ya no se queda la letra verde. Comprobar `VERSION.txt` = v13 y "Ver código fuente" → `v13`.
- Sigue pendiente de rondas anteriores: confirmar el 500 de Proveedores con el `error.log` o el toast; corregir el id 19 y el backfill de SKU con el SQL de QA-65 (con backup previo); subir una foto real al Limón Sutil PROD-0006 (su URL de Unsplash en la BD da 404); QA-17 backend, QA-20 resto, QA-38, QA-07/QA-33, voucher input en checkout, `verificacion_pagos` sin enlace en el sidebar, cajero "Cantidad/Agregar" solo lectura, `logo_url` de los emails; decisiones pendientes de QA-81 y de la flecha "Volver" en ficha de usuario (`usuarios_admin.php:377`); los dos ítems aparcados de la Ronda 9 (referencias muertas de `ventas_admin.js` y `checkout.js`).

## Ronda 14 (2026-11-07) — Línea vertical, principal activo, Plin y efectivo — HECHO (QA-98–QA-102)

**Origen:** el usuario probó la tienda (5 capturas: Mi cuenta, barra verde, desplegable, menú móvil y pie) y corrigió la Ronda 13: en Mi cuenta las líneas no iban (dejarlo como estaba); en el ecommerce la línea era vertical, no horizontal; solo el principal muestra activo y los submenús solo su hover; quitar el texto "MENÚ PRINCIPAL"; quitar Plin del pie; y que vuelva el pago en efectivo contra entrega al checkout. Nada modificado en Drive; ninguna BD tocada.

### QA-98 — Mi cuenta: el activo vuelve a como estaba

**Causa:** la Ronda 13 había cambiado el ítem activo del sidebar de Mi cuenta a letra verde claro + línea naranja. El usuario pidió dejarlo como estaba: esa línea solo va en el ecommerce.

**Corrección:** `.cuenta-menu-item.active` (`Styles/styles-cuenta.css`, base y responsive) vuelve a fondo verde oscuro `#15803d` con letra blanca y sombra, y se quitó la barrita `::before`. El botón "Cerrar sesión" sin relleno rojo (QA-95) se mantiene: en la captura image-58 ya se ve bien (fondo blanco, borde y letra en rojo).

### QA-99 — Ecommerce: línea VERTICAL y solo el principal activo

**Causa:** (1) La Ronda 13 puso la línea horizontal (22×3px); el usuario corrigió que era vertical (3×20px). (2) Los submenús se veían activos: en el desplegable de la barra verde, "Cuidado Personal" salía en verde y "Shampoo y Acondicionador" con fondo verde claro (reglas `.is-active` del dropdown/flyout); en el menú móvil, los grupos y hojas con `is-active` llevaban el estilo de activo. El usuario quiere que solo el principal (nivel 1) muestre activo y que los submenús solo muestren su hover.

**Corrección:**
- **Barra verde horizontal (`Styles/styles-home.css`, tier2):** el activo del principal ya no es el subrayado naranja (se quitó el `border-bottom-color: #ea580c` del hover y del activo): es una línea vertical naranja al costado del texto (barrita `::before` de 3×20px, siempre presente en transparente para no mover el texto; naranja en hover y en activo). El texto sigue blanco.
- **Desplegable y flyout (nivel 2 y 3):** las reglas `.is-active` se eliminaron (el PHP sigue poniendo la clase, sin estilo a propósito). En hover: texto verde + línea vertical naranja al costado (barrita `::before` absoluta, para no mover el texto ni la flecha).
- **Menú hamburguesa:** la barrita pasa a vertical (3×20px, siempre presente en transparente). El activo se conserva solo en el nivel 1 (Inicio/Ofertas y grupos, letra `#16a34a` + línea naranja); las reglas `.is-active` de nivel 2 (`.sidebar-subacc-link`) y nivel 3 (`.sidebar-leaf-link.level-3`) se eliminaron. En hover, los cuatro niveles muestran letra verde + línea vertical naranja.
- **Táctil:** el `@media (hover: none)` también resetea las barritas y los hover del tier2, para que un toque no deje la línea naranja ni la letra verde pegadas.

**Verificación hecha:** `grep` de reglas `.is-active` de submenús (hamburguesa nivel 2/3, tier2 dropdown/flyout) = 0; `border-bottom-color: #ea580c` en la barra = 0; llaves CSS balanceadas (styles-home 634/634, styles-cuenta 438/438); `!important` = 0.

### QA-100 — Quitar el texto "MENÚ PRINCIPAL"

**Corrección:** se eliminaron los dos títulos "MENÚ PRINCIPAL" del menú móvil (`Views/Home/partials/mobile_sidebar.php`: rama de cliente y rama de personal). Queda "OPERACIONES" como título de sección en el menú de personal. La regla `.sidebar-title` sigue existiendo para ese título.

### QA-101 — Sin Plin en el pie

**Corrección:** el pie (`Views/Home/partials/footer.php:69`) ahora dice "Yape • Visa • Mastercard". También se quitó del texto de ayuda de inicio (`Views/Home/home_usuario.php:1371`: "Yape, tarjeta o efectivo contraentrega"). Plin no se tocó en el POS (el cajero lo tiene en sus vistas) ni en el checkout: ya estaba fuera (inactivo en la BD y fuera del filtro QA-03).

### QA-102 — "Pago en efectivo al recibir" de vuelta en el checkout

**Causa:** el usuario veía solo Yape y tarjeta al pagar. La fila "Pago en efectivo al recibir" (id 1) estaba activa en la BD (volcado 2026-10-24), y la vista y el JS ya trataban el efectivo (panel de monto y vuelto, envío directo sin MercadoPago). Lo que lo excluía era el filtro SQL de `getMetodosPagoActivos()` (`Models/checkoutModel.php:100-101`, puesto en la Ronda 1 por la regla de entonces: solo Yape y tarjeta online).

**Corrección:** el filtro ahora admite también `%efectivo%` y `%recibir%` (los mismos textos que usa la vista para detectar el efectivo). Plin y Transferencia siguen fuera. Esta decisión del usuario REVOCA la de la Ronda 1 (efectivo fuera del checkout online). El efectivo queda primero en la lista (id 1, como estaba antes): al entrar al checkout sale preseleccionado con su panel de monto y vuelto.

**Verificación hecha (Ronda 14):** `node --check` de los 3 bloques `<script>` inline de `home_usuario.php` OK; llaves CSS balanceadas en las 2 hojas tocadas; `!important` en Styles/ = 0; `grep` "MENÚ PRINCIPAL" en el sidebar = 0; "Plin" en el pie = 0; `?v=14` en los 204 enlaces de Views/ + index.php (0 con `?v=13`, 0 sin versión). `AGENTS.md` actualizado (QA-96 corregida, QA-98–QA-102).

### Pendiente tras la Ronda 14 (para el PC del usuario / decisiones)

- `php -l` de `Models/checkoutModel.php` (único PHP con lógica tocada en Ronda 14; `mobile_sidebar.php`, `footer.php` y `home_usuario.php` solo cambiaron texto/estilos) — no hay PHP en esta VM.
- **Verificación visual en localhost** (carpeta NUEVA, p. ej. `la-caserita-corregido-v14`, con los archivos corregidos + Ctrl+F5): en Mi cuenta, el ítem activo ("Mis pedidos") vuelve a ir con fondo verde oscuro y letra blanca, sin línea naranja; en el menú móvil ya no dice "MENÚ PRINCIPAL"; en la barra verde, el principal activo (p. ej. "Otros") lleva la línea vertical naranja al costado del texto (ya no el subrayado); al abrir el desplegable, ningún submenú se ve activo (ni "Cuidado Personal" ni "Shampoo y Acondicionador"): solo al pasar el ratón se ponen en verde con su línea vertical naranja; en el pie se lee "Yape • Visa • Mastercard"; en el checkout, al elegir el pago, sale "Pago en efectivo al recibir" (primero, con su campo de monto y vuelto) además de Yape y tarjeta. Comprobar `VERSION.txt` = v14 y "Ver código fuente" → `v14`.
- Sigue pendiente de rondas anteriores: confirmar el 500 de Proveedores con el `error.log` o el toast; corregir el id 19 y el backfill de SKU con el SQL de QA-65 (con backup previo); subir una foto real al Limón Sutil PROD-0006 (su URL de Unsplash en la BD da 404); QA-17 backend, QA-20 resto, QA-38, QA-07/QA-33, voucher input en checkout, `verificacion_pagos` sin enlace en el sidebar, cajero "Cantidad/Agregar" solo lectura, `logo_url` de los emails; decisiones pendientes de QA-81 y de la flecha "Volver" en ficha de usuario (`usuarios_admin.php:377`); los dos ítems aparcados de la Ronda 9 (referencias muertas de `ventas_admin.js` y `checkout.js`).

## Ronda 15 (2026-11-07) — Barra con subrayado y encabezado activo dentro — HECHO (QA-103–QA-104)

**Origen:** el usuario vio la barra verde con la línea vertical en "Otros" y corrigió que esa barra es la única con línea horizontal; y que hay casos con productos donde el encabezado del grupo tiene que seguir activo y se quitaba. Nada modificado en Drive; ninguna BD tocada.

### QA-103 — La barra verde es la única con línea horizontal

**Causa:** la Ronda 14 había puesto la línea vertical naranja también en la barra verde horizontal. El usuario aclaró que esa barra es la única con líneas horizontales: su activo es el subrayado naranja de siempre.

**Corrección:** en la barra verde (`Styles/styles-home.css`, `.tier2-nav-item>a`) se quitó la barrita vertical `::before` del principal y volvió el subrayado naranja (`border-bottom-color: #ea580c`) en hover y en activo, con su transición. La línea vertical naranja queda solo en el menú hamburguesa y en los hover de los submenús (desplegable y flyout). El guard táctil ya no resetea la barrita de la barra (no existe).

### QA-104 — El encabezado queda activo también dentro de sus subcategorías

**Causa:** dos defectos distintos, con el mismo síntoma (el encabezado se quedaba sin activo):
1. **Menú hamburguesa:** el enlace del grupo (`.sidebar-acc-main-link`, `Views/Home/partials/mobile_sidebar.php`) solo se marcaba activo (`is-active`) cuando la URL llevaba el nombre exacto del grupo (`$isGrupoExact` comparaba `nombre` con el título). Al entrar a una subcategoría ("Cuidado Personal", `id_grupo=13`) o a un producto de ese grupo, el acordeón se abría pero el encabezado no se veía activo: ahí se quitaba.
2. **Barra verde y sidebar:** el momento activo se resolvía solo por el primer producto de la lista (`reset($product_bd)`), que puede no traer `id_momento` cuando no tiene `id_grupo` (hay productos así en la BD, ver QA-65). En ese caso el encabezado se quedaba sin activo aunque la categoría tuviera productos. En el detalle de producto pasaba igual cuando el producto no tenía `id_grupo`: el `LEFT JOIN` dejaba `id_momento` en NULL y el último recurso (`$product_bd` con todos los productos, sin columna `id_momento`) también daba 0.

**Corrección:**
- **Nueva función `resolverMomentoPorUrl()`** (`Views/Home/partials/navigation_data.php`, compartida por los dos menús): TOMA el id de hoja (`id`, p. ej. 32 Shampoo), el `id_grupo` (p. ej. 13 Cuidado Personal) y el `nombre`, y DEVUELVE el `id_momento` del grupo al que pertenece según el mapa del menú (1..5), o null si nada coincide.
- **Barra verde** (`Views/Home/partials/tier2_categories_nav.php`): si el momento sigue sin resolverse tras las ramas, se busca en el mapa por los ids/nombre de la URL; y el último recurso ya no es solo el primer producto: se toma el primero de la lista CON `id_momento`.
- **Menú hamburguesa** (`Views/Home/partials/mobile_sidebar.php`): lo mismo (resolución por el mapa + primer producto con `id_momento`), y el encabezado del grupo ahora se marca activo siempre que el grupo sea el momento activo: `$isGrupoExact = $isGrupoActive || (nombre exacto del grupo)`. Los submenús siguen sin mostrar activo (solo el principal), como se acordó en la Ronda 14.

## Ronda 16 (2026-11-08) — Fondo quieto, Yape sin captura, efectivo y errores en modal — HECHO (QA-105–QA-112)

**Corrección:**
- **Fondo que no se mueve (QA-105):** el scroll se bloquea ahora en `<html>` y en `<body>` con el menú hamburguesa abierto (`html.sidebar-open` en `Styles/styles-home.css`, clase puesta/quita por `Scripts/app.js` y por los handlers jQuery de `Views/Home/home_usuario.php`, `Views/Home/detalle_producto.php` y `Views/Home/terminos_condiciones.php` — en detalle y en términos el bloqueo no existía) y con los modales del checkout (`html.co-modal-open` en `Styles/styles-checkout.css`). El menú además tiene `overflow-y: auto` propio.
- **Tarjeta sin distintivo (QA-106):** se quitó la píldora "💳 Tarjeta" junto a "Número de tarjeta" (`Views/Checkout/checkout.php`) y su actualización en `Scripts/checkout.js` (la detección de marca sigue para la tarjeta visual y el CVV).
- **Último paso sin separación (QA-107):** se quitó el `margin-top: 16px` de `.co-btn-submit` (`Styles/styles-checkout.css`): el botón "Hacer pedido" del paso 3 quedaba 26px separado de "Volver al pago" (10px de gap + 16px de margen); en los pasos 1 y 2 solo hay 10px de gap.
- **La X de los modales (QA-108):** el glifo (×) es Arial 400 en la regla unificada de `Styles/global.css` (antes fuente de la página con peso 200, se veía fino); solo gira el glifo, no el círculo: la X del checkout lleva `<span class="x-glyph">` (`Views/Checkout/checkout.php`, 3 modales) con su CSS en `styles-checkout.css`; la X de Mi cuenta ya tenía `<span class="modal-close-glyph">` y su CSS está en `styles-cuenta.css`.
- **Yape sin captura (QA-109):** el servidor ya no exige el archivo `captura_voucher` para Yape (`Controllers/controllersPedido.php`): el código de 6 dígitos + el celular bastan y se guardan en `pago_verificacion` para la aprobación manual. `Models/pedidoModel.php` trata Yape como verificación por nombre: siempre nace "Por Verificar", nunca va a MercadoPago.
- **Error de pago en modal (QA-110):** nuevo modal `#modalErrorCheckout` (`Views/Checkout/checkout.php`, sin X, un solo botón "Entendido"); `Scripts/checkout.js` (`mostrarToast` con tipo `error` llama a `mostrarModalError()` con el mismo texto amigable). Éxito e info siguen siendo toasts.
- **Efectivo permitido al confirmar (QA-111):** la guarda QA-03 de `Controllers/controllersPedido.php` ya solo bloquea Plin y Transferencia (antes también efectivo/contraentrega/recibir): el efectivo contra entrega entra en el checkout online (Yape, tarjeta y efectivo). Revoca la exclusión de la Ronda 1.
- **Toggle "Editar" verde (QA-112):** `Scripts/cuenta.js` ahora se carga con `?v=16` (`Views/Cuenta/mi_cuenta.php`) y el color del interruptor lo manda el CSS según el estado del checkbox (`Styles/styles-cuenta.css`: gris apagado, `#15803d` encendido); el fondo inline se quitó de la vista.

**Verificación hecha (Ronda 16):** `node --check` OK en `Scripts/checkout.js`, `Scripts/cuenta.js` y `Scripts/app.js`, y en los bloques inline de `Views/Checkout/checkout.php`, `Views/Cuenta/mi_cuenta.php`, `Views/Home/home_usuario.php`, `Views/Home/detalle_producto.php` y `Views/Home/terminos_condiciones.php`; llaves CSS balanceadas (styles-checkout 270/270, styles-home 633/633, styles-cuenta 443/443, global 145/145); `ccBadgeMarca` = 0 referencias; `!important` = 0; `?v=16` en los 206 enlaces de Views/ + index.php (0 con `?v=15`). `AGENTS.md` actualizado (QA-105–QA-112).

**Verificación hecha (Ronda 15):** llaves y paréntesis balanceados en las 3 hojas PHP tocadas (`navigation_data.php` 29/29, `tier2_categories_nav.php` 24/24, `mobile_sidebar.php` 8/8); `resolverMomentoPorUrl` definida una vez y llamada en los dos parciales; `reset($product_bd)` ya no se usa para resolver el momento activo; llaves CSS balanceadas (styles-home 632/632); `!important` = 0; `?v=15` en los 204 enlaces de Views/ + index.php (0 con `?v=14`, 0 sin versión). `AGENTS.md` actualizado (QA-103–QA-104).

## Ronda 17 (2026-11-08) — Método sin borde, X igual al login, error rojo, validación en el campo, ticket digital y hora del Perú — HECHO (QA-113–QA-121)

**Corrección:**
- **Método de pago sin borde (QA-113):** la opción elegida (`Views/Checkout/checkout.php`, `.co-option.active` en `Styles/styles-checkout.css`) ya no lleva borde verde ni fondo verde alrededor: solo quedan las líneas (el borde gris normal). La selección se marca con el punto verde del radio. El hover tampoco pinta el borde de verde (solo levanta la tarjeta y la sombra).
- **X del modal de confirmación (QA-114):** la X se seguía viendo fina y pequeña porque `Styles/styles-checkout.css` ponía `font-size: 1.1rem` en `.co-modal-close` y tapaba el clamp (1.4–1.8rem) de la regla unificada del login. Se quitó ese tamaño y la X lleva Arial 400 en su propia hoja; las reglas de hover y del glifo llevan prefijo `html body` para ganarle a la regla global sin importar el orden de carga. La X del checkout es ahora idéntica a la del login.
- **Modal de error rojo (QA-115):** el modal `#modalErrorCheckout` (`Views/Checkout/checkout.php`) lleva su icono de error rojo (círculo #C62828 con "!" blanco, SVG inline, clase `co-modal-error`), la etiqueta "ERROR" en rojo y el botón "Entendido" en rojo (`.co-btn-danger`, #C62828, en `Styles/styles-checkout.css`).
- **Validación en el mismo campo (QA-116):** el celular Yape, el código de 6 dígitos, el número de tarjeta, el vencimiento, el CVV, el nombre y el monto en efectivo se validan ahí mismo (`Scripts/checkout.js`: `validarCelularYape`, `validarCodigoYape`, `validarNumeroTarjeta`, `validarVencimientoTarjeta`, `validarCvvTarjeta`, `validarNombreTarjeta`, `validarMontoEfectivo`, con `ponerErrorCampo` y `luhnValido`): al salir del campo (blur) el error sale debajo del campo, en rojo (`.co-field-error`, elementos nuevos `errCelularYape`, `errCodigoYape`, `errCcNumero`, `errCcVencimiento`, `errCcCvv`, `errCcNombre` en `Views/Checkout/checkout.php`), con el borde del campo en rojo; al corregirlo (input) el error se limpia solo. El vencimiento se valida también contra la fecha (mes 01–12 y no vencida) y el número con Luhn. La validación del envío (`goNext2` y `procesarEnvioPedido`) sigue como respaldo.
- **Efectivo sin negativos (QA-117):** el campo `monto_efectivo` lleva `min="0"` (`Views/Checkout/checkout.php`) y al teclear un negativo se corrige a 0 (`validarMontoEfectivo` en `Scripts/checkout.js`); el servidor (`Controllers/controllersPedido.php`) rechaza el monto negativo con 422.
- **Ticket digital (QA-118):** la confirmación es un ticket digital (`Views/Pedido/pedido_confirmado.php` + `Styles/styles-pedido_confirmado.css` reescrita): cabecera con el número de pedido grande, línea de corte perforada (guiones + muescas en los bordes), datos, productos, totales y pie. El ticket muestra el ESTADO REAL del pedido (antes decía siempre "Aprobado", incluso para Yape, que queda "Por Verificar"): verde "En preparación"/"Entregado", ámbar "Por verificar"/"Pendiente", rojo "Cancelado".
- **El ticket llega al correo (QA-119):** la plantilla `generarHtmlConfirmacionPedido` (`Models/notificacionEmailModel.php`) es el mismo ticket (cabecera verde sólida — sin degradado, que muchos clientes de correo no muestran —, número grande, fecha en hora del Perú, estado real, línea de corte). El correo ya se enviaba (Yape y efectivo al crear el pedido; tarjeta tras confirmar MercadoPago): si no llega, revisar que el `.env` tenga `SMTP_USERNAME` y `SMTP_PASSWORD` (clave de aplicación de Gmail); sin ellos el envío cae al `mail()` de PHP, que en XAMPP no suele funcionar.
- **Carrito sin número cuando está vacío (QA-120):** el distintivo del carrito se esconde con 0 (`is-empty` en `Styles/styles-home.css`, puesto por `Scripts/carrito.js` en `actualizarContadorHeader` y en la sincronización, y por `Views/Home/partials/header_principal.php` al pintar el número): solo aparece cuando ya hay 1 producto o más.
- **Hora del Perú (QA-121):** la hora de los pedidos es la del Perú (UTC-5, sin horario de verano), no la de la computadora: la sesión de MySQL usa `SET time_zone = '-05:00'` al conectar (`Core/dataBase.php`), así `NOW()` guarda hora peruana aunque la zona horaria de la PC esté mal puesta; y al mostrar la fecha se usa `DateTimeImmutable` con `America/Lima` (`Views/Pedido/pedido_confirmado.php` y `Models/notificacionEmailModel.php`, dos plantillas). Si el RELOJ de la PC está desfasado (no solo su zona horaria), eso solo se arregla activando "Establecer hora automáticamente" en Windows.

**Verificación hecha (Ronda 17):** `node --check` OK en `Scripts/checkout.js` y `Scripts/carrito.js`, y en los bloques inline de `Views/Checkout/checkout.php` (2 bloques; el primero falló al inicio por el extractor, no por el código: las etiquetas `<?= ?>` no se reemplazaban; con el reemplazo correcto pasa); `Views/Pedido/pedido_confirmado.php` no tiene bloques inline; llaves CSS balanceadas (styles-checkout 274/274, styles-home 634/634, styles-pedido_confirmado 77/77); `!important` = 0; `?v=17` en los 206 enlaces de Views/ + index.php (0 con `?v=16`). `AGENTS.md` y `VERSION.txt` actualizados (QA-113–QA-121).

## Ronda 18 (2026-11-08) — Error centrado, tarjeta validada antes de confirmar, Cancelar en vez de X, notificaciones en el submenú — HECHO (QA-122–QA-125)

**Corrección:**
- **Icono de error centrado (QA-122):** el icono rojo del modal de error (`Styles/styles-checkout.css`, `.co-modal-error-icon`) va centrado (`display: flex; justify-content: center`), no en la esquina izquierda.
- **Tarjeta validada antes de confirmar (QA-123):** el error "No se pudo validar la tarjeta" salía al final, al confirmar el pedido. Ahora la tarjeta se valida al dar "Ver confirmación": `goNext2` (`Views/Checkout/checkout.php`) llama a `window.validarTarjetaAntesDeConfirmar` (`Scripts/checkout.js`) y solo avanza al paso 3 si la tarjeta es válida; si falla, el error sale en el paso 2 (modal de error) y el campo queda enfocado. La validación + tokenización vive en una sola función (`tokenizarTarjeta(cb)`, con Luhn y vencimiento incluidos), que usan tanto la validación previa como el envío (`tokenizarTarjetaYEnviar`, que reutiliza el token guardado en `window.mpCardTokenData` si ya se validó, sin volver a validar). Si se edita la tarjeta tras validarla, el token se borra (listener de `input` en los 4 campos) y se vuelve a validar al confirmar. El botón "Ver confirmación" dice "Validando tarjeta..." mientras valida y recupera su texto original después.
- **Cancelar en vez de X (QA-124):** los modales del checkout (confirmación, "Mis direcciones" y "Registrar nueva dirección", `Views/Checkout/checkout.php`) ya no tienen la X con círculo: el cierre es el botón "Cancelar" (`.co-btn-secondary`) en el pie, junto a la acción. Los dos botones del pie ocupan la mitad cada uno (regla general en `Styles/styles-checkout.css`; la de `#modalConfirmarPedido` ya existía). Esto extiende QA-82 a los modales del checkout. El modal de error no cambia (sin X, cierre "Entendido"). El modal de dirección de Mi cuenta conserva su X.
- **Notificaciones en el submenú (QA-125):** el número de notificaciones salía en el botón "cliente" pero no en el submenú. El item "Notificaciones" del desplegable (`Views/Home/partials/header_principal.php`) lleva ahora su propio contador rojo (`.user-dropdown-badge`, `Styles/styles-home.css`, con el mismo número `$cantPedidosActivos`). El conteo de `Scripts/app.js` actualiza los dos distintivos (antes solo el botón); el descuento al marcar como leído (`Views/Home/partials/notificaciones_drawer.php`) ya tocaba la clase `.user-dropdown-badge`, pero el elemento no existía.

**Verificación hecha (Ronda 18):** `node --check` OK en `Scripts/checkout.js`, `Scripts/app.js` y `Scripts/carrito.js`, y en los bloques inline de `Views/Checkout/checkout.php` (2 bloques); llaves CSS balanceadas (styles-checkout 275/275, styles-home 635/635); `!important` = 0; `co-modal-close` = 0 referencias en `Views/Checkout/checkout.php` (las 3 X del checkout están fuera); `?v=18` en los 206 enlaces de Views/ + index.php (0 con `?v=17`). `AGENTS.md` y `VERSION.txt` actualizados (QA-122–QA-125).

## Ronda 19 (2026-11-08) — Totales a todo el ancho y logo dentro del ticket — HECHO (QA-126–QA-127)

**Corrección:**
- **Totales a todo el ancho (QA-126):** el bloque de totales del ticket (subtotal, envío, total) ocupaba solo 320px a la derecha (`.summary-block` con `max-width: 320px` y `margin-left: auto` en `Styles/styles-pedido_confirmado.css`). Ahora ocupa todo el ancho del ticket (se quitaron el `max-width` y el margen, y la regla `max-width: none` del media query, que ya sobraba).
- **Logo dentro del ticket (QA-127):** el logo y el nombre "La Caserita" estaban fuera del ticket (sobre la boleta, en el fondo de la página). Ahora van dentro del ticket, arriba de todo (`Views/Pedido/pedido_confirmado.php`), y ya no llevan `no-print`: el ticket se imprime completo, con su logo.

**Verificación hecha (Ronda 19):** llaves CSS balanceadas (styles-pedido_confirmado 76/76); `!important` = 0; el `brand-header` abre dentro del `<div class="ticket">` y antes del `ticket-head` (sin `no-print`); `?v=19` en los 206 enlaces de Views/ + index.php (0 con `?v=18`). `AGENTS.md` y `VERSION.txt` actualizados (QA-126–QA-127).

## Ronda 20 (2026-11-08) — Modales del checkout como el de eliminar del carrito — HECHO (QA-128)

**Corrección:**
- **Diseño centrado (QA-128):** los modales del checkout (confirmación, direcciones, nueva dirección y error) siguen el diseño del modal de eliminar del carrito ("¿Eliminar producto?"): icono centrado arriba, título y texto centrados, Cancelar + acción abajo. El icono es un círculo verde de 54px (`.co-modal-icon`, `Styles/styles-checkout.css`, igual que `.cart-confirm-icon` de `Styles/styles-carrito.css` pero verde `#dcfce7`/`#15803d`, porque es una confirmación y no una eliminación): check en el modal de confirmación, pin de ubicación en los dos de direcciones. El modal de error conserva su icono rojo (`.co-modal-error-icon`) y solo se le centró la cabecera. La clase `.co-modal-centered` centra la cabecera y quita la línea divisoria (el pie ya era Cancelar + acción desde la Ronda 18). El cuerpo (totales, lista de direcciones, formulario) sigue alineado a la izquierda: solo la cabecera va centrada.

**Verificación hecha (Ronda 20):** `node --check` OK en los bloques inline de `Views/Checkout/checkout.php` (2 bloques); llaves CSS balanceadas (styles-checkout 278/278); `!important` = 0; `co-modal-centered` en los 4 modales del checkout y `co-modal-icon` en 3 (el de error usa su icono rojo); `?v=20` en los 206 enlaces de Views/ + index.php (0 con `?v=19`). `AGENTS.md` y `VERSION.txt` actualizados (QA-128).

## Ronda 21 (2026-11-08) — El botón "Hacer pedido" dice "Procesando..." — HECHO (QA-129)

**Corrección:**
- **Botón en blanco al procesar (QA-129):** al dar "Hacer pedido" el botón quedaba verde y vacío. Causa: el JS (`Scripts/checkout.js`, `procesarEnvioPedido`) ocultaba el texto normal (`.co-submit-default`) y quitaba el atributo `hidden` del span "Procesando..." (`.co-submit-loading`), pero la regla CSS `.co-submit-loading { display: none; }` lo seguía ocultando (el CSS manda sobre el atributo `hidden`). Arreglo: `.co-submit-loading:not([hidden]) { display: inline-flex; align-items: center; gap: 8px; }` en `Styles/styles-checkout.css`. El botón ya quedaba bloqueado (`disabled`) desde antes y se sigue bloqueando; solo faltaba que se viera el texto. Al fallar el pedido, el JS ya restauraba el texto y desbloqueaba el botón (no se tocó).

**Verificación hecha (Ronda 21):** llaves CSS balanceadas (styles-checkout 279/279); `!important` = 0; `?v=21` en los 206 enlaces de Views/ + index.php (0 con `?v=20`). `AGENTS.md` y `VERSION.txt` actualizados (QA-129).

## Ronda 22 (2026-11-08) — Aceptación antes de preparar y stock atómico — HECHO (QA-130–QA-131)

**Corrección:**
- **Aceptación antes de preparar (QA-130):** todos los pedidos nacen "Pendiente" (`Models/pedidoModel.php`, `crearPedido`): antes el efectivo iba directo a "En Preparación" y el Yape quedaba "Por Verificar". El cajero o el administrador los acepta (en Ventas, con el cambio de estado que ya existía, o aprobando el pago Yape en Verificación de pagos) y ahí pasan a "En Preparación". El estado del PAGO sigue distinto por método (Yape: pendiente_verificacion; tarjeta: pendiente_pasarela; efectivo: pendiente/pagado). Yape ya no queda "Por Verificar" como estado del pedido: el código de 6 dígitos es la prueba que el admin revisa al aceptar (en su app Yape; Yape NO pasa por MercadoPago en esta tienda, así que nadie valida el saldo automáticamente). MercadoPago al confirmar la tarjeta deja el pedido "Pendiente" (antes lo ponía "En Preparación" y descontaba el stock ahí). La página de Términos y la nota del ticket ya dicen "Pendiente ... hasta que nuestro equipo lo acepte" (el detalle del pedido ya mostraba "Pendiente" como paso 1, Recibido).
- **Stock atómico (QA-131):** el stock se descuenta AL ACEPTAR el pedido (`updateEstadoPedido`, transición Pendiente -> En Preparación), de forma atómica: transacción + pedido bloqueado `FOR UPDATE` + decremento con guarda (`stock >= cantidad`) en `producto` e `inventario`, con Kardex SALIDA ("Pedido aceptado #..."). Si falta stock, la transición falla y el pedido sigue Pendiente, con el mensaje "Stock insuficiente para ... Disponible: X." (el admin lo ve en Ventas). Así dos compras a la vez — web contra web, o web contra caja/POS — no venden más de lo que hay: solo una consigue el stock. La caja ya descontaba así (`finalizarVenta`, con `FOR UPDATE` + guarda); el efectivo online NUNCA descontaba stock (bug): ahora lo descuenta al aceptar. La aprobación Yape (`aprobarPago`) sigue siendo la aceptación de esos pedidos (descuenta ahí mismo; si el pedido ya estaba aceptado, solo marca el pago verificado y la venta como pagada, sin descontar dos veces). Al cancelar, el stock solo se devuelve si el pedido ya había sido aceptado (antes `cancelarPedidoPasarela` lo devolvía solo por tener la pasarela aprobada). El chequeo de stock al crear el pedido (con `FOR UPDATE`) sigue como aviso rápido cuando ya no hay stock. `updateEstadoPedido` ahora devuelve `['ok', 'mensaje']` (los dos llamadores — `actualizarEstadoPedido` y el endpoint de Ventas — ya lo usan).

**Verificación hecha (Ronda 22):** llaves/paréntesis/corchetes balanceados en los 7 PHP tocados (`pedidoModel`, `verificacionPagoModel`, `controllersPedido`, `controlador_punto_venta`, `pedido_confirmado`, `terminos_condiciones`, `notificacionEmailModel`); `!important` = 0; la estructura de `aprobarPago` (bloque `if (!$yaAceptado)`) y de `confirmarPagoPasarela` (estado 'Pendiente', sin bloque de stock) revisada a mano; `?v=22` en los 206 enlaces de Views/ + index.php (0 con `?v=21`). `AGENTS.md` y `VERSION.txt` actualizados (QA-130–QA-131). No hay PHP en esta VM: el `php -l` queda para el PC del usuario.

## Ronda 23 (2026-11-08) — Sin iconos en la modalidad y totales del detalle a todo el ancho — HECHO (QA-132–QA-133)

**Corrección:**
- **Sin iconos emoji en la modalidad (QA-132):** se quitaron el 🛵 y el 🏪 de la modalidad en el detalle del pedido (`Views/Cuenta/detalle_pedido.php:178`) y en el ticket (`Views/Pedido/pedido_confirmado.php:114`): queda solo el texto ("Delivery a Domicilio" / "Recojo en Tienda"). El correo ya no los llevaba (`Models/notificacionEmailModel.php` pone el texto plano). Los ✓ de los pasos del tracker NO son emojis y se quedan.
- **Totales del detalle a todo el ancho (QA-133):** el bloque de totales del detalle del pedido (`.detalle-totals-box`, `Styles/Vistas/Cuenta/detalle_pedido.css`) tenía `max-width: 340px` y quedaba a la derecha, igual que el ticket antes de la Ronda 19 (QA-126). Ahora ocupa todo el ancho (se quitaron el `max-width` y el margen, y la regla `max-width: 100%` del media query, que ya sobraba).

**Verificación hecha (Ronda 23):** 0 emojis 🛵/🏪 en `detalle_pedido.php` y `pedido_confirmado.php`; llaves CSS balanceadas (detalle_pedido 68/68); `!important` = 0; `?v=23` en los 206 enlaces de Views/ + index.php (0 con `?v=22`). `AGENTS.md` y `VERSION.txt` actualizados (QA-132–QA-133).

## Ronda 24 (2026-11-08) — Los pagos Yape se pueden aprobar sin captura de voucher — HECHO (QA-134)

**Corrección:**
- **Los pagos Yape se pueden aprobar sin captura (QA-134):** desde la Ronda 16 (QA-109) Yape ya no sube captura de voucher (la prueba es el código de 6 dígitos + el celular), pero la guarda QA-13 de `aprobarPago` (`Models/verificacionPagoModel.php:87`) seguía exigiendo un voucher no vacío para aprobar CUALQUIER pago. Resultado: los pagos Yape (con `captura_voucher` vacío, como los pedidos #00002 y #00003) NO se podían aprobar: el admin recibía "La verificación no tiene un comprobante válido para aprobar." La guarda ahora depende del método (la consulta trae `mp.nombre` con un JOIN a `metodo_pago`): Yape se aprueba si tiene código de operación real (no vacío y distinto de 'S/C') + celular; los métodos con comprobante siguen necesitando un archivo de voucher real. Los marcadores 'VERIFICACION_AUTOMATICA' / 'VERIFICACION_SISTEMA' siguen rechazados.
- **La columna `captura_voucher` NO se elimina:** el código la sigue usando (la guarda QA-13, `listarVerificaciones` y el controlador, que la escribe al crear la verificación). Para Yape queda vacía por diseño (no hay captura que subir); para métodos con comprobante guarda la ruta del archivo.

**Verificación hecha (Ronda 24):** llaves/paréntesis/corchetes balanceados en `verificacionPagoModel.php` (31/31, 166/166, 51/51); `!important` = 0; `?v=24` en los 206 enlaces de Views/ + index.php (0 con `?v=23`). `AGENTS.md` y `VERSION.txt` actualizados (QA-134).

## Ronda 25 (2026-11-08) — Limpieza de columnas confusas/redundantes del esquema — HECHO (QA-135–QA-150)

## Ronda 26 (2026-11-08) — Checkout muerto, hamburguesa con caja y fondo que se mueve — HECHO (QA-151–QA-154)

## Ronda 27 (2026-11-08) — Una sola carpeta de imágenes, código en el checkout y páginas de Ayuda — HECHO (QA-155–QA-157)

## Ronda 28 (2026-11-08) — El pedido no se creaba, sandbox sin validar y autocompletado — HECHO (QA-158–QA-161)

## Ronda 29 (2026-11-08) — El stock nunca bajaba y el aviso de claves en el checkout — HECHO (QA-162–QA-163)

## Ronda 30 (2026-11-08) — Distintivo de sandbox quitado y stock al crear el pedido — HECHO (QA-164–QA-165)

## Ronda 31 (2026-11-08) — Yape NO pasa por MercadoPago y la validación por prefijo era incorrecta — HECHO (QA-166–QA-167)

## Ronda 32 (2026-11-08) — Yape con código de prueba (sin Culqi) y aprobar todos de una vez — HECHO (QA-168–QA-169)

## Ronda 33 (2026-11-08) — Se quita el botón "Aprobar todos": el sistema aprueba solo — HECHO (QA-170)

## Ronda 34 (2026-11-08) — El ticket dice que la compra ya está registrada y la tarjeta ahora envía el DNI — HECHO (QA-171–QA-172)

## Ronda 35 (2026-11-08) — La tarjeta funciona en localhost (HTTP) y el detalle también dice por qué está pendiente — HECHO (QA-173–QA-174)

## Ronda 36 (2026-11-08) — Los pedidos de tarjeta rechazados/cancelados ya no quedan Pendiente — HECHO (QA-175)

## Ronda 90 (2026-11-16)

### Problema reportado
La boleta del detalle del repartidor se veía como un papel (ticket térmico) y el usuario la quiere solo como interfaz del repartidor.

### Corrección
Se quitó todo el aspecto de papel: ya no hay fuente de máquina de escribir, ni bordes punteados, ni encabezado de tienda con R.U.C. Ahora es "Productos del pedido": una tabla normal con los colores del panel, con cantidad, producto, precio y total, y abajo el subtotal, I.G.V., delivery y total a pagar. Los montos son los mismos de antes.

### Verificación
Detalle del repartidor renderizado (asignado e historial): HTTP 200, con la tabla de productos y el total.

## Ronda 89 (2026-11-16)

### Problema reportado
La boleta del detalle del repartidor se veía fea: quedaba centrada y flotando en un espacio blanco muy grande.

### Causa
La boleta tiene un ancho fijo (330px, como un ticket térmico) y estaba centrada dentro de una sección de ancho completo, mientras todo el resto del detalle es alineado a la izquierda.

### Corrección
La boleta ahora va alineada a la izquierda en PC, como el resto del detalle. En el celular queda centrada, porque ahí casi llena todo el ancho.

### Verificación
Detalle del repartidor renderizado: HTTP 200, con la boleta y el botón Seguimiento.

## Ronda 88 (2026-11-16)

### Problemas reportados
1. En Repartidor, al dar "Ver detalle" salía "Esta página no funciona" (HTTP ERROR 500).
2. En la tabla de Logística del cajero, en Cliente salía "Cajero 1" en vez del nombre del cliente.
3. El botón Seguimiento se veía para cajero y repartidor, pero al hacer clic no cargaba nada.

### Causas
1. La ruta al modelo del pedido en el detalle del repartidor estaba mal escrita (subía un solo nivel de carpeta en vez de dos) y el archivo no se encontraba.
2. La columna Cliente mostraba el titular de la cuenta del pedido. En las ventas de mostrador (POS) la cuenta es la del cajero, así que salía "Cajero 1" como si fuera el cliente.
3. La ruta del Seguimiento estaba en varias listas de permisos y la primera que se revisaba era la del admin, así que solo el admin podía entrar; cajero y repartidor eran devueltos a su panel.

### Correcciones
- Detalle del repartidor: ruta corregida; la página vuelve a cargar con su boleta y sus productos.
- Cliente: en ventas POS ahora se muestra el nombre del pedido (Público General); en ventas web se sigue mostrando el titular de la cuenta (el cliente real).
- Seguimiento: la ruta quedó como "cualquier usuario autenticado" y el control por rol lo hace el propio endpoint (admin y cajero ven todo; repartidor solo lo suyo). Además, el botón Seguimiento ahora aparece también en el detalle del historial del repartidor.

### Verificación
- Detalle del repartidor (asignado y historial): HTTP 200, con boleta y productos reales.
- Tabla del cajero: ya no aparece "Cajero 1" como cliente; los pedidos POS muestran Público General.
- Seguimiento probado con los tres roles: admin, cajero y repartidor reciben sus datos (el repartidor solo ve salida, entrega y cancelación).

## Ronda 87 (2026-11-16)

### Problema reportado
En Logística y despacho (admin), la tabla se vaciaba sola: cargaba con los pedidos y a los 30 segundos quedaba en "No se encontraron pedidos con el filtro aplicado" y los contadores en 0.

### Causa
La actualización automática (QA-203, cada 30 s) enviaba el valor `todos` como si fuera un estado real (`delivery_admin_datos&estado=todos`). Ningún envío tiene ese estado, así que el servidor devolvía 0 filas y la tabla se vaciaba. La carga inicial no fallaba porque no envía filtro.

### Corrección
- `Models/deliveryModel.php`: el filtro de `listarEnvios` ahora ignora el valor `todos` (lo trata como sin filtro).
- `Scripts/Vistas/Admin/delivery_admin.js`: la actualización automática ya no envía `&estado=todos`.

### Verificación
- En base de datos de prueba: antes del arreglo, `listarEnvios('todos')` devolvía 0 filas; después, devuelve los envíos. El endpoint `delivery_admin_datos?estado=todos` devuelve los envíos correctamente. Los filtros por estado real (Pendiente, En Ruta, etc.) siguen funcionando.
- El cajero no tiene actualización automática, así que solo la vista del admin estaba afectada.

### Nota sobre la base de datos
Si se borró la base de datos, se recupera creando una base `lacaserita_db` vacía e importando el archivo `lacaserita_dbV2_actualizada_R86.sql`. El archivo completo solo se importa en una base vacía; sobre una base existente solo se aplica `MIGRACION_R86.sql`.

## Ronda 86 (2026-11-16)
- **La boleta ya muestra el repartidor y el cobro por el delivery.** En el detalle (admin, cajero y repartidor): "Repartidor: <nombre>" (o "Sin asignar" si aún no tiene) y "DELIVERY: S/ X.XX" en los totales. En recojo no salen, porque no hay repartidor ni cobro de delivery.
- **Botón "Seguimiento" en Logística (admin y cajero) y en el detalle del repartidor (solo si es delivery).** Abre una línea de tiempo con la hora de cada cambio de estado del pedido. Admin y cajero ven todo; el repartidor solo cuándo salió, cuándo entregó y cuándo se canceló.
- **El detalle del repartidor ya muestra su boleta y su pedido.** Además de los datos de entrega, ahora se ve la boleta completa (productos, subtotal, IGV, delivery y total).
- **El cliente ve las horas en el detalle de su pedido.** Cada paso de la línea de tiempo (Recibido, En Preparación, En Camino, Entregado) lleva su hora debajo, y hay una sección "Historial de estados" con todos los cambios. También se ve el repartidor asignado y el costo de delivery.
- **Importante:** hay que aplicar `database/MIGRACION_R86.sql` en phpMyAdmin (después de un respaldo) para crear la tabla del historial. Sin ella, los cambios de estado siguen funcionando, pero no se guardan las horas. Los pedidos viejos muestran igual su fecha de creación y su fecha de entrega si ya se entregó.
- **Verificado.** Todo el PHP y JavaScript sin errores, el CSS equilibrado y sin `!important`, y los renders de Logística (admin y cajero), Ventas, repartidor y cliente correctos. El flujo completo se probó en la base de datos de prueba.

## Ronda 85 (2026-11-16)
- **Crear Usuario ya se ve como el registro.** La Contraseña tiene el candado a la izquierda y Confirmar tiene un icono que cambia: gris si está vacío, check verde si coincide, X roja si no coincide. El borde y el mensaje siguen igual.
- **La oferta ya está debajo del stock.** En Nuevo Producto y en Editar Producto, "¿Aplicar oferta especial o descuento?" ahora va después de Costo, Unidad, Stock inicial y Stock mínimo, y antes de la Subcategoría.
- **El porcentaje ya sale en Nuevo Producto.** Al marcar la oferta y escribir los dos precios, aparece el "¡X% DE DESCUENTO!" igual que en Editar. Además el modal Nuevo Producto ahora abre limpio: si antes marcaste la oferta y cerraste sin guardar, ya no queda marcada con precios viejos.
- **Verificado.** Todo el PHP y JavaScript sin errores, el CSS equilibrado y sin `!important`, y los renders de Productos y Usuarios correctos.

## Ronda 84 (2026-11-16)
- **El candado ya sale en Crear Usuario.** Las contraseñas ahora tienen el candado a la izquierda, igual que en el registro. Además se corrigió un error: si mostrabas la contraseña y cerrabas el modal, al reabrirlo el ojo quedaba en "cerrado" y el campo en texto; ahora al abrir el modal todo vuelve a oculto con el ojo abierto.
- **Los 4 campos ya están en dos columnas.** Costo unitario, Unidad de medida, Stock inicial y Stock mínimo alerta van en dos columnas en Nuevo Producto y en Editar Producto.
- **Ya están las tarjetas de Bajo Stock y Más Vendidos.** Vuelven a Productos, arriba de la tabla. Al hacer clic en una, la tabla se filtra igual que con el desplegable.
- **Verificado.** Todo el PHP y JavaScript sin errores, el CSS equilibrado y sin `!important`, y los renders de Productos y Usuarios correctos.

## Ronda 83 (2026-11-16)
- **El costo unitario ya está fuera de la caja de oferta.** Antes estaba dentro de "¿Aplicar oferta especial o descuento?" y se confundía con el precio de oferta. Ahora es un campo propio debajo de la caja, en Nuevo Producto y en Editar Producto. Se guarda igual y el Kardex sigue llevando el costo real.
- **La tarjeta solitaria de Subcategorías se quitó.** Quedaba una sola tarjeta con el total y sola no tenía sentido. El botón Filtrar ya tiene "Solo activas" y "Solo inactivas".
- **Desactivar ya está en rojo en Subcategorías.** El menú de tres puntos tenía Desactivar en gris; ahora es rojo como en Productos, Proveedores y Usuarios.
- **Confirmar contraseña ahora se ve si coincide.** Antes el icono era un check verde fijo que parecía válido aunque no coincidieran, y en Crear Usuario solo había un texto pequeño. Ahora el icono y el borde del campo cambian: gris si está vacío, verde si coincide, rojo con X si no coincide. Esto vale para el registro y para Crear Usuario.
- **El contacto de la web ya dice lo mismo que Configuración.** La sección "Encuéntranos" y el pie mostraban otro horario y otro teléfono. Ahora el teléfono, la dirección, el horario y el WhatsApp salen de Configuración: si cambias el teléfono o el horario en Configuración, la web cambia sola. El WhatsApp ahora abre el chat con el número configurado.
- **Verificado.** Todo el PHP y JavaScript sin errores, el CSS equilibrado y sin `!important`, y los renders de inicio, Productos, Subcategorías y Usuarios correctos. La base de datos de prueba quedó limpia.

## Ronda 82 (2026-11-16) — Auditoría completa: todo lo que fallaba, corregido
- **El filtro de estado de Logística admin ya funciona.** Era el fallo más grave: al elegir cualquier estado en "Todos los Estados" la página lanzaba un error. La causa era un marcador de base de datos usado dos veces en la misma consulta. Ya está corregido y probado.
- **La X ya es igual a la del login en todos los botones.** Faltaban 36 botones (en Logística, Ventas, Proveedores, POS, Repartidor, tienda y menús): unos no giraban nada, otros giraban el botón entero. Ahora todos tienen el mismo glifo que gira solo, con el círculo quieto, como el login.
- **Ya no queda ningún `alert()` del navegador.** El último estaba en Crear Usuario, al validar la contraseña. Ahora es un aviso de la app, como los demás.
- **Todos los modales de confirmación dicen "Cancelar" igual.** Antes unos decían "Cancelar" y otros "Cerrar", con dos grises distintos. Ahora todos dicen "Cancelar" y se ven igual.
- **Crear un proveedor o un usuario con un dato duplicado ya no da un error 500.** Ahora muestra el mensaje "Ya existe un proveedor con ese RUC" o "El correo ya está registrado", sin romper la página.
- **Ya no hay `filemtime()` en los enlaces de CSS y JavaScript.** Los 28 que quedaban ahora llevan versión fija, para que el navegador no vuelva a mostrar archivos viejos por caché.
- **El pedido y el envío ya no se pueden desincronizar.** Antes solo los controladores los ponían en el mismo estado; ahora el modelo lo hace dentro de la misma operación, así que cualquier cambio deja pedido y envío iguales.
- **Las compras ya actualizan el catálogo.** Antes una compra o reposición podía dejar el stock viejo en la tienda hasta que caducara la caché. Ahora la caché se limpia al registrar la entrada.
- **Se limpió el código muerto.** Se quitaron 6 funciones de PHP, 10 de JavaScript y un archivo que nadie usaba. No cambia nada de lo que se ve, pero el código queda más limpio.
- **Detalles unificados.** El menú de tres puntos del cajero ya mide igual que los demás (18px), los modales de confirmación ya miden todos 440px, y las etiquetas "Código SKU / Referencia" y "Stock Mínimo Alerta" ya dicen lo mismo en todos lados.
- **Verificado.** Todo el PHP y JavaScript sin errores de sintaxis, el CSS equilibrado y sin `!important`, y las pruebas en la base de datos pasaron (filtro de Logística, duplicados, compras, cambio de estado). La base de datos de prueba quedó limpia.

## Ronda 81 (2026-11-16)
- **Costo unitario al registrar un producto.** El modal de Nuevo Producto ahora pide el costo. Antes no lo pedía y el stock inicial quedaba en el Kardex con costo S/ 0.00, así que el inventario valía menos y la ganancia salía inflada. Ahora el costo se guarda en el producto y en el Kardex. También se puede corregir al editar el producto.

## Ronda 80 (2026-11-16)
- **El botón ya dice solo "Registrar Compra".** Antes decía "Registrar Compra en Kardex".
- **La Subcategoría del modal de compra ya es el buscador con ruta.** En la pestaña "Nuevo Producto" ahora se escribe para buscar la subcategoría y se ve el nombre con su ruta, igual que en Editar Producto. Antes era un desplegable simple con solo el nombre.

## Ronda 79 (2026-11-16)
- **El hover vuelve a ser gris.** Se quitó el verde de la ronda anterior: al pasar el cursor sobre una fila ahora se pone gris claro, como antes.
- **El hover ya llega a toda la fila a la vez.** Antes la fila se ponía gris y los 3 puntos llegaban después, como si fueran dos tablas. Ahora el fondo se pone en todas las celdas a la vez, así que la fila entera (incluidos los 3 puntos) cambia al mismo tiempo, al entrar y al salir.

## Ronda 78 (2026-11-16)
- **Menos tarjetas arriba.** En Productos ahora solo quedan 3 (TOTAL, CON SKU y CON BARRAS); en Logística solo 3 (TOTAL PEDIDOS, SIN REPARTIDOR y TOTAL POR COBRAR); en Subcategorías solo 1 (el total). Las que se quitaron ya estaban en los filtros, así que no se pierde nada: el desplegable "Filtrar por" de Productos, los desplegables de Logística y el botón Filtrar de Subcategorías hacen lo mismo.
- **El cajero ya tiene filtro por estado.** En Logística del cajero ahora hay un desplegable "Todos los estados" igual que en admin, así que también se pudieron quitar sus tarjetas.
- **El hover en Productos ya se nota.** Al pasar el cursor sobre una fila ahora se pone verde claro, igual que en el móvil. Antes era un gris casi igual que el blanco y no se veía.

## Ronda 77 (2026-11-16)
- **Desactivar ya es rojo en todos los menús.** En Productos y Usuarios, Desactivar ahora es rojo como en Proveedores. Activar sigue normal. Eliminar ya era rojo en los tres.
- **Los 3 puntos de Proveedores ya son iguales a los demás.** Ahora son los mismos círculos rellenos de Productos y Usuarios.
- **Los modales de Gestión de Usuarios ya tienen los botones equilibrados.** Como el modal de "Vaciar carrito": Cerrar y el botón de confirmar ahora tienen el mismo tamaño. Antes el de confirmar ocupaba casi todo el ancho.
- **La búsqueda de subcategorías ya muestra la ruta con >.** El desplegable muestra el nombre y la ruta (por ejemplo, Frutas — FRESCOS Y PROTEÍNAS > FRUTAS Y VERDURAS) y busca por el nombre y por la ruta.

## Ronda 76 (2026-11-16)
- **El rojo y el gris ya llegan hasta los 3 puntos.** La columna de acciones ya no se ve dividida: el rosa de stock bajo y el gris al pasar el cursor ahora cubren toda la fila, incluidos los 3 puntos.
- **Los modales de confirmar de Productos ya no tienen X y tienen botón Cancelar.** El modal de Inactivar y el de Eliminar producto ahora se ven como el de "Vaciar carrito": sin X, con Cancelar y el botón de confirmar.
- **La tabla de Supervisión ya no se come el contenido.** La tabla de Historial de sesiones y arqueos ahora se puede desplazar en horizontal y se ven todas las columnas, incluida ESTADO.
- **El menú de Proveedores ya es solo Editar, Desactivar y Eliminar.** Se quitó "Ver compras" y se agregó Eliminar, igual que en Productos. Eliminar solo sale si el proveedor no tiene compras; si tiene compras, solo se puede inactivar.

## Ronda 75 (2026-11-16)
- **La X ya es igual a la del login.** En Compras, Productos, Subcategorías, Kardex y Gestión de Usuario, la X de los modales ahora es igual a la del login: el círculo queda quieto y solo gira la X al pasar el cursor. Antes el botón entero giraba y en Subcategorías además crecía.
- **La barra del modal de Banner ya es fina y formal.** El modal de Agregar/Editar Banner mostraba la barra gruesa del navegador. Ahora tiene la misma barra fina y discreta que los demás modales.

## Ronda 74 (2026-11-16)
- **Los modales de confirmar ya no tienen X y tienen botón Cerrar.** En Usuarios (Inactivar y Eliminar), Proveedores y Subcategorías, el modal de confirmar ahora tiene el botón Cerrar junto al de confirmar, sin la X.
- **El botón Desactivar ya sale siempre en Usuarios.** Antes solo salía si el usuario tenía actividad; si no la tenía, solo salía Eliminar. Ahora Desactivar sale para cualquier usuario (menos tu propia cuenta) y Eliminar solo si no tiene actividad.
- **Ya se puede cambiar la contraseña al editar.** Al editar un usuario ahora aparece la casilla "Cambiar contraseña". Al marcarla aparecen los campos con la misma validación que al crear. Sin marcarla, la contraseña no cambia. La contraseña actual no se muestra porque está cifrada, y eso está bien así.
- **El Nuevo Producto de la Compra ya es igual al de Productos.** Ahora tiene Unidad de medida y Stock mínimo, como el modal Registrar Nuevo Producto. Antes quedaba siempre en UND y stock mínimo 5. La diferencia es que en la Compra la cantidad, el costo y el precio de venta vienen de la compra misma.

## Ronda 73 (2026-11-16)
- **El menú de los 3 puntos ya no se sobrepone.** Al abrir el menú, los 3 puntos de las filas de abajo se pintaban por encima del menú. Ahora el menú abierto queda por encima de todas las filas.

## Ronda 72 (2026-11-16)
- **El ojo es igual al del registro.** El ojo de la contraseña en Crear Usuario ahora es igual al del registro desde el login: mismo color y cambia a ojo cerrado cuando se muestra la contraseña.
- **Crear Usuario ya funciona sin recargar.** El botón Crear Usuario no hacía nada al entrar por el menú y había que recargar con F5. Ya está corregido.
- **Sin la columna de Stock Mínimo.** Se quitó esa columna de la tabla de Productos para que se vean los 3 puntos.
- **El rojo de stock bajo llega hasta los 3 puntos.** Antes la columna de acciones quedaba blanca y cortaba el rojo. Ahora el rojo llega hasta el final.
- **El menú de los 3 puntos solo tiene Editar, Desactivar y Eliminar.** Se quitaron Reponer stock y Registrar compra. Si el producto ya se vendió, no sale Eliminar, solo Editar y Desactivar.

## Ronda 71 (2026-11-16)
- **Crear Usuario ya valida la contraseña.** Al crear un usuario ahora aparece la lista de requisitos (mínimo 8 caracteres, 1 mayúscula, 1 número y 1 carácter especial) y cada uno se marca en verde cuando se cumple. Si la contraseña es débil o no coincide con la confirmación, no se guarda y te dice qué falta. Igual que el registro desde el login.

## Ronda 70 (2026-11-16)
- **Los 3 puntos ya se ven.** La columna de acciones seguía sin aparecer porque la tabla tenía un ajuste interno que impedía que la columna quedara fija a la derecha. Ya está corregido y los 3 puntos se ven siempre, con el menú de editar e inactivar.

## Ronda 69 (2026-11-16)
- **Los 3 puntos de acciones ya se ven siempre.** La columna de acciones quedaba fuera de la vista porque la tabla es más ancha que el contenedor. Ahora queda fija a la derecha y siempre se ve.
- **Crear Usuario con ojo en la contraseña.** Los campos de Contraseña y Confirmar Contraseña ahora tienen el ojo para ver lo que se escribe. El botón X del modal también quedó igual al de los demás modales.
- **Nuevo Producto de la compra con imágenes.** Al crear un producto nuevo desde Compras ahora se pueden subir sus imágenes (principal y galería), igual que en el modal Nuevo Producto. El producto ya no queda con la imagen por defecto.
- **Nota:** el registro desde el login ya pedía contraseña y tenía el ojo; solo se actualizó su archivo para que no se vea la versión vieja en caché.

## Ronda 68 (2026-11-16)
- **Barra de desplazamiento del modal.** La barra que se veía a la derecha dentro de los modales (Reposición, Nuevo Producto, Movimiento de Stock) era gruesa y se notaba mucho. Ahora es fina y discreta, con el fondo transparente. El modal se sigue desplazando igual con la rueda del mouse o el dedo.

## Ronda 67 (2026-11-16)
- **El producto ya no sale "undefined".** En "Registrar Compra / Reposición" la lista mostraba "undefined" en vez del nombre, y en "Movimiento & Ajuste de Stock" salía solo "(SKU: PROD-0001)" sin nombre. Era porque el código leía `nombre`, una columna que ya no existe (el nombre del producto es `titulo`). Ahora muestra el nombre real (por ejemplo "Tomate Italiano Seleccionado 1kg").
- **Subcategoría: ahora se ve y se llama igual en todos lados.** El buscador de subcategoría del modal "Registrar Nuevo Producto" no se veía porque el modal lo recortaba cuando el campo quedaba abajo; ahora el desplegable se abre hacia arriba cuando no cabe abajo. Además, la página, el menú y el modal de Compra decían "Categorías" pero el contenido son subcategorías: ahora todos dicen "Subcategorías". La columna "Categoría" de la tabla es el grupo padre y no cambia.
- **Teléfono de Perú validado (proveedores).** El campo aceptaba cualquier cosa (había un número de 17 dígitos). Ahora solo acepta 9 dígitos, tiene que empezar con 9 y se muestra separado cada 3 números ("914 412 241"). Si no cumple, no deja guardar y avisa.
- **Botón de acciones (3 puntos) en Productos y Usuarios.** En Productos no se veía la columna final con el menú de 3 puntos para editar, inactivar o eliminar, y en Usuarios el menú fallaba. Era un error de estilo que rompía esa columna de la tabla; ahora se ve. Regla: si el producto ya se vendió (o tiene movimientos), solo se puede inactivar, no eliminar; si nunca se vendió, sí se puede eliminar. Eliminar solo existe en admin, en cajero no.
- **Configuración guardada en modal.** Al guardar la configuración salía un aviso verde arriba; ahora sale un modal con "Configuración guardada" y un solo botón "Entendido".
- **Pendiente:** no quedó claro a qué barra te refieres con "que la barra no se vea así" (¿la barra de desplazamiento de la tabla, la del modal o la superior?). Dime cuál es y la arreglo.

## Ronda 66 (2026-11-16)
- **Categoría vacía: se muestra la dirección completa.** Al entrar a una categoría sin productos (por ejemplo "Res"), la ruta solo decía "Inicio / Res" porque se construía a partir del primer producto y no había ninguno. Ahora la ruta se construye desde la propia categoría y muestra "Inicio / Frescos y Proteínas / Carnes y Aves / Res". Las categorías con productos no cambian.
- **Historial del repartidor: sin pie de tabla.** El historial son tarjetas, pero abajo aparecía el pie de paginación de las tablas ("Mostrar por página 5" y el número de página). Se quitó el selector "Mostrar por página", la navegación quedó centrada y el pie se oculta cuando todo cabe en una sola página (como en "1 de 1 entregas"). Vale para PC y móvil.
- **Menú contraído: tooltip con el nombre.** Con el menú plegado solo se ven los iconos y había que adivinar qué era cada uno. Ahora al pasar el cursor sobre un icono aparece una etiqueta con su nombre (por ejemplo "Caja POS", "Logística"), en admin, cajero y repartidor. También aparece al enfocar con el teclado.

## Ronda 65 (2026-11-16)
- **Toast de Logística cajero arriba.** La notificación "Estado actualizado correctamente." salía abajo a la derecha; ahora sale arriba a la derecha, como el toast del repartidor y el del carrito.
- **Kebab del cajero fijo.** El menú de los tres puntos se cortaba (la tabla lo recortaba y solo se veía "Ver detalle", sin "Cambiar estado") y su borde quedaba incompleto. Ahora el menú flota por encima de la tabla, se ve completo con su borde, y se abre hacia arriba cuando no cabe abajo. Las acciones funcionan en cualquier fila.
- **Tarjeta repartidor con borde completo.** El borde verde de la tarjeta no llegaba a las esquinas porque el fondo del encabezado lo tapaba; ahora el borde sigue la curva completa, como la tarjeta "Total pedidos".
- **Verificación:** php -l 114/114, node --check 35/35, inline 25/25, CSS balanceado, `!important`=0, `?v=65` en 285 enlaces. Simulación del menú fijo 4/4.

## Ronda 64 (2026-11-16)
- **Repartidor En Ruta sin esquinas comidas (PC).** El pie de la tarjeta "En Ruta" ("Ver detalle" + "Entregado" + "No entregado") no cabia en la tarjeta de ~280px y las esquinas se veian comidas. Ahora "Ver detalle" es un boton que ocupa el 100% arriba y "Entregado"/"No entregado" quedan 50/50 abajo (`delivery-card-footer--actions`, solo PC; movil intacto).
- **Cajero: cambiar estado rapido y en cualquier fila.** El boton Guardar quedaba bloqueado mientras el correo del cambio anterior seguia enviandose, asi que no se podia cambiar el estado de otra fila. Ahora al abrir el modal de cualquier fila el boton se re-habilita, y cada guardado usa su propia fila (variables locales), asi no se guarda ni se revierte en la fila equivocada. La fila sigue actualizandose al instante (optimista).
- **Cajero: modal "Actualizar Estado" con nota del cliente (como el admin).** El modal ahora muestra la nota del cliente / sugerencias (solo lectura) y, si el estado es Cancelado, pide el motivo de la cancelación (obligatorio, se envia al correo). La bandeja trae la observacion del pedido.
- **Repartidor: notificacion como toast pequeno.** La notificacion "Entrega actualizada: En Ruta" ya no sale como un banner a lo ancho arriba; ahora es un toast flotante (tarjeta blanca con icono y X, arriba a la derecha, se cierra solo a los 4 s), como el del carrito.
- **Cajero Logistica: tarjeta "Listos para envío".** El admin tenia 10 tarjetas y el cajero 9. Ahora el cajero tambien tiene "Listos para envío" (con su conteo y su filtro), y "En ruta / asignados" dice solo "En ruta", igual que en admin.
- **Verificación:** php -l 114/114, node --check 35/35, inline 25/25, CSS balanceado, `!important`=0, `?v=64` en 285 enlaces. Prueba en MariaDB: la bandeja trae la observacion y el cambio Listo para Envio -> En Camino sincroniza pedido y envio. Render de la bandeja 8/8.

## Ronda 63 (2026-11-16)

### 1. Notificación de Logística del cajero con el diseño del toast del carrito
- **Problema:** al cambiar el estado, la notificación salía como una barra verde sólida con solo el texto ("Estado actualizado correctamente."), distinta al toast del carrito ("¡Agregado al carrito!"), que es una tarjeta blanca con icono, título y X.
- **Cambios:** `.cl-toast` (`Styles/Vistas/Cajero/logistica.css`) ahora es tarjeta blanca con borde, radio y sombra iguales al toast del carrito, con icono (check verde en círculo claro; X roja en error), título y botón X para cerrar. `showToast()` (`Scripts/logistica-cajero.js`) arma esa estructura (el mensaje se pone con `textContent`, sin HTML) y mantiene el auto-cierre a los 3500 ms.
- **Verificación:** `node --check` OK; CSS balanceado; `!important` = 0.

### 2. El cajero ya puede asignar repartidor en Logística
- **Problema:** el menú de los tres puntos del cajero solo tenía "Cambiar estado" y "Ver detalle"; no había forma de asignar repartidor, y sin repartidor el estado "En Camino" quedaba bloqueado ("asigna repartidor").
- **Cambios:** nueva opción "Asignar repartidor" en el menú, solo para delivery en "Listo para Envío" (misma regla que el admin, QA-186). Nuevo modal con la lista de repartidores (solo rol repartidor activo, QA-206) y botón "Guardar asignación". Nueva acción `logistica_asignar_cajero` en el controlador del cajero (valida rol cajero, CSRF, delivery y estado; el modelo valida que el destino tenga rol repartidor, QA-43) y ruta en `index.php`. Al asignar, la fila queda marcada con repartidor para que "En Camino" se habilite.
- **Verificación:** probado en base de datos real — asignar a un admin es rechazado, asignar al repartidor guarda el repartidor y habilita "En Camino"; el render de la bandeja muestra el botón y el modal con el select.

### 3. Repartidor: "Ver detalle" y "Tomar pedido" bien distribuidos en PC
- **Problema:** en la tarjeta de pedidos disponibles, "Ver detalle" era solo un texto pequeño y el botón "Tomar pedido" ocupaba casi todo el ancho; no estaban distribuidos correctamente en PC.
- **Cambios:** "Ver detalle" ahora es un botón (enlace al detalle del pedido) y en PC los dos botones reparten el ancho por igual (50/50). En móvil no se cambió nada: el pie sigue apilado como estaba (el usuario indicó que el de móvil está bien).

### Verificación general
- php -l OK, node --check OK, bloques inline 25, CSS balanceado, `!important` = 0, `?v=63` en 285 enlaces, 0 scripts locales sin `?v=`.

## Ronda 62 (2026-11-15)

**Modales con X de nuevo (reversión de QA-82, por orden del usuario).** El usuario pidió volver a la X y quitar el botón Cancelar. El modal de Arqueo (`#cashConfirmModal`) y el modal de apertura del POS (`#posAperturaModal`) llevan de nuevo la X arriba y ya no llevan Cancelar (solo Confirmar / Aperturar turno). Las acciones del modal POS pasan a una sola columna. Esto revierte QA-82 solo para estos dos modales; la regla sigue vigente para los demás.

**POS sin turno bloquea el formulario.** Sin turno, el POS dejaba buscar, agregar productos y cobrar aunque el modal no estuviera. Ahora, cuando no hay turno, los paneles del POS quedan atenuados y sin clic (`pos-sin-turno`: `pointer-events:none; opacity:.55`); el banner rojo con "Aperturar turno" sigue activo para abrir el modal. El modal sigue saliendo al cargar.

**Verde neón de Productos (guiándose por Logística).** La tarjeta activa de estadísticas de Productos usaba borde verde claro neón (`#86efac`) y fondo `#f0fdf4`. Ahora lleva borde `#15803d` y fondo blanco, igual que la tarjeta activa de Logística.

**POS sin hamburguesa: sidebar fijo y plegable como las demás vistas.** El POS forzaba el sidebar a cajón oculto y solo se abría con la hamburguesa. Ahora el POS usa el mismo sidebar fijo de escritorio que las demás vistas de cajero (270px, plegable a 72px con "Contraer menú") y sin hamburguesa en escritorio; el encabezado y el contenido se desplazan a la derecha para no quedar bajo el sidebar. En móvil el sidebar sigue siendo un cajón y la hamburguesa sigue.

Verificación: php -l 114/114, node --check 35/35, CSS balanceado, `!important`=0, `?v=62`. Render POS sin turno y Arqueo confirmados (modal + X, sin Cancelar, formulario bloqueado, sidebar + "Contraer menú").

## Ronda 61 (2026-11-15) — Banner del POS en PC, "Stock bajo" fuera, verde neón a verde de marca — HECHO

**POS en PC (corrección):** el banner de apertura rompía el diseño en la computadora (el Resumen quedaba abajo y la tabla a la derecha del banner). Ahora el banner va arriba a todo lo ancho y el POS queda como antes.

**"Stock bajo":** ya no aparece bajo el nombre del producto ni en la computadora ni en el celular, porque la columna de estado y la de stock ya lo muestran.

**Verde neón:** el borde de la tarjeta "PENDIENTES" (y de las demás tarjetas de estadísticas) ya no es verde neón; ahora es el verde de la tienda.

**Categorías vacías (Cerdo y otras):** se revisó y el código está bien: las categorías con productos sí los muestran (Frutas, Pollo, Aceites). Cerdo y otras muestran 0 porque no hay ningún producto de cerdo (ni de res, mariscos, quesos, etc.) cargado en el catálogo. Hay que agregar esos productos desde el admin en Productos.

**Verificación R61:** revisión de PHP 114/114 y de JavaScript 35/35 y 25/25, CSS balanceado, `!important`=0, `?v=61`.

## Ronda 60 (2026-11-15) — Menú activo: fondo gris, letra verde — HECHO

**Corrección:** el fondo del item activo es un tono **gris** (como el "Lácteos" de la captura) y la letra verde, no el fondo verde. Vale para admin, cajero, repartidor y cliente. La barrita naranja sigue en su grosor original.

**Verificación R60:** revisión de PHP 114/114 y de JavaScript 35/35, CSS balanceado, `!important`=0, `?v=60`.

## Ronda 59 (2026-11-15) — POS sin turno: un solo modal que pregunta, menú activo con fondo verde, README actualizado — HECHO

**POS sin turno (corrección):** al entrar a Caja POS sin turno aparecían dos modales a la vez (apertura y escáner). Ahora solo aparece el de apertura, y su texto explica y pregunta: "No puedes vender en Caja POS porque aún no has aperturado el turno. ¿Quieres aperturar el turno ahora?" El modal del escáner ya no se abre sin turno.

**Menú activo (corrección):** no era la línea más gruesa. Ahora el item activo lleva un **fondo verde claro** alrededor (como en la captura del usuario) y la barrita naranja vuelve a su grosor original. Vale para admin, cajero, repartidor y cliente.

**README:** se actualizó con los criterios vigentes (por ejemplo, Plin ya no existe: los pagos online son Yape, tarjeta y efectivo). Así no se vuelven a reportar correcciones que ya están hechas.

**Verificación R59:** revisión de PHP 114/114 y de JavaScript 35/35 y 25/25, CSS balanceado, `!important`=0, `?v=59`.

## Ronda 58 (2026-11-15) — El item activo del menú se distingue a simple vista — HECHO (QA-215)

**Problema:** no se distinguía qué opción del menú estaba activa: la barrita naranja era muy fina (3x20px).

**Arreglo:** la barrita naranja del item activo (y del hover) ahora es más gruesa y alta (**5x28px**) en todos los menús: administrador, cajero, repartidor y cliente. El activo sigue siendo solo el texto en verde + la barrita naranja, sin caja de fondo.

**Verificación R58:** CSS balanceado, `!important`=0, `?v=58`.

## Ronda 57 (2026-11-15) — Productos móvil, POS sin turno, Arqueo y Dashboard — HECHO

**Productos en el celular:** la barra de búsqueda se veía gigante y el "Stock bajo" aparecía dos veces (bajo el nombre y en la columna de estado). Ahora la búsqueda tiene su tamaño normal y en el celular ya no se repite el "Stock bajo" (en la computadora se mantiene igual).

**Menú del POS:** el botón del menú estaba a la derecha; ahora está a la izquierda, como en las demás vistas.

**Caja abierta:** cuando el turno ya está abierto, el botón dice **"Ir a Caja POS"** (antes decía "Abrir Caja POS" aunque ya estaba abierta).

**Observación del cierre:** ya no es obligatorio escribir una observación para cerrar la caja; es opcional.

**Modales de apertura y cierre:** ya no tienen la X arriba; ahora tienen dos botones: **Cancelar** y **Confirmar** (Aperturar turno / Cerrar caja).

**Dashboard:** había dos botones que hacían lo mismo (abrir la caja); ahora queda solo uno, "Aperturar Turno".

**Entrar a Caja POS sin haber abierto:** antes te llevaba al Dashboard; ahora el modal de apertura aparece en la misma pestaña de Caja POS, con el fondo inicial para escribir y el botón "Aperturar turno". Al abrir, quedas dentro del POS.

**Colores:** Aperturar va en verde y Cerrar en rojo.

**Verificación R57:** revisión de PHP 114/114 y de JavaScript 35/35 y 25/25, CSS balanceado, `!important`=0, `?v=58`.

## Ronda 56 (2026-11-08) — El menú de cada pedido se abre hacia arriba (encima de la tabla) — HECHO (QA-204 resto)

**Aclaración del usuario:** el video no era de saltos. El problema es que al pulsar los tres puntos de un pedido ("Cambiar estado" / "Ver detalle"), el menú salía por DEBAJO de la tabla (hacia la paginación) y debe salir ENCIMA (sobre la tabla).

**Causa:** el menú solo se abría hacia arriba si no cabía en la ventana. En la última fila siempre hay paginación debajo, así que la ventana tenía espacio y el menú se abría hacia abajo, saliendo de la tabla. En el panel del administrador pasaba lo mismo (siempre hacia abajo).

**Arreglo (cajero y admin):** ahora el menú mide el espacio que queda DENTRO de la tabla. Si no cabe hacia abajo sin salirse de la tabla, se abre hacia arriba, sobre las filas. Así el menú siempre queda encima de la tabla, nunca debajo. Verificado con una simulación: en la última fila, antes se abría abajo y ahora se abre arriba.

**Verificación R56:** revisión de JavaScript 35/35 y 25/25, CSS balanceado, `!important`=0, `?v=56` en 285 enlaces. La revisión de PHP (php -l) queda pendiente porque la máquina virtual está reinstalando PHP.

## Ronda 55 (2026-11-08) — Cajero: las vistas ya no saltan al cambiar (Productos y Logística) — HECHO (QA-204 cajero)

**Qué mostró el usuario (video):** al pasar de Productos a Logística y al cargar las tablas, las vistas saltaban y las filas se solapaban.

**Causas y arreglos:** (1) Productos y Logística cargaban su CSS y su JavaScript con una versión que cambiaba según la fecha del archivo (`filemtime()`); el navegador podía servir una versión vieja y la vista se dibujaba mal. Ahora usan versión fija (`?v=55`), igual que el resto. (2) En Productos, al cargar se veían los 34 productos y un instante después el paginador ocultaba 24 para dejar solo 10 por página: ese era el salto. Ahora el servidor ya entrega solo la primera página visible (las demás filas vienen ocultas desde el inicio) y al cargar no se mueve nada. Verificado: 10 productos visibles al cargar y 10 después, sin salto.

**Verificación R55:** revisión de JavaScript 25/25, CSS balanceado, `!important`=0, `?v=55` en 283 enlaces. La revisión de PHP (php -l) queda pendiente porque la máquina virtual está reinstalando PHP.

## Ronda 54 (2026-11-08) — Caja: el número de caja ya no es el del usuario y el fondo inicial se corrige en el modal — HECHO (QA-213, QA-214)

**Qué pidió el usuario:** (1) "¿por qué sale caja -3 si es la primera? no debe de ser así" (con captura del historial de turnos mostrando "CAJA-CJ-3"); (2) "no me deja ingresar fondo inicial" (con captura del modal "Aperturar turno de caja" mostrando "FONDO INICIAL S/ 0.00").

**QA-213 — Caja "CAJA-CJ-3":** el "-3" no era el número de la caja, era el número del usuario Cajero (usuario 3). El sistema armaba el nombre de la caja con el id del usuario, por eso siempre salía "CAJA-CJ-3" aunque fuera la primera caja. **Arreglo: ahora la caja es "CAJA-01"** (la única caja física de la tienda, el mismo nombre que usa el administrador). El cajero queda registrado por su nombre y fecha, no por el número. Las sesiones viejas seguirán mostrando "CAJA-CJ-3" en el historial porque ya quedaron guardadas así; las nuevas dirán "CAJA-01".

**QA-214 — Fondo inicial:** el modal de confirmación mostraba el fondo inicial ("S/ 0.00") pero era solo texto, no se podía escribir ahí; el monto se escribía en el formulario de la página antes de pulsar "Aperturar Turno". **Arreglo: ahora el "Fondo inicial" del modal es un campo editable.** Si ves "S/ 0.00", puedes escribir ahí mismo el monto (por ejemplo 100) y al pulsar "Aperturar turno" se abre la caja con ese fondo. Verificado: escribir 150 en el modal envía 150 al servidor.

**Verificación R54:** node --check del código del modal 1/1, CSS balanceado, `!important`=0, `?v=54` en 283 enlaces. La revisión de PHP (php -l) queda pendiente porque la máquina virtual está reinstalando PHP; el cambio es de una línea y el código del modal ya pasó la revisión de JavaScript.

## Ronda 53 (2026-11-08) — Logística (cajero): se corrige el encabezado que quedó en medio de la tabla y el menú que se cortaba — HECHO (QA-204 resto)

**Qué pidió el usuario:** "ARREGLA ESE ERROR. El encabezado y el de ver estado" (con capturas: el encabezado de la tabla aparecía en medio de la tabla, con el pedido #00035 cortado por encima, y el menú "Cambiar estado" se cortaba abajo a la derecha).

**Causa del encabezado:** el encabezado fijo que puse en la ronda anterior (`position: sticky`) no funciona bien dentro de esta tabla porque el contenedor tiene desplazamiento horizontal; el navegador lo dibujaba en medio de la tabla en vez de arriba. **Arreglo: se quitó el encabezado fijo por completo** y el encabezado vuelve a su lugar, arriba de la tabla, como siempre. El arreglo de la ronda anterior para que ningún pedido desaparezca de la tabla se mantiene (ese sí estaba bien).

**Causa del menú "Cambiar estado":** el menú del botón de tres puntos siempre se abría hacia abajo; en la última fila de la tabla no cabía y se cortaba. **Arreglo: ahora, cuando el botón está cerca del borde inferior de la pantalla, el menú se abre hacia arriba** (por encima del botón), para que se vean las dos opciones completas ("Cambiar estado" y "Ver detalle").

**Verificación R53:** php -l 114/114, node --check 35/35, bloques inline 25/25, CSS balanceado, `!important`=0, `?v=53` en 283 enlaces. Vista renderizada con los 5 pedidos del usuario (#00035, #00036, #00034, #00038, #00037): encabezado antes de la primera fila, 5 filas, columnas correctas. Lógica del menú comprobada: con espacio abajo se abre abajo; sin espacio, se abre arriba.

## Ronda 52 (2026-11-08) — Logística (cajero): el estado ya no queda por debajo — HECHO (QA-204 resto)

**Qué pidió el usuario:** "arregla eso, el estado esta por debajo" (con capturas de Logística y Despacho) y luego "REALIZALO". En su captura faltaba el pedido #00035 en la tabla (solo se veían #00036 y #00034) y no se veía el encabezado de la tabla.

**Causa:** al cambiar el estado de un pedido (o al filtrar), la tabla ocultaba la fila que no coincidía con el filtro y confiaba en que el paginador volviera a mostrar las demás. Si el paginador no corría en ese momento, la fila se quedaba oculta y el pedido "desaparecía" de la tabla aunque seguía contado arriba (Total pedidos: 3). Se reprodujo el caso exacto en pruebas: con la lógica anterior, el pedido #00035 quedaba oculto; con el arreglo, los tres pedidos se ven siempre.

**Arreglo:** (1) ahora la fila que coincide con el filtro se muestra siempre de forma explícita, sin depender del paginador; (2) el encabezado de la tabla (N.° pedido, Fecha, Cliente, Entrega, Pago, Total, Tiempo, Estado, Acciones) queda fijo al bajar por la lista, para que el ESTADO siempre se vea con su columna y no quede "por debajo". Sin cambiar el diseño ni los colores.

**Verificación R52:** php -l 114/114, node --check 35/35, bloques inline 25/25, CSS balanceado, `!important`=0, `?v=52` en 283 enlaces. Prueba del filtro reproducida en Node (antes: solo se veían 36 y 34; ahora: 35, 36 y 34). Vista renderizada con los 3 pedidos del usuario: 3 filas, encabezado Estado y estados Pendiente/En Ruta presentes.

## Ronda 51 (2026-11-08) — POS: Yape verificado, tarjeta directo a confirmar y 'Efectivo' en el dashboard — HECHO (QA-210, QA-211, QA-212)

**Qué pidió el usuario (con capturas del POS y del Dashboard de caja):** (1) no le permitía pagar con Yape: puso S/ 3.80 en Yape y la confirmación mostraba TARJETA; (2) en tarjeta no es necesario pedir el formulario de ingresar los últimos dígitos, debe ir directo a la confirmación; (3) en el Dashboard de caja, la columna MÉTODO de "Últimas Ventas del Turno" decía "Pago en efectivo al recibir" y se supone que el pago debe estar en efectivo.

**QA-210 — Yape en POS (verificado, sin cambio de código):** se probó el cobro completo en MariaDB real: una venta POS con Yape + código de operación verificado se registra bien, con método Yape (`id_metodo=2`) y el ticket dice YAPE; sin código, el sistema rechaza la venta como debe ser (la verificación Yape del cajero sigue vigente: el cajero verifica el abono en su app Yape e ingresa el código en el modal). El modal de Yape, el campo del código y su botón están presentes y bien conectados en la pantalla. Lo más probable es que en esa venta no se completó el paso del código en el modal Yape, por eso no avanzó y se terminó cobrando por otro método. Si al probar Yape en su PC le vuelve a fallar, que me diga qué mensaje le sale al poner el código.

**QA-211 — Tarjeta directo a confirmar (sin formulario):** se quitó de la confirmación de venta el cuadro de verificación de tarjeta: ya no aparecen el checkbox "Verifiqué la tarjeta en el terminal" ni el campo "Comprobante / últimos 4". Ahora, al cobrar con tarjeta, la confirmación muestra el resumen y el botón Confirmar, y listo. El cajero sigue verificando la tarjeta en el terminal físico como siempre; el botón Confirmar es la confirmación. También se quitó el bloqueo del servidor que exigía ese checkbox. Verificado en MariaDB: una venta con tarjeta sin checkbox se registra bien (`id_metodo=4`) y queda anotado "Tarjeta verificada en terminal por cajero".

**QA-212 — 'Efectivo' en el Dashboard de caja:** la venta POS pagada en efectivo en el mostrador mostraba "Pago en efectivo al recibir" porque ese es el nombre del método en la base de datos, que es el nombre correcto para el checkout online (pago contra entrega). En el POS ya se pagó, así que ahora el Dashboard y el Historial del cajero muestran "Efectivo" para esas ventas. El nombre en la base de datos no se tocó: el checkout online sigue diciendo "Pago en efectivo al recibir". Verificado en MariaDB: efectivo → "Efectivo", Yape → "Yape", tarjeta → "Tarjeta de crédito / débito".

**Verificación R51:** php -l 114/114, node --check 35/35, bloques inline 25/25, CSS balanceado, `!important`=0, `?v=51` en 283 enlaces, 0 scripts locales sin versión. Pruebas en MariaDB real: Yape OK, tarjeta sin checkbox OK, Yape sin código rechaza OK; datos de prueba borrados y stock restaurado.

## Ronda 50 (2026-11-08) — Saltos al cambiar de vista en admin — HECHO (QA-204)

**Causa:** las vistas Usuarios, Banners y Carrusel y Proveedores tenían su código JavaScript dentro de la propia vista. El sistema detecta ese código dentro de la vista y, por seguridad, recarga la página completa al entrar a esas vistas, por eso la página parpadeaba y "saltaba". Las demás vistas (Configuración, Kardex, Logística, Ventas, Dashboard) ya cargaban sin recargar y no saltaban.

**Arreglo:** el código se sacó de las tres vistas a tres archivos JavaScript nuevos (`usuarios_admin.js`, `carrusel_admin.js`, `proveedores_admin.js`) y los datos que necesitan (el token de seguridad, los destinos y banners, los proveedores, productos e historial) ahora viajan en atributos de datos de la vista, sin código dentro de ella. En las tres vistas ya no queda código JavaScript dentro, así que el sistema las carga sin recargar la página, como las demás.

**Verificación:** las tres vistas se probaron renderizándolas de verdad: los datos llegan completos y válidos, no queda código dentro de ninguna, y los archivos nuevos pasan la revisión de sintaxis. La comprobación en vivo (navegar de Usuarios a Banners a Proveedores y ver que no salta) queda para tu PC, porque el navegador de pruebas no alcanza el servidor local de esta máquina. El código es el mismo que funcionaba antes, solo cambió de lugar, así que no debería cambiar nada de lo que hacen esas vistas.

**Verificación:** php -l 114/114, node --check 35/35, bloques inline 25/25, CSS balanceado, !important = 0, ?v=50 en 283 enlaces. ZIP v50: 296 archivos (293 + 3 JS nuevos).

## Ronda 49 (2026-11-08) — Logística: Listo para Envío en cajero, solo repartidores, pill cian, modal Cancelar y tabla instantánea — HECHO (QA-205, QA-206, QA-207, QA-208, QA-209)

**QA-205 — El cajero no veía "Listo para Envío" en Cambiar estado.** El estado existía en admin desde la R42, pero el cajero no lo tenía en ningún lado. Se añadió en 5 archivos: el backend del cajero (`actualizarEstadoLogisticaCajero`, lista de estados permitidos), `pedidoModel::updateEstadoPedido` (ahora acepta "Listo para Envío" y, al cancelar desde ese estado, restaura el stock porque ya estaba descontado al crear el pedido), el mapa de estados y el orden del desplegable en `logistica-cajero.js`, la etiqueta en `bandeja_logistica.php` (antes cualquier estado con "listo" se mostraba como "Listo para Recojo") y el color del badge en `logistica.css`. Verificado en MariaDB: un pedido de prueba pasó de "En Preparación" a "Listo para Envío" en la tabla de pedidos y en la de envíos. Las reglas de asignación siguen iguales: un repartidor solo puede tomar o recibir un pedido cuando está en "Listo para Envío".

**QA-206 — Asignar Repartidor mostraba Admin y Cajero.** `listarRepartidores()` pedía `rol IN ('repartidor','cajero','admin')`; ahora pide solo `rol = 'repartidor'`. Verificado: el desplegable trae solo "Repartidor".

**QA-207 — El punto de "Listo para Envío" era rojo.** El rojo se asocia con Fallido o Cancelado. Ahora es cian (#0891b2), igual que el "listo" del cajero. La fila rosa de "listo" no se tocó.

**QA-208 — El modal de confirmación tenía X y no tenía Cancelar.** En `#delivConfirmModal` (Logística admin) se quitó la X y se añadió el botón "Cancelar" junto a "Sí, Confirmar" (regla QA-82). Es un solo modal compartido para el cambio de estado y la asignación, así que el arreglo cubre todos sus usos. El cajero no tiene modal de confirmación (guarda directo).

**QA-209 — La tabla no se actualizaba rápido al cambiar el estado.** Causa: el servidor envía el aviso por correo (SMTP Gmail) de forma síncrona antes de responder, así que la tabla esperaba segundos a que llegara la respuesta. Ahora la tabla se actualiza AL INSTANTE cuando se confirma el cambio (actualización optimista) y el servidor trabaja en segundo plano; si el servidor responde error, la tabla vuelve al estado anterior y se muestra el error. El correo se sigue enviando igual. Aplicado en admin (`delivery_admin.js`) y en cajero (`logistica-cajero.js`).

**Verificación:** php -l 114/114, node --check 32/32, bloques inline 28/28, CSS balanceado, !important = 0, ?v=49 en 280 enlaces. ZIP v49: 293 archivos.

## Ronda 48 (2026-11-08) — Actualización automática en Logística — HECHO (QA-203)
- **QA-203 (actualización automática):** la vista Logística y Despacho (admin) se actualiza sola cada 30 segundos, sin recargar la página. Un pedido nuevo aparece solo en la tabla y los contadores de arriba se actualizan solos. Nuevo endpoint `delivery_admin_datos` (solo admin) que devuelve los envíos en JSON, y el JavaScript de la vista los pide cada 30 s y vuelve a dibujar la tabla.
- **No interrumpe:** solo actualiza si la pestaña está visible y si no hay ningún modal abierto (para no interrumpir mientras se cambia un estado o se ve un detalle). Los filtros, la búsqueda y la página que el usuario tiene puestos se conservan. Si la petición falla, se conserva lo que se ve y se reintenta en el siguiente ciclo.
- **Verificación hecha (Ronda 48):** el endpoint devuelve JSON válido con todos los campos que usa la tabla; `php -l` 114/114 OK, `node --check` 32/32 OK, 28 bloques inline OK, CSS balanceado, `!important` = 0. `?v=48` en 280 enlaces. ZIP v48: 293 archivos.
## Ronda 47 (2026-11-08) — La línea roja volvía al navegar por el SPA — HECHO (QA-197 resto, causa real)
- **QA-197 (resto, causa real):** la línea roja de Logística no estaba en el CSS de la vista (se quitó en R43) ni era un problema de versión en el enlace de la vista. La causa era el SPA: al cambiar de vista, `admin-spa.js` inyectaba el CSS de Logística con una versión fija (`?v=20261021-1`) que nunca cambia, y el navegador seguía sirviendo el CSS viejo guardado en caché (el que aún tenía la barra). Por eso al recargar la página la línea desaparecía, pero al cambiar de vista y regresar volvía a aparecer.
- **Arreglo:** el SPA ahora lee la versión de su propia etiqueta `<script>` (`?v=NN`) y la usa para los CSS que inyecta, así que siempre carga el CSS fresco de la ronda actual. No hace falta tocarlo en cada ronda.
- **Verificación hecha (Ronda 47):** `php -l` 114/114 OK, `node --check` 32/32 OK, 28 bloques inline OK, CSS balanceado, `!important` = 0. `?v=47` en 280 enlaces. ZIP v47: 293 archivos.
- **Sobre actualizar sin recargar:** la caché del servidor (R46) actualiza el dato en el servidor en cuanto cambia la base de datos, así que la próxima vez que se carga una vista el dato ya viene fresco. La página que ya está abierta no se actualiza sola: hay que recargar o cambiar de vista para ver el dato nuevo, eso es normal. Si se quiere que la página se actualice sola sin recargar, se puede añadir una actualización automática (preguntar al usuario).
## Ronda 46 (2026-11-08) — Caché del servidor en archivos — HECHO (QA-202)
- **QA-202 (caché del servidor):** el usuario eligió el caché del servidor (el que usa la mayoría). Nuevo `Core/Cache.php`: caché en archivos en `cache/` (se crea sola, con `.htaccess` que niega el acceso web). Claves con prefijo (`dash:`, `cat:`, `cfg:`) y subcarpeta por prefijo. Métodos: `get` / `set` (TTL por defecto 300 s, 3600 s para config) / `delete` / `clear(prefijo)` / `clearAll` + helpers `invalidarPedido()`, `invalidarProducto()`, `invalidarJerarquia()`, `invalidarConfig()`. Escritura atómica (temporal + rename). Si la carpeta no se puede escribir, la caché se desactiva sola y la tienda sigue funcionando.
- **Qué se cachea:** dashboard (`obtenerMetricasFinancieras` y `obtenerReporteVentas`), catálogo de productos (`getProductofull` y `getProduct`), distritos, configuración de tienda y operativa, y la jerarquía (momentos, grupos, categorías). Solo datos compartidos, nunca carrito ni pedidos de un usuario.
- **Invalidación:** en los modelos, después del commit y solo si la escritura tuvo éxito. Pedido nuevo, cambio de estado, cancelación, aprobación/rechazo de Yape y venta POS invalidan el dashboard y el catálogo (stock). Producto crear/editar/borrar/activar y reposición invalidan el catálogo. Categoría/grupo invalidan la jerarquía. Configuración invalida la config. Movimiento de caja invalida las métricas. El TTL (5 min / 1 h) es la red de seguridad.
- **Verificación hecha (Ronda 46):** 29/29 pruebas en MariaDB real. Caché básica (set/get/delete/TTL); dashboard y catálogo: la segunda llamada no re-consulta (cache hit); crear/editar/desactivar producto y cancelar pedido invalidan y el dato fresco es el correcto. `php -l` 114/114 OK, `node --check` 32/32 OK, 28 bloques inline OK, CSS balanceado, `!important` = 0. `?v=46` en 280 enlaces. ZIP v46: 293 archivos. Si un dato se ve viejo, borrar la carpeta `cache/`.
## Ronda 45 (2026-11-08) — Drawer del cliente como staff/admin, línea roja y salto al cargar — HECHO (QA-201, QA-197 resto y QA-200 resto)
- **QA-201 (drawer del cliente como staff/admin):** el encabezado móvil del drawer del cliente ahora dice "La Caserita" (antes el nombre del usuario o el panel, p. ej. "cliente"). El perfil va en el pie, como en admin/cajero/repartidor: avatar con la inicial + nombre (enlaza a su perfil) + "Salir". Sin rol: al cliente no se le recalca que es cliente. Se eliminó el botón grande "Cerrar Sesión" y el enlace "Mi Perfil (Rol)" del pie (su función la hace el nombre). El botón de invitado "Iniciar Sesión / Registrarse" queda como está.
- **QA-197 resto (línea roja en Logística):** el código ya no tenía la barra roja (se quitó en R43; no queda ningún `box-shadow: inset` ni `border-left` rojo en los CSS, verificado). Lo que se veía era CSS en caché: `delivery_admin.css` se cargaba con `?v=<?= filemtime(...) ?>` y la fecha no cambiaba entre rondas. Ahora se carga con `?v=45` fijo, igual que todos los demás assets, así el cambio de versión fuerza la descarga nueva.
- **QA-200 resto (salto al cargar la página):** `sidebar-collapse.js` esperaba a `DOMContentLoaded` para aplicar la clase plegado, así que la página se pintaba desplegada y luego el menú saltaba a plegado en cada carga. Ahora se aplica en el acto (síncrono), porque el script va al final del sidebar y `<body>` y el botón ya existen. La transición 0.25s se mantiene (solo anima al pulsar el botón, no al cargar).
- **Verificación hecha (Ronda 45):** `php -l` 113/113 OK, `node --check` 32/32 OK, 28 bloques inline OK, CSS balanceado, `!important` = 0. `?v=45` en 280 enlaces. ZIP v45: 292 archivos.
- **Pendiente (QA-202):** caché para no consultar tanto la BD al navegar (a preguntar al usuario el alcance).
## Ronda 44 (2026-11-08) — Hover igual que activo, logo en los encabezados móviles y arreglo del plegado — HECHO (QA-198 a QA-200)
- **QA-198 (hover igual que activo):** el hover del menú ahora hace lo mismo que el activo: solo texto verde, sin caja ni fondo; la línea naranja vertical indica el ítem. Antes el hover tenía fondo (verde claro #f0fdf4 en personal, gris #f8fafc en admin). Se cambió el `:hover` (fondo transparente + verde + negrita) y el `::before` naranja ahora es compartido (`.sidebar-link.active::before, .sidebar-link:hover::before`). En admin móvil también (bloque QA-193).
- **QA-199 (logo en los encabezados móviles):** el encabezado móvil ahora lleva el logo de La Caserita (`Images/logo.png`, casita blanca, 36px) en vez del icono de usuario, en admin, cajero, repartidor Y cliente (drawer `mobile_sidebar.php`). El texto no cambia (admin/personal: "La Caserita"; cliente: el nombre del usuario). El botón de invitado "Iniciar Sesión / Registrarse" queda como está.
- **QA-200 (plegado sin hueco ni salto):** al plegar, el contenido y la barra superior ahora se mueven juntos a 72px, sin dejar hueco y sin saltar. Causas: (1) en personal la barra superior es `position: fixed` con `left: 270px` fijo: ahora `body:not(.pos-body).sidebar-collapsed .staff-topbar { left: 72px; }`. (2) en admin `.admin-main` tenía `max-width: calc(100vw - 270px)` fijo: ahora en colapso es `calc(100vw - 72px)`. (3) el plegado se anima (transición 0.25s) y los sidebars llevan `overflow-x: hidden` para que el texto no se salga al animar.
- **Verificación hecha (Ronda 44):** `php -l` 113/113 OK, `node --check` 32/32 OK, 28 bloques inline OK, CSS balanceado, `!important` = 0. `?v=44` en 279 enlaces, 0 locales sin versión. ZIP v44: 292 archivos.
## Ronda 43 (2026-11-08) — Camión sólido, "La Caserita" en el encabezado móvil, colores claros en admin móvil, menú plegable, SVGs y limpieza — HECHO (QA-191 a QA-197)
- **QA-191 (camión sólido en Logística):** el icono de Logística y Despacho (admin y cajero) y de Asignados (repartidor) ahora es el camión sólido de Font Awesome (viewBox 0 0 640 512, el mismo de la acción rápida del repartidor). Antes era el camión de trazo fino, que en chico no se reconocía como camión. Va inline con clase `icon-fill` y se rellena con el color del enlace, como los demás iconos del menú.
- **QA-192 (encabezado móvil "La Caserita"):** el encabezado móvil del sidebar dice "La Caserita" en admin, cajero y repartidor (antes: el nombre de quien inició sesión / "Panel ERP (Admin)"). El pie (avatar + nombre + rol + "Salir") no cambia.
- **QA-193 (colores del admin móvil = tema claro):** el sidebar móvil del admin era oscuro (fondo #0f172a, cabecera #090d16, texto blanco, activo teal #5eead4) mientras el de escritorio es claro (fondo blanco, títulos verdes, texto oscuro). Ahora el móvil usa el mismo tema claro: fondo blanco, títulos verdes #15803d, texto #475569, activo verde #166534 con línea naranja, cabecera verde #15803d con "La Caserita" en blanco. El pie también se corrigió (el nombre iba en blanco sobre blanco, invisible; el rol en celeste pálido; ahora nombre #0f172a y rol #64748b como en escritorio). Se hizo con un solo bloque de anulación al final de `styles-users-admin.css` (misma especificidad `html body`, posterior en el archivo) en vez de tocar las reglas viejas dispersas.
- **QA-194 (menú plegable en admin, cajero y repartidor):** el sidebar de escritorio ahora se puede plegar a solo iconos (72px) o desplegar con texto (270px) con el botón "Contraer menú" (chevrons, entre el menú y el pie). El estado se guarda en localStorage (`lacaserita_sidebar_collapsed`) y se mantiene al cambiar de vista o de panel. Solo en escritorio (admin ≥769px, personal ≥851px); en móvil el menú es un cajón y en el POS se abre/cierra con la hamburguesa, así que ahí el botón no se muestra y el plegado no aplica (`body:not(.pos-body)`). Archivos: `Scripts/sidebar-collapse.js` (nuevo, cargado por ambos sidebars) + reglas en `styles-users-admin.css` y `staff_sidebar.css`. Al plegar se ocultan textos, títulos, insignias y el nombre/rol del pie (quedan avatar y "Salir" como icono).
- **QA-195 (Supervisión de caja con el SVG del cajero):** "Supervisión de caja" (admin) usaba un icono `+` en un cuadrado; ahora usa el monitor de "Caja POS" del cajero (el mismo SVG, misma opción = mismo icono).
- **QA-196 (activo del menú: solo texto verde, sin caja):** el ítem activo del menú del personal llevaba fondo verde claro (#dcfce7, una "caja"); ahora es solo texto verde (#15803d) sin fondo, porque la línea naranja vertical ya indica cuál está activo. En admin ya era transparente (sin cambio). En móvil igual (el activo teal del móvil se corrigió en QA-193).
- **QA-197 (sin línea roja en Logística):** se quitó la barra roja vertical de la izquierda de las filas de Logística en admin (`.deliv-row-ready` y `.deliv-row-alert` en `delivery_admin.css`) y en cajero (`.cl-order-row.is-alert td:first-child` en `logistica.css`). El fondo rosa de la fila se mantiene (sigue resaltando listos y demorados, solo sin la barra).
- **Archivos innecesarios eliminados:** 10 parches de un solo uso en `database/` ya aplicados y sustituidos por `schema.sql` + `lacaserita_db_CORREGIDA.sql` (la BD viva del usuario coincide columna por columna con la corregida, verificado contra su `hola.sql`): `import_db.php`, `patch_tables.php`, `update_qr_paths.php`, `update_distritos_chiclayo.php`, `migracion_pedido_pago.php`, `migracion_observacion_cierre.php`, `migracion_distritos_chiclayo.sql`, `migracion_normalizacion_segura.sql`, `migracion_pedido_pago.sql`, `migracion_venta.sql`. Se conservan las migraciones R25/R42, la BD corregida, `schema.sql`, el diagnóstico de solo lectura y el documento SEED.
- **Verificación hecha (Ronda 43):** `php -l` 113/113 OK, `node --check` 32/32 OK (incluye el nuevo `sidebar-collapse.js`), 28 bloques inline OK, CSS balanceado, `!important` = 0. `?v=43` en 278 enlaces, 0 sin versión. ZIP v43: 292 archivos, testzip OK. La BD del usuario (`hola.sql`) ya tiene el ENUM con 'Listo para Envio' (el ALTER funcionó); no hace falta importar la migración.
## Ronda 42 (2026-11-08) — Estado "Listo para envío", rojo en Logística, SVGs iguales, menú hamburguesa estilo cliente y línea naranja en activo — HECHO (QA-186 a QA-190)
- **QA-186 (estado "Listo para envío"):** nuevo estado de delivery: Pendiente → En Preparación → **Listo para envío** → En Ruta → Entregado. Es el estado en que el pedido ya está preparado y listo para que el repartidor lo reciba. Cambios: (1) `envio_delivery.estado_delivery` es ENUM: se agregó 'Listo para Envio' (`database/MIGRACION_R42.sql` para la BD viva, después de respaldo; también en la BD corregida del ZIP y en `la-caserita-corregida-db.sql`); `pedido.estado` es varchar y lo acepta sin cambio. (2) `deliveryModel::listarEnvios(soloDisponibles)` y `tomarEnvioDisponible` ahora filtran `estado_delivery = 'Listo para Envio'` (antes 'Pendiente'): el repartidor solo ve y solo puede tomar pedidos listos. (3) `asignarRepartidor` (admin) solo cuando el pedido está 'Listo para Envio': el controlador lee `obtenerEstadoEnvio()` (nuevo método) y rechaza con 422 si no está listo; el modelo sigue asignando igual. (4) `actualizarEstadoDelivery` (controlador) acepta 'Listo para Envio' en delivery; `sincronizarEstadoPorPedido` lo refleja igual; `pedido.estado` queda 'Listo para Envio' (sin mapeo especial; 'En Ruta' sigue → 'En Camino'). (5) Modal "Cambiar estado": opción 'Listo para Envio' en delivery. (6) Filtro y orden (`rangoEstadoDeliv`: Listo=3, En Ruta=4), tarjeta "LISTOS PARA ENVÍO" con contador (PHP + JS `actualizarContadoresDelivUI`). (7) Textos: `notificacionEmailModel` (normalizar, `obtenerTextoEstado`, visible) y `detalle_pedido.php` (`textoEstadoD`) ya conocen el estado. Verificado en MariaDB real (12/12): no listo no se ve ni se toma; listo se ve, se toma, se asigna; En Ruta OK (pedido 'En Camino'); limpieza 0 pedidos.
- **QA-187 (rojo en Logística para pedidos listos):** la fila con estado 'Listo para Envio' lleva el mismo diseño rojo que la fila demorada (`.deliv-row-ready`: fondo #fff7f7 + barra roja #ef4444) y el punto del estado es rojo (#b91c1c, `.status-pill.listo_para_envio`). Igual que el poco stock en Productos.
- **QA-188 (SVGs iguales en admin y cajero):** el staff usaba otros iconos que el admin para la misma opción. Ahora: Productos usa el paquete del admin (antes una cámara) y Logística y Despacho usa el camión del admin (antes otro camión) en cajero; "Asignados" del repartidor también usa el camión del admin. La regla es: la misma opción lleva el mismo SVG en admin y cajero.
- **QA-189 (menú hamburguesa estilo cliente en repartidor y cajero):** el header móvil del sidebar del personal ahora es verde (#15803d) con icono de usuario + nombre del personal y la X (igual que el drawer del cliente). El fondo del sidebar (avatar + nombre + rol + "Salir") NO se cambió: queda como en la imagen 152 en admin, cajero y repartidor.
- **QA-190 (línea naranja en activo):** el item activo del menú ahora lleva una línea naranja vertical (3x20px, #ea580c, `::before`) a la izquierda, igual que el "Inicio" del menú cliente. En admin (`.admin-sidebar .sidebar-link.active`) y en personal (`.staff-sidebar .sidebar-link.active`, cajero y repartidor); los enlaces llevan `position: relative` para anclarla.
- **Verificación hecha (Ronda 42):** `php -l` 119/119 OK, `node --check` 31/31 OK, 28 bloques inline OK, CSS 54 OK, `!important` = 0, MariaDB 12/12 OK. `?v=42` en 277 enlaces. `AGENTS.md` y `VERSION.txt` actualizados.
## Ronda 41 (2026-11-08) — "Cambiar estado" seguía sin funcionar por caché del JS y "Stock bajo" en el catálogo del cajero — HECHO (QA-184 y QA-185)
- **QA-184 (la causa real de que "Cambiar estado" siguiera sin funcionar):** el arreglo de la R39 (QA-183) estaba bien en el código, pero `Views/Admin/delivery_admin.php` cargaba `Scripts/Vistas/Admin/delivery_admin.js` SIN `?v=`, así que el navegador seguía sirviendo el JS viejo en caché (con el listener roto `[data-deliv-estado]`). El bump `?v=NN` de cada ronda solo actualiza los enlaces que YA tienen `?v=`. Ahora TODOS los `<script src>` locales de Views/ e index.php llevan `?v=41` (37 archivos tocados; 0 scripts locales sin versión) y el bump normal `?v=40` → `?v=41` cubre el resto (277 enlaces). Lección: al tocar un JS, verificar que su `<script src>` lleve `?v=`; si no lo lleva, agregarlo en la misma ronda.
- **QA-185 ("Stock bajo" en el catálogo del cajero, mismo diseño que Productos):** en el catálogo del cajero la fila ya era rosa y el número rojo, pero no tenía la línea de texto. Ahora, cuando el estado no es 'ok', bajo el nombre del producto sale "Stock bajo: X und." en rojo y negrita (`.catalog-stock-low`), igual que la línea `.inv-stock-mobile` de Productos en móvil.
- **Repartidor en "En Preparación" (respuesta al usuario):** SÍ se puede asignar repartidor una vez que el pedido ya está preparado. El botón "Asignar repartidor" sale para todos los pedidos de delivery sin importar el estado; el backend (`deliveryModel::asignarRepartidor`) no restringe por estado y conserva el estado actual (solo lo pone en 'Pendiente' si estaba vacío o 'Asignado'). El flujo es: asignar repartidor → "Cambiar estado" → "En Ruta" (que sí exige repartidor asignado).
- **Verificación hecha (Ronda 41):** `php -l` 119/119 OK, `node --check` 31/31 OK, 28 bloques inline OK, CSS 54 OK, `!important` = 0. `?v=41` en 277 enlaces. `AGENTS.md` y `VERSION.txt` actualizados.
## Ronda 40 (2026-11-08) — El botón del modal de sesión expirada dice "Confirmar" — HECHO (QA-178)
- **QA-178 (refinamiento):** el botón del modal de sesión expirada decía "Iniciar sesión"; ahora dice "Confirmar". Al confirmar redirige al login (`index.php?action=login`), igual que antes. Solo cambia el texto del botón en `Scripts/admin-spa.js::showSessionExpiredModal()`.
- **Verificación hecha (Ronda 40):** `node --check` OK en admin-spa.js, `php -l` OK en index.php. `?v=40` en 240 enlaces. `AGENTS.md` y `VERSION.txt` actualizados.
## Ronda 39 (2026-11-08) — Modal de sesión expirada, recojo sin delivery, encabezados de tablas, rojo de poco stock en móvil y cajero, Guardar abajo y Cambiar estado — HECHO (QA-178 a QA-183)
- **QA-178 (modal de sesión expirada):** al acabarse la sesión (inactividad 30 min, QA-14) el SPA mostraba un toast y redirigía solo a los 2 s. Ahora muestra un modal "Tu sesión expiró / Por inactividad, tu sesión terminó. Vuelve a iniciar sesión para continuar." con un solo botón "Iniciar sesión" que lleva al login. Sin X y sin redirección automática (igual que el modal de error del checkout, QA-110). Se crea una sola vez aunque lleguen varios 401. Solo cubre admin y cajero POS (usan admin-spa.js); el repartidor hace carga completa y el servidor ya lo redirige al login con el mensaje.
- **QA-179 (recojo en tienda sin delivery en el checkout):** con recojo, el panel de efectivo decía "Pagas contra entrega al recibir tu pedido" y "El repartidor llevará el cambio... en tu puerta". Ahora los textos cambian según el tipo de entrega (`actualizarTextosEfectivo()` en checkout.js, se llama al cambiar de opción y al cargar): recojo = "Pagas en tienda al recoger tu pedido" y "Pagas en efectivo en la tienda al recoger tu pedido." (sin el icono del repartidor). Delivery queda igual. La sección de dirección ya se ocultaba con recojo; el horario ya decía "recibir o recoger".
- **QA-180 (encabezados de tablas):** en Logística los encabezados se chocaban (DESTINATARIO / CELULAR con DIRECCIÓN DE ENTREGA, TOTAL A COBRAR con REPARTIDOR ASIGNADO) porque el contenedor tenía `overflow: visible` y la tabla se desbordaba. Ahora `.deliv-table-scroll` tiene `overflow-x: auto`, la tabla `min-width: 920px`, los `th` `line-height: 1.35` (salto a dos líneas limpio) y `.deliv-table .status-pill` vuelve a `white-space: nowrap` (antes `normal`: "Pendiente" se partía en "Pendiente" + "te").
- **QA-181 (rojo de poco stock en móvil y cajero):** (a) catálogo del cajero: `.catalog-row.is-low` era transparente; ahora la fila es `#fff5f5` (hover `#fee2e2`) igual que el inventario del admin (el número ya era rojo). (b) POS: el distintivo solo tenía "disponibles" (verde) o "Agotado" (rojo); ahora con `stock <= stock_minimo` (el mínimo ya viene en los datos) muestra "Stock bajo: X" en rojo. `.pos-stock-badge.low-stock` pasó de ámbar a rojo (`#fee2e2`/`#b91c1c`) en `caja_punto_venta.css` y se agregó la misma regla en `styles-pos.css` (no la tenía). (c) móvil (inventario): la columna de stock se oculta en móvil, así que se agregó una línea `.inv-stock-mobile` ("Stock bajo: X und.", roja) dentro de la celda del producto, visible solo en móvil.
- **QA-182 (Guardar abajo en Configuración):** el botón "Guardar cambios" estaba arriba en el encabezado; ahora va al final del formulario (después del fieldset, en `.cfg-form-actions`, a la derecha). Mismo `id="cfgSaveBtn"` para que el JS que lo muestra/oculta en modo edición siga funcionando; al estar dentro del form ya no lleva `form="cfgForm"`.
- **QA-183 (Cambiar estado no mostraba su modal, Logística):** el listener delegado buscaba `[data-deliv-estado]`, un atributo que el botón NO tiene (tiene `data-deliv-envio`): el clic no hacía nada y el modal `#modalEstado` nunca se abría. Ahora el botón lleva también `data-deliv-pedido` y el listener busca por ahí (el id_pedido es único; el id_envio es 0 en todos los recojos y no sirve para distinguirlos). El modal y el backend ya manejaban recojo (título y opciones propias, estados permitidos según id_envio).
- **Verificación hecha (Ronda 39):** `php -l` 119/119 OK, `node --check` 31/31 OK, 28 bloques inline OK, CSS 54 OK, `!important` = 0. `?v=39` en 240 enlaces. `AGENTS.md` y `VERSION.txt` actualizados.
## Ronda 38 (2026-11-08) — Al cambiar de vista el contenido se solapaba — HECHO (QA-177)
- **QA-177 (SPA solapado al cambiar de vista, admin y cajero POS):** al cambiar de una vista a otra (Reportes → Ventas → Reportes → Supervisión de caja...) el contenido se veía roto/solapado: la vista anterior sin estilos encima de la nueva. Causa: `Scripts/admin-spa.js::loadModule()` llamaba a `ensureModuleStyles()` al INICIO, y esa función quita la hoja de estilos de la vista anterior de inmediato, mientras su contenido seguía visible (el fade-out `admin-main-transition` es de 0.12s y el AJAX en localhost es rápido). La vista vieja quedaba sin estilos y se veía rota/solapada con la nueva. Arreglo: (1) el cambio de estilos ahora se hace en `.done()`, DESPUÉS de `$container.empty().append()` (contenido viejo ya fuera del DOM, nuevo todavía invisible) y antes de mostrar la vista; (2) cada navegación lleva un número de secuencia (`SPA._navSeq`): si el usuario hace clic rápido, las respuestas AJAX viejas se descartan y no pisan la vista nueva; el `.fail()` también respeta la secuencia. (3) `admin-spa.js` se cargaba SIN `?v=` en las 16 vistas que lo usan, así que el navegador podía servir el archivo viejo en caché: ahora lleva `?v=38` en las 16.
- **Repartidor:** su panel (`Views/Repartidor/panel.php`) NO usa el SPA: las pestañas son `?tab=assigned/available/history` resueltas en el servidor (PHP `if/elseif`, una sola pestaña por petición, carga completa de página). No tiene el solapado ni necesita cambio.
- **Verificación hecha (Ronda 38):** `php -l` 119/119 OK, `node --check` 31/31 OK, 28 bloques inline OK, CSS 54 OK, `!important` = 0. `?v=38` en 240 enlaces (224 + 16 de admin-spa.js). `AGENTS.md` y `VERSION.txt` actualizados.
## Ronda 37 (2026-11-08) — El dashboard del admin ya no da HTTP 500 — HECHO (QA-176)
- **QA-176 (dashboard_ganancias 500):** al entrar como admin salía "Esta página no funciona / HTTP ERROR 500". Causa: `Models/reportesModel.php::obtenerMetricasFinancieras()` (consulta 5, Ventas por Método de Pago) usaba la columna `pedido.metodo_pago` (texto), que se eliminó en la RONDA 25 (QA-142, ahora es `id_metodo` FK a `metodo_pago`). En la BD corregida esa columna no existe y la consulta fallaba con "ERROR 1054 Unknown column 'metodo_pago'" (reproducido en MariaDB). Arreglo: el nombre del método ahora se lee de la tabla `metodo_pago` con LEFT JOIN sobre `id_metodo`; si `id_metodo` es NULL, cae a 'Efectivo' (dashboard) o 'Sin método' (reporte). La misma columna se usaba en `obtenerReporteVentas()` (porMetodo) y se arregló igual. Verificado en MariaDB real con 3 pedidos de prueba (tarjeta S/ 25, efectivo S/ 15, sin método S/ 8): ambas consultas devuelven los totales correctos; los pedidos de prueba se borraron y la BD quedó en 0 pedidos.
- **Verificación hecha (Ronda 37):** `php -l` 119/119 OK, `node --check` 31/31 OK, 28 bloques inline OK, CSS 54 OK, `!important` = 0. `?v=37` en 224 enlaces. `AGENTS.md` y `VERSION.txt` actualizados.
- **Verificación por roles (QA-176, a pedido del usuario "de una vez para cajero, repartidor, admin y todas las vistas"):** se probaron 32 métodos de lectura contra la BD v3 real en MariaDB (admin: dashboard métricas/valorización, reporte ventas, listar pedidos, bandeja, verificación pagos, kardex, productos, stock bajo; cajero: catálogo POS, buscar producto, historial ventas, sesión activa/empleado, historial sesiones, movimientos/resumen caja; repartidor: listar envíos, repartidores, envíos disponibles; inventario, categorías, proveedores). Resultado: 32/32 OK, 0 fallos. Además se revisaron TODAS las columnas eliminadas en R25 en Models/Controllers/Views: no queda ninguna referencia SQL a ellas. La única consulta rota era la del dashboard (QA-176, ya arreglada en esta ronda). No hizo falta más código: el ZIP v37 ya trae el arreglo para los tres roles.

- **QA-175 (pedidos que se "aprobaban" con cualquier estado):** cuando el pago con tarjeta se cancelaba o se rechazaba SIN payment_id (el usuario cerraba el checkout o la tarjeta se rechazaba antes de crear el pago), el pedido quedaba Pendiente como si fuera una compra válida. Causa: en `mercadopagoRetorno` solo se cancelaba el pedido si `pasarela_status` era 'pending', pero un pedido recién creado tiene `pasarela_status` NULL, así que nunca se cancelaba. Arreglo: ahora se cancela si es un pedido de pasarela (tiene `pasarela_preference_id`), sigue Pendiente y el pago nunca se aprobó (`pasarela_status` distinto de 'approved'). Un pedido ya aprobado por MercadoPago NO se cancela, y un pedido de Yape/efectivo tampoco se toca. Verificado con 5 casos.
- **HTTPS en local (lo pidió el usuario):** el código ya detecta HTTPS solo (`MercadoPagoService::getBaseUrl()` usa `$_SERVER['HTTPS']`), así que al entrar por `https://localhost/...` las URLs de retorno y webhook salen con HTTPS y la tokenización local funciona. Para activar HTTPS en XAMPP: en el Panel de XAMPP detener Apache, abrir `C:\xampp\apache\conf\httpd.conf` y quitar el `#` de `LoadModule ssl_module modules/mod_ssl.so` y de `Include conf/extra/httpd-ssl.conf` (en XAMPP reciente ya vienen sin `#`), iniciar Apache y entrar a `https://localhost/...`; el navegador avisa por el certificado autofirmado (es normal en local) y se acepta con "Avanzado > Continuar". El webhook de MercadoPago NO llega a localhost (no es público), así que la confirmación/cancelación depende del retorno del navegador.
- **Verificación hecha (Ronda 36):** `php -l` 119/119 OK, `node --check` 31/31 OK, 28 bloques inline OK, CSS 54 OK, `!important` = 0. `?v=36` en 224 enlaces. `AGENTS.md` y `VERSION.txt` actualizados.

- **QA-173 (tarjeta, el error era el HTTPS):** la tarjeta de pruebas 4009 1753 3280 6176 (APRO) seguía fallando y el modal ahora SÍ mostró el motivo real: "MercadoPago.js - Your payment cannot be processed because the website contains credit card data and is not using a secure connection. SSL certificate is required to operate." MercadoPago.js EXIGE HTTPS para tokenizar los datos de la tarjeta y el localhost es HTTP, así que el SDK rechaza el createCardToken. Arreglo: si la página es HTTP, se omite la tokenización local y el pago se hace en la página SEGURA de MercadoPago (Checkout Pro, que es HTTPS), donde la tarjeta se valida y se cobra con cualquier estado (APRO, OTHE, etc.). La tarjeta NUNCA se envía al servidor propio (los campos no tienen name) y en producción (HTTPS) la tokenización local sigue funcionando igual que antes.
- **QA-174 (detalle del pedido):** el usuario pidió que en el DETALLE del pedido también se diga POR QUÉ está pendiente, igual que el ticket. Ahora, cuando el estado es Pendiente, debajo de la fecha aparece: "Tu compra ya está registrada. La tienda aún no prepara tu pedido."
- **Verificación hecha (Ronda 35):** `php -l` 119/119 OK, `node --check` 31/31 OK, 28 bloques inline OK, CSS 54 OK, `!important` = 0. `?v=35` en 224 enlaces. `AGENTS.md` y `VERSION.txt` actualizados.

- **QA-171 (ticket, el usuario lo afinó):** el ticket decía "Pendiente" y el usuario primero pidió que dijera "Registrado", pero luego lo afinó: MEJOR que quede "Pendiente" pero que el mensaje diga que la tienda aún no prepara el pedido Y que la compra ya está registrada. El ticket ahora muestra el distintivo "Pendiente" (sin cambiar) y el mensaje "Tu compra ya está registrada. La tienda aún no prepara tu pedido." Solo cambió el mensaje del ticket; el estado en la base sigue siendo 'Pendiente' (la tienda lo acepta después) y el detalle/historial del cliente siguen diciendo "Pendiente".
- **QA-172 (tarjeta, la tokenización fallaba):** la tarjeta de pruebas 4009 1753 3280 6176 (APRO, 11/30) no se validaba y el modal solo decía el mensaje genérico. Causa: MercadoPago valida los estados de la tarjeta (APRO, OTHE, CONT, etc.) según el titular y EXIGE el documento de identidad al tokenizar en Perú; el `createCardToken` no enviaba ningún documento. Arreglo: el controlador del checkout ahora lee el DNI y el tipo de documento del cliente (`usuario.dni`, `usuario.tipo_documento`) y los pasa a la vista como `window.MP_DOC_TYPE` / `window.MP_DOC_NUMBER`; si el cliente no tiene DNI registrado, se usa el documento de prueba de MercadoPago (123456789, el que usa la tarjeta APRO en sandbox). `tokenizarTarjeta` ahora envía `identificationType` e `identificationNumber` en `createCardToken`. Además, si el SDK devuelve un error sin `cause` ni `message`, el modal ahora muestra el error como texto/JSON para poder diagnosticarlo (antes quedaba vacío y solo salía el mensaje genérico).
- **Verificación hecha (Ronda 34):** `php -l` 119/119 OK, `node --check` 31/31 OK, 28 bloques inline OK, CSS 54 OK, `!important` = 0. `?v=34` en 224 enlaces. `AGENTS.md` y `VERSION.txt` actualizados.

- **Corrección del usuario (el botón sobraba):** la Ronda 32 agregó un botón "Aprobar todos" en Verificación de pagos, pero el usuario aclaró que es un DEMO y EL SISTEMA aprueba solo (simulador QA-168); el administrador NO tiene que aprobar nada, ni uno por uno ni todos de una vez. Se ELIMINÓ el botón, su JavaScript, el método del controlador y la ruta. La aprobación individual por pago (los botones Aprobar/Rechazar que ya existían) queda, solo se usa si el simulador está apagado o para pagos viejos que quedaron pendientes.
- **QA-170 (reglas del simulador, confirmadas por el usuario):** NO se ponen etiquetas ni cosas que digan "DEMO" en la tienda. El código **000000 = sin saldo → CANCELA** el pedido (se rechaza el pago, el pedido se cancela y el stock se restaura). **CUALQUIER OTRO código = con saldo → APRUEBA** el pago (el pedido queda Pendiente + pagado para que el administrador lo acepte). Nadie hace clic para aprobar: el sistema lo valida solo al crear el pedido. El simulador sigue en el controlador (QA-168) y se apaga con `YAPE_SIMULADOR=false` en el `.env`.
- **Verificación hecha (Ronda 33):** `php -l` 119/119 OK, `node --check` 31/31 OK, 27 bloques inline OK, CSS 54 OK, `!important` = 0. Grep confirma que no queda nada de "aprobar todos" en el código. `?v=33` en 224 enlaces. `AGENTS.md` y `VERSION.txt` actualizados.

- **Culqi NO se integra (decisión del usuario):** el usuario no se va a registrar como persona con negocio (sin RUC) y no quiere Culqi. Se ABANDONÓ la integración Culqi (no se escribió código Culqi). La validación automática de Yape se hace con un SIMULADOR de códigos de prueba, no con una pasarela real. El terminal físico CulqiFull queda para la Fase 2, como ya decidió.
- **QA-168 (simulador Yape, solo en el ecommerce; el POS no cambia):** el código de aprobación de 6 dígitos se valida automáticamente al crear el pedido. SOLO hay un código especial: **000000 = el número NO tiene saldo** → se rechaza el pago (el pedido se cancela y el stock se restaura) y el cliente ve el error "la cuenta no tiene saldo suficiente". **CUALQUIER OTRO código = el número TIENE saldo** → se aprueba el pago (el pedido queda "Pendiente" para que el administrador lo acepte, igual que un pago con tarjeta confirmado por MercadoPago). No hay un código 123456 especial: cualquier código distinto de 000000 pasa como si tuviera saldo y confirma la venta. El simulador se apaga con `YAPE_SIMULADOR=false` en el `.env` (entonces todos los pagos Yape quedan pendientes y el administrador los aprueba a mano, como antes). Es un doble de prueba, NO una consulta real de saldo: ninguna pasarela puede verificar el saldo de un Yape por código sin una cuenta. El diseño del checkout NO cambia (mismos campos celular + código). Métodos nuevos en `Models/verificacionPagoModel.php`: `aprobarPagoSimulador()` (marca la verificación Aprobada y `venta.estado_pago='pagado'`, el pedido queda Pendiente) y `rechazarPagoSimulador()` (delega en `rechazarPago`: cancela el pedido y restaura el stock). Nota: `pedido` NO tiene columna `estado_pago` (vive en `venta`) y `kardex` NO tiene `id_pedido` (usa `referencia_id` + `referencia_tipo='pedido'`).
- **QA-169 (aprobar todos de una vez):** botón "Aprobar todos (N)" en la cabecera de "Verificación de pagos", junto al buscador (deshabilitado si no hay pendientes). Llama a la ruta `aprobar_todos_verificacion_pago` (solo admin, con token CSRF), que aprueba cada pendiente con el mismo `aprobarPago()` de siempre y devuelve cuántos se aprobaron y cuántos fallaron. Si alguno falló, la página se recarga para mostrar el estado real.
- **Verificación hecha (Ronda 32):** `php -l` 119/119 OK, `node --check` 31/31 OK, 27 bloques inline OK, CSS 54 OK, `!important` = 0. Simulador probado en MariaDB real: código 000000 → pedido Cancelado, verificación Rechazada, stock restaurado (60/48); código 654321 → pedido Pendiente + pagado, verificación Aprobada, stock baja una sola vez (59/47); aprobar todos con 2 pendientes → 2 aprobados (En Preparación, pagado), 0 fallos. `YAPE_SIMULADOR=false` devuelve false y `=true` devuelve true. Pedidos de prueba borrados y stock de la BD local restaurado. `?v=32` en 224 enlaces. `AGENTS.md` y `VERSION.txt` actualizados.

- **Aclaración central (Yape vs MercadoPago):** en esta tienda Yape es MANUAL y MercadoPago NO lo procesa ni valida si el Yape tiene dinero. El cliente paga desde su app Yape al número Yape de la tienda y pone el código de 6 dígitos + su celular. El ADMINISTRADOR revisa en SU app Yape que el dinero llegó y luego hace clic en "Aprobar" en "Verificación de pagos". Esa aprobación es del administrador, no de MercadoPago. MercadoPago SOLO procesa la TARJETA (tokeniza y crea la preferencia). La "aceptación" es el administrador aceptando el pedido (Pendiente → En Preparación). El stock se descuenta al crear el pedido (QA-165); la aprobación Yape y la aceptación ya no descuentan, para no descontar dos veces.
- **QA-166 (la validación por prefijo era incorrecta):** la validación de la Ronda 28 exigía que las claves de pruebas empezaran por `TEST-` y las de producción por `APP_USR-`. Eso es incorrecto: la documentación oficial de MercadoPago dice que el Access Token de PRUEBA también empieza por `APP_USR-` (igual que el de producción); el prefijo NO distingue el modo. El modo se distingue por la página de donde se copiaron las claves ("Credenciales de prueba" o "Credenciales de producción"). `validarConfiguracion()` ahora solo verifica que las claves estén presentes (no vacías). Las claves del usuario (las de la página "Credenciales de prueba", que ya estaban en su `.env`) SON las correctas y ya no se marcan como malas. Probado en 5 casos (sandbox/producción × APP_USR-/TEST-/vacío). En el `.env` van las claves de la página "Credenciales de prueba" (las que ya tiene), con `MP_SANDBOX=true`.
- **QA-167 (motivo real del error de tarjeta):** cuando la tarjeta no se valida, el error ahora muestra el motivo real que devuelve el SDK de MercadoPago (antes solo salía el mensaje genérico y no se sabía si era la clave, la tarjeta o la red). Así se puede ver el motivo exacto en el modal.
- **Aviso de seguridad:** el usuario compartió una captura de su `.env` con credenciales reales (MercadoPago, RENIEC, SMTP de Gmail). No se reproduce ningún valor aquí. Como esas claves quedaron expuestas, conviene generar nuevas en cada servicio (MercadoPago, RENIEC, Gmail) y poner solo las nuevas en el `.env`.
- **Verificación hecha (Ronda 31):** `php -l` 119/119 OK, `node --check` 31/31 OK, 27 bloques inline OK, CSS 54 OK, `!important` = 0; `validarConfiguracion()` probada en 5 casos. `?v=31` en los enlaces. `AGENTS.md` y `VERSION.txt` actualizados.

- **QA-164 (quitar el distintivo):** el distintivo "MODO DE PRUEBAS (Sandbox)" ya no se muestra en el checkout, por pedido del usuario. El modo sandbox se sigue validando en el servidor (QA-160) y el aviso de claves vive en el panel del administrador (QA-163).
- **QA-165 (el stock se descuenta al crear el pedido):** regla del usuario — un pedido registrado ya es una venta, así que el stock baja en el momento en que se crea el pedido, no al aceptarlo. `crearPedido` ahora descuenta el stock (mismo descuento atómico de la Ronda 22, con Kardex SALIDA "Pedido creado #...") dentro de la misma transacción: si falta stock, el pedido no se crea. La aceptación (Pendiente → En Preparación) y la aprobación Yape ya NO descuentan, para no descontar dos veces. Al cancelar se restaura el stock también desde Pendiente (antes solo se restauraba desde los estados con descuento): cancelar desde Pendiente, desde En Preparación, rechazar un Yape o cancelar un pedido de tarjeta restauran el stock. Verificado en MariaDB real con la base del usuario: crear pedido (Pendiente, stock baja de 60 a 59 y de 48 a 47) → aceptar (sin cambio) → cancelar (restaurado a 60/48); cancelar desde Pendiente (restaura); Yape crear → aprobar (sin cambio, pedido en "En Preparación"); Yape crear → rechazar (restaura, pedido Cancelado). La base subida es el archivo corregido v3 (limpia, sin pedidos): `producto.stock` e `inventario.stock_actual` están en sync en los 33 productos con inventario (el producto 30 no tiene fila en inventario, lo maneja el COALESCE); no hizo falta cambiar el esquema de la base.
- **Tarjeta (recordatorio):** la tarjeta de pruebas 4009 1753 3280 6176 solo se valida con las credenciales de PRUEBA de MercadoPago (las que empiezan por `TEST-`). La clave que el usuario compartió es de producción (`APP_USR-`): con `MP_SANDBOX=true` hay que poner en el `.env` la Public Key y el Access Token de la página "Credenciales de prueba" del panel de MercadoPago. Como esa clave de producción se compartió, conviene generar una nueva en el panel y usar esa.
- **Verificación hecha (Ronda 30):** `php -l` 119/119 OK, `node --check` 31/31 OK, 27 bloques inline OK, CSS 54 OK, `!important` = 0; stock verificado en MariaDB real en los 4 flujos (efectivo, Yape aprobar, Yape rechazar, cancelar desde Pendiente y desde En Preparación); pedidos de prueba borrados y stock de la BD local restaurado. `?v=30` en los enlaces. `AGENTS.md` y `VERSION.txt` actualizados.

- **QA-162 (el stock nunca bajaba):** al aceptar un pedido (Pendiente → En Preparación) o al aprobar un pago Yape, el stock no se descontaba. Causa: en `descontarStockAceptacion` (`Models/pedidoModel.php`) y en la deducción de `aprobarPago` (`Models/verificacionPagoModel.php`) el parámetro `:cantidad` estaba DOS veces en la misma sentencia SQL (para restar y para la guarda `stock >= :cantidad`). Con prepares nativos de PDO eso lanza el error `SQLSTATE[HY093] Invalid parameter number`: aceptar devolvía "No se pudo actualizar el estado" y aprobar Yape "No se pudo aprobar el pago", y el pedido quedaba Pendiente sin descontar nada. El POS ya usaba dos nombres distintos (`:cant_restar` / `:cant_validar`) y por eso sí funcionaba. Arreglo: `:cantidad` para restar y `:cantidad_min` para la guarda, en ambos archivos. `restaurarStock` no tenía el problema (usa `:cantidad` una sola vez por sentencia). Verificado en MariaDB real: crear pedido (Pendiente, stock intacto) → aceptar (stock baja de 60 a 59 y de 48 a 47) → cancelar (stock restaurado a 60/48, Kardex ENTRADA); Yape: crear → aprobar (stock baja, pedido pasa a "En Preparación", Kardex SALIDA). El stock se descuenta al ACEPTAR el pedido o al APROBAR el Yape, no al crearlo: un pedido Pendiente aún no es una venta confirmada (el pago no está verificado o la tarjeta no se completó); si se descontara al crear, un Yape sin pagar o un checkout de tarjeta abandonado dejarían el stock bloqueado hasta que alguien cancele el pedido.
- **QA-163 (el aviso de claves en el checkout):** el aviso rojo "Las claves de MercadoPago no son de pruebas (sandbox)..." ya NO se muestra en el checkout, porque es la vista del cliente. Queda solo el distintivo "MODO DE PRUEBAS (Sandbox)". El aviso ahora se muestra en el panel del administrador (dashboard de ganancias), que es donde corresponde. El aviso era correcto: las claves del `.env` son de producción (empiezan por `APP_USR-`) con `MP_SANDBOX=true`, y una clave de producción no puede validar (tokenizar) una tarjeta de pruebas como la 4009 1753 3280 6176. Para que la tarjeta de prueba funcione hay que poner en el `.env` las credenciales de PRUEBA del panel de MercadoPago (las que empiezan por `TEST-`), con `MP_SANDBOX=true`. Al cambiarlas, el aviso desaparece y la tarjeta se valida.
- **Verificación hecha (Ronda 29):** `php -l` 119/119 OK, `node --check` 31/31 OK, 27 bloques inline OK, CSS 54 OK, `!important` = 0; stock verificado en MariaDB real (aceptar, aprobar Yape, cancelar con restauración, Kardex SALIDA/ENTRADA); pedidos de prueba borrados y stock de la BD local restaurado. `?v=29` en los enlaces. `AGENTS.md` y `VERSION.txt` actualizados.

- **QA-158 (el pedido no se creaba):** todos los pedidos con delivery fallaban con "No se pudo crear el pedido. Inténtalo de nuevo." Causa: en `Models/pedidoModel.php` (`crearPedido`, consulta del costo de envío) el JOIN usaba `d.distrito`, la columna de texto eliminada en la Ronda 25 (QA-141). MySQL devolvía `1054 Unknown column 'd.distrito' in 'ON'` y la transacción se revertía. Reproducido en MariaDB real con un pedido Yape a Pimentel (mismo error que en la captura del usuario) y corregido: el costo se resuelve SOLO por `id_distrito`. Verificado: pedido Yape delivery y pedido efectivo delivery se crean bien (subtotal S/ 6.20, envío S/ 12.00 Pimentel, total S/ 18.20, estado "Pendiente").
- **QA-159 ("Lote Lote 13"):** la dirección del pedido se veía "Jose balta, #455, Lote Lote 13, Pimentel, Chiclayo". El campo `lote_manzana` ya trae "Lote 13" y el código le anteponía otro "Lote ". Ahora solo se antepone si el valor no empieza por Lote/Manzana/Mz. Verificado en el pedido de prueba: "Jose balta, #455, Lote 13, Pimentel, Chiclayo".
- **QA-160 (validar el modo sandbox):** MercadoPago no validaba que las claves fueran del modo configurado. Nuevo `MercadoPagoService::validarConfiguracion()`: las claves de pruebas empiezan por `TEST-` y las de producción por `APP_USR-`; si no coinciden con `MP_SANDBOX`, devuelve un mensaje claro. El checkout muestra el distintivo "MODO DE PRUEBAS (Sandbox)" cuando está en pruebas, y un aviso rojo si faltan claves o no son del modo. Probado en los 6 casos (sandbox/producción × TEST-/APP_USR-/vacío). Sin esto, un cruce de claves daba 401/403 en MercadoPago y el pago fallaba sin motivo claro.
- **QA-161 (autocompletado y seguridad de la tarjeta):** los campos de tarjeta llevaban `autocomplete="off"`. Ahora usan `cc-number`, `cc-exp`, `cc-csc` y `cc-name`: en HTTPS el navegador puede autocompletar de forma segura. El aviso del navegador ("la opción de autocompletado está inhabilitada porque este formulario no utiliza una conexión segura") sale porque el sitio en local es HTTP (XAMPP, sin HTTPS): es protección del navegador y no se quita por código; en el servidor con HTTPS desaparece. El número de tarjeta nunca viaja al servidor propio: lo tokeniza el SDK de MercadoPago por HTTPS y solo viaja el token (QA-17).
- **Verificación hecha (Ronda 28):** `php -l` 119/119 OK, `node --check` 31/31 OK, 27 bloques inline OK, CSS 54 OK, `!important` = 0; `validarConfiguracion()` probada en los 6 casos; pedidos Yape y efectivo creados y borrados en la BD local de pruebas (no en la del usuario). `?v=28` en los enlaces. `AGENTS.md` y `VERSION.txt` actualizados.

- **QA-155 (dos carpetas de imágenes):** la carpeta `Imagenes/` era un resto de la Ronda 2 (QA-56): se creó porque 6 referencias la usaban como placeholder, pero la Ronda 11 (QA-87) unificó todos los fallbacks en `Images/logo_backup.png` y ya nada la usaba (0 referencias en código, 0 en la BD). Se eliminó la carpeta (sus 2 archivos, `producto-placeholder.png` y `sin-imagen.png`, no se usaban) y se quitó `'Imagenes/'` de `ALLOWED_RELATIVE_PREFIXES` en `Core/UploadHelper.php` (el admin ya no acepta URLs `Imagenes/...`). Queda solo `Images/` (fotos de producto, logo y logo_backup). Al extraer el ZIP en una carpeta nueva la carpeta `Imagenes/` ya no aparece; en copias viejas hay que borrarla a mano.
- **QA-156 (el checkout "leía código"):** en el paso 2 (método de pago) se veían como texto los atributos `data-cuenta`, `data-titular` y `data-requiere-comprobante`. Causa: el comentario de la Ronda 25 (`<!-- RONDA 25 (QA-136) ... -->`) estaba DENTRO de la etiqueta `<label>` de las opciones de pago y la rompía (mismo vicio que QA-151, pero en una etiqueta HTML en vez de en un `<script>`). Se movió el comentario antes del `<label>`. Escaneo de todas las vistas: no hay más comentarios HTML dentro de etiquetas.
- **QA-157 (páginas de Ayuda):** los 3 enlaces del pie que abrían modales ahora son páginas propias, con el mismo patrón que Términos y Condiciones (Ronda 5): `index.php?action=preguntas_frecuentes` (las 3 preguntas del modal de ayuda), `index.php?action=zonas_delivery` (los 5 distritos activos con sus costos, leídos de `distrito_delivery` en la BD, con respaldo fijo si la BD no responde) y `index.php?action=preferencias_cookies` (técnicas siempre activas, preferencias y analíticas, con interruptores; guarda en el mismo `localStorage` y las mismas cookies que el banner y el modal, así la elección queda sincronizada). Hoja compartida `Styles/Vistas/Home/paginas_ayuda.css`. Los modales siguen existiendo para el banner de cookies y otros usos; solo cambia el pie.
- **Verificación hecha (Ronda 27):** `php -l` 119/119 OK (116 + 3 páginas nuevas), `node --check` 31/31 OK, 27 bloques inline OK, CSS 54 OK (llaves balanceadas), `!important` = 0; las 3 páginas nuevas se renderizaron en PHP real (Zonas trae los 5 distritos de la BD; FAQ trae las 3 preguntas; Cookies trae los 2 interruptores y el botón Guardar). `?v=27` en los 206 enlaces (0 con `?v=26`). `AGENTS.md` y `VERSION.txt` actualizados.

- **QA-151 (checkout muerto):** en `Views/Checkout/checkout.php` el comentario de la Ronda 25 (QA-137) estaba escrito como HTML (`<!-- -->`) dentro del `<script>`. En JS solo la primera línea se ignora y la segunda (`con la columna captura_voucher...`) se interpreta como código → error de sintaxis y TODO el bloque (371 líneas: `goToStep`, `goNext1`, `goNext2` y los listeners de los botones) moría. Por eso "Continuar al pago" no hacía nada: ni modal, ni avance, ni aviso. Corregido a comentario JS (`//`). Verificado extrayendo los `<script>` inline de todas las vistas y pasándolos por `node --check`: 24 bloques, 0 errores (los `<!--` de una sola línea de `carrusel_admin.php` y `home_usuario.php` son válidos en JS y se dejan).
- **QA-152 (modal de datos vacíos):** `goNext1()` ahora también muestra el modal de error (`mostrarToast` con `'error'` → modal, mismo patrón que `goNext2`) cuando falta Calle/Número/Distrito, además del texto en línea y el foco en el campo.
- **QA-153 (hamburguesa sin borde):** `.btn-menu-mobile` en `Styles/styles-home.css` queda sin caja en todos los anchos (fondo transparente, sin borde, sin radio, sin sombra; en hover solo cambian de color las líneas). Antes la caja blanca con borde solo se quitaba dentro del `@media 768px`. Lo mismo en la vista staff (líneas blancas, sin caja).
- **QA-154 (fondo que se mueve con filtros):** al abrir el drawer de filtros móvil (`Scripts/Vistas/Home/categoria_productos.js`) ahora también se bloquea `<html>` (clase `filtros-open`, mismo patrón QA-105 del menú) además de `<body>`; antes solo se bloqueaba `<body>` y la página de detrás se seguía moviendo. El contenido del drawer sigue con su propio scroll (`.mobile-filtros-body`).
- **Verificación hecha (Ronda 26):** PHP 8.3.6 CLI + MariaDB 10.11.14 instalados en la VM; `php -l` 116/116 OK, `node --check` 31/31 OK, 24 bloques inline OK, CSS 53 OK (llaves balanceadas), `!important` = 0; `la-caserita-corregida-db.sql` importa limpia en MariaDB real (23 tablas, 142 filas); `MIGRACION_R25.sql` se aplica limpia sobre el respaldo 2026-10-24 (distritos 5, productos 34, usuarios 6, inventario 34). `?v=26` en los 206 enlaces (0 con `?v=25`). `AGENTS.md` y `VERSION.txt` actualizados.


**Contexto:** el usuario revisó el esquema en phpMyAdmin y preguntó por qué existían columnas que no pedía (QR si no lo pide, captura si no la pide, dos imágenes si hay una principal, `imagen_url` si `imagen_2/3/4` ya guardan direcciones) y pidió revisar si había más casos iguales. La ronda elimina esas columnas y normaliza las demás redundancias del mismo tipo, con su corrección en el código (no solo en la BD). En pantalla nada cambia: solo la base de datos queda más limpia.

**Corrección:**
- **Una sola columna por imagen (QA-135):** se eliminó `producto.imagen_url` (NULL en los 34 productos; `productModel.php` nunca la escribía). Se quitaron los fallbacks `imagen || imagen_url` de `Scripts/Vistas/Cajero/caja_punto_venta.js`, `Scripts/app.js`, `Models/modelo_punto_venta.php`, `Models/notificacionEmailModel.php` y `Models/posScannerModel.php` (también de `Models/checkoutModel.php`, que la seleccionaba). Los nombres de los campos del formulario (`imagen_url`, `imagen_url_2`...) y sus claves POST NO se renombran: son solo nombres de input que `processImageUpload` (`Controllers/controllersProduct.php`) ya guarda en `imagen`/`imagen_2`/etc.
- **Sin QR (QA-136):** se eliminó `metodo_pago.codigo_qr` (solo se cargaba en `Models/checkoutModel.php:93` y se ponía como `data-qr` en `Views/Checkout/checkout.php:408`; ningún JS lo leía). El archivo `uploads/qr/qr_yape.svg` queda huérfano: no se borra, solo se anota.
- **Sin captura de voucher (QA-137):** se eliminó `pago_verificacion.captura_voucher`. En `Models/verificacionPagoModel.php` la guarda quedó solo Yape (código + celular) y `listarVerificaciones` perdió el COALESCE; en `Models/pedidoModel.php` se quitó del INSERT y el parámetro `:cap`; en `Controllers/controllersPedido.php` se quitó toda la rama de subida del archivo (el flujo Yape de código + celular no se tocó); en `Views/Checkout/checkout.php` se quitaron las funciones muertas `previewVoucherImage`/`removeVoucherImage`; en `Views/Admin/verificacion_pagos.php` se quitó el modal Zoom de voucher y sus funciones. La nota de la Ronda 24 ("la columna NO se elimina") queda revocada por orden del usuario en esta ronda.
- **SMTP fuera de la BD (QA-138):** se eliminaron `smtp_host`, `smtp_port`, `smtp_user`, `smtp_pass` y `smtp_seguridad` de `configuracion_correo`. `MailHelper.php` ya solo leía SMTP del `.env` (QA-20); se quitaron las lecturas/escrituras de `Models/configuracionModel.php` (fallback, `guardarTienda`, UPDATE e INSERT) y de `Models/notificacionEmailModel.php` (`obtenerConfiguracion` y `guardarConfiguracion`, que no tiene llamadores). La vista de admin (`Views/Admin/configuracion_admin.php`) no tenía campos SMTP (solo tienda + operativa). El marcador `TU_NUEVA_CLAVE_SMTP_AQUI` desaparece con la columna; la clave real sigue solo en el `.env` y hay que rotarla (QA-07).
- **Distritos: solo los 5 activos (QA-139):** en el archivo de BD quedan solo 1 Chiclayo Centro 5.00, 2 La Victoria 7.00, 3 José Leonardo Ortiz 8.00, 4 Pimentel 12.00, 5 Santa Victoria 6.00 (14 filas → 5). La migración borra solo las inactivas no referenciadas por ninguna dirección (`direccion.id_distrito` es la única referencia; `pedido` no tiene `id_distrito`).
- **Dirección sin columnas que nadie pide (QA-140):** se eliminaron `departamento` y `provincia` (valores fijos Lambayeque/Chiclayo) y `telefono_contacto` (siempre NULL; ningún formulario lo escribe; solo se leía como respaldo en `pedidoModel.php:243-244`, ahora el celular sale de `usuario.telefono`). Se quitaron los inputs ocultos de `Views/Checkout/checkout.php:895-896` y `Views/Cuenta/mi_cuenta.php:1102/1107`, y las lecturas en `direccionModel.php`, `pedidoModel.php`, `controllersDireccion.php`, `controllersPedido.php`, `checkoutModel.php`, `notificacionEmailModel.php`, `checkout.js` y `cuenta.js`; donde se mostraba la dirección, ahora sale "Chiclayo, Lambayeque" como texto fijo (la dirección de la tienda "Av. Grau #156, Chiclayo" es otra cosa y se queda). `usuario_principal` se CONSERVA: es una columna GENERADA (`CASE WHEN es_principal=1 THEN id_usuario ELSE NULL END`) con UNIQUE `uq_direccion_principal_usuario`, el mecanismo que garantiza una sola dirección principal por usuario (QA-55). **Discrepancia BD viva vs código:** la BD viva tiene `lote` y `manzana` SEPARADAS, pero el respaldo y el código usan UNA columna `lote_manzana`; no se tocó `lote_manzana` en el archivo de BD, y `MIGRACION_R25.sql` trae un procedimiento que la crea solo si no existe, la rellena con el contenido combinado y luego borra las dos (si ya existe, no hace nada).
- **Distrito por su FK (QA-141):** se eliminó `direccion.distrito` (texto); se resuelve por `id_distrito` → `distrito_delivery.nombre`. Las consultas devuelven el alias `distrito` (`COALESCE(dd.nombre, '') AS distrito`) para no tocar vistas ni JS. `buscarDireccionIgual` compara ahora por `id_distrito` con `<=>` (NULL seguro).
- **Método por su FK (QA-142):** se eliminó `pedido.metodo_pago` (texto); se resuelve por `id_metodo` → `metodo_pago.nombre` (las consultas devuelven el alias `metodo_pago`). El POS (`modelo_punto_venta.php`) escribía el texto al crear el pedido: ahora resuelve el id por nombre (`mixto` → NULL, el desglose vive en `pedido_pago`); `cajaModel.php` clasifica por `id_metodo` (1 efectivo, 2 Yape, 3 Plin, 4 tarjeta).
- **Una sola fecha (QA-143):** se eliminó `pedido.fecha_pedido`; queda `pedido.fecha` (la canónica: la usan todos los SELECT y ORDER BY). Solo tenía 3 lecturas en todo el código.
- **Momento por su grupo (QA-144):** se eliminó `categoria.id_momento`; se resuelve por `id_grupo` → `grupo_momento.id_momento` (`categoryModel.php` hace el JOIN; `controllersCategory.php` ya no lee ni guarda el campo; el input oculto de `categorias_admin.php` se quitó — nunca lo rellenaba ningún JS). Los `id_momento` de los parciales de navegación son de producto/grupo/momento, no de categoría: no se tocan.
- **Grupo por su categoría (QA-145):** se eliminó `producto.id_grupo`; se resuelve por `id_categoria` → `categoria.id_grupo`. Las 5 consultas que hacían JOIN por `p.id_grupo` ahora lo hacen por `c.id_grupo` y devuelven el alias `id_grupo` (para que el menú, los filtros de `controllersCategory.php` y las vistas sigan funcionando). `controllersProduct.php` ya no lee el `id_grupo` del POST (solo verifica que la categoría exista con `verificarCategoriaExiste`); `entradaMercanciaModel.php` ya no deriva ni guarda el grupo al crear un producto al vuelo. Los inputs ocultos `id_grupo` del formulario de inventario se quedan como espejo de la interfaz (el JS del combo los rellena y el servidor los ignora): quitarlos obligaría a reescribir el combo de subcategorías sin ningún beneficio.
- **Solo título (QA-146):** se eliminó `producto.nombre`; queda `titulo` (era idéntico en los 34 productos; `titulo` se usa en ~105 archivos). Se quitaron los `COALESCE(NULLIF(p.nombre, ''), p.titulo)` y las lecturas de `p.nombre`/`pr.nombre` de `productModel.php`, `inventoryModel.php`, `modelo_punto_venta.php`, `verificacionPagoModel.php`, `notificacionEmailModel.php`, `reportesModel.php` (el top de ventas devuelve `p.titulo AS nombre` para no tocar la vista), `entradaMercanciaModel.php`, `kardexModel.php`, `proveedorModel.php` y `posScannerModel.php` (con sus binds huérfanos `:like1`/`:startName`/`:p_*_1`). Los `['nombre']` que quedan son claves JSON de los ítems del carrito (las manda el frontend) y nombres de otras tablas (usuario, categoría, método, repartidor): no son la columna.
- **Proveedor por su FK (QA-147):** se eliminó `reposicion.proveedor` (texto); se resuelve por `id_proveedor` → `proveedor.razon_social`. El nombre del proveedor para el Kardex y el egreso de caja se sigue calculando desde la FK (sin proveedor: "Proveedor Ocasional"); `compras_admin.php` lee ahora `proveedor_nombre`. La migración intenta copiar el texto a la FK cuando coincide con un `razon_social` antes de borrar la columna.
- **Pago dividido por su FK (QA-148):** `pedido_pago.metodo` (texto) pasa a ser `id_metodo` (columna nueva + FK). `modelo_punto_venta.php` resuelve cada clave ('efectivo'/'yape'/'tarjeta') a su id al guardar el desglose; `cajaModel.php` traduce el nombre a la clave en el SQL. La migración crea la columna, la rellena desde el texto (efectivo=1, Yape=2, Plin=3, tarjeta=4), borra el texto y crea la FK.
- **NO se quitó (QA-149):** `pedido.direccion_envio` es la INSTANTÁNEA de la dirección del pedido, no una derivación: si el cliente cambia su dirección guardada, el pedido debe conservar la que tenía. Se deja constancia y no se toca.
- **PENDIENTE (QA-150):** `producto.stock` vs `inventario.stock_actual` NO se unificó. Motivo verificado: `inventario` está vacío en el respaldo (0 filas: todo el stock vive en `producto.stock`), hay productos sin fila de inventario (el código lo contempla con `COALESCE(i.stock_actual, p.stock)` y Kardex actualiza inventario "si existe"; la creación al vuelo en `entradaMercanciaModel.php` no crea la fila), y tocarlo exige cambiar 7 escritores (los 3 decrementos atómicos — R22 `descontarStockAceptacion`, POS `finalizarVenta`, aprobación Yape —, la devolución al cancelar, los 2 ajustes absolutos de Kardex/entrada y el update del admin en `productModel.php`) y ~30 lectores. Quitarlo sin crear la fila de inventario para cada producto dejaría el stock en cero en una instalación nueva. Queda pendiente con este motivo.
- **No se hizo:** tabla `producto_imagenes` (rige la regla de una columna por imagen) ni fusión de las dos tablas de configuración (evaluado y anotado, no aplicado).
- **Archivos de la ronda:** `database/MIGRACION_R25.sql` (nuevo: 3+5+3+1+1+1+1+1+1+1 ALTER/DROP + DELETE seguro de distritos + UPDATE previos de QA-147/QA-148 + procedimiento lote/manzana; cabecera con respaldo antes y qué se pierde) y `la-caserita-corregida-db.sql` v3 (23 tablas, 142 filas: 151 menos las 9 filas inactivas de distrito_delivery; sin secretos: el marcador SMTP desaparece con la columna y la advertencia de rotar la clave queda en la cabecera).
- **Jerarquía del catálogo (para el informe):** `momento_consumo` (5: Frescos y Proteínas, Lácteos y Huevos, Abarrotes y Despensa, Bebidas y Snacks, Otros) → `grupo_momento` (14) → `categoria` (35) → `producto`. `metodo_pago` es el catálogo de métodos; `pago_verificacion` es una fila por cada pago Yape a verificar (código + celular).

**Verificación hecha (Ronda 25):** greps a 0 tras los cambios para `imagen_url` (salvo los nombres de input del formulario, que se quedan a propósito, y un comentario), `codigo_qr`, `captura_voucher` (salvo comentarios), `smtp_*` en Models/Controllers/Views/Scripts (salvo PHPMailer y las lecturas `.env`), `departamento`/`provincia`/`telefono_contacto` en contexto de dirección, `fecha_pedido`, `metodo_pago` del pedido (salvo el alias `mp.nombre AS metodo_pago` que devuelven 9 consultas), `p.id_grupo`, `p.nombre`/`pr.nombre` (salvo otras tablas y claves JSON del carrito), `r.proveedor` y `pp.metodo`; llaves/paréntesis/corchetes balanceados en los 30 PHP tocados (los 2 "desbalances" que marca el contador en `mi_cuenta.php` y `compras_admin.php` ya estaban en v24 — artefacto del contador por las URLs `https://` de los CDN — y mis ediciones quitaron exactamente un `(`/`)` en cada uno, como corresponde); `node --check` OK en `Scripts/checkout.js` y `Scripts/cuenta.js`; `!important` = 0; `?v=25` en los 206 enlaces de Views/ + index.php (0 con `?v=24`); archivo de BD verificado (23 CREATE TABLE, 142 filas, 0 errores de columnas/valores en los INSERT); ZIP v25 con 298 archivos (297 + `MIGRACION_R25.sql`), testzip OK, sin favicon.ico, VERSION.txt v25, diff de extracción limpio salvo `.vscode`. `AGENTS.md` y `VERSION.txt` actualizados (QA-135–QA-150). No hay PHP en esta VM: el `php -l` queda para el PC del usuario.

### Pendiente tras la Ronda 25 (para el PC del usuario / decisiones)

- `php -l` de los PHP tocados en R25: `Models/productModel.php`, `Models/inventoryModel.php`, `Models/modelo_punto_venta.php`, `Models/entradaMercanciaModel.php`, `Models/checkoutModel.php`, `Models/verificacionPagoModel.php`, `Models/pedidoModel.php`, `Models/notificacionEmailModel.php`, `Models/posScannerModel.php`, `Models/configuracionModel.php`, `Models/direccionModel.php`, `Models/categoryModel.php`, `Models/cajaModel.php`, `Models/kardexModel.php`, `Models/proveedorModel.php`, `Models/reportesModel.php`, `Models/deliveryModel.php`, `Controllers/controllersProduct.php`, `Controllers/controllersCategory.php`, `Controllers/controllersPedido.php`, `Controllers/controllersDireccion.php`, `Views/Checkout/checkout.php`, `Views/Cuenta/mi_cuenta.php`, `Views/Pedido/pedido_confirmado.php`, `Views/Cuenta/detalle_pedido.php`, `Views/Cuenta/partials/pedidos.php`, `Views/Admin/verificacion_pagos.php`, `Views/Admin/categorias_admin.php`, `Views/Admin/compras_admin.php`, `Views/Inventario/inventario.php` — no hay PHP en esta VM. Más los pendientes de R24–R14: `Models/verificacionPagoModel.php` (R24), `Views/Cuenta/detalle_pedido.php`, `Views/Pedido/pedido_confirmado.php` (R23), `Controllers/controlador_punto_venta.php`, `Views/Home/terminos_condiciones.php` (R22), `Views/Home/partials/header_principal.php` (R18), `Core/dataBase.php` (R17), `Views/Home/home_usuario.php`, `Views/Home/detalle_producto.php`, `Views/Home/partials/navigation_data.php`, `Views/Home/partials/tier2_categories_nav.php`, `Views/Home/partials/mobile_sidebar.php`, `Models/checkoutModel.php` (R16/R15/R14).
- **Verificación funcional en localhost** (carpeta NUEVA, p. ej. `la-caserita-corregido-v25`, con los archivos corregidos + Ctrl+F5): comprobar `VERSION.txt` = v25 y "Ver código fuente" → `v25`. Probar el flujo completo: crear/editar un producto (categoría y grupo se resuelven solos), comprar por Yape/tarjeta/efectivo y aprobar el pedido (el stock baja al aceptar), vender en POS con pago dividido, registrar una compra a proveedor (el nombre sale de la tabla), y abrir Verificación de pagos y Compras (sin errores). **Para aplicar los cambios de esquema a la BD VIVA: respaldo primero desde phpMyAdmin y luego `database/MIGRACION_R25.sql`** (no importar `la-caserita-corregida-db.sql` sobre la viva: es un esquema nuevo con datos viejos). Tras la migración, revisar que `direccion.lote_manzana` quedó bien rellena si la viva tenía `lote`/`manzana` separadas.
- **Verificación visual en localhost** (carpeta NUEVA, p. ej. `la-caserita-corregido-v15`, con los archivos corregidos + Ctrl+F5): en la barra verde, el principal activo (p. ej. "Otros") lleva el subrayado horizontal naranja debajo del texto (ya no la línea vertical al costado); al entrar a una subcategoría (p. ej. "Cuidado Personal" o "Shampoo y Acondicionador") y al abrir el detalle de un producto de ese grupo, el encabezado ("Otros") sigue activo en la barra verde y en el menú hamburguesa (letra verde claro + línea vertical naranja en la hamburguesa, subrayado en la barra), con el acordeón abierto; los submenús siguen sin mostrar activo (solo su hover). Comprobar `VERSION.txt` = v15 y "Ver código fuente" → `v15`.
- Sigue pendiente de rondas anteriores: confirmar el 500 de Proveedores con el `error.log` o el toast; corregir el id 19 y el backfill de SKU con el SQL de QA-65 (con backup previo); subir una foto real al Limón Sutil PROD-0006 (su URL de Unsplash en la BD da 404); QA-17 backend, QA-20 resto, QA-38, QA-07/QA-33, voucher input en checkout, `verificacion_pagos` sin enlace en el sidebar, cajero "Cantidad/Agregar" solo lectura, `logo_url` de los emails; decisiones pendientes de QA-81 y de la flecha "Volver" en ficha de usuario (`usuarios_admin.php:377`); los dos ítems aparcados de la Ronda 9 (referencias muertas de `ventas_admin.js` y `checkout.js`).
