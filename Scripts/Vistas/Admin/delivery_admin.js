// QA-38: lógica extraída de Views/Admin/delivery_admin.php (antes inline).
// La configuración del servidor llega por data-* en #delivConfigData, sin
// scripts inline, para que la navegación SPA no necesite window.eval (QA-19).
// QA-15: los campos se escapan con escDelivTicket() antes de interpolarlos
// en innerHTML; los datos embebidos usan JSON_HEX_* en el data-attribute.
(function() {
    const cfgEl = document.getElementById('delivConfigData');
    let listaEnvios = [];
    try { listaEnvios = JSON.parse((cfgEl && cfgEl.dataset.envios) || '[]'); } catch (e) { listaEnvios = []; }
    let filtroEstado = (cfgEl && cfgEl.dataset.filtro) || '';


    let busquedaTexto = '';
    let paginaActual = 1;
    let delivPageSize = 5;
    let accionDelivConfirmacion = null;
    let accionDelivCancelar = null;

    // Modal Confirmación (Imagen 3 / Ventas)
    window.abrirDelivConfirmacion = function(titulo, mensaje, accion, esPeligro = false, onCancel = null) {
        const modal = document.getElementById('delivConfirmModal');
        const titEl = document.getElementById('delivConfirmModalTitulo');
        const msgEl = document.getElementById('delivConfirmModalMsg');
        const iconBox = document.getElementById('delivConfirmIconBox');
        const btnProc = document.getElementById('btnDelivConfirmarProceder');

        if (titEl) titEl.textContent = titulo;
        if (msgEl) msgEl.textContent = mensaje;

        if (esPeligro) {
            if (iconBox) {
                iconBox.style.background = '#fee2e2';
                iconBox.style.color = '#dc2626';
                iconBox.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
            }
            if (btnProc) {
                btnProc.style.background = '#dc2626';
                btnProc.textContent = 'Sí, Continuar';
            }
        } else {
            if (iconBox) {
                iconBox.style.background = '#dcfce7';
                iconBox.style.color = '#15803d';
                iconBox.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>';
            }
            if (btnProc) {
                btnProc.style.background = '#15803d';
                btnProc.textContent = 'Sí, Confirmar';
            }
        }

        accionDelivConfirmacion = accion;
        accionDelivCancelar = onCancel;
        if (btnProc) {
            btnProc.onclick = function() {
                const fn = accionDelivConfirmacion;
                window.cerrarDelivConfirmacion(false);
                if (typeof fn === 'function') fn();
            };
        }
        if (modal) modal.style.display = 'flex';
    };

    window.cerrarDelivConfirmacion = function(esCancel = false) {
        const modal = document.getElementById('delivConfirmModal');
        if (modal) modal.style.display = 'none';
        if (esCancel && typeof accionDelivCancelar === 'function') {
            accionDelivCancelar();
        }
        accionDelivConfirmacion = null;
        accionDelivCancelar = null;
    };

    // Toast interactivo (Imagen 4)
    window.mostrarDelivToast = function(titulo, mensaje, esError = false) {
        const toast = document.getElementById('deliveryTopToast');
        if (!toast) return;

        const iconEl = toast.querySelector('.top-toast-icon');
        const strongEl = toast.querySelector('.top-toast-body strong');
        const spanEl = toast.querySelector('.top-toast-body span');
        const progEl = toast.querySelector('.top-toast-progress');

        const color = esError ? '#dc2626' : '#15803d';
        if (iconEl) {
            iconEl.style.background = color;
            iconEl.innerHTML = esError ? 
                '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>' :
                '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
        }
        if (strongEl) strongEl.textContent = titulo;
        if (spanEl) spanEl.textContent = mensaje;
        if (progEl) progEl.style.background = color;

        toast.classList.add('show');
        if (window._delivToastTimer) clearTimeout(window._delivToastTimer);
        window._delivToastTimer = setTimeout(() => toast.classList.remove('show'), 3800);
    };

    (function initToast() {
        const toast = document.getElementById('deliveryTopToast');
        const closeBtn = document.getElementById('deliveryToastClose');
        if (closeBtn && toast) {
            closeBtn.addEventListener('click', () => toast.classList.remove('show'));
        }
        if (toast && toast.classList.contains('show')) {
            window._delivToastTimer = setTimeout(() => toast.classList.remove('show'), 3800);
        }
    })();

    // Recalcular métricas de las tarjetas en vivo
    window.actualizarContadoresDelivUI = function() {
        let total = listaEnvios.length;
        let deliveryCount = 0;
        let sinRepartidor = 0;
        let recojo = 0;
        let pend = 0;
        let enPrep = 0;
        // RONDA 42 (QA-186): pedidos listos para envio.
        let listos = 0;
        let enRuta = 0;
        let entr = 0;
        let porCobrar = 0;

        listaEnvios.forEach(e => {
            const est = e.estado_delivery || 'Pendiente';
            const isRec = (e.tipo_entrega_norm === 'recojo');
            const metodo = (e.metodo_pago || '').toLowerCase();
            const esContraEntrega = metodo.includes('efectivo') || metodo.includes('contraentrega') || metodo.includes('contra entrega');
            
            if (isRec) {
                recojo++;
            } else {
                deliveryCount++;
                const sinRep = !e.id_repartidor || parseInt(e.id_repartidor) === 0 || !e.repartidor_nombre;
                if (sinRep && est !== 'Entregado' && est !== 'Fallido' && est !== 'Cancelado') {
                    sinRepartidor++;
                }
            }

            if (est === 'Pendiente') pend++;
            else if (est === 'En Preparacion' || est === 'En Preparación') enPrep++;
            else if (est === 'Listo para Envio') listos++;
            else if (est === 'En Ruta') enRuta++;
            else if (est === 'Entregado') entr++;

            if (!isRec && esContraEntrega && parseInt(e.cobrado_por_repartidor || 0) === 0 && est !== 'Fallido' && est !== 'Cancelado') {
                porCobrar += parseFloat(e.pedido_total || 0);
            }
        });

        const elTot = document.getElementById('lblTotalEnvios');
        const elDeliv = document.getElementById('lblDeliveryCount');
        const elSinRep = document.getElementById('lblSinRepartidorCount');
        const elPend = document.getElementById('lblPendientesCount');
        const elPrep = document.getElementById('lblEnPrepCount');
        const elListos = document.getElementById('lblListosCount');
        const elRuta = document.getElementById('lblEnRutaCount');
        const elRec = document.getElementById('lblRecojoCount');
        const elEntr = document.getElementById('lblEntregadosCount');
        const elCobrar = document.getElementById('lblTotalPorCobrar');

        if (elTot) elTot.textContent = total;
        if (elDeliv) elDeliv.textContent = deliveryCount;
        if (elSinRep) elSinRep.textContent = sinRepartidor;
        if (elPend) elPend.textContent = pend;
        if (elPrep) elPrep.textContent = enPrep;
        if (elListos) elListos.textContent = listos;
        if (elRuta) elRuta.textContent = enRuta;
        if (elRec) elRec.textContent = recojo;
        if (elEntr) elEntr.textContent = entr;
        if (elCobrar) elCobrar.textContent = 'S/ ' + porCobrar.toFixed(2);
    };

    window.filtrarEstadoDeliv = function(est) {
        filtroEstado = est;
        paginaActual = 1;
        document.querySelectorAll('.deliv-stat-card').forEach(c => c.classList.remove('active-card'));
        if (est === 'todos') document.getElementById('cardDelivTodos')?.classList.add('active-card');
        else if (est === 'delivery') document.getElementById('cardDelivTipoDelivery')?.classList.add('active-card');
        else if (est === 'sin_repartidor') document.getElementById('cardDelivSinRepartidor')?.classList.add('active-card');
        else if (est === 'Pendiente') document.getElementById('cardDelivPend')?.classList.add('active-card');
        else if (est === 'En Preparacion' || est === 'En Preparación') document.getElementById('cardDelivPrep')?.classList.add('active-card');
        // RONDA 42 (QA-186).
        else if (est === 'Listo para Envio') document.getElementById('cardDelivListos')?.classList.add('active-card');
        else if (est === 'En Ruta') document.getElementById('cardDelivRuta')?.classList.add('active-card');
        else if (est === 'recojo') document.getElementById('cardDelivRecojo')?.classList.add('active-card');
        else if (est === 'Entregado') document.getElementById('cardDelivEntr')?.classList.add('active-card');
        else if (est === 'por_cobrar') document.getElementById('cardDelivCobrar')?.classList.add('active-card');

        const selTipo = document.getElementById('filtroTipoSelect');
        if (selTipo) {
            if (est === 'recojo') selTipo.value = 'recojo';
            else if (est === 'delivery' || est === 'sin_repartidor') selTipo.value = 'delivery';
            else if (est === 'por_cobrar') selTipo.value = 'todos';
        }

        const selEstado = document.getElementById('filtroEstadoDelivSelect');
        if (selEstado) {
            const estadosValidos = ['todos', 'Pendiente', 'En Preparacion', 'Listo para Envio', 'En Ruta', 'Entregado', 'Fallido', 'Cancelado'];
            const estadoNormalizado = est === 'En Preparación' ? 'En Preparacion' : est;
            selEstado.value = estadosValidos.includes(estadoNormalizado) ? estadoNormalizado : 'todos';
        }

        renderizarTabla();
    };

    window.filtrarDeliveryEnVivo = function() {
        busquedaTexto = (document.getElementById('busquedaDelivInput')?.value || '').toLowerCase().trim();
        paginaActual = 1;
        renderizarTabla();
    };

    window.limpiarFiltrosDeliv = function() {
        const selTipo = document.getElementById('filtroTipoSelect');
        if (selTipo) selTipo.value = 'todos';
        const selEstado = document.getElementById('filtroEstadoDelivSelect');
        if (selEstado) selEstado.value = 'todos';
        const inpBusq = document.getElementById('busquedaDelivInput');
        if (inpBusq) inpBusq.value = '';
        busquedaTexto = '';
        window.filtrarEstadoDeliv('todos');
    };

    function rangoEstadoDeliv(estado) {
        const e = String(estado || '').toLowerCase().trim();
        if (e === 'pendiente') return 1;
        if (e === 'en preparacion' || e === 'en preparación') return 2;
        // RONDA 42 (QA-186): el pedido listo va antes de salir a ruta.
        if (e === 'listo para envio' || e === 'listo para envío') return 3;
        if (e === 'en ruta' || e === 'en camino' || e === 'listo para recojo') return 4;
        if (e === 'fallido' || e === 'cancelado') return 5;
        if (e === 'entregado') return 6;
        return 7;
    }

    function renderizarTabla() {
        const tbody = document.getElementById('tbodyDeliv');
        const pagContainer = document.getElementById('paginacionDelivBar');
        if (!tbody) return;

        const filtroTipo = document.getElementById('filtroTipoSelect')?.value || 'todos';

        const filtrados = listaEnvios.filter(env => {
            const est = env.estado_delivery || 'Pendiente';
            const isRec = (env.tipo_entrega_norm === 'recojo');
            const sinRep = !isRec && (!env.id_repartidor || parseInt(env.id_repartidor) === 0 || !env.repartidor_nombre);

            if (filtroTipo === 'delivery' && isRec) return false;
            if (filtroTipo === 'recojo' && !isRec) return false;

            if (filtroEstado !== 'todos') {
                if (filtroEstado === 'recojo') {
                    if (!isRec) return false;
                } else if (filtroEstado === 'delivery') {
                    if (isRec) return false;
                } else if (filtroEstado === 'sin_repartidor') {
                    if (isRec || !sinRep || est === 'Entregado' || est === 'Cancelado' || est === 'Fallido') return false;
                } else if (filtroEstado === 'En Ruta') {
                    if (est !== 'En Ruta') return false;
                } else if (filtroEstado === 'En Preparacion') {
                    if (est !== 'En Preparacion' && est !== 'En Preparación') return false;
                } else if (filtroEstado === 'por_cobrar') {
                    const metodo = (env.metodo_pago || '').toLowerCase();
                    const esContraEntrega = metodo.includes('efectivo') || metodo.includes('contraentrega') || metodo.includes('contra entrega');
                    if (isRec || !esContraEntrega || parseInt(env.cobrado_por_repartidor || 0) === 1 || est === 'Fallido' || est === 'Cancelado') return false;
                } else if (est !== filtroEstado) {
                    return false;
                }
            }

            if (busquedaTexto !== '') {
                const ped = (env.codigo_pedido || '#' + env.id_pedido).toLowerCase();
                const cli = (env.nombre_destinatario || '').toLowerCase();
                const dir = (env.direccion_destino || '').toLowerCase();
                const rep = ((env.repartidor_nombre || '') + ' ' + (env.repartidor_apellido || '')).toLowerCase();
                const met = (env.metodo_pago || '').toLowerCase();
                const tipo = isRec ? 'recojo tienda' : 'delivery';
                if (!ped.includes(busquedaTexto) && !cli.includes(busquedaTexto) && !dir.includes(busquedaTexto) && !rep.includes(busquedaTexto) && !met.includes(busquedaTexto) && !tipo.includes(busquedaTexto)) {
                    return false;
                }
            }
            return true;
        }).sort((a, b) => {
            const ra = rangoEstadoDeliv(a.estado_delivery);
            const rb = rangoEstadoDeliv(b.estado_delivery);
            if (ra !== rb) return ra - rb;
            const fa = a.pedido_fecha || '';
            const fb = b.pedido_fecha || '';
            if (fa !== fb) {
                if (ra >= 4) return fa < fb ? 1 : -1;
                return fa < fb ? -1 : 1;
            }
            const ia = parseInt(a.id_pedido, 10) || 0;
            const ib = parseInt(b.id_pedido, 10) || 0;
            return ra >= 4 ? ib - ia : ia - ib;
        });

        const total = filtrados.length;
        const totalPaginas = Math.ceil(total / delivPageSize) || 1;
        if (paginaActual > totalPaginas) paginaActual = totalPaginas;

        const inicio = (paginaActual - 1) * delivPageSize;
        const fin = Math.min(inicio + delivPageSize, total);
        const paginaItems = filtrados.slice(inicio, fin);

        if (paginaItems.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:36px; color:#94a3b8;">No se encontraron pedidos con el filtro aplicado.</td></tr>';
        } else {
            tbody.innerHTML = paginaItems.map(env => {
                const est = env.estado_delivery || 'Pendiente';
                const estClass = String(est).toLowerCase().replace(/[^a-z0-9_-]+/g, '_');
                const nroPed = env.codigo_pedido || ('#' + String(env.id_pedido).padStart(5, '0'));
                const repAsignado = env.repartidor_nombre ? (env.repartidor_nombre + ' ' + (env.repartidor_apellido || '')) : null;
                const isRec = (env.tipo_entrega_norm === 'recojo');
                const metodoPago = (env.metodo_pago || '').toLowerCase();
                const esContraEntrega = metodoPago.includes('efectivo') || metodoPago.includes('contraentrega') || metodoPago.includes('contra entrega');
                const minutos = Math.max(0, parseInt(env.minutos_espera || 0, 10));
                const finalizado = ['Entregado', 'Cancelado', 'Fallido'].includes(est);
                const demorado = !finalizado && minutos >= 20;
                const tiempo = minutos >= 60
                    ? `${Math.floor(minutos / 60)}h ${minutos % 60}m`
                    : `${minutos}m`;

                // RONDA 42 (QA-187): la fila del pedido listo lleva el mismo
                // diseno rojo que la fila demorada (fondo rosa + barra roja).
                const listoEnvio = (est === 'Listo para Envio');
                return `
                    <tr class="${demorado ? 'deliv-row-alert' : ''}${listoEnvio ? ' deliv-row-ready' : ''}">
                        <td>
                            <strong style="color:#0f172a; font-weight:800;">${escDelivTicket(nroPed)}</strong>
                            <div style="font-size:0.75rem; color:#64748b;">${escDelivTicket(env.metodo_pago || 'Pago en entrega')}</div>
                            
                        </td>
                        <td>
                            <div style="font-weight:700; color:#0f172a;">${escDelivTicket(env.nombre_destinatario || 'Cliente')}</div>
                            <span style="color:#475569; font-weight:600; font-size:0.82rem;">${escDelivTicket(env.celular_contacto || 'Sin cel.')}</span>
                        </td>
                        <td style="max-width:260px;">
                            ${isRec 
                                ? `<div style="font-size:0.85rem; color:#334155; font-weight:700;">Recojo en Tienda</div><small style="color:#64748b; font-size:0.75rem;">Local Principal - Mostrador</small>`
                                : `<div style="font-size:0.85rem; color:#334155; line-height:1.3;">${escDelivTicket(env.direccion_destino || '—')}</div>${env.referencia ? `<small style="color:#64748b; font-size:0.75rem;">Ref: ${escDelivTicket(env.referencia)}</small>` : ''}`
                            }
                        </td>
                        <td style="text-align:right;">
                            <span style="font-weight:800; font-size:1.02rem; color:#0f172a;">S/ ${parseFloat(env.pedido_total || 0).toFixed(2)}</span>
                            ${!isRec && esContraEntrega && parseInt(env.cobrado_por_repartidor) === 1 ? '<div style="font-size:0.70rem; color:#15803d; font-weight:700;">✓ Cobrado</div>' : ''}
                        </td>
                        <td>
                            ${isRec ? `
                                <span style="color:#64748b; font-size:0.80rem; font-style:italic;">No aplica (Recojo en tienda)</span>
                            ` : (repAsignado ? `
                                <div style="font-weight:700; color:#0f172a; font-size:0.85rem;">${escDelivTicket(repAsignado)}</div>
                                <small style="color:#64748b; font-size:0.75rem;">${escDelivTicket(env.repartidor_telefono || '')}</small>
                            ` : `
                                <span style="color:#94a3b8; font-style:italic; font-size:0.82rem;">Sin asignar</span>
                            `)}
                        </td>
                        <td style="text-align:center;">
                            <span class="deliv-time ${demorado ? 'is-alert' : ''}">${finalizado ? '—' : tiempo}</span>
                        </td>
                        <td style="text-align:center;">
                            <span class="status-pill ${estClass}">
                                ${escDelivTicket(est)}
                            </span>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <div class="table-kebab-container">
                                <button type="button" class="table-kebab-btn" aria-label="Acciones de delivery" title="Opciones">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                                </button>
                                <div class="table-kebab-menu">
                                    <button type="button" class="table-kebab-item" onclick="window.abrirDetallePedidoDeliv(${parseInt(env.id_pedido, 10) || 0}, ${parseInt(env.id_envio, 10) || 0})">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        Ver detalle
                                    </button>
                                    <!-- RONDA 86: seguimiento del pedido (hora de cada cambio de estado). -->
                                    <button type="button" class="table-kebab-item" onclick="window.abrirSeguimientoPedido(${parseInt(env.id_pedido, 10) || 0})">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                        Seguimiento
                                    </button>
                                    ${(!isRec && est === 'Listo para Envio') ? `
                                    <!-- RONDA 42 (QA-186): solo se puede asignar repartidor cuando el pedido ya esta listo para envio. -->
                                    <button type="button" class="table-kebab-item" onclick="window.abrirModalAsignar(${parseInt(env.id_envio, 10) || 0})">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/></svg>
                                        Asignar repartidor
                                    </button>
                                    ` : ''}
                                    ${(!isRec && est === 'Entregado') ? '' : `
                                    <button type="button" class="table-kebab-item btn-deliv-estado" data-deliv-envio="${parseInt(env.id_envio, 10) || 0}" data-deliv-pedido="${parseInt(env.id_pedido, 10) || 0}">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                        Cambiar estado
                                    </button>
                                    `}
                                </div>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        renderPaginador(pagContainer, totalPaginas, paginaActual);
    }

    function renderPaginador(container, totalPaginas, actual) {
        if (!container || !window.TblPagination) return;

        window.TblPagination.render(container, {
            pages: totalPaginas,
            page: actual,
            size: delivPageSize,
            onPage: window.cambiarPagina,
            onSize: function (size) {
                delivPageSize = size;
                paginaActual = 1;
                renderizarTabla();
            }
        });
    }

    window.cambiarPagina = function(p) {
        paginaActual = p;
        renderizarTabla();
    };

    window.cerrarModalDetalleDeliv = function() {
        const modal = document.getElementById('modalDetalleDeliv');
        if (modal) modal.style.display = 'none';
    };

    function escDelivTicket(s) {
        const el = document.createElement('div');
        el.textContent = String(s == null ? '' : s);
        return el.innerHTML;
    }

    function fechaDelivTicketFmt(f) {
        if (!f) return '--';
        const d = new Date(String(f).replace(' ', 'T'));
        if (isNaN(d.getTime())) return escDelivTicket(f);
        const dd = String(d.getDate()).padStart(2, '0');
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const yy = d.getFullYear();
        const hh = String(d.getHours()).padStart(2, '0');
        const mi = String(d.getMinutes()).padStart(2, '0');
        return dd + '/' + mm + '/' + yy + ' ' + hh + ':' + mi;
    }

    let ultimoTicketDelivData = null;

    function popularTicketDeliv(data, env) {
        env = env || {};
        ultimoTicketDelivData = data;
        const p = data.pedido || {};
        const prods = data.detalle || [];

        const setTxt = function(id, val) {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        const numPadded = String(p.id_pedido || 0).padStart(5, '0');
        const codigoDoc = p.codigo_pedido ? escDelivTicket(p.codigo_pedido) : ('B001-' + String(p.id_pedido || 0).padStart(6, '0'));
        // RONDA 88: el cliente es quien compra, no quien cobra. En POS la cuenta
        // es la del cajero ("Cajero 1") y salia como cliente; el cliente real es
        // el nombre del pedido. En web el cliente es el titular de la cuenta.
        const clienteNombre = String(p.canal || '').toLowerCase() === 'pos'
            ? (p.cliente_nombre || 'Cliente General')
            : (((p.usuario_nombre || '') + ' ' + (p.usuario_apellido || '')).trim() || (p.cliente_nombre || env.nombre_destinatario || 'Cliente General'));
        const isDelivery = (p.tipo_entrega === 'delivery' || env.tipo_entrega_norm === 'delivery');
        const total = parseFloat(p.total || env.pedido_total || 0);
        let brutoGravado = 0, brutoExonerado = 0, baseGravSinRed = 0;
        (Array.isArray(prods) ? prods : []).forEach(function(it) {
            const m = parseFloat(it.subtotal || 0) || 0;
            if (m <= 0) return;
            const cod = String(it.codigo_afectacion_igv || '10');
            const pct = it.porcentaje_igv !== undefined ? parseFloat(it.porcentaje_igv) : (cod === '10' ? 18 : 0);
            if (cod === '20' || (pct <= 0 && cod !== '30')) {
                brutoExonerado += m;
            } else if (cod !== '30') {
                brutoGravado += m;
                baseGravSinRed += m / (pct > 0 ? (1 + pct / 100) : 1.18);
            }
        });
        const opGravada = parseFloat(baseGravSinRed.toFixed(2));
        const opExonerada = parseFloat(brutoExonerado.toFixed(2));
        const igv = parseFloat((brutoGravado - opGravada).toFixed(2));
        const montoRec = parseFloat(p.monto_recibido || 0);
        const vueltoPed = parseFloat(p.vuelto || 0);

        setTxt('lblDelivTicketCodigo', codigoDoc);
        setTxt('lblDelivTicketNumInt', 'N° Pedido: #' + numPadded);
        setTxt('lblDelivTicketFecha', fechaDelivTicketFmt(p.fecha));
        setTxt('lblDelivTicketCliente', clienteNombre.toUpperCase());

        const rowCorreo = document.getElementById('rowDelivTicketCorreo');
        if (rowCorreo) {
            if (p.usuario_correo) {
                rowCorreo.style.display = 'block';
                setTxt('lblDelivTicketCorreo', p.usuario_correo);
            } else {
                rowCorreo.style.display = 'none';
            }
        }

        setTxt('lblDelivTicketEntrega', isDelivery ? 'DELIVERY A DOMICILIO' : 'RECOJO EN TIENDA');

        const rowDirec = document.getElementById('rowDelivTicketDireccion');
        const dirDest = p.direccion_envio || env.direccion_destino || '';
        if (rowDirec) {
            if (isDelivery && dirDest) {
                rowDirec.style.display = 'block';
                setTxt('lblDelivTicketDireccion', dirDest + (env.referencia ? (' (Ref: ' + env.referencia + ')') : ''));
            } else {
                rowDirec.style.display = 'none';
            }
        }

        setTxt('lblDelivTicketMetodo', (p.metodo_pago || env.metodo_pago || 'EFECTIVO').toUpperCase());
        setTxt('lblDelivTicketEstado', (env.estado_delivery || p.estado || 'PENDIENTE').toUpperCase());

        // RONDA 86: repartidor asignado y cobro por el delivery. Solo se
        // muestran si el pedido es delivery: en recojo no hay repartidor
        // ni cobro de delivery. El nombre viene del pedido (detalle_pedido_
        // admin) y si no, del envio de la lista.
        var repNombreDeliv = ((p.repartidor_nombre || '') + ' ' + (p.repartidor_apellido || '')).trim()
            || (env.repartidor_nombre || '');
        var rowRepDeliv = document.getElementById('rowDelivTicketRepartidor');
        if (rowRepDeliv) {
            if (isDelivery) {
                rowRepDeliv.style.display = 'block';
                setTxt('lblDelivTicketRepartidor', repNombreDeliv !== '' ? repNombreDeliv.toUpperCase() : 'SIN ASIGNAR');
            } else {
                rowRepDeliv.style.display = 'none';
            }
        }
        var costoEnvioDeliv = parseFloat(p.costo_envio || env.costo_delivery || 0);
        var rowDelivDeliv = document.getElementById('rowDelivTicketDelivery');
        if (rowDelivDeliv) {
            if (isDelivery && costoEnvioDeliv > 0) {
                rowDelivDeliv.style.display = 'block';
                setTxt('lblDelivTicketDelivery', 'S/ ' + costoEnvioDeliv.toFixed(2));
            } else {
                rowDelivDeliv.style.display = 'none';
            }
        }

        const tbody = document.getElementById('delivTicketTbodyItems');
        if (tbody) {
            let rows = '';
            if (prods.length === 0) {
                rows = '<tr><td colspan="4" style="text-align:center; padding:8px 0; color:#64748b;">(Sin productos registrados)</td></tr>';
            } else {
                prods.forEach(function(item) {
                    rows += '<tr>'
                        + '<td style="padding:3px 0; vertical-align:top;">' + (item.cantidad || 1) + '</td>'
                        + '<td style="padding:3px 4px; vertical-align:top;">' + escDelivTicket(item.titulo || 'Producto') + '</td>'
                        + '<td style="padding:3px 0; vertical-align:top; text-align:right;">' + parseFloat(item.precio_unitario || 0).toFixed(2) + '</td>'
                        + '<td style="padding:3px 0; vertical-align:top; text-align:right; font-weight:bold;">' + parseFloat(item.subtotal || 0).toFixed(2) + '</td>'
                        + '</tr>';
                });
            }
            tbody.innerHTML = rows;
        }

        setTxt('lblDelivTicketOpGravada', 'S/ ' + opGravada.toFixed(2));
        setTxt('lblDelivTicketOpExonerada', 'S/ ' + opExonerada.toFixed(2));
        setTxt('lblDelivTicketIgv', 'S/ ' + igv.toFixed(2));
        setTxt('lblDelivTicketTotal', 'S/ ' + total.toFixed(2));

        const rowEfectivo = document.getElementById('rowDelivTicketEfectivo');
        if (rowEfectivo) {
            if (montoRec > 0) {
                rowEfectivo.style.display = 'block';
                setTxt('lblDelivTicketRecibido', 'S/ ' + montoRec.toFixed(2));
                setTxt('lblDelivTicketVuelto', 'S/ ' + vueltoPed.toFixed(2));
            } else {
                rowEfectivo.style.display = 'none';
            }
        }

        const rowObs = document.getElementById('rowDelivTicketObs');
        if (rowObs) {
            let obs = limpiarNotaCliente(p.observacion || '') || limpiarNotaCliente(env.notas_entrega || '');
            const motivoCancelacion = extraerMotivoCancelacion(env);
            if (motivoCancelacion) {
                obs = (obs ? obs + ' | ' : '') + 'Motivo de cancelación: ' + motivoCancelacion;
            }
            if (obs) {
                rowObs.style.display = 'block';
                setTxt('lblDelivTicketObs', obs);
            } else {
                rowObs.style.display = 'none';
            }
        }
    }

    window.abrirDetallePedidoDeliv = function(idPedido, idEnvio) {
        const modal = document.getElementById('modalDetalleDeliv');
        if (!modal) return;

        const env = listaEnvios.find(e => parseInt(e.id_envio) === parseInt(idEnvio)) || {};
        modal.style.display = 'flex';
        popularTicketDeliv({ pedido: { id_pedido: idPedido }, detalle: [] }, env);

        fetch('index.php?action=detalle_pedido_admin&id=' + idPedido, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (!res || !res.success || !res.data) {
                if (window.mostrarDelivToast) window.mostrarDelivToast('Error', 'No se pudo cargar la boleta del pedido.', true);
                window.cerrarModalDetalleDeliv();
                return;
            }
            popularTicketDeliv(res.data, env);
        })
        .catch(() => {
            if (window.mostrarDelivToast) window.mostrarDelivToast('Error', 'Error de conexión al cargar la boleta.', true);
            window.cerrarModalDetalleDeliv();
        });
    };

    window.asegurarHtml2PdfDeliv = function(callback) {
        if (typeof window.html2pdf !== 'undefined') { callback(); return; }
        const exist = document.querySelector('script[src*="html2pdf"]');
        if (exist) { exist.addEventListener('load', function() { callback(); }); return; }
        const s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
        s.onload = function() { callback(); };
        s.onerror = function() {
            if (window.mostrarDelivToast) window.mostrarDelivToast('Error', 'No se pudo cargar la librería para exportar PDF.', true);
        };
        document.head.appendChild(s);
    };

    function descargarTicketDelivPdf() {
        const ticketEl = document.getElementById('delivTicketImprimible');
        if (!ticketEl) return;
        const idPed = (ultimoTicketDelivData && ultimoTicketDelivData.pedido) ? ultimoTicketDelivData.pedido.id_pedido : 0;
        const filename = 'Comprobante-Pedido-' + String(idPed).padStart(5, '0') + '.pdf';
        if (window.mostrarDelivToast) window.mostrarDelivToast('Generando PDF', 'Descargando comprobante...', false);
        window.asegurarHtml2PdfDeliv(function() {
            const rect = ticketEl.getBoundingClientRect();
            let altoMm = Math.ceil((rect.height * 25.4) / 96) + 12;
            if (altoMm < 140) altoMm = 140;
            const opt = {
                margin: [4, 4, 4, 4],
                filename: filename,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, logging: false, scrollX: 0, scrollY: 0 },
                jsPDF: { unit: 'mm', format: [80, altoMm], orientation: 'portrait' }
            };
            window.html2pdf().set(opt).from(ticketEl).save().then(function() {
                if (window.mostrarDelivToast) window.mostrarDelivToast('Descargado', 'Comprobante descargado con éxito.', false);
            }).catch(function() {
                if (window.mostrarDelivToast) window.mostrarDelivToast('Error', 'No se pudo generar el archivo PDF.', true);
            });
        });
    }

    const btnDelivTicketImprimir = document.getElementById('btnDelivTicketImprimir');
    if (btnDelivTicketImprimir) btnDelivTicketImprimir.addEventListener('click', function() { window.print(); });
    const btnDelivTicketDescargarPdf = document.getElementById('btnDelivTicketDescargarPdf');
    if (btnDelivTicketDescargarPdf) btnDelivTicketDescargarPdf.addEventListener('click', descargarTicketDelivPdf);

    const modalDetalleDelivEl = document.getElementById('modalDetalleDeliv');
    if (modalDetalleDelivEl) {
        modalDetalleDelivEl.addEventListener('click', function(e) {
            if (e.target === modalDetalleDelivEl) {
                window.cerrarModalDetalleDeliv();
            }
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.cerrarModalDetalleDeliv();
        }
    });

    window.abrirModalAsignar = function(idEnvio) {
        document.getElementById('idEnvioAsignar').value = idEnvio;
        document.getElementById('modalAsignar').style.display = 'flex';
    };
    window.cerrarModalAsignar = function() {
        document.getElementById('modalAsignar').style.display = 'none';
    };

    function limpiarNotaCliente(texto) {
        let limpio = String(texto || '');
        limpio = limpio.replace(/\[(?:Tarjeta|Pago|Cancelaci[oó]n|Rechazo comprobante)[^\]]*\]/gi, ' ');
        const partes = limpio.split(/\||\r?\n/);
        const vistos = {};
        const resultado = [];
        partes.forEach(function (parte) {
            const valor = parte.trim();
            if (!valor) return;
            if (/^(Horario|Programado)\s*:/i.test(valor)) return;
            const clave = valor.toLowerCase();
            if (vistos[clave]) return;
            vistos[clave] = true;
            resultado.push(valor);
        });
        return resultado.join(' ').trim();
    }

    function extraerMotivoCancelacion(env) {
        const texto = String((env && (env.notas_entrega || '')) || '') + ' ' + String((env && (env.observacion || '')) || '');
        const match = texto.match(/\[Cancelaci[oó]n:\s*([^\]]+)\]/i);
        return match ? match[1].trim() : '';
    }

    window.actualizarCampoCancelacionDeliv = function() {
        const sel = document.getElementById('selectNuevoEstado');
        const wrap = document.getElementById('delivCancelWrap');
        const txt = document.getElementById('txtNotasEstado');
        if (!sel || !wrap || !txt) return;
        const esCancelacion = sel.value === 'Fallido' || sel.value === 'Cancelado';
        wrap.classList.toggle('is-visible', esCancelacion);
        txt.required = esCancelacion;
        txt.disabled = !esCancelacion;
        if (!esCancelacion) txt.value = '';
    };

    window.abrirModalEstado = function(env) {
        const isRec = (env.tipo_entrega_norm === 'recojo');
        document.getElementById('idEnvioEstado').value = env.id_envio || 0;
        document.getElementById('idPedidoEstado').value = env.id_pedido || 0;

        const tit = document.getElementById('delivModalEstadoTitulo');
        const sub = document.getElementById('delivModalEstadoSubtitulo');
        const sel = document.getElementById('selectNuevoEstado');

        if (tit) tit.textContent = isRec ? 'Actualizar Estado — Recojo en Tienda' : 'Actualizar Estado — Envío Delivery';

        const sinRepartidor = !isRec && (!env.id_repartidor || parseInt(env.id_repartidor) === 0);
        if (sub) sub.textContent = isRec 
            ? 'Actualice la preparación del pedido para entrega al cliente en tienda.' 
            : (sinRepartidor
                ? 'Asigna un repartidor para poder marcar el envío como En Ruta.'
                : 'Cambie el progreso logístico del pedido.');

        if (sel) {
            let options = '';
            if (isRec) {
                options = `
                    <option value="Pendiente">Pendiente</option>
                    <option value="En Preparacion">En Preparación</option>
                    <option value="Listo para Recojo">Listo para Recojo</option>
                    <option value="Entregado">Entregado</option>
                    <option value="Cancelado">Cancelado</option>
                `;
            } else {
                options = `
                    <option value="Pendiente">Pendiente</option>
                    <option value="En Preparacion">En Preparación</option>
                    <option value="Listo para Envio">Listo para envío</option>
                    <option value="En Ruta"${sinRepartidor ? ' disabled' : ''}>En Ruta${sinRepartidor ? ' (asigna repartidor)' : ''}</option>
                    <option value="Fallido">Fallido / No entregado</option>
                `;
            }
            sel.innerHTML = options;
            sel.value = env.estado_delivery || 'Pendiente';
            if (sel.selectedIndex === -1) sel.value = 'Pendiente';
            if (sinRepartidor && sel.value === 'En Ruta') sel.value = 'Pendiente';
        }

        const notaCliente = limpiarNotaCliente(env.observacion || '');
        const notaDiv = document.getElementById('delivNotaCliente');
        if (notaDiv) {
            notaDiv.textContent = notaCliente || 'Sin nota del cliente.';
            notaDiv.classList.toggle('is-empty', notaCliente === '');
        }

        const txtNotas = document.getElementById('txtNotasEstado');
        if (txtNotas) {
            const estadoActual = env.estado_delivery || 'Pendiente';
            const esCancelacionActual = estadoActual === 'Fallido' || estadoActual === 'Cancelado';
            txtNotas.value = esCancelacionActual ? extraerMotivoCancelacion(env) : '';
        }
        window.actualizarCampoCancelacionDeliv();

        document.getElementById('modalEstado').style.display = 'flex';
    };
    window.cerrarModalEstado = function() {
        document.getElementById('modalEstado').style.display = 'none';
    };

    // AJAX: ASIGNAR REPARTIDOR CON MODAL DE CONFIRMACIÓN Y NOTIFICACIÓN ARRIBA
    window.enviarAsignarAjax = function(e) {
        e.preventDefault();
        const idEnvio = document.getElementById('idEnvioAsignar')?.value;
        const sel = document.getElementById('selectRepartidor');
        const idRepartidor = sel ? sel.value : null;

        if (!idEnvio || !idRepartidor) {
            if (typeof window.mostrarDelivToast === 'function') {
                window.mostrarDelivToast('Atención', 'Por favor selecciona un repartidor.', true);
            }
            return;
        }

        const optSelected = sel.options[sel.selectedIndex];
        const repNombre = optSelected.getAttribute('data-nombre') || '';
        const repApellido = optSelected.getAttribute('data-apellido') || '';
        const repTelefono = optSelected.getAttribute('data-telefono') || '';

        // Cerrar modal de asignación para que no quede visible debajo
        window.cerrarModalAsignar();

        window.abrirDelivConfirmacion(
            '¿Asignar repartidor al envío?',
            'El repartidor ' + repNombre + ' ' + repApellido + ' será asignado al despacho de este pedido.',
            function() {
                const formData = new FormData();
                formData.append('id_envio', idEnvio);
                formData.append('id_repartidor', idRepartidor);
                formData.append('is_ajax', '1');
                // QA-08: token CSRF (el form lleva Csrf::field()).
                const tokenAsignar = document.querySelector('#formAsignarRepartidor input[name="csrf_token"]');
                formData.append('csrf_token', tokenAsignar ? tokenAsignar.value : '');

                fetch('index.php?action=asignar_repartidor', {
                    method: 'POST',
                    body: formData,
                    headers: { 
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(r => r.json())
                .then(res => {
                    if (res && res.success) {
                        window.mostrarDelivToast('Éxito', res.message || 'Repartidor asignado con éxito.', false);
                        const item = listaEnvios.find(x => String(x.id_envio) === String(idEnvio));
                        if (item) {
                            item.id_repartidor = idRepartidor;
                            item.repartidor_nombre = repNombre;
                            item.repartidor_apellido = repApellido;
                            item.repartidor_telefono = repTelefono;
                        }
                        window.actualizarContadoresDelivUI();
                        renderizarTabla();
                    } else {
                        window.mostrarDelivToast('Error', (res && res.message) || 'No se pudo asignar el repartidor.', true);
                    }
                })
                .catch(() => {
                    window.mostrarDelivToast('Error', 'Error de conexión al asignar repartidor.', true);
                });
            },
            false,
            function() {
                document.getElementById('modalAsignar').style.display = 'flex';
            }
        );
    };

    // AJAX: CAMBIAR ESTADO DELIVERY/RECOJO CON MODAL DE CONFIRMACIÓN Y NOTIFICACIÓN ARRIBA
    window.enviarEstadoAjax = function(e) {
        e.preventDefault();
        const idEnvio = document.getElementById('idEnvioEstado')?.value || 0;
        const idPedido = document.getElementById('idPedidoEstado')?.value || 0;
        const idEnvioNum = parseInt(idEnvio, 10) || 0;
        const idPedidoNum = parseInt(idPedido, 10) || 0;
        const nuevoEstado = document.getElementById('selectNuevoEstado')?.value;
        const esCancelacion = nuevoEstado === 'Fallido' || nuevoEstado === 'Cancelado';
        const notas = esCancelacion ? ((document.getElementById('txtNotasEstado')?.value || '').trim()) : '';

        if ((idEnvioNum === 0 && idPedidoNum === 0) || !nuevoEstado) {
            return;
        }

        if (esCancelacion && !notas) {
            window.mostrarDelivToast('Atención', 'Indica el motivo de la cancelación.', true);
            return;
        }

        if (nuevoEstado === 'En Ruta' && idEnvioNum > 0) {
            const envio = listaEnvios.find(x => parseInt(x.id_envio) === idEnvioNum);
            if (!envio || !envio.id_repartidor || parseInt(envio.id_repartidor) === 0) {
                window.mostrarDelivToast('Atención', 'Asigna un repartidor antes de marcar el envío como En Ruta.', true);
                return;
            }
        }

        // Cerrar modal de estados inmediatamente
        window.cerrarModalEstado();

        window.abrirDelivConfirmacion(
            '¿Confirmar cambio de estado?',
            'El estado del pedido cambiará a: ' + nuevoEstado + '.' + (esCancelacion ? '<br>Motivo: ' + notas : ''),
            function() {
                // QA-209: actualizacion optimista — la tabla se actualiza AL
                // INSTANTE, sin esperar al servidor (que tarda por el aviso por
                // correo). Si el servidor responde error, se revierte al estado
                // anterior.
                const itemOpt = listaEnvios.find(x =>
                    (idEnvio && parseInt(x.id_envio) === parseInt(idEnvio)) ||
                    (idPedido && parseInt(x.id_pedido) === parseInt(idPedido))
                );
                const estadoPrevio = itemOpt ? itemOpt.estado_delivery : null;
                const notasPrevias = itemOpt ? (itemOpt.notas_entrega || '') : '';
                function aplicarEstadoOpt(estado, notasEntrega) {
                    if (!itemOpt) return;
                    itemOpt.estado_delivery = estado;
                    itemOpt.pedido_estado = estado;
                    itemOpt.notas_entrega = notasEntrega;
                    window.actualizarContadoresDelivUI();
                    renderizarTabla();
                }
                aplicarEstadoOpt(nuevoEstado, esCancelacion ? '[Cancelación: ' + notas + ']' : notasPrevias);

                const formData = new FormData();
                formData.append('id_envio', idEnvio);
                formData.append('id_pedido', idPedido);
                formData.append('nuevo_estado', nuevoEstado);
                formData.append('notas', notas);
                formData.append('is_ajax', '1');
                // QA-08: token CSRF (el form lleva Csrf::field()).
                const tokenEstado = document.querySelector('#formActualizarEstado input[name="csrf_token"]');
                formData.append('csrf_token', tokenEstado ? tokenEstado.value : '');

                fetch('index.php?action=actualizar_estado_delivery', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(r => r.json())
                .then(res => {
                    if (res && res.success) {
                        window.mostrarDelivToast('Éxito', res.message || 'Estado actualizado.', false);
                    } else {
                        if (itemOpt && estadoPrevio) aplicarEstadoOpt(estadoPrevio, notasPrevias);
                        window.mostrarDelivToast('Error', (res && res.message) || 'No se pudo actualizar el estado.', true);
                    }
                })
                .catch(() => {
                    if (itemOpt && estadoPrevio) aplicarEstadoOpt(estadoPrevio, notasPrevias);
                    window.mostrarDelivToast('Error', 'Error de conexión al actualizar estado.', true);
                });
            },
            false,
            function() {
                document.getElementById('modalEstado').style.display = 'flex';
            }
        );
    };

    // QA-15: el botón "Cambiar estado" ya no incrusta el objeto con
    // JSON.stringify dentro de onclick (rompible con comillas). Se resuelve
    // el envío desde listaEnvios en el listener delegado.
    // RONDA 39 (QA-183): el listener buscaba [data-deliv-estado], un
    // atributo que el botón NO tiene (tiene data-deliv-envio): el clic no
    // hacia nada y el modal nunca se abría. Ahora se busca por
    // data-deliv-pedido (único por pedido; el id_envio es 0 en todos los
    // recojos y no sirve para distinguirlos).
    document.addEventListener('click', function(e) {
        const btn = e.target && e.target.closest ? e.target.closest('[data-deliv-pedido]') : null;
        if (!btn) return;
        const idPedido = parseInt(btn.getAttribute('data-deliv-pedido'), 10) || 0;
        const env = listaEnvios.find(function(x) { return (parseInt(x.id_pedido, 10) || 0) === idPedido; });
        if (env && typeof window.abrirModalEstado === 'function') window.abrirModalEstado(env);
    });

    // Render inicial
    renderizarTabla();

    // QA-203 (actualizacion automatica): cada 30 s se piden los envios frescos
    // al servidor y se vuelve a dibujar la tabla y los contadores, sin recargar
    // la pagina. Solo actualiza si la pestana esta visible, si no hay ningun
    // modal abierto (para no interrumpir al usuario mientras trabaja) y si la
    // tabla sigue en la vista. Los filtros y la pagina que el usuario tiene
    // puestos se conservan (renderizarTabla los vuelve a aplicar). Si la
    // peticion falla, se conserva lo que se ve y se reintenta en el siguiente
    // ciclo. El intervalo anterior se limpia porque el SPA vuelve a ejecutar
    // este archivo cada vez que se entra a la vista.
    // RONDA 87: 'todos' es el centinela de la vista ("Todos los Estados"),
    // no un estado real; no se envia como filtro al servidor (antes la
    // actualizacion automatica pedia ?estado=todos y la tabla se vaciaba).
    let filtroServidorDeliv = (cfgEl && cfgEl.dataset.filtro) || '';
    if (filtroServidorDeliv === 'todos') filtroServidorDeliv = '';
    function actualizarEnviosDeliv() {
        if (document.visibilityState !== 'visible') return;
        if (!document.getElementById('tbodyDeliv')) return;
        const modalesDeliv = ['modalAsignar', 'modalEstado', 'modalDetalleDeliv', 'delivConfirmModal'];
        for (let i = 0; i < modalesDeliv.length; i++) {
            const m = document.getElementById(modalesDeliv[i]);
            if (m && m.style.display === 'flex') return;
        }
        const urlDeliv = 'index.php?action=delivery_admin_datos' + (filtroServidorDeliv ? '&estado=' + encodeURIComponent(filtroServidorDeliv) : '');
        fetch(urlDeliv, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function(r) { return r.ok ? r.json() : null; })
            .then(function(res) {
                if (!res || !res.ok || !Array.isArray(res.envios)) return;
                if (!document.getElementById('tbodyDeliv')) return;
                listaEnvios = res.envios;
                renderizarTabla();
                if (typeof window.actualizarContadoresDelivUI === 'function') window.actualizarContadoresDelivUI();
            })
            .catch(function() { /* sin conexion: se conserva lo visible y se reintenta */ });
    }
    if (window.__delivAutoRefreshId) { clearInterval(window.__delivAutoRefreshId); }
    window.__delivAutoRefreshId = setInterval(actualizarEnviosDeliv, 30000);
})();
