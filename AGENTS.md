# AGENTS.md — Convenciones para agentes de IA

Proyecto: **La Caserita** (PHP sin framework, MVC ligero + Front Controller).
Ver `README.md` para arquitectura. Este archivo define reglas de trabajo que
**todos los agentes deben respetar** al modificar el panel de administración.

## Reglas obligatorias de CSS

1. **NUNCA usar `!important`.** Para ganar especificidad, prefija el selector con
   `html body ` (patrón ya usado en el proyecto). Si el selector ya empieza con
   `html`, déjalo igual; si empieza con `body`, reemplaza `body` → `html body`.
2. **No usar estilos inline nuevos.** Si necesitas vencer un `style=` inline del
   markup, edita el view (no agregues `!important`). Los `!important` fueron
   eliminados del proyecto (506 → 0); no los reintroduzcas.
3. Si un `@media`/`@supports`/`@keyframes` lleva un comentario `/* ... */` antes,
   ten cuidado al prefijar selectores: no insertes `html body` dentro del preludio.

## Regla de la "X" de cierre en modales (admin)

Todos los botones de cierre **X** del panel admin deben verse **idénticos al del
login** (misma forma, tamaño, escala y rotación) y con el **mismo color verde
`#15803d` en reposo y en hover, en TODOS los modales sin excepciones** (Ampliación X,
2026-11-06, prevalece sobre la Ronda 2: ya no hay X gris en reposo, ni roja en peligro,
ni blanca en cabeceras verdes).

Referencia de geometría (login): `Styles/styles-auth-modal.css` (~45-81) y
`Styles/styles-login.css` (~607-645):
`position:absolute; top/right:16px; width/height: clamp(36px, 8vw, 44px);
border:2px solid #15803d; border-radius:50%; background:#f0fdf4;
color:#15803d; font-size: clamp(1.4rem, 4vw, 1.8rem); line-height:1;
box-shadow:none;` → hover: `background:#f0fdf4; color:#15803d;
border-color:#15803d; transform: none;` (Ronda 8, QA-80: el botón ya no
gira; solo gira el glifo ×, que vive en un `<span class="x-glyph">`
dentro del botón/enlace: el span hace `transform: rotate(90deg)` en
hover. Ver «Ronda 8» abajo. La regla unificada de admin
(styles-users-admin.css) NO se tocó en la Ronda 8 y sigue girando el
botón entero: fuera de alcance, pendiente de decisión del usuario.)

La regla unificada vive en `Styles/styles-users-admin.css` (bloque ~3350), **sin
scope `.admin-main`** (para cubrir modales fuera de `.admin-main`). Cubre:
`.modal-close`, `.btn-close-universal`, `.comp-modal-close`,
`.va-modal-close-icon`, `.modal-close-caja`, `.cat-modal-close-btn`,
`.prov-modal-close`. Las variantes rojas de peligro (`.is-danger` / `.danger` en la X y
`#modalConfirmarEliminarProd/User .btn-close-universal`) se eliminaron en la Ampliación X:
ningún botón X lleva ya `is-danger`/`danger` y no existen reglas rojas ni blancas de X.

### Ampliación Ronda 5 (2026-11-06): la X es la misma EN TODOS LADOS, no solo en modales

La regla anterior cubre también: drawers (carrito, notificaciones), banners de aviso
(Kardex, Compras), el modal del escáner (`.ucs-btn-close`,
inyectado desde `Scripts/scanner-camara.js` y duplicado en
`Styles/Vistas/Cajero/catalogo_productos.css`), la X del sidebar oscuro del admin
(`.sidebar-close-btn`, móvil y escritorio) y las X de limpiar búsqueda. Las clases
de escáner están además en las reglas unificadas de `Styles/global.css`
(`:is(...)` ~557 y `html body :is(...)` ~1054), por si su hoja propia no carga.
**Ronda 12 (2026-11-07, QA-92) — EXCEPCIÓN: las X de cierre de las
notificaciones/toasts (`.toast-close`, `.top-toast-close`, `.toast-close-top`,
`.co-toast-close`, `.caserita-toast-close`) ya NO llevan el diseño grande y
verde del login: son una × pequeña y gris (#64748b, 20px, sin círculo, sin
borde, sin fondo y sin giro), como en la captura image-54 del usuario. Cada
una se define en su propia hoja; ya no están en las reglas unificadas de
`Styles/global.css`.**
### Ronda 6 (2026-11-06): panel de acceso en 2 columnas y ?v=6 en acceso

- `Styles/styles-login.css` fija en escritorio `.auth-recovery-container` y
  `.auth-pin-container` a 2 columnas explícitas (`minmax(280px, 1fr)
  minmax(340px, 1.05fr)`, como el modal de login) y `.left-panel` a
  `display:flex`. A propósito SIN prefijo `html body`: con más especificidad
  esa regla ganaría a la media query de móvil y el panel no se ocultaría.
  No añadir el prefijo ahí.
- La X de las páginas standalone (Recuperar, Nueva contraseña, PIN) es la
  misma clase del login (`btn-close-cart`); su posición la da
  `.login-card .btn-close-cart` en `styles-login.css` y `.login-card` lleva
  `position:relative` en CSS: ya no llevan style inline de posición.
- `?v=6` en TODOS los CSS/JS de las páginas standalone de acceso y de las
  vistas que alojan el modal de login (home, detalle, términos): sin
  versión, el navegador sirve CSS viejo en caché (causa raíz de la Ronda 6:
  panel oculto y X distinta). Al subir de versión, subir el número en
  todas a la vez.
### Ronda 7 (2026-11-06): la X de acceso/login, una sola regla y el glifo ×

- La diferencia real entre la X del login y la de Recuperar/PIN/Nueva NO
  era el círculo, el relleno, el anillo ni la posición (medidos idénticos
  en las capturas del usuario: círculo 49px, relleno #f0fdf4, anillo 2px,
  16px del borde): era solo el glifo ×. El login usa <button> (conserva
  la fuente del navegador, Arial) y las standalone usan <a> (heredan
  Inter del body); ninguna regla fijaba font-family. El peso 200 que pide
  la regla unificada :is(...) no existe ni en Arial ni en Inter (Inter
  se carga solo con pesos 400-900), así que en ambos casos el navegador
  usa el 400: el peso final era el mismo, la FAMILIA era la diferencia
  (el × de Arial tiene 64 píxeles verdes y trazo de 3px; el de Inter,
  23 píxeles y trazo de 1px). No buscar la diferencia en tamaño ni en
  posición: ya eran iguales.
- `Styles/global.css` tiene ahora LA regla única compartida de la X de
  acceso/login (`html body .auth-container-redesign .btn-close-cart` y
  `html body .login-card .btn-close-cart`, especificidad (0,2,2)): define
  TODO lo visual, incluido `font-family: Arial` y `font-weight: 400`.
  Solo cubre la X dentro de `.auth-container-redesign` y `.login-card`
  (y `.auth-modal-close-btn` suelto); la X del carrito y las demás no las
  toca. Las reglas por hoja (styles-auth-modal.css:45,
  styles-login.css:629) conservan la geometría con los mismos valores y
  su comentario remite a la regla compartida para el glifo: no fijar
  font-family/font-weight en esas reglas, o divergirían otra vez.
- `?v=7` en todas las páginas tocadas (standalone de acceso + vistas que
  alojan el modal: home, detalle, términos). Al subir de versión, subir
  el número en todas a la vez.
### Ronda 8 (2026-11-06): en hover solo gira el ×, el círculo queda quieto

- Mecanismo (QA-80): en código ningún valor cambiaba el tamaño del círculo
  en hover — lo que giraba era EL BOTÓN ENTERO (cuadrado de clamp 36-44px
  con border-radius 50%) durante una transición de 0.2s; al girar el
  cuadrado completo, sus esquinas barrían una diagonal ~41% mayor que el
  diámetro del círculo y los trazos del glifo barrían en diagonal, y el
  ojo lo leía como que el círculo "se agrandaba/respiraba". La
  corrección elimina ese mecanismo de raíz: el botón no se mueve nada.
- El `&times;` de las 4 pantallas de acceso vive ahora en un
  `<span class="x-glyph" aria-hidden="true">` dentro del botón/enlace
  (auth_modal.php:30, recuperarPassword.php:33, verificarPin.php:40,
  nuevaPassword.php:31). El `<a>` sigue yendo a index.php y el
  `<button>` sigue cerrando el modal (onclick/href intactos).
- `Styles/global.css`, regla compartida: el hover del BOTÓN es
  `transform: none` explícito (especificidad (0,3,2): gana a las
  unificadas `:is(...)` (0,2,2)/(0,2,0) y a las por hoja (0,3,0)); el
  span `.x-glyph` (inline-flex, 100% x 100% del botón, centro exacto
  del círculo, fuente heredada del botón: Arial 400) hace
  `transform: rotate(90deg)` solo en hover del botón. El círculo queda
  idéntico en reposo, hover, active y focus: mismo width/height, borde,
  fondo, sin escala, sin sombra, sin cambio de padding.
- `Styles/styles-login.css` y `Styles/styles-auth-modal.css`: sus hover
  de la X de acceso/login pasaron a `transform: none` (remiten a la
  regla compartida y al span). NO tocar `Styles/styles-carrito.css:210`:
  la X del cajón del carrito sigue con su hover actual (gira el botón
  entero); si el usuario quiere el mismo trato ahí, es un seguimiento,
  no de esta ronda. Tampoco se tocó el `scale(1.08)` de
  `.cart-remove-btn:hover` (styles-carrito.css:436): es el botón de
  quitar producto (papelera SVG), no una X en círculo.
- `?v=8` SOLO en los enlaces CSS/JS de las 4 páginas de acceso. Las 3
  vistas que alojan el modal (home, detalle, términos) siguen en `?v=7`
  para global.css: las toca el agente de rendimiento (QA-81) en paralelo
  y el padre aplicará el `?v=8` ahí al reconstruir el ZIP si hace falta.
  El usuario debe hacer Ctrl+F5 tras copiar los archivos.
- En esta ronda no se tocó ninguna función PHP/JS, así que no hay
  docblocks nuevos de "Toma/Devuelve:"; la documentación es con
  comentarios "Hace:" en el CSS.


Excepción justificada de tamaño (mismo diseño, misma rotación, solo más pequeña):
las X que viven DENTRO de un input de búsqueda (`.search-clear`,
`.kardex-clear-search`, `.kardex-prod-clear`) miden 22px en vez de 36-44px, porque
un círculo de 36px desbordaría el input; se muestran con `display:block` desde JS,
así que su centrado usa `line-height: 22px` + `text-align: center`, no solo flex.
**Ronda 9 (2026-11-06, QA-82): las X de los buscadores ya NO llevan círculo:
solo el glifo × verde #15803d, sin fondo, sin borde y sin border-radius (tampoco
en hover). La excepción de tamaño (22px) sigue. La X nativa del navegador en los
inputs `type="search"` se reestiliza igual (× verde sin círculo, vía
`::-webkit-search-cancel-button`); donde ya hay botón propio de limpiar, la
nativa se oculta para no duplicarla.**
**Ronda 11 (2026-11-07, QA-87) — EXCEPCIÓN: la X del buscador del encabezado de
la tienda (`.search-clear`, captura imagen-47 del usuario) vuelve a llevar DISCO
gris (#e2e8f0, × #64748b, 22px, gira 90° en hover) y es la misma en TODAS las
páginas; las demás X de limpiar búsqueda (Kardex, POS) siguen sin círculo
(Ronda 9).**
No reintroducir X grises/blancas/rojas/teal en banners ni buscadores: el
banner de aviso usaba `color:inherit` y salía rojo en error; ahora lleva
`btn-close-universal` sin style inline. (La X de las notificaciones/toasts
SÍ es gris pequeña desde la Ronda 12, QA-92, por orden del usuario: no
volver a ponerle el diseño grande y verde del login.)

`styles-users-admin.css` se carga en: `usuarios_admin`, `mi_perfil_admin`,
`inventario`, `caja_punto_venta` (Cajero), `caja_admin`,
`ventas_admin`, `dashboard_ganancias`, `proveedores_admin`, `categorias_admin`,
`compras_admin`, `carrusel_admin`, `delivery_admin`, `kardex_admin`; y se inyecta
vía `Scripts/admin-spa.js` en la navegación POS. **NO** se carga en el storefront
(home/cuenta), por eso las reglas sin `.admin-main` no afectan la tienda.

### Al crear o editar un modal en admin

- El botón de cierre X debe usar la clase cubierta (p. ej. `btn-close-universal`)
  y solo `position:absolute; top:...; right:...` inline si hace falta ubicarlo.
- **Ronda 9 (2026-11-06, QA-82) — REGLA NUEVA, reemplaza la anterior: si el modal
  tiene botón Cancelar (o Cerrar, o equivalente que solo cierre) al pie, la X
  SOBRA: quítala. El cierre es el botón Cancelar (y el clic fuera, donde exista).
  Antes la regla decía lo inverso (si el modal tiene X, quitar el botón de pie);
  el usuario ordenó lo contrario y esta es la que manda.**
- Si el modal **no** tiene botón Cancelar/Cerrar, CONSERVA su X (si no, no habría
  forma de cerrarlo). No dejes modales sin ninguna forma de cerrarse.
- **Ronda 10 (2026-11-07, QA-83):** `Scripts/normalizador-modales.js` ya NO borra
  botones "Cancelar": solo añade `btn-close-universal` a las X existentes. El bloque
  que los eliminaba era la regla vieja (inversa a esta) y se quitó; no reintroducirlo.

### Ronda 11 (2026-11-07, QA-84–QA-90): notificaciones, buscador, imágenes y favicon

- **Notificación debajo del carrito (QA-84):** la pila de toasts
  (`.caserita-toast-stack`, `Scripts/carrito.js` y `Styles/styles-home.css`) tiene
  z-index **100010**, por debajo del overlay del carrito (100020), el cajón
  (100025) y el confirm (100040): con el carrito abierto la notificación queda
  debajo y no se ve; con el carrito cerrado se ve normal. No subir el z-index
  del toast por encima del carrito.
- **Sin aviso al +/− dentro del carrito (QA-85):** `actualizarCantidad()`
  (carrito.js) tiene el parámetro `silenciarToast`; los botones +/− del cajón lo
  pasan en true: el cambio de cantidad ya se ve en vivo en la grilla. El aviso
  de "Producto eliminado" y el de error se mantienen siempre.
- **Scroll del fondo bloqueado (QA-86):** `abrirCarrito()`/`cerrarCarrito()`
  (carrito.js, y la ruta de reserva de `Scripts/app.js`) añaden/quitan la clase
  `cart-open` también en `<html>`; `Styles/styles-carrito.css` tiene
  `html.cart-open, html.cart-open body { overflow: hidden; }`. El cajón sigue
  desplazando su propia lista (`.cart-items` con overflow-y:auto).
- **Buscador único (QA-87):** la barra de búsqueda del encabezado es la misma en
  todas las páginas (`Views/Home/partials/header_principal.php`); su X de limpiar
  (`.search-clear`) es la de la captura imagen-47: disco gris #e2e8f0, × #64748b,
  22px, gira 90° en hover.
- **Causa raíz de las diferencias entre páginas (QA-87/QA-89):**
  `Views/Home/categoria_productos.php` cargaba los CSS SIN `?v=`, así que el
  navegador servía CSS viejo en caché (X del buscador distinta, X del login sin
  rotación, y el bloqueo de scroll). Todos los CSS/JS de `Views/` llevan ahora
  `?v=11`. Al subir de versión, subir el número en todas a la vez.
- **Imágenes de producto (QA-88):** todas las tarjetas usan la imagen de la BD
  (`$producto['imagen']`); el ÚNICO fallback es `Images/logo_backup.png` (casita
  negra, visible sobre blanco) en home, categoría, detalle, búsqueda, checkout,
  cuenta y pedido. Ya no se usa `Imagenes/producto-placeholder.png` (copia de la
  casita BLANCA, invisible sobre blanco) ni `Imagenes/sin-imagen.png`. Las
  imágenes estáticas de Unsplash de las fichas de categoría del inicio se
  quitaron: si la BD no tiene imagen, sale el mismo fallback. La foto del Limón
  Sutil (PROD-0006) en la BD es una URL de Unsplash que hoy da 404: hay que
  subirle una foto real en el admin, es un dato, no código.
- **Favicon (QA-90):** el icono de pestaña es `Images/logo_backup.png` (PNG,
  `?v=11`) en TODAS las vistas; el archivo `favicon.ico` de la raíz se eliminó.
  No volver a crear `favicon.ico` ni a enlazarlo.

### Ronda 12 (2026-11-07, QA-91–QA-92): flechas del carrusel y X de notificación

- **Flechas del carrusel y del hero (QA-91):** la causa era UNA llave `}` que
  faltaba en `Views/Home/home_usuario.php` (`mostrarModalAyuda`, el
  `else if (tipo === 'delivery')` nunca se cerraba; se perdió en la Ronda 5
  al quitar la rama 'terminos'). Sin esa llave, TODO el `<script>` de inicio
  no se ejecutaba: ni `moverCarrusel` (flechas de Ofertas del Día y de los
  bloques de categorías), ni las flechas del hero, ni su avance automático
  cada 5 s, ni el sidebar, ni las píldoras de filtro, ni los botones
  Agregar/+/- de las tarjetas, ni el modal de ayuda, ni el banner de
  cookies. Al quitar o mover ramas `if/else if` en un `<script>` inline,
  comprobar con `node --check` el bloque extraído (sin las etiquetas PHP)
  antes de entregar: un solo error de sintaxis mata todo el bloque.
- **X de notificación pequeña (QA-92):** las X de cierre de las
  notificaciones/toasts (`.caserita-toast-close`, `.toast-close`,
  `.top-toast-close`, `.toast-close-top`, `.co-toast-close`) son una ×
  pequeña y gris (#64748b, 20px, sin círculo, sin borde, sin fondo y sin
  giro; en hover solo oscurece a #0f172a), como en la captura image-54 del
  usuario. Cada una se define en su propia hoja; ya NO están en las reglas
  unificadas de `Styles/global.css` ni llevan el diseño grande y verde del
  login. La X del panel de notificaciones (`.btn-close-notif`, el desplegable
  de la campana) SÍ sigue con el diseño del login: es el cierre de un panel,
  no de una notificación.

### Ronda 13 (2026-11-07, QA-93–QA-97): ofertas, toggle, salir y menú activo

- **Ofertas del Día (QA-93):** la sección de inicio solo muestra productos
  CON descuento real (`precio_anterior > precio`), ordenados por mayor
  porcentaje, igual que la página de Ofertas (`controllersCategory.php`).
  Antes mostraba cualquier sugerencia (`es_sugerencia=1`) y algunas, como
  el Limón, no tenían descuento: no se veía que fueran ofertas. Si ninguna
  sugerencia tiene descuento, se muestran las sugerencias como antes para
  no dejar la sección vacía (`Views/Home/home_usuario.php`, `$ofertasDelDia`).
- **Verde pedido (QA-94):** el interruptor "Editar" de Mi información
  (`Scripts/cuenta.js:52`) era teal `#0d9488` al activarse; ahora es el
  verde pedido `#15803d`. Igual el interruptor de Mi perfil (admin/staff,
  `Styles/Vistas/Perfil/mi_perfil.css:262`, antes `#065f46`) y los bordes de
  foco de los filtros de pedidos en `Styles/styles-cuenta.css` (antes teal).
  El verde del usuario es `#15803d` (y `#16a34a` como verde claro): no
  reintroducir teal `#0d9488`/`#0d5f6e`/`#065f46` en la tienda ni en Mi cuenta.
- **"Cerrar sesión" del perfil (QA-95):** ya NO va relleno de rojo
  (`Styles/styles-cuenta.css`, `.cuenta-logout-sidebar-btn`): fondo
  transparente, letra y borde en rojo vino `#C62828`, como el botón
  "Cerrar Sesión" del menú móvil (`.btn-logout`). Relleno parecía el ítem
  activo. En hover solo un fondo rojo muy claro (`#fef2f2`).
- **Ítem activo del menú (QA-96, CORREGIDO en Ronda 14, QA-98/QA-99):** la
  Ronda 13 puso el activo con letra verde claro + línea horizontal naranja
  en Mi cuenta y en el menú móvil; el usuario lo corrigió en la Ronda 14:
  en **Mi cuenta el activo vuelve a ser el de antes (fondo verde oscuro
  `#15803d` con letra blanca)** y en el **ecommerce la línea es VERTICAL
  (3×20px) y solo el principal muestra activo** (ver Ronda 14).
- **"MENÚ PRINCIPAL" e "Inicio" (QA-97):** el título "MENÚ PRINCIPAL" ya
  no va en verde (`#15803d` → gris neutro `#64748b` en `.sidebar-title` y
  en los dos títulos inline del menú de personal en
  `Views/Home/partials/mobile_sidebar.php`): el verde es el color de lo
  activo y el título parecía un ítem seleccionado. "Inicio" conserva su
  marca de activo solo cuando se está en inicio, con el estilo nuevo
  (QA-96). En pantallas táctiles el `:hover` se quedaba pegado tras tocar
  y la letra quedaba verde como si el ítem estuviera activo: los hover de
  los enlaces del menú están anulados en `@media (hover: none)`; en
  escritorio (ratón) el hover verde sigue igual.
  **Ronda 14 (QA-100): el texto "MENÚ PRINCIPAL" se quitó del todo**
  (cliente y personal): es obvio que es el menú. Queda "OPERACIONES" como
  título de sección en el menú de personal.

### Ronda 14 (2026-11-07, QA-98–QA-102): línea vertical, principal activo, Plin y efectivo

- **Mi cuenta: activo como estaba (QA-98):** el ítem activo del sidebar de
  Mi cuenta (`.cuenta-menu-item.active`, base y responsive en
  `styles-cuenta.css`) vuelve a fondo verde oscuro `#15803d` con letra
  blanca y sombra. La línea naranja NO va en Mi cuenta: solo en el
  ecommerce. El botón "Cerrar sesión" sin relleno rojo (QA-95) se mantiene.
- **Ecommerce: línea VERTICAL, solo el principal activo (QA-99):** la línea
  naranja es vertical (3×20px), no horizontal. Solo el ítem PRINCIPAL
  (nivel 1) muestra activo: letra verde claro `#16a34a` + línea vertical
  naranja al costado. Los SUBMENÚS (nivel 2 y 3) NUNCA muestran activo, ni
  estando en esa categoría: solo su hover (letra verde + línea vertical
  naranja). La barrita `::before` va siempre presente en transparente para
  no mover el texto al pasar el ratón. Aplica a los dos menús del
  ecommerce: el menú hamburguesa (`.sidebar-leaf-link.level-1.is-active`,
  `.sidebar-acc-main-link.is-active`, `.sidebar-ofertas-link.is-active`;
  las reglas `.is-active` de nivel 2 y 3 se eliminaron) y la barra verde
  horizontal (`.tier2-nav-item.active>a`; **Ronda 15, QA-103: la barra
  verde es la ÚNICA con línea horizontal: el activo vuelve al subrayado
  naranja y la barrita vertical se quitó de ahí**; las reglas `.is-active`
  de `.tier2-sub-link` y del flyout se eliminaron). El PHP sigue poniendo
  la clase `is-active` en los submenús: no tiene estilo a propósito, no
  volver a darle uno. En táctil el hover (y su línea) se anula en
  `@media (hover: none)`, también para el tier2.
- **Sin "MENÚ PRINCIPAL" (QA-100):** el texto se quitó del menú móvil
  (cliente y personal, `Views/Home/partials/mobile_sidebar.php`).
- **Sin Plin en el pie (QA-101):** el pie dice "Yape • Visa • Mastercard"
  (`Views/Home/partials/footer.php:69`); también se quitó del texto de
  ayuda de inicio (`home_usuario.php:1371`). Plin sigue fuera del checkout
  (inactivo en la BD y fuera del filtro QA-03). No quitar Plin del POS
  (el cajero lo tiene en sus vistas) sin que el usuario lo pida.

- **Efectivo contra entrega de vuelta (QA-102):** el checkout vuelve a
  ofrecer "Pago en efectivo al recibir" (`Models/checkoutModel.php`,
  `getMetodosPagoActivos()`). El filtro QA-03 lo excluía en SQL aunque la
  fila estaba activa en la BD; ahora el filtro admite Yape, tarjeta y
  efectivo (por nombre: `%efectivo%` / `%recibir%`). Plin y Transferencia
  siguen fuera. La vista y el JS ya trataban el efectivo (panel de monto
  y vuelto, envío directo sin MercadoPago): no hizo falta tocarlos. Esta
  decisión REVOCA la de la Ronda 1 (efectivo fuera del checkout online).

### Ronda 15 (2026-11-07, QA-103–QA-104): barra con subrayado y encabezado activo dentro

- **Barra verde: solo ella con línea horizontal (QA-103):** el activo del
  principal en la barra verde horizontal vuelve al subrayado naranja de
  siempre (`border-bottom-color: #ea580c` en hover y en activo); la
  barrita vertical `::before` se quitó de ahí. La línea vertical naranja
  solo va en el menú hamburguesa y en los hover de los submenús.
- **Encabezado activo también dentro de sus subcategorías (QA-104):** al
  entrar a una subcategoría o a un producto, su encabezado (el principal)
  tiene que seguir activo. En el menú hamburguesa el enlace del grupo
  (`.sidebar-acc-main-link`) solo se marcaba activo cuando la URL llevaba
  el nombre exacto del grupo: ahora se marca activo siempre que el grupo
  sea el momento activo (`$isGrupoExact = $isGrupoActive || nombre
  exacto`). En la barra verde y en el sidebar, el momento activo se
  resolvía solo por el primer producto de la lista (que puede no traer
  `id_momento` si no tiene `id_grupo`): ahora se resuelve por la jerarquía
  de la propia URL con `resolverMomentoPorUrl()` (en
  `Views/Home/partials/navigation_data.php`: hoja `id` → grupo →
  momento; `id_grupo` → grupo → momento; `nombre` exacto) y, como último
  recurso, por el primer producto de la lista CON `id_momento` (no solo
  el primero). Los submenús siguen sin mostrar activo: solo el principal.

### Ronda 16 (2026-11-08, QA-105–QA-112): fondo quieto, Yape sin captura, efectivo y errores en modal

- **Fondo que no se mueve (QA-105):** con el menú hamburguesa o un modal
  abierto, la página de fondo NO se desplaza. La causa: el scroll solo se
  bloqueaba en `<body>` (y en detalle de producto y en términos ni eso).
  Ahora se bloquea en `<html>` y en `<body>`: `app.js` pone/quita la clase
  `sidebar-open` en `<html>` (`html.sidebar-open, html.sidebar-open body
  { overflow: hidden; }` en `styles-home.css`, mismo patrón que el carrito
  en la Ronda 11) y los handlers jQuery de `home_usuario.php`,
  `detalle_producto.php` y `terminos_condiciones.php` bloquean `<body>` y
  `<html>` al abrir y los liberan al cerrar. El menú además tiene
  `overflow-y: auto` propio: si es más alto que la pantalla, se desplaza
  dentro de sí mismo. Los modales del checkout usan
  `html.co-modal-open, html.co-modal-open body { overflow: hidden; }`
  (`styles-checkout.css:56`).
- **Tarjeta: sin distintivo (QA-106):** se quitó la píldora gris
  "💳 Tarjeta" junto a "Número de tarjeta" (`Views/Checkout/checkout.php`
  y su actualización en `Scripts/checkout.js`): la marca ya se ve en la
  tarjeta visual de arriba. La detección de marca (Visa/Mastercard/Amex)
  sigue viva para la tarjeta visual y el CVV.
- **Último paso sin separación (QA-107):** el botón "Hacer pedido" del
  paso 3 llevaba `margin-top: 16px` en `.co-btn-submit`, así que quedaba
  26px separado de "Volver al pago" (10px de gap + 16px de margen),
  mientras que en los pasos 1 y 2 solo hay 10px de gap. Se quitó ese
  margen: el contenedor ya da el margen y el gap. En el modal de
  confirmación el botón sigue con su espacio (el pie tiene padding 16px).
- **La X de los modales (QA-108):** la X se veía fina y giraba el círculo
  entero al pasar el ratón. Ahora el glifo (×) es **Arial 400** (igual que
  la del login, Ronda 7) en la regla unificada de `Styles/global.css`
  (antes la fuente de la página con peso 200), y **solo gira el glifo**:
  la X del checkout lleva `<span class="x-glyph">` y su CSS hace girar
  solo el glifo (`styles-checkout.css`); la X de Mi cuenta ya tenía
  `<span class="modal-close-glyph">` y su CSS hace lo mismo
  (`styles-cuenta.css`, con prefijo `html body` para ganarle a la regla
  global). El círculo queda quieto (QA-80).
- **Yape sin captura (QA-109):** la captura de pantalla ya NO es
  obligatoria: el código de aprobación de 6 dígitos de la misma app Yape
  + el celular son la prueba. El servidor (`Controllers/controllersPedido.php`)
  ya no exige el archivo para Yape (solo para otros métodos con
  `requiere_comprobante` que sigan activos); si la captura viene igual, se
  guarda como antes. El código y el celular se guardan en
  `pago_verificacion` para la aprobación manual. Yape siempre nace
  "Por Verificar" (`Models/pedidoModel.php`: se trata como verificación
  por nombre, aunque su fila no tenga `requiere_comprobante=1`): nunca va
  a la pasarela de MercadoPago.
- **Error de pago en modal (QA-110):** el error ya NO es un toast que se
  borraba solo a los 5 s: es un modal como el de confirmación
  (`#modalErrorCheckout` en `checkout.php`, sin X — QA-82: el botón es el
  cierre — y un solo botón "Entendido"). En `Scripts/checkout.js`,
  `mostrarToast(mensaje, 'error')` ahora llama a `mostrarModalError()`
  (mismo texto amigable de antes); éxito e info siguen siendo toasts.
- **Efectivo permitido al confirmar (QA-111):** el pedido con "Pago en
  efectivo al recibir" se rechazaba al confirmar ("no está disponible para
  compras en línea"). La Ronda 14 lo había devuelto al listado de métodos
  (`checkoutModel.php`), pero el controlador (`controllersPedido.php`,
  guarda QA-03) lo seguía bloqueando en el envío. Ahora la guarda solo
  bloquea Plin y Transferencia; Yape, tarjeta y efectivo entran. Esta
  decisión REVOCA la parte de la Ronda 1 que dejaba el efectivo fuera.
- **Toggle "Editar" verde (QA-112):** el interruptor de "Mi información
  personal" se veía cian porque `Scripts/cuenta.js` se cargaba SIN `?v=`
  (el navegador servía la versión vieja con `#0d9488` de antes de la
  Ronda 13). Ahora el script lleva `?v=16` y el color lo manda el CSS
  según el estado del checkbox (`#sliderPerfil` gris apagado,
  `#15803d` encendido en `styles-cuenta.css`), no el JavaScript; el
  fondo inline del interruptor se quitó de `mi_cuenta.php`.

### Ronda 17 (2026-11-08, QA-113–QA-121): método sin borde, X igual al login, error rojo, validación en el campo, ticket digital y hora del Perú

- **Método de pago sin borde (QA-113):** la opción elegida ya NO lleva
  borde verde ni fondo verde alrededor: solo quedan las líneas (el borde
  gris normal de la opción). La selección se marca con el punto verde
  del radio (`.co-option.active .co-radio-dot::after`). El hover tampoco
  pinta el borde de verde (solo levanta la tarjeta y la sombra).
- **La X del modal de confirmación (QA-114):** la X se seguía viendo fina
  y pequeña: `Styles/styles-checkout.css` ponía `font-size: 1.1rem` en
  `.co-modal-close` y tapaba el clamp (1.4–1.8rem) de la regla unificada
  del login. Se quitó ese tamaño y la X lleva Arial 400 en su propia
  hoja (ya no depende de que cargue `global.css`); las reglas de hover
  y del glifo llevan prefijo `html body` para ganarle a la regla global
  sin importar el orden de carga. La X del checkout es ahora idéntica a
  la del login (mismo círculo, mismo tamaño, mismo glifo grueso, solo
  gira la ×).
- **Modal de error rojo (QA-115):** el modal de error de pago lleva su
  icono de error rojo (círculo #C62828 con "!" blanco, SVG inline en
  `checkout.php`, clase `co-modal-error`), la etiqueta "ERROR" en rojo
  y el botón "Entendido" en rojo (`.co-btn-danger`, #C62828). Es un
  error: se ve como un error.
- **Validación en el mismo campo (QA-116):** el celular Yape, el código
  de 6 dígitos, el número de tarjeta, el vencimiento, el CVV, el nombre
  y el monto en efectivo se validan AHÍ MISMO: al salir del campo
  (blur) el error sale debajo del campo, en rojo (`.co-field-error`),
  con el borde del campo en rojo; al corregirlo (input) el error se
  limpia solo. No hay que esperar a "Hacer pedido". El vencimiento se
  valida también contra la fecha (mes 01–12 y no vencida), y el número
  con Luhn (`luhnValido` en `checkout.js`). La validación del envío
  (`goNext2` y `procesarEnvioPedido`) sigue como respaldo.
- **Efectivo sin negativos (QA-117):** el monto en efectivo no acepta
  números negativos: el campo lleva `min="0"` y al teclear un negativo
  se corrige a 0 (`validarMontoEfectivo` en `checkout.js`); el servidor
  (`controllersPedido.php`) rechaza el monto negativo con 422.
- **Ticket digital (QA-118):** la confirmación es un ticket digital
  (`Views/Pedido/pedido_confirmado.php` + `Styles/styles-pedido_confirmado.css`):
  cabecera con el número de pedido grande, línea de corte perforada
  (guiones + muescas en los bordes), datos, productos, totales y pie
  ("¡Gracias por tu compra!" + "Este ticket también llegó a tu
  correo"). El ticket muestra el ESTADO REAL del pedido (antes decía
  siempre "Aprobado", incluso para Yape, que queda "Por Verificar"):
  verde "En preparación"/"Entregado", ámbar "Por verificar"/"Pendiente",
  rojo "Cancelado".
- **El ticket llega al correo (QA-119):** la plantilla
  `generarHtmlConfirmacionPedido` (`Models/notificacionEmailModel.php`)
  es el mismo ticket (cabecera verde sólida — sin degradado, que muchos
  clientes de correo no muestran —, número grande, fecha en hora del
  Perú, estado real, línea de corte). El correo ya se enviaba (Yape y
  efectivo al crear el pedido; tarjeta tras confirmar MercadoPago): si
  no llega, revisar que el `.env` tenga `SMTP_USERNAME` y
  `SMTP_PASSWORD` (clave de aplicación de Gmail); sin ellos el envío
  cae al `mail()` de PHP, que en XAMPP no suele funcionar.
- **Carrito sin número cuando está vacío (QA-120):** el distintivo del
  carrito se esconde con 0 (`is-empty` en `Styles/styles-home.css`,
  puesto por `Scripts/carrito.js` y por `Views/Home/partials/header_principal.php`):
  solo aparece cuando ya hay 1 producto o más.
- **Hora del Perú (QA-121):** la hora de los pedidos es la del Perú
  (UTC-5, sin horario de verano), no la de la computadora: la sesión de
  MySQL usa `SET time_zone = '-05:00'` al conectar
  (`Core/dataBase.php`), así `NOW()` guarda hora peruana aunque la zona
  horaria de la PC esté mal puesta; y al mostrar la fecha se usa
  `DateTimeImmutable` con `America/Lima` (confirmación y correos). Si el
  RELOJ de la PC está desfasado (no solo su zona horaria), eso solo se
  arregla activando "Establecer hora automáticamente" en Windows: la
  aplicación no puede saber la hora real sin un servidor de hora.

### Ronda 18 (2026-11-08, QA-122–QA-125): error centrado, tarjeta validada antes de confirmar, Cancelar en vez de X, notificaciones en el submenú

- **Error centrado (QA-122):** el icono de error del modal de pago va
  CENTRADO (`.co-modal-error-icon` con `display: flex;
  justify-content: center`), no en la esquina izquierda.
- **Tarjeta validada antes de confirmar (QA-123):** el error "No se pudo
  validar la tarjeta" salía al final (al confirmar el pedido). Ahora la
  tarjeta se valida al dar "Ver confirmación" (`goNext2` en
  `checkout.php` llama a `window.validarTarjetaAntesDeConfirmar` en
  `Scripts/checkout.js`): si falla, el error sale en el paso 2 y NO se
  avanza al paso 3. La validación + tokenización vive en una sola
  función (`tokenizarTarjeta(cb)`), que usan tanto la validación previa
  como el envío (`tokenizarTarjetaYEnviar`, que además reutiliza el
  token guardado en `window.mpCardTokenData` si ya se validó). Si se
  edita la tarjeta tras validarla, el token se borra (listener de
  `input` en los 4 campos) y se vuelve a validar al confirmar. El botón
  "Ver confirmación" dice "Validando tarjeta..." mientras valida.
- **Cancelar en vez de X (QA-124):** los modales del checkout
  (confirmación, "Mis direcciones" y "Registrar nueva dirección") ya
  NO tienen la X con círculo: el cierre es el botón "Cancelar"
  (`.co-btn-secondary`) en el pie, junto a la acción ("Sí, hacer
  pedido", "+ Nueva dirección", "Guardar dirección"). Los dos botones
  del pie ocupan la mitad cada uno (regla general en
  `styles-checkout.css`; la de `#modalConfirmarPedido` ya existía de
  antes). Esto extiende QA-82 a los modales del checkout (con Cancelar
  no hay X). El modal de error no cambia: no tiene X y su cierre es
  "Entendido". El modal de dirección de Mi cuenta conserva su X.
- **Notificaciones en el submenú (QA-125):** el número de
  notificaciones salía en el botón "cliente" pero no en el submenú. El
  item "Notificaciones" del desplegable lleva ahora su propio contador
  rojo (`.user-dropdown-badge` en `Styles/styles-home.css`, con el
  mismo número `$cantPedidosActivos` de `header_principal.php`). El
  conteo de `Scripts/app.js` actualiza los dos (antes solo el botón);
  el descuento al marcar como leído (`notificaciones_drawer.php`) ya
  tocaba la clase `.user-dropdown-badge`, pero el elemento no existía.

### Ronda 19 (2026-11-08, QA-126–QA-127): totales a todo el ancho y logo dentro del ticket

- **Totales a todo el ancho (QA-126):** el bloque de totales del ticket
  (subtotal, envío, total) ocupaba solo 320px a la derecha
  (`.summary-block` con `max-width` y `margin-left: auto`). Ahora ocupa
  todo el ancho del ticket (`Styles/styles-pedido_confirmado.css`).
- **Logo dentro del ticket (QA-127):** el logo y el nombre "La
  Caserita" estaban FUERA del ticket (sobre la boleta, en el fondo de
  la página). Ahora van dentro del ticket, arriba de todo
  (`Views/Pedido/pedido_confirmado.php`), y ya no llevan `no-print`:
  el ticket se imprime completo, con su logo.

### Ronda 20 (2026-11-08, QA-128): modales del checkout como el de eliminar del carrito

- **Diseño centrado (QA-128):** los modales del checkout (confirmación,
  direcciones, nueva dirección y error) siguen el diseño del modal de
  eliminar del carrito ("¿Eliminar producto?"): icono centrado arriba,
  título y texto centrados, Cancelar + acción abajo. El icono es un
  círculo verde 54px (`.co-modal-icon` en `Styles/styles-checkout.css`,
  igual que `.cart-confirm-icon` de `Styles/styles-carrito.css` pero
  verde `#dcfce7`/`#15803d`, porque es una confirmación y no una
  eliminación): check en el modal de confirmación, pin de ubicación en
  los dos de direcciones. El modal de error conserva su icono rojo
  (`.co-modal-error-icon`) y solo se le centró la cabecera. La clase
  `.co-modal-centered` centra la cabecera y quita la línea divisoria
  (el pie ya era Cancelar + acción desde la Ronda 18). El cuerpo
  (totales, lista de direcciones, formulario) sigue alineado a la
  izquierda: solo la cabecera va centrada.

### Ronda 21 (2026-11-08, QA-129): el botón "Hacer pedido" dice "Procesando..."

- **Botón en blanco al procesar (QA-129):** al dar "Hacer pedido" el
  botón quedaba verde y VACÍO. Causa: el JS (`Scripts/checkout.js`,
  `procesarEnvioPedido`) ocultaba el texto normal (`.co-submit-default`)
  y quitaba el atributo `hidden` del span "Procesando..."
  (`.co-submit-loading`), pero la regla CSS `.co-submit-loading {
  display: none; }` lo seguía ocultando (el CSS manda sobre el atributo
  `hidden`). Arreglo: `.co-submit-loading:not([hidden]) { display:
  inline-flex; ... }` en `Styles/styles-checkout.css`. El botón ya
  quedaba bloqueado (`disabled`) desde antes y se sigue bloqueando;
  solo faltaba que se viera el texto. Al fallar el pedido, el JS ya
  restauraba el texto y desbloqueaba el botón (no se tocó).

### Ronda 22 (2026-11-08, QA-130–QA-131): aceptación antes de preparar y stock atómico

- **Aceptación antes de preparar (QA-130):** TODOS los pedidos nacen
  "Pendiente" (`Models/pedidoModel.php`, `crearPedido`): antes el
  efectivo iba directo a "En Preparación" y el Yape quedaba "Por
  Verificar". El cajero o el administrador los acepta (en Ventas, con
  el cambio de estado que ya existía, o aprobando el pago Yape en
  Verificación de pagos) y ahí pasan a "En Preparación". El estado del
  PAGO sigue distinto por método (Yape: pendiente_verificacion;
  tarjeta: pendiente_pasarela; efectivo: pendiente/pagado). Yape ya no
  queda "Por Verificar" como estado del pedido: el código de 6 dígitos
  es la prueba que el admin revisa al aceptar (en su app Yape; Yape NO
  pasa por MercadoPago en esta tienda, así que nadie valida el saldo
  automáticamente). MercadoPago al confirmar la tarjeta deja el pedido
  "Pendiente" (antes lo ponía "En Preparación" y descontaba el stock
  ahí). La página de Términos y la nota del ticket ya dicen
  "Pendiente ... hasta que nuestro equipo lo acepte".
- **Stock atómico (QA-131):** el stock se descuenta AL ACEPTAR el
  pedido (`updateEstadoPedido`, transición Pendiente -> En
  Preparación), de forma atómica: transacción + pedido bloqueado
  `FOR UPDATE` + decremento con guarda (`stock >= cantidad`) en
  `producto` e `inventario`, con Kardex SALIDA ("Pedido aceptado #...").
  Si falta stock, la transición falla y el pedido sigue Pendiente, con
  el mensaje "Stock insuficiente para ... Disponible: X." (el admin lo
  ve en Ventas). Así dos compras a la vez — web contra web, o web
  contra caja/POS — no venden más de lo que hay: solo una consigue el
  stock. La caja ya descontaba así (`finalizarVenta`, con `FOR UPDATE`
  + guarda); el efectivo online NUNCA descontaba stock (bug): ahora
  lo descuenta al aceptar. La aprobación Yape (`aprobarPago`) sigue
  siendo la aceptación de esos pedidos (descuenta ahí mismo; si el
  pedido ya estaba aceptado, solo marca el pago verificado y la venta
  como pagada, sin descontar dos veces). Al cancelar, el stock solo se
  devuelve si el pedido ya había sido aceptado (antes
  `cancelarPedidoPasarela` lo devolvía solo por tener la pasarela
  aprobada). El chequeo de stock al crear el pedido (con `FOR UPDATE`)
  sigue como aviso rápido cuando ya no hay stock.

### Ronda 23 (2026-11-08, QA-132–QA-133): sin iconos en la modalidad y totales del detalle a todo el ancho

- **Sin iconos emoji en la modalidad (QA-132):** el usuario odia esos
  iconos. Se quitaron el 🛵 y el 🏪 de la modalidad en el detalle del
  pedido (`Views/Cuenta/detalle_pedido.php`) y en el ticket
  (`Views/Pedido/pedido_confirmado.php`): queda solo el texto
  ("Delivery a Domicilio" / "Recojo en Tienda"). El correo ya no los
  llevaba (`Models/notificacionEmailModel.php` pone el texto plano).
  Los ✓ de los pasos del tracker NO son emojis y se quedan.
- **Totales del detalle a todo el ancho (QA-133):** el bloque de
  totales del detalle del pedido (`.detalle-totals-box` en
  `Styles/Vistas/Cuenta/detalle_pedido.css`) tenía `max-width: 340px`
  y quedaba a la derecha, igual que el ticket antes de la Ronda 19
  (QA-126). Ahora ocupa todo el ancho (se quitaron el `max-width` y
  el margen, y la regla `max-width: 100%` del media query, que ya
  sobraba).

### Ronda 24 (2026-11-08, QA-134): los pagos Yape se pueden aprobar sin captura de voucher

- **El bug:** desde la Ronda 16 (QA-109) Yape ya no sube captura de
  voucher (la prueba es el código de 6 dígitos + el celular), pero la
  guarda QA-13 de `aprobarPago` (`Models/verificacionPagoModel.php`)
  seguía exigiendo un voucher no vacío para aprobar CUALQUIER pago.
  Resultado: los pagos Yape (con `captura_voucher` vacío, como los
  pedidos #00002 y #00003) NO se podían aprobar: el admin recibía
  "La verificación no tiene un comprobante válido para aprobar."
- **La corrección:** la guarda ahora depende del método (la consulta
  trae `mp.nombre` con un JOIN a `metodo_pago`): Yape se aprueba si
  tiene código de operación real (no vacío y distinto de 'S/C') +
  celular; los métodos con comprobante siguen necesitando un archivo
  de voucher real. Los marcadores 'VERIFICACION_AUTOMATICA' /
  'VERIFICACION_SISTEMA' siguen rechazados.
- **La columna `captura_voucher` NO se elimina:** el código la sigue
  usando (la guarda QA-13, `listarVerificaciones` y el controlador,
  que la escribe al crear la verificación). Para Yape queda vacía por
  diseño (no hay captura que subir); para métodos con comprobante
  guarda la ruta del archivo.

### Ronda 90 (2026-11-16): la boleta del detalle del repartidor ya no se ve como papel

El usuario pidio que no se viera como papel, solo como interfaz del repartidor. Se quito todo el aspecto de ticket termico de `Views/Repartidor/panel.php` y `Styles/Vistas/Repartidor/panel.css`: fuera la fuente monoespaciada (Courier), los bordes punteados, el encabezado centrado "TIENDA LA CASERITA / R.U.C." y el titulo "Boleta del pedido". Ahora es "Productos del pedido": una tabla normal de la interfaz (mismos colores del panel: encabezado #f8fafc, filas #edf1f1, texto #334155) con Cant. / Producto / P.U. / Total, y los totales en el pie de la misma tabla (Subtotal, I.G.V., Delivery y Total a pagar con fondo verde #f0fdf4). Los montos no cambian (misma formula que la boleta). Las clases `delivery-ticket*` y `delivery-detail-boleta` ya no existen (solo se usaban ahi). Verificado con el servidor embebido: detalle asignado e historial HTTP 200, con la tabla, el producto y el total; "Boleta" ya no aparece en el render.

### Ronda 89 (2026-11-16): la boleta del detalle del repartidor se veia fea (centrada, flotando en blanco)

La boleta termica tiene `max-width: 330px` y `margin: 0 auto` dentro de una seccion de ancho completo: en PC quedaba centrada flotando en un mar de blanco, mientras todo el resto del detalle (CLIENTE, TELEFONO, DIRECCION...) es alineado a la izquierda. Arreglo en `Styles/Vistas/Repartidor/panel.css`: `.delivery-ticket { margin: 0 }` en PC (alineada a la izquierda, como el resto del detalle) y `margin: 0 auto` solo en el media query de movil (<=800px), donde la boleta casi llena el ancho. El contenido de la boleta no cambia. Verificado con el servidor embebido: detalle asignado HTTP 200, boleta y Seguimiento presentes, CSS servido con la regla nueva.

### Ronda 88 (2026-11-16): detalle del repartidor daba HTTP 500; "Cajero 1" salia como cliente; Seguimiento no llegaba a cajero/repartidor

Tres defectos, todos reproducidos y verificados con el servidor embebido de PHP contra una copia de la BD viva del usuario (V3: 5 pedidos, 2 envios, 6 historial):
1. **HTTP 500 en "Ver detalle" del repartidor.** La R86 puso en `Views/Repartidor/panel.php:120` `require_once __DIR__ . '/../Models/pedidoModel.php'`, que resuelve a `Views/Models/pedidoModel.php` (no existe). Desde `Views/Repartidor` hay que subir DOS niveles: `__DIR__ . '/../../Models/pedidoModel.php'` (mismo patron que `Views/Admin/carrusel_admin.php`). La R86 solo verifico la boleta standalone con datos del modelo, nunca el render completo de la vista, por eso no se vio. Leccion: despues de tocar una vista, renderizarla completa (con el servidor embebido y sesion real) antes de entregar. Verificado: detalle asignado (id_envio=15, En Ruta) y detalle historial (id_envio=14, Entregado) devuelven HTTP 200 con boleta e items reales.
2. **"Cajero 1" como CLIENTE.** La columna Cliente y los tickets mostraban el titular de la cuenta del pedido. En las ventas POS la cuenta es la del cajero, asi que salia "Cajero 1" como cliente; el cliente real es el nombre del pedido (Público General). En web el cliente SI es el titular de la cuenta (Erik, cristian...). Arreglo (en los 4 sitios): si `canal='POS'`, cliente = `pedido.cliente_nombre`; si no, cliente = titular de la cuenta. Sitios: `Views/Cajero/partials/bandeja_logistica.php` (tabla cajero), `Scripts/logistica-cajero.js::popularTicket` (ticket cajero), `Scripts/Vistas/Admin/delivery_admin.js::popularTicketDeliv` (ticket admin), `Models/deliveryModel.php::listarEnvios` (respaldo del destinatario en recojo: CASE por canal). Verificado en MariaDB + renders: tabla cajero ya no muestra "Cajero 1" (POS = Público General, web = titular); tickets Node-verificados (POS = Público General, Erik = Erik Carrasco). Nota: en web la cuenta generica "cliente" (usuario 6) sigue mostrando "cliente" porque ese ES el nombre de la cuenta; el nombre del pedido es Público General.
3. **Seguimiento bloqueado para cajero y repartidor (302).** La R86 puso `seguimiento_pedido` en los 4 arreglos de rutas (`$rutasAdmin`, `$rutasCajero`, `$rutasRepartidor`, `$rutasAutenticado`), pero la guarda de `index.php` revisa `$rutasAdmin` primero con `verificarAcceso(['admin'])`, asi que solo el admin pasaba; cajero rebotaba a `pos` y repartidor a `home_usuario` (el boton se veia pero al hacer clic no cargaba nada). Arreglo: la ruta queda SOLO en `$rutasAutenticado` (cualquier usuario autenticado); el control fino ya lo hace `seguimientoPedido()` (admin/cajero: cualquier pedido; repartidor: solo los suyos; cliente: solo los suyos). Verificado por rol con el endpoint real: admin 200 (todo), cajero 200 (todo), repartidor 200 (solo En Camino). Ademas el boton Seguimiento no estaba en el detalle de historial del repartidor (la condicion exterior ocultaba todo el bloque de acciones cuando no habia incidencia): ahora las acciones se muestran siempre y "Editar incidencia" solo cuando hay incidencia.
- **Leccion de la R88 (ruta en varios arreglos):** la guarda de `index.php` es if/elseif por arreglo, asi que una ruta en varios arreglos solo respeta el PRIMERO que la contiene. No meter una ruta compartida en varios arreglos de rol; va en `$rutasAutenticado` y el controlador hace el control fino.
- **Leccion de la R88 (comentarios en SQL):** un comentario `//` dentro de un string SQL de PHP se envia a MySQL y da error 1064. Los comentarios van ANTES del `$sql = "SELECT...`, nunca dentro del string. (Tambien: comillas dobles dentro de un string SQL con comillas dobles rompen el PHP — usar comillas simples o ninguna en el comentario.)
- Sesiones: `index.php` usa `DatabaseSessionHandler` (tabla `sys_sessions`), NO archivos. Para probar con el servidor embebido hay que insertar la fila de sesion en la BD de prueba con el formato serializado de PHP.
- La BD de prueba `lacaserita_db` de la VM se habia perdido (MariaDB estaba parada); se recreo desde `la-caserita-corregida-db.sql` (baseline 34/0). La V3 del usuario se uso solo como BD de lectura `lacaserita_v3` para reproducir (datos de prueba limpiados; sesiones de prueba insertadas solo ahi).

### Ronda 87 (2026-11-16): Logistica admin se vaciaba sola a los 30 s (filtro 'todos' enviado como estado real)

Causa: la vista pone `$filtroActual = $_GET['estado'] ?? 'todos'` y lo incrusta como `data-filtro="todos"` en `#delivConfigData`. La actualizacion automatica (QA-203, cada 30 s) lo enviaba como `delivery_admin_datos&estado=todos` y `listarEnvios('todos')` no coincidia con ningun envio (ningun estado se llama 'todos'), asi que devolvia 0 filas y el JS reemplazaba la tabla y los contadores por vacio. La carga inicial no fallaba porque `deliveryAdmin()` pasa `$_GET['estado'] ?? null` (sin filtro). El bug estaba latente desde la R48, pero antes de la R82 el `listarEnvios` con filtro lanzaba HY093 (`:est` usado dos veces) y el fetch fallaba, asi que el JS conservaba lo visible ("si la peticion falla, se conserva lo que se ve"); la R82 arreglo el HY093 y desenmascaro este bug.
- `Models/deliveryModel.php::listarEnvios`: el filtro ahora es `if ($filtroEstado && $filtroEstado !== 'todos')` — 'todos' se trata como sin filtro. Cubre a TODOS los llamadores (los demas ya pasan null; solo los dos caminos admin pasan `$_GET['estado']`).
- `Scripts/Vistas/Admin/delivery_admin.js`: `filtroServidorDeliv` normaliza 'todos' a '' antes de armar la URL, asi ya no se envia `&estado=todos`.
- Verificado en MariaDB con pedido+envio de prueba: antes `listarEnvios('todos')` = 0 filas y `listarEnvios(null)` = 1; despues del arreglo `listarEnvios('todos')` = 1. Endpoint `delivery_admin_datos?estado=todos` verificado: devuelve `{"ok":true,"envios":[...]}` con el envio. Los filtros reales siguen funcionando (`listarEnvios('Pendiente')` = 1). Cajero NO tiene auto-refresh (sin setInterval en logistica-cajero.js), asi que solo la Logistica admin estaba afectada. Datos de prueba limpiados; BD de prueba en baseline (0/0).
- Incidente de BD del usuario (2026-11-16 ~22:19): Fax borro su `lacaserita_db` viva tras el error de importar el archivo completo sobre tablas existentes ("la tabla ya existe" en `categoria`, primera tabla). Recuperacion: crear una `lacaserita_db` vacia e importar `lacaserita_dbV2_actualizada_R86.sql` (verificado: importa limpio en BD vacia, 24 tablas, 34 productos, 5 pedidos, 6 usuarios, 3 ventas, historial vacio). El archivo completo SOLO se importa en una BD vacia; sobre una BD existente solo se corre `MIGRACION_R86.sql` (o el archivo actualizado en una BD nueva).

### Ronda 86 (2026-11-16): repartidor y delivery en el detalle; boton Seguimiento; boleta del repartidor; horas en el cliente
- **Nueva tabla `pedido_historial_estado` (ver `database/MIGRACION_R86.sql`, se aplica en phpMyAdmin despues de un respaldo, igual que MIGRACION_R25.sql).** Guarda cada cambio de estado del pedido con fecha y hora, quien lo hizo y su rol. La registra `Core/PedidoHistorial.php::registrar()` (lee usuario/rol de `$_SESSION`, no guarda nada si el estado no cambio, y no rompe el cambio de estado si la tabla aun no existe). Se registra en tres sitios: `PedidoModel::updateEstadoPedido` (admin/cajero, dentro de la misma transaccion), `PedidoModel::crearPedido` (estado inicial 'Pendiente') y `DeliveryModel::actualizarEstadoDelivery` (el repartidor cambia el envio y el pedido se actualiza directo por SQL, sin pasar por updateEstadoPedido: ahi se lee el estado anterior antes del UPDATE y se registra despues, en las dos ramas). `PedidoHistorial::listar()` filtra por rol: admin/cajero/cliente ven TODO; repartidor solo En Ruta, Entregado y Cancelado (el pedido guarda 'En Camino' cuando el envio esta 'En Ruta', asi que el filtro incluye 'En Camino'). Para pedidos viejos sin historial, se agregan respaldos: 'Pedido recibido' con la fecha de creacion del pedido y 'Entregado' con la fecha de entrega del envio.
- **Repartidor y cobro por el delivery en la boleta (los 3 tickets).** `getPedidoByIdAdmin` (admin ventas, cajero logistica y admin delivery lo usan) y `getPedidoByIdAndUsuario` (cliente) ahora traen el envio y el repartidor (JOIN a `envio_delivery` + `usuario`). En cada boleta se agregaron dos filas: "Repartidor: <nombre>" (solo delivery; "SIN ASIGNAR" si aun no tiene) y "DELIVERY: S/ X.XX" en los totales (solo delivery con costo > 0). En recojo las dos filas quedan ocultas. Verificado en Node con mock del DOM (delivery: REPARTIDOR 1 + S/ 5.00; recojo: ocultas).
- **Boton "Seguimiento" (admin y cajero en el kebab de Logistica; repartidor en su detalle, solo delivery).** Abre un modal con la linea de tiempo: cada cambio de estado con su fecha y hora (de la mas vieja a la mas nueva). El modal lo construye `Scripts/seguimiento-pedido.js` (`window.abrirSeguimientoPedido(id)`, endpoint nuevo `index.php?action=seguimiento_pedido` en `controllersPedido.php::seguimientoPedido()`, con control de acceso: admin/cajero cualquier pedido, repartidor solo sus entregas asignadas, cliente solo los suyos). El modal lleva boton "Cerrar" al pie y por eso no lleva X (QA-82). Las etiquetas: Pendiente = "Pedido recibido", En Camino/En Ruta = "Salió a reparto".
- **El detalle del repartidor ya muestra su boleta y su pedido.** En `Views/Repartidor/panel.php` (tab=detail) se agrego la seccion "Boleta del pedido" (productos, subtotal, IGV, delivery y total, mismo aspecto de ticket) con los datos de `getPedidoByIdAdmin` + `getDetallePedidoAdmin` (estilos en `Styles/Vistas/Repartidor/panel.css`). Verificado en render con datos reales (Arroz Superior 2 x 4.80, DELIVERY S/ 5.00, TOTAL S/ 14.60). Nota: en CLI `filter_input(INPUT_GET)` devuelve NULL, asi que el render del detalle se probo extrayendo el bloque de la boleta y con los datos del modelo, no con el controlador completo.
- **El cliente ve las horas en su detalle.** En `Views/Cuenta/detalle_pedido.php`: cada paso de la linea de tiempo lleva su hora debajo (Recibido, En Preparación, En Camino, Entregado, desde `$historial` que pasa `detallePedidoUsuario`), el resumen suma "Repartidor" y "Costo de Delivery" (solo delivery), y hay una seccion "Historial de estados" con todos los cambios (el cliente ve todo). Estilos `.step-time` y `.detalle-historial` en `Styles/Vistas/Cuenta/detalle_pedido.css`. Verificado en render (3 step-time, "Salió a reparto", "Pedido recibido").
- **Verificado.** `php -l` en todos los PHP: 0 errores. `node --check` en todos los JS: 0 errores. 25 bloques `<script>` inline: 0 errores. CSS: 0 desbalanceados, `!important` 0. Renders: admin delivery (Seguimiento en JS + 2 filas del ticket), cajero logistica (kebab Seguimiento + 2 filas), ventas_admin (2 filas), repartidor detalle (boleta), cliente detalle (timeline + historial). Flujo real en MariaDB: pedido delivery creado -> En Preparacion -> Listo para Envio -> En Ruta (repartidor) -> Entregado; historial admin 5 entradas, repartidor solo la de salida/entrega. BD de prueba en baseline (34/34/0/0/0/0, historial 0).

### Ronda 85 (2026-11-16): Crear Usuario igual al registro; oferta debajo del stock; porcentaje en Nuevo
- **Crear Usuario igual al registro (imagen 1 del usuario).** La Contraseña lleva el candado a la izquierda (R84) y Confirmar ahora lleva un icono de estado a la izquierda, igual que `#modalConfirmIcon` del registro: check gris si esta vacio, check verde si coincide, X roja si no (`#userConfirmIcon` en `Views/Usuarios/usuarios_admin.php`, `.user-pass-status` en `Styles/styles-users-admin.css`, `validarConfirmUsuario` en `Scripts/users-admin.js` actualizado; `resetUserPassToggles` lo vuelve a check gris al abrir). El borde y el mensaje siguen igual. Verificado en Node con mock del DOM (coincide -> verde + check; no coincide -> rojo + X; vacio -> gris).
- **La caja de oferta va debajo del stock.** En Nuevo Producto y en Editar Producto, "¿Aplicar oferta especial o descuento?" estaba arriba (despues del SKU) y ahora va debajo de los 4 campos (costo, unidad, stock inicial, stock minimo) y antes de la Subcategoria. Es solo un cambio de orden en el HTML; los `name`, `id` y el guardado no cambian. Verificado en render: costo < oferta < subcategoria en los dos modales.
- **El porcentaje de descuento en Nuevo.** La funcion `calcDescuentoNuevo` y el badge `#badgePctNuevo` ya existian y la logica era correcta (probado en Node: 20.00 -> 15.00 = 25%, 22.90 -> 18.50 = 19%), y el render muestra los `oninput` y el badge una sola vez con `inventario.js?v=84`. El problema era de estado: `abrirModalCrearProducto` no reseteaba el modal, asi que si se habia marcado la oferta y se cerraba sin guardar, al reabrir quedaba marcada con precios viejos. **La solucion:** `abrirModalCrearProducto` ahora hace `form.reset()`, desmarca la oferta, oculta el campo de precio inicial, pone la etiqueta en "PRECIO VENTA (S/) *" y oculta el badge. Verificado en Node con mock fiel del flujo completo (abrir limpio -> marcar oferta -> escribir precios -> badge "¡25% DE DESCUENTO!"). El cambio de `?v=84` a `?v=85` tambien fuerza que el navegador cargue el JS nuevo y no uno viejo en cache.
- **Verificado.** `php -l` en todos los PHP: 0 errores. `node --check` en todos los JS: 0 errores. 25 bloques `<script>` inline: 0 errores. CSS: 0 desbalanceados, `!important` 0. Renders: inventario (orden costo < oferta < subcategoria, 2 badges), usuarios (1 candado + 1 icono de estado + 2 ojos). BD de prueba en baseline (34/34/0/0).

### Ronda 84 (2026-11-16): candado en Crear Usuario + ojo de Confirmar reseteado; 4 campos en dos columnas; tarjetas Bajo Stock y Mas Vendidos
- **El candado faltaba en Crear Usuario y el ojo de Confirmar quedaba "cerrado" al reabrir el modal.** El registro desde el login tiene candado a la izquierda de la contrasena; Crear Usuario no lo tenia. Y habia un bug real: `form.reset()` no resetea ni el `type` del campo ni el icono del ojo, asi que si el usuario mostraba la contrasena y cerraba el modal, al reabrirlo el campo seguia en texto y el ojo en "cerrado", y parecia que el ojo estaba mal (al hacer clic "se restauraba"). **La solucion:** (a) candado a la izquierda en ambos campos de Crear Usuario (`Views/Usuarios/usuarios_admin.php`, `.user-pass-lock` en `Styles/styles-users-admin.css`, mismo SVG del registro, `padding-left: 40px` en el input); (b) nuevo `resetUserPassToggles()` en `Scripts/users-admin.js` que al abrir el modal (crear y editar) vuelve los campos a `type="password"`, el ojo a abierto y gris, quita `confirm-ok`/`confirm-bad` y oculta el mensaje. Verificado en Node con mock del DOM y en render (2 candados + 2 ojos).
- **Los 4 campos en dos columnas.** Costo unitario, Unidad de medida, Stock inicial y Stock minimo alerta ahora van en una sola rejilla 2x2 en Nuevo Producto y en Editar Producto (antes el costo iba solo a todo lo ancho y el stock minimo tambien). El costo sigue fuera de la caja de oferta (R83). Mismos `name` e `id`, mismo guardado.
- **Tarjetas BAJO STOCK y MAS VENDIDOS en Productos.** La R78 las quito y el usuario las pidio de vuelta como tarjetas. Se agregaron a la fila (ahora 5: TOTAL, CON SKU, CON BARRAS, BAJO STOCK, MAS VENDIDOS). Usan los conteos que ya se calculaban en la vista (`$countCriticos` = stock <= minimo, `$countMasVendidos` = con al menos una venta) y el mismo `filterByStatCard` del desplegable, asi que al hacer clic filtran la tabla. La rejilla es `auto-fit`, asi que 5 tarjetas caben en una fila en PC y se acomodan en movil. Verificado en render: TOTAL 34, BAJO STOCK 2 (las 2 filas rosas), MAS VENDIDOS 0 (la BD de prueba no tiene ventas; en la BD real del usuario saldra el numero real).
- **Verificado.** `php -l` en todos los PHP: 0 errores. `node --check` en todos los JS: 0 errores. 25 bloques `<script>` inline: 0 errores. CSS: 0 desbalanceados, `!important` 0. Renders: inventario (5 tarjetas + 4 campos en rejilla), usuarios (2 candados). BD de prueba en baseline (34/34/0/0).

### Ronda 83 (2026-11-16): costo fuera de la oferta; tarjeta Subcategorias fuera; Desactivar rojo; confirmar contrasena visible; contacto web igual a Configuracion
- **COSTO UNITARIO fuera de la caja de oferta.** El costo estaba DENTRO de la caja "¿Aplicar oferta especial o descuento?" (R81) y se confundia con el precio de oferta, pero el costo no es un precio de venta: es lo que costo el producto. **La solucion:** en Nuevo Producto y en Editar Producto el campo ahora va FUERA de la caja, como campo propio debajo de ella (mismo `name="costo_unitario"`, mismo `id`, mismo guardado en `precio_costo` y mismo Kardex). Verificado en MariaDB: crear con costo 8.50 guarda 8.50 y el Kardex lleva 8.50.
- **La tarjeta solitaria de Subcategorias se quito.** Quedaba una sola tarjeta ("SUBCATEGORIAS 35") y sola no tenia sentido. **La solucion:** se quito el bloque `.stats-grid-square` completo de `Views/Admin/categorias_admin.php`. El boton Filtrar ya tiene "Solo activas" y "Solo inactivas" (igual que en la R78). `switchTab` usa `?.` asi que no se rompe nada. (El usuario dejo abierta la alternativa de agregar tarjetas "Bajo stock" y "Mas vendidos" en vez de quitarla; si lo pide, se agregan.)
- **Desactivar en rojo en el kebab de Subcategorias.** El kebab de Subcategorias tenia Desactivar en gris; en Productos, Proveedores y Usuarios ya era rojo (R77). **La solucion:** `class="table-kebab-item danger"` en el boton Desactivar de `Views/Admin/categorias_admin.php` (Activar sigue normal). La regla `.table-kebab-item.danger` ya existe en `Styles/styles-users-admin.css` (la vista la carga). Verificado: 35 botones danger en el render.
- **Confirmar contrasena: ahora se VE si coincide.** El usuario reporto que la vista de confirmar no estaba corregida y que no validaba que fuera igual a la primera. La validacion YA existia (al escribir en ambos campos y al guardar), pero no se veia de un vistazo: en el registro el icono era un check verde FIJO que parecia valido aunque no coincidieran, y en Crear Usuario solo habia el texto pequeno debajo. **La solucion:** (a) Registro (`Views/Login/auth_modal.php`, `Scripts/Vistas/Login/auth_modal.js`, `Styles/styles-auth-modal.css`): el icono de confirmar ahora refleja el estado — gris si esta vacio, verde con check si coincide, rojo con X si no — y el borde del campo tambien (`.auth-input.confirm-ok` / `.confirm-bad`). (b) Crear Usuario (`Scripts/users-admin.js`, `Styles/styles-users-admin.css`): el borde de `#formConfirmPassword` ahora es verde si coincide y rojo si no (`#formConfirmPassword.confirm-ok` / `.confirm-bad`); el texto debajo sigue igual. Verificado en Node con un mock del DOM: coinciden -> verde + "coinciden"; no coinciden -> rojo + X + "no coinciden"; vacio -> neutro.
- **Contacto de la web con concordancia con Configuracion.** La seccion "Encuentranos" y el pie decian otro horario y otro telefono que la Configuracion (web: 6:00 AM - 10:30 PM y 074 618512 / 969 329 854; pie: 7:00 AM - 10:00 PM; Configuracion: apertura 08:00, cierre 21:00, telefono +51 987654321). **La solucion:** nuevo parcial `Views/Home/partials/config_contacto.php` que lee `ConfiguracionModel::obtenerTienda()` (telefono_whatsapp, direccion_fisica) y `obtenerOperativa()` (horario_apertura, horario_cierre) — primero de la cache del servidor (sin BD) y si esta fria de la BD, con valores por defecto si todo falla — y calcula los textos para mostrar (telefono "+51 987 654 321", digitos para wa.me, horario "Lun-Dom: 8:00 AM - 9:00 PM" y "Lun a Dom: 8:00 AM - 9:00 PM"). `Views/Home/home_usuario.php` lo incluye antes de Encuentranos y usa sus variables en Direccion, Horario, Telefono y WhatsApp (el texto "Escribenos al privado..." ahora es un enlace a wa.me con el numero configurado, con la clase `.info-whatsapp-link` en `Styles/styles-home.css` para que se vea como el texto). `Views/Home/partials/footer.php` lo incluye y usa sus variables en el telefono y el horario del pie. El horario de entregas del FAQ de ayuda (que tambien decia 7:00 AM - 10:00 PM) ahora usa las mismas horas de Configuracion. Verificado en render: telefono 3x, horario 2x + FAQ 1x, direccion desde la BD, wa.me 1x, valores viejos 0. NOTA: `DataBase::getConnection()` hace `die()` si MySQL no responde, asi que si la BD esta caida el parcial no puede leerla; pero en ese caso toda la tienda ya esta caida (el inicio carga productos de la BD), asi que no es un riesgo nuevo. El parcial es el unico lugar que lee la config para la web; si cambia el formato del telefono, se ajusta ahi.
- **Verificado.** `php -l` en todos los PHP: 0 errores. `node --check` en todos los JS: 0 errores. 25 bloques `<script>` inline: 0 errores. CSS: 0 desbalanceados, `!important` 0. Renders: home (contacto + pie + FAQ), inventario (costo fuera), categorias_admin (sin tarjeta, 35 danger), usuarios (confirmar). Producto con costo 8.50 -> Kardex 8.50. BD de prueba restaurada al baseline exacto desde el archivo v3 (34 productos, 34 inventario, 0 pedidos, 0 kardex, 35 categorias). NOTA: en una prueba intermedia la limpieza uso un id equivocado y borro el producto 1 real; se restauro la BD completa desde el archivo v3. Leccion: en las pruebas, buscar el id creado por codigo (o por `codigo`), nunca suponerlo.

### Ronda 82 (2026-11-16): auditoria completa (3 revisiones) — todo lo que fallaba, corregido
- **Origen.** El usuario pidio analizar todo el codigo y hacer muchas pruebas. Se hicieron 3 revisiones en paralelo: estatica/seguridad, BD/funcional (contra MariaDB real) y UI/reglas. El informe completo esta en `~/workspace/auditoria/INFORME_AUDITORIA.md`.
- **CRITICO — el filtro de estado de Logistica admin estaba roto.** `listarEnvios()` (`Models/deliveryModel.php`) usaba el marcador `:est` dos veces en la misma sentencia con prepares nativos (`PDO::ATTR_EMULATE_PREPARES=false`) y PDO lo rechazaba (`SQLSTATE[HY093]`). Abrir Logistica sin filtro funcionaba, pero elegir cualquier estado en "Todos los Estados" (el filtro de la R78) lanzaba la excepcion. Es el mismo patron del QA-162, ya corregido en `pedidoModel.php`. **La solucion:** dos marcadores distintos `:est1`/`:est2` con el mismo valor. Verificado en MariaDB: `listarEnvios('Pendiente')`, `listarEnvios('Entregado')` y `listarEnvios(null)` ya funcionan.
- **Un `alert()` nativo quedaba.** `Scripts/users-admin.js:454` mostraba el dialogo del navegador al validar la contrasena de Crear Usuario (R71). Era el unico `alert()` del proyecto. **La solucion:** ahora usa `window.mostrarAvisoToast` (que cae a `SPA.toast` o a su propio toast DOM; nunca un dialogo nativo). La lista de requisitos ya se abre y el campo queda enfocado, asi que el aviso no se pierde. `alert()` nativo: 0.
- **La X ya es igual a la del login en TODOS los botones (36).** La R75 solo cubria 5 vistas. Faltaban 26 botones con `&times;` plano (no giraban nada), 2 con `modal-close-glyph` sin regla CSS en el POS, 6 que giraban el boton entero (proveedores, ventas, sidebars) y 2 mas encontrados al revisar (detalle de producto y filtros movil). **La solucion:** todos llevan ahora `<span class="x-glyph" aria-hidden="true">&times;</span>` (los SVG se reemplazaron por el glifo) y la regla R75 de `Styles/global.css` se amplio a 11 clases (`.prov-modal-close`, `.va-modal-close-icon`, `.sidebar-close-btn`, `.product-detail-close`, `.sidebar-close`, `.btn-close-notif`, `.btn-close-mobile-filtros` + las 4 originales). Las reglas locales que giraban el boton entero (`styles-users-admin.css` unificada + `.modal-close`, `proveedores_admin.css`, `ventas_admin.css`, `compras_admin.css`, `caja_punto_venta.css`, `staff_sidebar.css`, `styles-home.css`, `scanner-camara.js`) ahora dicen `transform: none`. El unico giro de boton entero que queda es el del carrito (`.btn-close-cart`, excepcion R8) y el de `:active` global. Verificado: 0 botones X planos, 0 con SVG, 56 `x-glyph` en Views.
- **"Cancelar" vs "Cerrar" unificado.** Los modales de confirmacion decian "Cancelar" en Productos y Logistica admin y "Cerrar" en Usuarios, Proveedores y Subcategorias, con dos grises distintos. **La solucion:** nueva clase compartida `.modal-confirm-cancel` en `Styles/global.css` (fondo #f8fafc, letra #475569, borde #e2e8f0, padding 10px 22px; igual que "Vaciar carrito", la referencia) y los 7 botones dicen "Cancelar" y usan esa clase (sin estilo en linea).
- **Crear proveedor/usuario con dato duplicado ya no da un 500.** `crearProveedor()` y `createCajero/createAdministrador/createRepartidor` dejaban escapar la `PDOException` 1062 (RUC/correo duplicado). **La solucion:** nuevo `ProveedorModel::rucExiste()` (como `correoExiste()`); `crearProveedor` comprueba antes y devuelve `false`, y por seguridad tambien captura el 23000 (carrera: dos altas a la vez). Los 3 `create*` capturan el 23000 y devuelven `false`. El controlador de proveedor ahora comprueba el valor devuelto (antes ponia "exito" aunque el modelo devolviera false). Verificado en MariaDB: RUC y correo duplicados devuelven `false` sin excepcion; crear nuevo funciona.
- **`filemtime()` eliminado (28 lugares, 18 archivos).** QA-197: el `filemtime` cambia en cada copia/descarga del ZIP y el navegador vuelve a cachear CSS/JS viejos. **La solucion:** todos los `?v=<?= filemtime(...) ?>` ahora son `?v=82` fijo. `filemtime`: 0 en Views/index.php.
- **Sincronizacion pedido<->envio ahora vive en el modelo.** `updateEstadoPedido()` (`Models/pedidoModel.php`) no actualizaba `envio_delivery`; lo hacian los controladores y cualquier llamada directa al modelo dejaba pedido y envio desincronizados. **La solucion:** `DeliveryModel::__construct($conn = null)` acepta una conexion opcional; `updateEstadoPedido` sincroniza dentro de su MISMA transaccion (con `$estadoFinal` normalizado, no el texto crudo que el switch no reconocia) y las llamadas redundantes de los controladores se quitaron. Verificado en MariaDB: cambiar solo con el modelo deja pedido y envio en el mismo estado (En Preparacion, Listo para Envio).
- **Cache de compras (QA-202).** `registrarEntradaMercancia()` no invalidaba la cache del catalogo: una compra/reposicion podia dejar el stock viejo en la tienda hasta que caducara la cache. **La solucion:** `Cache::invalidarProducto()` tras el commit. Verificado: la compra sigue funcionando y la cache se invalida.
- **Comentarios obsoletos actualizados.** `Models/pedidoModel.php` tenia dos comentarios que decian que el stock NO se descuenta al crear el pedido (QA-10, ~:410 y :211). Desde la R30 (QA-165) el stock se descuenta AL CREAR y al cancelar se restaura. Los dos comentarios ahora dicen lo correcto.
- **Dos lecturas directas de `$_POST` (M2).** `Controllers/controllersAdminERP.php` tenia `$_POST['nuevo_estado']` (toggleProveedor) y `$_POST['slides']` (carrusel) sin `filter_input`. Ahora usan `filter_input` como el resto del codigo. (Las lecturas de contrasena en `controllersUserAdmin.php` siguen directas a proposito: `filter_input` sanitizaria y alteraria la contrasena.)
- **Codigo muerto eliminado (17 hallazgos).** 6 metodos PHP (`Csrf::requireToken`, `AuthMiddleware::requiereSesion`, `Cache::clearAll`, `ProductoModel::getProductosStockBajo`, `ModeloPuntoVenta::obtenerOCrearSesionCaja`, `validarTelefono`), 10 funciones JS (`abrirDetallePedido` y `abrirModalConfirmacion` en ventas_admin.js — el flujo de cambio de estado de Ventas esta inactivo, el cambio se hace en Logistica —, `abrirModalCompraConProveedor`, `activeStateCode`, `cerrarModalActivoPOS`, `ejecutarDesactivacion`, `filtrarPorTipoKardex`, `mostrarResultadosCompletos`, `previewGrupoFileImage`, `registrarCompraProducto`), el archivo `Scripts/Vistas/Login/registro.js` (nadie lo cargaba; su `togglePass` esta duplicado en `nuevaPassword.js`) y la referencia muerta `vaBtnConfirmarCancelar` (el elemento no existe; el modal de confirmacion de Ventas solo tiene X + Proceder).
- **Menores de UI.** Kebab del cajero 17px -> 18px (`Styles/Vistas/Cajero/logistica.css`); regla muerta de hover verde en movil eliminada (`Styles/styles-users-admin.css`, contradecia "hover gris, no verde" R79); modales de confirmacion de 420px -> 440px (categorias, configuracion, proveedores, usuarios x2; los demas ya eran 440px); "Codigo SKU" -> "Codigo SKU / Referencia" (compras_admin.php); "Stock Minimo de Alerta" -> "Stock Minimo Alerta" (inventario.php:697, el "de" sobraba).
- **Lo que NO se toco (nota para el usuario).** `APP_DEBUG=1` en produccion seguiria mostrando errores de PHP al visitante (`index.php:14-18`); el codigo ya deja `display_errors=0` por defecto, pero en el `.env` de produccion debe quedar `APP_DEBUG=0`. Es configuracion del servidor, no del codigo.
- **Verificado.** `php -l` en todos los PHP: 0 errores. `node --check` en todos los JS: 0 errores. 25 bloques `<script>` inline: 0 errores. CSS: 0 desbalanceados, `!important` 0. Pruebas en MariaDB: filtro de Logistica, RUC/correo duplicados, compra con cache, sync pedido-envio; BD de prueba limpia al final (34 productos, 34 inventario, 0 pedidos, 0 kardex).

### Ronda 81 (2026-11-16): costo unitario al registrar (y editar) un producto; el stock inicial ya lleva su costo al Kardex
- **El problema.** El modal de Nuevo Producto no pedia el costo, asi que `producto.precio_costo` quedaba en 0 y la entrada de Kardex "Stock inicial - Registro de producto" tambien llevaba costo 0: el inventario valia menos de lo real y la ganancia salia inflada. El campo "Costo unitario" que si existe esta en el modal de Reposicion, no en el de Nuevo Producto.
- **La solucion.** Campo "COSTO UNITARIO (S/)" (`name="costo_unitario"`, opcional, min 0) en el modal Nuevo Producto (junto a PRECIO VENTA) y tambien en Editar Producto (para poder corregirlo despues). El controlador lo lee con `FILTER_VALIDATE_FLOAT` (0 si no viene o es invalido al crear; null al editar para no borrar el que ya tenia) y lo pasa al modelo. `createProduct` ahora recibe `$precio_costo` (ultimo parametro, defecto 0), lo guarda en `producto.precio_costo` y lo usa en la entrada de Kardex (`:costo` en vez del 0 fijo). `updateProducto` recibe `$precio_costo = null` y solo actualiza la columna cuando viene un valor.
- **Verificado en MariaDB.** Producto creado con precio 15.00, costo 8.50, stock 6: `precio_costo` 8.50 y Kardex ENTRADA con costo 8.50 (antes 0). Editar cambia el costo a 9.25; editar sin costo no lo borra (queda 9.25). Solo hay un llamador de cada funcion (controllersProduct.php), asi que el parametro nuevo al final no rompe nada.

### Ronda 80 (2026-11-16): boton "Registrar Compra"; Subcategoria del modal de compra con buscador y ruta
- **El boton ya dice solo "Registrar Compra".** Antes decia "Registrar Compra en Kardex"; ya se sabe que va al Kardex.
- **La Subcategoria del modal de compra ya es el buscador con ruta.** El campo Subcategoria de la pestaña "Nuevo Producto" era un desplegable simple (solo el nombre). Ahora es el mismo buscador que en Editar Producto: se escribe para buscar, se elige de la lista y se ve el nombre + la ruta (MOMENTO > GRUPO). El id elegido va en el campo oculto `id_categoria_nuevo`, igual que antes, asi que el controlador no cambia. El JS es `initSubcatComboCompra` (copia compacta de `initSubcatCombo`, sin grupo) en el script inline del modal; se inicializa en `abrirModalCompra`. El `required` del buscador se enciende/apaga en `cambiarTipoIngreso` segun la pestaña (como `nuevo_nombre`). El CSS del buscador se copio a `compras_admin.css` (la pagina de compras no carga `inventario_panel.css`).
- **Por que registrar un producto no pide proveedor ni factura (pregunta del usuario, sin cambio de codigo).** Registrar un producto (en Productos) solo crea la ficha del catalogo: nombre, precio, stock, categoria, imagenes. No hay compra, asi que no hay proveedor ni factura. Registrar una compra (en Compras y Reposicion) es comprar stock: ahi si van proveedor, cantidad, costo y comprobante/factura, y si el producto es nuevo la pestaña "Nuevo Producto" lo crea y registra la compra a la vez. Son dos propositos distintos: el producto es el catalogo, la compra es el ingreso de mercaderia. Por eso el modal de editar producto no los pide y el de compra si.

### Ronda 79 (2026-11-16): hover gris y al mismo tiempo en toda la fila (correccion de la R78)
- **El hover vuelve a ser gris, no verde.** La R78 lo puso verde #f0fdf4 para que se notara; el usuario lo quiere gris #f8fafc, como antes.
- **La causa del retraso en los 3 puntos.** El fondo de la fila se ponia en el `tr` y el de la celda de acciones (sticky, capa aparte) en otra regla aparte (`td.actions-col`); la celda se repintaba despues y parecia otra tabla. Ahora el fondo se pone en TODAS las celdas (`td`) con una sola regla por estado (`#inventarioTable tbody tr:hover td`, `tr.is-stock-low td`, `tr.is-stock-low:hover td`), asi que toda la fila cambia a la vez. Se quitaron los bloques R72/R76/R78 de fondo solo en `td.actions-col` y el `tr:hover` verde de la R78. El rosa de stock bajo (#fff5f5, hover #fee2e2) no cambia.

### Ronda 78 (2026-11-16): menos tarjetas de estadisticas (el filtro ya las cubre); desplegable de estado en cajero; hover verde visible en Productos
- **Menos tarjetas, el filtro ya las cubre.** Productos 10 -> 3 (TOTAL, CON SKU, CON BARRAS; el desplegable "Filtrar por" ya cubre Activos, Inactivos, Disponible, Stock bajo, Reposicion, Mas/Menos vendido). Logistica admin 10 -> 3 (TOTAL PEDIDOS, SIN REPARTIDOR, TOTAL POR COBRAR; los desplegables "Todos los Estados" y "Todos los Tipos" cubren el resto). Logistica cajero 10 -> 3 (igual que admin) + desplegable nuevo "Todos los estados" (el cajero no tenia filtro por estado, solo las tarjetas). Subcategorias 3 -> 1 (solo el total; el boton Filtrar ya tiene "Solo activas" y "Solo inactivas"). Las tarjetas que quedan son las que ningun filtro cubre: CON SKU/CON BARRAS, SIN REPARTIDOR y TOTAL POR COBRAR.
- **Cajero: el desplegable de estado usa el mismo filtro que las tarjetas.** `logistica-cajero.js::setQuickFilter` ahora sincroniza `#clStateFilter` (si el filtro es un estado muestra ese estado; si es un tipo o especial muestra "Todos los estados"); `resetFilters` tambien lo limpia. Verificado en Node: Pendiente -> pendiente/pendiente; Sin repartidor -> sin_repartidor/total.
- **Hover en Productos ahora verde y visible.** En escritorio era gris #f8fafc, casi igual que el blanco y no se notaba; en movil ya era verde #f0fdf4. Ahora en escritorio tambien es #f0fdf4 (regla `html body #inventarioTable tbody tr:hover` en inventario_panel.css) y la celda de acciones lo sigue (regla R76 actualizada a #f0fdf4). El rosa de stock bajo (#fff5f5, hover #fee2e2) no cambia.

### Ronda 77 (2026-11-16): Desactivar rojo en todos los kebabs; 3 puntos Proveedores igual; modales Usuarios con botones equilibrados; subcat con > en la ruta
- **Desactivar en rojo en todos los kebabs.** En Proveedores Desactivar ya era rojo (danger) pero en Productos y Usuarios era gris. Ahora Desactivar lleva `danger` en los tres (solo cuando la accion es Desactivar; Activar sigue normal). Eliminar ya era rojo en los tres; Editar sigue normal en los tres.
- **Los 3 puntos de Proveedores son iguales a los demas.** El boton del menu en Proveedores usaba circulos con borde de 17px (SVG stroke) y en Productos/Usuarios son circulos rellenos de 18px. Ahora Proveedores usa el mismo SVG relleno de 18px.
- **Modales de Usuarios con botones equilibrados.** El boton de confirmar tenia `flex: 1` y ocupaba casi todo el ancho mientras Cerrar quedaba chico; el modal "Vaciar carrito" (la referencia) tiene los dos botones del mismo tamaño. Se quito el flex:1 de los dos modales de confirmar de Usuarios (Inactivar y Eliminar). Proveedores, Subcategorias y Productos ya estaban equilibrados.
- **Subcategoria con > en la ruta.** El desplegable de subcategorias ya mostraba el nombre y la ruta (momento > grupo) y ya buscaba por los dos, pero el separador era `›`; la referencia usa `>`. Ahora es `>` en los dos modales (crear y editar producto).
- **Por que Editar Producto no tiene proveedor ni factura (pregunta del usuario, sin cambio de codigo).** El producto es del catalogo (nombre, precio, stock, categoria, imagenes). El proveedor y la factura son de la COMPRA: un mismo producto se puede comprar a distintos proveedores, en distintas fechas y precios. Esa informacion vive en Compras y Reposicion (historial de compras del proveedor) y en Kardex (movimientos con su comprobante), no en el producto. Por eso el modal de editar producto no los pide.

### Ronda 76 (2026-11-16): rojo/hover hasta acciones; confirmar Productos sin X + Cancelar; Supervision con scroll; kebab Proveedores solo Editar/Desactivar/Eliminar
- **Rojo y hover llegan hasta los 3 puntos.** La columna de acciones se veia dividida: el rosa de stock bajo y el gris del hover no llegaban hasta ella porque la celda sticky tiene fondo blanco fijo. Ahora el fondo de la celda sigue al de su fila en los 3 estados, con el id `#inventarioTable` para que ninguna regla generica lo tape: rosa #fff5f5 en stock bajo, rosa mas fuerte #fee2e2 al pasar el cursor sobre una fila en stock bajo, y gris claro #f8fafc al pasar el cursor sobre una fila normal (el gris viene de `.table tbody tr:hover` en styles-users-admin.css:209; el hover verde #f0fdf4 de `#inventarioTable` es solo movil).
- **Modales confirmar de Productos sin X + Cancelar.** El modal "Inactivar producto" y el de "Eliminar producto" todavia tenian la X y solo el boton de confirmar (la R74 solo toco Usuarios/Proveedores/Subcategorias). Ahora no llevan X y tienen el boton Cancelar (gris #f8fafc, como el modal "Vaciar carrito" que es la referencia), junto al de confirmar.
- **Supervision: la tabla ya no se come el contenido.** El contenedor `.caja-panel .table-responsive` tenia `overflow-x: hidden` en escritorio y solo dejaba desplazar en movil, asi que la tabla de Historial de sesiones y arqueos quedaba cortada (la columna ESTADO no se veia). Ahora es `overflow-x: auto` en todos los tamaños.
- **Kebab Proveedores solo Editar / Desactivar / Eliminar.** Se quito "Ver compras" del menu (se construia en `Scripts/Vistas/Admin/proveedores_admin.js`, no en la vista) y se agrego Eliminar, igual que en Productos. Eliminar solo sale si el proveedor no tiene compras; con compras solo se inactiva. No existia borrar proveedores: se creo `ProveedorModel::eliminarProveedor` (rechaza si hay reposiciones), `ControllerAdminERP::eliminarProveedor` (admin + CSRF) y la ruta `eliminar_proveedor`. Verificado en MariaDB: sin compras se elimina, con compras se rechaza.

### Ronda 75 (2026-11-16): la X es igual a la del login en 5 vistas; barra del modal Banner fina y formal
- **La X es igual a la del login.** En Compras, Productos, Subcategorias, Kardex y Gestion de Usuario la X no era la misma que la del login: el boton entero giraba 90 grados en hover (regla :is(...) en global.css) y el glifo no tenia <span class="x-glyph">; en Subcategorias ademas el boton crecia (scale 1.15). Ahora el × va en <span class="x-glyph"> en todos los botones de cerrar de esas 5 vistas (los SVG de Usuarios, Reposicion y Subcategorias se cambiaron por el glifo) y en global.css el circulo queda quieto (transform: none) y solo gira el glifo, igual que el login. El hover con scale(1.15) de `.cat-modal-close-btn` se quito en categorias_admin.css. La X del carrito (`.btn-close-cart`) no se toco: sigue con su hover propio.
- **Barra del modal Banner fina y formal.** El modal Agregar/Editar Banner (`.carrusel-modal-overlay`) no estaba en la regla de la barra fina de modal (R68), asi que mostraba la barra gruesa del navegador y rompia el diseño. Ahora esta en las 4 listas de la regla R68 en global.css (webkit + Firefox): barra fina de 5px, riel transparente, igual que los demas modales.

### Ronda 74 (2026-11-16): modales confirmar sin X + Cerrar; Desactivar siempre en Usuarios; cambiar contraseña al editar; Nuevo Producto en Compra igual al de Productos
- **Modales confirmar sin X + Cerrar (QA-82, estilo proveedores).** Los modales de confirmar Inactivar/Activar y Eliminar de Usuarios (`#modalConfirmarEstadoUser`, `#modalConfirmarEliminarUser`), el de Proveedores (`#modalConfirmacion`) y el de Subcategorias (`#modalConfirmarEstadoCategoria`) ya no llevan X y tienen boton "Cerrar" junto al de confirmar. Antes solo tenian el boton de confirmar y la X.
- **Desactivar siempre en Usuarios.** El kebab de Usuarios solo mostraba Desactivar si el usuario tenia actividad (`$tieneActividad`); si no, solo salia Eliminar. Ahora Desactivar/Activar sale para cualquier usuario que no sea la propia cuenta, y Eliminar solo si no tiene actividad (no se puede borrar a alguien con historial).
- **Cambiar contraseña al editar.** Al editar no se podia cambiar la contraseña porque la seccion estaba oculta. Es bueno que la contraseña actual no se vea (esta cifrada), pero el admin debe poder cambiarla si hace falta. Ahora al editar aparece la casilla "Cambiar contraseña" que muestra los campos con la misma validacion que al crear (R71). Sin marcarla, la contraseña no cambia. El servidor ya aceptaba cambiarla (`actualizarUsuario`/`updateUsuario` solo actualizan si se manda contraseña); ahora tambien valida los 4 requisitos y que coincida al actualizar.
- **Nuevo Producto en Compra igual al de Productos.** El "Nuevo Producto" del modal de Compra no tenia Unidad de medida ni Stock minimo: el producto quedaba siempre en UND y stock minimo 5. Ahora tiene los dos campos, igual que el modal Registrar Nuevo Producto. El controlador los pasa en `$datosNuevoProd` y el modelo los usa en el INSERT de producto e inventario. Verificado en MariaDB: compra con producto nuevo en KG y stock minimo 10 queda KG/10. La diferencia que queda es el contexto: en Compra la cantidad, el costo y el precio de venta vienen de la compra misma (cantidad a ingresar, costo unitario, precio sugerido = precio de venta); en Productos se define el producto del catalogo sin comprar.

### Ronda 73 (2026-11-16): el menu de 3 puntos ya no se sobrepone con los puntos de abajo
- **Problema.** Al abrir el menu de los 3 puntos, los 3 puntos de las filas de abajo se pintaban POR ENCIMA del menu. Causa: la celda de acciones es `position: sticky` con `z-index: 2` y crea un contexto de apilamiento; el menu (z-index 9999) queda atrapado dentro de ese contexto, y las celdas sticky de las filas de abajo (tambien z-index 2, mas abajo en el DOM) se pintan por encima.
- **Fix.** En `Scripts/table-kebab-menu.js`, al abrir el menu se marca su celda con la clase `kebab-open` (y se quita al cerrar en `closeAllKebabs`). En `inventario_panel.css`, `td.actions-col.kebab-open { z-index: 20; }` sube esa celda (y su menu) por encima de todas las demas filas. Al cerrar, la celda vuelve a z-index 2.

### Ronda 72 (2026-11-16): ojo igual al registro; Crear Usuario sin F5; sin columna STOCK MINIMO; rojo hasta los 3 puntos; kebab solo 3 acciones
- **Ojo igual al del registro.** El ojo de Crear Usuario era de otro color y no cambiaba el icono al mostrar la contraseña. Ahora es igual al del registro: gris #94a3b8, y al mostrar cambia a ojo cerrado verde (`.user-pass-toggle` en `styles-users-admin.css`; `toggleUserPass` en `Scripts/users-admin.js` cambia el icono como `togglePassModal`).
- **Crear Usuario sin F5.** El boton Crear Usuario no hacia nada al navegar por el menu (solo tras F5). Causa: el SPA carga los scripts de la vista con una lista blanca que comparaba el nombre exacto, y `Scripts/users-admin.js?v=71` no coincidia con `Scripts/users-admin.js` por el `?v=71`. En `Scripts/admin-spa.js::isWhitelistedScript` se compara sin la version (`src.split('?')[0]`). Verificado: `users-admin.js?v=71` ahora carga; URLs externas siguen bloqueadas.
- **Sin columna STOCK MINIMO.** Se quito la columna STOCK MINIMO de la tabla de Productos (th y td) para que quepa la columna de acciones. El campo "STOCK MINIMO ALERTA" del modal Nuevo Producto se queda.
- **Rojo hasta los 3 puntos.** El rosa de stock bajo no llegaba a la columna de acciones porque esa celda tenia fondo blanco fijo. Ahora `tr.is-stock-low td.actions-col` es rosa #fff5f5 (y #fee2e2 al pasar el cursor) en `inventario_panel.css`.
- **Kebab solo 3 acciones.** Se quitaron "Reponer stock" y "Registrar compra" del menu de los 3 puntos. Quedan solo Editar, Desactivar/Activar y Eliminar. "Eliminar" ya se oculta cuando el producto se vendio (`$puedeEliminar`: ventas, movimientos y reposiciones en 0). Verificado en MariaDB: producto con 1 venta -> sin Eliminar; kebab con 34 Editar / 34 Desactivar / 34 Eliminar (en la BD de prueba nadie vendio).

### Ronda 71 (2026-11-16): Crear Usuario valida la contraseña igual que el registro
- **Problema.** El modal Crear Usuario no validaba la contraseña: aceptaba cualquier contraseña (corta, sin mayuscula, sin numero, sin especial). El registro desde el login si tenia la lista de requisitos y la validacion. Ahora el modal Crear Usuario tiene lo mismo: lista de requisitos (minimo 8 caracteres, 1 mayuscula, 1 numero, 1 caracter especial) que se marca en verde mientras se escribe, aviso si la confirmacion no coincide, y al guardar no se envia si la contraseña es debil o no coincide (`validarPasswordUsuario`, `validarConfirmUsuario`, `passwordUsuarioValida` en `Scripts/users-admin.js`; lista en `Views/Usuarios/usuarios_admin.php`; estilos en `styles-users-admin.css`).
- **Servidor.** `ControllerUserAdmin::crearAdministrador/crearCajero/crearRepartidor` ahora rechazan la contraseña que no cumpla los 4 requisitos (422), igual que el registro. Verificado: "abc123" se rechaza, "Abc12345!" se acepta.

### Ronda 70 (2026-11-16): los 3 puntos seguian sin verse - la tabla usaba border-collapse: collapse
- **Causa real.** El sticky de la R69 no funcionaba porque la tabla usa `border-collapse: collapse`, y con ese valor el navegador no aplica `position: sticky` en las celdas (td/th). Por eso los 3 puntos seguian fuera de la vista. En `Styles/Vistas/Inventario/inventario_panel.css` la tabla pasa a `border-collapse: separate; border-spacing: 0` (se ve igual, sin huecos ni bordes dobles) y la columna `.actions-col` queda fija a la derecha con `min-width: 52px`. Render en MariaDB: 34 botones kebab.

### Ronda 69 (2026-11-16): acciones siempre visibles; ojo en Crear Usuario y X actualizada; imagenes en Nuevo Producto de la compra
- **Columna de acciones (3 puntos) siempre visible.** La tabla de Productos es mas ancha que el contenedor y `overflow-x: hidden` recortaba la columna de acciones (por eso no se veian los 3 puntos). Ahora el contenedor es `overflow-x: auto` y la columna `.actions-col` es `position: sticky; right: 0` (fondo blanco en el cuerpo, #f8fafc en el encabezado) en `Styles/Vistas/Inventario/inventario_panel.css`. Render en MariaDB: 34 botones kebab.
- **Crear Usuario: ojo en la contraseña.** Los campos Contraseña y Confirmar Contraseña del modal Crear Usuario no tenian ojo. Ahora tienen el boton ojo (`.user-pass-toggle`, `toggleUserPass` en `Scripts/users-admin.js`) que muestra u oculta lo que se escribe. El registro desde el login YA tenia contraseña + ojo (auth_modal, `togglePassModal`); solo se subio su JS de `?v=8` fijo a `?v=69` para que no sirva el JS viejo en cache.
- **X del modal Crear Usuario actualizada.** La regla local `.modal-close` en `styles-users-admin.css` (38px, crece al pasar el cursor) pisaba la regla X global. Ahora es igual a las demas: circulo clamp(36px, 8vw, 44px), borde verde, fondo #f0fdf4, X verde, solo gira 90 grados sin crecer.
- **Nuevo Producto de la compra con imagenes.** El formulario de compra (`#formCompra`) no tenia `enctype="multipart/form-data"` ni campos de imagen, y el producto nuevo quedaba con la imagen por defecto. Ahora tiene las 4 imagenes (principal + galeria, con vista previa `previewImgCompra`) igual que el modal Nuevo Producto, y el backend las guarda: `ControllerAdminERP::procesarImagenCompra` (archivo con UploadHelper o URL valida) -> `datosNuevoProd` -> `EntradaMercanciaModel::registrarEntradaMercancia` las guarda en `producto.imagen/imagen_2/imagen_3/imagen_4` (si no hay imagen, sigue la imagen por defecto). Verificado en MariaDB: producto nuevo con imagen, imagen_2, stock 5 y precio 12.00.

### Ronda 68 (2026-11-16): barra de desplazamiento del modal fina y discreta
- **Barra del modal.** El usuario indico que era la barra de desplazamiento del modal (la gruesa que se veia a la derecha en Reposicion, Nuevo Producto y Movimiento de Stock). En `Styles/global.css` (cargado en todas las paginas) se agrego una regla para los modales (`.modal-overlay`, `.comp-modal-overlay`, `.kardex-modal-overlay`, `.co-modal-overlay`): barra de 5px, riel transparente y thumb gris claro redondeado; en Firefox `scrollbar-width: thin`. El modal sigue desplazandose igual con la rueda, el tactil o el teclado. La barra general de la pagina sigue en 8px como antes.

### Ronda 67 (2026-11-16): producto ya no sale "undefined"; subcategoria se abre hacia arriba y se llama igual en todos lados; telefono Peru 9 digitos; columna de acciones visible; configuracion guardada en modal
- **Producto "undefined" (compras y kardex).** La columna `producto.nombre` se elimino en R25 (solo queda `titulo`), pero el desplegable de Reposicion (`Views/Admin/compras_admin.php`, `${p.nombre}`) y el de Kardex (`Views/Admin/kardex_admin.php`, `$p['nombre']` en data-nombre/onclick/nombre) seguian leyendola: el nombre salia "undefined" en Reposicion y vacio en Movimiento & Ajuste de Stock ("(SKU: PROD-0001)" sin nombre). Ahora usan `titulo` (con `nombre` como respaldo). Verificado en MariaDB: prod 5 "Tomate Italiano Seleccionado 1kg" (PROD-0005), prod 19 sin SKU ("S/SKU", correcto).
- **Subcategoria: se abre hacia arriba y se llama igual.** El campo SUBCATEGORIA del modal "Registrar Nuevo Producto" no se veia porque el modal tiene `max-height: 80vh; overflow-y: auto` y recortaba el desplegable cuando el campo quedaba abajo. Ahora `abrir()` en `Scripts/Vistas/Inventario/inventario.js` mide el espacio y si no cabe abajo agrega `open-up` (CSS `.subcat-dropdown.open-up` en `inventario_panel.css`: se abre hacia arriba). Concordancia: la pagina y el menu decian "Categorias" pero el contenido son subcategorias (la tabla `categoria` es el nivel N3); ahora el menu (`admin_sidebar.php`), el titulo del SPA (`admin-spa.js`: `categorias_admin: 'Subcategorías'` — el SPA pisaba el titulo de la vista) y el modal de Compra ("Categoría" -> "Subcategoría", `compras_admin.php`) dicen "Subcategorías". La columna CATEGORIA de la tabla sigue siendo el grupo padre (N2), no se toca.
- **Telefono Peru (proveedor).** El campo aceptaba cualquier cosa (habia un "91441224122444542" de 17 digitos). Ahora: solo 9 digitos, empieza con 9, se muestra separado cada 3 ("914 412 241"). JS en `Scripts/Vistas/Admin/proveedores_admin.js` (`formatearTelefonoPeru`/`telefonoPeruValido`: formatea al teclear y valida al salir/enviar) y servidor en `Controllers/controllersAdminERP.php` (`crearProveedor` y `actualizarProveedor`: se guardan solo digitos, si trae valor debe ser `/^9\d{8}$/`, si no, flash de error y no guarda).
- **Columna de acciones (productos y usuarios).** El menu de 3 puntos no se veia en Productos (y el kebab de Usuarios fallaba) porque `Styles/styles-users-admin.css` tenia `.actions-col { display: flex; }` y `.actions-col` es una celda de tabla (td/th): `display:flex` la sacaba del flujo de la tabla. Ahora `td.actions-col, th.actions-col { display: table-cell; }`. Verificado por render en MariaDB: 34 botones kebab, "Desactivar" y "Eliminar" presentes. Regla de borrado (ya existia, solo no se veia): producto vendido o con movimientos/reposiciones (`ventas_registradas`, `movimientos_count`, `reposiciones_count` en `inventoryModel::getInventario`) solo se INACTIVA (sin boton Eliminar); sin ventas ni movimientos si se puede eliminar. Eliminar solo existe en admin (la vista de cajero no lo tiene).
- **Configuracion guardada en modal.** El aviso "Configuración actualizada correctamente." era un banner verde; ahora es un modal como el de confirmacion (icono verde de check, titulo "Configuración guardada", un solo boton "Entendido", sin X, QA-82) en `Views/Admin/configuracion_admin.php` (`#modalCfgGuardada`, usa `.modal-overlay`/`.modal-content` de `styles-users-admin.css`). El banner de error sigue igual.
- **Usuarios crear/editar/inactivar:** el JS es valido (node --check OK) y las rutas existen (`crear_administrador/cajero/repartidor`); el kebab se restauro con el arreglo de `.actions-col`. Si al probar sigue sin abrir, avisar con lo que sale (pantalla o error) para verlo.
- **Pendiente de aclarar (usuario):** "que la barra no se vea asi" — no quedo claro a que barra se refiere (scroll horizontal de la tabla de Productos, scroll del modal o barra superior). Preguntado al entregar; no se toco nada de eso.

### Ronda 66 (2026-11-16): categoria vacia muestra la direccion completa; historial repartidor sin pie de tabla; tooltip en el menu contraido (admin, cajero, repartidor)
- **Categoria vacia: direccion completa.** La ruta (breadcrumb) salia del primer producto (`$primerP = reset($product_bd)` en `Views/Home/categoria_productos.php`); sin productos quedaba solo "Inicio / Res". Ahora, sin productos, la jerarquia se busca en la propia categoria (categoria -> grupo -> momento): Res muestra "Inicio / Frescos y Proteínas / Carnes y Aves / Res". Res es `id_categoria=4`, `id_grupo=2` (Carnes y Aves), `id_momento=1` (Frescos y Proteínas). Con productos el comportamiento no cambia.
- **Historial repartidor: tarjetas, no tabla.** El historial muestra tarjetas pero tenia el pie de paginacion de tablas (`TblPagination`: "Mostrar por página" + numeros). Se quito el selector "Mostrar por página" solo en `#deliveryHistoryPag` (CSS en `Styles/Vistas/Repartidor/panel.css`), la navegacion queda centrada, y el pie se oculta cuando todo cabe en una pagina (`filtros_historial.js`: `pageContainer.hidden = visibleCount <= 5`). Solo afecta al historial; las tablas siguen con su paginacion normal. Aplica en PC y movil.
- **Tooltip en el menu contraido.** Con el sidebar plegado (solo iconos) no se sabia que era cada icono. Ahora al pasar el cursor (o al enfocar con teclado) aparece un tooltip con el nombre del item, en admin, cajero y repartidor. Implementado en `Scripts/sidebar-collapse.js` (funciones `mostrarTooltip`/`ocultarTooltip`/`configurarTooltips`; el texto se lee del propio enlace, sin el badge) con un div `.lc-sidebar-tooltip` en `<body>`. Tiene que ser un div en body (no un `::after` del enlace) porque el sidebar tiene `overflow-x: hidden` y recortaria el tooltip. CSS en `Styles/Vistas/Staff/partials/staff_sidebar.css` y `Styles/styles-users-admin.css`. El boton "Contraer menú" ya tenia `title` nativo y no se toco.

### Ronda 65 (2026-11-16): toast de Logistica cajero ARRIBA; kebab fijo (acciones completas, borde completo); borde de tarjeta repartidor completo en esquinas
- **(1) Toast de Logistica cajero ARRIBA (no abajo).** `.cl-toast` (`Styles/Vistas/Cajero/logistica.css:236`) estaba en `bottom: 22px` y el usuario lo quiere arriba, como el toast del repartidor. Ahora es `top: 18px; right: 22px` y la animacion entra desde arriba (`translateY(-10px)`). El toast del repartidor ya estaba arriba (R64).
- **(2) Kebab del cajero FIJO: acciones completas y borde completo.** CAUSA: `.cl-kebab-menu` era `position: absolute` dentro de la fila y `.cl-table-wrap` tiene `overflow-x: auto` (que fuerza el recorte vertical), asi el menu se cortaba y su borde quedaba incompleto; en la primera fila solo se veia "Ver detalle" y "Cambiar estado" quedaba tapado. Arreglo: el menu ahora es `position: fixed` (z-index 1000) y el JS lo posiciona con las coordenadas del boton en la ventana (`top`/`left`, alineado a la derecha, 168px de ancho); si no cabe abajo se abre hacia arriba; se cierra al hacer scroll para que no quede flotando. Ya no se usa `top`/`bottom` en CSS ni la clase `is-open-up` para posicionar. Verificado con simulacion Node (4/4: abre abajo con espacio, arriba sin espacio, left/top >= 8).
- **(3) Tarjeta repartidor: borde completo en las esquinas.** `.delivery-mobile-card` no tenia `overflow: hidden`, asi el fondo del encabezado (`#f8fbf9`) tapaba el borde redondeado en las esquinas y el borde se veia incompleto/comido. Ahora lleva `overflow: hidden` y el borde sigue la curva completa, como la tarjeta "Total pedidos" (`.cl-stat.is-active`, borde + `box-shadow: 0 0 0 1px` completo).
- **Verificacion R65:** php -l 114/114, node --check 35/35, inline 25/25, CSS balanceado, `!important`=0, `?v=65` en 285 enlaces, VERSION 65. Simulacion Node del menu fijo 4/4.

### Ronda 64 (2026-11-16): repartidor En Ruta sin esquinas comidas; cajero cambia estado rapido y en cualquier fila, modal con nota; notificacion repartidor como toast; cajero con tarjeta "Listos para envio"
- **(1) Repartidor En Ruta sin esquinas comidas (PC).** La tarjeta "En Ruta" tenia en el pie "Ver detalle" (texto) + "Entregado" + "No entregado" en una fila flex que no cabia en la tarjeta de ~280px y las esquinas se veian comidas. `Views/Repartidor/panel.php` (~:326): el pie paso a `delivery-card-footer delivery-card-footer--actions` y "Ver detalle" ahora es un boton `.delivery-action neutral` (enlace a `panel_repartidor&tab=detail&origen=assigned`). `Styles/Vistas/Repartidor/panel.css`: bloque `@media (min-width: 641px)` al final: el pie es columna, "Ver detalle" ocupa el 100% arriba y "Entregado"/"No entregado" quedan en grid 1fr 1fr (50/50) abajo. Movil (<=640px) intacto (el pie ya era columna).
- **(2) Cajero: cambiar estado rapido y en cualquier fila.** CAUSA: `Scripts/logistica-cajero.js::saveOrderState` ponia `saveState.disabled = true` y solo lo liberaba en `.finally()`; el fetch tarda porque el servidor envia el correo sincrono, asi que al abrir el modal de OTRA fila el boton Guardar seguia bloqueado y no se podia cambiar. Arreglo: `openState()` ahora hace `saveState.disabled = false` al abrir el modal de cualquier fila; `saveOrderState` captura la fila y el id en variables locales (`filaActual`/`idActual`) y la actualizacion optimista + el revert usan esas, asi un cambio en otra fila no guarda ni revierte en la fila equivocada. La actualizacion optimista (R49) sigue: la fila cambia AL INSTANTE sin esperar al correo.
- **(3) Cajero: modal "Actualizar Estado" con nota del cliente (como el admin).** El cajero no veia el modal del admin (nota + motivo). Ahora `#clStateModal` muestra **"Nota del cliente / sugerencias"** (solo lectura, "Sin nota del cliente." si no hay) y, cuando el estado elegido es **Cancelado**, pide el **"Detalle de cancelación"** (obligatorio). Cambios: `Models/pedidoModel.php::getPedidosBandeja` trae `p.observacion`; la fila lleva `data-nota`; `logistica-cajero.js` tiene `limpiarNotaCliente()` (igual que el admin, quita etiquetas [Tarjeta]/[Pago]/[Cancelacion]) y `actualizarCampoCancelacion()` (muestra/oculta el motivo al cambiar el select); `saveOrderState` envia `notas` en el FormData y exige el motivo si es Cancelado; `Controllers/controlador_punto_venta.php::actualizarEstadoLogisticaCajero` lee `$_POST['notas']`, devuelve 422 si falta el motivo al cancelar, y lo pasa al correo como `[Cancelación: ...]` (tercer parametro de `enviarActualizacionEstado`, antes era `''`).
- **(4) Repartidor: la notificacion ya no es un banner arriba, es un toast pequeno.** El `flash_success` ("Entrega actualizada: En Ruta") se mostraba como `.delivery-flash` a lo ancho arriba del contenido. Ahora es un toast flotante como el del carrito: `Views/Repartidor/panel.php:156-157` renderiza tarjeta blanca con icono (check verde / X roja), texto y X de cierre; `Styles/Vistas/Repartidor/panel.css` lo fija arriba-derecha (`position: fixed; top: 18px; right: 18px; max-width: 360px; z-index: 100010`, sombra); `Scripts/Vistas/Repartidor/panel.js` lo cierra con la X y solo a los 4 s (`.is-hidden`).
- **(5) Cajero Logistica: tarjeta "Listos para envío" como en admin.** El admin tenia 10 tarjetas y el cajero 9 (le faltaba "Listos para envío", justo el estado desde el que se asigna repartidor). `Views/Cajero/partials/bandeja_logistica.php`: `$clConteos` suma `'listo_envio'` y hay una tarjeta `<button data-quick-filter="listo_envio">Listos para envío</button>` despues de "En preparación"; "En ruta / asignados" ahora dice solo **"En ruta"** (igual que admin). `Scripts/logistica-cajero.js`: `updateSummary` cuenta `listo_envio` y `filterRows` filtra por `state === 'listo_envio'`.
- **Verificacion R64:** php -l 114/114, node --check 35/35, inline 25/25, CSS balanceado, `!important`=0, `?v=64` en 285 enlaces, VERSION 64. Prueba MariaDB: pedido TEST-R64-1 'Listo para Envio' con observacion -> la bandeja la trae; cambio a En Camino sincroniza pedido + envio (En Ruta); limpieza a 0 pedidos. Render bandeja: 8/8 (tarjeta, filtro, data-nota, nota/motivo en modal, titulo En ruta, Asignar repartidor). **PHP falto en la VM al inicio de la ronda** (la VM se reemplazo y `php` desaparecio; el replay de apt tenia el lock); tras ~2 min PHP 8.3.6 volvio y se verifico todo. MariaDB tambien se re-creo desde el archivo v3 (`lacaserita_db` no existia).

### Ronda 63 (2026-11-16): toast de Logistica como el del carrito, cajero asigna repartidor, repartidor "Ver detalle"/"Tomar pedido" en PC
- (1) Notificacion de Logistica del cajero con el diseño del toast del carrito: `.cl-toast` (logistica.css:236) era una barra verde solida (`#166534`, texto blanco). Ahora es tarjeta blanca (`#ffffff`, borde `#e2e8f0`, radius 12px, sombra como `.caserita-toast`) con icono (circulo `#dcfce7` + check `#15803d`; error: `#fee2e2` + X `#ef4444`), titulo y X para cerrar (`.cl-toast-close`, gris pequeña, QA-92). `showToast()` (logistica-cajero.js) ya no pone solo `textContent`: arma icono + `.cl-toast-title` (mensaje con `textContent`, sin HTML) + boton X (cierra y limpia el timer); auto-cierre 3500 ms igual que antes. El error ya no tiñe toda la tarjeta de rojo, solo el icono.
- (2) Cajero Logistica ya puede asignar repartidor: el kebab tenia solo "Cambiar estado" y "Ver detalle". Ahora, cuando el pedido es delivery y esta en 'Listo para Envio' (QA-186, misma condicion del admin), aparece "Asignar repartidor" (icono usuario+). Nuevo modal `#clAsignarModal` (estilo del modal de estado) con select de repartidores (de `DeliveryModel::listarRepartidores()`, solo rol repartidor activo, QA-206) y boton "Guardar asignación". Nuevo metodo `DeliveryModel::obtenerEnvioPorPedido($idPedido)` (devuelve id_envio/id_repartidor/estado_delivery). Nuevo `controlador_punto_venta::asignarRepartidorLogisticaCajero()` (verificarRolCajero + CSRF + POST, valida delivery + 'Listo para Envio', resuelve id_envio, llama a `asignarRepartidor` que valida el rol del destino, QA-43) + ruta `logistica_asignar_cajero` (whitelist + case en index.php). JS: `openAsignar(row)` / `saveAsignarRepartidor()` (fetch POST con FormData id_pedido/id_repartidor/csrf); al asignar pone `data-repartidor='1'` en la fila para que 'En Camino' quede habilitado en el modal de estado. Verificado en MariaDB: asignar a admin rechazado, asignar a repartidor id 4 OK (id_repartidor=4, estado sigue 'Listo para Envio'), `pedidoTieneRepartidor` = SI; render de la bandeja con pedido delivery 'Listo para Envio' muestra el boton y el modal con el select.
- (3) Repartidor "Ver detalle" / "Tomar pedido" en PC: en el pie de la tarjeta de pedidos disponibles, "Ver detalle" era solo un texto pequeño y el form de "Tomar pedido" tenia `width:100%`, lo que lo aplastaba. Ahora "Ver detalle" es un boton real (enlace `delivery-action neutral` al mismo detalle de la tarjeta) y el pie lleva la clase `delivery-card-footer--split`; en PC (min-width 641px) los dos botones reparten 50/50 (`flex: 1 1 0`). En movil (<=640px) el pie sigue siendo columna y NO se toca (el usuario dijo que el de movil esta bien). El clic en "Ver detalle" no dispara el clic de la tarjeta (panel.js ya hace stopPropagation en enlaces/botones).
- Verificacion R63: php -l OK, node --check OK, inline 25, CSS balanceado, `!important`=0, `?v=63` en 285 enlaces, 0 scripts sin `?v=`.

### Ronda 62 (2026-11-15): modales con X de nuevo (reversión de QA-82), POS sin turno bloqueado, verde neón de Productos, POS con sidebar fijo (sin hamburguesa)

- **Modales con X de nuevo (REVERSIÓN de QA-82, orden del usuario 23:53):** el usuario pidió "mejor regresalos a la x y quita el d boton de cancelar". Fix: el modal de Arqueo (`#cashConfirmModal`, `panel_caja.php`) y el modal de apertura del POS (`#posAperturaModal`, `caja_punto_venta.php`) vuelven a llevar la X arriba y YA NO llevan botón Cancelar (solo Confirmar/Aperturar turno). La X del Arqueo es `.modal-close` con `data-cash-close` (el handler ya la cerraba); la del POS es `.btn-close-universal.pos-confirm-close` con `onclick="cerrarAperturaPOS()"`. Las acciones del modal POS pasan a 1 columna (`.pos-apertura-actions { grid-template-columns:1fr; }`). NOTA: esto revierte la regla QA-82 ("modal con Cancelar no lleva X") SOLO para estos dos modales, por orden expresa del usuario; la regla QA-82 sigue vigente para los demás modales (checkout, etc.).
- **POS sin turno bloquea el formulario:** el usuario señaló que el modal no salía (o se cerraba) y el POS dejaba hacer acciones (buscar, agregar, cobrar) sin turno. Fix: cuando `$requiereApertura`, `<main>` lleva la clase `pos-sin-turno` y el CSS pone `.pos-left-panel` y `.pos-right-panel` con `pointer-events:none; opacity:.55` (atenuados, sin clic). El banner rojo (con su botón "Aperturar turno") sigue activo para reabrir el modal. El modal sigue saliendo al cargar (`class="active"`).
- **Verde neón restante (Productos, guiándose por Logística):** la tarjeta activa de estadísticas de Productos (`.catalog-stat-card.is-active`) usaba borde verde claro neón `#86efac` + fondo `#f0fdf4` + sombra `#bbf7d0`. Fix: ahora borde `#15803d` y fondo `#ffffff`, igual que la tarjeta activa de Logística (`.deliv-stat-card.active-card`, R61). El número "DISPONIBLE" ya era `#15803d` (`.is-ok strong`) y no se tocó.
- **POS sin hamburguesa, sidebar fijo y plegable como las demás vistas:** el POS forzaba el sidebar a cajón oculto en TODOS los tamaños (`body.pos-body .staff-sidebar` con `translateX(-100%)`, "Soporte específico para POS") y se abría solo con la hamburguesa. El usuario pidió que sea como las demás vistas (sidebar fijo, plegable con "Contraer menú", sin hamburguesa). Fix: (1) se ELIMINÓ el bloque drawer de `body.pos-body` en `staff_sidebar.css` (en móvil el cajón lo da el `@media 850` base, igual que en las demás vistas); (2) se quitó el `:not(.pos-body)` de las reglas de escritorio (`@media min-width:851px`) y del plegado (`body.sidebar-collapsed`), así el sidebar fijo (270px) y el plegado (72px) aplican también al POS; (3) se quitó `body.pos-body .sidebar-collapse-btn { display: none; }` para que el botón "Contraer menú" se vea en el POS; (4) en `styles-pos.css` se añadió `@media (min-width:851px)`: `.pos-header` y `.pos-container` con `margin-left:270px` (72px plegado, `.pos-container` con `width:auto` para no desbordar) y la hamburguesa `.pos-menu-toggle` oculta en escritorio. En móvil el sidebar sigue siendo cajón y la hamburguesa sigue.
- Verificación R62: php -l 114/114, node --check 35/35, inline 25/25, CSS balanceado, `!important`=0, `?v=62`. Render POS sin turno: modal SI + X SI + sin Cancelar + `pos-sin-turno` SI + banner SI; render Arqueo: X SI + sin Cancelar + Confirmar SI; render POS: sidebar SI + botón "Contraer menú" SI.

### Ronda 61 (2026-11-15): banner POS rompía el grid en PC, "Stock bajo" fuera del todo, verde neón a verde de marca, categorías vacías (dato, no código)

- **Banner POS rompía el grid en PC (regresión de R57):** el banner `.pos-apertura-banner` estaba como hijo directo de `<main class="pos-container">`, que es un grid de 2 columnas (`minmax(0,1fr) 420px`); el banner ocupaba la celda izquierda y empujaba el Resumen hacia abajo, dejando la tabla a la derecha del banner. Fix: `.pos-apertura-banner { grid-column: 1 / -1; }` (abarca las dos columnas en su propia fila arriba; en móvil el grid es de 1 columna y sigue bien).
- **"Stock bajo: X und." eliminado del todo:** el usuario señaló que seguía en escritorio aunque la columna ESTADO ("Poco stock") y STOCK ACTUAL (número en rojo) ya lo dicen. Fix: se quitó el `<span class="catalog-stock-low">` de `productos.php` (y su regla base + la regla móvil `display:none` de `catalogo_productos.css`, ya muertas). En R57 solo se había ocultado en móvil.
- **Verde neón → verde de la marca en las tarjetas PENDIENTES:** el borde (2px) y el hover de las tarjetas de estadísticas de Logística (`.deliv-stat-card`) y de Verificación de pagos (`.verif-stat-card`) usaban `#16a34a` (verde neón). Fix: ahora `#15803d` (el verde de la marca), con su sombra `rgba(21,128,61,0.10)`. Solo esas tarjetas; los puntos "Entregado" (`#16a34a`) no se tocaron.
- **Categorías vacías (Cerdo y otras): INVESTIGADO, es DATO, no código.** `verCategoria` filtra por `id_categoria` y `getProductofull()` trae `p.id_categoria` bien. Verificado en MariaDB con la BD v3 (34 productos): Frutas (id 1) → 3 productos, Pollo (id 3) → 2, Aceites (id 17) → 2, Cerdo (id 5) → 0. Render real: Frutas muestra Manzana/Plátano; Cerdo muestra "No se encontraron productos". No existe ningún producto de cerdo/chancho/chuleta/costilla/jamón/tocino en el catálogo, y 19 categorías (Res, Mariscos, Mantequillas, Quesos, Jamones, Huevos, etc.) tienen 0 productos. La página funciona bien; hay que agregar productos a esas categorías desde admin (Productos). NO se inventaron productos ni se cambió el filtro.
- Verificación R61: php -l 114/114, node --check 35/35, inline 25/25, CSS balanceado, `!important`=0, `?v=61`. Render Productos: "Stock bajo:" y "catalog-stock-low" ausentes.

### Ronda 60 (2026-11-15): menú activo con fondo GRIS (no verde)

- Corrección a R59: el usuario aclaró con la captura "Lácteos" que el fondo del item activo es un tono **GRIS** y la letra verde, **no** el fondo verde. Fix: `#dcfce7` → **`#f1f5f9`** (gris claro) en el activo y el hover de admin, cajero/repartidor y cliente (`.sidebar-leaf-link.level-1.is-active`); la letra sigue verde y la barrita naranja sigue en 3x20px. Se actualizó también el override móvil QA-193 y el criterio en `README.md`.
- Verificación R60: php -l 114/114, node --check 35/35, CSS balanceado, `!important`=0, `?v=60`.

### Ronda 59 (2026-11-15): POS sin turno (un solo modal con pregunta), menú activo con fondo verde, README con criterios vigentes

- **Modal de apertura en el POS (corrección a R57):** el usuario veía DOS modales a la vez (apertura + "Emparejar Escáner Móvil") y el texto no explicaba por qué no se podía vender. Fix: (1) el texto ahora pregunta: "No puedes vender en Caja POS porque aún no has aperturado el turno. ¿Quieres aperturar el turno ahora? Indica el fondo inicial." (2) `verificarEstadoLock()` en `caja_punto_venta.js` ya no muestra el modal del escáner cuando no hay sesión (`if (!TOKEN_SESION)` → oculta `modalLockQR` y retorna); el bloqueo del escáner solo aplica con turno abierto. El único modal sin turno es el de apertura.
- **Menú activo (corrección a R58):** el usuario aclaró con captura que NO quería la línea más gruesa, sino el **fondo verde claro** alrededor del item (como la captura "Dashboard de caja"). Fix: la barrita naranja vuelve a su grosor original **3x20px** y el activo (y el hover, que hace lo mismo, regla R44) lleva fondo **`#dcfce7`** como una pastilla en admin, cajero/repartidor y cliente (`.sidebar-leaf-link.level-1.is-active`). Ojo: el bloque QA-193 (móvil admin, `@media max-width:768px`, mayor especificidad `html body ...`) también pisaba el fondo con `transparent` — se actualizó a `#dcfce7` para hover y activo.
- **README actualizado:** `README.md` decía "Yape/Plin" aunque Plin ya estaba eliminado (el usuario lo señaló: se leía Plin cuando no había). Fix: se quitó Plin de la descripción de pagos y se añadió la sección **"Criterios vigentes (reglas ya aplicadas)"** con las reglas clave (pagos, Yape, POS, pedidos, stock, delivery, Mercado Pago, imágenes, menú activo, modales, caja, versiones `?v=NN`) para no volver a reportar lo ya corregido. También se corrigió la numeración duplicada "4." en Configuración.
- Verificación R59: php -l 114/114, node --check 35/35, inline 25/25, CSS balanceado, `!important`=0. Render POS sin turno: modal con el mensaje nuevo + fondo + Cancelar/Aperturar. Simulación `verificarEstadoLock`: sin token → escáner oculto; con token → lógica normal.

### Ronda 58 (2026-11-15, QA-215): el item activo del menú se distingue (borde naranja más visible)

- El usuario no distinguía qué item del menú estaba activo: la barrita naranja era de solo 3x20px. La referencia (captura "Lácteos") muestra una barrita más gruesa y alta.
- Fix: la barrita naranja del item activo (y del hover) pasa de 3x20px a **5x28px** en los tres menús: admin (`styles-users-admin.css`), cajero/repartidor (`staff_sidebar.css`) y cliente (`styles-home.css`, `.sidebar-leaf-link.level-1::before`). Sin fondo/caja: el activo sigue siendo solo texto verde + barrita naranja (regla QA-198/QA-196, no se toca).
- Verificación R58: CSS balanceado, `!important`=0.

### Ronda 57 (2026-11-15, QA-210..QA-214 resto): Productos móvil, POS sin turno, Arqueo y Dashboard

- **Productos móvil (QA-210 resto):** (1) la barra de búsqueda se veía gigante en móvil: `.catalog-search` tiene `flex:1 1 340px` y al pasar la toolbar a columna ese `flex-basis` se volvía ALTURA (340px). Fix: en `@media(max-width:760px)` se añade `flex:1 1 auto`. (2) El "Stock bajo: X und." bajo el nombre duplicaba la columna ESTADO ("Poco stock") y el stock en rojo. Fix: en móvil se oculta `.catalog-stock-low` (`display:none`); en escritorio se mantiene el diseño de referencia.
- **POS hamburguesa a la izquierda (QA-211):** el botón del menú en el header del POS quedaba a la derecha por el `justify-content:space-between`. Fix: `.pos-header` ahora es `justify-content:flex-start`; la marca sigue centrada por su `margin-inline:auto`.
- **"Ir a Caja POS" cuando está abierta (QA-212):** el botón decía "Abrir Caja POS (Vender)" aunque el turno ya estaba abierto. Fix: en `panel_caja.php` y en `dashboard_caja.php` ahora dice **"Ir a Caja POS"** cuando hay sesión activa.
- **Observación del cierre opcional (QA-213):** el cierre exigía escribir una observación ("Completa este campo"). Fix: se quitó `required` del textarea en `panel_caja.php` y la validación `$observacion === ''` en `controlador_punto_venta::cerrarCajaCajero` (el mensaje ahora solo pide el efectivo contado). El modelo acepta '' (`observacion_cierre` varchar(500) NULL). El modal ya mostraba "Sin observación" si venía vacío.
- **Modales sin X, con Confirmar + Cancelar (QA-214):** los modales de Arqueo (apertura y cierre) tenían X arriba y solo un botón Confirmar. Fix: se quitó la X (`modal-close`) y se añadió un botón **Cancelar** (`.cash-modal-cancel`, ya existía el estilo) junto a Confirmar en `.cash-modal-actions`; el `data-cash-close` ya cerraba el modal. Regla QA-82: modal con Cancelar no lleva X.
- **Dashboard un solo botón:** había dos botones que hacían lo mismo ("Aperturar Turno" verde arriba y "Ir a Aperturar Caja" rojo en el card, ambos a Arqueo). Fix: se quitó el del card; queda solo "Aperturar Turno".
- **POS sin turno: el modal sale en el POS, no en el Dashboard (QA-215):** `pos()` redirigía al Dashboard con un flash cuando no había turno. Fix: ahora renderiza el POS con `$requiereApertura=true` y muestra su propio modal de apertura (fondo inicial editable, "Aperturar turno" verde + "Cancelar", sin X, mismo marco `.pos-confirm-overlay` del POS) + un aviso rojo arriba con botón para reabrirlo. El formulario lleva `origen=pos` y `abrirCajaCajero` vuelve al POS tras abrir (si no, a Arqueo como antes). La vista POS es segura sin sesión (`$sesionCaja` con `??` en `#posConfigData`). Nuevas funciones globales en `caja_punto_venta.js`: `cerrarAperturaPOS()` / `abrirAperturaPOS()`.
- **Apertura verde, Cerrar rojo:** el botón confirmar del modal de cierre era verde. Fix: `contenidoModalCaja` marca `peligro:true` en el cierre y el JS pone/quita la clase `is-danger` en `#cashConfirmSubmit`; nueva regla `.cash-modal-confirm.is-danger` (rojo #dc2626, hover #b91c1c) en `panel_caja.css`. Apertura sigue verde.
- Verificación R57: php -l 114/114, node --check 35/35, inline 25/25, CSS balanceado, `!important`=0. Render: POS sin turno muestra modal+banner+fondo+origen=pos; Arqueo muestra "Ir a Caja POS", modal sin X con Cancelar, observación sin required; Dashboard sin sesión tiene 1 "Aperturar Turno" y 0 "Ir a Aperturar Caja". Nota: el test de render de Arqueo falló al inicio por usar `$historialTurnos` en vez de `$historialSesiones` (variable del view) — artefacto del test, no del código.

### Ronda 56 (2026-11-08, QA-204 resto): el menú kebab se abre hacia arriba (encima de la tabla), no por debajo

- **Aclaración del usuario (corrección a R55):** el video NO era de saltos. El menú kebab ("Cambiar estado" / "Ver detalle") salía por DEBAJO de la tabla (hacia la paginación) y debe salir ENCIMA (sobre la tabla).
- **Causa:** el menú se abría hacia arriba solo si faltaba espacio hasta el borde de la VENTANA. En la última fila hay paginación debajo, así que la ventana tenía espacio y el menú se abría hacia abajo, saliendo de la tabla. El admin ni siquiera tenía esa lógica (siempre hacia abajo).
- **Fix cajero** (`Scripts/logistica-cajero.js`, CRLF — ojo al editar: normalizar CRLF→LF para buscar): el `is-open-up` ahora mide hasta el borde inferior de la tabla (`.cl-table-wrap`) y hasta el de la ventana, el que esté más cerca manda: `openUp = (Math.min(window.innerHeight, wrapBottom) - rect.bottom) < 120`.
- **Fix admin** (`Scripts/table-kebab-menu.js`, CRLF): `positionKebabMenu` ahora busca la `<table>` más cercana y usa su borde inferior como límite además de la ventana: `limitBottom = Math.min(vh - 8, tableBottom)`; si el menú no cabe dentro de la tabla, se abre hacia arriba. Es un manejador global (aplica a todas las tablas del admin), el cambio es beneficioso en todas: el menú nunca sale por debajo de su tabla.
- **Lección R56:** al medir si un menú cabe, medir hasta el borde de la TABLA, no solo hasta el borde de la ventana; la paginación debajo de la tabla no es espacio útil para el menú.
- Verificación R56: node --check de ambos JS OK, simulación (botón a 40px del borde de la tabla, 300px de la ventana): antes abría abajo, ahora arriba. Falta php -l (PHP en reinstalación en la VM).

### Ronda 55 (2026-11-08, QA-204 cajero): saltos al cambiar de vista en cajero (video) — versiones fijas y primera pagina ya oculta en servidor

- **QA-204 cajero (video del usuario):** Productos y Logística saltaban/se solapaban al cambiar de vista y al cargar. Causas halladas: (1) `Views/Cajero/productos.php` cargaba `catalogo_productos.css` con `?v=<?= filemtime(...) ?>` y `Views/Cajero/partials/bandeja_logistica.php` cargaba `logistica-cajero.js` con `filemtime()` (QA-197: nunca `filemtime()`, siempre `?v=NN` fijo; la versión por fecha de modificación es inconsistente y el navegador puede servir CSS/JS viejo). Fix: ambos ahora usan `?v=55`. (No se tocó `scanner-camara.js`: tiene versión fija `?v=20261019-2` por R47.) (2) `catalogo_productos.js` es `defer`: al cargar se veían las 34 filas y al correr el JS el paginador ocultaba 24 (10 por página) → salto visible. Fix en `productos.php`: el servidor ya marca `hidden` las filas con índice >= 10 (`$indiceProducto`), así el primer pintado muestra solo la primera página y el JS no cambia nada visible. Verificado en Node (simulación): 10 visibles al cargar y 10 tras el JS, sin salto.
- **Descartado como causa:** la transición del plegado (`.staff-sidebar, .staff-main, .staff-topbar { transition: width/margin-left/left 0.25s }`, R44) no dispara al cargar (sidebar-collapse.js aplica la clase en el acto, R45); no hay `position: sticky` en las tablas de cajero (solo en caja_punto_venta y escaner_movil), ni `will-change`, ni `transform` en las filas. El solapado intermitente al interactuar/scroll no se reprodujo en este entorno (sin navegador en vivo en la VM); si persiste tras v55, pedir captura del momento exacto.
- Verificación R55 (parcial, PHP en reinstalación en la VM): node --check del inline de panel_caja 1/1 (R54), CSS balanceado, `!important`=0. php -l 114/114 OK (verificado 2026-11-08 22:44, tras instalar PHP 8.3.6).

### Ronda 54 (2026-11-08, QA-213..214): Caja — el id ya no es el usuario y el fondo inicial se puede corregir en el modal

- **QA-213 (caja "CAJA-CJ-3"):** el usuario preguntó por qué salía "caja -3" si era la primera. Causa: `Controllers/controlador_punto_venta.php::abrirCajaCajero()` pasaba `'CAJA-CJ-' . $idUsuario` como `caja_id`; el "-3" era el id del usuario Cajero (id 3), no el número de la caja. Fix: ahora pasa `'CAJA-01'` (la única caja física; el mismo valor que usa el admin por defecto y el modelo). El usuario queda registrado en `id_usuario`. Las sesiones ya guardadas con "CAJA-CJ-3" siguen mostrando ese id en el historial (es historia); las nuevas dirán "CAJA-01".
- **QA-214 (fondo inicial no se podía ingresar):** el usuario veía el modal "Aperturar turno de caja" con "FONDO INICIAL S/ 0.00" y no podía escribir ahí. Causa: ese valor es un `<dd>` de solo lectura (el modal solo mostraba el monto que venía del formulario principal, que estaba en 0.00). Fix en `Views/Cajero/panel_caja.php`: `resumirModalCaja(filas, montoInicial)` ahora muestra el "Fondo inicial" como un `<input type="number" id="cashConfirmMonto">` editable (con el monto actual); `contenidoModalCaja` ('open') pasa `montoInicial: monto`; al confirmar (`#cashConfirmSubmit`) el valor editado se copia al campo `monto_apertura` del formulario antes de enviarlo. CSS en `Styles/Vistas/Cajero/panel_caja.css`: `.cash-modal-summary dd input` (campo blanco, borde, negrita; foco verde). Verificado con node --check (inline 1/1) y simulación: escribir 150 en el modal envía 150 al servidor.
- Verificación R54 (parcial, PHP en reinstalación en la VM): node --check del inline de panel_caja 1/1, CSS de panel_caja balanceado, `!important`=0. php -l 114/114 OK (verificado 2026-11-08 22:44, tras instalar PHP 8.3.6).
- Pendiente: el video del usuario (saltos/solapado al cambiar de vista en cajero, Productos/Logística) sigue en investigación (QA-204 cajero).

### Ronda 53 (2026-11-08, QA-204 resto): Logistica cajero — REVERSIÓN del encabezado fijo + menú kebab que se abre hacia arriba

- **QA-204 resto (regresión de R52):** el encabezado fijo (`position: sticky; top: 68px` en `.cl-table th`, R52) quedó MAL: en las capturas del usuario el encabezado se dibujaba EN MEDIO de la tabla (con la fila #00035 cortada por encima y #00036/#00034/#00038/#00037 por debajo). Causa: `.cl-table-wrap` tiene `overflow-x: auto`, que crea un contexto de scroll y el `th` sticky no se ancla al viewport. **Fix: se QUITÓ el sticky por completo** (`.cl-table th` vuelve a la regla original sin `position`); el encabezado vuelve a su lugar arriba de la tabla. Lección: no usar `position: sticky` en `th` dentro de un contenedor con `overflow-x: auto`.
- **Menú kebab "Cambiar estado" se cortaba abajo:** el usuario también reportó que el menú de "ver estado" se cortaba (image-182: solo se veía el borde superior de "Cambiar estado" abajo a la derecha). Causa: `.cl-kebab-menu` siempre se abría hacia ABAJO (`top: calc(100% + 6px)`); en la última fila no cabía y se cortaba. Fix: nueva clase `.cl-kebab.is-open-up .cl-kebab-menu { top: auto; bottom: calc(100% + 6px); }` (se abre por ENCIMA del botón); en `logistica-cajero.js` al abrir el kebab se mide `kebabButton.getBoundingClientRect()` y si quedan menos de 120px hasta el borde inferior (`window.innerHeight - rect.bottom < 120`) se pone `is-open-up`; `closeMenus()` también quita `is-open-up`. Verificado en Node: botón arriba (400px libres) → abajo; botón abajo (60px) → arriba; justo (119px) → arriba.
- **Se MANTIENE el fix de R52 en `filterRows()`** (la fila que coincide se muestra SIEMPRE con `row.hidden = false` explícito): ese sí era correcto y evita que un pedido desaparezca de la tabla.
- Verificación R53: php -l 114/114, node --check 35/35, inline 25/25, CSS balanced, `!important`=0, `?v=53` en 283 links, 0 scripts locales sin `?v=`. Render PHP real de la bandeja con los 5 pedidos del usuario (#00035/#00036 Pendiente, #00034 En Ruta, #00038/#00037 Entregado): `<thead>` ANTES de la primera fila (encabezado arriba, no en medio), 5 filas, columnas N.° pedido…Estado…Acciones presentes. `position: sticky` ya NO está en `logistica.css`.

### Ronda 52 (2026-11-08, QA-204 resto): Logistica cajero — el estado ya no queda por debajo

- **QA-204 resto ("el estado esta por debajo", image-175/176):** el usuario pidió hacerlo sin más aclaraciones. Causa hallada y reproducida en Node: `Scripts/logistica-cajero.js::filterRows()` solo ocultaba la fila que NO coincidía (`row.hidden = true`) y confiaba en que el paginador (`TblPagination.update`) volviera a mostrar las que sí coincidían; si el paginador no corría, la fila coincidente quedaba oculta y el pedido "desaparecía" de la tabla (en image-176 faltaba #00035 Pendiente y solo se veían #00036 y #00034, con los contadores en 3). Fix: en `filterRows()` la fila que coincide ahora se muestra SIEMPRE (`row.hidden = false` explícito) antes de llamar al paginador. Reproducido en Node: con la lógica vieja y paginador nulo, visibles = 36,34 (#00035 oculta); con la nueva, visibles = 35,36,34.
- **Encabezado fijo:** `Styles/Vistas/Cajero/logistica.css`: `.cl-table th` ahora es `position: sticky; top: 68px; z-index: 20` (68px = altura del topbar fijo del panel staff; en móvil `top: 60px` por `@media (max-width: 850px)`), para que el encabezado (N.° pedido… Estado… Acciones) no se pierda al bajar por la tabla y el ESTADO siempre tenga su columna visible. Sin `!important`, sin tocar el diseño.
- Verificación R52: php -l 114/114, node --check 35/35, inline 25/25, CSS balanced, `!important`=0, `?v=52` en 283 links, 0 scripts locales sin `?v=`. Render PHP real de la bandeja con los 3 pedidos del usuario (#00035/#00036 Pendiente, #00034 En Ruta): 3 filas, encabezado Estado y pills `cl-status--pendiente`/`cl-status--en_camino` presentes. Topbar staff confirmado: 68px escritorio / 60px móvil.

### Ronda 51 (2026-11-08, QA-210..212): POS — Yape verificado OK, tarjeta sin formulario, 'Efectivo' en el dashboard

- **QA-210 (Yape en POS):** el usuario reportó que no le permitía pagar con Yape (la confirmación mostraba TARJETA). Verificado de punta a punta en MariaDB real: `finalizarVenta()` con Yape + código verificado registra el pedido con `id_metodo=2` ('Yape') y `metodo_pago='YAPE'`; sin código rechaza con error (la verificación Yape sigue vigente por QA-03). El modal Yape (`#modalYapePlinPOS`, `#inputCodigoYapePOS`, `onclick="confirmarVerificacionYape()"`) está presente y cableado en la vista renderizada. Causa probable del reporte: el cajero no completó el paso del código en el modal Yape (es obligatorio: el cajero verifica el abono en su app Yape e ingresa el código). No se tocó el flujo Yape.
- **QA-211 (tarjeta sin formulario):** el usuario pidió que la tarjeta NO pida el formulario de últimos dígitos y vaya directo a la confirmación. Eliminado `#boxVerificarTarjeta` (checkbox `Verifiqué la tarjeta en el terminal` + input `Comprobante / últimos 4`) de `Views/Cajero/caja_punto_venta.php`; eliminado el bloque `boxTarjeta` en `procesarVentaCaja()` y el bloqueo por checkbox en `confirmarCobroVenta()` (`caja_punto_venta.js`); el frontend envía `tarjeta_verificado='1'` cuando hay tarjeta (Confirmar es la verificación en el terminal) y `tarjeta_comprobante=''`; eliminado el bloqueo del servidor en `Models/modelo_punto_venta.php::finalizarVenta()` (la tarjeta ya no exige `tarjeta_verificado`). Verificado en MariaDB: venta con tarjeta SIN checkbox registra OK con `id_metodo=4` y observación `Tarjeta verificada en terminal por cajero #3` (sin `(comp. ...)`). 0 referencias restantes a `boxVerificarTarjeta`/`chkTarjetaVerificada`/`inputComprobanteTarjeta`.
- **QA-212 (dashboard 'Efectivo'):** el usuario preguntó por qué la columna MÉTODO de "Últimas Ventas del Turno" decía "Pago en efectivo al recibir" (nombre del checkout online, pago contra entrega) cuando la venta POS ya se pagó en efectivo en el mostrador. Fix en `Models/modelo_punto_venta.php::obtenerHistorialVentasCajero()`: `CASE WHEN p.id_metodo = 1 THEN 'Efectivo' ELSE COALESCE(mp.nombre, '') END AS metodo_pago` (cubre dashboard + historial, ambos usan este método; solo afecta ventas POS, `canal='POS'`). Verificado en MariaDB: id 1 → 'Efectivo', id 2 → 'Yape', id 4 → 'Tarjeta de crédito / débito'. El nombre en `metodo_pago` NO se tocó (el checkout online sigue diciendo "Pago en efectivo al recibir", QA-102).
- Verificación R51: php -l 114/114, node --check 35/35, inline 25/25, CSS balanced, `!important`=0, `?v=51` en 283 links, 0 scripts locales sin `?v=`. Pruebas en MariaDB: Yape OK (id 2), tarjeta sin checkbox OK (id 4), Yape sin código rechaza OK; datos de prueba borrados, 0 pedidos, stock restaurado.

### Ronda 50 (2026-11-08, QA-204): saltos al cambiar de vista — codigo inline de Usuarios, Banners y Proveedores a archivos JS

- **Causa:** las vistas Usuarios, Banners/Carrusel y Proveedores tenian su JS dentro de la vista (`<script>` inline). El SPA (`Scripts/admin-spa.js::collectInlineScripts`, QA-19) detecta cualquier `<script>` sin `src` con contenido y fuerza una RECARGA COMPLETA de la pagina (`window.location.href`), por eso al navegar a esas vistas la pagina parpadeaba y "saltaba". Configuracion, Kardex, Logistica, Ventas y Dashboard ya eran SPA (0 inline) y no saltaban.
- **Fix (patron QA-38, igual que delivery_admin.js):** el codigo se saco VERBATIM a `Scripts/Vistas/Admin/` y los datos de PHP ahora llegan por `data-*` de un `<div hidden>` (NO por `<script type="application/json">`, que el SPA tambien detectaria como inline). Archivos nuevos: `usuarios_admin.js` (280 lineas, IIFE; `data-csrf`), `carrusel_admin.js` (440 lineas; `data-destinos`, `data-banners`), `proveedores_admin.js` (633 lineas, IIFE; `data-proveedores`, `data-productos`, `data-historial`). En las 3 vistas el `<script>` inline se reemplazo por el config div + `<script src="...?v=50">`. Los 3 archivos estan bajo `Scripts/Vistas/` asi que entran en la lista blanca del SPA (`isWhitelistedScript`).
- **Detalles que importan:** (1) carrusel era codigo top-level (`const DESTINOS`, `let listaBanners`); se envolvio en un IIFE porque el SPA re-ejecuta el archivo al volver a la vista y re-declarar `const` daria `SyntaxError`. Las funciones `window.*` que llama el HTML siguen siendo globales. (2) proveedores registra un listener de click en `document` dentro de `init()`; se puso guarda `window.__provDocClickInit` para que solo se registre una vez por carga de pagina (el handler es idempotente, solo quita la clase 'show', pero sin guarda se duplicaria). (3) `abrirModalUsuario`/`cerrarModalDetalles`/`regresarAModalDetalles` NO estan en el inline de usuarios: viven en `Scripts/users-admin.js` (externo, ya cargado por la vista), asi que la extraccion no los toca.
- **Verificacion:** las 3 vistas renderizan con el config div y JSON valido (prueba PHP real con sesion admin simulada: usuarios data-csrf OK; carrusel data-destinos 57 items + data-banners 1 item; proveedores 3 listas OK), 0 scripts inline segun el patron del SPA en las 3 (asi que el SPA ya NO fuerza recarga), `node --check` y `php -l` OK, bloques inline totales 28→25. NO se pudo verificar en navegador en vivo: el navegador en la nube no alcanza el servidor local de esta maquina (127.0.0.1:8080) y la clave admin del BD de pruebas no es "admin" (no se adivino; no insistir). La comprobacion en vivo (navegar Usuarios→Banners→Proveedores sin salto) queda para el PC del usuario (carpeta nueva + Ctrl+F5). El codigo extraido es verbatim del que funcionaba inline y los datos son identicos (mismo JSON), asi que el riesgo es bajo.

### Ronda 49 (2026-11-08, QA-205..209): Logistica — Listo para Envio en cajero, solo repartidores, pill cian, modal Cancelar, tabla instantanea

- **QA-205 (cajero no veia 'Listo para Envio'):** el estado existia en admin (R42) pero el cajero no lo tenia en ningun lado. Tocado en 5 archivos: (1) `Controllers/controlador_punto_venta.php::actualizarEstadoLogisticaCajero` — `$permitidos` ahora incluye 'Listo para Envio'; (2) `Models/pedidoModel.php::updateEstadoPedido` — el mapa de normalizacion ahora acepta 'listo para envio'/'listo envio' → 'Listo para Envio', y la lista de estados que restauran stock al cancelar incluye 'Listo para Envio' (el stock se desconto al crear, QA-165); (3) `Scripts/logistica-cajero.js` — `states` tiene `listo_envio`, el orden de delivery es `['pendiente','en_preparacion','listo_envio','en_camino','cancelado']`, y `activeStateCode`/`clNormalizarEstado` distinguen 'Listo para Envio' de 'Listo para Recojo' (antes cualquier 'listo' caia a `listo_recojo` y el badge decia "Listo para Recojo"); (4) `Views/Cajero/partials/bandeja_logistica.php` — `clEstadoDatos` tiene la etiqueta 'Listo para Envío'; (5) `Styles/Vistas/Cajero/logistica.css` — `.cl-status--listo_envio::before` cian #0891b2. `deliveryModel::sincronizarEstadoPorPedido` ya lo mapeaba desde R42. Verificado en MariaDB: pedido 39 En Preparacion → 'Listo para Envio' en `pedido.estado` Y en `envio_delivery.estado_delivery`. Reglas de asignacion (R42) siguen intactas: solo se asigna/toma repartidor desde 'Listo para Envio'.
- **QA-206 (Asignar Repartidor mostraba Admin/Cajero):** `Models/deliveryModel.php::listarRepartidores` tenia `WHERE rol IN ('repartidor','cajero','admin')` → ahora `WHERE rol = 'repartidor' AND activo = 1`. Unico llamador: `controllersAdminERP.php::deliveryAdmin`. El backend `asignarRepartidor` ya validaba rol='repartidor' (QA-43). Verificado: trae solo "Repartidor".
- **QA-207 (pill 'Listo para Envio' rojo):** `Styles/Vistas/Admin/delivery_admin.css:443` `.status-pill.listo_para_envio::before` de #b91c1c → #0891b2 (cian, igual que 'listo' en el cajero). El rojo queda solo para Fallido/Cancelado. La fila rosa `.deliv-row-ready` (#fff7f7) NO se toco (el usuario solo mostro el punto).
- **QA-208 (modal de confirmacion con X y sin Cancelar):** `Views/Admin/delivery_admin.php` `#delivConfirmModal` — X eliminada, boton "Cancelar" anadido junto a "Sí, Confirmar" (`onclick="window.cerrarDelivConfirmacion(true)"`, mismo estilo de boton secundario que los demas modales). Es UN solo modal compartido (`abrirDelivConfirmacion`) para cambio de estado y asignacion, asi que el arreglo cubre todos los usos. El cajero NO tiene modal de confirmacion (guarda directo), no habia nada que cambiar ahi. Regla QA-82 reafirmada: modal CON Cancelar → sin X.
- **QA-209 (la tabla no se actualiza rapido):** causa real = el controlador envia el aviso por correo (`notificacionEmailModel::enviarActualizacionEstado`, SMTP Gmail) de forma SINCRONA antes de responder el JSON, asi que el fetch tarda segundos y la tabla solo se actualiza al llegar la respuesta. Fix = actualizacion OPTIMISTA en el JS: al confirmar, la tabla/fila se actualiza AL INSTANTE con el nuevo estado; el fetch sigue en segundo plano; si el servidor responde error, se revierte al estado anterior y se muestra el error. Admin: `Scripts/Vistas/Admin/delivery_admin.js::enviarEstadoAjax` (funcion `aplicarEstadoOpt`, guarda `estadoPrevio`/`notasPrevias`). Cajero: `Scripts/logistica-cajero.js::saveOrderState` (funcion `aplicarEstadoFila`, guarda `codigoPrevio`/badge previo). El correo SE SIGUE ENVIANDO (sin cambios); solo deja de bloquear lo que ve el usuario. No se toco el servidor para esto: en XAMPP no hay `fastcgi_finish_request` fiable y el aviso debe seguir llegando.

### Ronda 48 (2026-11-08, QA-203): actualizacion automatica en Logistica (admin)
- **QA-203 (auto-refresh, usuario lo pidio):** la vista Logistica y Despacho (admin) se actualiza sola cada 30 s sin recargar la pagina. Nuevo endpoint `deliveryAdminDatos()` en `Controllers/controllersAdminERP.php` (GET, solo admin, mismo filtro `?estado=` que deliveryAdmin, devuelve `{ok, envios[]}` con la misma estructura que `listarEnvios`) + ruta `delivery_admin_datos` en `index.php` (lista + switch). En `Scripts/Vistas/Admin/delivery_admin.js`: `actualizarEnviosDeliv()` hace fetch al endpoint, reemplaza `listaEnvios` y vuelve a llamar a `renderizarTabla()` + `actualizarContadoresDelivUI()`; un `setInterval` de 30 s lo dispara solo si la pestana esta visible (`document.visibilityState`), si no hay ningun modal abierto (`modalAsignar`, `modalEstado`, `modalDetalleDeliv`, `delivConfirmModal` en `display:flex`) y si la tabla sigue en la vista (`#tbodyDeliv`). Los filtros, la busqueda y la pagina del usuario se conservan (renderizarTabla los reaplica y ya ajusta paginaActual si baja el total). Si la peticion falla, se conserva lo visible y se reintenta en el siguiente ciclo. El intervalo anterior se limpia (`window.__delivAutoRefreshId`) porque el SPA vuelve a ejecutar este archivo cada vez que se entra a la vista. El filtro del servidor se captura aparte (`filtroServidorDeliv` de `data-filtro`) para no confundirlo con el filtro del cliente que cambia al pulsar las tarjetas.
- **Verificacion en MariaDB real:** el endpoint devuelve JSON valido `{ok:true, envios:[...]}` con todos los campos que usa renderizarTabla (codigo_pedido, estado_delivery, tipo_entrega_norm, minutos_espera, pedido_total, nombre_destinatario, celular_contacto, direccion_destino, id_pedido, id_envio); BD de prueba limpia (0 pedidos). **Verificacion de esta ronda:** php -l 114/114 OK, node --check 32/32 OK, 28 bloques inline OK, CSS balanceado, !important = 0. `?v=48` en 280 enlaces. ZIP v48: 293 archivos.

### Ronda 47 (2026-11-08, QA-197 resto REAL): el SPA cargaba CSS viejo en cache
- **QA-197 (resto, causa real):** la linea roja de Logistica NO era el CSS de la vista (delivery_admin.css ya no tiene la barra desde R43, verificado por grep) NI un problema de ?v= en el <link> de la vista. La causa era `Scripts/admin-spa.js::ensureModuleStyles()`: inyectaba los CSS de cada vista con una version FIJA `?v=20261021-1` que nunca cambia entre rondas. El navegador cacheo `delivery_admin.css?v=20261021-1` cuando aun tenia la barra (antes de R43) y la seguia sirviendo en cada navegacion por el SPA. Por eso al recargar la pagina (carga completa) la linea desaparecia — el PHP carga `delivery_admin.css?v=NN` fresco — pero al cambiar de vista y regresar (SPA) volvia a aparecer. **Leccion: un CSS puede estar bien en el archivo y mal en el navegador si el SPA lo inyecta con una version fija; cuando un arreglo visual "no se aplica" en una vista del SPA, revisar primero la version que inyecta ensureModuleStyles.**
- **Fix:** `ensureModuleStyles()` ahora lee la version de la propia etiqueta `<script src="Scripts/admin-spa.js?v=NN">` de la pagina (`document.querySelector('script[src*="admin-spa.js"]')`, split en `?v=`) y la usa para los CSS que inyecta (`stylesheet + '?v=' + versionCss`, fallback '47'). Asi la version del SPA siempre es la de la ronda actual y el navegador descarga el CSS fresco. No hace falta tocarlo en cada ronda (la version se lee sola). Verificado con una simulacion: con el script en ?v=47, el SPA inyecta `delivery_admin.css?v=47`.
- **OJO (otros fijos en admin-spa.js):** `scanner-camara.js?v=20261019-2` y `pagination.js?v=20261019` tambien tienen version fija. No causan problema hoy (esos archivos no han cambiado), pero si algun dia se toca uno de ellos, su version fija tambien servira el JS viejo en el SPA — hay que cambiarla a mano en ese momento.
- **Verificacion de esta ronda:** php -l 114/114 OK, node --check 32/32 OK (admin-spa.js incluido), 28 bloques inline OK, CSS balanceado, !important = 0. `?v=47` en 280 enlaces, 0 sin version. ZIP v47: 293 archivos.

### Ronda 46 (2026-11-08, QA-202): cache del servidor en archivos
- **QA-202 (cache del servidor):** el usuario eligio el cache del servidor (el que usa la mayoria). Nuevo `Core/Cache.php`: cache en archivos en `cache/` (se crea sola, con `.htaccess` que niega el acceso web). Claves con prefijo (`dash:`, `cat:`, `cfg:`) y subcarpeta por prefijo. Metodos: `get` / `set` (TTL por defecto 300 s, 3600 s para config) / `delete` / `clear(prefijo)` / `clearAll` + helpers `invalidarPedido()` (borra dash + catalogo), `invalidarProducto()` (catalogo), `invalidarJerarquia()` (momentos/grupos/categorias), `invalidarConfig()` (tienda/operativa/distritos). Escritura atomica (temporal + rename). Si la carpeta no se puede escribir, la cache se desactiva sola y la tienda sigue funcionando (sin cachear). `cache/` esta en `.gitignore` y fuera del ZIP.
- **Que se cachea (lecturas):** `reportesModel::obtenerMetricasFinancieras` (`dash:metricas`, 7 agregaciones) y `obtenerReporteVentas` (`dash:reporte_{desde}_{hasta}_{canal}`); `productModel::getProductofull` (`cat:productos_full`) y `getProduct` (`cat:productos_todos`); `checkoutModel::getDistritosDelivery` (`cfg:distritos`); `configuracionModel::obtenerTienda` (`cfg:tienda`) y `obtenerOperativa` (`cfg:operativa`); `momentConModel::getMomento` (`cfg:momentos`), `grupoMomentModel::getGrupo` (`cfg:grupos`), `categoryModel::getCategoria` (`cfg:categorias`). Solo datos COMPARTIDOS (iguales para todos los usuarios); nunca carrito, pedidos de un usuario ni sesion.
- **Invalidacion (escrituras):** en los MODELOS (punto unico), despues del commit y solo si la escritura tuvo exito. Pedido: `pedidoModel::crearPedido`, `updateEstadoPedido`, `cancelarPedidoPasarela`; `verificacionPagoModel::aprobarPago`, `rechazarPago`, `aprobarPagoSimulador` (rechazarPagoSimulador delega en rechazarPago); `modelo_punto_venta::finalizarVenta` -> `invalidarPedido()`. Producto/stock: `productModel::createProduct`, `updateProducto`, `deleteProduct`, `toggleStatus`; `inventoryModel::reponerStock` -> `invalidarProducto()`. Jerarquia: `categoryModel::createCategory`, `updateCategory`, `toggleStatus`; `grupoMomentModel::toggleStatus` -> `invalidarJerarquia()` (momentos no tienen escritura en la app). Config: `configuracionModel::guardarTienda`, `guardarOperativa` -> `invalidarConfig()`. Caja: `cajaModel::registrarMovimiento` -> borra `dash:metricas` (egresos). Distritos no tienen CRUD en la app (estan sembrados); los cubre el TTL de 3600 s. Regla: invalidar de mas es seguro (la siguiente lectura re-consulta); no invalidar es lo peligroso. El TTL es la red de seguridad.
- **Verificacion en MariaDB real (BD v3, 0 pedidos, 34 productos):** 29/29 pruebas. Cache basica (set/get/delete/TTL); dashboard: 1a llamada crea el archivo, 2a no re-escribe (mtime igual, cache hit), valores correctos; reporte ventas crea su archivo; `invalidarPedido` borra dash y se vuelve a cachear; catalogo: 34 productos, cache hit, `invalidarProducto` lo borra; distritos 5, config tienda/operativa, momentos 5, grupos, categorias (6 archivos cfg); `invalidarJerarquia` e `invalidarConfig` borran lo suyo. E2E: crear producto -> invalida catalogo y el fresco trae 35 (incluye el nuevo); toggle -> invalida y el fresco trae 34; update precio 9.99 -> 19.99 en el fresco; cambio de estado de pedido a Cancelado -> invalida dashboard y las metricas frescas pasan de 1 pedido/S/ 25.00 a 0/S/ 0.00. Nota: `deleteProduct` rechaza borrar un producto con historial (kardex/inventario) por diseno; por eso la prueba E2E de borrado no aplica (se limpio el producto de prueba por SQL). BD de prueba limpia al final (0 pedidos, 34 productos).
- **Verificacion de esta ronda:** php -l 114/114 OK (113 + Cache.php), node --check 32/32 OK, 28 bloques inline OK, CSS balanceado, !important = 0. `?v=46` en 280 enlaces, 0 sin version. ZIP v46: 293 archivos.
- **Uso:** si alguna vez un dato se ve viejo, borrar la carpeta `cache/` (se vuelve a crear sola) o esperar al TTL (5 min dashboard/catalogo, 1 h config).

### Ronda 45 (2026-11-08, QA-201, QA-197 resto y QA-200 resto): drawer del cliente como staff/admin, linea roja y salto al cargar
- **QA-201 (drawer del cliente como staff/admin):** el encabezado movil del drawer del cliente ahora dice "La Caserita" (antes el nombre del usuario o el panel, p. ej. "cliente"). El perfil va en el pie, como en admin/cajero/repartidor: avatar con la inicial + nombre (enlaza a su perfil: mi_perfil_admin / mi_perfil_staff / mi_cuenta) + "Salir" (POST a logout). Sin rol: al cliente no se le recalca que es cliente (no se muestra "Cliente"). Se elimino el boton grande "Cerrar Sesion" y el enlace "Mi Perfil (Rol)" del pie (su funcion la hace el nombre). El boton de invitado "Iniciar Sesion / Registrarse" queda como esta. Archivos: `Views/Home/partials/mobile_sidebar.php` (nueva variable `$rutaPerfilDrawer`) + reglas `.sidebar-footer-user` en `Styles/styles-home.css`.
- **QA-197 resto (linea roja en Logistica):** el codigo ya no tenia la barra roja (se quito en R43: no queda ningun `box-shadow: inset` ni `border-left` rojo en delivery_admin.css ni logistica.css, verificado por grep en todo Styles/). Lo que veia el usuario era CSS en cache: `delivery_admin.css` se cargaba con `?v=<?= filemtime(...) ?>` (la fecha no cambiaba entre rondas y el navegador servia la version vieja). Ahora se carga con `?v=45` fijo, igual que todos los demas assets, asi el cambio de version fuerza la descarga nueva. Leccion: no mezclar filemtime con ?v=NN; usar ?v=NN en todos lados para que el bump de ronda invalide la cache.
- **QA-200 resto (salto al cargar la pagina):** `Scripts/sidebar-collapse.js` esperaba a `DOMContentLoaded` para aplicar la clase plegado, asi que la pagina se pintaba desplegada y luego el menu saltaba a plegado en cada carga (se veia el salto, sobre todo en repartidor que carga la pagina completa). Ahora se aplica en el acto (sincrono) porque el script va al final del sidebar y `<body>` y el boton ya existen; solo si no hay `<body>` se espera al DOMContentLoaded. La transicion 0.25s se mantiene (solo anima al pulsar el boton, no al cargar).
- **Verificacion de esta ronda:** php -l 113/113 OK, node --check 32/32 OK, 28 bloques inline OK, CSS balanceado, !important = 0. `?v=45` en 280 enlaces, 0 sin version. ZIP v45: 292 archivos.
- **Pendiente (QA-202, a preguntar al usuario):** cache para no consultar tanto la BD al navegar (el usuario pidio que, si la BD detecta un cambio o se descuenta stock, se mande la actualizacion a la cache). Alcance sin definir: no se implemento en esta ronda.

### Ronda 44 (2026-11-08, QA-198 a QA-200): hover igual que activo, logo en los encabezados moviles y arreglo del plegado
- **QA-198 (hover igual que activo):** el hover del menu ahora hace lo mismo que el activo: solo texto verde, sin caja/fondo; la linea naranja vertical indica el item. Antes el hover tenia fondo (verde claro #f0fdf4 en personal, gris #f8fafc en admin). Se cambio el `:hover` (fondo transparente + verde + negrita) y el `::before` naranja ahora es compartido (`.sidebar-link.active::before, .sidebar-link:hover::before`). En admin movil tambien (bloque QA-193). Regla: hover y activo se ven igual.
- **QA-199 (logo en los encabezados moviles):** el encabezado movil ahora lleva el logo de La Caserita (`Images/logo.png`, casita blanca, 36px, clase `.sidebar-mobile-brand-img`) en vez del icono de usuario, en admin, cajero, repartidor Y cliente (drawer `mobile_sidebar.php`). El texto no cambia (admin/personal: "La Caserita"; cliente: el nombre del usuario). El boton de invitado "Iniciar Sesion / Registrarse" queda como esta (es una accion, no un encabezado de marca). En admin se re-agrego la regla `.sidebar-mobile-brand-img` en el bloque movil; en personal ya existia; en cliente se agrego `.sidebar-user-link img.sidebar-brand-img` en `styles-home.css`.
- **QA-200 (plegado sin hueco ni salto):** al plegar, el contenido y la barra superior ahora se mueven juntos a 72px, sin dejar hueco y sin saltar. Causas: (1) en personal la barra superior es `position: fixed` con `left: 270px` fijo: ahora `body:not(.pos-body).sidebar-collapsed .staff-topbar { left: 72px; }`. (2) en admin `.admin-main` tenia `max-width: calc(100vw - 270px)` fijo: ahora en colapso es `calc(100vw - 72px)`. (3) el plegado se anima (transicion 0.25s en ancho/margen/izquierda/ancho-maximo) y los sidebars llevan `overflow-x: hidden` para que el texto no se salga al animar. Leccion: al plegar hay que mover TODOS los elementos atados al ancho del sidebar (contenido, barra superior fija, ancho maximo), no solo el sidebar y el margen.
- **Verificacion de esta ronda:** php -l 113/113 OK, node --check 32/32 OK, 28 bloques inline OK, CSS balanceado, !important = 0. `?v=44` en 279 enlaces, 0 sin version (los 26 sin ?v= son CDN externos: jQuery, html2pdf, qrcode). ZIP v44: 292 archivos.

### Ronda 43 (2026-11-08, QA-191 a QA-197): camion solido, "La Caserita" en el encabezado movil, colores claros en admin movil, menu plegable, SVGs y limpieza
- **QA-191 (camion solido en Logistica):** el icono de Logistica y Despacho (admin y cajero) y de Asignados (repartidor) es el camion solido de Font Awesome (viewBox 0 0 640 512, el mismo de la accion rapida del repartidor), con clase `icon-fill` (fill currentColor, stroke none). Antes era el camion de trazo fino. Regla: la misma opcion lleva el mismo SVG en admin y cajero; los SVG rellenos usan `icon-fill` (hay regla en `styles-users-admin.css` y en `staff_sidebar.css`).
- **QA-192 (encabezado movil "La Caserita"):** el encabezado movil del sidebar dice "La Caserita" en admin, cajero y repartidor (antes: el nombre de quien inicio sesion / "Panel ERP (Admin)"). El pie (avatar + nombre + rol + "Salir") NO cambia.
- **QA-193 (colores del admin movil = tema claro):** el sidebar movil del admin era oscuro (fondo #0f172a, cabecera #090d16, texto blanco, activo teal) y el de escritorio es claro. Se corrigio con UN solo bloque de anulacion al final de `styles-users-admin.css` (dentro de `@media (max-width: 768px)`, con prefijo `html body`, posterior a las reglas viejas): fondo blanco, titulos verdes #15803d, texto #475569, activo verde #166534 con linea naranja, cabecera verde #15803d, pie nombre #0f172a / rol #64748b. Leccion: cuando el movil y el escritorio divergen por reglas viejas dispersas, anadir un bloque de anulacion al final es mas seguro que editar cada regla.
- **QA-194 (menu plegable):** en escritorio el sidebar se pliega a solo iconos (72px) o se despliega con texto (270px) con el boton "Contraer menú" (`.sidebar-collapse-btn`, entre el nav y el pie). Estado en localStorage (`lacaserita_sidebar_collapsed`), se mantiene entre vistas y paneles. Solo escritorio (admin >=769px, personal >=851px); en movil es cajon y en el POS (`body.pos-body`) no aplica ni se muestra el boton (el POS ya se abre/cierra con la hamburguesa). JS: `Scripts/sidebar-collapse.js` (con guarda `window.__lcSidebarCollapseInit` para no inicializar dos veces si el partial se carga dos veces). Al plegar: se ocultan textos (`font-size: 0` en el enlace, insignias con `display: none`), titulos, marca y nombre/rol del pie (quedan avatar y "Salir" como icono, pie en columna).
- **QA-195 (Supervision de caja):** "Supervision de caja" (admin) usa el monitor de "Caja POS" del cajero.
- **QA-196 (activo sin caja):** el item activo del menu es SOLO texto verde, sin fondo/caja; la linea naranja vertical es la que indica el activo. En personal se quito el fondo #dcfce7 (ahora transparente); en admin ya era transparente. No quitar la linea naranja: es el indicador.
- **QA-197 (sin linea roja en Logistica):** se quito la barra roja vertical (`box-shadow: inset 3px 0`) de las filas de Logistica en admin (`.deliv-row-ready`, `.deliv-row-alert`) y cajero (`.cl-order-row.is-alert td:first-child`). El fondo rosa se mantiene.
- **Limpieza (R43):** se eliminaron 10 parches de un solo uso en `database/` ya aplicados (`import_db.php`, `patch_tables.php`, `update_qr_paths.php`, `update_distritos_chiclayo.php`, `migracion_pedido_pago.php`, `migracion_observacion_cierre.php`, `migracion_distritos_chiclayo.sql`, `migracion_normalizacion_segura.sql`, `migracion_pedido_pago.sql`, `migracion_venta.sql`). Se CONSERVAN: `schema.sql`, `diagnostico_integridad.sql`, `SEED_ADMIN_POR_CLI.md`, las migraciones R25/R42 y la BD corregida. No hay referencias en codigo vivo a los eliminados.
- **Verificacion de esta ronda:** php -l 113/113 OK, node --check 32/32 OK, 28 bloques inline OK, CSS balanceado, !important = 0. `?v=43` en 278 enlaces, 0 sin version. ZIP v43: 292 archivos.
- **Leccion de esta ronda:** una ronda puede quedar partida entre turnos (parte del trabajo ya estaba en los archivos y en el INFORME sin estar en AGENTS.md ni en el ZIP). Antes de rehacer algo, comprobar que ya existe (codigo, INFORME, `?v=`, VERSION.txt) para no duplicar reglas ni borrar archivos que otra parte de la misma ronda decidio conservar.

### Ronda 42 (2026-11-08, QA-186 a QA-190): estado "Listo para envio", rojo en Logistica, SVGs iguales, menu hamburguesa estilo cliente y linea naranja en activo
- **QA-186 (estado "Listo para envio"):** nuevo estado de delivery: Pendiente -> En Preparacion -> **Listo para envio** -> En Ruta -> Entregado. Es el estado en que el pedido ya esta preparado y listo para que el repartidor lo reciba. Cambios: (1) `envio_delivery.estado_delivery` es ENUM: se agrego 'Listo para Envio' (`database/MIGRACION_R42.sql` para la BD viva, despues de respaldo; tambien en la BD corregida del ZIP y en `la-caserita-corregida-db.sql`); `pedido.estado` es varchar y lo acepta sin cambio. (2) `deliveryModel::listarEnvios(soloDisponibles)` y `tomarEnvioDisponible` ahora filtran `estado_delivery = 'Listo para Envio'` (antes 'Pendiente'): el repartidor solo ve y solo puede tomar pedidos listos. (3) `asignarRepartidor` (admin) solo cuando el pedido esta 'Listo para Envio': el controlador lee `obtenerEstadoEnvio()` (nuevo metodo) y rechaza con 422 si no esta listo; el modelo sigue asignando igual. (4) `actualizarEstadoDelivery` (controlador) acepta 'Listo para Envio' en delivery; `sincronizarEstadoPorPedido` lo refleja igual; `pedido.estado` queda 'Listo para Envio' (sin mapeo especial; 'En Ruta' sigue -> 'En Camino'). (5) Modal "Cambiar estado": opcion 'Listo para Envio' en delivery. (6) Filtro y orden (`rangoEstadoDeliv`: Listo=3, En Ruta=4), tarjeta "LISTOS PARA ENVIO" con contador (PHP + JS `actualizarContadoresDelivUI`). (7) Textos: `notificacionEmailModel` (normalizar, `obtenerTextoEstado`, visible) y `detalle_pedido.php` (`textoEstadoD`) ya conocen el estado. Verificado en MariaDB real (12/12): no listo no se ve ni se toma; listo se ve, se toma, se asigna; En Ruta OK (pedido 'En Camino'); limpieza 0 pedidos.
- **QA-187 (rojo en Logistica para pedidos listos):** la fila con estado 'Listo para Envio' lleva el mismo diseno rojo que la fila demorada (`.deliv-row-ready`: fondo #fff7f7 + barra roja #ef4444) y el punto del estado es rojo (#b91c1c, `.status-pill.listo_para_envio`). Igual que el poco stock en Productos.
- **QA-188 (SVGs iguales en admin y cajero):** el staff usaba otros iconos que el admin para la misma opcion. Ahora: Productos usa el paquete del admin (antes una camara) y Logistica y Despacho usa el camion del admin (antes otro camion) en cajero; "Asignados" del repartidor tambien usa el camion del admin. La regla es: la misma opcion lleva el mismo SVG en admin y cajero.
- **QA-189 (menu hamburguesa estilo cliente en repartidor y cajero):** el header movil del sidebar del personal ahora es verde (#15803d) con icono de usuario + nombre del personal y la X (igual que el drawer del cliente). El fondo del sidebar (avatar + nombre + rol + "Salir") NO se cambio: queda como en la imagen 152 en admin, cajero y repartidor.
- **QA-190 (linea naranja en activo):** el item activo del menu ahora lleva una linea naranja vertical (3x20px, #ea580c, `::before`) a la izquierda, igual que el "Inicio" del menu cliente. En admin (`.admin-sidebar .sidebar-link.active`) y en personal (`.staff-sidebar .sidebar-link.active`, cajero y repartidor); los enlaces llevan `position: relative` para anclarla.
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 28 bloques inline OK, CSS 54 OK, !important = 0, MariaDB 12/12 OK. `?v=42` en 277 enlaces.
### Ronda 41 (2026-11-08, QA-184 y QA-185): "Cambiar estado" seguia sin funcionar por cache del JS y "Stock bajo" en el catalogo del cajero
- **QA-184 (la causa real de que "Cambiar estado" siguiera sin funcionar):** el arreglo de la R39 (QA-183) estaba bien en el codigo, pero `Views/Admin/delivery_admin.php` cargaba `Scripts/Vistas/Admin/delivery_admin.js` SIN `?v=`, asi que el navegador seguia sirviendo el JS viejo en cache (con el listener roto `[data-deliv-estado]`). El bump `?v=NN` de cada ronda solo actualiza los enlaces que YA tienen `?v=`. Ahora TODOS los `<script src>` locales de Views/ e index.php llevan `?v=41` (37 archivos tocados; 0 scripts locales sin version) y el bump normal `?v=40` -> `?v=41` cubre el resto (277 enlaces). Leccion: al tocar un JS, verificar que su `<script src>` lleve `?v=`; si no lo lleva, agregarlo en la misma ronda.
- **QA-185 ("Stock bajo" en el catalogo del cajero, mismo diseno que Productos):** en el catalogo del cajero la fila ya era rosa y el numero rojo, pero no tenia la linea de texto. Ahora, cuando el estado no es 'ok', bajo el nombre del producto sale "Stock bajo: X und." en rojo y negrita (`.catalog-stock-low`), igual que la linea `.inv-stock-mobile` de Productos en movil.
- **Repartidor en "En Preparacion" (respuesta al usuario):** SI se puede asignar repartidor una vez que el pedido ya esta preparado. El boton "Asignar repartidor" sale para todos los pedidos de delivery sin importar el estado; el backend (`deliveryModel::asignarRepartidor`) no restringe por estado y conserva el estado actual (solo lo pone en 'Pendiente' si estaba vacio o 'Asignado'). El flujo es: asignar repartidor -> "Cambiar estado" -> "En Ruta" (que si exige repartidor asignado).
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 28 bloques inline OK, CSS 54 OK, !important = 0. `?v=41` en 277 enlaces.
### Ronda 40 (2026-11-08, QA-178): el boton del modal de sesion expirada dice "Confirmar"
- **QA-178 (refinamiento):** el boton del modal de sesion expirada decia "Iniciar sesion"; ahora dice "Confirmar". Al confirmar redirige al login (`index.php?action=login`), igual que antes. Solo cambia el texto del boton en `Scripts/admin-spa.js::showSessionExpiredModal()`.
- **Verificacion de esta ronda:** node --check OK en admin-spa.js, php -l OK en index.php. `?v=40` en 240 enlaces.
### Ronda 39 (2026-11-08, QA-178 a QA-183): modal de sesion expirada, recojo sin delivery, encabezados de tablas, rojo de poco stock en movil y cajero, Guardar abajo y Cambiar estado
- **QA-178 (modal de sesion expirada):** al acabarse la sesion (inactividad 30 min, QA-14) el SPA mostraba un toast y redirigia solo a los 2 s. Ahora muestra un modal "Tu sesion expiro / Por inactividad, tu sesion termino. Vuelve a iniciar sesion para continuar." con un solo boton "Iniciar sesion" que lleva al login. Sin X y sin redireccion automatica (igual que el modal de error del checkout, QA-110). Se crea una sola vez aunque lleguen varios 401. Solo cubre admin y cajero POS (usan admin-spa.js); el repartidor hace carga completa y el servidor ya lo redirige al login con el mensaje.
- **QA-179 (recojo en tienda sin delivery en el checkout):** con recojo, el panel de efectivo decia "Pagas contra entrega al recibir tu pedido" y "El repartidor llevara el cambio... en tu puerta". Ahora los textos cambian segun el tipo de entrega (`actualizarTextosEfectivo()` en checkout.js, se llama al cambiar de opcion y al cargar): recojo = "Pagas en tienda al recoger tu pedido" y "Pagas en efectivo en la tienda al recoger tu pedido." (sin el icono del repartidor). Delivery queda igual. La seccion de direccion ya se ocultaba con recojo; el horario ya decia "recibir o recoger".
- **QA-180 (encabezados de tablas):** en Logistica los encabezados se chocaban (DESTINATARIO / CELULAR con DIRECCION DE ENTREGA, TOTAL A COBRAR con REPARTIDOR ASIGNADO) porque el contenedor tenia `overflow: visible` y la tabla se desbordaba. Ahora `.deliv-table-scroll` tiene `overflow-x: auto`, la tabla `min-width: 920px`, los `th` `line-height: 1.35` (salto a dos lineas limpio) y `.deliv-table .status-pill` vuelve a `white-space: nowrap` (antes `normal`: "Pendiente" se partia en "Pendiente" + "te").
- **QA-181 (rojo de poco stock en movil y cajero):** (a) catalogo del cajero: `.catalog-row.is-low` era transparente; ahora la fila es `#fff5f5` (hover `#fee2e2`) igual que el inventario del admin (el numero ya era rojo). (b) POS: el distintivo solo tenia "disponibles" (verde) o "Agotado" (rojo); ahora con `stock <= stock_minimo` (el minimo ya viene en los datos) muestra "Stock bajo: X" en rojo. `.pos-stock-badge.low-stock` paso de ambar a rojo (`#fee2e2`/`#b91c1c`) en `caja_punto_venta.css` y se agrego la misma regla en `styles-pos.css` (no la tenia). (c) movil (inventario): la columna de stock se oculta en movil, asi que se agrego una linea `.inv-stock-mobile` ("Stock bajo: X und.", roja) dentro de la celda del producto, visible solo en movil.
- **QA-182 (Guardar abajo en Configuracion):** el boton "Guardar cambios" estaba arriba en el encabezado; ahora va al final del formulario (despues del fieldset, en `.cfg-form-actions`, a la derecha). Mismo `id="cfgSaveBtn"` para que el JS que lo muestra/oculta en modo edicion siga funcionando; al estar dentro del form ya no lleva `form="cfgForm"`.
- **QA-183 (Cambiar estado no mostraba su modal, Logistica):** el listener delegado buscaba `[data-deliv-estado]`, un atributo que el boton NO tiene (tiene `data-deliv-envio`): el clic no hacia nada y el modal `#modalEstado` nunca se abria. Ahora el boton lleva tambien `data-deliv-pedido` y el listener busca por ahi (el id_pedido es unico; el id_envio es 0 en todos los recojos y no sirve para distinguirlos). El modal y el backend ya manejaban recojo (titulo y opciones propias, estados permitidos segun id_envio).
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 28 bloques inline OK, CSS 54 OK, !important = 0. `?v=39` en 240 enlaces. Nota: el verificador marco un `<!-- -->` en checkout.php que era solo texto dentro de un comentario JS `//` (falso positivo, se reformulo igual) y dos en home_usuario.php/carrusel_admin.php que estan dentro de template literals JS (HTML que se genera, no rompen nada, se dejan).
### Ronda 38 (2026-11-08, QA-177): al cambiar de vista el contenido se solapaba
- **QA-177 (SPA solapado al cambiar de vista, admin y cajero POS):** al cambiar de una vista a otra (Reportes -> Ventas -> Reportes -> Supervision de caja...) el contenido se veia roto/solapado: la vista anterior sin estilos encima de la nueva. Causa: `Scripts/admin-spa.js::loadModule()` llamaba a `ensureModuleStyles()` al INICIO, y esa funcion quita la hoja de estilos de la vista anterior de inmediato, mientras su contenido seguia visible (el fade-out `admin-main-transition` es de 0.12s y el AJAX en localhost es rapido). La vista vieja quedaba sin estilos y se veia rota/solapada con la nueva. Arreglo: (1) el cambio de estilos ahora se hace en `.done()`, DESPUES de `$container.empty().append()` (contenido viejo ya fuera del DOM, nuevo todavia invisible) y antes de mostrar la vista; (2) cada navegacion lleva un numero de secuencia (`SPA._navSeq`): si el usuario hace clic rapido, las respuestas AJAX viejas se descartan y no pisan la vista nueva; el `.fail()` tambien respeta la secuencia. (3) `admin-spa.js` se cargaba SIN `?v=` en las 16 vistas que lo usan, asi que el navegador podia servir el archivo viejo en cache: ahora lleva `?v=38` en las 16.
- **Repartidor:** su panel (`Views/Repartidor/panel.php`) NO usa el SPA: las pestanas son `?tab=assigned/available/history` resueltas en el servidor (PHP `if/elseif`, una sola pestana por peticion, carga completa de pagina). No tiene el solapado ni necesita cambio.
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 28 bloques inline OK, CSS 54 OK, !important = 0. `?v=38` en 240 enlaces (224 + 16 de admin-spa.js).
### Ronda 37 (2026-11-08, QA-176): el dashboard del admin ya no da HTTP 500
- **QA-176 (dashboard_ganancias 500):** al entrar como admin salia "Esta pagina no funciona / HTTP ERROR 500". Causa: `Models/reportesModel.php::obtenerMetricasFinancieras()` (consulta 5, Ventas por Metodo de Pago) usaba la columna `pedido.metodo_pago` (texto), que se elimino en la RONDA 25 (QA-142, ahora es `id_metodo` FK a `metodo_pago`). En la BD corregida esa columna no existe y la consulta fallaba con "ERROR 1054 Unknown column 'metodo_pago'" (reproducido en MariaDB). Arreglo: el nombre del metodo ahora se lee de la tabla `metodo_pago` con LEFT JOIN sobre `id_metodo`; si `id_metodo` es NULL, cae a 'Efectivo' (dashboard) o 'Sin metodo' (reporte). La misma columna se usaba en `obtenerReporteVentas()` (porMetodo) y se arreglo igual. Verificado en MariaDB real con 3 pedidos de prueba (tarjeta S/ 25, efectivo S/ 15, sin metodo S/ 8): ambas consultas devuelven los totales correctos; los pedidos de prueba se borraron y la BD quedo en 0 pedidos. No quedan referencias en codigo a la columna eliminada (solo un comentario que la menciona).
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 28 bloques inline OK, CSS 54 OK, !important = 0. `?v=37` en 224 enlaces. Nota: MariaDB 10.11.14 se reinstalo en la VM (se habia perdido al reemplazarse la maquina) y se reimporto la BD v3 para probar.
- **Verificacion por roles (QA-176, a pedido del usuario "de una vez para cajero, repartidor, admin y todas las vistas"): se probaron 32 metodos de lectura contra la BD v3 real en MariaDB (admin: dashboard metricas/valorizacion, reporte ventas, listar pedidos, bandeja, verificacion pagos, kardex, productos, stock bajo; cajero: catalogo POS, buscar producto, historial ventas, sesion activa/empleado, historial sesiones, movimientos/resumen caja; repartidor: listar envios, repartidores, envios disponibles; inventario, categorias, proveedores). Resultado: 32/32 OK, 0 fallos. Ademas se revisaron TODAS las columnas eliminadas en R25 (pedido.metodo_pago, fecha_pedido, direccion.distrito/departamento/provincia/telefono_contacto, producto.nombre/id_grupo/imagen_url, categoria.id_momento, reposicion.proveedor, pedido_pago.metodo, metodo_pago.codigo_qr, pago_verificacion.captura_voucher) en Models/Controllers/Views: no queda ninguna referencia SQL a ellas (solo comentarios, alias `mp.nombre AS metodo_pago`, el nombre de campo de formulario `imagen_url` y el fallback JS `p.nombre || p.titulo`, ninguno da 500). La unica consulta rota era la del dashboard (QA-176, ya arreglada en esta ronda). No hizo falta mas codigo: el ZIP v37 ya trae el arreglo para los tres roles.

### Ronda 36 (2026-11-08, QA-175): los pedidos de tarjeta rechazados/cancelados ya no quedan Pendiente
- **QA-175 (pedidos que se "aprobaban" con cualquier estado):** cuando el pago con tarjeta se cancelaba o se rechazaba SIN payment_id (el usuario cerraba el checkout o la tarjeta se rechazaba antes de crear el pago), el pedido quedaba Pendiente como si fuera una compra valida. Causa: en `mercadopagoRetorno` solo se cancelaba el pedido si `pasarela_status` era 'pending', pero un pedido recien creado tiene `pasarela_status` NULL, asi que nunca se cancelaba. Arreglo: ahora se cancela si es un pedido de pasarela (tiene `pasarela_preference_id`), sigue Pendiente y el pago nunca se aprobo (`pasarela_status` distinto de 'approved'). Un pedido ya aprobado por MercadoPago NO se cancela, y un pedido de Yape/efectivo tampoco se toca. Verificado con 5 casos (tarjeta nuevo NULL -> cancela; ya aprobado -> no cancela; Yape/efectivo -> no cancela; pago pending -> cancela; ya cancelado -> no cancela).
- **HTTPS en local (lo pidio el usuario):** el codigo ya detecta HTTPS solo (`MercadoPagoService::getBaseUrl()` usa `$_SERVER['HTTPS']`), asi que al entrar por `https://localhost/...` las URLs de retorno y webhook salen con HTTPS y la tokenizacion local funciona. Para activar HTTPS en XAMPP: en el Panel de XAMPP detener Apache, abrir `C:\xampp\apache\conf\httpd.conf` y quitar el `#` de `LoadModule ssl_module modules/mod_ssl.so` y de `Include conf/extra/httpd-ssl.conf` (en XAMPP reciente ya vienen sin `#`), iniciar Apache y entrar a `https://localhost/...`; el navegador avisa por el certificado autofirmado (es normal en local) y se acepta con "Avanzado > Continuar". El webhook de MercadoPago NO llega a localhost (no es publico), asi que la confirmacion/cancelacion depende del retorno del navegador.
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 28 bloques inline OK, CSS 54 OK, !important = 0. `?v=36` en 224 enlaces.

### Ronda 35 (2026-11-08, QA-173–QA-174): la tarjeta funciona en localhost (HTTP) y el detalle tambien dice por que esta pendiente
- **QA-173 (tarjeta, el error era el HTTPS):** la tarjeta de pruebas 4009 1753 3280 6176 (APRO) seguia fallando y el modal ahora SI mostro el motivo real: "MercadoPago.js - Your payment cannot be processed because the website contains credit card data and is not using a secure connection. SSL certificate is required to operate." MercadoPago.js EXIGE HTTPS para tokenizar los datos de la tarjeta y el localhost es HTTP, asi que el SDK rechaza el createCardToken. Arreglo: si la pagina es HTTP, se omite la tokenizacion local y el pago se hace en la pagina SEGURA de MercadoPago (Checkout Pro, que es HTTPS), donde la tarjeta se valida y se cobra con cualquier estado (APRO, OTHE, etc.). La tarjeta NUNCA se envia al servidor propio (los campos no tienen name) y en produccion (HTTPS) la tokenizacion local sigue funcionando igual que antes. En `tokenizarTarjeta` se salta el createCardToken si `window.location.protocol !== 'https:'` (despues de la validacion local de formato: Luhn, vencimiento, CVV, nombre) y en `tokenizarTarjetaYEnviar` ya no se exigen los campos del token cuando no hay token.
- **QA-174 (detalle del pedido):** el usuario pidio que en el DETALLE del pedido tambien se diga POR QUE esta pendiente, igual que el ticket. Ahora, cuando el estado es Pendiente, debajo de la fecha aparece: "Tu compra ya está registrada. La tienda aún no prepara tu pedido." (`Views/Cuenta/detalle_pedido.php`).
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 28 bloques inline OK, CSS 54 OK, !important = 0. `?v=35` en 224 enlaces. Nota: el PHP de la VM se habia perdido al reemplazarse la maquina; se reinstalo php-cli 8.3.6 con apt y se regeneraron /tmp/php_files.txt y /tmp/js_files.txt.

### Ronda 34 (2026-11-08, QA-171–QA-172): ticket dice que la compra ya esta registrada y la tarjeta ahora envia el DNI
- **QA-171 (ticket, el usuario lo afino):** el ticket seguia diciendo "Pendiente" y el usuario primero pidio que dijera "Registrado", pero luego lo afino: MEJOR que quede "Pendiente" pero que el mensaje diga que la tienda aun no prepara el pedido Y que la compra ya esta registrada. El ticket ahora muestra el distintivo "Pendiente" (sin cambiar) y el mensaje "Tu compra ya está registrada. La tienda aún no prepara tu pedido." Solo cambio el mensaje del ticket (`Views/Pedido/pedido_confirmado.php`); el estado en la base sigue siendo 'Pendiente' (la tienda lo acepta despues) y el detalle/historial del cliente siguen diciendo "Pendiente".
- **QA-172 (tarjeta, la tokenizacion fallaba):** la tarjeta de pruebas 4009 1753 3280 6176 (APRO, 11/30) no se validaba y el modal solo decia el mensaje generico. Causa: MercadoPago valida los estados de la tarjeta (APRO, OTHE, CONT, etc.) segun el titular y EXIGE el documento de identidad al tokenizar en Peru; el `createCardToken` no enviaba ningun documento. Arreglo: el controlador del checkout ahora lee el DNI y el tipo de documento del cliente (`usuario.dni`, `usuario.tipo_documento`) y los pasa a la vista como `window.MP_DOC_TYPE` / `window.MP_DOC_NUMBER`; si el cliente no tiene DNI registrado, se usa el documento de prueba de MercadoPago (123456789, el que usa la tarjeta APRO en sandbox). `tokenizarTarjeta` ahora envia `identificationType` e `identificationNumber` en `createCardToken`. Ademas, si el SDK devuelve un error sin `cause` ni `message`, el modal ahora muestra el error como texto/JSON para poder diagnosticarlo (antes quedaba vacio y solo salia el mensaje generico).
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 28 bloques inline OK, CSS 54 OK, !important = 0. `?v=34` en 224 enlaces.

### Ronda 33 (2026-11-08, QA-170): se quita el boton "Aprobar todos" — el sistema aprueba solo
- **Correccion del usuario (el boton sobraba):** la Ronda 32 agrego un boton "Aprobar todos" en Verificacion de pagos, pero el usuario aclaro que es un DEMO y EL SISTEMA aprueba solo (simulador QA-168); el administrador NO tiene que aprobar nada (ni uno por uno ni todos de una vez). Se ELIMINO el boton, su JS (`window.aprobarTodosVerificacionPagos`), el metodo `aprobarTodosVerificacionPagos()` del controlador y la ruta `aprobar_todos_verificacion_pago` de index.php. La aprobacion individual por pago (botones Aprobar/Rechazar que ya existian) queda, solo se usa si el simulador esta apagado o para pagos viejos pendientes.
- **QA-170 (reglas del simulador, confirmadas por el usuario):** NO se ponen etiquetas ni cosas que digan "DEMO" en la tienda. El codigo **000000 = sin saldo -> CANCELA** el pedido (se rechaza el pago, el pedido se cancela y el stock se restaura). **CUALQUIER OTRO codigo = con saldo -> APRUEBA** el pago (el pedido queda Pendiente + pagado para que el administrador lo acepte). Nadie hace clic para aprobar: el sistema lo valida solo al crear el pedido. El simulador sigue en `Controllers/controllersPedido.php` (QA-168) y se apaga con `YAPE_SIMULADOR=false`.
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 27 bloques inline OK, CSS 54 OK, !important = 0. Grep confirma que no queda nada de "aprobar todos" en el codigo. `?v=33` en 224 enlaces.

### Ronda 32 (2026-11-08, QA-168–QA-169): Yape con codigo de prueba (sin Culqi) y aprobar todos de una vez
- **Culqi NO se integra (decision del usuario):** el usuario no se va a registrar como persona con negocio (sin RUC) y no quiere Culqi. Se ABANDONO la integracion Culqi (no se escribio codigo Culqi). La validacion automatica de Yape se hace con un SIMULADOR de codigos de prueba, no con una pasarela real.
- **QA-168 (simulador Yape, solo ecommerce; el POS no cambia):** el codigo de aprobacion de 6 digitos se valida automaticamente al crear el pedido. SOLO hay un codigo especial: **000000 = el numero NO tiene saldo** -> se rechaza el pago (el pedido se cancela y el stock se restaura) y el cliente ve el error. **CUALQUIER OTRO codigo = el numero TIENE saldo** -> se aprueba el pago (el pedido queda 'Pendiente' para que el administrador lo acepte, igual que un pago con tarjeta confirmado). No hay codigo 123456 especial. El simulador se apaga con `YAPE_SIMULADOR=false` en el .env (entonces todo Yape queda manual, como antes). Es un doble de prueba, NO una consulta real de saldo. El diseno del checkout NO cambia (mismos campos celular + codigo). Metodos nuevos: `VerificacionPagoModel::aprobarPagoSimulador()` (marca la verificacion Aprobada y venta.estado_pago='pagado', el pedido queda Pendiente) y `rechazarPagoSimulador()` (delega en rechazarPago: cancela y restaura stock). OJO: `pedido` NO tiene columna `estado_pago` (vive en `venta`); no actualizar pedido.estado_pago. `kardex` NO tiene `id_pedido` (usa `referencia_id` + `referencia_tipo='pedido'`).
- **QA-169 (aprobar todos):** boton "Aprobar todos (N)" en la cabecera de "Verificacion de pagos" (junto al buscador), deshabilitado si no hay pendientes. Llama a `aprobarTodosVerificacionPagos()` (ruta `aprobar_todos_verificacion_pago`, admin + CSRF 'verificacion_pagos'), que aprueba cada pendiente con el mismo `aprobarPago()` de siempre y devuelve cuantos se aprobaron y cuantos fallaron. El JS usa el mismo modal de confirmacion y el mismo toast; si alguno fallo, recarga la pagina para mostrar el estado real.
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 27 bloques inline OK, CSS 54 OK, !important = 0. Simulador probado en MariaDB real: codigo 000000 -> pedido Cancelado, verificacion Rechazada, stock restaurado (60/48); codigo 654321 -> pedido Pendiente + pagado, verificacion Aprobada, stock baja una vez (59/47); aprobar todos con 2 pendientes -> 2 aprobados (En Preparacion, pagado), 0 fallos. `YAPE_SIMULADOR=false` devuelve false y `=true` devuelve true (Env::bool). Pedidos de prueba borrados y stock restaurado. `?v=32` en 224 enlaces.

### Ronda 31 (2026-11-08, QA-166–QA-167): Yape NO pasa por MercadoPago y la validacion por prefijo era incorrecta
- **Yape es MANUAL en esta tienda (regla central, el usuario la confundia):** MercadoPago NO procesa Yape ni valida si el Yape tiene dinero. El cliente paga desde su app Yape al numero Yape de la tienda, pone el codigo de 6 digitos + su celular, y el ADMINISTRADOR revisa en SU app Yape que el dinero llego y luego hace clic en "Aprobar" en "Verificacion de pagos". Esa aprobacion es del administrador, no de MercadoPago. MercadoPago SOLO procesa la TARJETA (tokeniza y crea la preferencia). La "aceptacion" es el administrador aceptando el pedido (Pendiente -> En Preparacion). El stock se descuenta al crear el pedido (QA-165) y la aprobacion Yape / aceptacion ya no descuentan (evitar doble descuento).
- **QA-166:** la validacion por prefijo de la Ronda 28 (TEST- para sandbox, APP_USR- para produccion) era INCORRECTA y se elimino. La documentacion oficial de MercadoPago dice que el Access Token de PRUEBA tambien empieza por APP_USR- (igual que el de produccion): el prefijo NO distingue el modo. El modo se distingue por la pagina de donde se copiaron las claves ("Credenciales de prueba" o "Credenciales de produccion"). `validarConfiguracion()` ahora solo verifica que las claves esten presentes (no vacias). Las claves del usuario (APP_USR-, de la pagina "Credenciales de prueba") SON las correctas y ya no se marcan como malas. Probado: sandbox/produccion x APP_USR-/TEST-/vacio (5 casos).
- **QA-167:** cuando la tarjeta no se valida, el error ahora muestra el motivo real que devuelve el SDK de MercadoPago (err.cause[0].description o err.message), antes solo salia el mensaje generico y no se sabia si era la clave, la tarjeta o la red. Asi el usuario puede ver el motivo exacto en el modal.
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 27 bloques inline OK, CSS 54 OK, !important = 0. `validarConfiguracion()` probada en 5 casos.

### Ronda 30 (2026-11-08, QA-164–QA-165): distintivo de sandbox quitado y stock al crear el pedido
- **QA-164:** el distintivo "MODO DE PRUEBAS (Sandbox)" se quito del checkout por pedido del usuario. El modo sandbox se sigue validando en el servidor (QA-160) y el aviso de claves vive en el panel del administrador (QA-163).
- **QA-165:** el stock ahora se descuenta AL CREAR el pedido (regla del usuario: un pedido registrado ya es una venta). `crearPedido` llama a `descontarStockAceptacion` con el motivo "Pedido creado #..." despues de insertar los detalles, dentro de la misma transaccion (si falta stock, el pedido no se crea). La aceptacion (`updateEstadoPedido`) y la aprobacion Yape (`aprobarPago`) YA NO descuentan (evitar doble descuento). Al cancelar se restaura el stock tambien desde Pendiente (`updateEstadoPedido`, `rechazarPago`, `cancelarPedidoPasarela`): antes solo se restauraba desde los estados con descuento, porque Pendiente no descontaba. Verificado en MariaDB real: crear (Pendiente, stock 60->59 y 48->47) -> aceptar (sin cambio) -> cancelar (restaurado 60/48); cancelar desde Pendiente (restaura); Yape crear -> aprobar (sin cambio, En Preparacion); Yape crear -> rechazar (restaura, Cancelado); Kardex SALIDA "Pedido creado #..." y ENTRADA al cancelar/rechazar. La BD subida por el usuario es el archivo corregido v3 (sin pedidos): producto.stock e inventario.stock_actual estan en sync en los 33 productos con inventario (el 30 no tiene fila en inventario, lo maneja el COALESCE); no hizo falta cambiar el esquema.
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 27 bloques inline OK, CSS 54 OK, !important = 0. Stock verificado en MariaDB real en los 4 flujos (efectivo, Yape aprobar, Yape rechazar, cancelar desde Pendiente y desde En Preparacion). Pedidos de prueba borrados y stock de la BD local restaurado a su valor original.

### Ronda 29 (2026-11-08, QA-162–QA-163): el stock nunca bajaba y el aviso de claves en el checkout
- **QA-162:** el stock NUNCA se descontaba al aceptar un pedido ni al aprobar un Yape. Causa: en `descontarStockAceptacion` (`Models/pedidoModel.php`) y en la deduccion de `aprobarPago` (`Models/verificacionPagoModel.php`) el parametro `:cantidad` estaba DOS veces en la misma sentencia SQL (restar y guarda `stock >= :cantidad`). Con prepares nativos PDO (`ATTR_EMULATE_PREPARES=false`) eso lanza `SQLSTATE[HY093] Invalid parameter number`: aceptar devolvia "No se pudo actualizar el estado" y aprobar Yape "No se pudo aprobar el pago", y el pedido quedaba Pendiente sin descontar. El POS ya usaba dos nombres distintos (`:cant_restar` / `:cant_validar`) y por eso si funcionaba. Arreglo: `:cantidad` para restar y `:cantidad_min` para la guarda, en ambos archivos. `restaurarStock` no tenia el problema (usa `:cantidad` una sola vez por sentencia). Verificado en MariaDB real: crear (Pendiente, stock intacto) -> aceptar (stock 60->59 y 48->47) -> cancelar (stock restaurado 60/48); Yape: crear -> aprobar (stock baja, pedido En Preparacion, Kardex SALIDA). El stock se descuenta al ACEPTAR el pedido (Pendiente -> En Preparacion) o al APROBAR el Yape, no al crearlo: un pedido Pendiente aun no es una venta confirmada (el pago no esta verificado o la tarjeta no se completo); si se descontara al crear, un Yape sin pagar o un checkout de tarjeta abandonado dejarian el stock bloqueado.
- **QA-163:** el aviso rojo de claves de MercadoPago ya NO se muestra en el checkout (es la vista del cliente). Queda solo el distintivo "MODO DE PRUEBAS (Sandbox)". El aviso ahora vive en el panel del administrador (`dashboard_ganancias`, via `controllersAdminERP::dashboardGanancias()` que valida con `MercadoPagoService::validarConfiguracion()`). El aviso era correcto: las claves del .env del usuario son de produccion (APP_USR-) con MP_SANDBOX=true; por eso la tarjeta de prueba no se puede validar (una clave de produccion no tokeniza tarjetas de pruebas). Para que funcione hay que poner las credenciales de PRUEBA (TEST-) del panel de MercadoPago.
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 27 bloques inline OK, CSS 54 OK, !important = 0. Stock verificado en MariaDB real (aceptar, aprobar Yape, cancelar con restauracion, Kardex SALIDA/ENTRADA). Pedidos de prueba borrados y stock de la BD local restaurado a su valor original.

### Ronda 28 (2026-11-08, QA-158–QA-161): el pedido no se creaba, sandbox sin validar y autocompletado
- **QA-158:** `Models/pedidoModel.php:104` (costo de delivery en `crearPedido`) usaba `d.distrito`, columna de texto eliminada en la Ronda 25 (QA-141). TODOS los pedidos delivery fallaban con MySQL 1054 Unknown column y el checkout mostraba "No se pudo crear el pedido". El costo se resuelve SOLO por `id_distrito`. Reproducido y verificado en MariaDB real (pedido Yape y pedido efectivo, ambos delivery, se crean con costo correcto).
- **QA-159:** la direccion se veia "Lote Lote 13": el campo `lote_manzana` ya trae "Lote 13" y se le anteponia otro "Lote ". Ahora solo se antepone si el valor no empieza por Lote/Manzana/Mz.
- **QA-160:** MercadoPago ahora valida que las claves sean del modo configurado: `MercadoPagoService::validarConfiguracion()` (claves de pruebas empiezan por TEST-, de produccion por APP_USR-). El checkout muestra el distintivo "MODO DE PRUEBAS (Sandbox)" cuando `MP_SANDBOX=true` y un aviso claro si faltan claves o no son del modo. Sin esta validacion, un cruce de claves daba 401/403 en MercadoPago y el pago fallaba sin motivo claro.
- **QA-161:** los campos de tarjeta usan autocompletado `cc-number`/`cc-exp`/`cc-csc`/`cc-name` en vez de `off`: en HTTPS el navegador puede autocompletar de forma segura. En localhost (HTTP) el navegador lo deshabilita igual y avisa: es proteccion del navegador, no un error de la tienda. El numero nunca viaja al servidor propio: lo tokeniza el SDK de MercadoPago por HTTPS (QA-17).
- **Verificacion de esta ronda:** php -l 119/119 OK, node --check 31/31 OK, 27 bloques inline OK, CSS 54 OK, !important = 0. `validarConfiguracion()` probada en los 6 casos (sandbox/produccion x TEST/APP_USR/vacio). Pedidos de prueba creados y borrados en la BD local (no en la del usuario).

### Ronda 27 (2026-11-08, QA-155–QA-157): una sola carpeta de imagenes, codigo en el checkout y paginas de Ayuda
- **QA-155:** solo queda `Images/` (la carpeta `Imagenes/` era un resto de la Ronda 2: sus 2 archivos `producto-placeholder.png` y `sin-imagen.png` no se usaban desde la Ronda 11, que unifico el fallback en `Images/logo_backup.png`; 0 referencias en codigo y 0 en la BD). Carpeta eliminada y `'Imagenes/'` quitada de `ALLOWED_RELATIVE_PREFIXES` en `Core/UploadHelper.php` (el admin ya no acepta URLs `Imagenes/...`).
- **QA-156:** otro comentario HTML dentro de una etiqueta (mismo vicio que QA-151): en `Views/Checkout/checkout.php` el comentario de la Ronda 25 estaba DENTRO de la etiqueta `<label>` de los metodos de pago y la rompia, asi que los `data-cuenta`/`data-titular`/`data-requiere-comprobante` se veian como texto en el paso 2. Regla: un comentario HTML nunca va dentro de una etiqueta (ni dentro de `<script>`). Se movio antes del `<label>`. Escaneo de todas las vistas: no hay mas comentarios dentro de etiquetas.
- **QA-157:** los 3 enlaces de AYUDA del pie que abrian modales ahora son paginas propias (mismo patron que Terminos, Ronda 5): `index.php?action=preguntas_frecuentes` (mismo contenido del modal de ayuda), `zonas_delivery` (distritos y costos leidos de `distrito_delivery` activos, con respaldo fijo de los 5 si falla la BD) y `preferencias_cookies` (las 3 categorias con interruptores; guarda en el mismo localStorage `lacaserita_cookie_consent_v1` y las mismas cookies que el banner/modal). Hoja compartida `Styles/Vistas/Home/paginas_ayuda.css` (sin `!important`, prefijo `html body`). Los modales siguen existiendo para el banner y otros usos; solo cambia el pie.
- **Verificacion de esta ronda:** php -l 119/119 OK (116 + 3 paginas nuevas), node --check 31/31 OK, 27 bloques inline OK, CSS 54 OK, !important = 0. Las 3 paginas nuevas se renderizaron en PHP real (zonas trae los 5 distritos de la BD). php-mysql, php-mbstring, php-curl y php-gd instalados en la VM (pueden no sobrevivir a un reemplazo de la VM).

### Ronda 26 (2026-11-08, QA-151–QA-154): checkout muerto, hamburguesa con caja y fondo que se mueve
- **QA-151:** un comentario HTML (`<!-- -->`) de varias lineas dentro de un `<script>` NO es un comentario JS: solo la primera linea se ignora (`<!--` = comentario de linea en JS) y la segunda se interpreta como codigo -> SyntaxError y TODO el bloque muere. Eso mato goToStep/goNext1/goNext2 y los listeners, asi que "Continuar al pago" no hacia nada. Regla: dentro de <script> solo comentarios JS (`//` o `/* */`), nunca `<!-- -->`. Detectado extrayendo los <script> inline de Views/ y pasandolos por node --check (24 bloques, ahora 0 errores). Los `<!--` de UNA sola linea dentro de <script> son validos en JS (carrusel_admin, home_usuario) y se dejan.
- **QA-152:** goNext1 ahora tambien muestra el modal de error (mostrarToast 'error' -> modal, mismo patron que goNext2) cuando falta calle/numero/distrito, ademas del texto en linea + focus.
- **QA-153:** el boton hamburguesa (`.btn-menu-mobile`) queda SIN caja en todos los anchos: sin fondo, sin borde, sin radio y sin sombra (antes la caja blanca con borde solo se quitaba dentro del @media 768px); en hover solo cambian de color las lineas. Lo mismo en la vista staff (`.role-staff .btn-menu-mobile`: lineas blancas, sin caja).
- **QA-154:** con el drawer de filtros movil abierto el fondo queda quieto: se bloquea <html> (clase `filtros-open`, mismo patron QA-105 del menu) y <body>; antes solo se bloqueaba <body> y la pagina de detras se seguia moviendo. El contenido del drawer sigue con su propio scroll (.mobile-filtros-body overflow-y: auto).
- **Verificacion de esta ronda:** PHP 8.3.6 CLI + MariaDB 10.11.14 instalados en la VM (apt, root) — pueden no sobrevivir a un reemplazo de la VM; reinstalar si php/mysql desaparecen. php -l 116/116 OK, node --check 31/31 OK, 24 bloques inline OK, CSS 53 OK, !important = 0. La base corregida importa limpia en MariaDB real (23 tablas, 142 filas) y MIGRACION_R25.sql se aplica limpia sobre el respaldo 2026-10-24.

### Ronda 25 (2026-11-08, QA-135–QA-150): limpieza de columnas confusas/redundantes del esquema

- **Lo que se quitó (con su corrección en el código, no solo en la BD):**
  QA-135 `producto.imagen_url` (siempre NULL; una sola columna por
  imagen: `imagen`, `imagen_2`, `imagen_3`, `imagen_4`, cada una con
  una dirección URL o ruta; los nombres de los campos del formulario
  `imagen_url`, `imagen_url_2`... NO se renombran: son solo nombres de
  input que `processImageUpload` ya guarda en `imagen`/`imagen_2`/etc.).
  QA-136 `metodo_pago.codigo_qr` (dato muerto: nunca se mostraba; el
  archivo `uploads/qr/qr_yape.svg` queda huérfano, no se borra).
  QA-137 `pago_verificacion.captura_voucher` (ningún método activo sube
  comprobante; Yape se verifica con código + celular). **La nota de la
  Ronda 24 ("la columna NO se elimina") queda REVOCADA por orden del
  usuario en esta ronda: la columna ya no existe.** QA-138 las 5
  columnas `smtp_*` de `configuracion_correo` (el SMTP vive SOLO en el
  `.env` desde QA-20; la clave real de Gmail sigue habiendo que
  rotarla). QA-139 `distrito_delivery`: solo quedan las 5 filas activas
  (Chiclayo Centro 5.00, La Victoria 7.00, José Leonardo Ortiz 8.00,
  Pimentel 12.00, Santa Victoria 6.00). QA-140 `direccion.departamento`,
  `provincia` (valores fijos Lambayeque/Chiclayo) y `telefono_contacto`
  (siempre NULL); la dirección se muestra con "Chiclayo, Lambayeque"
  como texto fijo. QA-141 `direccion.distrito` (texto): se resuelve por
  `id_distrito` → `distrito_delivery.nombre` (las consultas devuelven
  el alias `distrito` para no tocar las vistas). QA-142
  `pedido.metodo_pago` (texto): se resuelve por `id_metodo` →
  `metodo_pago.nombre` (las consultas devuelven el alias
  `metodo_pago`); el POS escribe `id_metodo` (mixto → NULL, el
  desglose vive en `pedido_pago`). QA-143 `pedido.fecha_pedido`:
  queda solo `pedido.fecha` (la canónica). QA-144
  `categoria.id_momento`: se resuelve por `id_grupo` →
  `grupo_momento.id_momento`. QA-145 `producto.id_grupo`: se resuelve
  por `id_categoria` → `categoria.id_grupo` (las consultas de producto
  devuelven el alias `id_grupo` para que el menú y los filtros sigan
  funcionando; el controlador ya no lee el `id_grupo` del POST, solo
  verifica que la categoría exista). QA-146 `producto.nombre`: queda
  solo `titulo` (era idéntico en los 34 productos). QA-147
  `reposicion.proveedor` (texto): se resuelve por `id_proveedor` →
  `proveedor.razon_social` (sin proveedor: "Proveedor Ocasional" /
  "Proveedor Desconocido"). QA-148 `pedido_pago.metodo` (texto): ahora
  es `id_metodo` (FK nueva; el desglose de caja traduce el nombre a
  la clave efectivo/yape/plin/tarjeta en el SQL).
- **Lo que NO se quitó (a propósito):** QA-149
  `pedido.direccion_envio` es la INSTANTÁNEA de la dirección del
  pedido (si el cliente cambia su dirección guardada, el pedido
  conserva la que tenía): no es una derivación. QA-150
  `producto.stock` vs `inventario.stock_actual` queda PENDIENTE: no se
  pudo verificar al completo — `inventario` está vacío en el respaldo
  (todo el stock vive en `producto.stock`), hay productos sin fila de
  inventario (el código lo contempla con `COALESCE`, y Kardex dice
  "si existe"), y tocarlo exige cambiar 7 escritores (los 3
  decrementos atómicos de la R22 + POS, la devolución, los 2 ajustes
  absolutos y el update del admin) y ~30 lectores. No se fusionaron
  las dos tablas de configuración en esta ronda. Tampoco se creó la
  tabla `producto_imagenes`: rige la regla de una columna por imagen.
- **Discrepancia BD viva vs código (QA-140):** la BD viva tiene
  `direccion.lote` y `direccion.manzana` SEPARADAS, pero el código y
  el respaldo usan UNA columna `lote_manzana`. `MIGRACION_R25.sql`
  trae un procedimiento que crea `lote_manzana` solo si no existe,
  la rellena con el contenido combinado y luego borra las dos; si ya
  existe, no hace nada.
- **`direccion.usuario_principal` se conserva:** es una columna
  GENERADA (`CASE WHEN es_principal=1 THEN id_usuario ELSE NULL
  END`) con UNIQUE `uq_direccion_principal_usuario`: es el mecanismo
  que garantiza una sola dirección principal por usuario (QA-55). No
  quitarla.
- **Jerarquía del catálogo (para no confundirla):**
  `momento_consumo` (5: Frescos y Proteínas, Lácteos y Huevos,
  Abarrotes y Despensa, Bebidas y Snacks, Otros) → `grupo_momento`
  (14) → `categoria` (35) → `producto`. `metodo_pago` es el catálogo
  de métodos; `pago_verificacion` es una fila por cada pago Yape a
  verificar (código + celular).
- **Archivos de la ronda:** `database/MIGRACION_R25.sql` (para la BD
  viva, con respaldo antes; incluye los UPDATE previos de QA-147 y
  QA-148 y el bloque lote/manzana) y `la-caserita-corregida-db.sql`
  v3 (23 tablas, 142 filas: 151 menos las 9 filas inactivas de
  distrito_delivery). `?v=25` en los 206 enlaces.

## Validación antes de terminar

- `C:\xampp\php\php.exe -l <view.php>` para cada view tocada.
- `node --check <archivo.js>` para cada JS tocado.
- Revisa que las llaves `{}` de los CSS editados estén balanceadas.

## Tareas reservadas por el usuario para DeepSeek

Las siguientes tareas y decisiones fueron revisadas y sugeridas conjuntamente
por el usuario y Codex. El usuario asignó expresamente su ejecución a DeepSeek;
otros agentes no deben implementarlas sin una nueva indicación del usuario:

- Proteger el emparejamiento del escáner: una solicitud sin token no debe poder
  obtener ni usar automáticamente el token de la última caja abierta.
- Escapar de forma segura los datos que Logística del administrador inserta en
  HTML y serializar los datos embebidos sin permitir inyección de contenido.
- Agrupar la configuración de las API en un único archivo seguro. Las claves y
  tokens deben leerse desde variables de entorno, no quedar escritos ni
  versionados en el repositorio. También debe sustituirse cualquier credencial
  que haya quedado expuesta.
- Corregir los incumplimientos técnicos pendientes: trasladar los estilos inline
  nuevos a CSS, mantener actualizada la lista de vistas que cargan los estilos
  compartidos, normalizar espacios/finales de línea, agregar pruebas y crear un
  `.gitignore` que excluya respaldos SQL, archivos de agentes y artefactos
  temporales.
- Restablecer la jerarquía y la terminología del módulo de categorías del
  administrador: N2 debe llamarse **Categorías** y N3 debe llamarse
  **Subcategorías**. Los registros N3 administrados en
  `Views/Admin/categorias_admin.php` y `Scripts/Admin/categorias_admin.js` deben
  aparecer como subcategorías en títulos, botones, formularios, mensajes,
  validaciones y exportaciones; su registro padre N2 continúa siendo la
  categoría. No cambiar la estructura de la base de datos para esta corrección.
- Mantener `caja_admin` como una vista de supervisión de solo lectura, sin
  habilitar botones, modales ni rutas de apertura, movimientos o cierre para el
  administrador. Sin embargo, debe cerrarse mediante la lógica normal de cierre
  de caja la sesión abierta heredada del administrador: `id_sesion = 10`,
  `caja_id = CAJA-01`, `id_usuario = 1`, abierta el `2026-10-01 01:23:22`.
  Antes de cerrarla, recalcular y verificar el efectivo esperado, registrar el
  dinero contado, la diferencia y la observación que corresponda, preservando
  el historial y sin modificar la sesión abierta del cajero (`id_sesion = 12`).

Decisiones funcionales confirmadas por el usuario:

- En el POS se conserva el ID como respaldo cuando el producto no tiene SKU ni
  código de barras.
- No implementar los atajos F4 y F8 ni la suspensión/recuperación de ventas.
- La consulta de clientes se mantiene únicamente por DNI; no agregar RUC.
- No modificar por estas tareas el esquema ni el volcado de la base de datos;
  la base local actual es la referencia indicada por el usuario.
- La corrección de caracteres dañados de Inventario ya fue resuelta; no debe
  volver a registrarse como tarea pendiente.
