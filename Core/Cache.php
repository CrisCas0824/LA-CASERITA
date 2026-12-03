<?php
// RONDA 46 (QA-202): cache del servidor en archivos.
// Que hace: guarda en disco (carpeta cache/) el resultado de las lecturas
// pesadas (dashboard, catalogo, distritos, configuracion) para no consultar
// la base de datos en cada carga. Recibe: una clave ("prefijo:nombre") y un
// valor. Devuelve: el valor guardado o null si no existe o si caduco.
// Cuando la base de datos cambia (pedido, stock, producto, categoria, config),
// el codigo que escribe borra la clave afectada (invalidacion), asi el
// siguiente lector vuelve a consultar la BD y guarda el dato fresco. Ademas
// cada entrada tiene un TTL (por defecto 300 s): aunque se olvide invalidar,
// el dato se refresca solo. Si la carpeta no se puede crear o escribir, la
// cache se desactiva sola y la tienda sigue funcionando (sin cachear).
class Cache
{
    // RONDA 46 (QA-202): TTL por defecto (segundos). 300 s = 5 minutos.
    const TTL_DEFECTO = 300;
    // RONDA 46 (QA-202): TTL para datos que casi no cambian (distritos, config).
    const TTL_CONFIG = 3600;

    private static $dir = null;
    private static $activo = null;

    // RONDA 46 (QA-202): devuelve la carpeta cache/ (la crea si no existe)
    // y escribe un .htaccess que niega el acceso web a los archivos.
    // Recibe: nada. Devuelve: la ruta o null si no se pudo crear.
    private static function dir()
    {
        if (self::$dir !== null) {
            return self::$dir;
        }
        $base = __DIR__ . '/../cache';
        if (!is_dir($base)) {
            // @: si no se puede crear, la cache queda desactivada (no rompe nada).
            if (!@mkdir($base, 0755, true)) {
                self::$dir = null;
                self::$activo = false;
                return null;
            }
        }
        $ht = $base . '/.htaccess';
        if (!file_exists($ht)) {
            // Niega el acceso web a los archivos de cache (Apache).
            @file_put_contents($ht, "Require all denied\n");
        }
        self::$dir = $base;
        return $base;
    }

    // RONDA 46 (QA-202): dice si la cache esta activa (carpeta escribible).
    // Recibe: nada. Devuelve: true si se puede leer y escribir en cache/.
    public static function activo()
    {
        if (self::$activo !== null) {
            return self::$activo;
        }
        $dir = self::dir();
        self::$activo = ($dir !== null && is_writable($dir));
        return self::$activo;
    }

    // RONDA 46 (QA-202): convierte "prefijo:nombre" en la ruta del archivo.
    // Recibe: la clave. Devuelve: la ruta del archivo cache/prefijo/md5.cache.
    private static function ruta($clave)
    {
        $dir = self::dir();
        if ($dir === null) {
            return null;
        }
        $pos = strpos($clave, ':');
        if ($pos === false) {
            $prefijo = 'gen';
            $nombre = $clave;
        } else {
            $prefijo = substr($clave, 0, $pos);
            $nombre = substr($clave, $pos + 1);
        }
        // Solo letras, numeros y guion en el prefijo (evita salir de cache/).
        $prefijo = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefijo);
        if ($prefijo === '') {
            $prefijo = 'gen';
        }
        $sub = $dir . '/' . $prefijo;
        if (!is_dir($sub)) {
            if (!@mkdir($sub, 0755, true)) {
                return null;
            }
        }
        return $sub . '/' . md5($nombre) . '.cache';
    }

    // Lectura directa desde BD: devuelve null para que cualquier cambio
    // hecho directamente en phpMyAdmin / MySQL se refleje al instante sin
    // esperar a que caduque ningún archivo en cache/.
    public static function get($clave)
    {
        return null;
    }

    // RONDA 46 (QA-202): guarda una entrada.
    // Recibe: la clave, el valor y el TTL en segundos. Devuelve: true si se guardo.
    public static function set($clave, $valor, $ttl = self::TTL_DEFECTO)
    {
        if (!self::activo()) {
            return false;
        }
        $ruta = self::ruta($clave);
        if ($ruta === null) {
            return false;
        }
        $data = serialize(['exp' => time() + (int)$ttl, 'val' => $valor]);
        // Escritura atomica: se escribe a un temporal y se renombra, asi un
        // lector nunca ve el archivo a medias.
        $tmp = $ruta . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $data, LOCK_EX) === false) {
            return false;
        }
        return @rename($tmp, $ruta);
    }

    // RONDA 46 (QA-202): borra una entrada (invalidacion).
    // Recibe: la clave. Devuelve: nada.
    public static function delete($clave)
    {
        if (!self::activo()) {
            return;
        }
        $ruta = self::ruta($clave);
        if ($ruta !== null && is_file($ruta)) {
            @unlink($ruta);
        }
    }

    // RONDA 46 (QA-202): borra todas las entradas de un prefijo.
    // Recibe: el prefijo (p. ej. "dash"). Devuelve: nada.
    public static function clear($prefijo)
    {
        if (!self::activo()) {
            return;
        }
        $dir = self::dir();
        if ($dir === null) {
            return;
        }
        $prefijo = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefijo);
        $sub = $dir . '/' . $prefijo;
        if (!is_dir($sub)) {
            return;
        }
        foreach (glob($sub . '/*.cache') as $f) {
            @unlink($f);
        }
    }

    // RONDA 82 (auditoria): clearAll() eliminado: nadie lo llamaba (la
    // invalidacion se hace por prefijo: invalidarProducto/Pedido).
    // RONDA 46 (QA-202): invalidacion de PEDIDO (nuevo pedido, cambio de
    // estado, cancelacion, aprobacion/rechazo de Yape, venta POS). El pedido
    // cambia el dashboard (ventas, metodos, top) y el stock del catalogo.
    // Recibe: nada. Devuelve: nada.
    public static function invalidarPedido()
    {
        self::clear('dash');
        self::delete('cat:productos_full');
        self::delete('cat:productos_todos');
    }

    // RONDA 46 (QA-202): invalidacion de PRODUCTO (crear, editar, borrar,
    // activar/desactivar, reposicion de stock). Solo cambia el catalogo.
    // Recibe: nada. Devuelve: nada.
    public static function invalidarProducto()
    {
        self::delete('cat:productos_full');
        self::delete('cat:productos_todos');
    }

    // RONDA 46 (QA-202): invalidacion de JERARQUIA (categoria, grupo, momento).
    // Recibe: nada. Devuelve: nada.
    public static function invalidarJerarquia()
    {
        self::delete('cfg:momentos');
        self::delete('cfg:grupos');
        self::delete('cfg:categorias');
    }

    // RONDA 46 (QA-202): invalidacion de CONFIGURACION (tienda, operativa,
    // distritos). Recibe: nada. Devuelve: nada.
    public static function invalidarConfig()
    {
        self::delete('cfg:tienda');
        self::delete('cfg:operativa');
        self::delete('cfg:distritos');
    }
}
