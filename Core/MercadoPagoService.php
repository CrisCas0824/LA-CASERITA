<?php
/**
 * Servicio de Integración con Mercado Pago
 * La Caserita
 */
class MercadoPagoService
{
    private $publicKey;
    private $accessToken;
    private $sandbox;
    private $currencyId;
    private $webhookSecret;

    public function __construct()
    {
        $configFile = __DIR__ . '/../Config/mercadopago.php';
        $config = is_file($configFile) ? require $configFile : [];

        $this->publicKey   = $config['public_key'] ?? '';
        $this->accessToken = $config['access_token'] ?? '';
        $this->sandbox     = !empty($config['sandbox']);
        $this->currencyId  = $config['currency_id'] ?? 'PEN';
        // secreto para verificar la firma de los webhooks (MP_WEBHOOK_SECRET).
        $this->webhookSecret = $config['webhook_secret'] ?? '';
    }

    public function getPublicKey(): string
    {
        return $this->publicKey;
    }

    public function getCurrencyId(): string
    {
        return $this->currencyId;
    }

    /*
*
     * verifica la firma HMAC-SHA256 de un webhook de MercadoPago.
     * Cabeceras: x-signature: "ts=<ts>,v1=<firma>" y x-request-id.
     * Manifiesto firmado: "id:<data.id>;request-id:<x-request-id>;ts:<ts>;".
     * Sin secreto configurado la verificacion falla (fail-closed): hay que
     * dar de alta el secreto en el panel de MercadoPago y en MP_WEBHOOK_SECRET.
*/
    public function verificarFirmaWebhook(string $dataId, string $requestId, string $signatureHeader): bool
    {
        if ($this->webhookSecret === '' || $dataId === '' || $requestId === '' || $signatureHeader === '') {
            return false;
        }
        $ts = '';
        $v1 = '';
        foreach (explode(',', $signatureHeader) as $parte) {
            $parte = trim($parte);
            if (str_starts_with($parte, 'ts=')) {
                $ts = substr($parte, 3);
            } elseif (str_starts_with($parte, 'v1=')) {
                $v1 = substr($parte, 3);
            }
        }
        if ($ts === '' || $v1 === '') {
            return false;
        }
        $manifiesto = 'id:' . $dataId . ';request-id:' . $requestId . ';ts:' . $ts . ';';
        $esperada = hash_hmac('sha256', $manifiesto, $this->webhookSecret);
        return hash_equals($esperada, $v1);
    }

    public function isSandbox(): bool
    {
        return $this->sandbox;
    }

    /*
*
     * / valida que las claves de
     * MercadoPago esten presentes en el .env. NO se valida por prefijo:
     * la documentacion oficial de MercadoPago dice que el Access Token de
     * PRUEBA tambien empieza por APP_USR- (igual que el de produccion);
     * el prefijo NO distingue el modo. El modo se distingue por la pagina
     * de donde se copiaron las claves ("Credenciales de prueba" o
     * "Credenciales de produccion"). La validacion por prefijo ( )
     * marcaba como malas las claves de prueba correctas y se elimino.
     * Toma: nada (usa la configuracion del .env). Devuelve: sandbox, si
     * cada clave esta presente, si coinciden (ambas presentes) y un
     * mensaje claro cuando falta alguna ('' si todo esta bien).
*/
    public function validarConfiguracion(): array
    {
        $pkOk = $this->publicKey !== '';
        $atOk = $this->accessToken !== '';
        $mensaje = '';
        if (!$pkOk || !$atOk) {
            $mensaje = 'Faltan las claves de MercadoPago en el .env (MP_PUBLIC_KEY / MP_ACCESS_TOKEN).';
        }
        return [
            'sandbox' => $this->sandbox,
            'public_key_ok' => $pkOk,
            'access_token_ok' => $atOk,
            'coincide' => $pkOk && $atOk,
            'mensaje' => $mensaje,
        ];
    }

    /**
     * Construye la URL base actual del proyecto (ej: http://localhost/clonacion%20harol/CALIDAD-DE-SOFTWARE---LA-CASERITA/)
     */
    public function getBaseUrl(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $dir = str_replace('\\', '/', dirname($script));
        if ($dir === '/' || $dir === '.') {
            $dir = '';
        }
        return $protocol . $host . $dir . '/';
    }

    /**
     * Crear Preferencia de Pago en Mercado Pago
     */
    public function crearPreferencia(
        string $codigoPedido,
        array $productos,
        float $costoEnvio,
        array $cliente,
        string $tipoEntrega = 'delivery'
    ): array {
        $items = [];

        foreach ($productos as $p) {
            $titulo = !empty($p['titulo']) ? $p['titulo'] : (!empty($p['titulo_producto']) ? $p['titulo_producto'] : 'Producto');
            $cantidad = isset($p['cantidad']) ? (int)$p['cantidad'] : 1;
            $precio = isset($p['precio']) ? (float)$p['precio'] : (!empty($p['precio_unitario']) ? (float)$p['precio_unitario'] : 0.00);

            if ($cantidad <= 0 || $precio <= 0) {
                continue;
            }

            $items[] = [
                'id'          => (string)($p['id_producto'] ?? '0'),
                'title'       => mb_substr($titulo, 0, 120),
                'description' => 'Compra en La Caserita',
                'quantity'    => $cantidad,
                'unit_price'  => round($precio, 2),
                'currency_id' => $this->currencyId
            ];
        }

        if ($tipoEnvioCosto = (float)$costoEnvio) {
            if ($tipoEnvioCosto > 0 && $tipoEntrega === 'delivery') {
                $items[] = [
                    'id'          => 'envio_delivery',
                    'title'       => 'Costo de Envío a Domicilio',
                    'description' => 'Servicio de entrega local',
                    'quantity'    => 1,
                    'unit_price'  => round($tipoEnvioCosto, 2),
                    'currency_id' => $this->currencyId
                ];
            }
        }

        $nombre = !empty($cliente['nombre']) ? trim($cliente['nombre']) : 'Cliente';
        $apellido = !empty($cliente['apellido']) ? trim($cliente['apellido']) : '';
        $email = !empty($cliente['correo']) ? trim($cliente['correo']) : 'cliente@lacaserita.com';

        $baseUrl = $this->getBaseUrl();

        $payload = [
            'items' => $items,
            'payer' => [
                'name'    => $nombre,
                'surname' => $apellido,
                'email'   => $email,
                'phone'   => [
                    'number' => !empty($cliente['telefono']) ? preg_replace('/\D/', '', $cliente['telefono']) : '999999999'
                ]
            ],
            'back_urls' => [
                'success' => $baseUrl . 'index.php?action=mercadopago_retorno',
                'failure' => $baseUrl . 'index.php?action=mercadopago_retorno',
                'pending' => $baseUrl . 'index.php?action=mercadopago_retorno'
            ],
            'external_reference'   => $codigoPedido,
            'statement_descriptor' => 'LA CASERITA',
            // el webhook es la via de confirmacion; el retorno del
            // navegador solo redirige y nunca aprueba por si mismo.
            'notification_url'     => $baseUrl . 'index.php?action=mercadopago_webhook'
        ];

        $ch = curl_init('https://api.mercadopago.com/checkout/preferences');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            throw new Exception("Error de conexión con Mercado Pago: " . $curlError);
        }

        $data = json_decode($response, true);

        if ($httpCode !== 200 && $httpCode !== 201) {
            $msg = $data['message'] ?? 'No se pudo crear la preferencia de pago en Mercado Pago.';
            throw new Exception("Mercado Pago error ({$httpCode}): " . $msg);
        }

        return [
            'success'            => true,
            'preference_id'      => $data['id'] ?? '',
            'init_point'         => $data['init_point'] ?? '',
            'sandbox_init_point' => $data['sandbox_init_point'] ?? ($data['init_point'] ?? ''),
            'checkout_url'       => $this->sandbox ? ($data['sandbox_init_point'] ?? $data['init_point']) : $data['init_point']
        ];
    }

    /**
     * Consultar estado del pago por ID de Pago
     */
    public function consultarPago(string $paymentId): ?array
    {
        if (empty($paymentId)) {
            return null;
        }

        $ch = curl_init('https://api.mercadopago.com/v1/payments/' . urlencode($paymentId));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            return json_decode($response, true);
        }

        return null;
    }

    /**
     * Cobra directamente usando el card_token generado en el formulario del checkout (Checkout API /v1/payments).
     */
    public function crearPagoConToken(
        string $token,
        float $monto,
        string $codigoPedido,
        string $correoCliente,
        string $marcaTarjeta = '',
        string $descripcion = 'Compra en Tienda La Caserita',
        int $installments = 1
    ): array {
        $check = $this->validarConfiguracion();
        if (empty($check['coincide'])) {
            throw new Exception($check['mensaje'] ?: 'Faltan las claves de Mercado Pago.');
        }

        $marcaNorm = strtolower(trim($marcaTarjeta));
        $mapMarca = [
            'mastercard'       => 'master',
            'master'           => 'master',
            'visa'             => 'visa',
            'amex'             => 'amex',
            'american express' => 'amex',
            'diners'           => 'diners',
            'diners club'      => 'diners',
        ];
        $paymentMethodId = $mapMarca[$marcaNorm] ?? '';

        $payload = [
            'transaction_amount' => round($monto, 2),
            'token'              => $token,
            'description'        => $descripcion,
            'installments'       => max(1, $installments),
            'external_reference' => $codigoPedido,
            'payer'              => [
                'email' => filter_var($correoCliente, FILTER_VALIDATE_EMAIL) ? $correoCliente : 'cliente@lacaserita.com',
            ],
        ];
        if ($paymentMethodId !== '') {
            $payload['payment_method_id'] = $paymentMethodId;
        }

        $idempotencyKey = $codigoPedido . '-' . substr(hash('sha256', $token), 0, 12);

        $ch = curl_init('https://api.mercadopago.com/v1/payments');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken,
            'Content-Type: application/json',
            'X-Idempotency-Key: ' . $idempotencyKey,
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 25);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            throw new Exception('Error cURL al procesar el pago con Mercado Pago: ' . $curlError);
        }

        $data = json_decode((string)$response, true);
        if (!is_array($data) || ($httpCode !== 200 && $httpCode !== 201)) {
            $msgApi = $data['message'] ?? ($data['cause'][0]['description'] ?? 'No se pudo procesar el pago con la tarjeta.');
            throw new Exception('Mercado Pago (' . $httpCode . '): ' . $msgApi);
        }

        return $data;
    }
}
