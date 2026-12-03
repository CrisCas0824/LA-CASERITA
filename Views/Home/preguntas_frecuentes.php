<?php
// Ronda 27 (QA-157): pagina de Preguntas Frecuentes.
// Mismo contenido que el modal mostrarModalAyuda('faq') de home_usuario.php,
// pero como pagina propia (pestaña) enlazada desde el pie (AYUDA).
// No usa BD ni modelos: solo sesion (para el header) y vistas parciales.
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$usuario = $_SESSION['usuario_nombre'] ?? null;
$esAdmin = (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'admin');
$rutaInicio = $esAdmin ? 'index.php?action=home_admin' : 'index.php?action=home_usuario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preguntas Frecuentes - La Caserita</title>
    <meta name="description" content="Preguntas frecuentes de La Caserita Minimarket: cómo pedir, tiempos de entrega y cómo cancelar o modificar un pedido.">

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

                <h1>Preguntas Frecuentes</h1>
                <p class="ayuda-fecha">Última actualización: 8 de noviembre de 2026</p>
                <p class="ayuda-intro">Resolvemos las dudas más comunes sobre cómo comprar en La Caserita, los tiempos de entrega y qué hacer si necesitas cambiar tu pedido.</p>

                <div class="ayuda-faq-item">
                    <h3>¿Cómo realizo un pedido?</h3>
                    <p>Solo agrega los productos deseados al carrito haciendo clic en "Agregar al carrito" o el icono de carrito, abre tu bolsa y procede a pagar mediante Yape, tarjeta o efectivo contraentrega.</p>
                </div>

                <div class="ayuda-faq-item">
                    <h3>¿Cuál es el tiempo de entrega?</h3>
                    <p>El delivery express del barrio llega en un promedio de 25 a 45 minutos dentro de la zona de cobertura.</p>
                </div>

                <div class="ayuda-faq-item">
                    <h3>¿Puedo cancelar o modificar mi orden?</h3>
                    <p>Sí, comunicándote directamente a nuestro WhatsApp de atención (+51 987 654 321) antes de que el motorizado salga en camino.</p>
                </div>

                <div class="ayuda-contacto">
                    <p><strong>¿Tienes otra duda?</strong> Escríbenos o llámanos y con gusto te atendemos.</p>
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
