<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tienda La Caserita - Recuperar Contraseña</title>
    <!-- Ronda 8 (QA-80): ?v=8 en cada hoja y script. Sin versión, el navegador
         sirve el CSS viejo en caché (el que ocultaba el panel verde de
         Recuperar en todos los anchos); con ?v=8 descarga el actual. -->
    <link rel="stylesheet" href="Styles/global.css?v=90">
    <link rel="stylesheet" href="Styles/styles-login.css?v=90">
    <link rel="stylesheet" href="Styles/styles-carrito.css?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
    <link rel="icon" type="image/png" href="Images/logo_backup.png?v=90">
</head>
<body>
    <div class="container auth-recovery-container">
        <div class="left-panel">
            <div class="logo">
                <img src="Images/icono_tienda_blanco.png" alt="logo-tienda">
            </div>
            <h1 class="brand-title">Tienda "La Caserita"</h1>
            <p class="brand-subtitle">Tu tienda de confianza, ahora en línea. Productos frescos para tu hogar.</p>
        </div>

        <div class="right-panel">
            <div class="login-card">
                <!-- Ronda 6 (QA-77): X igual que la del login: misma clase
                     (btn-close-cart) y misma regla (.login-card .btn-close-cart
                     en Styles/styles-login.css); sin style inline.
                     Ronda 8 (QA-80): el × va en <span class="x-glyph">; en hover
                     solo gira el glifo, el círculo queda quieto. -->
                <a href="index.php" class="btn-close-cart" title="Volver a la tienda" aria-label="Cerrar"><span class="x-glyph" aria-hidden="true">&times;</span></a>

                <h2 class="titulo">RECUPERAR CONTRASEÑA</h2>
                <p class="subtitulo">Ingresa tu correo para buscar tu cuenta</p>

                <?php if (isset($error_message) && !empty($error_message)): ?>
                    <div class="auth-global-error">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($success_message) && !empty($success_message)): ?>
                    <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; border: 1px solid #c3e6cb; margin-bottom: 16px; font-size: 0.92rem; text-align: center;">
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                <form id="recuperarForm" action="index.php?action=recuperar" method="POST">
                    <?= Csrf::field() ?>
                    <div class="grupo">
                        <label class="label">Correo Electrónico</label>
                        <div class="input-wrapper">
                            <span class="input-icon" style="display: flex; align-items: center; justify-content: center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                            </span>
                            <input type="email" name="correo" id="correo" placeholder="tu@email.com" value="<?php echo isset($form_data['correo']) ? htmlspecialchars($form_data['correo']) : ''; ?>" required autocomplete="email">
                        </div>
                    </div>

                    <button type="submit" class="login-button">BUSCAR CUENTA</button>
                </form>

                <div style="margin-top: 25px; text-align: center; border-top: 1px solid #eaeaea; padding-top: 20px;">
                    <p style="font-size: 0.92rem; color: #64748b;">¿Recordaste tu contraseña? <a href="index.php?action=login"
                            style="color: #15803D; font-weight: 700; text-decoration: none;">Inicia sesión aquí</a></p>
                </div>
            </div>
        </div>
    </div>


</body>
</html>
