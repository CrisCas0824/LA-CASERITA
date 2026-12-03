# ELIMINADOS — Ronda 2 (Limpieza profunda, Ampliación 2)

- **Fecha:** 2026-11-06
- **Base:** `~/workspace/la-caserita-corregido/` (copia ya corregida QA-01 a QA-58)
- **Regla aplicada:** solo se borró lo verificado con `grep` en todo el árbol
  (PHP, JS, Views, `index.php`, `carrusel.json`, `schema.sql`/seed,
  `.htaccess`, `router.php`) con **0 referencias reales**. Lo dudoso NO se
  borró: está en la lista de pendiente de decisión al final.
- **Seguridad:** nada de lo borrado se pierde. Todo está descargado en el
  espejo `~/workspace/la-caserita-corregido-trabajo/drive-completo/`
  (414 archivos), que **no se tocó** y queda intacto. No se modificó nada en
  Drive ni ninguna BD viva.
- **Resumen:** **37 bloques/archivos eliminados** (2 archivos, 10 rutas/alias
  en `index.php`, 9 métodos de controladores, 16 métodos de modelos) +
  11 líneas de limpieza en las listas de acceso de `index.php` (10 líneas
  eliminadas + 1 simplificada). **≈ 840 líneas eliminadas.**
  Archivos totales: 291 → 289 (290 contando este informe).

## 1. Archivos eliminados (2)

| Archivo | Líneas | Motivo / evidencia |
|---|---|---|
| `Views/Login/login.php` | 317 | 0 referencias en todo el árbol. El login vive ahora en el modal `Views/Login/auth_modal.php` (con Google). Ningún controlador lo incluye (`grep login.php` = 0). Además el acceso directo está bloqueado por `.htaccess` y `router.php` (las vistas no se sirven por URL). |
| `Views/Login/registro.php` | 106 | 0 referencias en todo el árbol. El registro vive ahora en `Views/Login/auth_modal.php` (con Google). Ningún controlador lo incluye (`grep registro.php` = 0). Acceso directo bloqueado igual que arriba. |

## 2. Rutas `case` eliminadas en `index.php` (10)

| Ruta | Evidencia (0 llamadores) |
|---|---|
| `cajero_pos` (alias de `pos`) | Ningún enlace, form ni fetch la usa. Solo quedaba en `$rutasCajero` y en el check `['pos', 'cajero_pos']`. |
| `cajero_arqueo` (alias de `arqueo_caja`) | Ningún enlace, form ni fetch la usa. Solo quedaba en `$rutasCajero`. |
| `toggle_producto` (alias de `toggle_status`) | Ningún llamador. El JS de inventario usa `toggle_status` (`Scripts/Vistas/Inventario/inventario.js:252`). |
| `crear_proveedor` (alias de `guardar_proveedor`) | Ningún llamador. El form de proveedores usa `guardar_proveedor` (`Views/Admin/proveedores_admin.php:206`). |
| `registrar_compra_proveedor` (alias de `guardar_compra`) | Ningún llamador. Los forms de compra usan `guardar_compra` (`Views/Admin/proveedores_admin.php:251`, `Views/Admin/compras_admin.php:231`). |
| `eliminar_categoria` | 0 `action=eliminar_categoria` en todo el árbol. La vista `categorias_admin.php` no tiene botón ni form de eliminar categoría. |
| `agregar_grupo` | 0 llamadores. La vista de categorías no tiene form de crear grupo (solo un `<select>` para asignar un grupo existente). |
| `eliminar_grupo` | 0 llamadores. Sin UI de eliminar grupo en ningún lado. |
| `actualizar_grupo` | 0 llamadores. Sin UI de editar grupo en ningún lado. |
| `marcar_todos_pedidos_leidos` | 0 llamadores. Ni `mi_cuenta.php` ni el drawer de notificaciones tienen botón "marcar todos"; solo existe el marcado individual (`marcar_pedido_leido`, usado en `Views/Home/partials/notificaciones_drawer.php`). |

Limpieza asociada en `index.php` (mismas rutas, en las listas de acceso):
se eliminaron las 10 líneas con esos nombres en `$rutasAdmin`,
`$rutasCajero` y `$rutasAutenticado`, y el check especial
`in_array($action, ['pos', 'cajero_pos'], true)` quedó como `['pos']`.
Sin esto, las rutas borradas seguirían pasando el control de acceso y
caerían en el `default` (login).

## 3. Métodos de controladores eliminados (9)

| Método | Líneas | Evidencia |
|---|---|---|
| `ControllerCategory::listaCategorias()` | 16–18 | 0 llamadas. Era un envoltorio de `$this->model->getCategoria()`; la vista admin usa el modelo directamente. |
| `ControllerCategory::eliminarCategoria()` | 359–383 | 0 llamadas fuera de su ruta borrada (`eliminar_categoria`). |
| `ControllerGrupMoment::listarGrupos()` | 14–16 | 0 llamadas. Envoltorio de `$this->model->getGrupo()`. |
| `ControllerGrupMoment::crearGrupo()` | 18–76 | 0 llamadas fuera de su ruta borrada (`agregar_grupo`). |
| `ControllerGrupMoment::actualizarGrupo()` | 78–137 | 0 llamadas fuera de su ruta borrada (`actualizar_grupo`). |
| `ControllerGrupMoment::eliminarGrupo()` | 139–163 | 0 llamadas fuera de su ruta borrada (`eliminar_grupo`). |
| `ControllerProduct::listarProductos()` | 14–16 | 0 llamadas. Envoltorio de `$this->model->getProduct()`. |
| `UserController::generarCsrfToken()` | 23–28 | 0 llamadas `$this->` en su archivo y 0 llamadas externas. Las copias privadas del mismo helper en los demás controladores sí se usan y se conservan (ver pendientes). |
| `ControllerPedido::marcarTodosPedidosLeidos()` | 71–83 | 0 llamadas fuera de su ruta borrada (`marcar_todos_pedidos_leidos`). |

`Controllers/controllersGrupMoment.php` queda con `__construct()` y
`toggleStatus()` (vivo: ruta `toggle_grupo`, llamada desde
`Scripts/Admin/categorias_admin.js:99`).

## 4. Métodos de modelos eliminados (16)

| Método | Líneas | Evidencia |
|---|---|---|
| `CategoryModel::deleteCategory()` | 60–65 | Su único llamador era `ControllerCategory::eliminarCategoria()`, borrado en §3. |
| `GrupMomentModel::createGrupMoment()` | 27–48 | Su único llamador era `ControllerGrupMoment::crearGrupo()`, borrado en §3. |
| `GrupMomentModel::updateGrupMoment()` | 50–71 | Su único llamador era `ControllerGrupMoment::actualizarGrupo()`, borrado en §3. |
| `GrupMomentModel::asignarCategorias()` | 73–90 | Sus únicos llamadores eran `createGrupMoment()` y `updateGrupMoment()`, borrados aquí. |
| `GrupMomentModel::deleteGrupMoment()` | 92–97 | Su único llamador era `ControllerGrupMoment::eliminarGrupo()`, borrado en §3. |
| `PedidoModel::marcarTodosPedidosLeidos()` | 62–67 | Su único llamador era `ControllerPedido::marcarTodosPedidosLeidos()`, borrado en §3. |
| `PedidoModel::obtenerPedidosActivosPorUsuario()` | 32–42 | 0 llamadas `->obtenerPedidosActivosPorUsuario(` en todo el árbol. La lista de pedidos del usuario usa `getPedidosByUsuario()`. |
| `CheckoutModel::direccionPerteneceUsuario()` | 85–112 | 0 llamadas en todo el árbol. |
| `ClienteDniModel::consultarDni()` | 39–41 | 0 llamadas. Era un envoltorio de `consultarDocumento()`; el POS llama directamente a `consultarDocumento()` (`Controllers/controlador_punto_venta.php:854`). |
| `InventoryModel::getProductoInventario()` | 75–87 | 0 llamadas en todo el árbol. |
| `KardexModel::ajustarStockManual()` | 227–229 | 0 llamadas. Era un envoltorio de `ajustarStockFlexible()`; el ajuste vivo de kardex llama directamente a `ajustarStockFlexible()` (`Controllers/controllersAdminERP.php:233`). |
| `ProductModel::getProductosComplementarios()` | 213–225 | 0 llamadas en todo el árbol. |
| `UserModel::getUser()` | 12–17 | 0 llamadas. (El `createUser()`/`listarUsers()` de Ronda 1 eran del controlador; estos son restos del modelo.) |
| `UserModel::createUser()` | 19–32 | 0 llamadas. El registro usa `registrarUsuario()` / `crearUsuarioGoogle()`. |
| `UserModel::contarUsuarios()` | 34–39 | 0 llamadas. El conteo de usuarios lo hace `UserAdminModel`. |
| `VerificacionPagoModel::registrarVerificacion()` | 64–76 | 0 llamadas. El registro vivo de la verificación Yape se hace con el INSERT de `Models/pedidoModel.php:378`. |

Se conservaron `GrupMomentModel::getGrupoById()` (usado en
`Controllers/controllersCategory.php:233`) y `getGrupo()` / `toggleStatus()`
del mismo modelo, y `ProveedorModel::actualizarProveedor()` (ver pendientes).

## 5. Verificación después de borrar

- **Referencias rotas = 0.** Re-grep de todos los nombres borrados en
  `*.php`, `*.js`, `*.css`, `*.json` (excl. `Models/PHPMailer` y docs `.md`):
  todos 0, salvo dos falsos positivos por subcadena que son métodos
  distintos y vivos: `listarProductosCatalogo()` (POS) y las funciones JS
  `consultarDniModal()` / `consultarDniCajero()` (caja). Los nombres de ruta
  borrados (`cajero_pos`, `toggle_producto`, etc.) dan 0 en todo el árbol.
- **Balance de llaves/paréntesis:** comprobado con un comprobador PHP
  (salta comentarios, strings, heredoc y backticks) en los 16 archivos
  editados y en todos los `*.php` del proyecto: **todo balanceado**.
- **`node --check`:** 30 archivos JS (todos salvo el minificado
  `html5-qrcode.min.js`): **todos OK**. No se modificó ningún JS en esta
  ronda, así que es una comprobación de sanidad.
- **Estructura:** `index.php` conserva `switch`, `default` y las rutas
  vivas (`pos`, `toggle_status`, `guardar_proveedor`, `guardar_compra`,
  `toggle_categoria`, `toggle_grupo`, `arqueo_caja`, `inventario`, …).
  `controllersGrupMoment.php` conserva clase + `__construct()` +
  `toggleStatus()`. `userModel.php` conserva clase y sus métodos vivos
  (`registrarUsuario`, `getUserByEmail`, `getUserById`, …).
- **Espejo intacto:** `drive-completo/` sigue con 414 archivos, sin tocar.
- **`php -l` PENDIENTE:** no hay PHP en esta VM. Antes de subir o probar en
  local, ejecutar en el PC del usuario:
  `C:\xampp\php\php.exe -l` sobre `index.php` y los 15 archivos editados
  (lista en §7).

## 6. Revisado y conservado (no se borra)

- **Rutas `apertura_caja`, `cierre_caja`, `movimiento_caja` + sus métodos:**
  0 llamadores, pero `AGENTS.md` y el comentario QA-22 de `index.php`
  ordenan mantenerlas: son la lógica normal para cerrar la sesión de caja
  heredada del administrador (`id_sesion = 10`) y `caja_admin` es solo
  lectura. No tocar.
- **Alias `productos_admin`:** sin llamador directo como `action=`, pero
  está en el mapa SPA (`Scripts/admin-spa.js:57,286`), en el `active` del
  sidebar y en la whitelist de `redirect_to` de `controllersProduct.php`.
  Se conserva.
- **`toggle_categoria` / `toggle_grupo` / `toggle_status`:** con llamadores
  reales (`categorias_admin.js:99`, `inventario.js:252`).
- **`verificacion_pagos`:** ruta creada por QA-13 a propósito; el
  controlador la sirve (`controllersPedido.php:947`). No tiene enlace en el
  sidebar (ver pendientes, punto 12).
- **Todos los archivos JS y CSS:** todos tienen al menos 1 referencia real
  desde una vista o desde `admin-spa.js`. Sin bajas.
- **Todos los modelos, `Config/*`, `Core/*`:** referenciados (la única
  excepción aparente, `MailHelper::sendEmail` y
  `NotificacionEmailModel::normalizarEstado`, se llaman con `::`, no con
  `->`, y están vivas).
- **Documentación y configuración:** `README.md`, `docs/`, `AGENTS.md`,
  `INFORME_CORRECCIONES.md`, `.env.example`, `.gitignore`, `.htaccess`,
  `router.php`, `app.yaml`, `wasmer.toml`, `.vscode/settings.json` (solo
  colores del editor). No se borra documentación.
- **Código de modales (QA-57) y CSS (QA-58):** no se tocó nada; sigue sin
  haber `!important`.
- **Bloques comentados grandes:** los encontrados son docblocks `/** ... */`
  vivos, no código comentado. Sin bajas.
- **TODO/FIXME:** sin marcadores reales (los hallazgos eran la palabra
  española "todo"/"método").

## 7. Archivos tocados en esta ronda

- Eliminados: `Views/Login/login.php`, `Views/Login/registro.php`.
- Editados: `index.php`,
  `Controllers/controllersCategory.php`,
  `Controllers/controllersGrupMoment.php`,
  `Controllers/controllersProduct.php`,
  `Controllers/controllersUser.php`,
  `Controllers/controllersPedido.php`,
  `Models/categoryModel.php`, `Models/grupoMomentModel.php`,
  `Models/pedidoModel.php`, `Models/checkoutModel.php`,
  `Models/clienteDniModel.php`, `Models/inventoryModel.php`,
  `Models/kardexModel.php`, `Models/productModel.php`,
  `Models/userModel.php`, `Models/verificacionPagoModel.php`.
- Creado: este archivo `ELIMINADOS_RONDA2.md`.
- No se reconstruyó ningún ZIP (lo hace el coordinador).

## 8. Pendiente de decisión del usuario (NO borrado)

1. **`pos_generar_qr` + `ControladorPuntoVenta::apiGenerarQR()`** — 0
   llamadores; el dato del QR ya se renderiza en servidor en
   `Views/Cajero/caja_punto_venta.php` (`data-token-sesion`). PERO el
   emparejamiento del escáner es tarea reservada para DeepSeek según
   `AGENTS.md`. Deciden usuario/DeepSeek si se borra o se protege.
2. **`PosScannerModel::procesarEscaneoMovil()` (126 líneas)** — 0 llamadas
   PHP; el camino vivo usa `registrarEscaneoRemoto()`
   (`controlador_punto_venta.php`). Es lógica del escáner (área reservada
   para DeepSeek). Decidir con DeepSeek antes de borrar.
3. **`ModeloPuntoVenta::obtenerOCrearSesionCaja()`** — 0 llamadas; crea
   automáticamente una sesión de caja con token nuevo. Es justo lo que la
   tarea reservada a DeepSeek quiere impedir (no auto-otorgar token).
   Decidir con DeepSeek.
4. **`actualizar_proveedor` + `ControllerAdminERP::actualizarProveedor()` +
   `ProveedorModel::actualizarProveedor()`** — 0 llamadores, PERO el modal
   de editar proveedor envía `id_proveedor` al form `guardar_proveedor`
   (`Views/Admin/proveedores_admin.php:206-208, 711-719`) y
   `crearProveedor()` **ignora ese id**: hoy, editar un proveedor crea un
   duplicado en vez de actualizarlo. Decidir: (a) conectar el modal a
   `actualizar_proveedor`, o (b) hacer que `guardar_proveedor` actualice
   cuando venga `id_proveedor`. No borrar hasta decidir.
5. **`database/*` (14 archivos)** — no se puede verificar "ya aplicado" sin
   la BD viva, y no se toca la BD viva. Incluye: `CERRAR_SESION_CAJA_10.sql`
   (cierre de la sesión 10, explícitamente **pendiente** según `AGENTS.md`),
   `MIGRACION_CORREGIDA.sql` (migración para BD existente),
   `migracion_distritos_chiclayo.sql`, `migracion_normalizacion_segura.sql`,
   `migracion_pedido_pago.sql/.php`, `migracion_venta.sql`,
   `migracion_observacion_cierre.php`, `patch_tables.php`,
   `update_distritos_chiclayo.php`, `update_qr_paths.php`,
   `diagnostico_integridad.sql` (diagnóstico reutilizable, de solo
   lectura), `import_db.php` (instalador CLI), `schema.sql` y
   `lacaserita_db_CORREGIDA.sql` (instaladores), `SEED_ADMIN_POR_CLI.md`
   (doc). Decidir con el usuario cuáles ya se aplicaron.
6. **Imágenes de producto `Images/*.webp` sin referencia (35 archivos)** —
   0 refs en código, `carrusel.json` y seed: `B-Big-Cola`,
   `B-Durazno-Frugos-Valle-Caja`, `B-Red-Bull`, `Brocoli`, `F-Mandarina`,
   `F-Papaya`, `F-Platano-Seda`, `G-Papas-Inka-Chips`, `G-Ritz-Original`,
   `G-San-Jorge`, `GOMITAS-TRULULU`, `OBSESION`, `chocmannn`, `coca+inca`,
   `coca-cola`, `frugosdelvalle`, `frutoseco`, `inca-cola`, `mango`,
   `manzana.avif`, `manzanas`, `monster`, `naranja`, `packcereal`,
   `packcerealAngel`, `packcerealZucaritas`, `papa lays`, `piqueo`,
   `platano.jpg`, `platano.png`, `sanluis`, `sodas`, `sporade`, `sublime`,
   `tentacion`, `trickpack`, `volt`. QA-56 las añadió y la regla las
   protege; pueden ser fotos de producto para asignar en el futuro.
   También `Images/icono_backup_orig.png` e
   `Images/icono_transparente.png` (0 refs; variantes/respaldo del logo).
7. **`uploads/*` sin referencia en código ni seed** — `uploads/banners/`
   (3), `uploads/categorias/` (2), `uploads/grupos/` (3) y
   `uploads/productos/*.jpeg` (7). El nombre del archivo es probablemente
   la referencia guardada en la **BD viva** (más nueva que el dump
   2026-10-24); sin la BD viva no se puede confirmar. Además hay contenido
   duplicado exacto (mismo md5): 7 jpeg de producto idénticos y 3 png
   idénticos (`banner_2_1790490316_736.png` =
   `prod_1790792360_151/153/746_imagen.png`); consolidarlos exigiría
   actualizar filas en la BD viva. Decidir con el usuario.
8. **Contenido idéntico con nombres distintos y referencias vivas** —
   `Images/logo.png` = `Images/icono.png` =
   `Images/icono_tienda_blanco.png` = `Images/productos/default.png` =
   `Imagenes/producto-placeholder.png` =
   `Imagenes/sin-imagen.png` (mismo md5). Mismo contenido pero cada nombre
   se referencia desde sitios distintos (logo, favicon, fallback de
   producto); no se pueden consolidar sin tocar esas referencias.
9. **Helpers privados duplicados pero VIVOS** — `validarSesion` (4
   controladores), `validarAdmin` (3), `validarCsrf` /
   `validarCsrfToken` (2+2), `validarMetodoPost` (2), `generarCsrfToken`
   (4 restantes). Todos tienen llamadas reales; `Core/Csrf` y
   `Core/AuthMiddleware` ya existen como implementación canónica única.
   Consolidarlos es un refactor (clase base o trait) que exige `php -l` en
   el PC del usuario. Pendiente de decisión, no urgente: no es un bug.
10. **Funciones JS con el mismo nombre en scripts de páginas distintas** —
    `abrirModal`/`cerrarModal`/`mostrarToast` (`cuenta.js` y `checkout.js`),
    `escaparHtml`/`formatearMoneda` (`cuenta.js`/`carrito.js`/`checkout.js`),
    `togglePass` (`registro.js`/`nuevaPassword.js`), entre otras. Cada par
    vive en scripts que nunca se cargan juntos en la misma vista, así que no
    hay colisión; consolidarlas exigiría tocar las vistas. Opcional.
11. **`Views/Cuenta/partials/pedidos.php` NO EXISTE pero se incluye** —
    hallazgo, no borrado: `Controllers/controllersPedido.php:50` hace
    `include 'Views/Cuenta/partials/pedidos.php'` en la rama no-AJAX de
    `listarPedidosUsuario()` y el archivo no está en el árbol. La rama AJAX
    devuelve JSON antes, por eso no se ha visto el fallo. Pendiente: crear
    el partial o quitar el include.
12. **Ruta `verificacion_pagos` sin enlace de navegación** — creada por
    QA-13 y servida por el controlador, pero no hay ningún enlace en el
    sidebar admin ni en ninguna vista (solo el mapa CSS en
    `Scripts/admin-spa.js:282`). Hoy solo se llega escribiendo la URL.
    Pendiente: añadir el enlace en el sidebar o confirmar que así está bien.

## Añadido en Ronda 4 (coordinador, 2026-11-06)

13. **Modal `#modalDetalleProducto` — `Views/Home/home_usuario.php` (~111 líneas, "MODAL DETALLE DE PRODUCTO (IMAGEN 5)")** — 0 referencias en todo el árbol: ningún JS ni vista lo abre (solo existen el propio `<div id="modalDetalleProducto">` y su botón de cierre). El detalle de producto abre como página propia (`index.php?action=detalle_producto`), no con este modal. Contenía texto fijo de ejemplo ("Arroz Extra Premium Costeño", SKU fijo `001928`, marca "Costeño") que se mostraba igual para cualquier producto si llegara a abrirse. Eliminado entero; nada visual cambia porque nunca se abría.
14. **Función JS `renderAlsoLikeGrid()` — `Views/Home/home_usuario.php` (~47 líneas)** — 0 llamadas en todo el árbol; su destino `#alsoLikeGrid4` vivía dentro del modal muerto (n.º 13). Eliminada con el modal. `node --check` OK en los 3 bloques `<script>` del archivo tras la eliminación.

## Añadido en Ronda 5 (coordinador, 2026-11-06)

15. **Include duplicado de `Views/Login/auth_modal.php` — `Views/Home/home_usuario.php:1516`** — el mismo modal ya se incluía una vez por página desde `Views/Home/partials/header_principal.php:188` (`include_once`). El duplicado dejaba dos `#authModal`, dos `<link>` al CSS y dos `<script>` al JS en el DOM. Eliminado; queda un comentario indicando que el modal viene del header. Verificado: `grep include.*auth_modal` = un solo include real por página.
16. **Include duplicado de `Views/Login/auth_modal.php` — `Views/Home/detalle_producto.php:326`** — mismo motivo que el n.º 15. Eliminado. Además, **3 funciones JS muertas en `Views/Home/home_usuario.php:~1267-1270`** (`abrirModalAuth` / `cerrarModalAuth` / `toggleModoAuth` sobre `#modalAuthCliente`, `#formAuthLogin`, `#formAuthRegistro`, `#tituloAuthModal`): apuntaban a un modal que ya no existe (0 resultados de markup en todo el proyecto) y pisaban la función buena de `Scripts/Vistas/Login/auth_modal.js`. Eliminadas; la lógica de abrir/cerrar/cambiar de pestaña vive solo en `auth_modal.js`. `node --check` OK tras la eliminación.
17. **Rama muerta `else if (tipo === 'terminos')` — `Views/Home/home_usuario.php:1359-1371`** (función `mostrarModalAyuda`) — ya no tenía llamador: el pie de página ahora enlaza a la página de Términos (`index.php?action=terminos_condiciones`). Eliminada por el coordinador en la Ronda 5. `mostrarModalAyuda` sigue en uso para FAQ y Zonas de Delivery, así que la función se conserva.
