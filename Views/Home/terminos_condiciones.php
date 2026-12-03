<?php
// Ronda 5 (Trabajo 3): pagina estatica de Terminos y Condiciones.
// No usa BD ni modelos: solo sesion (para el header) y vistas parciales.
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$usuario = $_SESSION['usuario_nombre'] ?? null;
$esAdmin = (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'admin');
$rutaInicio = $esAdmin ? 'index.php?action=home_admin' : 'index.php?action=home_usuario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- La Caserita — versión corregida v5 — 2026-11-06 — Rondas 1-5 (ver VERSION.txt en la raíz) -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Términos y Condiciones - La Caserita</title>
    <meta name="description" content="Términos y Condiciones de La Caserita Minimarket: venta online con delivery en Chiclayo, pagos con Yape y tarjeta vía MercadoPago, pedidos, entregas, devoluciones y uso de la cuenta.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Ronda 7 (QA-79): ?v=9 en cada hoja (mismo motivo que en home: esta
         página aloja el modal de login y con ?v=4 podía servir CSS viejo). -->
    <link rel="stylesheet" href="Styles/global.css?v=90">
    <link rel="stylesheet" href="Styles/styles-home.css?v=90">
    <link rel="stylesheet" href="Styles/styles-carrito.css?v=90">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="Styles/Vistas/Home/terminos_condiciones.css?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
</head>
<body class="<?= in_array($_SESSION['usuario_rol'] ?? '', ['admin', 'cajero', 'repartidor'], true) ? 'role-staff' : ''; ?>">
    <?php include __DIR__ . '/partials/mobile_sidebar.php'; ?>

    <!-- Encabezado Principal Completo (Tier 1 + Tier 2 + Notificaciones Drawer) -->
    <?php include __DIR__ . '/partials/header_principal.php'; ?>

    <main class="categoria-vista-main">
        <div class="categoria-vista-container">
            <article class="terminos-pagina">
                <a class="terminos-volver" href="<?= htmlspecialchars($rutaInicio); ?>">&larr; Volver a la tienda</a>

                <h1>Términos y Condiciones</h1>
                <p class="terminos-fecha">Última actualización: 6 de noviembre de 2026</p>
                <p class="terminos-intro">Al navegar por nuestra tienda, crear una cuenta o realizar un pedido en La Caserita, aceptas los presentes Términos y Condiciones. Te recomendamos leerlos completos antes de comprar.</p>

                <h2>1. Quiénes somos</h2>
                <p><strong>La Caserita</strong> es un minimarket de barrio ubicado en <strong>Av. Grau #156, Chiclayo - Perú</strong>. Vendemos abarrotes, frutas y verduras, lácteos, bebidas, productos de limpieza y artículos para el hogar, tanto en nuestra tienda física como a través de esta plataforma web con servicio de delivery.</p>
                <p>Canales de atención: teléfono fijo <strong>074 618512</strong> y celular/WhatsApp <strong>969 329 854</strong>. Nuestro horario de atención es de lunes a domingo, de 7:00 a. m. a 10:00 p. m.</p>

                <h2>2. Venta online y delivery</h2>
                <p>Los pedidos realizados en esta plataforma son para entrega a domicilio (delivery) dentro de los distritos autorizados de Chiclayo. Al momento de hacer tu pedido deberás indicar una dirección de entrega válida y completa (calle o avenida, número, lote o manzana, distrito y referencia).</p>
                <ul>
                    <li>El costo del delivery se calcula según el distrito de entrega y se muestra antes de confirmar el pago.</li>
                    <li>Los pedidos se preparan y despachan en el orden en que son confirmados y pagados.</li>
                    <li>Si no hay nadie para recibir el pedido en la dirección indicada, el repartidor intentará comunicarse contigo; si no es posible concretar la entrega, el pedido regresa a tienda y deberás coordinar una nueva entrega.</li>
                    <li>Nos reservamos el derecho de no atender pedidos fuera de nuestra zona de cobertura.</li>
                </ul>

                <h2>3. Formas de pago</h2>
                <p>En La Caserita trabajamos únicamente con <strong>Yape</strong> y <strong>tarjeta</strong>.</p>
                <ul>
                    <li><strong>Tarjeta:</strong> el pago con tarjeta se procesa de forma segura a través de <strong>MercadoPago</strong>. Nunca pedimos ni almacenamos el número de tu tarjeta ni tu código de seguridad (CVV); esos datos solo se ingresan en la pasarela de pago de MercadoPago.</li>
                    <li><strong>Yape:</strong> al pagar con Yape deberás ingresar el código de aprobación de la misma app Yape y tu número de celular. Tu pedido queda en estado <strong>&ldquo;Pendiente&rdquo;</strong> hasta que nuestro equipo lo acepte y confirme la recepción del pago. Solo después de esa aceptación tu pedido pasa a preparación y despacho.</li>
                    <li>No aceptamos pagos en efectivo contra entrega ni transferencias por otros medios en la venta online.</li>
                    <li>Los precios están expresados en soles (S/) e incluyen los impuestos correspondientes.</li>
                </ul>

                <h2>4. Precios y stock</h2>
                <p>Los precios y descuentos publicados en la tienda son válidos únicamente para compras realizadas a través de esta plataforma y están sujetos a cambio sin previo aviso. El stock que ves en la tienda se actualiza con cada venta; si un producto se agota mientras preparas tu pedido, te avisaremos antes del despacho y podrás elegir un reemplazo o recibir el reembolso correspondiente.</p>
                <p>Las imágenes de los productos son referenciales y pueden variar ligeramente respecto al producto entregado (presentación, marca o empaque), sin que ello afecte su calidad ni su contenido.</p>

                <h2>5. Pedidos y entregas</h2>
                <p>Al confirmar tu pedido aceptas la dirección de entrega, los productos, las cantidades y el monto total mostrados en el resumen de compra. Revisa tus datos antes de pagar: una vez confirmado, el pedido entra en preparación y ya no puede modificarse desde la plataforma.</p>
                <ul>
                    <li>El tiempo estimado de entrega se informa al confirmar el pedido y puede variar según la demanda y las condiciones del tránsito.</li>
                    <li>Al recibir tu pedido, verifica que los productos y las cantidades correspondan a tu compra antes de que el repartidor se retire.</li>
                    <li>Si deseas cancelar o modificar un pedido, comunícate con nosotros lo antes posible a nuestros teléfonos de atención, antes de que el pedido salga a reparto.</li>
                </ul>

                <h2>6. Devoluciones y reclamos</h2>
                <p>Queremos que recibas productos frescos y en buen estado. Si algún producto llega dañado, vencido o no corresponde a lo que pediste, avísanos dentro de las 24 horas de recibido el pedido, conservando el producto y, de ser posible, una foto del mismo. Lo evaluaremos y, si corresponde, te lo cambiaremos o reembolsaremos.</p>
                <p>No se aceptan devoluciones de productos perecibles abiertos o consumidos parcialmente, salvo que presenten un defecto de calidad. Los reembolsos se realizan por el mismo medio utilizado para el pago, una vez verificado el reclamo.</p>
                <p>Para cualquier reclamo también puedes comunicarte a nuestros teléfonos de atención: 074 618512 o 969 329 854.</p>

                <h2>7. Datos personales y uso de la cuenta</h2>
                <p>Para comprar en La Caserita necesitas crear una cuenta con tus datos reales (nombre, correo electrónico, teléfono y dirección de entrega). Eres responsable de mantener la confidencialidad de tu contraseña y de todas las acciones realizadas desde tu cuenta.</p>
                <ul>
                    <li>Usamos tus datos únicamente para gestionar tus pedidos, entregas, pagos y atención al cliente. No los vendemos ni los compartimos con terceros, salvo con los proveedores necesarios para procesar el pago (MercadoPago) y realizar la entrega.</li>
                    <li>Puedes actualizar tus datos y direcciones desde tu perfil en cualquier momento.</li>
                    <li>Si detectas un uso no autorizado de tu cuenta, avísanos de inmediato para bloquearla y proteger tus datos.</li>
                </ul>

                <h2>8. Uso aceptable</h2>
                <p>Te comprometes a usar esta plataforma únicamente para fines lícitos: no realizar pedidos falsos, no suplantar a otra persona, no intentar vulnerar la seguridad del sitio ni usarlo para actividades fraudulentas. Nos reservamos el derecho de suspender o cancelar cuentas y pedidos que incumplan estos términos o que presenten actividad sospechosa.</p>

                <h2>9. Cambios de los términos</h2>
                <p>La Caserita puede actualizar estos Términos y Condiciones en cualquier momento. La versión vigente es siempre la publicada en esta página, con su fecha de última actualización. Los cambios no afectan los pedidos ya confirmados antes de su publicación. Si continúas usando la tienda después de una actualización, se entenderá que aceptas los nuevos términos.</p>

                <div class="terminos-contacto">
                    <p><strong>¿Tienes dudas?</strong> Escríbenos o llámanos y con gusto te atendemos.</p>
                    <p>La Caserita Minimarket — Av. Grau #156, Chiclayo - Perú</p>
                    <p>Teléfono: 074 618512 &nbsp;|&nbsp; Celular/WhatsApp: 969 329 854 &nbsp;|&nbsp; Horario: lunes a domingo, 7:00 a. m. a 10:00 p. m.</p>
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
        // Sidebar móvil jQuery (mismo patrón que detalle_producto.php)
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
