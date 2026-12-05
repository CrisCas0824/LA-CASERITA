<?php
/**
 * Capturador centralizado de logs de auditoría (acciones correctas y errores).
 * Envía todos los registros directamente al log nativo del servidor (error_log() -> Apache error.log / Server Logs)
 * sin crear carpetas ni archivos dentro del proyecto.
 */
class AppLogger
{
    private static $initialized = false;
    private static $lastOutput = '';

    // Acciones de polling frecuente (cada 400-500ms) que solo se registran si dan error
    // para no inundar el log del servidor en reposo.
    private static $noisyPollingActions = [
        'pos_estado_sesion',
        'pos_escaneos_pendientes',
        'pos_validar_emparejamiento',
        'check_session',
        'notificaciones_NoLeidas',
    ];

    public static function bootstrap(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        @ini_set('log_errors', '1');

        // Capturar copia de la salida para detectar respuestas JSON exitosas o rechazadas sin alterar la salida
        @ob_start(function (string $buffer): string {
            if ($buffer !== '') {
                self::$lastOutput = substr($buffer, 0, 2048);
            }
            return $buffer;
        });

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    private static function sanitizeParams(array $data): array
    {
        $redact = [
            'password', 'pass', 'clave', 'nueva_password', 'confirmar_password',
            'csrf_token', 'token', 'mp_card_token', 'access_token', 'cvv', 'card_number'
        ];
        $clean = [];
        foreach ($data as $k => $v) {
            if (in_array(strtolower((string)$k), $redact, true)) {
                $clean[$k] = '***';
            } elseif (is_scalar($v)) {
                $str = trim((string)$v);
                $clean[$k] = mb_strlen($str) > 120 ? (mb_substr($str, 0, 120) . '...') : $str;
            } elseif (is_array($v)) {
                $clean[$k] = self::sanitizeParams($v);
            }
        }
        return $clean;
    }

    private static function summarizeResponse(?array $jsonResp): array
    {
        if ($jsonResp !== null) {
            return self::sanitizeParams($jsonResp);
        }
        $trimmed = trim(self::$lastOutput);
        if ($trimmed === '') {
            return ['tipo' => 'vacio'];
        }
        if (stripos($trimmed, '<html') !== false || stripos($trimmed, '<!doctype') !== false) {
            return ['tipo' => 'html', 'bytes' => strlen(self::$lastOutput)];
        }
        return [
            'tipo' => 'texto',
            'preview' => mb_strlen($trimmed) > 200 ? (mb_substr($trimmed, 0, 200) . '...') : $trimmed,
        ];
    }

    private static function formatKeyValueSummary(array $data): string
    {
        $parts = [];
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $parts[] = $k . '=' . json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif (is_bool($v)) {
                $parts[] = $k . '=' . ($v ? 'true' : 'false');
            } elseif ($v === null) {
                $parts[] = $k . '=null';
            } else {
                $parts[] = $k . '=' . (string)$v;
            }
        }
        return implode(', ', $parts);
    }

    public static function write(string $level, string $message, array $context = []): void
    {
        $levelUpper = strtoupper($level);
        $dateTime = date('d/m/Y - H:i:s');
        $logId = 'LOG-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $action = (string)($_GET['action'] ?? ($_POST['action'] ?? 'home'));
        $operacion = strtoupper(str_replace(['_', '-'], ' ', $action));
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'CLI'));
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '');

        $userId = $_SESSION['usuario_id'] ?? null;
        $userName = $_SESSION['usuario_nombre'] ?? ($_SESSION['nombre'] ?? null);
        $rol = $_SESSION['usuario_rol'] ?? '-';

        if ($userName !== null && $userId !== null) {
            $usuarioStr = sprintf('%s (ID: %s | %s)', (string)$userName, (string)$userId, (string)$rol);
        } elseif ($userId !== null) {
            $usuarioStr = sprintf('ID: %s (%s)', (string)$userId, (string)$rol);
        } else {
            $usuarioStr = 'anonimo (Sin sesion)';
        }

        $isOk = in_array($levelUpper, ['ACTION_OK', 'ACTION_SUCCESS', 'INFO'], true);
        $estado = $isOk ? "EXITOSO ({$levelUpper})" : "ERROR ({$levelUpper})";

        $lines = [
            '',
            'DETALLE DE OPERACION - LA CASERITA',
            '----------------------------------------',
            'ID REGISTRO: ' . $logId,
            'FECHA/HORA: ' . $dateTime,
            'USUARIO: ' . $usuarioStr,
            '',
            'DATOS DE LA OPERACION',
            '----------------------------------------',
            'OPERACION: ' . $operacion,
            'ESTADO: ' . $estado,
            'RUTA: ' . trim($method . ' ' . $uri),
            'DETALLE: ' . $message,
        ];

        if (isset($context['http_status'])) {
            $lines[] = 'CODIGO HTTP: ' . (string)$context['http_status'];
        }
        if (isset($context['class'])) {
            $lines[] = 'EXCEPCION: ' . (string)$context['class'];
        }
        if (isset($context['file'])) {
            $loc = (string)$context['file'] . (isset($context['line']) ? ':' . (string)$context['line'] : '');
            $lines[] = 'ARCHIVO: ' . $loc;
        }
        if (!empty($context['request']['get']) && is_array($context['request']['get'])) {
            $lines[] = 'PARAMETROS GET: ' . self::formatKeyValueSummary($context['request']['get']);
        }
        if (!empty($context['request']['post']) && is_array($context['request']['post'])) {
            $lines[] = 'PARAMETROS POST: ' . self::formatKeyValueSummary($context['request']['post']);
        }
        if (!empty($context['response']) && is_array($context['response'])) {
            $lines[] = 'RESPUESTA: ' . self::formatKeyValueSummary($context['response']);
        }
        if (!empty($context['trace'])) {
            $lines[] = 'TRAZA: ' . (string)$context['trace'];
        }

        // Incluir cualquier otro campo extra de contexto personalizado
        $handled = ['http_status', 'class', 'file', 'line', 'request', 'response', 'trace'];
        $extras = array_diff_key($context, array_flip($handled));
        if (!empty($extras)) {
            $lines[] = 'EXTRA: ' . self::formatKeyValueSummary($extras);
        }

        $lines[] = '----------------------------------------';
        $lines[] = 'Fin del Registro';

        // Enviar directamente al log oficial del servidor (Apache error.log en XAMPP / consola Logs en Wasmer)
        @error_log(implode("\n", $lines));
    }

    public static function handleError(int $errno, string $errstr, string $errfile, int $errline): bool
    {
        $levels = [
            E_ERROR             => 'E_ERROR',
            E_WARNING           => 'E_WARNING',
            E_PARSE             => 'E_PARSE',
            E_NOTICE            => 'E_NOTICE',
            E_CORE_ERROR        => 'E_CORE_ERROR',
            E_CORE_WARNING      => 'E_CORE_WARNING',
            E_COMPILE_ERROR     => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING   => 'E_COMPILE_WARNING',
            E_USER_ERROR        => 'E_USER_ERROR',
            E_USER_WARNING      => 'E_USER_WARNING',
            E_USER_NOTICE       => 'E_USER_NOTICE',
            E_STRICT            => 'E_STRICT',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED        => 'E_DEPRECATED',
            E_USER_DEPRECATED   => 'E_USER_DEPRECATED',
        ];
        $levelName = $levels[$errno] ?? ('ERR_' . $errno);
        self::write($levelName, $errstr, [
            'file' => $errfile,
            'line' => $errline,
        ]);

        return false;
    }

    public static function handleException(Throwable $e): void
    {
        self::write('UNCAUGHT_EXCEPTION', $e->getMessage(), [
            'class' => get_class($e),
            'file'  => $e->getFile(),
            'line'  => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);
        throw $e;
    }

    public static function handleShutdown(): void
    {
        $lastError = error_get_last();
        if ($lastError !== null) {
            $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
            if (in_array($lastError['type'], $fatalTypes, true)) {
                self::write('FATAL_ERROR', $lastError['message'], [
                    'file' => $lastError['file'],
                    'line' => $lastError['line'],
                ]);
            }
        }

        $action = (string)($_GET['action'] ?? ($_POST['action'] ?? 'home'));
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $status = (int)(http_response_code() ?: 200);
        $isNoisyPolling = in_array($action, self::$noisyPollingActions, true);

        if (self::$lastOutput === '' && ob_get_level() > 0) {
            $buffered = ob_get_contents();
            if (is_string($buffered) && $buffered !== '') {
                self::$lastOutput = substr($buffered, 0, 2048);
            }
        }

        $trimmedOut = ltrim(self::$lastOutput);
        $jsonResp = null;
        if ($trimmedOut !== '' && ($trimmedOut[0] === '{' || $trimmedOut[0] === '[')) {
            $decoded = json_decode(self::$lastOutput, true);
            if (is_array($decoded)) {
                $jsonResp = $decoded;
            }
        }

        $reqData = [
            'get'  => self::sanitizeParams($_GET ?? []),
            'post' => self::sanitizeParams($_POST ?? []),
        ];

        if (!empty($_SESSION['flash_success'])) {
            self::write('ACTION_SUCCESS', (string)$_SESSION['flash_success'], [
                'http_status' => $status,
                'request'     => $reqData,
                'response'    => self::summarizeResponse($jsonResp),
            ]);
        }
        if (!empty($_SESSION['flash_error'])) {
            self::write('FLASH_ERROR', (string)$_SESSION['flash_error'], [
                'http_status' => $status,
                'request'     => $reqData,
                'response'    => self::summarizeResponse($jsonResp),
            ]);
        }
        if (!empty($_SESSION['auth_error'])) {
            self::write('AUTH_ERROR', (string)$_SESSION['auth_error'], [
                'http_status' => $status,
                'request'     => $reqData,
                'response'    => self::summarizeResponse($jsonResp),
            ]);
        }

        if ($jsonResp !== null && !$isNoisyPolling) {
            $isJsonOk = ($jsonResp['status'] ?? '') === 'success'
                || ($jsonResp['success'] ?? null) === true
                || ($jsonResp['ok'] ?? null) === true;
            $isJsonErr = ($jsonResp['status'] ?? '') === 'error'
                || ($jsonResp['success'] ?? null) === false
                || ($jsonResp['ok'] ?? null) === false
                || $status >= 400;
            $msg = (string)($jsonResp['message'] ?? ($jsonResp['mensaje'] ?? ($isJsonOk ? 'Operación JSON exitosa' : 'Respuesta JSON')));

            if ($isJsonErr) {
                self::write('ACTION_ERROR', $msg, [
                    'http_status' => $status,
                    'request'     => $reqData,
                    'response'    => self::summarizeResponse($jsonResp),
                ]);
                return;
            }
            if ($isJsonOk) {
                self::write('ACTION_OK', $msg, [
                    'http_status' => $status,
                    'request'     => $reqData,
                    'response'    => self::summarizeResponse($jsonResp),
                ]);
                return;
            }
        }

        if ($status >= 400) {
            self::write('HTTP_' . $status, 'Respuesta HTTP de error', [
                'request'  => $reqData,
                'response' => self::summarizeResponse($jsonResp),
            ]);
            return;
        }

        if ($method === 'POST' && !$isNoisyPolling && empty($_SESSION['flash_success']) && empty($_SESSION['flash_error'])) {
            self::write('ACTION_OK', 'Acción POST procesada correctamente', [
                'http_status' => $status,
                'request'     => $reqData,
                'response'    => self::summarizeResponse($jsonResp),
            ]);
        }
    }
}
