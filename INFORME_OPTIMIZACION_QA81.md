# Optimización de rendimiento — QA-81 (2026-11-06)

**Petición del usuario:** "tambien optimizame ya que el tiempo de respuesta debe de ser rapido".
**Alcance:** que la tienda responda rápido, sin cambiar lo que se ve ni lo que hace.
**Trabajo en paralelo con la Ronda 8 (QA-80):** esta optimización NO tocó ningún
archivo de la Ronda 8 (`Styles/global.css`, `Styles/styles-login.css`,
`Styles/styles-auth-modal.css`, `Views/Login/auth_modal.php`,
`Views/Login/recuperarPassword.php`, `Views/Login/verificarPin.php`,
`Views/Login/nuevaPassword.php`, `VERSION.txt`, `AGENTS.md`,
`INFORME_CORRECCIONES.md`) y NO reconstruyó el ZIP (lo reconstruye el
agente padre cuando terminen los dos trabajos).

**Reglas respetadas:** cero `!important` (verificado con grep: 0 en todo lo
tocado); lo visual se mantiene EXACTAMENTE como se muestra (sin rediseño,
sin cambiar comportamiento); colores sólidos; sin borrar código; sin tocar
lógica de pagos, seguridad ni checkout funcional; nada modificado en Drive;
ninguna BD tocada; ningún SQL ejecutado.

**Medición:** no hay PHP, Apache ni navegador en esta VM, así que todo lo
medible se midió por código y peso de archivos (KB, nº de recursos, nº de
consultas por petición según el código). Los tiempos reales (TTFB, LCP,
`DOMContentLoaded`) solo se pueden medir en el PC del usuario (localhost
XAMPP, PHP 8.3, Apache) — ver §6.

**Secciones detalladas (en el área de trabajo):**
`~/workspace/la-caserita-corregido-trabajo/optimizacion/frontend_QA81.md`,
`backend_QA81.md`, `imagenes_servidor_QA81.md` (+ `compresion_QA81.json`,
log máquina por imagen, y `backup-originales-QA81/` con los 48 originales).

---

## 1. Auditoría: qué era lento y cuánto pesaba (antes)

### 1.1 Peso total de la copia: 27 MB

| Carpeta | Peso antes |
|---|---|
| `Images/` (50 archivos) | 15 MB |
| `uploads/` (23 archivos) | 6,6 MB |
| `Views/` | 1,3 MB |
| `Scripts/` (31 JS) | 1,1 MB |
| `Styles/` (41 CSS) | 840 KB |
| `Models/` / `Controllers/` / `Core/` / `Config/` | 656 KB / 340 KB / 68 KB / 16 KB |

### 1.2 Imágenes: el mayor coste, con diferencia

- La home descargaba **~15 MB solo en imágenes**; el carrusel completo, ~3,4 MB.
- `Images/piqueo.webp` solo pesaba **4,0 MB**; `GOMITAS-TRULULU.webp` 1,6 MB;
  4 archivos de 1,4 MB en `uploads/` (3 productos + 1 banner).
- **11 archivos `.webp` no contenían WebP**: 10 eran JPEG y `piqueo.webp`
  era PNG. El navegador los mostraba igual, pero Apache los servía con el
  MIME de la extensión.
- Las fotos de producto se sirven a **3200–4096 px para mostrarse a 140 px
  de alto** en la tarjeta y 340 px en el detalle (hasta ~29× más píxeles
  de los necesarios). El carrusel, a 4096 px para mostrarse a 1400 px
  máx. Las fotos de grupo, a 1634×1024 px para un círculo de 70 px.
- Los 4 archivos de 1,4 MB son **byte a byte idénticos** (mismo MD5): la
  misma imagen en 3 productos distintos y en 1 banner.

### 1.3 Frontend: qué bloqueaba el primer pintado

| Página | CSS | JS local | Bloqueantes antes |
|---|---|---|---|
| Home | 3 hojas / 151,4 KB | 3 / 80,6 KB | jQuery (head) + `app.js` |
| Detalle | 4 / 159,9 KB | 2 / 78,4 KB | jQuery + `app.js` |
| Categoría | 3 / 151,4 KB | 3 / 89,0 KB | jQuery + `app.js` |
| Términos | 4 / 153,6 KB | 2 / 78,4 KB | jQuery + `app.js` |
| Checkout | 2 / 74,4 KB | 2 / 59,3 KB | SDK MercadoPago + `checkout.js` |

- El héroe: **2.056 KB de imágenes distintas, todas eager** (7 diapositivas;
  4 repiten `123.webp`, 681 KB). Pesa más que todo el CSS+JS local de la
  home junto (232 KB).
- `html5-qrcode.min.js` (367 KB) **NO** es coste del storefront: solo se
  carga en el escáner del cajero (`Views/Cajero/escaner_movil.php:13`).
- No se encontró CSS/JS cargado en páginas donde no se usa (verificado
  con grep en cada página): no se quitó ningún recurso.
- `Styles/global.css:1` tiene un `@import` de Inter (bloqueante y
  duplicado con el `<link>` de detalle/categoría/checkout/términos) —
  archivo prohibido (Ronda 8), no se tocó.
- `window.productosBD` (el catálogo completo en JSON dentro del HTML) se
  escribe **2 veces por página** en home, detalle y categoría.

### 1.4 Backend: consultas por petición (sin contar las 2 de sesión)

| Flujo | Consultas app antes |
|---|---|
| Home invitado / logueado | 4 / 5 |
| Categoría | 4 / 5 |
| Detalle invitado / cliente | 3–4 / 4–5 |
| Carrito `listar` (N productos) | N |
| Checkout (N productos) | 4 + N |
| Login POST (éxito) | 2 |
| Crear pedido (N productos) | ~4 + N lecturas + N INSERTs |
| Dashboard ganancias (admin) | 6 agregados sin filtro de fecha |
| Inventario admin | 3 + 4 subconsultas por producto |

- **Conexión:** una sola por petición (singleton PDO en
  `Core/dataBase.php`); `.env` se lee una sola vez. Sin problema.
- **Sesión:** `DatabaseSessionHandler` (sesiones en `sys_sessions`) añade
  **+2 consultas a TODAS las peticiones** (1 SELECT al arrancar + 1
  UPSERT al cerrar), incluso home de invitado y términos.
- **`index.php` instancia los 15 controladores en cada petición** (cero
  consultas en constructores, solo ~20 objetos).
- **N+1 confirmados:** carrito (1 query/item), checkout (1 query/item),
  crear pedido y POS `finalizarVenta` (1 `SELECT … FOR UPDATE` por item,
  necesario por el bloqueo), historial POS (1+V, V≤100), inventario
  (4 subconsultas por fila).
- **Duplicadas:** checkout llamaba `getDireccionesUsuario()` y
  `getDireccionPrincipal()` (misma SQL); detalle llamaba `getProduct()`
  2 veces sin relacionados.
- **Sin `LIMIT`:** catálogo completo sin LIMIT en home/categoría/detalle
  (y serializado entero en `window.productosBD` en cada página);
  `LIKE '%…%'` en búsqueda POS (ningún índice B-Tree ayuda);
  `ORDER BY` con filesort en producto, pedido, dirección, sesion_caja,
  kardex, reposicion.
- **Índices:** 12 faltantes verificados contra `database/schema.sql`.

### 1.5 Servidor (.htaccess): ya estaba bien

El `.htaccess` raíz YA tenía `Cache-Control` (7 días CSS/JS, 30 días
imágenes, `stale-while-revalidate`), `Expires`, compresión DEFLATE,
`FileETag MTime Size` y cabeceras de seguridad. Faltaban solo: AVIF sin
caché, GIF e icono sin `Expires`, fuentes `woff`/`ttf` sin `Expires`, y
tipos de texto (`text/javascript`, XML, manifest) fuera de DEFLATE.
**No se puso `Cache-Control: immutable`**: hay archivos que se cargan
sin `?v=` y quedarían pegados en caché vieja.

---

## 2. Qué se optimizó (archivo:línea, antes → después medible)

### 2.1 Imágenes y servidor (28 archivos comprimidos + `.htaccess`)

- **Compresión en el sitio** (mismo nombre, misma ruta, mismo formato
  declarado, mismas dimensiones; WebP calidad 82, PNG sin pérdida, JPEG
  calidad 82; solo se conserva si ahorra ≥ 10 % y la fidelidad medida es
  buena): **21.558 KB → 9.077 KB en los 48 archivos procesados (−57,9 %)**.
  `Images/` 15 MB → **4,0 MB**; `uploads/` 6,6 MB → **5,3 MB**. La home
  pasa de ~15 MB solo en imágenes a ~4 MB; el carrusel completo, de
  ~3,4 MB a **~1,35 MB**.
- Mayores ahorros: `Images/piqueo.webp` 4045,7 KB → 194,8 KB (−95,2 %);
  `GOMITAS-TRULULU.webp` 1587,6 KB → 329,2 KB (−79,3 %);
  `monster.webp` 956,9 KB → 167,5 KB (−82,5 %);
  `frugosdelvalle.webp` 898,2 KB → 211,0 KB (−76,5 %);
  `F-Papaya.webp` 856,8 KB → 194,1 KB (−77,3 %);
  `B-Durazno-Frugos-Valle-Caja.webp` 757,4 KB → 131,7 KB (−82,6 %);
  `B-Red-Bull.webp` 644,5 KB → 118,8 KB (−81,6 %); carrusel
  `1234.webp` 698,2 KB → 277,6 KB, `12345.webp` 679,2 KB → 262,6 KB,
  `123.webp` 664,8 KB → 253,1 KB, `1234567.webp` 484,2 KB → 191,8 KB,
  `12345678.webp` 463,5 KB → 188,9 KB, `123456.webp` 443,7 KB → 188,3 KB.
- Los 11 `.webp` con contenido JPEG/PNG ahora son **WebP auténtico**,
  con la misma extensión y URL. `piqueo.webp` conserva su canal alfa.
- **`.htaccess` raíz** (comentarios QA-81): AVIF en `Cache-Control`;
  `ExpiresByType` para `image/gif`, `image/avif`, `image/x-icon`,
  `font/woff`, `font/ttf` (30 días); DEFLATE con `text/javascript`,
  `application/xml`, `text/xml`, `application/manifest+json`;
  `AddType image/avif .avif`. El `.htaccess` de `uploads/` no se tocó.
- Verificado: los 73 archivos se reabrieron tras comprimir (0 fallos),
  dimensiones idénticas, ninguna URL cambió. Respaldo de los 48
  originales en
  `~/workspace/la-caserita-corregido-trabajo/optimizacion/backup-originales-QA81/`.

### 2.2 Frontend (6 archivos, solo atributos en etiquetas existentes)

- **`defer` en JS no crítico** (orden de dependencias respetado; los 3
  JS propios son vanilla con `DOMContentLoaded` y los consumidores de
  `carrito.js` usan guarda `typeof` y solo actúan al clic):
  `Views/Home/partials/header_principal.php:61` (`app.js`);
  `Views/Home/home_usuario.php:864`, `detalle_producto.php:341`,
  `categoria_productos.php:671`, `terminos_condiciones.php:118`
  (`carrito.js`); `categoria_productos.php:672`
  (`categoria_productos.js`); `Views/Checkout/checkout.php:1286`
  (SDK MercadoPago) y `:1288` (`checkout.js`).
- Scripts síncronos por página: Home/Detalle/Categoría/Términos
  **2 → 1** (solo jQuery); Checkout **2 → 0**. El peso no cambia; lo
  que cambia es que ya no bloquean el primer pintado.
- **Héroe** (`home_usuario.php:181-186`): diapositiva 1
  `fetchpriority="high"`, resto `fetchpriority="low"`, todas
  `decoding="async"`. **Sin `loading="lazy"` a propósito**: rota cada 5 s
  y las inactivas usan `display:none`; con `lazy` se vería el hueco en
  cada cambio.
- **Imágenes**: `decoding="async"` en las 4 plantillas de producto de la
  home (ya tenían `lazy`), la foto principal de detalle
  (`fetchpriority="high"`, LCP), miniaturas y rejilla de categoría;
  `loading="lazy" decoding="async"` nuevo en la plantilla JS de
  resultados de búsqueda y en los resúmenes de los pasos 2 y 3 del
  checkout (paneles `display:none`; el paso 1 visible sigue eager).
  Ninguna imagen sobre el pliegue pasó a `lazy`.
- Lo revisado y NO cambiado: no se quitó ningún `<link>` ni `<script>`
  (grep demostró que todos se usan donde se cargan); `html5-qrcode.min.js`
  no es coste del storefront.

### 2.3 Backend (7 archivos PHP, resultado idéntico)

| Cambio | Antes | Después |
|---|---|---|
| Checkout: dirección principal = 1.ª fila de la lista ya cargada (`Controllers/controllersCheckout.php:46`) | 2 consultas idénticas | 1 |
| Detalle: reutilizar `getProduct()` ya cargado (`Controllers/controllersProduct.php:393`) | 2 cargas de tabla completa | 1 |
| Carrito N+1 → lote: nuevo `ProductoModel::getProductosByIds()` (`Models/productModel.php:325`) + `obtenerResumenCarrito()` | N | **1** (0 si vacío); agregar/actualizar 1+N → 2 |
| Checkout N+1 → lote: nuevo `CheckoutModel::getProductosCheckoutPorIds()` (`Models/checkoutModel.php:180`) + `construirResumenCarrito()` | 4+N | **4 en total** |
| `prepare()` fuera del bucle en `crearPedido()` (`Models/pedidoModel.php:123`) y POS `finalizarVenta()` (`Models/modelo_punto_venta.php:485`) | N prepares | 1 prepare (las N ejecuciones se mantienen, son el bloqueo) |

Ninguna firma existente cambió; `getProductoCheckout()` y
`getDireccionPrincipal()` se conservan (dejan de llamarse en
bucle/duplicado).

### 2.4 Índices SQL (archivo nuevo, NO ejecutado)

`database/INDICES_RENDIMIENTO_QA81.sql` — **12 `CREATE INDEX`**
verificados contra `database/schema.sql` (ninguno existe allí), cada uno
con comentario de la consulta que acelera:
`idx_producto_activo_fecha`, `idx_producto_categoria_activo`,
`idx_pedido_usuario_fecha`, `idx_pedido_usuario_leido`,
`idx_direccion_usuario_principal`, `idx_sesion_caja_caja_estado`,
`idx_sesion_caja_usuario_estado`, `idx_kardex_fecha`,
`idx_envio_repartidor_estado`, `idx_usuario_rol_activo_nombre`,
`idx_movimiento_caja_tipo_fecha`, `idx_reposicion_fecha`.
**No ejecutado en ningún sitio.** Aplicar solo en copia + backup, ver
cabecera del .sql y §6.4.

### 2.5 Resumen antes → después (lo medible aquí)

| Medida | Antes | Después |
|---|---|---|
| Imágenes `Images/` | 15 MB | 4,0 MB (−73 %) |
| Imágenes `uploads/` | 6,6 MB | 5,3 MB (−20 %) |
| Imágenes procesadas (48 archivos) | 21.558 KB | 9.077 KB (−57,9 %) |
| Héroe home (distinto) | 2.056 KB | ~1,35 MB carrusel completo (−60 %) |
| Scripts síncronos home/detalle/categoría/términos | 2 | 1 (solo jQuery) |
| Scripts síncronos checkout | 2 | 0 |
| Carrito `listar`, N productos | N consultas | 1 (0 si vacío) |
| Checkout, N productos | 4+N consultas | 4 |
| Detalle sin relacionados | 4 / 5 consultas | 3 / 4 |
| `prepare()` crear pedido / POS | N | 1 |
| Índices que faltan | 12 | 12 en el .sql (sin aplicar) |

Con el volumen actual (catálogo ~40 productos, carritos de pocos items)
el ahorro absoluto de consultas por petición es de pocas consultas; la
ganancia real es que el coste deja de crecer linealmente con el tamaño
del carrito y que la home pasa de ~15 MB a ~4 MB en imágenes. El tiempo
en milisegundos solo se puede medir en localhost (ver §6).

---

## 3. Verificación hecha en esta VM (por el coordinador, independiente)

- `grep "!important"` en todo lo tocado = **0**.
- Imágenes: `piqueo.webp` 195 KB (antes 4,0 MB),
  `GOMITAS-TRULULU.webp` 330 KB (antes 1,6 MB), `123.webp` 254 KB
  (antes 665 KB); `Images/` 4,0 MB, `uploads/` 5,3 MB.
- Frontend: `defer` presente en las 5 vistas; `fetchpriority` en home
  y detalle; `decoding="async"` en las 4 vistas.
- Backend: `getProductosByIds()` (`productModel.php:325`),
  `getProductosCheckoutPorIds()` (`checkoutModel.php:180`) y su uso en
  `controllersCarrito.php:221`; 12 `CREATE INDEX` reales en el .sql.
- `.htaccess`: 8 líneas con comentario QA-81.
- **Ningún archivo prohibido de la Ronda 8 fue tocado por QA-81**:
  `Styles/global.css`, `Styles/styles-login.css`,
  `Styles/styles-auth-modal.css`, `Views/Login/auth_modal.php`,
  `Views/Login/recuperarPassword.php`, `Views/Login/verificarPin.php`,
  `Views/Login/nuevaPassword.php`, `VERSION.txt` tienen 0 marcas QA-81.
  (Las 2 menciones a QA-81 en `INFORME_CORRECCIONES.md` y la de
  `AGENTS.md` son notas de la propia Ronda 8 sobre este trabajo en
  paralelo, no ediciones de QA-81.)
- **Pendiente de verificación en el PC del usuario (no hay PHP en esta
  VM):** `php -l` de 13 archivos (7 de backend + 6 vistas de frontend)
  + prueba funcional (ver §6). Sin `php -l` no se da por bueno el
  cambio de backend.

---

## 4. Archivos tocados en QA-81 (resumen)

- **Imágenes (28) + `.htaccess` raíz:** compresión en el sitio, mismas
  URLs. Respaldo de originales en
  `optimizacion/backup-originales-QA81/`.
- **Frontend (6 vistas):** `Views/Home/partials/header_principal.php`,
  `Views/Home/home_usuario.php`, `Views/Home/detalle_producto.php`,
  `Views/Home/categoria_productos.php`,
  `Views/Home/terminos_condiciones.php`, `Views/Checkout/checkout.php`.
  Solo atributos `defer` / `fetchpriority` / `loading` / `decoding`.
- **Backend (7 PHP):** `Models/productModel.php`,
  `Models/checkoutModel.php`, `Models/pedidoModel.php`,
  `Models/modelo_punto_venta.php`, `Controllers/controllersCarrito.php`,
  `Controllers/controllersCheckout.php`,
  `Controllers/controllersProduct.php`.
- **Nuevo:** `database/INDICES_RENDIMIENTO_QA81.sql` (12 índices, sin
  ejecutar) y este informe. Secciones detalladas por área en
  `~/workspace/la-caserita-corregido-trabajo/optimizacion/`
  (`frontend_QA81.md`, `backend_QA81.md`, `imagenes_servidor_QA81.md`,
  `compresion_QA81.json`).

---

## 5. Qué quedó pendiente y por qué

### 5.1 Para el agente padre al reconstruir el ZIP (¡importante!)

- **`?v=8` pendiente en 3 páginas:** `Views/Home/home_usuario.php:130`,
  `Views/Home/detalle_producto.php:73` y
  `Views/Home/terminos_condiciones.php:25` siguen en
  `Styles/global.css?v=7` (las tocaba QA-81 en paralelo y la Ronda 8 no
  las tocó). Aplicar el `?v=8` ahí al reconstruir el ZIP; si no, el
  `global.css` con la corrección de la X (Ronda 8) puede llegar cacheado
  en v7 desde esas 3 páginas. El modal de login en sí ya carga
  `styles-auth-modal.css?v=8` desde `auth_modal.php`, así que la X del
  modal sí usa la corrección.

### 5.2 Choques con la Ronda 8 (archivos prohibidos, no tocados)

- `Styles/global.css:1` (`@import` de Inter, bloqueante y duplicado con
  el `<link>` de detalle/categoría/checkout/términos): quitar el
  `@import` exige que la home cargue Inter por `<link>` como las demás
  páginas. Pendiente.
- `Views/Login/auth_modal.php:224` (`auth_modal.js` 14.821 B, síncrono):
  candidato a `defer`, pero es archivo de la Ronda 8.

### 5.3 Solo se puede medir o ejecutar en el PC del usuario

- **`php -l` de los 13 archivos tocados** (ver §6.1) + prueba funcional
  de carrito, checkout, detalle, pedido y venta POS.
- **Índices SQL:** probar en COPIA de la BD con `EXPLAIN` antes de
  aplicarlos a la viva (con backup justo antes). Ver §6.4.
- **Tiempos reales** (TTFB, LCP, `DOMContentLoaded`, peso transferido
  con caché fría/caliente) y que el `.htaccess` modificado se aplica sin
  errores (`C:\xampp\apache\logs\error.log`). Ver §6.

### 5.4 Decisiones del usuario (no aplicadas, documentadas)

1. **Redimensionar las imágenes a tamaño de muestra — la mayor ganancia
   que queda.** Fotos de producto a 3200–4096 px mostradas a 140 px
   (tarjeta) / 340 px (detalle); carrusel a 4096 px para 1400 px máx.;
   fotos de grupo a 1634×1024 px para un círculo de 70 px. No se hizo
   porque la tarea prohibía cambiar dimensiones. Opciones: redimensionar
   en el sitio (misma URL, p. ej. producto a 800 px y carrusel a
   1920 px) o generar miniaturas + `srcset` (toca `Views/`).
   Estimación: solo el carrusel a 1920 px bajaría de ~1,35 MB a ~0,5 MB;
   las fotos de producto a 800 px bajarían otro ~60–70 % sobre lo ya
   comprimido.
2. **Los 4 PNG idénticos de 1,4 MB** (3 productos + 1 banner, mismo
   MD5): deduplicar es una decisión de datos, no se tocó. Además, aun
   comprimidos sin pérdida siguen en 1072 KB cada uno: son fotos
   guardadas como PNG; pasarlos a WebP/JPEG los dejaría en ~150–250 KB,
   pero cambia formato y URL.
3. **21 archivos revertidos** (ahorro < 10 %): los PNG de producto de
   1862 px solo ganarían con `pngquant` (con pérdida) o pasándolos a
   WebP (cambia formato/URL).
4. **`Images/manzana.avif` (8,4 KB):** Pillow en esta VM no lee AVIF;
   peso despreciable.
5. **Dashboard sin filtro de fecha** (6 agregados sobre todo el
   histórico en cada carga): el arreglo es un filtro por periodo, que es
   cambio de producto, no solo rendimiento.
6. **FULLTEXT para el `LIKE '%…%'` del POS:** cambia la semántica de
   búsqueda (palabras, stopwords, mínimo de caracteres); hay que probar
   con los datos reales. No se incluyó en el .sql.

### 5.5 Pendientes de código (riesgo o toca otra área)

- N+1 del historial POS (`modelo_punto_venta.php:152`, 1+V, V≤100);
  re-lectura por item en `finalizarVenta` (`:568`, toca el kardex);
  4 subconsultas por fila en `getInventario()` (`inventoryModel.php:39`);
  sesión perezosa (+2 consultas siempre); 15 controladores por petición;
  `window.productosBD` duplicado (JSON del catálogo 2 veces por página);
  paginación real de listas sin LIMIT; `SELECT *` sin recortar;
  `ConfiguracionModel::obtenerOperativa()` con DDL por llamada;
  `obtenerCantidadPedidosNoLeidos()` en vez de cargar todos los pedidos
  para el badge (las vistas también usan la lista, hay que revisar).
- **jQuery en `<head>`:** no se puede diferir sin más — los inline usan
  `$` durante el parseo; quitarlo exige reescribirlos a vanilla.
- **`normalizador-modales.js` en checkout** (2,1 KB): no se demostró
  que sobre; verificar antes de quitarlo.
- Herramientas que faltan en esta VM: `cwebp`, ImageMagick,
  `pngquant`, `optipng`, `jpegoptim` (con ellas se podría apretar un
  5–15 % más). Comandos para el PC del usuario en la sección del agente
  de imágenes.

---

## 6. Cómo verificarlo en localhost (PC del usuario, XAMPP PHP 8.3)

### 6.1 Sintaxis PHP (obligatorio antes de nada)

```powershell
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Models\productModel.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Models\checkoutModel.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Models\pedidoModel.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Models\modelo_punto_venta.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Controllers\controllersCarrito.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Controllers\controllersCheckout.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Controllers\controllersProduct.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Views\Home\home_usuario.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Views\Home\detalle_producto.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Views\Home\categoria_productos.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Views\Home\terminos_condiciones.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Views\Checkout\checkout.php
C:\xampp\php\php.exe -l C:\ruta\al\proyecto\Views\Home\partials\header_principal.php
```

Los 13 deben decir `No syntax errors detected`. Si alguno falla, no
seguir: avisar con el mensaje exacto.

### 6.2 Prueba funcional (mismo resultado que antes)

1. Carrito: agregar 3 productos distintos, listar, cambiar una cantidad,
   eliminar uno, vaciar. El resumen (items, precios, subtotales, stock)
   debe ser idéntico al de antes.
2. Checkout: entrar con carrito de 2–3 productos; mismas direcciones, misma
   principal seleccionada, mismo costo de envío, mismos métodos y mismo total.
3. Detalle: abrir un producto con relacionados y uno sin relacionados;
   los relacionados y el buscador del header deben mostrar lo mismo.
4. Crear un pedido de prueba (Yape con voucher, queda "Por Verificar") y
   una venta POS de prueba: deben crearse igual, con el mismo stock
   descontado y el mismo kardex.
5. Home: buscar un producto, abrir el carrito, agregar/quitar, abrir una
   categoría, ir a checkout y avanzar los 3 pasos (sin pagar). Todo debe
   funcionar igual; si el botón del carrito no respondiera al primer clic
   durante la carga inicial, avisar: `app.js` y `carrito.js` ahora son
   `defer` y solo atienden tras el parseo (milisegundos; tras cargar, el
   comportamiento es idéntico).

### 6.3 Medir en el navegador (F12 → Red, pestaña Network)

1. Con **"Desactivar caché"** marcado y Ctrl+F5 en la home: el peso
   transferido debe rondar **~4 MB en imágenes** (antes ~15 MB); el
   carrusel completo ~1,35 MB (antes ~3,4 MB).
2. En **Red**, columna Waterfall: `app.js` y `carrito.js` ya no bloquean
   el documento (su barra empieza después de descargado el HTML).
3. En checkout, al cargar solo deben pedirse las miniaturas del paso 1;
   las de los pasos 2 y 3 aparecen al avanzar.
4. Recargar **sin** "Desactivar caché": la segunda carga debe transferir
   casi nada de imágenes (`(disk cache)` / `(memory cache)` en la columna
   Tamaño).
5. Anotar `DOMContentLoaded` y `Load` antes/después (comparar con la
   copia anterior si se conserva). La mejora se ve sobre todo en
   conexiones lentas y en la primera visita (caché fría).
6. Revisar `C:\xampp\apache\logs\error.log` tras la primera carga: no
   debe haber errores del `.htaccess`. Si toda la web diera error 500,
   restaurar el `.htaccess` original (está en
   `drive-completo/.htaccess`).
7. Si alguna imagen se viera mal, restaurar su original desde
   `optimizacion/backup-originales-QA81/`.

### 6.4 Índices: probar en COPIA, medir con EXPLAIN

```sql
-- 1. Copia de seguridad y copia de la BD (nunca sobre la viva):
--    mysqldump -u root lacaserita_db > backup_antes_qa81.sql
--    mysql -u root -e "CREATE DATABASE lacaserita_copia;"
--    mysql -u root lacaserita_copia < backup_antes_qa81.sql
-- 2. Aplicar el .sql sobre la COPIA:
--    mysql -u root lacaserita_copia < database\INDICES_RENDIMIENTO_QA81.sql
-- 3. Medir antes/después con EXPLAIN (en la copia):
EXPLAIN SELECT p.* FROM producto p
  LEFT JOIN inventario inv ON p.id_producto = inv.id_producto
  WHERE p.activo = 1 ORDER BY p.fecha_creacion DESC;
EXPLAIN SELECT * FROM producto
  WHERE activo = 1 AND id_categoria = 1 AND id_producto != 2 LIMIT 10;
EXPLAIN SELECT p.id_pedido, p.total, p.estado, p.fecha, p.leido_cliente
  FROM pedido p WHERE p.id_usuario = 1 ORDER BY p.fecha DESC;
EXPLAIN SELECT COUNT(*) FROM pedido
  WHERE id_usuario = 1 AND leido_cliente = 0;
EXPLAIN SELECT d.id_direccion FROM direccion d
  WHERE d.id_usuario = 1 AND d.activo = 1
  ORDER BY d.es_principal DESC, d.id_direccion DESC;
```

Qué mirar: columna `key` debe mostrar el índice nuevo, `type` debe ser
`ref`/`range` (no `ALL`), `rows` debe bajar y `Extra` no debe decir
`Using filesort` donde el índice cubre el `ORDER BY`. Solo cuando los 12
pasen en la copia se aplican a la viva (con backup hecho justo antes).

### 6.5 Medir consultas por petición (opcional, recomendado)

Activar el log de consultas de MySQL en `C:\xampp\mysql\bin\my.ini`
(`general_log = 1`, `general_log_file =
"C:/xampp/mysql/data/query.log"`), reiniciar MySQL, hacer una petición
(p. ej. listar carrito con 5 productos) y contar las líneas `SELECT` en
el log antes y después de copiar los archivos. Debe verse: carrito
`listar` 5 → 1 SELECT de producto; checkout 5 productos 9 → 4 SELECT en
total (más las 2 de sesión, que no cambian).
