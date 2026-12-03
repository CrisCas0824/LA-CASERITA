<?php
/**
 * UploadHelper — validación centralizada de subidas de imágenes (QA-09 / QA-47).
 *
 * Patrón tomado del voucher de Yape (Controllers/controllersPedido.php):
 * MIME real con finfo_file(), extensión derivada del MIME (nunca del nombre
 * enviado por el usuario), nombre aleatorio con random_bytes() y tamaño máximo.
 *
 * Reglas aplicadas en todos los puntos de subida que lo usan:
 *  - Allowlist de MIME: image/jpeg, image/png, image/webp (sin gif, sin svg:
 *    el svg puede llevar JavaScript embebido y no es una imagen de producto).
 *  - La extensión del archivo guardado se deriva del MIME real, no del nombre
 *    original; el nombre original del usuario nunca se usa.
 *  - Se exige además getimagesize() (el contenido debe ser una imagen válida,
 *    no solo declarar el MIME correcto).
 *  - Directorios con 0755 y archivos guardados con 0644 (nunca 0777).
 *  - Las URL de imagen externas se validan contra allowlist (ver
 *    validateImageUrl()): se prohíben javascript:, data:, vbscript:, file: y
 *    cualquier host que no sea el propio dominio o un CDN listado.
 *
 * Defensa en profundidad: aunque la validación fallara, uploads/.htaccess
 * prohíbe ejecutar PHP (o cualquier script) desde uploads/.
 */
final class UploadHelper
{
    /** Tamaño máximo por defecto para imágenes: 3 MB. */
    public const MAX_IMAGE_BYTES = 3145728;

    /** MIME permitido => extensión derivada del MIME. */
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Hosts externos permitidos en imagen_url (además del propio dominio).
     * images.unsplash.com ya se usa en el proyecto para imágenes de muestra
     * (Views/Home/home_usuario.php). Para añadir un CDN, añadir su host aquí.
     */
    private const ALLOWED_IMAGE_HOSTS = [
        'images.unsplash.com',
    ];

    /** Prefijos de ruta relativa permitidos en imagen_url. */
    // RONDA 27 (QA-155): solo queda Images/ (la carpeta Imagenes/ era un
    // resto de la Ronda 2 y ya no existe: sus 2 archivos no se usaban).
    private const ALLOWED_RELATIVE_PREFIXES = [
        'uploads/',
        'Images/',
    ];

    /**
     * Valida un archivo subido y devuelve la extensión derivada de su MIME
     * real, o null si no es una imagen permitida.
     *
     * No usa nunca el nombre original del archivo.
     */
    public static function validateImageFile(array $file, int $maxBytes = self::MAX_IMAGE_BYTES): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        if (!is_uploaded_file($file['tmp_name'] ?? '')) {
            return null;
        }
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return null;
        }
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $ext = self::ALLOWED_MIMES[$mime] ?? null;
        if ($ext === null) {
            return null;
        }

        // Segunda comprobación: el contenido debe ser una imagen legible.
        if (@getimagesize($file['tmp_name']) === false) {
            return null;
        }

        return $ext;
    }

    /**
     * Nombre aleatorio para el archivo guardado. No incluye ningún dato del
     * nombre original enviado por el usuario.
     */
    public static function randomImageName(string $prefix, string $ext): string
    {
        $prefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'img';
        return $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    }

    /** Crea el directorio de subida si no existe (0755, recursivo). */
    public static function ensureUploadDir(string $dir): bool
    {
        if (is_dir($dir)) {
            return true;
        }
        return mkdir($dir, 0755, true);
    }

    /**
     * Flujo completo de subida: valida, crea el directorio, guarda con nombre
     * aleatorio y permiso 0644. Devuelve la ruta pública relativa
     * (p. ej. "uploads/productos/prod_….jpg") o null si la subida no es válida.
     *
     * @param array  $file         Entrada de $_FILES.
     * @param string $uploadDirFs  Directorio en disco (p. ej. './uploads/productos/').
     * @param string $publicPrefix Prefijo público (p. ej. 'uploads/productos/').
     * @param string $namePrefix   Prefijo del nombre aleatorio (p. ej. 'prod').
     */
    public static function saveImageUpload(
        array $file,
        string $uploadDirFs,
        string $publicPrefix,
        string $namePrefix,
        int $maxBytes = self::MAX_IMAGE_BYTES
    ): ?string {
        $ext = self::validateImageFile($file, $maxBytes);
        if ($ext === null) {
            return null;
        }
        if (!self::ensureUploadDir($uploadDirFs)) {
            return null;
        }
        $name = self::randomImageName($namePrefix, $ext);
        $destPath = rtrim($uploadDirFs, '/\\') . DIRECTORY_SEPARATOR . $name;
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            return null;
        }
        @chmod($destPath, 0644);
        return rtrim($publicPrefix, '/') . '/' . $name;
    }

    /**
     * Valida una URL de imagen enviada por formulario (imagen_url).
     * Devuelve la URL tal cual si es segura, o null si debe descartarse.
     *
     * Acepta:
     *  - Rutas relativas dentro de uploads/ o Images/ con
     *    extensión de imagen permitida (sin ".." ni barra inicial).
     *  - URL absolutas http(s) del propio dominio (Host de la petición) o de
     *    un host de ALLOWED_IMAGE_HOSTS, con extensión de imagen permitida.
     * Rechaza: javascript:, data:, vbscript:, file:, ftp:, URL sin esquema
     * con host no listado, rutas fuera de los prefijos y extensiones no
     * permitidas.
     */
    public static function validateImageUrl(?string $url): ?string
    {
        $url = trim((string)$url);
        if ($url === '') {
            return null;
        }
        if (str_contains($url, '..')) {
            return null;
        }

        $parts = parse_url($url);
        if ($parts === false) {
            return null;
        }
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        if ($scheme !== '' && !in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $path = (string)($parts['path'] ?? '');
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        $host = strtolower((string)($parts['host'] ?? ''));
        if ($host === '') {
            // Ruta relativa: solo dentro de los prefijos permitidos.
            foreach (self::ALLOWED_RELATIVE_PREFIXES as $prefix) {
                if (str_starts_with($url, $prefix)) {
                    return $url;
                }
            }
            return null;
        }

        // URL absoluta: mismo dominio o CDN listado.
        $requestHost = strtolower((string)parse_url('http://' . (string)($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
        if ($host === $requestHost || in_array($host, self::ALLOWED_IMAGE_HOSTS, true)) {
            return $url;
        }
        return null;
    }
}
