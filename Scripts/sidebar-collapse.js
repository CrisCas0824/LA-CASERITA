// RONDA 43 (QA-194): sidebar plegable en escritorio (admin, cajero y repartidor).
// Que hace: el boton .sidebar-collapse-btn contrae el menu a solo iconos o lo
// despliega con texto, y guarda el estado en localStorage para que se mantenga
// al cambiar de vista o de panel. Recibe: clic en el boton. Devuelve: nada;
// aplica o quita la clase sidebar-collapsed en <body>.
(function () {
    if (window.__lcSidebarCollapseInit) { return; }
    window.__lcSidebarCollapseInit = true;

    var KEY = 'lacaserita_sidebar_collapsed';

    function aplicar(plegado) {
        document.body.classList.toggle('sidebar-collapsed', plegado);
        try {
            localStorage.setItem(KEY, plegado ? '1' : '0');
        } catch (e) { /* almacenamiento no disponible: se pierde al recargar */ }
        var botones = document.querySelectorAll('.sidebar-collapse-btn');
        for (var i = 0; i < botones.length; i++) {
            botones[i].setAttribute('aria-expanded', plegado ? 'false' : 'true');
            botones[i].setAttribute('title', plegado ? 'Expandir menú' : 'Contraer menú');
        }
    }

    // RONDA 66: tooltip del menu contraido (solo iconos): al pasar el cursor
    // sobre un icono muestra su nombre, para no adivinar. Es un div en <body>
    // (no un ::after) porque el sidebar tiene overflow-x: hidden y lo recortaria.
    var tooltipEl = null;
    function obtenerTooltip() {
        if (!tooltipEl) {
            tooltipEl = document.createElement('div');
            tooltipEl.className = 'lc-sidebar-tooltip';
            tooltipEl.setAttribute('role', 'tooltip');
            document.body.appendChild(tooltipEl);
        }
        return tooltipEl;
    }
    function textoEnlace(link) {
        var clone = link.cloneNode(true);
        var badge = clone.querySelector('.sidebar-badge');
        if (badge) badge.remove();
        return clone.textContent.replace(/\s+/g, ' ').trim();
    }
    function mostrarTooltip(link) {
        if (!document.body.classList.contains('sidebar-collapsed')) return;
        var texto = textoEnlace(link);
        if (!texto) return;
        var tip = obtenerTooltip();
        tip.textContent = texto;
        var rect = link.getBoundingClientRect();
        tip.style.left = (rect.right + 12) + 'px';
        tip.style.top = (rect.top + rect.height / 2) + 'px';
        tip.classList.add('is-visible');
    }
    function ocultarTooltip() {
        if (tooltipEl) tooltipEl.classList.remove('is-visible');
    }
    function configurarTooltips() {
        var enlaces = document.querySelectorAll('.staff-sidebar .sidebar-link, .admin-sidebar .sidebar-link');
        for (var i = 0; i < enlaces.length; i++) {
            enlaces[i].addEventListener('mouseenter', function () { mostrarTooltip(this); });
            enlaces[i].addEventListener('mouseleave', ocultarTooltip);
            enlaces[i].addEventListener('focus', function () { mostrarTooltip(this); });
            enlaces[i].addEventListener('blur', ocultarTooltip);
            enlaces[i].addEventListener('click', ocultarTooltip);
        }
        window.addEventListener('scroll', ocultarTooltip, true);
    }

    function iniciar() {
        var plegado = false;
        try {
            plegado = localStorage.getItem(KEY) === '1';
        } catch (e) { /* sin almacenamiento: empieza desplegado */ }
        aplicar(plegado);
        configurarTooltips();
        var botones = document.querySelectorAll('.sidebar-collapse-btn');
        for (var i = 0; i < botones.length; i++) {
            botones[i].addEventListener('click', function () {
                aplicar(!document.body.classList.contains('sidebar-collapsed'));
            });
        }
    }

    // RONDA 45 (QA-200): aplicar en el acto, no en DOMContentLoaded. Si se
    // espera al DOMContentLoaded, la pagina ya se pinto desplegada y al aplicar
    // la clase el menu salta a plegado (se ve el salto en cada carga). El script
    // va al final del sidebar, asi que <body> y el boton ya existen.
    if (document.body) {
        iniciar();
    } else {
        document.addEventListener('DOMContentLoaded', iniciar);
    }
})();
