(function () {
    'use strict';

    var table = document.getElementById('clOrdersTable');
    if (!table) return;

    var rows = Array.prototype.slice.call(table.querySelectorAll('.cl-order-row'));
    var search = document.getElementById('clSearch');
    var typeFilter = document.getElementById('clTypeFilter');
    // RONDA 78: desplegable de estado (nuevo). Toma el mismo filtro
    // rapido que las tarjetas: pendiente, en_preparacion, listo_envio,
    // en_ruta, entregado o 'total' para todos.
    var stateFilter = document.getElementById('clStateFilter');
    var clearFilters = document.getElementById('clClearFilters');
    var summary = document.getElementById('clSummary');
    var empty = document.getElementById('clEmpty');
    var stateModal = document.getElementById('clStateModal');
    var detailModal = document.getElementById('clDetailModal');
    var notaClienteEl = document.getElementById('clNotaCliente');
    var cancelWrap = document.getElementById('clCancelWrap');
    var notasCancelacion = document.getElementById('clNotasCancelacion');
    var assignModal = document.getElementById('clAsignarModal');
    var assignSelect = document.getElementById('clAsignarSelect');
    var saveAsignar = document.getElementById('clSaveAsignar');
    var stateTitle = document.getElementById('clStateTitle');
    var stateSelect = document.getElementById('clStateSelect');
    var saveState = document.getElementById('clSaveState');
    var detailTitle = document.getElementById('clDetailTitle');
    var detailBody = document.getElementById('clDetailBody');
    var toast = document.getElementById('clToast');
    var pageContainer = document.getElementById('clPagination');
    var activeId = 0;
    var activeRow = null;
    var toastTimer = null;
    var quickFilter = 'total';
    var paginator = null;
    var matchedRows = [];

    var states = {
        pendiente: { value: 'Pendiente', label: 'Pendiente' },
        en_preparacion: { value: 'En Preparacion', label: 'En Preparación' },
        // QA-205: 'Listo para Envio' (delivery) — antes no estaba y el cajero no lo veia en el modal.
        listo_envio: { value: 'Listo para Envio', label: 'Listo para Envío' },
        en_camino: { value: 'En Camino', label: 'En Ruta' },
        listo_recojo: { value: 'Listo para Recojo', label: 'Listo para Recojo' },
        entregado: { value: 'Entregado', label: 'Entregado' },
        cancelado: { value: 'Cancelado', label: 'Cancelado' }
    };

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

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function money(value) {
        return 'S/ ' + (parseFloat(value || 0) || 0).toFixed(2);
    }

    function showToast(message, error) {
        if (!toast) return;
        clearTimeout(toastTimer);
        // RONDA 63: mismo diseño que el toast del carrito (tarjeta blanca con
        // icono y X). El mensaje se pone con textContent (sin HTML).
        var icon = error
            ? '<svg class="cl-toast-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" /></svg>'
            : '<svg class="cl-toast-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>';
        toast.innerHTML = '<div class="cl-toast-icon-wrap">' + icon + '</div>'
            + '<div class="cl-toast-title"></div>'
            + '<button type="button" class="cl-toast-close" aria-label="Cerrar">&times;</button>';
        toast.querySelector('.cl-toast-title').textContent = message;
        toast.querySelector('.cl-toast-close').onclick = function () {
            clearTimeout(toastTimer);
            toast.classList.remove('is-visible');
        };
        toast.classList.toggle('is-error', Boolean(error));
        toast.classList.add('is-visible');
        toastTimer = setTimeout(function () { toast.classList.remove('is-visible'); }, 3500);
    }

    function closeMenus(except) {
        document.querySelectorAll('.cl-kebab.is-open').forEach(function (menu) {
            if (menu !== except) {
                menu.classList.remove('is-open');
                menu.classList.remove('is-open-up');
                var button = menu.querySelector('.cl-kebab-button');
                if (button) button.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function filterRows() {
        var term = (search && search.value ? search.value : '').toLowerCase().trim();
        var type = typeFilter ? typeFilter.value : '';
        matchedRows = [];
        rows.forEach(function (row) {
            var matchesText = !term || (row.getAttribute('data-search') || '').indexOf(term) !== -1;
            var deliveryType = row.getAttribute('data-entrega') || '';
            var state = row.getAttribute('data-estado') || 'pendiente';
            var assigned = row.getAttribute('data-repartidor') === '1';
            var charged = row.getAttribute('data-cobrado') === '1';
            var cash = row.getAttribute('data-efectivo') === '1';
            var finalState = state === 'entregado' || state === 'cancelado';
            var matchesType = !type || deliveryType === type;
            var matchesQuick = quickFilter === 'total'
                || (quickFilter === 'delivery' && deliveryType === 'delivery')
                || (quickFilter === 'sin_repartidor' && deliveryType === 'delivery' && !assigned && !finalState)
                || (quickFilter === 'pendiente' && state === 'pendiente')
                || (quickFilter === 'en_preparacion' && state === 'en_preparacion')
                || (quickFilter === 'listo_envio' && state === 'listo_envio')
                || (quickFilter === 'en_ruta' && (state === 'en_camino' || (assigned && !finalState)))
                || (quickFilter === 'recojo' && deliveryType === 'recojo')
                || (quickFilter === 'entregado' && state === 'entregado')
                || (quickFilter === 'por_cobrar' && deliveryType === 'delivery' && cash && !charged && state !== 'cancelado');
            var show = matchesText && matchesType && matchesQuick;
            // QA-204 resto: la fila que coincide se muestra SIEMPRE (antes solo
            // se ocultaba la que no coincidia y se confiaba en el paginador
            // para mostrar las demas; si el paginador no corria, la fila
            // quedaba oculta y el pedido "desaparecia" de la tabla).
            if (show) {
                matchedRows.push(row);
                row.hidden = false;
            } else {
                row.hidden = true;
            }
        });

        if (paginator) paginator.update(true);

        if (empty) empty.hidden = matchedRows.length !== 0;
    }

    function updateSummary() {
        var counts = { total: rows.length, delivery: 0, sin_repartidor: 0, pendiente: 0, en_preparacion: 0, listo_envio: 0, en_ruta: 0, recojo: 0, entregado: 0, por_cobrar: 0 };
        rows.forEach(function (row) {
            var code = row.getAttribute('data-estado') || 'pendiente';
            var deliveryType = row.getAttribute('data-entrega') || '';
            var assigned = row.getAttribute('data-repartidor') === '1';
            var charged = row.getAttribute('data-cobrado') === '1';
            var cash = row.getAttribute('data-efectivo') === '1';
            var finalState = code === 'entregado' || code === 'cancelado';
            if (deliveryType === 'delivery') counts.delivery++; else counts.recojo++;
            if (deliveryType === 'delivery' && !assigned && !finalState) counts.sin_repartidor++;
            if (code === 'pendiente') counts.pendiente++;
            if (code === 'en_preparacion') counts.en_preparacion++;
            if (code === 'listo_envio') counts.listo_envio++;
            if (code === 'en_camino' || (assigned && !finalState)) counts.en_ruta++;
            if (code === 'entregado') counts.entregado++;
            if (deliveryType === 'delivery' && cash && !charged && code !== 'cancelado') counts.por_cobrar += parseFloat(row.getAttribute('data-total') || 0) || 0;
        });
        document.querySelectorAll('[data-cl-count]').forEach(function (node) {
            var key = node.getAttribute('data-cl-count');
            node.textContent = key === 'por_cobrar' ? money(counts[key]) : String(counts[key] || 0);
        });
    }

    function setQuickFilter(filter) {
        quickFilter = filter || 'total';
        document.querySelectorAll('[data-quick-filter]').forEach(function (card) {
            card.classList.toggle('is-active', card.getAttribute('data-quick-filter') === quickFilter);
        });
        // RONDA 78: el desplegable de estado muestra el filtro actual
        // cuando es un estado; si es un tipo o un especial (delivery,
        // sin repartidor, por cobrar) muestra "Todos los estados".
        if (stateFilter) {
            var esEstado = ['total', 'pendiente', 'en_preparacion', 'listo_envio', 'en_ruta', 'entregado'].indexOf(quickFilter) !== -1;
            stateFilter.value = esEstado ? quickFilter : 'total';
        }
        filterRows();
    }

    function resetFilters() {
        if (search) search.value = '';
        if (typeFilter) typeFilter.value = '';
        if (stateFilter) stateFilter.value = 'total';
        setQuickFilter('total');
    }

    function openModal(modal) {
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('.cl-modal.is-open')) document.body.style.overflow = '';
    }

    function limpiarNotaCliente(texto) {
        // RONDA 64: quita las etiquetas internas ([Tarjeta...], [Pago...],
        // [Cancelacion...]) y deja solo la nota del cliente, sin duplicados.
        var limpio = String(texto || '');
        limpio = limpio.replace(/\[(?:Tarjeta|Pago|Cancelaci[oó]n|Rechazo comprobante)[^\]]*\]/gi, ' ');
        var partes = limpio.split(/\||\r?\n/);
        var vistos = {};
        var resultado = [];
        partes.forEach(function (parte) {
            var valor = parte.trim();
            if (!valor) return;
            var clave = valor.toLowerCase();
            if (vistos[clave]) return;
            vistos[clave] = true;
            resultado.push(valor);
        });
        return resultado.join(' | ');
    }

    function actualizarCampoCancelacion() {
        // RONDA 64: el motivo solo se pide cuando el estado es Cancelado.
        var esCancelacion = stateSelect && stateSelect.value === 'Cancelado';
        if (cancelWrap) cancelWrap.hidden = !esCancelacion;
        if (!esCancelacion && notasCancelacion) notasCancelacion.value = '';
    }

    function openState(row) {
        activeRow = row;
        activeId = parseInt(row.getAttribute('data-id'), 10) || 0;
        // RONDA 64: al abrir el modal de otra fila el boton Guardar vuelve a
        // estar activo (antes quedaba bloqueado mientras el correo del cambio
        // anterior seguia enviandose y no se podia cambiar otra fila).
        if (saveState) saveState.disabled = false;
        // RONDA 64: muestra la nota del cliente en el modal, como el admin.
        var nota = limpiarNotaCliente(row.getAttribute('data-nota') || '');
        if (notaClienteEl) {
            notaClienteEl.textContent = nota || 'Sin nota del cliente.';
            notaClienteEl.classList.toggle('is-empty', nota === '');
        }
        if (notasCancelacion) notasCancelacion.value = '';
        var current = row.getAttribute('data-estado') || 'pendiente';
        var delivery = row.getAttribute('data-entrega') === 'delivery';
        var assigned = row.getAttribute('data-repartidor') === '1';
        var order = delivery
            ? ['pendiente', 'en_preparacion', 'listo_envio', 'en_camino', 'cancelado']
            : ['pendiente', 'en_preparacion', 'listo_recojo', 'entregado', 'cancelado'];

        stateSelect.innerHTML = order.map(function (code) {
            var item = states[code];
            var disabled = delivery && code === 'en_camino' && !assigned;
            return '<option value="' + esc(item.value) + '" data-code="' + code + '"' + (code === current ? ' selected' : '') + (disabled ? ' disabled' : '') + '>' + esc(item.label) + (disabled ? ' (asigna repartidor)' : '') + '</option>';
        }).join('');
        stateTitle.textContent = 'Cambiar estado · Pedido #' + String(activeId).padStart(5, '0');
        actualizarCampoCancelacion();
        openModal(stateModal);
        stateSelect.focus();
    }

    function saveOrderState() {
        if (!activeId || !activeRow || !stateSelect.value) return;
        var selected = stateSelect.options[stateSelect.selectedIndex];
        var code = selected.getAttribute('data-code');
        // RONDA 64: se captura la fila y el id en variables locales para que
        // un cambio en otra fila no revierta ni guarde en la fila equivocada.
        var filaActual = activeRow;
        var idActual = activeId;
        var esCancelacion = stateSelect.value === 'Cancelado';
        var motivo = esCancelacion && notasCancelacion ? notasCancelacion.value.trim() : '';
        if (esCancelacion && !motivo) {
            showToast('Describe el motivo de la cancelación.', true);
            if (notasCancelacion) notasCancelacion.focus();
            return;
        }
        var body = new FormData();
        body.append('id_pedido', String(idActual));
        body.append('estado', stateSelect.value);
        body.append('notas', motivo);
        body.append('csrf_token', (window.CAJERO_LOGISTICA && window.CAJERO_LOGISTICA.csrf) || '');
        saveState.disabled = true;

        // QA-209: actualizacion optimista — la fila se actualiza AL INSTANTE, sin
        // esperar al servidor (que tarda por el aviso por correo). Si el servidor
        // responde error, se revierte al estado anterior.
        var codigoPrevio = filaActual.getAttribute('data-estado') || 'pendiente';
        var badgePrevio = filaActual.querySelector('.cl-status');
        var claseBadgePrevia = badgePrevio ? badgePrevio.className : '';
        var textoBadgePrevio = badgePrevio ? badgePrevio.textContent : '';
        function aplicarEstadoFila(codigo) {
            filaActual.setAttribute('data-estado', codigo);
            var badge = filaActual.querySelector('.cl-status');
            if (badge && states[codigo]) {
                badge.className = 'cl-status cl-status--' + codigo;
                badge.textContent = states[codigo].label;
            }
            if (codigo === 'entregado' || codigo === 'cancelado') {
                var time = filaActual.querySelector('.cl-time');
                if (time) {
                    time.textContent = '—';
                    time.classList.remove('is-alert');
                }
                filaActual.classList.remove('is-alert');
            }
            updateSummary();
            filterRows();
        }
        aplicarEstadoFila(code);
        closeModal(stateModal);

        fetch('index.php?action=logistica_estado_cajero', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: body
        })
        .then(function (response) { return response.json(); })
        .then(function (result) {
            if (!result || !result.success) throw new Error((result && result.message) || 'No se pudo actualizar el estado.');
            showToast('Estado actualizado correctamente.', false);
        })
        .catch(function (error) {
            aplicarEstadoFila(codigoPrevio);
            if (badgePrevio) { badgePrevio.className = claseBadgePrevia; badgePrevio.textContent = textoBadgePrevio; }
            showToast(error.message || 'Error de conexión.', true);
        })
        .finally(function () { saveState.disabled = false; });
    }

    function openAsignar(row) {
        // RONDA 63: abre el modal "Asignar repartidor" del pedido de la fila.
        activeRow = row;
        activeId = parseInt(row.getAttribute('data-id'), 10) || 0;
        if (assignSelect) assignSelect.value = '';
        var title = document.getElementById('clAsignarTitle');
        if (title) title.textContent = 'Asignar repartidor · Pedido #' + String(activeId).padStart(5, '0');
        openModal(assignModal);
        if (assignSelect) assignSelect.focus();
    }

    function saveAsignarRepartidor() {
        if (!activeId || !activeRow || !assignSelect || !assignSelect.value) return;
        var body = new FormData();
        body.append('id_pedido', String(activeId));
        body.append('id_repartidor', assignSelect.value);
        body.append('csrf_token', (window.CAJERO_LOGISTICA && window.CAJERO_LOGISTICA.csrf) || '');
        saveAsignar.disabled = true;
        fetch('index.php?action=logistica_asignar_cajero', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: body
        })
        .then(function (response) { return response.json(); })
        .then(function (result) {
            if (!result || !result.success) throw new Error((result && result.message) || 'No se pudo asignar el repartidor.');
            // Ya tiene repartidor: 'En Camino' queda habilitado en el modal de estado.
            activeRow.setAttribute('data-repartidor', '1');
            closeModal(assignModal);
            showToast(result.message || 'Repartidor asignado correctamente.', false);
        })
        .catch(function (error) {
            showToast(error.message || 'Error de conexión.', true);
        })
        .finally(function () { saveAsignar.disabled = false; });
    }

    if (saveAsignar) saveAsignar.addEventListener('click', saveAsignarRepartidor);

    var ultimoTicketData = null;

    function setElText(id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = val;
    }

    function popularTicket(order, items) {
        var numPadded = String(order.id_pedido || activeId || 0).padStart(5, '0');
        var codigoDoc = order.codigo_pedido ? esc(order.codigo_pedido) : ('B001-' + numPadded);
        // RONDA 88: el cliente es quien compra, no quien cobra. En POS la cuenta
        // es la del cajero ("Cajero 1") y salia como cliente; el cliente real es
        // el nombre del pedido. En web el cliente es el titular de la cuenta.
        var isPosTicket = String(order.canal || '').toLowerCase() === 'pos';
        var customer = isPosTicket
            ? (order.cliente_nombre || 'PÚBLICO GENERAL')
            : (((order.usuario_nombre || '') + ' ' + (order.usuario_apellido || '')).trim() || order.cliente_nombre || 'PÚBLICO GENERAL');
        var isDelivery = String(order.tipo_entrega || '').toLowerCase() === 'delivery';
        var total = parseFloat(order.total || 0) || 0;
        var brutoGravado = 0, brutoExonerado = 0, baseGravSinRed = 0;
        (Array.isArray(items) ? items : []).forEach(function (it) {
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
        var montoRec = parseFloat(order.monto_recibido || 0);
        var vueltoPed = parseFloat(order.vuelto || 0);

        setElText('lblClTicketCodigo', codigoDoc);
        setElText('lblClTicketNumInt', 'N° Pedido: #' + numPadded);
        setElText('lblClTicketFecha', order.fecha || '--');
        setElText('lblClTicketCliente', customer.toUpperCase());

        var rowCorreo = document.getElementById('rowClTicketCorreo');
        if (rowCorreo) {
            if (order.usuario_correo) {
                rowCorreo.style.display = 'block';
                setElText('lblClTicketCorreo', order.usuario_correo);
            } else {
                rowCorreo.style.display = 'none';
            }
        }

        setElText('lblClTicketEntrega', isDelivery ? 'DELIVERY A DOMICILIO' : 'RECOJO EN TIENDA');

        var rowDirec = document.getElementById('rowClTicketDireccion');
        if (rowDirec) {
            if (isDelivery && order.direccion_envio) {
                rowDirec.style.display = 'block';
                setElText('lblClTicketDireccion', order.direccion_envio + (order.referencia ? (' (Ref: ' + order.referencia + ')') : ''));
            } else {
                rowDirec.style.display = 'none';
            }
        }

        setElText('lblClTicketMetodo', String(order.metodo_pago || order.pasarela_payment_type || 'EFECTIVO').toUpperCase());
        setElText('lblClTicketEstado', String(order.estado || 'PENDIENTE').toUpperCase());

        // RONDA 86: repartidor asignado y cobro por el delivery. Solo se
        // muestran si el pedido es delivery: en recojo no hay repartidor
        // ni cobro de delivery.
        var repNombreCl = ((order.repartidor_nombre || '') + ' ' + (order.repartidor_apellido || '')).trim();
        var rowRepCl = document.getElementById('rowClTicketRepartidor');
        if (rowRepCl) {
            if (isDelivery) {
                rowRepCl.style.display = 'block';
                setElText('lblClTicketRepartidor', repNombreCl !== '' ? repNombreCl.toUpperCase() : 'SIN ASIGNAR');
            } else {
                rowRepCl.style.display = 'none';
            }
        }
        var costoEnvioCl = parseFloat(order.costo_envio || 0);
        var rowDelivCl = document.getElementById('rowClTicketDelivery');
        if (rowDelivCl) {
            if (isDelivery && costoEnvioCl > 0) {
                rowDelivCl.style.display = 'block';
                setElText('lblClTicketDelivery', money(costoEnvioCl));
            } else {
                rowDelivCl.style.display = 'none';
            }
        }

        var tbody = document.getElementById('clTicketTbodyItems');
        if (tbody) {
            var rowsHtml = '';
            if (!items || items.length === 0) {
                rowsHtml = '<tr><td colspan="4" style="text-align:center; padding:8px 0; color:#64748b;">(Sin productos registrados)</td></tr>';
            } else {
                items.forEach(function (item) {
                    rowsHtml += '<tr>'
                        + '<td style="padding:3px 0; vertical-align:top;">' + (item.cantidad || 1) + '</td>'
                        + '<td style="padding:3px 4px; vertical-align:top;">' + esc(item.titulo || item.titulo_producto || 'Producto') + '</td>'
                        + '<td style="padding:3px 0; vertical-align:top; text-align:right;">' + parseFloat(item.precio_unitario || 0).toFixed(2) + '</td>'
                        + '<td style="padding:3px 0; vertical-align:top; text-align:right; font-weight:bold;">' + parseFloat(item.subtotal || 0).toFixed(2) + '</td>'
                        + '</tr>';
                });
            }
            tbody.innerHTML = rowsHtml;
        }

        setElText('lblClTicketOpGravada', money(opGravada));
        setElText('lblClTicketOpExonerada', money(opExonerada));
        setElText('lblClTicketIgv', money(igv));
        setElText('lblClTicketTotal', money(total));

        var rowEfectivo = document.getElementById('rowClTicketEfectivo');
        if (rowEfectivo) {
            if (montoRec > 0) {
                rowEfectivo.style.display = 'block';
                setElText('lblClTicketRecibido', money(montoRec));
                setElText('lblClTicketVuelto', money(vueltoPed));
            } else {
                rowEfectivo.style.display = 'none';
            }
        }

        var rowObs = document.getElementById('rowClTicketObs');
        if (rowObs) {
            var notaCliente = limpiarObservacionCliente(order.observacion || '');
            if (notaCliente !== '') {
                rowObs.style.display = 'block';
                setElText('lblClTicketObs', notaCliente);
            } else {
                rowObs.style.display = 'none';
            }
        }
    }

    function openDetail(id) {
        activeId = id;
        popularTicket({ id_pedido: id }, []);
        openModal(detailModal);

        fetch('index.php?action=logistica_detalle_cajero&id=' + encodeURIComponent(id), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (response) { return response.json(); })
        .then(function (result) {
            if (!result || !result.success || !result.data) throw new Error((result && result.message) || 'No se pudo cargar el pedido.');
            ultimoTicketData = result.data;
            popularTicket(result.data.pedido || {}, result.data.detalle || []);
        })
        .catch(function (error) {
            showToast(error.message || 'Error al cargar el comprobante.', true);
        });
    }

    function asegurarHtml2Pdf(callback) {
        if (typeof window.html2pdf !== 'undefined') { callback(); return; }
        var exist = document.querySelector('script[src*="html2pdf"]');
        if (exist) { exist.addEventListener('load', function () { callback(); }); return; }
        var s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
        s.onload = function () { callback(); };
        s.onerror = function () { showToast('No se pudo cargar la librería para exportar PDF.', true); };
        document.head.appendChild(s);
    }

    function descargarTicketPdf() {
        var ticketEl = document.getElementById('clTicketImprimible');
        if (!ticketEl) return;
        var idPed = (ultimoTicketData && ultimoTicketData.pedido && ultimoTicketData.pedido.id_pedido) || activeId || 0;
        var filename = 'Comprobante-Pedido-' + String(idPed).padStart(5, '0') + '.pdf';
        showToast('Generando PDF del comprobante...', false);
        asegurarHtml2Pdf(function () {
            var rect = ticketEl.getBoundingClientRect();
            var altoMm = Math.ceil((rect.height * 25.4) / 96) + 12;
            if (altoMm < 140) altoMm = 140;
            var opt = {
                margin: [4, 4, 4, 4],
                filename: filename,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, logging: false, scrollX: 0, scrollY: 0 },
                jsPDF: { unit: 'mm', format: [80, altoMm], orientation: 'portrait' }
            };
            window.html2pdf().set(opt).from(ticketEl).save().then(function () {
                showToast('Comprobante descargado con éxito.', false);
            }).catch(function () {
                showToast('No se pudo generar el archivo PDF.', true);
            });
        });
    }

    if (search) search.addEventListener('input', filterRows);
    if (typeFilter) typeFilter.addEventListener('change', function () {
        setQuickFilter('total');
    });
    // RONDA 78: elegir un estado en el desplegable filtra la tabla
    // igual que pulsar su tarjeta.
    if (stateFilter) stateFilter.addEventListener('change', function () {
        setQuickFilter(stateFilter.value || 'total');
    });
    if (clearFilters) clearFilters.addEventListener('click', resetFilters);
    if (summary) summary.addEventListener('click', function (event) {
        var card = event.target.closest('[data-quick-filter]');
        if (card) setQuickFilter(card.getAttribute('data-quick-filter'));
    });
    if (saveState) saveState.addEventListener('click', saveOrderState);
    if (stateSelect) stateSelect.addEventListener('change', actualizarCampoCancelacion);

    table.addEventListener('click', function (event) {
        var kebabButton = event.target.closest('.cl-kebab-button');
        if (kebabButton) {
            var kebab = kebabButton.closest('.cl-kebab');
            var willOpen = !kebab.classList.contains('is-open');
            closeMenus(kebab);
            kebab.classList.toggle('is-open', willOpen);
            // RONDA 65: el menu es position: fixed y se posiciona con las
            // coordenadas del boton en la ventana, asi .cl-table-wrap no lo
            // recorta (antes era absolute dentro de la tabla y el borde y las
            // acciones se cortaban). Si no cabe abajo, se abre hacia arriba.
            if (willOpen) {
                var menuEl = kebab.querySelector('.cl-kebab-menu');
                var rect = kebabButton.getBoundingClientRect();
                var altoMenu = menuEl ? menuEl.offsetHeight : 120;
                var abrirArriba = (window.innerHeight - rect.bottom) < (altoMenu + 8);
                var topMenu = abrirArriba ? Math.max(8, rect.top - altoMenu - 6) : rect.bottom + 6;
                var leftMenu = Math.max(8, rect.right - 168);
                if (menuEl) {
                    menuEl.style.top = topMenu + 'px';
                    menuEl.style.left = leftMenu + 'px';
                }
                kebab.classList.toggle('is-open-up', abrirArriba);
            }
            kebabButton.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            return;
        }
        var action = event.target.closest('.cl-action');
        if (!action) return;
        var row = action.closest('.cl-order-row');
        closeMenus();
        if (action.classList.contains('cl-action-state')) openState(row);
        if (action.classList.contains('cl-action-assign')) openAsignar(row);
        if (action.classList.contains('cl-action-detail')) openDetail(parseInt(action.getAttribute('data-id'), 10));
        // RONDA 86: seguimiento del pedido (hora de cada cambio de estado).
        if (action.classList.contains('cl-action-track') && typeof window.abrirSeguimientoPedido === 'function') window.abrirSeguimientoPedido(parseInt(action.getAttribute('data-id'), 10));
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.cl-kebab')) closeMenus();
    });
    // RONDA 65: el menu es fixed; al mover la pagina se cierra para que no
    // quede flotando lejos de su fila.
    window.addEventListener('scroll', function () { closeMenus(); }, true);

    document.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () { closeModal(button.closest('.cl-modal')); });
    });
    document.querySelectorAll('.cl-modal').forEach(function (modal) {
        modal.addEventListener('click', function (event) { if (event.target === modal) closeModal(modal); });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMenus();
            document.querySelectorAll('.cl-modal.is-open').forEach(closeModal);
        }
    });
    var btnPrint = document.getElementById('btnClTicketImprimir');
    if (btnPrint) btnPrint.addEventListener('click', function () { window.print(); });
    var btnPdf = document.getElementById('btnClTicketDescargarPdf');
    if (btnPdf) btnPdf.addEventListener('click', descargarTicketPdf);

    if (pageContainer && window.TblPagination) {
        paginator = window.TblPagination.create(pageContainer, {
            size: 5,
            rows: function () { return matchedRows; }
        });
    }
    filterRows();
})();
