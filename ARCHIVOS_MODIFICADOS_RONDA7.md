# Archivos modificados — Ronda 7 (QA-79) — 2026-11-06

**Qué se arregló:** la X de Recuperar contraseña, PIN y Nueva contraseña por fin es
idéntica a la del login, también en el glifo × (antes se veía fino; el del login
grueso). Causa: ninguna regla fijaba `font-family` — el login usa `<button>`
(fuente del navegador, Arial) y las otras usan `<a>` (heredan Inter del body).

**Cómo se pega:** copia cada archivo de este paquete en la MISMA ruta dentro de
tu copia (la carpeta `la-caserita-corregido/` que ya tienes con el ZIP v6).
Pega SOBRE la copia v6, no sobre la original: los cambios de las rondas 1-6
que no se tocan aquí no vienen en este paquete. Después, Ctrl+F5 en el
navegador. Comprueba `VERSION.txt` = v7 y "Ver código fuente" → `v7`.

**Estructura del paquete:** todos los archivos van dentro de la carpeta
`la-caserita-corregido/`, igual que en el ZIP completo.

| # | Archivo (ruta de destino) | Qué cambió (una línea) |
|---|---|---|
| 1 | `Styles/global.css` | **El arreglo:** regla única compartida de la X de acceso/login (Ronda 7, QA-79) con TODO lo visual, incluido `font-family: Arial` y `font-weight: 400` + reseteos (`appearance`, `padding`, `margin` a 0); especificidad (0,2,2), gana sin `!important`. |
| 2 | `Styles/styles-login.css` | Solo comentario R7 en la regla de la X: el glifo lo define la regla compartida de `global.css`; aquí se conserva la geometría con los mismos valores. |
| 3 | `Styles/styles-auth-modal.css` | Solo comentario R7 en la regla de la X del login: el glifo lo define la regla compartida de `global.css`. |
| 4 | `Views/Login/recuperarPassword.php` | `?v=7` en CSS e iconos + comentario R7 (antes `?v=6`). |
| 5 | `Views/Login/verificarPin.php` | `?v=7` en CSS, JS e iconos + comentario R7 (antes `?v=6`). |
| 6 | `Views/Login/nuevaPassword.php` | `?v=7` en CSS, JS e iconos + comentario R7 (antes `?v=6`). |
| 7 | `Views/Login/auth_modal.php` | `?v=7` en `styles-auth-modal.css` y `auth_modal.js` + comentario R7 (antes `?v=6`). |
| 8 | `Views/Home/home_usuario.php` | `?v=7` en iconos y hojas (esta página aloja el modal de login). |
| 9 | `Views/Home/detalle_producto.php` | `?v=7` en hojas (esta página aloja el modal de login). |
| 10 | `Views/Home/terminos_condiciones.php` | `?v=7` en hojas (esta página aloja el modal de login). |
| 11 | `VERSION.txt` | Versión v7 + historial de la Ronda 7. |
| 12 | `AGENTS.md` | Apartado «Ronda 7» (regla única compartida, glifo Arial 400, `?v=7`). |
| 13 | `ARCHIVOS_MODIFICADOS_RONDA7.md` | Este manifiesto. |
| 14 | `INFORME_CORRECCIONES.md` | Sección Ronda 7 (QA-79): medición en píxeles, causa raíz, cascada completa de reglas, corrección, verificación y pendientes. |

**Qué mirar en localhost tras pegar + Ctrl+F5:** la X de Recuperar, PIN y
Nueva contraseña idéntica a la del login (mismo círculo, mismo relleno verde
claro #f0fdf4, mismo × GRUESO, mismo giro 90° al pasar el ratón). Si la X
sigue fina, cierra la pestaña vieja y abre una nueva (puede seguir sirviendo
el CSS cacheado anterior a v7).

**Pendiente en tu PC:** `php -l` de los 7 PHP tocados (no hay PHP en la VM
donde se preparó esto): `recuperarPassword.php`, `nuevaPassword.php`,
`verificarPin.php`, `auth_modal.php`, `home_usuario.php`,
`detalle_producto.php`, `terminos_condiciones.php`.
