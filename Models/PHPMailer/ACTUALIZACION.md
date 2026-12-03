# PHPMailer vendoreado — nota de actualización (QA-52)

- **Versión vendoreada:** PHPMailer **7.1.1** (`Models/PHPMailer/src/PHPMailer.php`,
  constante `VERSION`). No hay `composer.json` ni carpeta `vendor/`.
- **Carga:** manual con `require_once` en `Models/MailHelper.php` (3 archivos:
  `PHPMailer.php`, `SMTP.php`, `Exception.php`).
- **Archivos vendoreados:** `DSNConfigurator.php`, `Exception.php`, `OAuth.php`,
  `OAuthTokenProvider.php`, `PHPMailer.php`, `POP3.php`, `SMTP.php`
  (7 archivos).

## Actualización manual (procedimiento actual)

1. Descargar el release nuevo de PHPMailer desde su repositorio oficial y
   verificar su suma/hash publicado.
2. Sustituir **solo** el contenido de `Models/PHPMailer/src/` por el del
   release nuevo (mantener esta nota y no añadir archivos fuera de `src/`).
3. Comprobar que `Models/MailHelper.php` sigue cargando los mismos 3 archivos
   (si el release cambia nombres de archivo, actualizar los `require_once`).
4. Actualizar la versión en esta nota y probar el envío de correo (recuperación
   de contraseña y confirmación de pedido) en staging antes de publicar.
5. Revisar el aviso de seguridad del release (changelog) por si corrige una
   vulnerabilidad que afecte al uso que hace la tienda (SMTP + `mail()`).

## Pendiente (recomendado)

Introducir Composer (`phpmailer/phpmailer` + autoload) y dejar `vendor/`
fuera del document root o bloqueado por `.htaccess`/`router.php`, para poder
auditar dependencias y sus vulnerabilidades (`composer audit`) en vez de
actualizar a mano. Mientras no se haga, cada actualización es manual y debe
quedar registrada aquí con fecha y versión.
