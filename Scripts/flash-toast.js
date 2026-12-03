// QA-19/QA-38: toast flash compartido para las vistas de admin.
// Sustituye los bloques <script> inline que embebían el mensaje flash con
// json_encode en usuarios_admin, proveedores_admin, categorias_admin e
// inventario. La vista solo deja un div #flashToastData con data-tipo y
// data-mensaje (escapados con htmlspecialchars en PHP); este archivo lee
// esos datos y muestra el toast. Sin JS inline, la navegación SPA no
// necesita window.eval para estas vistas.
// Orden de salida (idéntico al de los bloques originales):
// window.mostrarAvisoToast -> SPA.toast -> toast DOM propio.
(function() {
    'use strict';

    function lanzarFlashToast() {
        const el = document.getElementById('flashToastData');
        if (!el) return;
        const tipo = ((el.dataset.tipo || 'success') === 'error') ? 'error' : 'success';
        const mensaje = (el.dataset.mensaje || '').trim();
        if (!mensaje) return;
        const titulo = tipo === 'error' ? 'Error' : 'Éxito';

        if (typeof window.mostrarAvisoToast === 'function') {
            window.mostrarAvisoToast(tipo, titulo, mensaje);
            return;
        }
        if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
            if (typeof SPA.createToastContainer === 'function') SPA.createToastContainer();
            SPA.toast(tipo, titulo, mensaje, 4000);
            return;
        }
        mostrarToastPropio(tipo, titulo, mensaje);
    }

    // Respaldo DOM propio (antes inline en Views/Inventario/inventario.php).
    // El mensaje se inserta con textContent, nunca con innerHTML.
    function mostrarToastPropio(tipo, titulo, mensaje) {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            document.body.appendChild(container);
        }
        const toast = document.createElement('div');
        toast.className = 'custom-toast toast-' + tipo + ' toast-show';
        toast.setAttribute('role', tipo === 'error' ? 'alert' : 'status');
        toast.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:12001;display:flex;align-items:center;gap:12px;width:min(420px,calc(100vw - 32px));padding:14px 18px;background:#fff;border-radius:14px;box-shadow:0 12px 32px rgba(15,23,42,.2);border:1px solid ' + (tipo === 'error' ? '#fecaca' : '#bbf7d0') + ';color:#0f172a;';
        const icon = document.createElement('span');
        icon.className = 'toast-icon';
        icon.innerHTML = tipo === 'error'
            ? '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m15 9-6 6m0-6 6 6"></path></svg>'
            : '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#15803d" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><path d="m9 11 3 3L22 4"></path></svg>';
        const text = document.createElement('span');
        text.textContent = mensaje;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Cerrar notificación');
        close.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m18 6-12 12M6 6l12 12"></path></svg>';
        const progress = document.createElement('div');
        progress.className = 'toast-progress';
        progress.style.animationDuration = '4000ms';
        toast.append(icon, text, close, progress);
        container.appendChild(toast);
        const cerrarToast = function() {
            toast.classList.remove('toast-show');
            toast.classList.add('toast-hide');
            setTimeout(function() { toast.remove(); }, 300);
        };
        close.addEventListener('click', cerrarToast);
        setTimeout(cerrarToast, 4000);
    }

    // QA-70 (Ronda 5): exponer el toast propio como window.mostrarAvisoToast
    // cuando la vista no define el suyo, para que cualquier módulo admin
    // pueda avisar errores sin diálogo nativo cuando SPA.toast no está
    // disponible. Las vistas que ya definen su propio mostrarAvisoToast
    // (usuarios_admin, proveedores_admin) prevalecen: esta asignación no
    // las pisa y sus scripts posteriores tampoco pisan esta.
    if (typeof window.mostrarAvisoToast !== 'function') {
        window.mostrarAvisoToast = function(tipo, titulo, mensaje) {
            if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                if (typeof SPA.createToastContainer === 'function') SPA.createToastContainer();
                SPA.toast(tipo, titulo, mensaje, 4000);
                return;
            }
            mostrarToastPropio(tipo, titulo, mensaje);
        };
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', lanzarFlashToast, { once: true });
    } else {
        lanzarFlashToast();
    }
})();
