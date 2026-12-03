<?php
/**
 * Partial: lista de pedidos del usuario (pagina completa standalone).
 *
 * Lo incluye ControllerPedido::listarPedidosUsuario()
 * (Controllers/controllersPedido.php) en la rama NO-AJAX, desde
 * index.php?action=listar_pedidos_usuario. La rama AJAX devuelve JSON
 * antes, por eso este archivo solo se usa en navegacion normal.
 *
 * Variables que recibe del controlador:
 *   $pedidos   : array de Models/pedidoModel.php::getPedidosByUsuario(),
 *                con los campos EXACTOS: id_pedido, total, estado,
 *                tipo_entrega, observacion, fecha, leido_cliente,
 *                metodo_pago (nombre), distrito, calle, referencia.
 *                RONDA 25 (QA-140): sin departamento/provincia (fijos:
 *                Chiclayo, Lambayeque).
 *   $idUsuario : (int) id del usuario en sesion.
 *
 * Aspecto: el mismo de "Mi cuenta" (Views/Cuenta/mi_cuenta.php):
 * misma cabecera .cuenta-header, misma tarjeta .cuenta-content,
 * misma tabla .pedidos-table y mismos estados .pedido-estado-*.
 * Los filtros (buscador, fecha, estado) los mueve Scripts/cuenta.js,
 * que ya se carga al final de esta pagina; no hace falta JS nuevo.
 *
 * Sin modales en este partial, por lo que no lleva boton de cierre X.
 *
 * La observacion del pedido NO se muestra en la lista: el detalle
 * (Views/Cuenta/detalle_pedido.php) ya la muestra limpia de las
 * etiquetas internas [Pago ...] / [Tarjeta ...]; aqui solo se usa
 * la direccion de entrega (calle, distrito, referencia, mas
 * "Chiclayo, Lambayeque" fijos) cuando el pedido es delivery.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?action=login');
    exit();
}

$pedidos = isset($pedidos) && is_array($pedidos)
    ? $pedidos
    : [];

$idUsuario = isset($idUsuario)
    ? (int)$idUsuario
    : (int)($_SESSION['usuario_id'] ?? 0);

if (!function_exists('escaparPedidos')) {
    function escaparPedidos($valor)
    {
        return htmlspecialchars(
            (string)$valor,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

if (!function_exists('fechaPedidoLista')) {
    function fechaPedidoLista($fecha)
    {
        if (empty($fecha)) {
            return 'Sin fecha';
        }

        $timestamp = strtotime($fecha);

        if (!$timestamp) {
            return (string)$fecha;
        }

        return date('d/m/Y H:i', $timestamp);
    }
}

if (!function_exists('claseEstadoPedidos')) {
    function claseEstadoPedidos($estado)
    {
        $st = strtolower(
            str_replace(' ', '_', trim((string)$estado))
        );

        $clases = [
            'pendiente'         => 'pedido-estado-pendiente',
            'por_verificar'     => 'pedido-estado-pendiente',
            'confirmado'        => 'pedido-estado-confirmado',
            'en_preparacion'    => 'pedido-estado-en_preparacion',
            'listo_para_recojo' => 'pedido-estado-listo_para_recojo',
            'listo_recojo'      => 'pedido-estado-listo_para_recojo',
            'asignado'          => 'pedido-estado-asignado',
            'en_camino'         => 'pedido-estado-en_camino',
            'en_ruta'           => 'pedido-estado-en_camino',
            'entregado'         => 'pedido-estado-entregado',
            'cancelado'         => 'pedido-estado-cancelado',
            'fallido'           => 'pedido-estado-cancelado',
        ];

        return $clases[$st] ?? ('pedido-estado-' . $st);
    }
}

if (!function_exists('textoEstadoPedidos')) {
    function textoEstadoPedidos($estado)
    {
        $st = strtolower(
            str_replace(' ', '_', trim((string)$estado))
        );

        $textos = [
            'pendiente'         => 'Pendiente',
            'por_verificar'     => 'Por Verificar',
            'confirmado'        => 'Confirmado',
            'en_preparacion'    => 'En Preparación',
            'listo_para_recojo' => 'Listo para Recojo',
            'listo_recojo'      => 'Listo para Recojo',
            'asignado'          => 'Asignado',
            'en_camino'         => 'En Camino',
            'en_ruta'           => 'En Camino',
            'entregado'         => 'Entregado',
            'cancelado'         => 'Cancelado',
        ];

        return $textos[$st] ?? ucfirst(str_replace('_', ' ', $st));
    }
}

if (!function_exists('direccionPedidoLista')) {
    function direccionPedidoLista($pedido)
    {
        $partes = array_filter([
            trim((string)($pedido['calle'] ?? '')),
            trim((string)($pedido['distrito'] ?? '')),
            // RONDA 25 (QA-140): provincia/departamento fijos.
            'Chiclayo',
            'Lambayeque',
        ]);

        $direccion = implode(', ', $partes);

        $referencia = trim((string)($pedido['referencia'] ?? ''));

        if ($referencia !== '') {
            $direccion .= ($direccion !== '' ? ' — ' : '')
                . 'Ref.: ' . $referencia;
        }

        return $direccion;
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <!-- La Caserita — versión corregida v5 — 2026-11-06 — Rondas 1-5 (ver VERSION.txt en la raíz) -->
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Mis pedidos — La Caserita</title>

    <link
        rel="icon"
        type="image/png"
        href="Images/logo_backup.png?v=90">
        <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">

    <link
        rel="stylesheet"
        href="Styles/global.css?v=90">

    <link
        rel="stylesheet"
        href="Styles/styles-cuenta.css?v=90">
</head>

<body>

    <header class="cuenta-header">
        <div class="cuenta-header-container">
            <div class="cuenta-header-left">
                <a href="index.php?action=home_usuario" class="cuenta-brand" title="Volver a la tienda">
                    <div class="cuenta-brand-icon">
                        <img src="Images/logo_backup.png" alt="La Caserita" onerror="this.onerror=null;this.src='Images/logo.png';">
                    </div>
                    <span class="cuenta-brand-name">La Caserita</span>
                </a>
            </div>

            <div class="cuenta-header-center">
                <h1 class="cuenta-header-title">Mis pedidos</h1>
            </div>

            <div class="cuenta-header-right"></div>
        </div>
    </header>

    <main class="cuenta-page">

        <div style="margin-bottom: 20px;">
            <a href="index.php?action=mi_cuenta" class="link-volver">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Volver a Mi cuenta
            </a>
        </div>

        <section class="cuenta-content">

            <div class="cuenta-section-header">

                <div>
                    <span class="cuenta-section-eyebrow">
                        Actividad
                    </span>

                    <h2>Historial de compras</h2>

                    <p>
                        Consulta el estado y los detalles de tus pedidos.
                    </p>
                </div>

                <div class="cuenta-count-badge">
                    <?= count($pedidos); ?>
                    <?= count($pedidos) === 1
                        ? 'pedido'
                        : 'pedidos'; ?>
                </div>

            </div>

            <?php if (!empty($pedidos)): ?>

                <div class="pedidos-toolbar">
                    <div class="pedidos-search-box">
                        <input type="text" id="busquedaPedidos" placeholder="Buscar por N° de pedido (ej. 30), total o método..." autocomplete="off">
                    </div>
                    <div class="pedidos-filters-container">
                        <div class="pedidos-filter-box date-filter">
                            <input type="date" id="filtroFechaPedidos" title="Filtrar por fecha">
                        </div>
                        <div class="pedidos-filter-box">
                            <select id="filtroEstadoPedidos" title="Filtrar por estado">
                                <option value="todos">Todos los estados</option>
                                <option value="pendiente">Pendiente</option>
                                <option value="por_verificar">Por verificar</option>
                                <option value="en_preparacion">En preparación</option>
                                <option value="en_camino">En camino</option>
                                <option value="entregado">Entregado</option>
                                <option value="cancelado">Cancelado</option>
                            </select>
                        </div>
                        <button type="button" id="btnLimpiarFiltrosPedidos" class="btn-limpiar-filtros" title="Restablecer filtros">
                            Limpiar
                        </button>
                    </div>
                </div>

                <div class="table-responsive pedidos-table-container">
                    <table class="pedidos-table" id="tablaMisPedidos">
                        <thead>
                            <tr>
                                <th>N° Pedido</th>
                                <th>Fecha</th>
                                <th>Tipo Entrega</th>
                                <th>Pago</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pedidos as $pedido): ?>
                                <?php
                                    $rawEst = strtolower(trim((string)($pedido['estado'] ?? 'pendiente')));
                                    $rawDt = !empty($pedido['fecha']) ? date('Y-m-d', strtotime($pedido['fecha'])) : '';
                                    $esNoLeido = ((int)($pedido['leido_cliente'] ?? 0) === 0);
                                    $esDelivery = strtolower(trim((string)($pedido['tipo_entrega'] ?? ''))) === 'delivery';
                                    $direccionPedido = $esDelivery ? direccionPedidoLista($pedido) : '';
                                ?>
                                <tr class="pedido-row"
                                    data-id="<?= (int)$pedido['id_pedido']; ?>"
                                    data-estado="<?= escaparPedidos($rawEst); ?>"
                                    data-fecha="<?= $rawDt; ?>"
                                    data-leido="<?= $esNoLeido ? '0' : '1'; ?>">
                                    <td data-label="N° Pedido" class="pedido-id-cell">
                                        <span class="pedido-id-text font-weight-bold">
                                            #<?= str_pad((int)$pedido['id_pedido'], 5, '0', STR_PAD_LEFT); ?>
                                        </span>
                                        <?php if ($esNoLeido): ?>
                                            <br><span class="notif-pill-nuevo" style="background:#dcfce7;color:#15803d;font-size:0.68rem;font-weight:700;padding:2px 7px;border-radius:10px;border:1px solid #86efac;letter-spacing:0.3px;">Nuevo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Fecha" class="pedido-fecha-cell">
                                        <span class="pedido-fecha">
                                            <?= escaparPedidos(fechaPedidoLista($pedido['fecha'] ?? '')); ?>
                                        </span>
                                    </td>
                                    <td class="pedido-fecha-raw" style="display:none;" data-raw-date="<?= $rawDt; ?>"></td>
                                    <td data-label="Entrega" class="pedido-entrega-cell">
                                        <span class="badge-tipo-entrega">
                                            <?= ucfirst(escaparPedidos($pedido['tipo_entrega'] ?? 'Delivery')); ?>
                                        </span>
                                        <?php if ($esDelivery && $direccionPedido !== ''): ?>
                                            <br><small><?= escaparPedidos($direccionPedido); ?></small>
                                        <?php elseif (!$esDelivery): ?>
                                            <br><small>Recojo en tienda</small>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Pago" class="pedido-pago-cell">
                                        <span class="badge-metodo-pago">
                                            <?= escaparPedidos($pedido['metodo_pago'] ?? 'No especificado'); ?>
                                        </span>
                                    </td>
                                    <td data-label="Total" class="pedido-total-cell">
                                        <span class="pedido-total font-weight-bold">
                                            S/ <?= number_format((float)($pedido['total'] ?? 0), 2); ?>
                                        </span>
                                    </td>
                                    <td data-label="Estado" class="pedido-estado-cell">
                                        <span class="pedido-estado <?= claseEstadoPedidos($pedido['estado'] ?? 'pendiente'); ?>">
                                            <?= escaparPedidos(textoEstadoPedidos($pedido['estado'] ?? 'pendiente')); ?>
                                        </span>
                                    </td>
                                    <td data-label="Acciones" class="pedido-acciones-cell text-center">
                                        <a class="pedido-btn-detalle-texto" href="index.php?action=detalle_pedido_usuario&id=<?= (int)$pedido['id_pedido']; ?>">
                                            Ver detalle
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="noResultsPedidosRow" style="display: none;">
                                <td colspan="7" class="text-center" style="padding: 38px 20px; color: #64748b; font-size: 0.95rem; background: #f8fafc;">
                                    No se encontraron pedidos que coincidan con los filtros aplicados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <div class="cuenta-empty-state">

                    <div class="cuenta-empty-icon">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="54"
                            height="54"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5">
                            <path
                                d="M6 2L3 6v14a2 2 0 0 0
                                   2 2h14a2 2 0 0 0
                                   2-2V6l-3-4z"></path>

                            <line
                                x1="3"
                                y1="6"
                                x2="21"
                                y2="6"></line>

                            <path
                                d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                    </div>

                    <h3>Aún no tienes pedidos</h3>

                    <p>
                        Cuando realices una compra, aparecerá aquí
                        junto con su estado y sus detalles.
                    </p>

                    <a
                        href="index.php?action=home_usuario"
                        class="cuenta-primary-link">
                        Ir a comprar
                    </a>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <?php include 'Views/Home/partials/footer.php'; ?>

    <script src="Scripts/cuenta.js?v=90"></script>

</body>

</html>
