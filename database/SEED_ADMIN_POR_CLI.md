# Seed del administrador inicial POR CLI (sin hashes en archivos)

> **Sustituye a `database/local_staff_users.sql`, ELIMINADO** (contenía hashes
> bcrypt de usuarios reales). Este documento NO contiene ninguna contraseña,
> ningún hash ni ningún token: la contraseña se escribe solo en la terminal,
> se hashea con `password_hash()` y nunca queda en ningún archivo.

## Por qué por CLI (QA-05)

El primer usuario que se registra por el formulario público **ya no debe ser
admin**: `registrarUsuario()` siempre crea `cliente`. El admin inicial se crea
solo por este procedimiento, con contraseña temporal de **cambio obligatorio**.

## Requisitos

- BD instalada (`database/schema.sql` o `database/lacaserita_db_CORREGIDA.sql`
  con `php database/import_db.php --confirm`).
- PHP CLI con la extensión PDO MySQL y el `.env` del proyecto cargado
  (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`).
- Hacerlo desde la terminal del servidor, nunca desde el navegador.

## Procedimiento (XAMPP / Windows PowerShell)

```powershell
# 1. Ir a la carpeta del proyecto
cd C:\xampp\htdocs\la-caserita

# 2. Crear el admin con contraseña temporal (se pide por teclado, no queda
#    en el historial ni en ningún archivo). Cambiar el correo por el real.
php -r "
require 'Core/dataBase.php';
\$db = (new DataBase())->getConnection();
echo 'Correo del admin: ';
\$correo = trim(fgets(STDIN));
echo 'Contrasena temporal: ';
\$pass = trim(fgets(STDIN));
\$hash = password_hash(\$pass, PASSWORD_DEFAULT);
\$st = \$db->prepare('INSERT INTO usuario (nombre, apellido, correo, password, rol, auth_provider, activo) VALUES (?, ?, ?, ?, ?, ?, ?)');
\$st->execute(['Administrador', null, \$correo, \$hash, 'admin', 'local', 1]);
echo 'Admin creado con id ' . \$db->lastInsertId() . PHP_EOL;
"
```

> Si el script anterior resulta incómodo, el equivalente en un archivo
> temporal es igual de válido **siempre que el archivo se borre después**:
> crear `scratch/crear_admin.php` con el mismo código, ejecutarlo con
> `php scratch/crear_admin.php` y **borrarlo inmediatamente** (`scratch/`
> está ignorado por Git, pero el hash no debe quedar en disco).

## Después de crear el admin

1. Entrar con el correo y la contraseña temporal.
2. Cambiar la contraseña inmediatamente por una definitiva (perfil / cambio
   de contraseña). La temporal no debe seguir vigente.
3. Crear el cajero y el repartidor desde el panel de admin (o por el mismo
   procedimiento CLI con `rol = 'cajero'` / `'repartidor'`), cada uno con su
   correo y su contraseña temporal propia.
4. Verificar que nadie más se haya registrado como admin antes:
   `SELECT id_usuario, correo, rol FROM usuario WHERE rol = 'admin';`
   Solo debe existir el admin creado por este procedimiento.

## Usuarios del seed (sin contraseña)

Los 6 usuarios de `lacaserita_db_CORREGIDA.sql` quedan con `password = NULL`:

- Los 2 usuarios solo-Google conservan su `google_id` y entran por
  Google Sign-In (sin contraseña).
- Los 4 usuarios locales (admin, cajero, repartidor, cliente) NO pueden
  entrar con contraseña hasta fijarla por este procedimiento CLI.
- El usuario 8 (`cliente2`) de la BD viva NO está en el seed: la BD viva es
  más nueva que el dump del 2026-10-24. **No importar el seed sobre la BD
  viva.**

## Qué NO hacer

- No escribir hashes `$2y$...` en ningún `.sql`, `.md` ni `.php`.
- No reutilizar la contraseña temporal en otro servicio.
- No dejar el archivo `scratch/crear_admin.php` (si se usó) sin borrar.
- No crear el admin por el formulario público de registro.
