(function () {
    'use strict';

    var searchInput    = document.getElementById('vaSearch');
    var filtCanal      = document.getElementById('vaFiltroCanal');
    var filtEstado     = document.getElementById('vaFiltroEstado');
    var btnLimpiar     = document.getElementById('vaBtnLimpiar');
    var filtEntrega    = document.getElementById('vaFiltroEntrega');
    var filtFecha      = document.getElementById('vaFiltroFecha');
    var statCards      = document.querySelectorAll('.stat-card-square[data-filtro-estado]');
    var rows           = Array.from(document.querySelectorAll('#vaTabla tbody tr.va-row'));
    var tablaBody      = document.querySelector('#vaTabla tbody');
    var paginationControls = document.getElementById('vaPaginationControls');

    var currentPage = 1;
    var pageSize = 5;
    var currentFilteredRows = rows.slice();

    // Normalizador de estados en JS
    function normEstado(e) {
        if (!e) return 'pendiente';
        var s = String(e).toLowerCase().replace(/[_-]/g, ' ').trim();
        if (s.indexOf('pend') !== -1) return 'pendiente';
        if (s.indexOf('prep') !== -1) return 'en_preparacion';
        if (s.indexOf('camin') !== -1) return 'en_camino';
        if (s.indexOf('recoj') !== -1 || s.indexOf('listo') !== -1) return 'listo_recojo';
        if (s.indexOf('entreg') !== -1) return 'entregado';
        if (s.indexOf('cancel') !== -1) return 'cancelado';
        return 'pendiente';
    }

    // Limpia datos internos de pago/tarjeta de la observación del cliente
    function limpiarObservacionCliente(texto) {
        var limpio = String(texto == null ? '' : texto);
        limpio = limpio.replace(/\[(?:Tarjeta|Pago|Cancelaci[oó]n|Rechazo comprobante)[^\]]*\]/gi, ' ');
        var partes = limpio.split(/\||\r?\n/);
        var vistos = {};
        var resultado = [];
        partes.forEach(function (parte) {
            var valor = parte.trim();
            if (!valor) return;
            if (/^(Horario|Programado)\s*:/i.test(valor)) return;
            var clave = valor.toLowerCase();
            if (vistos[clave]) return;
            vistos[clave] = true;
            resultado.push(valor);
        });
        return resultado.join(' ').trim();
    }

    // Configuración visual por estado
    var estadoMap = {
        'pendiente':      { label: 'Pendiente',         bg: '#fef3c7', color: '#92400e', dot: '#f59e0b' },
        'en_preparacion': { label: 'En Preparación',    bg: '#eff6ff', color: '#1d4ed8', dot: '#3b82f6' },
        'en_camino':      { label: 'En Camino',         bg: '#faf5ff', color: '#7e22ce', dot: '#a855f7' },
        'listo_recojo':   { label: 'Listo para Recojo', bg: '#ecfeff', color: '#0e7490', dot: '#06b6d4' },
        'entregado':      { label: 'Entregado',         bg: '#dcfce7', color: '#15803d', dot: '#16a34a' },
        'cancelado':      { label: 'Cancelado',         bg: '#fee2e2', color: '#b91c1c', dot: '#ef4444' }
    };

    // Filtrar tabla
    function aplicarFiltros(resetPage) {
        if (resetPage !== false) currentPage = 1;

        var q = (searchInput ? searchInput.value : '').toLowerCase().trim();
        var can = (filtCanal ? filtCanal.value : '').toUpperCase();
        var est = (filtEstado ? filtEstado.value : '').toLowerCase();
        var ent = (filtEntrega ? filtEntrega.value : '').toLowerCase();
        var fec = filtFecha ? filtFecha.value : '';

        currentFilteredRows = rows.filter(function(row) {
            var rowSearch  = (row.getAttribute('data-search') || '').toLowerCase();
            var rowCanal   = (row.getAttribute('data-canal') || 'WEB').toUpperCase();
            var rowEstado  = normEstado(row.getAttribute('data-estado'));
            var rowEntrega = (row.getAttribute('data-entrega') || '').toLowerCase();
            var rowFecha   = row.getAttribute('data-fecha') || '';

            var matchQ = !q || rowSearch.indexOf(q) !== -1;
            var matchEstado = !est || rowEstado === est;
            var matchEntrega = !ent || rowEntrega === ent;
            var matchFecha = !fec || rowFecha === fec;

            var matchCanal = !can || rowCanal === can;
            return matchQ && matchEstado && matchEntrega && matchFecha && matchCanal;
        });

        renderPaginacion();
    }

    function renderPaginacion() {
        var total = currentFilteredRows.length;
        var totalPages = Math.ceil(total / pageSize) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        var start = (currentPage - 1) * pageSize;
        var end = start + pageSize;

        rows.forEach(function(row) {
            row.style.display = 'none';
        });

        currentFilteredRows.forEach(function(row, idx) {
            if (idx >= start && idx < end) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });

        toggleEmptyState(total === 0);

        // Controles de paginación unificados
        if (!paginationControls || !window.TblPagination) return;

        window.TblPagination.render(paginationControls, {
            pages: totalPages,
            page: currentPage,
            size: pageSize,
            onPage: function (p) { currentPage = p; renderPaginacion(); },
            onSize: function (s) { pageSize = s; currentPage = 1; renderPaginacion(); }
        });
    }

    // Estado vacío: mensaje cuando los filtros no arrojan ningún pedido
    function toggleEmptyState(show) {
        if (!tablaBody) return;
        var existing = document.getElementById('vaEmptyRow');
        if (show) {
            if (!existing) {
                var tr = document.createElement('tr');
                tr.id = 'vaEmptyRow';
                tr.innerHTML = '<td colspan="10" style="text-align:center; padding:50px 20px; color:#94a3b8;">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:10px; opacity:0.5;"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>' +
                    '<p style="margin:0; font-size:0.95rem;">No hay pedidos que coincidan con los filtros aplicados.</p>' +
                    '</td>';
                tablaBody.appendChild(tr);
            } else {
                existing.style.display = '';
            }
        } else if (existing) {
            existing.remove();
        }
    }

    // Selección interactiva de tarjetas
    window.vaFiltrarPorTarjeta = function(cardEl, estadoFiltro) {
        statCards.forEach(function(c) { c.classList.remove('active-card'); });
        if (cardEl) cardEl.classList.add('active-card');

        if (filtEstado) {
            filtEstado.value = estadoFiltro || '';
        }
        aplicarFiltros(true);
    };

    // Sincronizar select con tarjetas activas
    if (filtEstado) {
        filtEstado.addEventListener('change', function() {
            var val = this.value;
            statCards.forEach(function(c) {
                if (c.getAttribute('data-filtro-estado') === val) {
                    c.classList.add('active-card');
                } else {
                    c.classList.remove('active-card');
                }
            });
            aplicarFiltros(true);
        });
    }

    if (searchInput) {
        ['input', 'keyup', 'search', 'change'].forEach(function(evt) {
            searchInput.addEventListener(evt, function() { aplicarFiltros(true); });
        });
    }
    if (filtCanal) filtCanal.addEventListener('change', function() { aplicarFiltros(true); });
    if (filtEntrega) filtEntrega.addEventListener('change', function() { aplicarFiltros(true); });
    if (btnLimpiar) {
        btnLimpiar.addEventListener('click', function() {
            if (searchInput) searchInput.value = '';
            if (filtCanal) filtCanal.value = '';
            if (filtEstado) filtEstado.value = '';
            if (filtEntrega) filtEntrega.value = '';
            if (filtFecha) filtFecha.value = '';
            statCards.forEach(function(c) { c.classList.remove('active-card'); });
            var firstCard = document.querySelector('.stat-card-square[data-filtro-estado=""]');
            if (firstCard) firstCard.classList.add('active-card');
            aplicarFiltros(true);
        });
    }
    if (filtFecha) filtFecha.addEventListener('change', function() { aplicarFiltros(true); });

    // Modales y Detalles
    var modalOverlay = document.getElementById('vaModalOverlay');
    var modalTitulo  = document.getElementById('vaModalTitulo');
    var modalBody    = document.getElementById('vaModalBody');
    var modalFooter  = document.getElementById('vaModalFooter');
    var btnCerrar    = document.getElementById('vaBtnCerrarModal');

    var confirmOverlay   = document.getElementById('vaConfirmModalOverlay');
    var confirmMsg       = document.getElementById('vaConfirmModalMsg');
    // RONDA 82 (auditoria): vaBtnConfirmarCancelar no existe en ninguna
    // vista (referencia muerta); el modal de confirmacion de Ventas solo
    // tiene X + Proceder, sin boton Cancelar.
    var btnConfirmProced = document.getElementById('vaBtnConfirmarProceder');

    // Notificación Toast Superior (Imagen 4)
    var topToast     = document.getElementById('topNotificationToast');
    var toastTitle   = document.getElementById('toastTitleTop');
    var toastMsg     = document.getElementById('toastMsgTop');
    var toastIcon    = document.getElementById('toastIconCircle');
    var toastProg    = document.getElementById('toastProgressBar');
    var toastClose   = document.getElementById('toastCloseBtn');
    var toastTimeout = null;

    window.mostrarTopToast = function(titulo, msg, esExito) {
        if (!topToast) return;
        clearTimeout(toastTimeout);

        toastTitle.textContent = titulo || (esExito ? 'Éxito' : 'Atención');
        toastMsg.textContent   = msg || '';

        if (esExito) {
            toastIcon.className = 'toast-icon-circle';
            toastIcon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
            toastProg.className = 'toast-progress-bar';
        } else {
            toastIcon.className = 'toast-icon-circle error';
            toastIcon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
            toastProg.className = 'toast-progress-bar error';
        }

        topToast.classList.add('show');
        toastTimeout = setTimeout(function() {
            topToast.classList.remove('show');
        }, 3600);
    };

    if (toastClose) {
        toastClose.addEventListener('click', function() {
            if (topToast) topToast.classList.remove('show');
        });
    }

    var currentPedidoModalId = null;
    var currentPedidoEntrega = 'delivery';
    var currentPedidoEstado  = 'pendiente';
    var currentPedidoData    = null;

    function escH(str) {
        var d = document.createElement('div');
        d.textContent = String(str || '');
        return d.innerHTML;
    }

    function fechaFmt(f) {
        if (!f) return '—';
        var d = new Date(f);
        if (isNaN(d)) return f;
        return d.toLocaleDateString('es-PE', { day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit' });
    }

    function infoCard(label, val) {
        return '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:11px 13px;">'
             + '<small style="display:block;color:#94a3b8;font-size:.70rem;font-weight:800;text-transform:uppercase;letter-spacing:.05em;margin-bottom:3px;">' + label + '</small>'
             + '<strong style="font-size:.88rem;color:#0f172a;word-break:break-word;">' + val + '</strong></div>';
    }

    var estadoAGuardar = '';
    var pedidoAGuardarId = null;

    function cerrarModalConfirmacion() {
        confirmOverlay.style.display = 'none';
        confirmOverlay.classList.remove('active');
    }
    window.cerrarConfirmacionVentas = cerrarModalConfirmacion;

    function ejecutarGuardadoEstado() {
        if (!pedidoAGuardarId || !estadoAGuardar) return;
        var id = pedidoAGuardarId;
        var est = estadoAGuardar;

        var body = new FormData();
        body.append('id_pedido', id);
        body.append('estado', est);

        fetch('index.php?action=actualizar_estado_pedido', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: body
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            cerrarModalConfirmacion();
            if (res && res.success) {
                var estCod = normEstado(est);
                var estData = estadoMap[estCod] || { label: est, bg: '#f1f5f9', color: '#475569', dot: '#94a3b8' };
                mostrarTopToast('Éxito', 'Estado del Pedido #' + String(id).padStart(5, '0') + ' actualizado a: ' + estData.label, true);

                // Actualizar fila en la tabla
                rows.forEach(function(row) {
                    if (parseInt(row.getAttribute('data-id')) === parseInt(id)) {
                        row.setAttribute('data-estado', estCod);
                        var badge = row.querySelector('.status-pill, .va-badge-pill');
                        if (badge) {
                            badge.className = 'status-pill ' + estCod;
                            badge.textContent = estData.label;
                        }
                    }
                });

                // Actualizar conteos en stat-cards
                actualizarConteoCards();

                // Re-filtrar con la página actual
                aplicarFiltros(false);

                // Cerrar modal de detalle
                modalOverlay.classList.remove('active');
            } else {
                mostrarTopToast('Error', ((res && res.message) || 'No se pudo actualizar el estado.'), false);
            }
        })
        .catch(function() {
            cerrarModalConfirmacion();
            mostrarTopToast('Error', 'Error de conexión al actualizar.', false);
        });
    }

    function actualizarConteoCards() {
        var counts = {
            '': rows.length,
            'pendiente': 0,
            'en_preparacion': 0,
            'en_camino': 0,
            'listo_recojo': 0,
            'entregado': 0,
            'cancelado': 0
        };

        rows.forEach(function(r) {
            var st = normEstado(r.getAttribute('data-estado'));
            if (counts[st] !== undefined) counts[st]++;
        });

        statCards.forEach(function(c) {
            var f = c.getAttribute('data-filtro-estado');
            if (counts[f] !== undefined) {
                var valEl = c.querySelector('.stat-val');
                if (valEl) valEl.textContent = counts[f];
            }
        });
    }

    // Eventos de botones
    if (btnConfirmProced) btnConfirmProced.addEventListener('click', ejecutarGuardadoEstado);

    // Botón Cerrar (X) del modal de detalle
    if (btnCerrar) {
        btnCerrar.addEventListener('click', function() {
            modalOverlay.classList.remove('active');
        });
    }

    // Cierre al dar clic fuera o escape
    if (modalOverlay) {
        modalOverlay.addEventListener('click', function(e) {
            if (e.target === modalOverlay) modalOverlay.classList.remove('active');
        });
    }
    if (confirmOverlay) {
        confirmOverlay.addEventListener('click', function(e) {
            if (e.target === confirmOverlay) cerrarModalConfirmacion();
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (confirmOverlay && confirmOverlay.classList.contains('active')) {
                cerrarModalConfirmacion();
            } else if (modalTicketAdmin && modalTicketAdmin.classList.contains('active')) {
                cerrarModalTicketAdmin();
            } else if (modalOverlay) {
                modalOverlay.classList.remove('active');
            }
        }
    });

    // Abrir modal desde botones de acción
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.va-abrir-modal');
        if (btn) {
            var id = parseInt(btn.getAttribute('data-id'), 10);
            if (id) window.abrirBoletaPedido(id);
        }
    });

    // Modal Comprobante Ticket Admin (Imprimir y PDF)
    var modalTicketAdmin        = document.getElementById('modalTicketVentaAdmin');
    var btnCerrarTicketAdmin    = document.getElementById('btnCerrarTicketAdmin');
    var btnAdminTicketCerrarPie = document.getElementById('btnAdminTicketCerrarPie');
    var btnAdminTicketImprimir  = document.getElementById('btnAdminTicketImprimir');
    var btnAdminTicketDescargar = document.getElementById('btnAdminTicketDescargarPdf');
    var ultimoTicketAdminData   = null;

    function cerrarModalTicketAdmin() {
        if (modalTicketAdmin) {
            modalTicketAdmin.classList.remove('active');
        }
    }

    if (btnCerrarTicketAdmin) btnCerrarTicketAdmin.addEventListener('click', cerrarModalTicketAdmin);
    if (btnAdminTicketCerrarPie) btnAdminTicketCerrarPie.addEventListener('click', cerrarModalTicketAdmin);
    if (btnAdminTicketImprimir) {
        btnAdminTicketImprimir.addEventListener('click', function() {
            window.print();
        });
    }
    if (btnAdminTicketDescargar) {
        btnAdminTicketDescargar.addEventListener('click', function() {
            ejecutarDescargaPdfTicket();
        });
    }
    if (modalTicketAdmin) {
        modalTicketAdmin.addEventListener('click', function(e) {
            if (e.target === modalTicketAdmin) cerrarModalTicketAdmin();
        });
    }

    // Botón descargar PDF desde el header del modal de detalle
    var btnDescargarPdfHead = document.getElementById('vaBtnDescargarPdfHead');
    if (btnDescargarPdfHead) {
        btnDescargarPdfHead.addEventListener('click', function() {
            var id = currentPedidoModalId || window.currentPedidoModalId;
            if (id) window.descargarPedidoPDF(id);
        });
    }

    // Carga dinámica de html2pdf en caso de navegación SPA
    window.asegurarHtml2Pdf = function(callback) {
        if (typeof window.html2pdf !== 'undefined') {
            callback();
            return;
        }
        var exist = document.querySelector('script[src*="html2pdf"]');
        if (exist) {
            exist.addEventListener('load', function() { callback(); });
            return;
        }
        var s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
        s.onload = function() { callback(); };
        s.onerror = function() {
            if (window.mostrarTopToast) {
                window.mostrarTopToast('Error', 'No se pudo cargar la librería para exportar PDF.', false);
            }
        };
        document.head.appendChild(s);
    };

    function popularDatosTicketAdmin(data) {
        ultimoTicketAdminData = data;
        var p = data.pedido;
        var prods = data.detalle || [];

        var numPadded = String(p.id_pedido || 0).padStart(5, '0');
        var codigoDoc = p.codigo_pedido ? escH(p.codigo_pedido) : ('B001-' + String(p.id_pedido).padStart(6, '0'));
        var clienteNombre = ((p.usuario_nombre || '') + ' ' + (p.usuario_apellido || '')).trim() || (p.cliente_nombre || 'Cliente General');
        var isDelivery = (p.tipo_entrega === 'delivery');
        var total = parseFloat(p.total || 0);
        var brutoGravado = 0, brutoExonerado = 0, baseGravSinRed = 0;
        (Array.isArray(prods) ? prods : []).forEach(function(it) {
            var m = parseFloat(it.subtotal || 0) || 0;
            if (m <= 0) return;
            var cod = String(it.codigo_afectacion_igv || '10');
            var pct = it.porcentaje_igv !== undefined ? parseFloat(it.porcentaje_igv) : (cod === '10' ? 18 : 0);
            if (cod === '20' || (pct <= 0 && cod !== '30')) {
                brutoExonerado += m;
            } else if (cod !== '30') {
                brutoGravado += m;
                baseGravSinRed += m / (pct > 0 ? (1 + pct / 100) : 1.18);
            }
        });
        var opGravada = parseFloat(baseGravSinRed.toFixed(2));
        var opExonerada = parseFloat(brutoExonerado.toFixed(2));
        var igv = parseFloat((brutoGravado - opGravada).toFixed(2));
        var montoRec = parseFloat(p.monto_recibido || 0);
        var vueltoPed = parseFloat(p.vuelto || 0);

        document.getElementById('lblAdminTicketCodigo').textContent = codigoDoc;
        document.getElementById('lblAdminTicketNumInt').textContent = 'N° Pedido: #' + numPadded;
        document.getElementById('lblAdminTicketFecha').textContent = fechaFmt(p.fecha);
        document.getElementById('lblAdminTicketCliente').textContent = clienteNombre.toUpperCase();
        
        var rowCorreo = document.getElementById('rowAdminTicketCorreo');
        if (p.usuario_correo) {
            rowCorreo.style.display = 'block';
            document.getElementById('lblAdminTicketCorreo').textContent = p.usuario_correo;
        } else {
            rowCorreo.style.display = 'none';
        }

        document.getElementById('lblAdminTicketEntrega').textContent = isDelivery ? 'DELIVERY A DOMICILIO' : 'RECOJO EN TIENDA';

        var rowDirec = document.getElementById('rowAdminTicketDireccion');
        if (isDelivery && p.direccion_envio) {
            rowDirec.style.display = 'block';
            document.getElementById('lblAdminTicketDireccion').textContent = p.direccion_envio;
        } else {
            rowDirec.style.display = 'none';
        }

        document.getElementById('lblAdminTicketMetodo').textContent = (p.metodo_pago || 'EFECTIVO').toUpperCase();
        document.getElementById('lblAdminTicketEstado').textContent = (p.estado || 'PENDIENTE').toUpperCase();

        /* RONDA 86: repartidor asignado y cobro por el delivery. Solo se
           muestran si el pedido es delivery: en recojo no hay repartidor
           ni cobro de delivery. */
        var repNombreAdmin = ((p.repartidor_nombre || '') + ' ' + (p.repartidor_apellido || '')).trim();
        var rowRepAdmin = document.getElementById('rowAdminTicketRepartidor');
        if (rowRepAdmin) {
            if (isDelivery) {
                rowRepAdmin.style.display = 'block';
                document.getElementById('lblAdminTicketRepartidor').textContent = repNombreAdmin !== '' ? repNombreAdmin.toUpperCase() : 'SIN ASIGNAR';
            } else {
                rowRepAdmin.style.display = 'none';
            }
        }
        var costoEnvioAdmin = parseFloat(p.costo_envio || 0);
        var rowDelivAdmin = document.getElementById('rowAdminTicketDelivery');
        if (rowDelivAdmin) {
            if (isDelivery && costoEnvioAdmin > 0) {
                rowDelivAdmin.style.display = 'block';
                document.getElementById('lblAdminTicketDelivery').textContent = 'S/ ' + costoEnvioAdmin.toFixed(2);
            } else {
                rowDelivAdmin.style.display = 'none';
            }
        }

        var tbody = document.getElementById('ticketAdminTbodyItems');
        var rowsHtml = '';
        if (prods.length === 0) {
            rowsHtml = '<tr><td colspan="4" style="text-align:center; padding:8px 0; color:#64748b;">(Sin productos registrados)</td></tr>';
        } else {
            prods.forEach(function(item) {
                var cant = item.cantidad || 1;
                var pu = parseFloat(item.precio_unitario || 0).toFixed(2);
                var st = parseFloat(item.subtotal || 0).toFixed(2);
                rowsHtml += '<tr>'
                    + '<td style="padding:3px 0; vertical-align:top;">' + cant + '</td>'
                    + '<td style="padding:3px 4px; vertical-align:top;">' + escH(item.titulo || 'Producto') + '</td>'
                    + '<td style="padding:3px 0; vertical-align:top; text-align:right;">' + pu + '</td>'
                    + '<td style="padding:3px 0; vertical-align:top; text-align:right; font-weight:bold;">' + st + '</td>'
                    + '</tr>';
            });
        }
        tbody.innerHTML = rowsHtml;

        document.getElementById('lblAdminTicketOpGravada').textContent = 'S/ ' + opGravada.toFixed(2);
        document.getElementById('lblAdminTicketOpExonerada').textContent = 'S/ ' + opExonerada.toFixed(2);
        document.getElementById('lblAdminTicketIgv').textContent = 'S/ ' + igv.toFixed(2);
        document.getElementById('lblAdminTicketTotal').textContent = 'S/ ' + total.toFixed(2);

        var rowEfectivo = document.getElementById('rowAdminTicketEfectivo');
        if (montoRec > 0) {
            rowEfectivo.style.display = 'block';
            document.getElementById('lblAdminTicketRecibido').textContent = 'S/ ' + montoRec.toFixed(2);
            document.getElementById('lblAdminTicketVuelto').textContent = 'S/ ' + vueltoPed.toFixed(2);
        } else {
            rowEfectivo.style.display = 'none';
        }

        var rowObs = document.getElementById('rowAdminTicketObs');
        var notaClienteTicket = limpiarObservacionCliente(p.observacion);
        if (notaClienteTicket !== '') {
            rowObs.style.display = 'block';
            document.getElementById('lblAdminTicketObs').textContent = notaClienteTicket;
        } else {
            rowObs.style.display = 'none';
        }
    }

    function ejecutarDescargaPdfTicket() {
        var ticketElement = document.getElementById('ticketTermicoImprimibleAdmin');
        if (!ticketElement) return;

        var numPadded = ultimoTicketAdminData ? String(ultimoTicketAdminData.pedido.id_pedido).padStart(5, '0') : '00000';
        var filename = 'Comprobante-Pedido-' + numPadded + '.pdf';

        if (window.mostrarTopToast) {
            window.mostrarTopToast('Generando PDF', 'Descargando comprobante...', true);
        }

        window.asegurarHtml2Pdf(function() {
            var rect = ticketElement.getBoundingClientRect();
            var altoMm = Math.ceil((rect.height * 25.4) / 96) + 12;
            if (altoMm < 140) altoMm = 140;

            var opt = {
                margin:       [4, 4, 4, 4],
                filename:     filename,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  {
                    scale: 2,
                    useCORS: true,
                    logging: false,
                    scrollX: 0,
                    scrollY: 0
                },
                jsPDF:        { unit: 'mm', format: [80, altoMm], orientation: 'portrait' }
            };

            html2pdf().set(opt).from(ticketElement).save().then(function() {
                if (window.mostrarTopToast) {
                    window.mostrarTopToast('Descargado', 'Comprobante #' + numPadded + ' descargado con éxito.', true);
                }
            }).catch(function(err) {
                console.error(err);
                if (window.mostrarTopToast) {
                    window.mostrarTopToast('Error', 'No se pudo generar el archivo PDF.', false);
                }
            });
        });
    }

    window.descargarPedidoPDF = function(idPedido) {
        if (!idPedido) {
            idPedido = currentPedidoModalId || window.currentPedidoModalId;
        }
        if (!idPedido) return;

        // Abrir modal del ticket para que esté 100% visible en el viewport
        if (modalTicketAdmin) {
            modalTicketAdmin.classList.add('active');
        }

        if (currentPedidoData && currentPedidoData.pedido && parseInt(currentPedidoData.pedido.id_pedido, 10) === parseInt(idPedido, 10)) {
            popularDatosTicketAdmin(currentPedidoData);
            setTimeout(function() {
                ejecutarDescargaPdfTicket();
            }, 300);
            return;
        }

        fetch('index.php?action=detalle_pedido_admin&id=' + idPedido, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (!res || !res.success || !res.data) {
                if (window.mostrarTopToast) {
                    window.mostrarTopToast('Error', 'No se pudo cargar el detalle para el comprobante.', false);
                }
                return;
            }
            popularDatosTicketAdmin(res.data);
            setTimeout(function() {
                ejecutarDescargaPdfTicket();
            }, 300);
        })
        .catch(function() {
            if (window.mostrarTopToast) {
                window.mostrarTopToast('Error', 'Error de conexión al cargar comprobante.', false);
            }
        });
    };

    // Abrir modal del ticket (boleta/comprobante) desde "Ver detalle"
    window.abrirBoletaPedido = function(idPedido) {
        if (!idPedido) return;

        if (modalTicketAdmin) {
            modalTicketAdmin.classList.add('active');
        }

        if (currentPedidoData && currentPedidoData.pedido && parseInt(currentPedidoData.pedido.id_pedido, 10) === parseInt(idPedido, 10)) {
            popularDatosTicketAdmin(currentPedidoData);
            return;
        }

        fetch('index.php?action=detalle_pedido_admin&id=' + idPedido, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (!res || !res.success || !res.data) {
                cerrarModalTicketAdmin();
                if (window.mostrarTopToast) {
                    window.mostrarTopToast('Error', 'No se pudo cargar la boleta del pedido.', false);
                }
                return;
            }
            currentPedidoData = res.data;
            currentPedidoModalId = idPedido;
            window.currentPedidoModalId = idPedido;
            popularDatosTicketAdmin(res.data);
        })
        .catch(function() {
            cerrarModalTicketAdmin();
            if (window.mostrarTopToast) {
                window.mostrarTopToast('Error', 'Error de conexión al cargar la boleta.', false);
            }
        });
    };

    // Inicializar paginación
    aplicarFiltros(true);
})();
