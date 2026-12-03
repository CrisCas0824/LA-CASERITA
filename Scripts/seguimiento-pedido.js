/**
 * RONDA 86: modal "Seguimiento" del pedido.
 *
 * Lo abre el boton "Seguimiento" del kebab de Logistica (admin y cajero)
 * y del detalle del repartidor (solo si es delivery). Muestra la hora en
 * que se hizo CADA cambio de estado del pedido, de la mas vieja a la mas
 * nueva. El servidor ya filtra segun el rol: admin, cajero y cliente ven
 * todo; el repartidor solo cuando salio, cuando entrego y cuando se
 * cancelo.
 *
 * Toma: el id del pedido. Devuelve: nada (abre el modal). El modal se
 * construye una sola vez y se reutiliza; lleva boton "Cerrar" al pie y
 * por eso no lleva X (QA-82: con boton de cierre al pie no hay X).
 */
(function () {
    'use strict';

    // Etiqueta que se ve por cada estado (el estado guardado puede ser
    // 'En Camino', que es el pedido cuando el envio esta 'En Ruta').
    function etiquetaEstado(estado) {
        var e = String(estado || '').toLowerCase().trim();
        if (e === 'pendiente') return 'Pedido recibido';
        if (e === 'en preparacion' || e === 'en_preparacion') return 'En preparación';
        if (e === 'listo para envio' || e === 'listo para envío') return 'Listo para envío';
        if (e === 'listo para recojo') return 'Listo para recojo';
        if (e === 'en camino' || e === 'en ruta') return 'Salió a reparto';
        if (e === 'entregado') return 'Entregado';
        if (e === 'cancelado') return 'Cancelado';
        if (e === 'fallido') return 'No entregado';
        return estado || 'Sin estado';
    }

    // Color del punto de cada estado (igual que los puntos de estado de
    // las tablas de Logistica).
    function colorEstado(estado) {
        var e = String(estado || '').toLowerCase().trim();
        if (e === 'entregado') return '#15803d';
        if (e === 'en camino' || e === 'en ruta') return '#7c3aed';
        if (e === 'cancelado' || e === 'fallido') return '#dc2626';
        if (e === 'listo para envio' || e === 'listo para envío' || e === 'listo para recojo') return '#0891b2';
        if (e === 'en preparacion' || e === 'en_preparacion') return '#d97706';
        return '#64748b';
    }

    // "2026-11-16 22:04:27" -> "16/11/2026 10:04 PM" (hora del Peru, la
    // que guarda la base de datos).
    function fmtFecha(fecha) {
        if (!fecha) return '--';
        var m = String(fecha).match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?/);
        if (!m) return fecha;
        var h = parseInt(m[4], 10);
        var ampm = h >= 12 ? 'PM' : 'AM';
        var h12 = h % 12;
        if (h12 === 0) h12 = 12;
        return m[3] + '/' + m[2] + '/' + m[1] + ' ' + h12 + ':' + m[5] + ' ' + ampm;
    }

    function escaparHtml(texto) {
        return String(texto == null ? '' : texto)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function asegurarModal() {
        var modal = document.getElementById('modalSeguimientoPedido');
        if (modal) return modal;
        modal = document.createElement('div');
        modal.id = 'modalSeguimientoPedido';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-labelledby', 'segTitulo');
        modal.style.cssText = 'display:none; position:fixed; inset:0; z-index:100050; background:rgba(15,23,42,0.55); align-items:center; justify-content:center; padding:16px; box-sizing:border-box;';
        modal.innerHTML =
            '<div style="background:#fff; border-radius:12px; width:min(440px, 94vw); max-height:88vh; display:flex; flex-direction:column; overflow:hidden; box-shadow:0 20px 50px rgba(0,0,0,0.25);">'
            + '<div style="padding:16px 18px 12px; border-bottom:1px solid #f1f5f9;">'
            + '<h3 id="segTitulo" style="margin:0; font-size:1.05rem; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">'
            + '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#15803d" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>'
            + 'Seguimiento del pedido</h3>'
            + '<div id="segSubtitulo" style="margin-top:4px; font-size:0.85rem; color:#64748b;"></div>'
            + '</div>'
            + '<div id="segCuerpo" style="padding:14px 18px; overflow-y:auto;"></div>'
            + '<div style="padding:12px 18px; border-top:1px solid #f1f5f9; background:#fafbfc; display:flex; justify-content:flex-end;">'
            + '<button type="button" onclick="window.cerrarSeguimientoPedido()" style="padding:10px 22px; border-radius:8px; border:1px solid #e2e8f0; background:#fff; color:#334155; font-weight:700; font-size:0.9rem; cursor:pointer;">Cerrar</button>'
            + '</div>'
            + '</div>';
        modal.addEventListener('click', function (e) {
            if (e.target === modal) window.cerrarSeguimientoPedido();
        });
        document.body.appendChild(modal);
        return modal;
    }

    window.cerrarSeguimientoPedido = function () {
        var modal = document.getElementById('modalSeguimientoPedido');
        if (modal) modal.style.display = 'none';
        document.documentElement.style.overflow = '';
        document.body.style.overflow = '';
    };

    window.abrirSeguimientoPedido = function (idPedido) {
        idPedido = parseInt(idPedido, 10) || 0;
        if (!idPedido) return;
        var modal = asegurarModal();
        var cuerpo = document.getElementById('segCuerpo');
        var subtitulo = document.getElementById('segSubtitulo');
        subtitulo.textContent = 'Cargando...';
        cuerpo.innerHTML = '<p style="margin:0; color:#64748b; font-size:0.9rem;">Cargando el seguimiento...</p>';
        modal.style.display = 'flex';
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';

        fetch('index.php?action=seguimiento_pedido&id=' + encodeURIComponent(idPedido), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res || !res.success || !res.data) {
                throw new Error((res && res.message) || 'No se pudo cargar el seguimiento.');
            }
            var ped = res.data.pedido || {};
            var hist = res.data.historial || [];
            subtitulo.textContent = (ped.codigo_pedido ? ped.codigo_pedido + '  ·  ' : '')
                + 'Estado actual: ' + (ped.estado || '--');
            if (hist.length === 0) {
                cuerpo.innerHTML = '<p style="margin:0; color:#64748b; font-size:0.9rem;">Aún no hay cambios de estado registrados para este pedido.</p>';
                return;
            }
            var html = '<ol style="list-style:none; margin:0; padding:0;">';
            hist.forEach(function (h, i) {
                var esUltimo = i === hist.length - 1;
                html += '<li style="display:flex; gap:12px; position:relative; padding-bottom:' + (esUltimo ? '0' : '18px') + ';">'
                    + '<span style="flex:0 0 auto; width:12px; height:12px; border-radius:50%; margin-top:4px; background:' + colorEstado(h.estado_nuevo) + '; box-shadow:0 0 0 3px ' + colorEstado(h.estado_nuevo) + '22;"></span>'
                    + (esUltimo ? '' : '<span style="position:absolute; left:5px; top:18px; bottom:0; width:2px; background:#e2e8f0;"></span>')
                    + '<span style="flex:1; min-width:0;">'
                    + '<span style="display:block; font-weight:700; color:#0f172a; font-size:0.92rem;">' + escaparHtml(etiquetaEstado(h.estado_nuevo)) + '</span>'
                    + '<span style="display:block; font-size:0.82rem; color:#64748b; margin-top:2px;">' + escaparHtml(fmtFecha(h.fecha_cambio)) + '</span>'
                    + (h.motivo ? '<span style="display:block; font-size:0.82rem; color:#475569; margin-top:2px;">' + escaparHtml(h.motivo) + '</span>' : '')
                    + '</span>'
                    + '</li>';
            });
            html += '</ol>';
            cuerpo.innerHTML = html;
        })
        .catch(function (err) {
            subtitulo.textContent = '';
            cuerpo.innerHTML = '<p style="margin:0; color:#dc2626; font-size:0.9rem;">' + escaparHtml(err.message || 'No se pudo cargar el seguimiento.') + '</p>';
        });
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') window.cerrarSeguimientoPedido();
    });
})();
