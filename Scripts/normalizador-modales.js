(function () {
    'use strict';

    if (window.normalizadorModalesActivo) return;
    window.normalizadorModalesActivo = true;

    const selectoresCierre = [
        '.sidebar-close', '.sidebar-close-btn', '.staff-sidebar-close',
        '.product-detail-close', '.btn-close-mobile-filtros'
    ].join(',');

    function buscarElementos(raiz, selector) {
        const encontrados = Array.from(raiz.querySelectorAll(selector));
        if (raiz.matches && raiz.matches(selector)) encontrados.unshift(raiz);
        return encontrados;
    }

    function normalizarCierre(boton) {
        if (boton.classList.contains('btn-close-cart')) return;
        if (boton.closest('[class*="toast" i]')) return;
        boton.classList.add('btn-close-universal');
    }

    // QA-83: normalizar() ya NO borra botones "Cancelar".
    // Toma: raiz, el nodo DOM desde el que se buscan los botones de cierre.
    // Devuelve: nada; solo añade la clase btn-close-universal a las X existentes.
    // Por qué: la regla de la Ronda 9 (QA-82) dice que en un modal con Cancelar
    // la X sobra y el cierre ES el boton Cancelar; el bloque borrado hacía lo
    // contrario (borraba el Cancelar cuando el modal tenía X). Hoy ningún
    // Cancelar del v9 caía en ese caso, así que nada cambia en pantalla: esto
    // solo quita la trampa para que un futuro Cancelar de admin no desaparezca.
    function normalizar(raiz) {
        buscarElementos(raiz, selectoresCierre).forEach(normalizarCierre);
    }

    function iniciar() {
        normalizar(document);
        const observador = new MutationObserver(function (mutaciones) {
            mutaciones.forEach(function (mutacion) {
                mutacion.addedNodes.forEach(function (nodo) {
                    if (nodo.nodeType === Node.ELEMENT_NODE) normalizar(nodo);
                });
            });
        });
        observador.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar, { once: true });
    } else {
        iniciar();
    }
})();
