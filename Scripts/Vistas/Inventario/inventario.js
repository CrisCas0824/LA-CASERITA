window.previewImgModal = function(input, imgId, labelId) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                // QA-47: validación cliente (el backend valida el MIME real
                // con finfo y el tamaño máx. 3 MB; aquí solo se evita subir
                // lo que seguro se rechazará). accept ya limita a JPG/PNG/WebP.
                const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                const lbl0 = document.getElementById(labelId);
                if (allowedTypes.indexOf(file.type) === -1 && ['jpg', 'jpeg', 'png', 'webp'].indexOf(ext) === -1) {
                    input.value = '';
                    if (lbl0) { lbl0.textContent = 'Formato no permitido. Solo JPG, PNG o WebP.'; lbl0.style.color = '#dc2626'; }
                    return;
                }
                if (file.size > 3145728) {
                    input.value = '';
                    if (lbl0) { lbl0.textContent = 'La imagen supera los 3 MB permitidos.'; lbl0.style.color = '#dc2626'; }
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.getElementById(imgId);
                    if (img) {
                        img.src = e.target.result;
                        img.style.display = 'block';
                    }
                    const lbl = document.getElementById(labelId);
                    if (lbl) {
                        lbl.textContent = file.name;
                        lbl.style.color = '#15803d';
                    }
                };
                reader.readAsDataURL(file);
            }
        };

        window.calcDescuentoNuevo = function() {
            const chk = document.getElementById('nuevoProdEnOferta');
            const isOffer = chk ? chk.checked : false;
            const baseEl = document.getElementById('nuevoProdPrecioAnterior');
            const ofertaEl = document.getElementById('nuevoProdPrecioInput');
            const badge = document.getElementById('badgePctNuevo');
            
            const base = parseFloat(baseEl ? baseEl.value : 0) || 0;
            const oferta = parseFloat(ofertaEl ? ofertaEl.value : 0) || 0;

            if (isOffer && base > 0 && oferta > 0 && base > oferta) {
                const pct = Math.round(((base - oferta) / base) * 100);
                if (badge) {
                    badge.style.display = 'inline-block';
                    badge.innerHTML = `🔥 ¡<strong>${pct}%</strong> DE DESCUENTO!`;
                }
            } else if (badge) {
                badge.style.display = 'none';
            }
        };

        window.calcDescuentoEdit = function() {
            const chk = document.getElementById('editProdEnOferta');
            const isOffer = chk ? chk.checked : false;
            const baseEl = document.getElementById('editProdPrecioAnterior');
            const ofertaEl = document.getElementById('editProdPrecio');
            const badge = document.getElementById('badgePctEdit');
            
            const base = parseFloat(baseEl ? baseEl.value : 0) || 0;
            const oferta = parseFloat(ofertaEl ? ofertaEl.value : 0) || 0;

            if (isOffer && base > 0 && oferta > 0 && base > oferta) {
                const pct = Math.round(((base - oferta) / base) * 100);
                if (badge) {
                    badge.style.display = 'inline-block';
                    badge.innerHTML = `🔥 ¡<strong>${pct}%</strong> DE DESCUENTO!`;
                }
            } else if (badge) {
                badge.style.display = 'none';
            }
        };

        window.toggleOfertaCamposNuevo = function(checked) {
            const wrap = document.getElementById('wrapPrecioInicialNuevo');
            const lbl = document.getElementById('lblPrecioNuevo');
            if (wrap) wrap.style.display = checked ? 'block' : 'none';
            if (lbl) lbl.textContent = checked ? 'PRECIO OFERTA ESPECIAL (S/) *' : 'PRECIO VENTA (S/) *';
            calcDescuentoNuevo();
        };

        window.toggleOfertaCamposEdit = function(checked) {
            const wrap = document.getElementById('wrapPrecioInicialEdit');
            const lbl = document.getElementById('lblPrecioEdit');
            if (wrap) wrap.style.display = checked ? 'block' : 'none';
            if (lbl) lbl.textContent = checked ? 'PRECIO OFERTA ESPECIAL (S/) *' : 'PRECIO VENTA (S/) *';
            calcDescuentoEdit();
        };

        // Combobox de Subcategoría (N3) con búsqueda en vivo (filtra al teclear)
        window.initSubcatCombo = function(inputId, dropdownId, idFieldId, grupoFieldId) {
            const input = document.getElementById(inputId);
            const dd = document.getElementById(dropdownId);
            const idField = document.getElementById(idFieldId);
            const grupoField = document.getElementById(grupoFieldId);
            if (!input || !dd || !idField || !grupoField) return;
            if (input.dataset.subcatReady === '1') return;
            input.dataset.subcatReady = '1';

            const opciones = Array.from(dd.querySelectorAll('.subcat-option'));
            const vacio = dd.querySelector('.subcat-empty');

            const normaliza = function(txt) {
                return String(txt || '').toLowerCase()
                    .normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
            };

            const filtrar = function() {
                const q = normaliza(input.value);
                let visibles = 0;
                opciones.forEach(function(opt) {
                    const pathEl = opt.querySelector('.subcat-opt-path');
                    const texto = normaliza((opt.dataset.nombre || '') + ' ' + (pathEl ? pathEl.textContent : ''));
                    const coincide = !q || texto.indexOf(q) !== -1;
                    opt.style.display = coincide ? '' : 'none';
                    if (coincide) visibles++;
                });
                if (vacio) vacio.style.display = visibles === 0 ? 'block' : 'none';
            };

            const abrir = function() {
                dd.classList.add('open');
                dd.classList.remove('open-up');
                input.setAttribute('aria-expanded', 'true');
                // RONDA 67: el modal tiene scroll y recorta el desplegable cuando el
                // campo queda abajo; si no cabe abajo, se abre hacia arriba.
                var rect = input.getBoundingClientRect();
                var alto = dd.offsetHeight || 220;
                if (window.innerHeight - rect.bottom < alto + 8) dd.classList.add('open-up');
            };
            const cerrar = function() {
                dd.classList.remove('open');
                input.setAttribute('aria-expanded', 'false');
            };
            const mostrarTodas = function() {
                opciones.forEach(function(opt) { opt.style.display = ''; });
                if (vacio) vacio.style.display = 'none';
            };

            input.addEventListener('focus', function() { mostrarTodas(); abrir(); });
            input.addEventListener('click', function() { mostrarTodas(); abrir(); });
            input.addEventListener('input', function() {
                idField.value = '';
                grupoField.value = '';
                input.classList.remove('subcat-invalid');
                input.setCustomValidity('Selecciona una subcategoría de la lista.');
                filtrar();
                abrir();
            });
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') cerrar();
            });

            dd.addEventListener('mousedown', function(e) {
                const opt = e.target.closest('.subcat-option');
                if (!opt) return;
                e.preventDefault();
                idField.value = opt.dataset.id || '';
                grupoField.value = opt.dataset.grupo || '';
                input.value = opt.dataset.nombre || '';
                input.classList.remove('subcat-invalid');
                input.setCustomValidity('');
                cerrar();
            });

            document.addEventListener('click', function(e) {
                if (!input.parentElement.contains(e.target)) cerrar();
            });
        };

        // Selecciona una subcategoría existente (usado al editar un producto)
        window.setSubcatCombo = function(inputId, dropdownId, idFieldId, grupoFieldId, catId) {
            const input = document.getElementById(inputId);
            const dd = document.getElementById(dropdownId);
            const idField = document.getElementById(idFieldId);
            const grupoField = document.getElementById(grupoFieldId);
            if (!input || !dd || !idField || !grupoField) return;
            const opt = catId ? dd.querySelector('.subcat-option[data-id="' + catId + '"]') : null;
            idField.value = catId || '';
            grupoField.value = opt ? (opt.dataset.grupo || '') : '';
            input.value = opt ? (opt.dataset.nombre || '') : '';
            input.classList.remove('subcat-invalid');
            input.setCustomValidity(opt ? '' : 'Selecciona una subcategoría de la lista.');
        };

        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.initSubcatCombo === 'function') {
                window.initSubcatCombo('nuevoSubcatInput', 'nuevoSubcatDropdown', 'nuevoSubcatId', 'nuevoSubcatGrupo');
                window.initSubcatCombo('editSubcatInput', 'editSubcatDropdown', 'editSubcatId', 'editSubcatGrupo');
            }
        });

        /* RONDA 85: el modal Nuevo Producto abre limpio. Antes no se
           reseteaba: si se habia marcado la oferta y se cerraba sin guardar,
           al reabrir quedaba marcada y el porcentaje podia quedar visible
           con precios viejos. */
        window.abrirModalCrearProducto = function() {
            var form = document.getElementById('formNuevoProductoInventario');
            if (form) form.reset();
            var chk = document.getElementById('nuevoProdEnOferta');
            if (chk) chk.checked = false;
            var wrap = document.getElementById('wrapPrecioInicialNuevo');
            if (wrap) wrap.style.display = 'none';
            var lbl = document.getElementById('lblPrecioNuevo');
            if (lbl) lbl.textContent = 'PRECIO VENTA (S/) *';
            var badge = document.getElementById('badgePctNuevo');
            if (badge) { badge.style.display = 'none'; badge.innerHTML = ''; }
            if (typeof window.initSubcatCombo === 'function') {
                window.initSubcatCombo('nuevoSubcatInput', 'nuevoSubcatDropdown', 'nuevoSubcatId', 'nuevoSubcatGrupo');
            }
            window.abrirModal('modalNuevoProducto');
        };

        // QA-08: las mutaciones de producto van por POST con token CSRF
        // (antes eran enlaces GET). Sin cabecera AJAX: el servidor pone el
        // flash y redirige; el fetch sigue la redireccion y recargamos.
        window.enviarMutacionInventario = function(action, datos) {
            const tokenEl = document.querySelector('input[name="csrf_token"]');
            const fd = new FormData();
            fd.append('csrf_token', tokenEl ? tokenEl.value : '');
            Object.keys(datos).forEach(function(k) { fd.append(k, datos[k]); });
            fetch('index.php?action=' + action, { method: 'POST', body: fd })
                .then(function() { window.location.href = 'index.php?action=inventario'; })
                .catch(function() { window.location.href = 'index.php?action=inventario'; });
        };

        window.confirmarEliminarProducto = function(id, nombre, ventasCount) {
            const btnLink = document.getElementById('btnEliminarProdLink');
            const txt = document.getElementById('textoEliminarProd');
            if (ventasCount && parseInt(ventasCount) > 0) {
                txt.textContent = 'No se puede eliminar el producto "' + nombre + '" porque registra ' + ventasCount + ' venta(s) en la tienda. Puedes cambiar su estado a Inactivo para ocultarlo.';
                if (btnLink) btnLink.style.display = 'none';
            } else {
                txt.textContent = '¿Estás seguro de que deseas eliminar el producto "' + nombre + '"? Esta acción no se puede deshacer.';
                if (btnLink) {
                    btnLink.style.display = 'inline-flex';
                    btnLink.onclick = function(e) {
                        e.preventDefault();
                        window.enviarMutacionInventario('eliminar_producto', { id: id, redirect_to: 'inventario' });
                    };
                }
            }

            window.abrirModal('modalConfirmarEliminarProd');
        };

        window.confirmarCambioEstadoProducto = function(id, estado, nombre) {
            const activar = Number(estado) === 1;
            const icono = document.getElementById('iconoConfirmarEstadoProd');
            const titulo = document.getElementById('tituloConfirmarEstadoProd');
            const texto = document.getElementById('textoConfirmarEstadoProd');
            const boton = document.getElementById('btnConfirmarEstadoProd');
            if (!icono || !titulo || !texto || !boton) return;

            const accion = activar ? 'Activar' : 'Inactivar';
            titulo.textContent = accion + ' producto';
            texto.textContent = '¿Confirmas ' + accion.toLowerCase() + ' "' + nombre + '"?';
            icono.style.background = activar ? '#dcfce7' : '#fee2e2';
            icono.style.color = activar ? '#15803d' : '#dc2626';
            icono.innerHTML = activar
                ? '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m8 12 2.5 2.5L16 9"></path></svg>'
                : '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>';
            boton.textContent = accion;
            boton.style.background = activar ? '#15803d' : '#dc2626';
            boton.onclick = function(e) {
                e.preventDefault();
                window.enviarMutacionInventario('toggle_status', { id: id, estado: activar ? 1 : 0, redirect_to: 'inventario' });
            };
            window.abrirModal('modalConfirmarEstadoProd');
        };

        window.abrirModal = function(id) {
            const m = document.getElementById(id);
            if (m) {
                if (!m.__modalOriginalParent) {
                    m.__modalOriginalParent = m.parentElement;
                }
                document.body.appendChild(m);
                m.classList.add('active');
                m.style.position = 'fixed';
                m.style.inset = '0';
                m.style.zIndex = '12000';
                m.style.display = 'flex';
                m.style.visibility = 'visible';
                m.style.opacity = '1';
                document.body.style.overflow = 'hidden';
            }
        };

        window.cerrarModal = function(id) {
            const m = document.getElementById(id);
            if (m) {
                m.classList.remove('active');
                m.style.display = 'none';
                const originalParent = m.__modalOriginalParent;
                if (originalParent && originalParent.isConnected && m.parentElement === document.body) {
                    originalParent.appendChild(m);
                }
            }
            if (!document.querySelector('.modal-overlay.active')) {
                document.body.style.overflow = '';
            }
        };

        window.abrirModalReposicion = function(idProducto, nombreProducto, unidad, sku = '', codigoBarras = '') {
            const idInput = document.getElementById('repoIdProducto');
            const nomText = document.getElementById('repoNombreProducto');
            const uniText = document.getElementById('repoUnidadTexto');
            const codigoText = document.getElementById('repoCodigoProducto');
            const codigoSearch = document.getElementById('repoCodigoBusqueda');

            if (idInput) idInput.value = idProducto;
            if (nomText) nomText.textContent = nombreProducto;
            if (uniText) uniText.textContent = unidad;
            if (codigoText) codigoText.textContent = [sku ? `SKU: ${sku}` : '', codigoBarras ? `Cód: ${codigoBarras}` : ''].filter(Boolean).join(' | ') || 'Sin códigos registrados';
            if (codigoSearch) codigoSearch.value = codigoBarras || sku || '';

            window.abrirModal('modalReposicion');
        };

        window.exportarInventarioCSV = function() {
            const table = document.getElementById('inventarioTable');
            if (!table) return;
            const rows = Array.from(table.querySelectorAll('tbody tr[data-id]'));
            if (!rows.length) {
                if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                    SPA.toast('error', 'Atención', 'No hay productos para exportar.');
                } else if (typeof window.mostrarAvisoToast === 'function') {
                    window.mostrarAvisoToast('error', 'Atención', 'No hay productos para exportar.');
                }
                return;
            }

            const headers = ['Producto', 'SKU', 'Código de barras', 'Precio compra', 'Precio venta', 'Stock actual', 'Stock mínimo', 'Estado', 'Última actualización'];
            const esc = function(v) {
                return '"' + String(v == null ? '' : v).replace(/\s+/g, ' ').replace(/"/g, '""').trim() + '"';
            };

            const lines = [headers.map(esc).join(';')];
            rows.forEach(function(r) {
                const tds = r.querySelectorAll('td');
                const cell = function(i) { return tds[i] ? tds[i].innerText.replace(/\s+/g, ' ').trim() : ''; };
                lines.push([
                    r.dataset.name || '',
                    r.dataset.sku || '',
                    r.dataset.barcode || '',
                    cell(1).replace(/^S\/\s*/, ''),
                    cell(2).replace(/^S\/\s*/, ''),
                    r.dataset.stock || '',
                    r.dataset.stockmin || '',
                    cell(5),
                    cell(6)
                ].map(esc).join(';'));
            });

            const csv = '\uFEFF' + lines.join('\r\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'inventario_' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            setTimeout(function() { URL.revokeObjectURL(url); }, 1000);
        };

        window.abrirModalEditarProducto = function(item) {
            if (typeof item === 'string') {
                try { item = JSON.parse(item); } catch (e) { return; }
            }
            if (!item) return;

            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = (val !== null && val !== undefined) ? val : '';
            };

            setVal('editProdId', item.id_producto);
            // Nombre unificado (nombre, si no titulo): al guardar, el backend
            // escribe ese valor en nombre Y titulo, así que editar repara las
            // filas antiguas donde ambos diferían (p. ej. id 19).
            setVal('editProdTitulo', (item.nombre && String(item.nombre).trim() !== '' ? item.nombre : item.titulo) || '');
            setVal('editProdCodigo', item.codigo || ('PROD-' + String(item.id_producto).padStart(4, '0')));
            setVal('editProdCodigoBarras', item.codigo_barras || '');
            setVal('editProdUnidad', item.unidad_medida || 'UND');
            setVal('editProdStock', parseFloat(item.stock_actual !== undefined ? item.stock_actual : (item.stock || 0)));
            setVal('editProdStockMinimo', parseFloat(item.stock_minimo || 5));
            setVal('editProdDescripcion', item.descripcion || '');
            setVal('editProdImagenActual', item.imagen || '');
            setVal('editProdImagenUrl', item.imagen || '');

            setVal('editProdImagenActual2', item.imagen_2 || '');
            setVal('editProdImagenUrl2', item.imagen_2 || '');
            setVal('editProdImagenActual3', item.imagen_3 || '');
            setVal('editProdImagenUrl3', item.imagen_3 || '');
            setVal('editProdImagenActual4', item.imagen_4 || '');
            setVal('editProdImagenUrl4', item.imagen_4 || '');

            const tieneOferta = item.precio_anterior && parseFloat(item.precio_anterior) > parseFloat(item.precio);
            const chkOferta = document.getElementById('editProdEnOferta');
            if (chkOferta) {
                chkOferta.checked = tieneOferta;
                toggleOfertaCamposEdit(tieneOferta);
            }
            if (tieneOferta) {
                setVal('editProdPrecioAnterior', parseFloat(item.precio_anterior).toFixed(2));
                setVal('editProdPrecio', parseFloat(item.precio).toFixed(2));
            } else {
                setVal('editProdPrecioAnterior', '');
                setVal('editProdPrecio', parseFloat(item.precio || 0).toFixed(2));
            }
            // RONDA 81: el costo actual del producto, para poder corregirlo.
            setVal('editProdCosto', (item.precio_costo !== undefined && item.precio_costo !== null && item.precio_costo !== '') ? parseFloat(item.precio_costo).toFixed(2) : '');
            calcDescuentoEdit();

            setSubcatCombo('editSubcatInput', 'editSubcatDropdown', 'editSubcatId', 'editSubcatGrupo', item.id_categoria || '');

            const preview = document.getElementById('editProdPreviewImg');
            if (preview) {
                preview.src = item.imagen || 'Images/logo_backup.png';
                preview.style.display = 'block';
            }

            ['2', '3', '4'].forEach(num => {
                const p = document.getElementById('prevEdit' + num);
                const val = item['imagen_' + num];
                if (p) {
                    if (val) {
                        p.src = val;
                        p.style.display = 'block';
                    } else {
                        p.style.display = 'none';
                    }
                }
            });

            window.abrirModal('modalEditarProducto');
        };

        window.activeStatFilter = 'all';
        window.filterByStatCard = function(type, element) {
            window.activeStatFilter = type;
            window.activeCodeFilter = 'all';
            const filterSelect = document.getElementById('selectFiltroInventario');
            if (filterSelect) filterSelect.value = type;
            if (!element) {
                element = Array.from(document.querySelectorAll('.stats-grid-square .stat-card-square'))
                    .find(card => (card.getAttribute('onclick') || '').includes("'" + type + "'"));
            }
            document.querySelectorAll('.stats-grid-square .stat-card-square').forEach(c => {
                c.classList.remove('active-card');
                if (c.hasAttribute('aria-pressed')) c.setAttribute('aria-pressed', 'false');
            });
            if (element) {
                element.classList.add('active-card');
            }
            if (typeof window.triggerTableUpdate === 'function') {
                window.triggerTableUpdate();
            }
        };

        window.filterByCodeMetric = function(type, element) {
            window.activeStatFilter = 'all';
            window.activeCodeFilter = (window.activeCodeFilter === type) ? 'all' : type;
            const filterSelect = document.getElementById('selectFiltroInventario');
            if (filterSelect) filterSelect.value = 'all';
            document.querySelectorAll('.stats-grid-square .stat-card-square').forEach(c => {
                c.classList.remove('active-card');
                if (c.hasAttribute('aria-pressed')) c.setAttribute('aria-pressed', 'false');
            });
            if (element && window.activeCodeFilter !== 'all') {
                element.classList.add('active-card');
                element.setAttribute('aria-pressed', 'true');
            }
            if (typeof window.triggerTableUpdate === 'function') {
                window.triggerTableUpdate();
            }
        };

        // Paginación de cinco productos e interacción completa
        function initializeInventoryTable() {
            const table = document.getElementById('inventarioTable');
            if (!table) return;
            
            const tbody = table.querySelector('tbody');
            if (!tbody) return;

            const allRows = Array.from(tbody.querySelectorAll('tr[data-id]'));
            const searchInput = document.getElementById('searchInventario');
            const selectOrden = document.getElementById('selectOrdenInventario');
            
            let pageSizeInv = 5;
            let currentPage = 1;

            function goToPage(page) {
                currentPage = page;
                filterAndPaginate();
                const tableEl = document.getElementById('inventarioTable');
                if (tableEl) {
                    tableEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }

            window.triggerTableUpdate = function() {
                currentPage = 1;
                filterAndPaginate();
            };

            function filterAndPaginate() {
                const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
                
                // 1. Filtrar filas (misma búsqueda que en cajero: nombre, SKU,
                // código de barras, marca, subcategoría y categoría, en
                // data-search; antes se buscaba en todo el texto de la fila,
                // incluidos precios y fechas, y no encontraba por marca ni
                // por subcategoría porque no se muestran en esta tabla).
                let filteredRows = allRows.filter(row => {
                    if (query) {
                        const haystack = (row.dataset.search || row.textContent).toLowerCase();
                        if (!haystack.includes(query)) {
                            return false;
                        }
                    }
                    if (window.activeCodeFilter === 'sku' && row.dataset.hasSku !== '1') return false;
                    if (window.activeCodeFilter === 'barcode' && row.dataset.hasBarcode !== '1') return false;

                    const stock = parseFloat(row.dataset.stock || '0');
                    const stockmin = parseFloat(row.dataset.stockmin || '0');
                    const vendidos = parseInt(row.dataset.vendidos || '0', 10);
                    const isActivo = row.dataset.activo === '1';

                    if (window.activeStatFilter === 'activos') {
                        return isActivo;
                    } else if (window.activeStatFilter === 'inactivos') {
                        return !isActivo;
                    } else if (window.activeStatFilter === 'disponible') {
                        return stock > stockmin;
                    } else if (window.activeStatFilter === 'stock_bajo' || window.activeStatFilter === 'reposiciones') {
                        return stock <= stockmin;
                    } else if (window.activeStatFilter === 'mas_vendido') {
                        return vendidos > 0;
                    } else if (window.activeStatFilter === 'menos_vendido') {
                        return vendidos === 0;
                    }

                    return true;
                });

                // 2. Ordenar filas
                const ordenVal = selectOrden ? selectOrden.value : 'recomendados';
                if (ordenVal === 'recomendados') {
                    filteredRows.sort((a, b) => {
                        const aBajo = parseFloat(a.dataset.stock || '0') <= parseFloat(a.dataset.stockmin || '0') ? 0 : 1;
                        const bBajo = parseFloat(b.dataset.stock || '0') <= parseFloat(b.dataset.stockmin || '0') ? 0 : 1;
                        if (aBajo !== bBajo) return aBajo - bBajo;
                        return (a.dataset.name || '').localeCompare(b.dataset.name || '', 'es', { sensitivity: 'base' });
                    });
                } else if (ordenVal === 'nombre_asc') {
                    filteredRows.sort((a, b) => (a.dataset.name || '').localeCompare(b.dataset.name || '', 'es', { sensitivity: 'base' }));
                } else if (ordenVal === 'stock_asc') {
                    filteredRows.sort((a, b) => parseFloat(a.dataset.stock) - parseFloat(b.dataset.stock));
                } else if (ordenVal === 'stock_desc') {
                    filteredRows.sort((a, b) => parseFloat(b.dataset.stock) - parseFloat(a.dataset.stock));
                } else if (ordenVal === 'mas_vendidos') {
                    filteredRows.sort((a, b) => parseInt(b.dataset.vendidos) - parseInt(a.dataset.vendidos));
                }


                const totalItems = filteredRows.length;
                const totalPages = Math.ceil(totalItems / pageSizeInv) || 1;

                if (currentPage > totalPages) currentPage = totalPages;
                if (currentPage < 1) currentPage = 1;

                const startIdx = (currentPage - 1) * pageSizeInv;
                const endIdx = startIdx + pageSizeInv;

                allRows.forEach(row => row.style.display = 'none');
                filteredRows.slice(startIdx, endIdx).forEach(row => row.style.display = '');

                const pagesContainer = document.getElementById('paginationPagesList');
                if (pagesContainer && window.TblPagination) {
                    window.TblPagination.render(pagesContainer, {
                        pages: totalPages,
                        page: currentPage,
                        size: pageSizeInv,
                        onPage: goToPage,
                        onSize: function(size) {
                            pageSizeInv = size;
                            currentPage = 1;
                            filterAndPaginate();
                        }
                    });
                }
            }

            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    currentPage = 1;
                    filterAndPaginate();
                });
            }

            filterAndPaginate();
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeInventoryTable, { once: true });
        } else {
            initializeInventoryTable();
        }

// QA-39: portado desde Scripts/inventario.js (eliminado). Solo lo que el
// archivo nuevo no cubría: buscarProductoParaReposicion (lo usa el modal de
// reposición, Views/Inventario/inventario.php:378-379), los envíos AJAX de
// formReposicion y formEditarProductoInventario, y el cierre de modales al
// hacer clic fuera del contenido. NO se portan abrirModalManualReposicion,
// verDetallesProducto, previewImgFile ni filtrarInventario: no tienen
// ninguna referencia fuera del archivo viejo (grep en todo el árbol).

window.buscarProductoParaReposicion = function(codigo) {
    const normalized = String(codigo || '').trim().toLowerCase();
    if (!normalized) return;
    const rows = Array.from(document.querySelectorAll('#inventarioTable tbody tr[data-id]'));
    const row = rows.find(item => [item.dataset.sku, item.dataset.barcode].some(value => (value || '').trim().toLowerCase() === normalized));
    if (!row) {
        const message = `No se encontró el producto con el código "${codigo}".`;
        if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') SPA.toast('error', 'Producto no encontrado', message, 1800);
        else if (typeof window.mostrarAvisoToast === 'function') window.mostrarAvisoToast('error', 'Producto no encontrado', message);
        return;
    }
    window.abrirModalReposicion(row.dataset.id, row.dataset.name, row.dataset.unit, row.dataset.sku, row.dataset.barcode);
};

// Escuchadores globales registrados solo una vez para evitar envíos múltiples en navegación SPA
if (!window.__inventarioListenersInitialized) {
    window.__inventarioListenersInitialized = true;

    // Cerrar modales al hacer clic fuera del contenido
    document.addEventListener('click', function(e) {
        if (e.target && e.target.classList.contains('modal-overlay')) {
            window.cerrarModal(e.target.id);
        }
    });

    // Envío AJAX del formulario de reposición
    document.addEventListener('submit', function(e) {
        if (e.target && e.target.id === 'formReposicion') {
            e.preventDefault();
            const form = e.target;
            const url = form.getAttribute('action') || 'index.php?action=reponer_stock';
            const formData = new FormData(form);
            const btnSave = form.querySelector('.btn-save');
            const btnText = btnSave ? btnSave.textContent : '';

            if (btnSave) {
                btnSave.disabled = true;
                btnSave.textContent = 'Guardando...';
            }

            fetch(url, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(response => {
                if (response.success) {
                    window.cerrarModal('modalReposicion');
                    if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                        SPA.toast('success', 'Éxito', response.message);
                        SPA.loadModule('index.php?action=inventario', false);
                    } else {
                        window.location.reload();
                    }
                } else {
                    const msg = response.message || 'Ocurrió un error al registrar la reposición.';
                    if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                        SPA.toast('error', 'Error', msg);
                    } else if (typeof window.mostrarAvisoToast === 'function') {
                        window.mostrarAvisoToast('error', 'Error', msg);
                    }
                }
            })
            .catch(err => {
                console.error('Error al guardar reposición:', err);
                form.submit();
            })
            .finally(() => {
                if (btnSave) {
                    btnSave.disabled = false;
                    btnSave.textContent = btnText;
                }
            });
        }

        // Envío AJAX del formulario de editar producto
        if (e.target && e.target.id === 'formEditarProductoInventario') {
            e.preventDefault();
            const form = e.target;
            const url = form.getAttribute('action') || 'index.php?action=actualizar_producto';
            const formData = new FormData(form);
            const btnSubmit = form.querySelector('button[type="submit"]');
            const btnText = btnSubmit ? btnSubmit.textContent : '';

            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Guardando...';
            }

            fetch(url, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(response => {
                if (response.success) {
                    window.cerrarModal('modalEditarProducto');
                    if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                        SPA.toast('success', 'Éxito', response.message || 'Producto actualizado con éxito.');
                        SPA.loadModule('index.php?action=inventario', false);
                    } else {
                        window.location.reload();
                    }
                } else {
                    const msg = response.message || 'Error al actualizar producto.';
                    if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                        SPA.toast('error', 'Error', msg);
                    } else if (typeof window.mostrarAvisoToast === 'function') {
                        window.mostrarAvisoToast('error', 'Error', msg);
                    }
                }
            })
            .catch(err => {
                console.error('Error al actualizar producto:', err);
                form.submit();
            })
            .finally(() => {
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.textContent = btnText;
                }
            });
        }
    });
}
