<?php
// Ronda 27 (QA-157): pagina de Preferencias de Cookies.
// Las mismas 3 categorias del modal de cookies (home_usuario.php):
// tecnicas (siempre activas), preferencias y analiticas. Se guarda en el
// mismo localStorage ('lacaserita_cookie_consent_v1') y en las mismas
// cookies, asi la eleccion queda sincronizada con el banner y el modal.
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
    <title>Preferencias de Cookies - La Caserita</title>
    <meta name="description" content="Administra tus preferencias de cookies en La Caserita Minimarket: cookies técnicas, de personalización y analíticas.">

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

                <h1>Preferencias de Cookies</h1>
                <p class="ayuda-fecha">Última actualización: 8 de noviembre de 2026</p>
                <p class="ayuda-intro">Administra tus preferencias de cookies. Las cookies técnicas esenciales son obligatorias para el correcto funcionamiento de tu cuenta y carrito.</p>

                <div class="ayuda-cookie-card">
                    <div class="ayuda-cookie-header">
                        <strong>Cookies Técnicas (Esenciales)</strong>
                        <label class="ayuda-switch">
                            <input type="checkbox" checked disabled>
                            <span class="ayuda-slider"></span>
                        </label>
                    </div>
                    <p>Indispensables para la persistencia de sesión segura (<code>PHPSESSID</code>), retención de productos en tu carrito de compras, token CSRF y autenticación. <em>Siempre activas.</em></p>
                </div>

                <div class="ayuda-cookie-card">
                    <div class="ayuda-cookie-header">
                        <strong>Cookies de Personalización y Preferencias</strong>
                        <label class="ayuda-switch">
                            <input type="checkbox" id="chkCookiePreferencias">
                            <span class="ayuda-slider"></span>
                        </label>
                    </div>
                    <p>Recuerdan tus preferencias, como el idioma, la ubicación y los productos vistos recientemente, para ofrecerte una experiencia más personalizada.</p>
                </div>

                <div class="ayuda-cookie-card">
                    <div class="ayuda-cookie-header">
                        <strong>Cookies Analíticas</strong>
                        <label class="ayuda-switch">
                            <input type="checkbox" id="chkCookieAnaliticas">
                            <span class="ayuda-slider"></span>
                        </label>
                    </div>
                    <p>Nos ayudan a entender cómo usas la tienda (páginas visitadas, productos más vistos) para mejorarla. No identifican a ninguna persona en particular.</p>
                </div>

                <button type="button" class="ayuda-btn-guardar" id="btnGuardarCookies">Guardar preferencias</button>
                <p class="ayuda-guardado" id="msgCookiesGuardado">Tus preferencias de cookies han sido actualizadas.</p>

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

        // RONDA 27 (QA-157): preferencias de cookies en pagina. Misma clave de
        // localStorage y mismas cookies que el banner y el modal de home
        // (home_usuario.php), para que la eleccion quede sincronizada.
        (function () {
            var CLAVE = 'lacaserita_cookie_consent_v1';

            function setCookie(nombre, valor, dias) {
                var fecha = new Date();
                fecha.setTime(fecha.getTime() + (dias * 24 * 60 * 60 * 1000));
                document.cookie = nombre + '=' + valor + '; expires=' + fecha.toUTCString() + '; path=/; SameSite=Lax';
            }

            // Carga la eleccion guardada (si existe) al abrir la pagina.
            try {
                var guardado = localStorage.getItem(CLAVE);
                if (guardado) {
                    var c = JSON.parse(guardado);
                    var chkPref = document.getElementById('chkCookiePreferencias');
                    var chkAna = document.getElementById('chkCookieAnaliticas');
                    if (chkPref) chkPref.checked = !!c.preferencias;
                    if (chkAna) chkAna.checked = !!c.analiticas;
                }
            } catch (e) {}

            // Guarda la eleccion al pulsar "Guardar preferencias".
            var btn = document.getElementById('btnGuardarCookies');
            if (btn) {
                btn.addEventListener('click', function () {
                    var chkPref = document.getElementById('chkCookiePreferencias');
                    var chkAna = document.getElementById('chkCookieAnaliticas');
                    var prefActivo = chkPref ? chkPref.checked : true;
                    var anaActivo = chkAna ? chkAna.checked : false;

                    var config = {
                        tecnicas: true,
                        preferencias: prefActivo,
                        analiticas: anaActivo,
                        fecha: new Date().toISOString()
                    };

                    localStorage.setItem(CLAVE, JSON.stringify(config));
                    setCookie('cookie_consent_preferencias', prefActivo ? '1' : '0', 365);
                    setCookie('cookie_consent_analiticas', anaActivo ? '1' : '0', 365);

                    var msg = document.getElementById('msgCookiesGuardado');
                    if (msg) msg.style.display = 'block';
                });
            }
        })();
    </script>
</body>
</html>
