// Scripts/Vistas/Admin/proveedores_admin.js
// QA-204: extraido del <script> inline de Views/Admin/proveedores_admin.php.
// El codigo es el mismo; solo los datos (proveedores, productos, historial)
// ahora llegan por data-* del elemento #provConfigData (sin JS inline), para
// que el SPA cargue la vista sin recargar la pagina completa. Es un IIFE: el
// SPA puede re-ejecutarlo al volver a la vista sin redeclarar nada. El
// listener de click en document se registra una sola vez por carga de pagina
// (guarda window.__provDocClickInit).
// Recibe (data-proveedores, data-productos, data-historial): las listas en
// JSON. Devuelve: nada; define window.abrirModalProveedor,
// window.filtrarPorEstado, window.cambiarTab, window.cerrarModal y demas
// acciones de proveedores, y renderiza las tablas al cargar.
(function() {
    // QA-204: los datos llegan por data-* del elemento #provConfigData
    // (sin JS inline, para que el SPA cargue la vista sin recargar).
    const cfgProv = document.getElementById('provConfigData');
    const listaProveedores = cfgProv ? JSON.parse(cfgProv.dataset.proveedores || '[]') : [];
    const listaProductos   = cfgProv ? JSON.parse(cfgProv.dataset.productos || '[]') : [];
    const listaHistorial   = cfgProv ? JSON.parse(cfgProv.dataset.historial || '[]') : [];

    let provPageSize = 5;
    let histPageSize = 5;
    let paginaActualProv = 1;
    let paginaActualHist = 1;
    let filtroEstadoProv = 'todos';
    let busquedaProvTexto = '';
    let busquedaHistTexto = '';

    function init() {
        renderizarProveedores();
        renderizarHistorial();

        // QA-204: el SPA re-ejecuta este archivo al volver a la vista; el
        // listener en document solo se registra una vez por carga de pagina.
        if (!window.__provDocClickInit) {
            window.__provDocClickInit = true;
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.prod-search-wrapper')) {
                    const drop = document.getElementById('dropdownProductosCompra');
                    if (drop) drop.classList.remove('show');
                }
            });
        }
    }

    window.cambiarTab = function(tab) {
        const tabProv = document.getElementById('seccionProveedores');
        const tabHist = document.getElementById('seccionHistorial');
        const btnProv = document.getElementById('tabBtnProveedores');
        const btnHist = document.getElementById('tabBtnHistorial');

        if (tab === 'proveedores') {
            tabProv.style.display = 'block';
            tabHist.style.display = 'none';
            btnProv.classList.add('active');
            btnHist.classList.remove('active');
        } else {
            tabProv.style.display = 'none';
            tabHist.style.display = 'block';
            btnProv.classList.remove('active');
            btnHist.classList.add('active');
        }
    };

    window.filtrarPorEstado = function(estado) {
        window.cambiarTab('proveedores');
        filtroEstadoProv = estado;
        paginaActualProv = 1;

        document.querySelectorAll('.prov-stat-card-square').forEach(c => c.classList.remove('active-stat'));
        if (estado === 'todos') document.getElementById('cardTotal')?.classList.add('active-stat');
        if (estado === 'activos') document.getElementById('cardActivos')?.classList.add('active-stat');
        if (estado === 'inactivos') document.getElementById('cardInactivos')?.classList.add('active-stat');

        const select = document.getElementById('filtroEstadoSelect');
        if (select) select.value = estado;

        renderizarProveedores();
    };

    window.filtrarProveedoresEnVivo = function() {
        busquedaProvTexto = (document.getElementById('busquedaProveedores')?.value || '').toLowerCase().trim();
        paginaActualProv = 1;
        renderizarProveedores();
    };

    function renderizarProveedores() {
        const tbody = document.getElementById('tbodyProveedores');
        const paginacion = document.getElementById('paginacionProveedores');
        if (!tbody) return;

        const filtrados = listaProveedores.filter(p => {
            const esActivo = Number(p.activo) === 1 || (p.estado || '').toLowerCase() === 'activo';
            if (filtroEstadoProv === 'activos' && !esActivo) return false;
            if (filtroEstadoProv === 'inactivos' && esActivo) return false;

            if (busquedaProvTexto !== '') {
                const ruc = (p.ruc || '').toLowerCase();
                const razon = (p.razon_social || '').toLowerCase();
                const contacto = (p.contacto_nombre || '').toLowerCase();
                const correo = (p.correo || '').toLowerCase();
                const tel = (p.telefono || '').toLowerCase();
                if (!ruc.includes(busquedaProvTexto) && !razon.includes(busquedaProvTexto) && !contacto.includes(busquedaProvTexto) && !correo.includes(busquedaProvTexto) && !tel.includes(busquedaProvTexto)) {
                    return false;
                }
            }
            return true;
        });

        const total = filtrados.length;
        const totalPaginas = Math.ceil(total / provPageSize) || 1;
        if (paginaActualProv > totalPaginas) paginaActualProv = totalPaginas;

        const inicio = (paginaActualProv - 1) * provPageSize;
        const fin = Math.min(inicio + provPageSize, total);
        const itemsPagina = filtrados.slice(inicio, fin);

        if (itemsPagina.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:36px; color:#94a3b8;">No se encontraron proveedores coincidentes.</td></tr>';
        } else {
            tbody.innerHTML = itemsPagina.map(p => {
                const esActivo = Number(p.activo) === 1 || (p.estado || '').toLowerCase() === 'activo';
                const comprasCount = parseInt(p.total_compras || 0);
                // Ronda 4 (QA-64): el alias del modelo es 'monto_comprado'
                // (listarProveedores); 'monto_total' se conserva como
                // respaldo por si llegan datos antiguos. Antes siempre era 0.
                const montoComp = parseFloat(p.monto_comprado || p.monto_total || 0).toFixed(2);

                return `
                    <tr>
                        <td style="white-space: nowrap;"><span class="badge-ruc">${p.ruc || 'S/N'}</span></td>
                        <td>
                            <div style="font-weight:700; color:#0f172a; line-height: 1.25;">${p.razon_social || ''}</div>
                            <div style="font-size:0.75rem; color:#64748b;">${p.direccion || 'Sin dirección'}</div>
                        </td>
                        <td><div style="font-weight:600; color:#0f172a; font-size:0.85rem;">${p.contacto_nombre || 'No asignado'}</div></td>
                        <td style="white-space: nowrap;"><span style="font-weight:600; color:#334155; font-size:0.85rem;">${p.telefono || 'Sin teléfono'}</span></td>
                        <td><span style="color:#64748b; font-size:0.82rem; word-break: break-all;">${p.correo || 'Sin correo'}</span></td>
                        <td style="white-space: nowrap;">
                            <span class="status-pill ${esActivo ? 'activo' : 'inactivo'}">
                                ${esActivo ? 'Activo' : 'Inactivo'}
                            </span>
                        </td>
                        <td style="text-align: center; white-space: nowrap;"><span style="font-weight:700; color:#0f172a;">${comprasCount}</span></td>
                        <td style="text-align: right; white-space: nowrap;"><span style="font-weight:800; color:#0f172a;">S/ ${montoComp}</span></td>
                        <td style="text-align: right; white-space: nowrap;">
                            <div class="table-kebab-container">
                                <!-- RONDA 77: los 3 puntos son iguales a los
                                     de Productos y Usuarios: circulos rellenos
                                     de 18px. Antes eran circulos con borde de
                                     17px y se veian distintos. -->
                                <button type="button" class="table-kebab-btn" aria-label="Acciones del proveedor" title="Opciones">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                                </button>
                                <div class="table-kebab-menu">
                                    <!-- RONDA 76: el menu es solo Editar /
                                         Desactivar / Eliminar, igual que en
                                         Productos. Se quito "Ver compras" y
                                         se agrego Eliminar, que solo sale si
                                         el proveedor no tiene compras (un
                                         proveedor con compras solo se
                                         inactiva, no se borra). -->
                                    <button type="button" class="table-kebab-item" onclick='abrirModalEditarProveedorPorId(${p.id_proveedor})'>
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        Editar
                                    </button>
                                    <button type="button" class="table-kebab-item ${esActivo ? 'danger' : ''}" onclick="confirmarCambioEstado(${p.id_proveedor}, '${esActivo ? 'inactivar' : 'activar'}')">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                                        ${esActivo ? 'Desactivar' : 'Activar'}
                                    </button>
                                    ${comprasCount === 0 ? `<button type="button" class="table-kebab-item danger" onclick="confirmarEliminarProveedor(${p.id_proveedor})">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/></svg>
                                        Eliminar
                                    </button>` : ''}
                                </div>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        if (paginacion && window.TblPagination) {
            window.TblPagination.render(paginacion, {
                pages: totalPaginas,
                page: paginaActualProv,
                size: provPageSize,
                onPage: (p) => {
                    paginaActualProv = p;
                    renderizarProveedores();
                    document.getElementById('seccionProveedores')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                },
                onSize: (size) => {
                    provPageSize = size;
                    paginaActualProv = 1;
                    renderizarProveedores();
                }
            });
        }
    }

    window.filtrarHistorialEnVivo = function() {
        busquedaHistTexto = (document.getElementById('busquedaHistorial')?.value || '').toLowerCase().trim();
        paginaActualHist = 1;
        renderizarHistorial();
    };

    function renderizarHistorial() {
        const tbody = document.getElementById('tbodyHistorial');
        const paginacion = document.getElementById('paginacionHistorial');
        if (!tbody) return;

        const filtrados = listaHistorial.filter(h => {
            if (busquedaHistTexto !== '') {
                // Ronda 4 (QA-64): el modelo devuelve numero_comprobante,
                // proveedor_nombre y usuario_nombre; se aceptan tambien los
                // nombres viejos (nro_comprobante, proveedor_razon_social,
                // proveedor) por si llegan datos de una copia anterior.
                const nro = (h.numero_comprobante || h.nro_comprobante || '').toLowerCase();
                const tipo = (h.tipo_comprobante || '').toLowerCase();
                const prov = (h.proveedor_nombre || h.proveedor_razon_social || h.proveedor || '').toLowerCase();
                const usu = (h.usuario_nombre || '').toLowerCase();
                if (!nro.includes(busquedaHistTexto) && !tipo.includes(busquedaHistTexto) && !prov.includes(busquedaHistTexto) && !usu.includes(busquedaHistTexto)) {
                    return false;
                }
            }
            return true;
        });

        const total = filtrados.length;
        const totalPaginas = Math.ceil(total / histPageSize) || 1;
        if (paginaActualHist > totalPaginas) paginaActualHist = totalPaginas;

        const inicio = (paginaActualHist - 1) * histPageSize;
        const fin = Math.min(inicio + histPageSize, total);
        const itemsPagina = filtrados.slice(inicio, fin);

        if (itemsPagina.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:36px; color:#94a3b8;">No hay compras registradas en este período.</td></tr>';
        } else {
            tbody.innerHTML = itemsPagina.map(h => {
                // Ronda 4 (QA-64): mismos alias del modelo (fecha_compra,
                // numero_comprobante, proveedor_nombre, total) con respaldo
                // a los nombres viejos; el total se calcula de
                // cantidad*costo_unitario si no viene calculado.
                const fecha = h.fecha_compra || h.fecha || 'Reciente';
                const totalNum = (h.total !== undefined && h.total !== null && h.total !== '')
                    ? parseFloat(h.total)
                    : (parseFloat(h.cantidad || 0) * parseFloat(h.costo_unitario || 0));
                const totalC = totalNum.toFixed(2);
                const nroComp = h.numero_comprobante || h.nro_comprobante || 'S/N';
                const provNom = h.proveedor_nombre || h.proveedor_razon_social || h.proveedor || 'Proveedor Desconocido';
                return `
                    <tr>
                        <td><div style="font-weight:700; color:#0f172a;">${fecha}</div></td>
                        <td><span style="font-weight:700; color:#2563eb; font-family:monospace;">${h.tipo_comprobante || 'Compra'} - ${nroComp}</span></td>
                        <td><div style="font-weight:700; color:#0f172a;">${provNom}</div></td>
                        <td><span style="font-size:0.95rem; font-weight:800; color:#15803d;">S/ ${totalC}</span></td>
                        <td><span class="status-pill activo">${h.estado || 'Procesada'}</span></td>
                        <td><span style="color:#64748b; font-size:0.82rem;">${h.usuario_nombre || 'Administrador'}</span></td>
                    </tr>
                `;
            }).join('');
        }

        if (paginacion && window.TblPagination) {
            window.TblPagination.render(paginacion, {
                pages: totalPaginas,
                page: paginaActualHist,
                size: histPageSize,
                onPage: (p) => {
                    paginaActualHist = p;
                    renderizarHistorial();
                    document.getElementById('seccionHistorial')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                },
                onSize: (size) => {
                    histPageSize = size;
                    paginaActualHist = 1;
                    renderizarHistorial();
                }
            });
        }
    }

    // MODAL CONTROL
    window.abrirModal = function(id) {
        const m = document.getElementById(id);
        if (m) {
            m.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    };

    window.cerrarModal = function(id) {
        const m = document.getElementById(id);
        if (m) {
            m.style.display = 'none';
            document.body.style.overflow = '';
        }
    };

    // RONDA 67: telefono de Peru: 9 digitos, empieza con 9, se muestra
    // separado cada 3 (9XX XXX XXX). Recibe: lo que teclea el usuario.
    // Devuelve: el texto formateado. Solo guarda digitos.
    window.formatearTelefonoPeru = function(valor) {
        var d = String(valor || '').replace(/\D/g, '').slice(0, 9);
        if (d.length <= 3) return d;
        if (d.length <= 6) return d.slice(0, 3) + ' ' + d.slice(3);
        return d.slice(0, 3) + ' ' + d.slice(3, 6) + ' ' + d.slice(6);
    };
    window.telefonoPeruValido = function(valor) {
        var d = String(valor || '').replace(/\D/g, '');
        return d === '' || /^9\d{8}$/.test(d);
    };
    (function() {
        var tel = document.getElementById('prov_telefono');
        var form = document.getElementById('formProveedor');
        if (tel) {
            tel.addEventListener('input', function() {
                var pos = tel.selectionStart;
                tel.value = window.formatearTelefonoPeru(tel.value);
                try { tel.setSelectionRange(pos, pos); } catch (e) { /* sin cursor */ }
            });
            tel.addEventListener('blur', function() {
                if (!window.telefonoPeruValido(tel.value)) {
                    tel.setCustomValidity('El teléfono debe ser un número de Perú: 9 dígitos y empezar con 9 (ej: 914 412 241).');
                } else {
                    tel.setCustomValidity('');
                }
            });
        }
        if (form) {
            form.addEventListener('submit', function(e) {
                var t = document.getElementById('prov_telefono');
                if (t && !window.telefonoPeruValido(t.value)) {
                    e.preventDefault();
                    t.setCustomValidity('El teléfono debe ser un número de Perú: 9 dígitos y empezar con 9 (ej: 914 412 241).');
                    t.reportValidity();
                    t.focus();
                }
            });
        }
    })();

    window.abrirModalProveedor = function() {
        document.getElementById('modalProvTitle').textContent = 'Nuevo Proveedor';
        document.getElementById('formProveedor').reset();
        document.getElementById('prov_id').value = '';
        document.getElementById('btnGuardarProv').textContent = 'Guardar Proveedor';
        window.abrirModal('modalProveedor');
    };

    window.abrirModalEditarProveedor = function(p) {
        document.getElementById('modalProvTitle').textContent = 'Editar Proveedor';
        document.getElementById('prov_id').value = p.id_proveedor || '';
        document.getElementById('prov_ruc').value = p.ruc || '';
        document.getElementById('prov_razon').value = p.razon_social || '';
        document.getElementById('prov_contacto').value = p.contacto_nombre || '';
        document.getElementById('prov_telefono').value = window.formatearTelefonoPeru ? window.formatearTelefonoPeru(p.telefono || '') : (p.telefono || '');
        document.getElementById('prov_correo').value = p.correo || '';
        document.getElementById('prov_direccion').value = p.direccion || '';
        document.getElementById('btnGuardarProv').textContent = 'Actualizar Proveedor';
        window.abrirModal('modalProveedor');
    };

    // Ronda 4 (QA-64): el boton Editar pasaba el objeto entero con
    // JSON.stringify dentro del atributo onclick; una razon social con
    // apostrofe (p. ej. D'Agostino) rompia el HTML y el clic no hacia nada.
    // Ahora solo viaja el id y el objeto se busca en listaProveedores.
    window.abrirModalEditarProveedorPorId = function(id) {
        const prov = listaProveedores.find(item => Number(item.id_proveedor) === Number(id));
        if (prov) window.abrirModalEditarProveedor(prov);
    };

    window.abrirModalCompra = function() {
        document.getElementById('formCompra').reset();
        document.getElementById('compra_id_producto').value = '';
        document.getElementById('productoSeleccionadoInfo').style.display = 'none';
        document.getElementById('lblTotalCompra').textContent = 'S/ 0.00';
        document.getElementById('lblPrecioVentaActual').textContent = '0.00';
        document.getElementById('compra_precio_venta').value = '';
        window.cambiarTipoIngreso('existente');
        window.abrirModal('modalCompra');
    };

    // Búsqueda en vivo de productos con SKU
    window.buscarProductoEnModal = function(query) {
        const drop = document.getElementById('dropdownProductosCompra');
        const q = (query || '').toLowerCase().trim();

        const filtrados = listaProductos.filter(p => {
            const nom = (p.nombre || p.titulo || '').toLowerCase();
            const sku = (p.codigo || p.sku || p.codigo_barras || ('PROD-' + String(p.id_producto).padStart(4, '0'))).toLowerCase();
            return nom.includes(q) || sku.includes(q);
        });

        if (filtrados.length === 0) {
            drop.innerHTML = '<div style="padding:10px; font-size:0.84rem; color:#94a3b8; text-align:center;">No hay productos con ese nombre o SKU</div>';
        } else {
            drop.innerHTML = filtrados.slice(0, 15).map(p => {
                const skuFormatted = p.codigo || p.sku || ('PROD-' + String(p.id_producto).padStart(4, '0'));
                const nom = p.nombre || p.titulo || '';
                return `
                    <div class="prod-dropdown-item" onclick='seleccionarProductoCompraPorId(${p.id_producto})'>
                        <div>
                            <div style="font-weight:700; color:#0f172a; font-size:0.88rem;">${nom}</div>
                            <div class="prod-badge-sku">SKU: ${skuFormatted}</div>
                        </div>
                        <div style="font-size:0.78rem; font-weight:700; color:#64748b; background:#f1f5f9; padding:2px 8px; border-radius:6px;">
                            Stock: ${p.stock || p.stock_actual || 0} unds
                        </div>
                    </div>
                `;
            }).join('');
        }
        drop.classList.add('show');
    };

    // Ronda 4 (QA-64): igual que Editar: el dropdown pasaba el producto
    // entero con JSON.stringify en el onclick y un nombre con apostrofe lo
    // rompia; ahora solo viaja el id y se busca en listaProductos.
    window.seleccionarProductoCompraPorId = function(id) {
        const prod = listaProductos.find(item => Number(item.id_producto) === Number(id));
        if (prod) window.seleccionarProductoCompra(prod);
    };

    window.seleccionarProductoCompra = function(prod) {
        document.getElementById('compra_id_producto').value = prod.id_producto;
        const skuFormatted = prod.codigo || prod.sku || ('PROD-' + String(prod.id_producto).padStart(4, '0'));
        const nom = prod.nombre || prod.titulo || '';
        document.getElementById('buscadorProductoCompra').value = `${nom} (${skuFormatted}${prod.codigo_barras ? ' | Cód: ' + prod.codigo_barras : ''})`;

        document.getElementById('lblProductoSeleccionado').textContent = `${nom} | SKU: ${skuFormatted} | Código: ${prod.codigo_barras || 'S/C'} | Stock: ${prod.stock || prod.stock_actual || 0} unds`;
        document.getElementById('productoSeleccionadoInfo').style.display = 'block';

        // Prellenar costo unitario si existe
        if (prod.precio_costo && parseFloat(prod.precio_costo) > 0) {
            document.getElementById('compra_costo').value = parseFloat(prod.precio_costo).toFixed(2);
        } else if (prod.costo_unitario && parseFloat(prod.costo_unitario) > 0) {
            document.getElementById('compra_costo').value = parseFloat(prod.costo_unitario).toFixed(2);
        }

        // Prellenar precio de venta actual y habilitar edición
        const precioVenta = parseFloat(prod.precio || 0);
        document.getElementById('lblPrecioVentaActual').textContent = precioVenta.toFixed(2);
        document.getElementById('compra_precio_venta').value = precioVenta > 0 ? precioVenta.toFixed(2) : '';

        document.getElementById('dropdownProductosCompra').classList.remove('show');
        window.calcularTotalCompra();
    };

    // QA-70 (Ronda 5): registrar un producto nuevo por código de barras.
    // Antes era el flujo que seguía al diálogo nativo del escáner; ahora
    // lo dispara el botón del modal propio modalConfirmacion.
    window.registrarNuevoProductoPorCodigo = function(codigo) {
        cambiarTipoIngreso('nuevo');
        const inputCB = document.getElementById('nuevo_codigo_barras');
        const inputSKU = document.getElementById('nuevo_sku');
        if (inputCB) inputCB.value = codigo;
        if (inputSKU && !inputSKU.value) inputSKU.value = codigo;
        document.getElementById('nuevo_nombre')?.focus();
    };

    window.abrirCamScannerCompraProveedor = function() {
        const doOpen = function() {
            if (typeof UniversalCameraScanner !== 'undefined' && typeof UniversalCameraScanner.open === 'function') {
                UniversalCameraScanner.open({
                    title: 'Registrar Compra — Escanear Código de Producto',
                    subtitle: 'El celular vinculado lee el código y lo transmite a esta PC',
                    continuous: false,
                    onScan: function (codigo) {
                        const codLimpio = codigo.trim().toLowerCase();
                        const encontrado = listaProductos.find(p => {
                            const cb = (p.codigo_barras || '').toLowerCase();
                            const cod = (p.codigo || '').toLowerCase();
                            const sku = (p.sku || '').toLowerCase();
                            return cb === codLimpio || cod === codLimpio || sku === codLimpio;
                        });

                        if (encontrado) {
                            seleccionarProductoCompra(encontrado);
                        } else {
                            setTimeout(() => {
                                // QA-70 (Ronda 5): confirmación con el modal
                                // propio modalConfirmacion (mismo patrón que
                                // confirmarCambioEstado): título, texto, X
                                // verde; acción no peligrosa, botón verde.
                                const iconWrapper = document.getElementById('confIconoWrapper');
                                const icon = document.getElementById('confIcono');
                                const btn = document.getElementById('confBtnProceder');
                                const titulo = document.getElementById('confTitulo');
                                const mensaje = document.getElementById('confMensaje');
                                if (iconWrapper) iconWrapper.style.background = '#dcfce7';
                                if (icon) {
                                    icon.setAttribute('stroke', '#15803d');
                                    icon.innerHTML = '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>';
                                }
                                if (titulo) titulo.textContent = 'Registrar nuevo producto';
                                if (mensaje) mensaje.textContent = `No se encontró ningún producto con el código de barras "${codigo}". ¿Deseas registrar un nuevo producto con este código?`;
                                if (btn) {
                                    btn.textContent = 'Registrar producto';
                                    btn.style.background = '#15803d';
                                    btn.onclick = function() {
                                        window.cerrarModal('modalConfirmacion');
                                        window.registrarNuevoProductoPorCodigo(codigo);
                                    };
                                }
                                window.abrirModal('modalConfirmacion');
                            }, 350);
                        }
                    }
                });
            }
        };

        if (window.ensureCameraScanner) {
            window.ensureCameraScanner(doOpen);
        } else {
            doOpen();
        }
    };

    window.cambiarTipoIngreso = function(tipo) {
        const btnEx = document.getElementById('btnTipoExistente');
        const btnNu = document.getElementById('btnTipoNuevo');
        const boxEx = document.getElementById('boxProductoExistente');
        const boxNu = document.getElementById('boxProductoNuevo');
        const inputT = document.getElementById('tipoIngresoInput');

        if (tipo === 'existente') {
            btnEx?.classList.add('active');
            btnNu?.classList.remove('active');
            if (boxEx) boxEx.style.display = 'block';
            if (boxNu) boxNu.style.display = 'none';
            if (inputT) inputT.value = 'existente';
            document.getElementById('nuevo_nombre').required = false;
            document.getElementById('nuevo_categoria').required = false;
        } else {
            btnNu?.classList.add('active');
            btnEx?.classList.remove('active');
            if (boxEx) boxEx.style.display = 'none';
            if (boxNu) boxNu.style.display = 'block';
            if (inputT) inputT.value = 'nuevo';
            document.getElementById('nuevo_nombre').required = true;
            document.getElementById('nuevo_categoria').required = true;
        }
    };

    window.calcularTotalCompra = function() {
        const cant = parseFloat(document.getElementById('compra_cantidad')?.value || 0);
        const costo = parseFloat(document.getElementById('compra_costo')?.value || 0);
        const total = cant * costo;
        const lbl = document.getElementById('lblTotalCompra');
        if (lbl) lbl.textContent = 'S/ ' + total.toFixed(2);
    };

    let proveedorEstadoPendiente = null;
    let proveedorEliminarPendiente = null;

    window.mostrarAvisoToast = function(tipo, titulo, mensaje) {
        if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
            if (typeof SPA.createToastContainer === 'function') SPA.createToastContainer();
            SPA.toast(tipo, titulo, mensaje, 4000);
            return;
        }
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            document.body.appendChild(container);
        }
        const toast = document.createElement('div');
        toast.className = 'custom-toast toast-' + tipo + ' toast-show';
        toast.style.cssText = 'position:fixed;right:20px;top:20px;z-index:99999;display:flex;align-items:center;gap:12px;width:min(420px,calc(100vw - 32px));padding:14px 18px;background:#fff;border-radius:14px;box-shadow:0 12px 32px rgba(15,23,42,.2);border:1px solid ' + (tipo === 'error' ? '#fecaca' : '#bbf7d0') + ';color:#0f172a;';
        const icon = document.createElement('span');
        icon.className = 'toast-icon';
        icon.innerHTML = tipo === 'error'
            ? '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>'
            : '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#15803d" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><path d="m9 11 3 3L22 4"></path></svg>';
        const content = document.createElement('div');
        content.style.cssText = 'flex:1;';
        const t = document.createElement('div');
        t.style.cssText = 'font-weight:700;font-size:0.95rem;color:#0f172a;margin-bottom:2px;';
        t.textContent = titulo;
        const desc = document.createElement('div');
        desc.style.cssText = 'font-size:0.86rem;color:#475569;';
        desc.textContent = mensaje;
        content.append(t, desc);
        const close = document.createElement('button');
        close.type = 'button';
        close.style.cssText = 'background:none;border:none;cursor:pointer;color:#94a3b8;padding:4px;display:flex;';
        close.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
        toast.append(icon, content, close);
        container.appendChild(toast);
        const removeFn = function() {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-10px)';
            toast.style.transition = 'all 0.3s ease';
            setTimeout(function() { toast.remove(); }, 300);
        };
        close.addEventListener('click', removeFn);
        setTimeout(removeFn, 4500);
    };

    // Ronda 4 (QA-64): la razon ya no viaja en el onclick (una razon con
    // apostrofe rompia el atributo); se busca en listaProveedores por id.
    window.confirmarCambioEstado = function(id, accion) {
        const prov = listaProveedores.find(item => Number(item.id_proveedor) === Number(id));
        const razon = prov ? (prov.razon_social || '') : '';
        const esInactivar = accion === 'inactivar';
        const nuevoEstado = esInactivar ? 0 : 1;
        proveedorEstadoPendiente = { id: id, estado: nuevoEstado, nuevo_estado: esInactivar ? 'Inactivo' : 'Activo', razon: razon };

        const iconWrapper = document.getElementById('confIconoWrapper');
        const icon = document.getElementById('confIcono');
        const btn = document.getElementById('confBtnProceder');
        const titulo = document.getElementById('confTitulo');
        const mensaje = document.getElementById('confMensaje');

        // QA-70 (Ronda 5): el botón Proceder se reasigna en el flujo de
        // código de barras; aquí se restaura su acción de cambio de estado.
        if (btn) btn.onclick = function() { window.ejecutarCambioEstadoProveedor(); };

        if (esInactivar) {
            if (iconWrapper) iconWrapper.style.background = '#fee2e2';
            if (icon) {
                icon.setAttribute('stroke', '#dc2626');
                icon.innerHTML = '<circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>';
            }
            if (titulo) titulo.textContent = 'Inactivar proveedor';
            if (mensaje) mensaje.textContent = `¿Confirmas inactivar "${razon}"?`;
            if (btn) {
                btn.textContent = 'Inactivar';
                btn.style.background = '#dc2626';
            }
        } else {
            if (iconWrapper) iconWrapper.style.background = '#dcfce7';
            if (icon) {
                icon.setAttribute('stroke', '#15803d');
                icon.innerHTML = '<circle cx="12" cy="12" r="10"/><polyline points="16 9 10 15 8 13"/>';
            }
            if (titulo) titulo.textContent = 'Activar proveedor';
            if (mensaje) mensaje.textContent = `¿Confirmas activar "${razon}"?`;
            if (btn) {
                btn.textContent = 'Activar';
                btn.style.background = '#15803d';
            }
        }
        window.abrirModal('modalConfirmacion');
    };

    // RONDA 76: confirmar y ejecutar la eliminacion de un proveedor.
    // Reusa el modal #modalConfirmacion (sin X, con Cerrar). Solo se
    // puede eliminar un proveedor sin compras; con compras solo se
    // inactiva. El servidor vuelve a comprobarlo.
    window.confirmarEliminarProveedor = function(id) {
        const prov = listaProveedores.find(item => Number(item.id_proveedor) === Number(id));
        const razon = prov ? (prov.razon_social || '') : '';
        proveedorEliminarPendiente = { id: id, razon: razon };
        const iconWrapper = document.getElementById('confIconoWrapper');
        const icon = document.getElementById('confIcono');
        const btn = document.getElementById('confBtnProceder');
        const titulo = document.getElementById('confTitulo');
        const mensaje = document.getElementById('confMensaje');
        if (btn) btn.onclick = function() { window.ejecutarEliminarProveedor(); };
        if (iconWrapper) iconWrapper.style.background = '#fee2e2';
        if (icon) {
            icon.setAttribute('stroke', '#dc2626');
            icon.innerHTML = '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/>';
        }
        if (titulo) titulo.textContent = 'Eliminar proveedor';
        if (mensaje) mensaje.textContent = `¿Confirmas eliminar "${razon}"? Esta acción no se puede deshacer.`;
        if (btn) { btn.textContent = 'Eliminar'; btn.style.background = '#dc2626'; }
        window.abrirModal('modalConfirmacion');
    };

    window.ejecutarEliminarProveedor = function() {
        if (!proveedorEliminarPendiente) return;
        const { id, razon } = proveedorEliminarPendiente;
        const btn = document.getElementById('confBtnProceder');
        if (btn) { btn.disabled = true; btn.textContent = 'Procesando...'; }
        const fdDelProv = new FormData();
        fdDelProv.append('id', id);
        const tokenProv = document.querySelector('input[name="csrf_token"]');
        fdDelProv.append('csrf_token', tokenProv ? tokenProv.value : '');
        fetch('index.php?action=eliminar_proveedor', {
            method: 'POST',
            body: fdDelProv,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            window.cerrarModal('modalConfirmacion');
            if (data.success) {
                listaProveedores = listaProveedores.filter(item => Number(item.id_proveedor) !== Number(id));
                renderizarProveedores();
                window.mostrarAvisoToast('success', 'Éxito', data.message || `Proveedor "${razon}" eliminado.`);
            } else {
                window.mostrarAvisoToast('error', 'Error', data.message || 'No se pudo eliminar el proveedor.');
            }
        })
        .catch(() => {
            window.mostrarAvisoToast('error', 'Error', 'No se pudo conectar con el servidor.');
        })
        .finally(() => {
            if (btn) { btn.disabled = false; btn.textContent = 'Eliminar'; }
        });
    };

    window.ejecutarCambioEstadoProveedor = function() {
        if (!proveedorEstadoPendiente) return;
        const { id, estado, nuevo_estado, razon } = proveedorEstadoPendiente;
        const btn = document.getElementById('confBtnProceder');
        if (btn) { btn.disabled = true; btn.textContent = 'Procesando...'; }

        // QA-08: antes era GET sin token; ahora POST con token CSRF.
        const fdToggleProv = new FormData();
        fdToggleProv.append('id', id);
        fdToggleProv.append('estado', estado);
        fdToggleProv.append('nuevo_estado', nuevo_estado);
        const tokenProv = document.querySelector('input[name="csrf_token"]');
        fdToggleProv.append('csrf_token', tokenProv ? tokenProv.value : '');
        fetch('index.php?action=toggle_proveedor', {
            method: 'POST',
            body: fdToggleProv,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            window.cerrarModal('modalConfirmacion');
            if (data.success) {
                const prov = listaProveedores.find(item => Number(item.id_proveedor) === Number(id));
                if (prov) {
                    prov.activo = estado;
                    prov.estado = (estado === 1 ? 'Activo' : 'Inactivo');
                }
                renderizarProveedores();
                window.mostrarAvisoToast('success', 'Éxito', data.message || `Proveedor "${razon}" actualizado.`);
            } else {
                window.mostrarAvisoToast('error', 'Error', data.message || 'No se pudo actualizar el estado.');
            }
        })
        .catch(() => {
            window.mostrarAvisoToast('error', 'Error', 'No se pudo conectar con el servidor.');
        })
        .finally(() => {
            if (btn) { btn.disabled = false; btn.textContent = estado === 0 ? 'Inactivar' : 'Activar'; }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
