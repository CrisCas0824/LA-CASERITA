<?php
// Ronda 27 (QA-157): pagina de Zonas de Delivery.
// Los distritos y costos se leen de distrito_delivery (solo los activos),
// asi la pagina siempre muestra los precios reales del checkout. Si la BD
// no responde, se muestra la lista fija de los 5 distritos actuales.
// No usa modelos: solo sesion (para el header) y una consulta de lectura.
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$usuario = $_SESSION['usuario_nombre'] ?? null;
$esAdmin = (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'admin');
$rutaInicio = $esAdmin ? 'index.php?action=home_admin' : 'index.php?action=home_usuario';

// Distritos con delivery: de la BD (activos, en su orden), con respaldo fijo.
$distritos = [];
try {
    require_once __DIR__ . '/../../Core/dataBase.php';
    $pdoZonas = (new DataBase())->getConnection();
    $stmtZonas = $pdoZonas->query("SELECT nombre, costo_delivery FROM distrito_delivery WHERE activo = 1 ORDER BY orden, id_distrito");
    $distritos = $stmtZonas->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $distritos = [];
}
if (empty($distritos)) {
    // Respaldo: los 5 distritos activos (Ronda 25, QA-139).
    $distritos = [
        ['nombre' => 'Chiclayo Centro', 'costo_delivery' => '5.00'],
        ['nombre' => 'La Victoria', 'costo_delivery' => '7.00'],
        ['nombre' => 'José Leonardo Ortiz', 'costo_delivery' => '8.00'],
        ['nombre' => 'Pimentel', 'costo_delivery' => '12.00'],
        ['nombre' => 'Santa Victoria', 'costo_delivery' => '6.00'],
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zonas de Delivery - La Caserita</title>
    <meta name="description" content="Zonas de delivery de La Caserita Minimarket en Chiclayo: distritos atendidos, costo de envío y horarios de entrega.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="Styles/global.css?v=90">
    <link rel="stylesheet" href="Styles/styles-home.css?v=90">
    <link rel="stylesheet" href="Styles/styles-carrito.css?v=90">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="Styles/Vistas/Home/paginas_ayuda.css?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
</head>
<body class="<?= in_array($_SESSION['usuario_rol'] ?? '', ['admin', 'cajero', 'repartidor'], true) ? 'role-staff' : ''; ?>">
    <?php include __DIR__ . '/partials/mobile_sidebar.php'; ?>

    <!-- Encabezado Principal Completo (Tier 1 + Tier 2 + Notificaciones Drawer) -->
    <?php include __DIR__ . '/partials/header_principal.php'; ?>

    <main class="categoria-vista-main">
        <div class="categoria-vista-container">
            <article class="ayuda-pagina">
                <a class="ayuda-volver" href="<?= htmlspecialchars($rutaInicio); ?>">&larr; Volver a la tienda</a>

                <h1>Zonas de Delivery</h1>
                <p class="ayuda-fecha">Última actualización: 8 de noviembre de 2026</p>
                <p class="ayuda-intro">Atendemos con reparto a domicilio en los siguientes distritos de Chiclayo. El costo del delivery se calcula según el distrito de entrega y se muestra antes de confirmar el pago.</p>

                <h2>Distritos y costos de envío</h2>
                <table class="ayuda-tabla-zonas">
                    <thead>
                        <tr>
                            <th>Distrito</th>
                            <th class="ayuda-costo">Costo de delivery</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($distritos as $d): ?>
                        <tr>
                            <td><?= htmlspecialchars($d['nombre']); ?></td>
                            <td class="ayuda-costo">S/ <?= number_format((float)$d['costo_delivery'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="ayuda-nota">Los costos corresponden a un solo pedido, sin importar la cantidad de productos.</p>

                <h2>Horario de entregas</h2>
                <p>Lunes a Domingo de 7:00 AM a 10:00 PM, ininterrumpido.</p>
                <p>El delivery express del barrio llega en un promedio de 25 a 45 minutos dentro de la zona de cobertura.</p>

                <h2>Si no hay nadie para recibir el pedido</h2>
                <p>Si no hay nadie para recibir el pedido en la dirección indicada, el repartidor intentará comunicarse contigo; si no es posible concretar la entrega, el pedido regresa a tienda y deberás coordinar una nueva entrega.</p>

                <div class="ayuda-contacto">
                    <p><strong>¿Tienes dudas?</strong> Escríbenos o llámanos y con gusto te atendemos.</p>
                    <p>La Caserita Minimarket — Av. Grau #156, Chiclayo - Perú</p>
                    <p>Teléfono: 074 618512 &nbsp;|&nbsp; Celular/WhatsApp: +51 987 654 321 &nbsp;|&nbsp; Horario: lunes a domingo, 7:00 a. m. a 10:00 p. m.</p>
                </div>
            </article>
        </div>
    </main>

    <!-- FOOTER OSCURO CANÓNICO (IMAGEN 2) -->
    <?php include __DIR__ . '/partials/footer.php'; ?>

    <!-- Modales y Sidebars -->
    <?php include 'Views/Carrito/partials/carrito_sidebar.php'; ?>
    <?php include 'Views/Login/auth_modal.php'; ?>

    <script src="Scripts/carrito.js?v=90" defer></script>
    <script>
        // Sidebar móvil jQuery (mismo patrón que detalle_producto.php y terminos_condiciones.php)
        // RONDA 16 (QA-105): al abrir el menu se bloquea el scroll del fondo
        // (<body> y <html>); antes no se bloqueaba y la pagina se movia.
        $(document).on('click', '#openSidebar', function () {
            $('#mobileSidebar, #sidebarOverlay').addClass('active open');
            $('body').css('overflow', 'hidden');
            $('html').css('overflow', 'hidden');
        });
        $(document).on('click', '#closeSidebar, #sidebarOverlay', function () {
            $('#mobileSidebar, #sidebarOverlay').removeClass('active open');
            $('body').css('overflow', '');
            $('html').css('overflow', '');
        });
    </script>
</body>
</html>
