<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($pedido) || !is_array($pedido)) {
    header('Location: index.php?action=home_usuario');
    exit();
}

$detalle = isset($detalle) && is_array($detalle) ? $detalle : [];

$escapar = static function ($valor): string {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
};

$formatearMoneda = static function ($valor): string {
    return 'S/ ' . number_format((float)($valor ?? 0), 2, '.', ',');
};

$idPedido = (int)($pedido['id_pedido'] ?? 0);
$idPedidoPad = str_pad($idPedido, 5, '0', STR_PAD_LEFT);
// RONDA 17 (QA-121): la fecha/hora se muestra en hora del Peru
// (America/Lima), no en la de la computadora. Recibe: la fecha guardada.
// Devuelve: la fecha formateada en hora del Peru.
$formatearFechaPeru = static function ($valor): string {
    if (empty($valor)) return date('d/m/Y h:i A');
    try {
        $dt = new DateTimeImmutable((string)$valor, new DateTimeZone('America/Lima'));
        return $dt->format('d/m/Y h:i A');
    } catch (Exception $e) {
        return date('d/m/Y h:i A', strtotime((string)$valor));
    }
};
$fechaFmt = $formatearFechaPeru($pedido['fecha'] ?? '');
// RONDA 17 (QA-118): el ticket muestra el estado REAL del pedido (antes
// decia siempre "Aprobado", incluso para Yape, que queda "Por Verificar").
$estadoRaw = trim((string)($pedido['estado'] ?? ''));
$estadoKey = strtolower(str_replace(['_', '-'], ' ', $estadoRaw));
$estadosTicket = [
    'por verificar' => ['Por verificar', 'badge-estado-ambar', 'Tu pago con Yape queda pendiente de verificación manual.'],
    'en preparacion' => ['En preparación', 'badge-estado-verde', 'Tu pedido ya está en preparación.'],
    'pendiente' => ['Pendiente', 'badge-estado-ambar', 'Tu compra ya está registrada. La tienda aún no prepara tu pedido.'],
    'en camino' => ['En camino', 'badge-estado-verde', 'Tu pedido ya va en camino.'],
    'listo para recojo' => ['Listo para recojo', 'badge-estado-verde', 'Tu pedido está listo para recoger en tienda.'],
    'entregado' => ['Entregado', 'badge-estado-verde', 'Tu pedido fue entregado.'],
    'cancelado' => ['Cancelado', 'badge-estado-rojo', 'Este pedido fue cancelado.'],
];
$estadoTicket = $estadosTicket[$estadoKey] ?? [($estadoRaw !== '' ? $estadoRaw : 'Confirmado'), 'badge-estado-verde', ''];
$tipoEntrega = !empty($pedido['tipo_entrega']) ? ucfirst((string)$pedido['tipo_entrega']) : 'Delivery';
$numeroComprobante = !empty($pedido['numero_comprobante']) ? $pedido['numero_comprobante'] : ('B001-' . str_pad($idPedido, 8, '0', STR_PAD_LEFT));
$subtotalMonto = (float)($pedido['subtotal'] ?? 0);
$costoEnvioMonto = (float)($pedido['costo_envio'] ?? 0);
$totalMonto = (float)($pedido['total'] ?? ($subtotalMonto + $costoEnvioMonto));
require_once __DIR__ . '/../../Core/IgvHelper.php';
$desgloseIgv = IgvHelper::calcularDesglose($detalle);
$opGravadaMonto = $desgloseIgv['op_gravada'];
$opExoneradaMonto = $desgloseIgv['op_exonerada'];
$igvMonto = $desgloseIgv['igv'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido Confirmado #<?= $idPedidoPad; ?> — Tienda La Caserita</title>
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="stylesheet" href="Styles/global.css?v=90">
    <link rel="stylesheet" href="Styles/styles-pedido_confirmado.css?v=90">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <main class="container">
        <!-- RONDA 17 (QA-118): la confirmacion es un TICKET DIGITAL: cabecera
             con el numero de pedido, linea de corte (perforada), datos,
             productos, totales y pie. El mismo ticket llega al correo. -->
        <div class="ticket">
            <!-- RONDA 19 (QA-127): el logo y el nombre van DENTRO del ticket,
                 no fuera (antes estaban sobre la boleta, en el fondo). -->
            <div class="brand-header">
                <a href="index.php?action=home_usuario" class="brand">
                    <img src="Images/logo_backup.png" alt="La Caserita" class="brand-logo">
                    <span class="brand-title">La Caserita</span>
                </a>
            </div>
            <div class="ticket-head">
                <div class="success-icon-container">
                    <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <h2 class="confirm-title">¡Pedido Confirmado con Éxito!</h2>
                <p class="ticket-eyebrow">Ticket digital</p>
                <div class="ticket-order">#<?= $idPedidoPad; ?></div>
                <p class="ticket-date"><?= $escapar($fechaFmt); ?> · Hora del Perú</p>
                <span class="badge-estado <?= $escapar($estadoTicket[1]); ?>"><?= $escapar($estadoTicket[0]); ?></span>
                <?php if ($estadoTicket[2] !== ''): ?>
                <p class="ticket-estado-nota"><?= $escapar($estadoTicket[2]); ?></p>
                <?php endif; ?>
            </div>

            <div class="ticket-tear" aria-hidden="true"></div>

            <div class="ticket-body">
                <div class="ticket-row">
                    <span class="ticket-label">Comprobante:</span>
                    <span class="ticket-value badge-comprobante"><?= $escapar($numeroComprobante); ?></span>
                </div>
                <div class="ticket-row">
                    <span class="ticket-label">Método de pago:</span>
                    <span class="ticket-value"><?= $escapar($pedido['metodo_pago'] ?? 'Pago Electrónico'); ?></span>
                </div>
                <div class="ticket-row">
                    <span class="ticket-label">Modalidad:</span>
                    <!-- RONDA 23 (QA-132): sin icono emoji en la modalidad (el usuario no quiere esos iconos). -->
                    <span class="ticket-value"><?= $tipoEntrega === 'Delivery' ? 'Delivery a Domicilio' : 'Recojo en Tienda'; ?></span>
                </div>
                <?php if (strtolower($pedido['tipo_entrega'] ?? '') === 'delivery'): ?>
                    <div class="ticket-row">
                        <span class="ticket-label">Dirección:</span>
                        <span class="ticket-value address-highlight">
                            <?= $escapar(implode(', ', array_filter([
                                $pedido['calle'] ?? '',
                                $pedido['distrito'] ?? '',
                                // RONDA 25 (QA-140): provincia/departamento fijos.
                                'Chiclayo',
                                'Lambayeque'
                            ]))); ?>
                        </span>
                    </div>
                    <?php if (!empty($pedido['referencia'])): ?>
                        <div class="ticket-row">
                            <span class="ticket-label">Referencia:</span>
                            <span class="ticket-value"><?= $escapar($pedido['referencia']); ?></span>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="ticket-row">
                        <span class="ticket-label">Lugar de recojo:</span>
                        <span class="ticket-value">Av. Grau #156, Chiclayo - Lambayeque</span>
                    </div>
                <?php endif; ?>
                <?php
                    $notasLimpia = preg_replace('/\[Pago[^\]]+\]/i', '', $pedido['observacion'] ?? '');
                    $notasLimpia = preg_replace('/\[Tarjeta[^\]]+\]/i', '', $notasLimpia);
                    $notasLimpia = preg_replace('/\[Cancelación[^\]]*\]/iu', '', $notasLimpia);
                    $notasLimpia = preg_replace('/\[Rechazo comprobante[^\]]*\]/iu', '', $notasLimpia);
                    $notasLimpia = trim(preg_replace('/^\s*\|\s*|\s*\|\s*$/', '', trim($notasLimpia)));
                    $notasLimpia = trim(preg_replace('/\s*\|\s*\|\s*/', ' | ', $notasLimpia));
                ?>
                <?php if (!empty($notasLimpia)): ?>
                    <div class="ticket-row">
                        <span class="ticket-label">Notas:</span>
                        <span class="ticket-value obs-text">"<?= $escapar($notasLimpia); ?>"</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ticket-tear" aria-hidden="true"></div>

            <section class="items-section">
                <h3>Productos solicitados (<?= count($detalle); ?> <?= count($detalle) === 1 ? 'ítem' : 'ítems'; ?>)</h3>
                <div class="items-list">
                    <?php foreach ($detalle as $item):
                        $cant = (float)($item['cantidad'] ?? 1);
                        $precioU = (float)($item['precio_unitario'] ?? 0);
                        $subt = (float)($item['subtotal'] ?? ($cant * $precioU));
                        $und = strtolower($item['unidad_medida'] ?? 'und.');
                        if ($und === 'kg') { $und = 'kg'; }
                        $img = !empty($item['imagen']) ? $item['imagen'] : 'Images/logo_backup.png';
                    ?>
                        <div class="item-row">
                            <img class="item-image" src="<?= $escapar($img); ?>" alt="<?= $escapar($item['titulo'] ?? $item['titulo_producto'] ?? 'Producto'); ?>" onerror="this.onerror=null;this.src='Images/logo_backup.png'">
                            <div class="item-details">
                                <div class="item-title"><?= $escapar($item['titulo'] ?? $item['titulo_producto'] ?? 'Producto'); ?></div>
                                <div class="item-meta">
                                    <?= $cant; ?> <?= $und; ?> &times; <?= $formatearMoneda($precioU); ?>
                                </div>
                            </div>
                            <div class="item-price-block">
                                <span class="item-subtotal"><?= $formatearMoneda($subt); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-block">
                    <div class="summary-row">
                        <span class="info-label">Op. Gravada:</span>
                        <span class="info-value"><?= $formatearMoneda($opGravadaMonto); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="info-label">Op. Exonerada:</span>
                        <span class="info-value"><?= $formatearMoneda($opExoneradaMonto); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="info-label">I.G.V. (18%):</span>
                        <span class="info-value"><?= $formatearMoneda($igvMonto); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="info-label">Costo de envío:</span>
                        <span class="info-value"><?= $costoEnvioMonto > 0 ? $formatearMoneda($costoEnvioMonto) : 'S/ 0.00 (Gratis)'; ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total Pagado:</span>
                        <span class="total-monto"><?= $formatearMoneda($totalMonto); ?></span>
                    </div>
                </div>
            </section>

            <div class="ticket-foot">
                <p class="ticket-gracias">¡Gracias por tu compra!</p>
                <p>Tienda La Caserita · Av. Grau #156, Chiclayo - Lambayeque</p>
                <p>Este ticket también llegó a tu correo.</p>
            </div>
        </div>

        <!-- Botones de Acción -->
        <div class="actions-group no-print">
            <a href="index.php?action=home_usuario" class="btn btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
                <span>Volver a comprar</span>
            </a>
            <a href="index.php?action=mi_cuenta" class="btn btn-secondary">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <span>Mis pedidos</span>
            </a>
        </div>
    </main>
</body>
</html>
