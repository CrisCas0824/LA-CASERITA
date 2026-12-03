<?php
/**
 * Helper centralizado de protección CSRF (QA-08 / QA-46).
 *
 * Un único token por sesión, validado siempre con hash_equals() y rotado
 * tras login, logout y cambio de contraseña (ver Csrf::rotate()).
 * Las vistas lo emiten con Csrf::field(); los controladores lo exigen con
 * Csrf::requirePostAndToken(). No depende de Origin/Referer: esa defensa
 * vive en Core/Security.php y es solo una capa adicional.
 */
final class Csrf
{
    public static function token(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /** Campo oculto listo para incrustar dentro de un <form method="POST">. */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function validate(?string $tokenRecibido = null): bool
    {
        $tokenSesion = $_SESSION['csrf_token'] ?? '';
        $token = $tokenRecibido ?? (string)($_POST['csrf_token'] ?? '');
        if ($tokenSesion === '' || $token === '') {
            return false;
        }
        return hash_equals((string)$tokenSesion, $token);
    }

    /** Rota el token (QA-46). Llamar tras login, logout y cambio de contraseña. */
    public static function rotate(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    /**
     * Exige método POST + token CSRF válido. Si no se cumple, responde 405/419
     * (JSON si es AJAX, redirección en caso contrario) y termina la ejecución.
     * $redirectAction es la acción a la que volver en el flujo no-AJAX.
     */
    public static function requirePostAndToken(?string $redirectAction = null): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            self::fail(405, 'Método no permitido.', $redirectAction);
        }
        if (!self::validate()) {
            self::fail(419, 'La sesión de seguridad expiró. Recarga la página e inténtalo de nuevo.', $redirectAction);
        }
    }

    // RONDA 82 (auditoria): requireToken() eliminado: nadie lo llamaba
    // (requirePostAndToken cubre los POST y validate() los demas casos).
    private static function fail(int $codigo, string $mensaje, ?string $redirectAction = null): void
    {
        $esAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH'])
                && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'json');
        if ($esAjax) {
            http_response_code($codigo);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $mensaje, 'data' => null, 'errors' => []]);
            exit();
        }
        if ($redirectAction !== null) {
            $_SESSION['flash_error'] = $mensaje;
            header('Location: index.php?action=' . $redirectAction);
            exit();
        }
        http_response_code($codigo);
        header('Content-Type: text/plain; charset=utf-8');
        echo $mensaje;
        exit();
    }

    /**
     * Whitelist de destinos de redirección internos (QA-45).
     * Devuelve $destino si está permitido, o $porDefecto en caso contrario.
     * Solo se admiten nombres de acción, nunca URLs.
     */
    public static function redirectSeguro(?string $destino, array $permitidos, string $porDefecto): string
    {
        $destino = trim((string)$destino);
        if ($destino !== '' && in_array($destino, $permitidos, true)) {
            return $destino;
        }
        return $porDefecto;
    }
}
