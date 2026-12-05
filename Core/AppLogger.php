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
    private static $capturedUser = null;
    private static $businessLogged = false;

    /**
     * Registra una operacion de negocio (exito o bloqueo por regla de negocio)
     * con campos legibles estilo auditoria, evitando duplicados en shutdown.
     */
    public static function auditBusiness(string $operacion, bool $exitoso, string $detalle, array $campos = []): void
    {
        self::$businessLogged = true;
        $level = $exitoso ? 'ACTION_OK' : 'ACTION_ERROR';
        $context = [
            'business_op'     => $operacion,
            'business_fields' => $campos,
        ];
        self::write($level, $detalle, $context);
    }

    public static function captureSessionUser(): void
    {
        if (isset($_SESSION['usuario_id'])) {
            self::$capturedUser = [
                'id'     => $_SESSION['usuario_id'],
                'nombre' => $_SESSION['usuario_nombre'] ?? ($_SESSION['nombre'] ?? null),
                'rol'    => $_SESSION['usuario_rol'] ?? '-',
            ];
        }
    }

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
            'csrf_token', 'nuevo_csrf_token', 'token', 'mp_card_token', 'access_token', 'cvv', 'card_number'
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

    public static function write(string $level, string $message, array $context = []): void
    {
        $date = date('Y-m-d H:i:s');
        $action = $_GET['action'] ?? ($_POST['action'] ?? 'home');
        $method = $_SERVER['REQUEST_METHOD'] ?? 'CLI';
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $userId = $_SESSION['usuario_id'] ?? (self::$capturedUser['id'] ?? 'anon');
        $rol = $_SESSION['usuario_rol'] ?? (self::$capturedUser['rol'] ?? '-');

        $ctxStr = !empty($context)
            ? ' | ctx=' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : '';

        $line = sprintf(
            "[LaCaserita] [%s] [%s] [%s %s] [action=%s] [user=%s rol=%s] %s%s",
            $date,
            strtoupper($level),
            $method,
            $uri,
            (string)$action,
            (string)$userId,
            (string)$rol,
            $message,
            $ctxStr
        );

        // Enviar directamente al log oficial del servidor (formato lineal en Wasmer y Apache error.log)
        @error_log($line);

        // Guardar archivo .log individual en /auditoria/operaciones/ (funciona en XAMPP local y en Wasmer con volumen Storage)
        self::writeAuditLogFile($level, $message, $context, (string)$action, (string)$method, (string)$uri);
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

    private static function writeAuditLogFile(
        string $level,
        string $message,
        array $context,
        string $action,
        string $method,
        string $uri
    ): void {
        try {
            $levelUpper = strtoupper($level);
            $isOk = in_array($levelUpper, ['ACTION_OK', 'ACTION_SUCCESS', 'INFO'], true);

            $userId = $_SESSION['usuario_id'] ?? (self::$capturedUser['id'] ?? null);
            $userName = $_SESSION['usuario_nombre'] ?? ($_SESSION['nombre'] ?? (self::$capturedUser['nombre'] ?? null));
            $rol = $_SESSION['usuario_rol'] ?? (self::$capturedUser['rol'] ?? '-');

            // En exitosos/ solo registrar usuarios autenticados o acciones POST de autenticacion/registro
            // (en errores/ siempre se registra todo, incluidos anonimos)
            if ($isOk && $userId === null) {
                $publicAuthActions = ['login', 'logout', 'registro', 'registrar', 'registrar_usuario', 'recuperar_password', 'restablecer_password'];
                $isPublicAuthPost = strtoupper($method) === 'POST' && in_array(strtolower($action), $publicAuthActions, true);
                if (!$isPublicAuthPost) {
                    return;
                }
            }

            $subFolder = $isOk ? 'exitosos' : 'errores';
            $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'auditoria' . DIRECTORY_SEPARATOR . $subFolder;
            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                return;
            }

            $nowDateOnly = date('d/m/Y');
            $nowTimeOnly = date('H:i:s');
            $nowDate = $nowDateOnly . ' - ' . $nowTimeOnly;
            $shortRand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $logPrefix = $isOk ? 'LOG-EXITO-' : 'LOG-ERROR-';
            $logId = $logPrefix . date('Ymd') . '-' . $shortRand;

            $safeActionSource = !empty($context['business_op']) ? (string)$context['business_op'] : $action;
            $safeAction = preg_replace('/[^A-Za-z0-9_-]+/', '_', $safeActionSource);
            $safeAction = strtoupper(trim((string)$safeAction, '_')) ?: 'OPERACION';
            $operacion = str_replace(['_', '-'], ' ', $safeAction);

            if ($userName !== null && $userId !== null) {
                $usuarioStr = sprintf('%s (ID: %s | %s)', (string)$userName, (string)$userId, (string)$rol);
            } elseif ($userId !== null) {
                $usuarioStr = sprintf('ID: %s (%s)', (string)$userId, (string)$rol);
            } else {
                $usuarioStr = 'anonimo (Sin sesion)';
            }

            $titulo = $isOk
                ? 'REGISTRO DE OPERACION EXITOSA - ' . $operacion
                : 'REGISTRO DE ERROR - ' . $operacion . ' BLOQUEADA';
            $estado = $isOk
                ? 'COMPLETADO'
                : 'FALLIDO (BLOQUEADO POR REGLA DE NEGOCIO)';

            $lines = [
                $titulo,
                '----------------------------------------------------',
                'ID REGISTRO: ' . $logId,
                'FECHA: ' . $nowDateOnly,
                'HORA: ' . $nowTimeOnly,
                'USUARIO: ' . $usuarioStr,
                '',
                'DATOS DE LA OPERACION',
                '----------------------------------------------------',
                'OPERACION: ' . $operacion,
            ];

            // Campos estructurados de negocio (enviados por auditBusiness)
            $resumenDatos = [];
            if (!empty($context['business_fields']) && is_array($context['business_fields'])) {
                foreach ($context['business_fields'] as $etiqueta => $valor) {
                    if ($valor === null || $valor === '') {
                        $valor = 'Ninguna (NULL)';
                    } elseif (is_bool($valor)) {
                        $valor = $valor ? 'Si' : 'No';
                    } elseif (is_array($valor)) {
                        $valor = json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    }
                    $labelUpper = strtoupper((string)$etiqueta);
                    $lines[] = $labelUpper . ': ' . (string)$valor;
                    $resumenDatos[] = $labelUpper . '=' . (string)$valor;
                }
            } else {
                // Fallback limpio para acciones POST / errores sin campos personalizados
                if (!empty($context['request']['post']) && is_array($context['request']['post'])) {
                    $postLimpio = $context['request']['post'];
                    unset($postLimpio['csrf_token'], $postLimpio['action']);
                    if (!empty($postLimpio)) {
                        $postSummary = self::formatKeyValueSummary($postLimpio);
                        $lines[] = 'DATOS ENVIADOS: ' . $postSummary;
                        $resumenDatos[] = $postSummary;
                    }
                }
                if (isset($context['class'])) {
                    $lines[] = 'EXCEPCION: ' . (string)$context['class'];
                }
                if (isset($context['file'])) {
                    $loc = (string)$context['file'] . (isset($context['line']) ? ':' . (string)$context['line'] : '');
                    $lines[] = 'ARCHIVO: ' . $loc;
                }
            }

            $lines[] = 'ESTADO: ' . $estado;
            $lines[] = 'DETALLE: ' . $message;
            $lines[] = '----------------------------------------------------';
            $lines[] = 'Fin del Registro';

            $filePrefix = $isOk ? 'LOG_EXITO_' : 'LOG_ERROR_';
            // Fecha y hora primero para que el explorador siempre los ordene cronologicamente
            $fileName = sprintf('%s_%s%s_%s.log', date('Ymd_His'), $filePrefix, $safeAction, $shortRand);
            @file_put_contents($dir . DIRECTORY_SEPARATOR . $fileName, implode(PHP_EOL, $lines) . PHP_EOL);

            // Resumen mensual CSV por carpeta (separador ; para Excel en español)
            $meses = [
                '01' => 'ENE', '02' => 'FEB', '03' => 'MAR', '04' => 'ABR',
                '05' => 'MAY', '06' => 'JUN', '07' => 'JUL', '08' => 'AGO',
                '09' => 'SEP', '10' => 'OCT', '11' => 'NOV', '12' => 'DIC',
            ];
            $mesAbrev = $meses[date('m')] ?? date('m');
            $csvTag = $isOk ? 'EXITOSOS' : 'ERRORES';
            $csvPath = $dir . DIRECTORY_SEPARATOR . 'RESUMEN_MENSUAL_' . $csvTag . '_' . $mesAbrev . date('Y') . '.csv';
            $isNewCsv = !file_exists($csvPath);
            $fp = @fopen($csvPath, 'ab');
            if ($fp !== false) {
                if ($isNewCsv) {
                    fwrite($fp, "\xEF\xBB\xBF");
                    fputcsv($fp, ['ID_REGISTRO', 'FECHA', 'HORA', 'USUARIO', 'OPERACION', 'ESTADO', 'DETALLE', 'DATOS_NEGOCIO', 'ARCHIVO_LOG'], ';');
                }
                fputcsv($fp, [
                    $logId,
                    $nowDateOnly,
                    $nowTimeOnly,
                    $usuarioStr,
                    $operacion,
                    $estado,
                    $message,
                    implode(' | ', $resumenDatos),
                    $fileName,
                ], ';');
                fclose($fp);
            }
        } catch (Throwable $e) {
            // Nunca interrumpir la petición si falla la escritura del archivo
        }
    }

    public static function handleError(int $errno, string $errstr, string $errfile, int $errline): bool
    {
        // Respetar el operador @ (warnings suprimidos) y evitar auto-loguear warnings internos del logger
        if (!(error_reporting() & $errno) || $errfile === __FILE__) {
            return false;
        }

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

        if (self::$businessLogged) {
            return;
        }

        $action = (string)($_GET['action'] ?? ($_POST['action'] ?? 'home'));
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $status = (int)(http_response_code() ?: 200);
        $isNoisyPolling = in_array($action, self::$noisyPollingActions, true);

        // Nunca auditar peticiones de polling automatico salvo error 5xx del servidor
        if ($isNoisyPolling && $status < 500) {
            return;
        }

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

        $loggedSessionEvent = false;
        if ($method !== 'GET' && !empty($_SESSION['flash_success'])) {
            self::write('ACTION_SUCCESS', (string)$_SESSION['flash_success'], [
                'http_status' => $status,
                'request'     => $reqData,
                'response'    => self::summarizeResponse($jsonResp),
            ]);
            $loggedSessionEvent = true;
        }
        if ($method !== 'GET' && !empty($_SESSION['flash_error'])) {
            self::write('FLASH_ERROR', (string)$_SESSION['flash_error'], [
                'http_status' => $status,
                'request'     => $reqData,
                'response'    => self::summarizeResponse($jsonResp),
            ]);
            $loggedSessionEvent = true;
        }
        if (!empty($_SESSION['auth_error']) && ($method !== 'GET' || $status >= 400)) {
            self::write('AUTH_ERROR', (string)$_SESSION['auth_error'], [
                'http_status' => $status,
                'request'     => $reqData,
                'response'    => self::summarizeResponse($jsonResp),
            ]);
            $loggedSessionEvent = true;
        }
        if ($loggedSessionEvent) {
            return;
        }

        if ($jsonResp !== null && !$isNoisyPolling) {
            $isJsonOk = ($jsonResp['status'] ?? '') === 'success'
                || ($jsonResp['success'] ?? null) === true
                || ($jsonResp['ok'] ?? null) === true;
            $isJsonErr = ($jsonResp['status'] ?? '') === 'error'
                || ($jsonResp['success'] ?? null) === false
                || ($jsonResp['ok'] ?? null) === false
                || $status >= 400;
            $msg = (string)($jsonResp['message'] ?? ($jsonResp['mensaje'] ?? ($isJsonOk ? 'Operación procesada correctamente' : 'Operación rechazada')));

            if ($isJsonErr) {
                self::write('ACTION_ERROR', $msg, [
                    'http_status' => $status,
                    'request'     => $reqData,
                    'response'    => self::summarizeResponse($jsonResp),
                ]);
                return;
            }
            // Solo registrar JSON exitosos de operaciones reales (POST/PUT/DELETE), no lecturas GET como listar_carrito
            if ($isJsonOk && $method !== 'GET') {
                self::write('ACTION_OK', $msg, [
                    'http_status' => $status,
                    'request'     => $reqData,
                    'response'    => self::summarizeResponse($jsonResp),
                ]);
                return;
            }
        }

        if ($status >= 400) {
            // En polling de segundo plano (cada 400ms-1s) omitir 4xx repetitivos (ej. 409 caja aun no abierta);
            // registrar siempre si es error de servidor (>= 500) o si no es polling.
            if ($isNoisyPolling && $status < 500) {
                return;
            }
            $httpMsg = is_array($jsonResp)
                ? (string)($jsonResp['message'] ?? ($jsonResp['mensaje'] ?? 'Respuesta HTTP de error'))
                : 'Respuesta HTTP de error';
            self::write('HTTP_' . $status, $httpMsg, [
                'http_status' => $status,
                'request'     => $reqData,
                'response'    => self::summarizeResponse($jsonResp),
            ]);
            return;
        }

        // Solo registrar operaciones reales (POST/PUT/DELETE) o cierre de sesion (logout),
        // nunca la simple apertura de una vista GET (HOME, POS, PANEL_CAJERO, etc.)
        if (!$isNoisyPolling && empty($_SESSION['flash_success']) && empty($_SESSION['flash_error']) && empty($_SESSION['auth_error'])) {
            if ($action === 'logout') {
                self::write('ACTION_OK', 'Cierre de sesión realizado correctamente', [
                    'business_op' => 'CIERRE DE SESION',
                    'http_status' => $status,
                ]);
            } elseif (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
                self::write('ACTION_OK', 'Operación procesada correctamente', [
                    'http_status' => $status,
                    'request'     => $reqData,
                    'response'    => self::summarizeResponse($jsonResp),
                ]);
            }
        }
    }
}
