# Despliegue

## Requisitos

- PHP 8.0+ con PDO MySQL, cURL, mbstring y OpenSSL.
- MySQL 8 o MariaDB 10.4+.
- Extensiones del navegador para la cámara solo en el escáner móvil (HTTPS en
  producción).

## Variables de entorno

1. Copiar `.env.example` a `.env`.
2. Completar los valores reales.
3. En producción:

```dotenv
APP_ENV=production
APP_DEBUG=0
SESSION_COOKIE_SECURE=1
MAIL_BACKUP_ENABLED=0
```

`APP_DEBUG` lo lee `index.php` (QA-36): con `1` muestra errores en
pantalla (solo desarrollo); en producción debe ser `0`. `APIS_NET_PE_TOKEN`
es la clave del proveedor alternativo RENIEC (`apis.net.pe`), usada por
`Models/clienteDniModel.php`; se define en `.env` (ver `.env.example`).

No subir `.env` a Git. Si el hosting no permite archivos, definir las variables
en su panel.

## Apache / XAMPP

El proyecto incluye `.htaccess` en la raíz. Requiere `mod_rewrite`,
`mod_headers`, `mod_expires` y `mod_deflate`; si `AllowOverride` está en
`None`, el bloqueo de carpetas internas no se aplica. En ese caso, configurar
el document root directamente en la carpeta pública o agregar las reglas en el
VirtualHost.

Comprobar que estos recursos respondan `404` (router) o `403` (Apache):

- `/Config/apis.php`
- `/Core/Security.php`
- `/database/schema.sql`
- `/scratch/emails_enviados`
- `/.git/config`

## Wasmer / PHP built-in

`wasmer.toml` arranca con `router.php`:

```toml
main-args = ["-S", "localhost:8080", "-t", "/app", "/app/router.php"]
```

El router bloquea las rutas internas, sirve assets estáticos y deriva el resto
a `index.php`. Para desarrollo local:

```powershell
php -S 127.0.0.1:8099 router.php
```

Las credenciales de Wasmer no se escriben en `app.yaml` ni en `Core/dataBase.php`.
Se guardan en el panel de la app: **Settings > Environment Vars**, y luego
**Save and Redeploy**. También se pueden cargar con:

```powershell
wasmer app secrets create --from-file=.env.wasmer
```

`.env.wasmer` es local y está ignorado por Git; contiene la conexión a la BD de
Wasmer y las claves de producción. No subirlo al repositorio.

## Base de datos

El repositorio incluye `database/schema.sql`, que contiene solo estructura y
ningún dato real. **Ya no hace `DROP TABLE`** (usa `CREATE TABLE IF NOT EXISTS`,
QA-27), pero **nunca se importa sobre una BD con datos**: es solo para BD
nuevas. Lo mismo vale para `database/lacaserita_db_CORREGIDA.sql` (esquema +
seed limpio desde el dump del 2026-10-24, solo para BD nuevas y vacías).

### Instalación nueva (BD vacía)

```powershell
# Desde la carpeta del proyecto, solo CLI:
php database/import_db.php --confirm --file=database/lacaserita_db_CORREGIDA.sql
```

`import_db.php` exige `--confirm`, crea la BD si no existe
(`CREATE DATABASE IF NOT EXISTS` + `USE`) y se niega a importar sobre una
BD con tablas sin `--force` (QA-26/QA-27). Para solo estructura, omitir
`--file` (usa `database/schema.sql`).

> **Advertencia**: la BD viva es más nueva que el dump del 2026-10-24 (7
> usuarios frente a 6; falta el id 8, cliente2). Importar el seed sobre la
> BD viva la sobrescribiría con datos viejos. **No hacerlo.**

Después de instalar, crear el admin inicial **por CLI** según
`database/SEED_ADMIN_POR_CLI.md` (QA-05: el primer registro por el
formulario público ya no debe ser admin).

### Actualizar una BD existente (sin borrar datos)

```powershell
# 1. Respaldo completo y verificar que restaura
# 2. Aplicar la migración (reiterable, con guardas information_schema)
Get-Content -Raw database\MIGRACION_CORREGIDA.sql | & "C:\xampp\mysql\bin\mysql.exe" -u root lacaserita_db
```

Cubre: FK `venta->pedido` (QA-25, solo si no hay ventas huérfanas),
dirección única y `envio_delivery.id_direccion` (QA-55), limpieza de
métodos de pago, `smtp_pass` a NULL (QA-20), índices redundantes (QA-53) y
deriva de `distrito_delivery` (QA-28). Ver su cabecera y la verificación
final. Las migraciones sueltas de `database/` (`migracion_*.sql`) se
ejecutan con sus wrappers PHP (`--confirm`); los scripts PHP ya no crean
tablas inline.

### Diagnóstico periódico

```powershell
Get-Content -Raw database\diagnostico_integridad.sql | & "C:\xampp\mysql\bin\mysql.exe" -u root lacaserita_db
```

Solo lectura: stock (QA-35), direcciones (QA-55), ventas huérfanas (QA-25),
comprobantes duplicados, métodos de pago y SMTP en BD.

Los volcados con datos reales (`database/database.sql`,
`database/local_staff_users.sql` y `database/backups/`) **se eliminaron
de esta copia** (QA-07): contenían usuarios, direcciones, teléfonos, hashes
y credenciales SMTP. No subirlos al repositorio ni volver a crearlos dentro
del proyecto. Para publicar, usar solo `schema.sql` y un respaldo privado
en el servidor. Antes de cualquier migración hacer un respaldo de archivos
y de la BD.

## Publicación en GitHub

1. Rotar todas las credenciales que estuvieron expuestas.
2. Verificar que `.env`, respaldos, `scratch` y `.agents` no estén rastreados:

```powershell
git status --short
git ls-files | Select-String -Pattern '\.env|scratch|backups|\.agents|database\.sql'
```

3. Si esas rutas ya están en el historial, purgarlas con `git filter-repo` o
   recrear el repositorio. Un `.gitignore` solo evita commits nuevos, no borra
   el pasado. **No publicar el historial actual**: contiene credenciales y el
   volcado antiguo con PII.
4. Configurar HTTPS y `SESSION_COOKIE_SECURE=1`.
5. Verificar que el servidor no permita listar directorios ni descargar `.sql`.

## Google Sign-In

El error `400: origin_mismatch` no se corrige en PHP: el dominio desplegado no
está autorizado en el cliente OAuth de Google Cloud.

1. En Google Cloud Console abrir **APIs y servicios > Credenciales**.
2. Editar el **OAuth 2.0 Client ID** de tipo *Web application* que corresponde
   al valor de `GOOGLE_CLIENT_ID`.
3. En **Authorized JavaScript origins** agregar los orígenes exactos, sin ruta
   ni barra final:
   - `http://localhost`
   - `http://127.0.0.1:8099` (solo si se usa ese puerto)
   - `https://TU-APP.wasmer.app`
   - el dominio propio, si se configura
4. Guardar, esperar unos minutos y probar en ventana incógnito.
5. En Wasmer definir `GOOGLE_CLIENT_ID` y las demás variables (`DB_*`, SMTP,
   Mercado Pago, RENIEC). El archivo `.env` no se sube al hosting.
6. Si la pantalla de consentimiento está en modo *Testing*, agregar el correo
   que va a iniciar sesión como usuario de prueba.

Esta implementación usa Google Identity Services con callback de credencial, por
lo que la validación clave es **Authorized JavaScript origins**. No se necesita
un redirect URI para este flujo.

## Caché

- HTML dinámico: `no-store` para no mostrar una sesión o vista anterior.
- CSS/JS/imágenes: caché de 7 días con invalidación por `?v=<filemtime>`.
- `Security::optimizeHtml()` hace el versionado automático de assets locales.
- No usar `time()` como versión: impide cachear y genera descargas repetidas.
