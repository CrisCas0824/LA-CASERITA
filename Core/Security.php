<?php
require_once __DIR__ . '/Env.php';

/**
 * Endurecimiento transversal: cabeceras, cookies de sesión, validación de
 * origen y versionado estable de assets locales.
 */
final class Security
{
    public static function bootstrap(): void
    {
        Env::load();
        self::sendHeaders();
        self::configureSession();
        self::startOutputBuffer();
        self::validateSameOrigin();
    }

    /*
*
     * X-Forwarded-Proto / X-Forwarded-Ssl solo se confian cuando la
     * peticion llega desde una IP de la lista TRUSTED_PROXIES (variable de
     * entorno, coma-separada). Con la lista vacia no se confia en ningun
     * proxy: un cliente directo ya no puede forjar "https". En produccion,
     * ademas, fijar SESSION_COOKIE_SECURE=1 en el .env.
*/
    private static function esProxyConfiable(): bool
    {
        $lista = Env::get('TRUSTED_PROXIES', '') ?? '';
        $confiables = array_filter(array_map('trim', explode(',', $lista)));
        if ($confiables === []) {
            return false;
        }
        return in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), $confiables, true);
    }

    private static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (self::esProxyConfiable()) {
            if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
                return true;
            }
            if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on') {
                return true;
            }
        }
        return (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
    }

    private static function sendHeaders(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        ini_set('expose_php', '0');
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(self), microphone=(), geolocation=(self)');
        // Content-Security-Policy. Transitoria: 'unsafe-inline' es
        // imprescindible mientras las vistas lleven JS/CSS inline ( ) y
        // 'unsafe-eval' se quito en admin-spa.js ya no usa
        // window.eval (carga scripts externos con elementos <script>).
        // Origenes externos verificados en el codigo: jQuery (code.jquery.com),
        // Font Awesome/html2pdf/qrcodejs (cdnjs/jsdelivr), Google Fonts y
        // Google Sign-In, imagenes de muestra (images.unsplash.com),
        // MercadoPago (sdk/api/www) y RENIEC (apiperu.dev/apis.net.pe).
        // frame-src incluye https://www.google.com por el iframe de Google
        // Maps de "Encuentranos" (Views/Home/home_usuario.php:742-745): sin
        // el, la propia CSP bloqueaba el mapa y el recuadro quedaba gris.
        // Endurecerla (quitar 'unsafe-inline') exige antes extraer el
        // JS/CSS inline a archivos ( ).
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://code.jquery.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://unpkg.com https://accounts.google.com https://www.google.com https://www.gstatic.com https://sdk.mercadopago.com https://www.mercadopago.com https://*.mercadopago.com https://*.mercadopago.com.pe https://secure.mlstatic.com https://*.mlstatic.com; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com https://cdn.jsdelivr.net https://*.mlstatic.com; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com https://*.mlstatic.com data:; img-src 'self' data: https://images.unsplash.com https://www.google.com https://www.gstatic.com https://*.mercadopago.com https://*.mercadopago.com.pe https://*.mlstatic.com; connect-src 'self' https://accounts.google.com https://api.mercadopago.com https://www.mercadopago.com https://*.mercadopago.com https://*.mercadopago.com.pe https://*.mercadolibre.com https://apiperu.dev https://apis.net.pe; frame-src https://accounts.google.com https://www.google.com https://www.mercadopago.com https://*.mercadopago.com https://mercadopago.com.pe https://*.mercadopago.com.pe https://*.mercadolibre.com; object-src 'none'; base-uri 'self'; form-action 'self' https://www.mercadopago.com https://*.mercadopago.com https://mercadopago.com.pe https://*.mercadopago.com.pe");
        header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');

        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    private static function configureSession(): void
    {
        if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_NONE) {
            return;
        }

        $secure = Env::bool('SESSION_COOKIE_SECURE', false) || self::isHttps();

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_secure', $secure ? '1' : '0');
        ini_set('session.gc_maxlifetime', (string)Env::int('SESSION_LIFETIME', 28800));
    }

    private static function startOutputBuffer(): void
    {
        if (PHP_SAPI === 'cli' || ob_get_level() > 0) {
            return;
        }
        ob_start([self::class, 'optimizeHtml']);
    }

    /**
     * Reemplaza cualquier ?v=... por la fecha real del archivo local. Así los
     * assets se cachean de forma agresiva pero se invalidan al modificarlos.
     */
    public static function optimizeHtml(string $html): string
    {
        if ($html === '') {
            return $html;
        }

        foreach (headers_list() as $header) {
            if (stripos($header, 'content-type:') === 0 && stripos($header, 'text/html') === false) {
                return $html;
            }
        }

        $root = dirname(__DIR__);

        return preg_replace_callback(
            '/((?:href|src)=["\'])([^"\'?#]+\.(?:css|js))(?:\?[^"\']*)?(["\'])/i',
            static function (array $matches) use ($root): string {
                $path = $matches[2];
                if (preg_match('#^(?:https?:)?//#i', $path) || str_contains($path, '..')) {
                    return $matches[0];
                }
                if ($path === '' || $path[0] === '/' || $path[0] === '\\') {
                    return $matches[0];
                }

                $file = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
                if (!is_file($file)) {
                    return $matches[0];
                }

                return $matches[1] . $path . '?v=' . filemtime($file) . $matches[3];
            },
            $html
        ) ?? $html;
    }

    private static function validateSameOrigin(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }

        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        // el webhook de MercadoPago no lleva Origin/Referer y se
        // autentica por firma HMAC; queda exento de esta comprobacion.
        if (($_GET['action'] ?? '') === 'mercadopago_webhook') {
            return;
        }

        $source = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($source === '') {
            $source = (string)($_SERVER['HTTP_REFERER'] ?? '');
        }
        // un POST sin Origin ni Referer no es un envio de formulario
        // del propio sitio; se rechaza en lugar de permitirlo.
        if ($source === '') {
            self::rejectOrigin();
            return;
        }

        $sourceHost = parse_url($source, PHP_URL_HOST);
        $sourceScheme = parse_url($source, PHP_URL_SCHEME);
        $sourcePort = parse_url($source, PHP_URL_PORT);
        $requestHost = parse_url('http://' . (string)($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
        $requestPort = parse_url('http://' . (string)($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_PORT);

        if (!is_string($sourceHost) || !is_string($requestHost) || $sourceHost === '' || $requestHost === '') {
            self::rejectOrigin();
            return;
        }

        $sourcePort = $sourcePort ?: ($sourceScheme === 'https' ? 443 : 80);
        $requestPort = $requestPort ?: (self::isHttps() ? 443 : 80);

        if (strcasecmp($sourceHost, $requestHost) !== 0 || (int)$sourcePort !== (int)$requestPort) {
            self::rejectOrigin();
        }
    }

    private static function rejectOrigin(): void
    {
        http_response_code(403);
        if (str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'json')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'Origen de la solicitud no permitido.'], JSON_UNESCAPED_UNICODE);
        } else {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Solicitud rechazada: origen no permitido.';
        }
        exit;
    }
}
