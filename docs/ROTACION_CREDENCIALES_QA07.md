# QA-07 — Qué sacar de Drive y qué rotar (sin valores)

> Esta nota lista **solo nombres de archivo y tipos de credencial**. No contiene
> ningún valor, contraseña, token ni hash. Los valores reales solo existen en
> los archivos de Drive que hay que eliminar y en los servicios que hay que
> rotar.

## 1. Archivos a eliminar de la carpeta de Drive (y de cualquier copia)

| Archivo / carpeta en Drive | Contenido (tipos, sin valores) |
|---|---|
| `.env` | 24 claves; contraseña de BD, token RENIEC, `GOOGLE_CLIENT_ID`, claves de MercadoPago (pública, access token, collector id) y usuario/contraseña SMTP |
| `.env.wasmer` | 24 claves; mismo tipo de contenido que `.env` |
| `database/backups/database_sql_previo_20261019.sql` | Volcado con datos reales (2026-10-19) |
| `database/backups/database_sql_previo_20261019_145318.sql` | Volcado con datos reales (2026-10-19) |
| `database/backups/lacaserita_db_20261019_143542.sql` | Volcado con datos reales (2026-10-19) |
| `database/backups/lacaserita_db_20261019_145318_delivery.sql` | Volcado con datos reales (2026-10-19) |
| `database/local_staff_users.sql` | 1 `INSERT` en `usuario` (3 filas con hashes bcrypt) |

En la copia corregida entregada estos archivos **ya están eliminados**:
`database/backups/` (4 ficheros) y `database/local_staff_users.sql` no existen.
Tampoco hay ningún `.env` ni `.env.wasmer` en la copia; solo `.env.example`
(con los valores de secretos vacíos).

Atención: borrarlos de Drive no borra el historial si alguna vez estuvieron en
Git (ver QA-33). Si estuvieron versionados, purgar el historial con
`git filter-repo` o recrear el repositorio. Comprobar en el repo real con
`git ls-files` buscando `.env`, `backups` y `database.sql`.

## 2. Credenciales a rotar — orden recomendado

Rotar **todas**; el orden minimiza el tiempo con la tienda caída:

1. **Base de datos Wasmer** (usuario/contraseña de la BD): crear el nuevo
   usuario/contraseña, actualizar el `.env` del despliegue, verificar conexión
   y revocar la contraseña antigua.
2. **MercadoPago** (access token; revisar también public key y collector id):
   regenerar en el panel de MercadoPago y actualizar el `.env` del despliegue.
   Verificar un cobro en sandbox antes de volver a producción.
3. **SMTP** (usuario/contraseña del correo): cambiar la contraseña en el
   proveedor de correo, actualizar el `.env` del despliegue y **poner a nulo
   `smtp_pass` en la tabla `configuracion_correo` de la BD** (QA-20: la
   contraseña SMTP no debe vivir en la BD; solo en `.env`).
4. **RENIEC** (token de apiperu.dev): regenerar y actualizar el `.env`.
5. **Google OAuth** (`GOOGLE_CLIENT_ID` / client secret si se usa en servidor):
   revisar en Google Cloud Console; si el secret estuvo expuesto, regenerarlo.

Después de rotar: probar login, recuperación de contraseña (envío de correo),
consulta DNI, cobro con tarjeta (MercadoPago) y pedido con Yape en staging.

## 3. Reglas para no repetirlo

- Nunca subir un `.env` real a Drive, al repo ni a ningún entregable.
- Los respaldos SQL con datos reales van fuera del proyecto (almacenamiento
  con acceso restringido), nunca en `database/backups/` ni en document root.
- `.env.example` es el único archivo de entorno que se distribuye, con los
  valores de secretos vacíos.
