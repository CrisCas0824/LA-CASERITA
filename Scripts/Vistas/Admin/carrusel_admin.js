// Scripts/Vistas/Admin/carrusel_admin.js
// QA-204: extraido del <script> inline de Views/Admin/carrusel_admin.php.
// El codigo es el mismo; solo los datos (DESTINOS y listaBanners) ahora llegan
// por data-* del elemento #carruselConfigData (sin JS inline), para que el SPA
// cargue la vista sin recargar la pagina completa. Se envuelve en un IIFE:
// el codigo original era top-level (const/let) y el SPA re-ejecuta el archivo
// al volver a la vista; sin IIFE, re-declarar const DESTINOS daria error.
// Recibe (data-destinos, data-banners): el diccionario de destinos y la lista
// de banners (JSON). Devuelve: nada; define window.abrirModalEditarBanner,
// window.agregarNuevoBanner, window.cerrarModalEditarBanner,
// window.modalPedirGuardar, window.modalPedirEliminar, window.mostrarCarruselToast
// y demas acciones del carrusel, y renderiza la rejilla al cargar.
(function() {
// DICCIONARIO DE DESTINOS
    // QA-204: los datos llegan por data-* del elemento #carruselConfigData
    // (sin JS inline, para que el SPA cargue la vista sin recargar).
    const cfgCarrusel = document.getElementById('carruselConfigData');
    const DESTINOS = cfgCarrusel ? JSON.parse(cfgCarrusel.dataset.destinos || '{}') : {};
    
    // LISTA DE BANNERS EN MEMORIA
    let listaBanners = cfgCarrusel ? JSON.parse(cfgCarrusel.dataset.banners || '[]') : [];
    let indexEditandoActualmente = -1;
    let archivoPendienteSubida = null;
    let accionConfirmacionPendiente = null;
    let filtroBannersActual = 'all';
    let modoCreacionBanner = false;

    // Toast interactivo (Imagen 4)
    window.mostrarCarruselToast = function(titulo, mensaje, esError = false) {
        const toast = document.getElementById('carruselTopToast');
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
        if (window._carruselToastTimer) clearTimeout(window._carruselToastTimer);
        window._carruselToastTimer = setTimeout(() => toast.classList.remove('show'), 3800);
    };

    (function initToast() {
        const toast = document.getElementById('carruselTopToast');
        const closeBtn = document.getElementById('carruselToastClose');
        if (closeBtn && toast) {
            closeBtn.addEventListener('click', () => toast.classList.remove('show'));
        }
        if (toast && toast.classList.contains('show')) {
            window._carruselToastTimer = setTimeout(() => toast.classList.remove('show'), 3800);
        }
    })();

    // Helper para resolver el nombre amigable de un destino
    function resolverNombreDestino(url) {
        if (!url || url === '#' || url === '#catalogo') return 'Catálogo Completo';
        const found = DESTINOS.find(d => d.url === url);
        return found ? (found.nombre) : 'Enlace Personalizado';
    }

    // RENDERIZADO DE LAS TARJETAS (3 POR FILA, IMÁGENES REDUCIDAS, SOLO BOTÓN EDITAR)
    function obtenerBannersFiltrados() {
        if (filtroBannersActual === 'all' || filtroBannersActual === 'active') {
            return listaBanners.map((banner, index) => ({ banner, index }));
        }

        const patron = filtroBannersActual === 'macro' ? 'id_momento' : 'id_grupo';
        return listaBanners
            .map((banner, index) => ({ banner, index }))
            .filter(({ banner }) => String(banner.link || banner.enlace || '').includes(patron));
    }

    function actualizarTarjetasBanner() {
        document.querySelectorAll('[data-banner-filter]').forEach(card => {
            const seleccionado = card.dataset.bannerFilter === filtroBannersActual;
            card.classList.toggle('active-card', seleccionado);
            card.setAttribute('aria-pressed', seleccionado ? 'true' : 'false');
        });
    }

    window.filtrarBannersPorTarjeta = function(filtro) {
        filtroBannersActual = filtro || 'all';
        actualizarTarjetasBanner();
        renderizarGridBanners();
        document.getElementById('carruselCardsGrid')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    document.querySelectorAll('[data-banner-filter]').forEach(card => {
        const seleccionar = () => window.filtrarBannersPorTarjeta(card.dataset.bannerFilter);
        card.addEventListener('click', seleccionar);
        card.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                seleccionar();
            }
        });
    });

    function renderizarGridBanners() {
        const grid = document.getElementById('carruselCardsGrid');
        const lblTotal = document.getElementById('lblTotalBanners');
        if (lblTotal) lblTotal.textContent = listaBanners.length;
        if (!grid) return;

        const bannersVisibles = obtenerBannersFiltrados();
        if (bannersVisibles.length === 0) {
            grid.innerHTML = '<div style="grid-column: 1 / -1; padding: 40px; text-align: center; color: #94a3b8; background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0;">No hay banners configurados actualmente.</div>';
            return;
        }

        grid.innerHTML = bannersVisibles.map(({ banner: b, index: i }) => {
            const imgSrc = b.imagen || 'Images/123.webp';
            const linkSrc = b.link || b.enlace || '#catalogo';
            const destText = resolverNombreDestino(linkSrc);

            return `
                <div class="banner-item-card" id="bannerCard_${i}">
                    <!-- Imagen reducida al tamaño de la tarjeta -->
                    <div style="position: relative; width: 100%; height: 140px; background: #0f172a; overflow: hidden;">
                        <img src="${imgSrc}" alt="Banner #${i + 1}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.onerror=null;this.src='Images/123.webp';">
                        <span style="position: absolute; top: 10px; left: 10px; background: rgba(15,23,42,0.75); color: #ffffff; font-size: 0.72rem; font-weight: 800; padding: 3px 8px; border-radius: 6px; backdrop-filter: blur(4px);">
                            Banner #${i + 1}
                        </span>
                    </div>

                    <!-- Información del banner -->
                    <div style="padding: 14px 16px; display: flex; flex-direction: column; gap: 12px; flex-grow: 1; justify-content: space-between;">
                        <div>
                            <div style="font-size: 0.70rem; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 2px;">DESTINO SELECCIONADO</div>
                            <div style="font-size: 0.88rem; font-weight: 700; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${destText}">
                                ${destText}
                            </div>
                        </div>

                        <!-- CADA TARJETA SOLO TIENE EL BOTÓN DE EDITAR -->
                        <button type="button" class="btn-card-edit-only" onclick="window.abrirModalEditarBanner(${i})">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            <span>Editar</span>
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }

    // ABRIR MODAL DE EDICIÓN / CREACIÓN DE BANNER
    window.abrirModalEditarBanner = function(idx, esNuevo) {
        esNuevo = !!esNuevo;
        modoCreacionBanner = esNuevo;
        indexEditandoActualmente = idx;
        archivoPendienteSubida = null;

        const b = listaBanners[idx];
        if (!b) return;

        document.getElementById('editModalTitulo').textContent = esNuevo ? 'Nuevo Banner' : ('Editar Banner #' + (idx + 1));
        const btnEliminar = document.getElementById('btnModalEliminarBanner');
        if (btnEliminar) btnEliminar.style.display = esNuevo ? 'none' : 'inline-flex';

        const previewImg = document.getElementById('modalPreviewImg');
        const miniThumb = document.getElementById('modalMiniThumb');
        const fileStatus = document.getElementById('modalFileStatus');
        const destBadge = document.getElementById('modalDestBadge');
        const searchInput = document.getElementById('modalDestSearch');

        const imgSrc = b.imagen || 'Images/123.webp';
        if (previewImg) previewImg.src = imgSrc;
        if (miniThumb) miniThumb.src = imgSrc;
        if (fileStatus) {
            fileStatus.textContent = esNuevo ? 'Selecciona una imagen JPG, PNG o WebP (máx. 3 MB) desde tu equipo' : 'Imagen actual asignada';
            fileStatus.style.color = '#64748b';
            fileStatus.style.fontWeight = 'normal';
        }
        if (destBadge) destBadge.textContent = resolverNombreDestino(b.link || b.enlace || '#catalogo');
        if (searchInput) searchInput.value = '';

        window.modalFiltrarDestinos('');
        document.getElementById('modalEditarBanner').style.display = 'flex';
    };

    window.cerrarModalEditarBanner = function() {
        document.getElementById('modalEditarBanner').style.display = 'none';
        // Si se canceló la creación, descartar el banner temporal
        if (modoCreacionBanner && indexEditandoActualmente >= 0 && indexEditandoActualmente === listaBanners.length - 1) {
            listaBanners.pop();
            renderizarGridBanners();
        }
        modoCreacionBanner = false;
        indexEditandoActualmente = -1;
        archivoPendienteSubida = null;
    };

    // CARGAR ARCHIVO EN EL MODAL DE EDICIÓN
    window.modalCargarArchivo = function(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            // QA-09: validación cliente (el backend valida el MIME real con
            // finfo y el tamaño máx. 3 MB; aquí solo se evita subir lo que
            // seguro se rechazará). accept ya limita a JPG/PNG/WebP.
            const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            const statusEl = document.getElementById('modalFileStatus');
            const rechazar = function(msg) {
                input.value = '';
                archivoPendienteSubida = null;
                if (statusEl) { statusEl.textContent = msg; statusEl.style.color = '#dc2626'; statusEl.style.fontWeight = '700'; }
            };
            if (tiposPermitidos.indexOf(file.type) === -1 && ['jpg', 'jpeg', 'png', 'webp'].indexOf(ext) === -1) {
                rechazar('Formato no permitido. Solo JPG, PNG o WebP.');
                return;
            }
            if (file.size > 3145728) {
                rechazar('La imagen supera los 3 MB permitidos.');
                return;
            }
            archivoPendienteSubida = file;
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('modalPreviewImg').src = e.target.result;
                document.getElementById('modalMiniThumb').src = e.target.result;
                const status = document.getElementById('modalFileStatus');
                if (status) {
                    status.textContent = 'Archivo: ' + file.name;
                    status.style.color = '#15803d';
                    status.style.fontWeight = '700';
                }
            };
            reader.readAsDataURL(file);
        }
    };

    // FILTRAR DESTINOS EN TIEMPO REAL DENTRO DEL MODAL
    window.modalFiltrarDestinos = function(query) {
        const resultsBox = document.getElementById('modalDestResults');
        if (!resultsBox) return;

        const q = (query || '').toLowerCase().trim();
        const filtrados = DESTINOS.filter(d => {
            if (!q) return true;
            return d.nombre.toLowerCase().includes(q) || d.categoria.toLowerCase().includes(q) || d.subtitulo.toLowerCase().includes(q);
        });

        if (filtrados.length === 0) {
            resultsBox.innerHTML = '<div class="dest-picker-empty">No se encontraron categorías.</div>';
            return;
        }

        const bannerActual = (indexEditandoActualmente >= 0) ? listaBanners[indexEditandoActualmente] : null;
        const actualUrl = bannerActual ? (bannerActual.link || bannerActual.enlace || '') : '';

        resultsBox.innerHTML = filtrados.map(d => `
            <div class="dest-opt-item${d.url === actualUrl ? ' is-selected' : ''}" data-url="${d.url.replace(/"/g, '&quot;')}" onclick="window.modalSeleccionarDestino('${d.url}', '${d.nombre.replace(/'/g, "\\'")}')">
                <div class="dest-opt-info">
                    <span class="dest-opt-name">${d.nombre}</span>
                    <span class="dest-opt-sub">${d.subtitulo}</span>
                </div>
                <span class="dest-opt-tag">${d.categoria}</span>
            </div>
        `).join('');
    };

    window.modalSeleccionarDestino = function(url, nombreVisible) {
        if (indexEditandoActualmente < 0) return;
        listaBanners[indexEditandoActualmente].link = url;
        listaBanners[indexEditandoActualmente].enlace = url;
        const badge = document.getElementById('modalDestBadge');
        if (badge) {
            badge.textContent = nombreVisible;
            badge.style.color = '#15803d';
            setTimeout(() => { badge.style.color = '#0f172a'; }, 1000);
        }
        document.querySelectorAll('#modalDestResults .dest-opt-item').forEach(function(el) {
            el.classList.toggle('is-selected', el.dataset.url === url);
        });
    };

    // MODAL DE CONFIRMACIÓN REUTILIZABLE
    window.abrirConfirmacionModal = function(titulo, mensaje, accionProceder, esPeligro = false) {
        const modal = document.getElementById('carruselConfirmModal');
        const titEl = document.getElementById('confirmModalTitulo');
        const msgEl = document.getElementById('confirmModalMsg');
        const iconBox = document.getElementById('confirmIconBox');
        const btnProc = document.getElementById('btnConfirmarProceder');

        if (titEl) titEl.textContent = titulo;
        if (msgEl) msgEl.textContent = mensaje;

        if (esPeligro) {
            if (iconBox) {
                iconBox.style.background = '#fee2e2';
                iconBox.style.color = '#dc2626';
                iconBox.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>';
            }
            if (btnProc) {
                btnProc.style.background = '#dc2626';
                btnProc.textContent = 'Sí, Eliminar';
            }
        } else {
            if (iconBox) {
                iconBox.style.background = '#dcfce7';
                iconBox.style.color = '#15803d';
                iconBox.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>';
            }
            if (btnProc) {
                btnProc.style.background = '#15803d';
                btnProc.textContent = 'Sí, Guardar';
            }
        }

        accionConfirmacionPendiente = accionProceder;
        if (btnProc) {
            btnProc.onclick = function() {
                const accion = accionConfirmacionPendiente;
                window.cerrarConfirmacionModal();
                if (typeof accion === 'function') {
                    accion();
                }
            };
        }

        if (modal) modal.style.display = 'flex';
    };

    window.cerrarConfirmacionModal = function() {
        const modal = document.getElementById('carruselConfirmModal');
        if (modal) modal.style.display = 'none';
        accionConfirmacionPendiente = null;
    };

    // GUARDAR DESDE EL MODAL (PASA POR MODAL DE CONFIRMACIÓN)
    window.modalPedirGuardar = function() {
        if (indexEditandoActualmente < 0) return;

        window.abrirConfirmacionModal(
            '¿Guardar cambios del banner?',
            'Los ajustes de imagen y destino se aplicarán en el carrusel de la tienda.',
            function() {
                window.ejecutarPersistenciaBanners(indexEditandoActualmente, archivoPendienteSubida);
            },
            false
        );
    };

    // ELIMINAR DESDE EL MODAL (PASA POR MODAL DE CONFIRMACIÓN)
    window.modalPedirEliminar = function() {
        if (indexEditandoActualmente < 0) return;
        if (listaBanners.length <= 1) {
            if (typeof window.mostrarCarruselToast === 'function') {
                window.mostrarCarruselToast('Atención', 'Debe haber al menos un banner configurado para la tienda.', true);
            }
            return;
        }

        const idx = indexEditandoActualmente;
        window.abrirConfirmacionModal(
            '¿Eliminar este banner?',
            'El banner #' + (idx + 1) + ' será retirado definitivamente de la tienda.',
            function() {
                listaBanners.splice(idx, 1);
                window.cerrarModalEditarBanner();
                window.ejecutarPersistenciaBanners(-1, null, true);
            },
            true
        );
    };

    // PERSISTENCIA MEDIANTE FORMULARIO / AJAX
    window.ejecutarPersistenciaBanners = function(idxConArchivo, archivo = null, fueEliminado = false) {
        const formData = new FormData();
        formData.append('guardar_form_carrusel', '1');
        // QA-08: token CSRF (el form principal lleva Csrf::field()).
        const tokenCarrusel = document.querySelector('#formPrincipalCarrusel input[name="csrf_token"]');
        formData.append('csrf_token', tokenCarrusel ? tokenCarrusel.value : '');

        listaBanners.forEach((b, i) => {
            formData.append('slide_indices[]', i);
            formData.append('link_' + i, b.link || b.enlace || '#catalogo');
            formData.append('imagen_url_' + i, b.imagen || 'Images/123.webp');

            if (i === idxConArchivo && archivo) {
                formData.append('imagen_file_' + i, archivo);
            }
        });

        fetch('index.php?action=guardar_carrusel', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            modoCreacionBanner = false;
            window.cerrarModalEditarBanner();
            window.mostrarCarruselToast('Éxito', fueEliminado ? 'Banner eliminado correctamente.' : 'Banner guardado con éxito.', false);
            
            // Si subió archivo local, recargar vista o actualizar URL localmente
            if (archivo) {
                setTimeout(() => location.reload(), 900);
            } else {
                renderizarGridBanners();
            }
        })
        .catch(() => {
            // Si el servidor hizo redirect en vez de json, recargar o enviar standard
            const hiddenContainer = document.getElementById('hiddenInputsContainer');
            if (hiddenContainer) {
                hiddenContainer.innerHTML = '';
                listaBanners.forEach((b, i) => {
                    hiddenContainer.innerHTML += `<input type="hidden" name="slide_indices[]" value="${i}">`;
                    hiddenContainer.innerHTML += `<input type="hidden" name="link_${i}" value="${b.link || b.enlace || '#catalogo'}">`;
                    hiddenContainer.innerHTML += `<input type="hidden" name="imagen_url_${i}" value="${b.imagen || 'Images/123.webp'}">`;
                });
                if (idxConArchivo >= 0 && archivo) {
                    const form = document.getElementById('formPrincipalCarrusel');
                    const fileInput = document.getElementById('modalFileInput');
                    if (fileInput && fileInput.files.length > 0) {
                        fileInput.name = 'imagen_file_' + idxConArchivo;
                        form.appendChild(fileInput);
                    }
                    form.submit();
                    return;
                }
            }
            renderizarGridBanners();
            modoCreacionBanner = false;
            window.cerrarModalEditarBanner();
            window.mostrarCarruselToast('Éxito', 'Cambios guardados con éxito.', false);
        });
    };

    // AGREGAR NUEVO BANNER
    window.agregarNuevoBanner = function() {
        const nuevo = {
            imagen: 'Images/123.webp',
            link: '#catalogo',
            enlace: '#catalogo'
        };
        listaBanners.push(nuevo);
        window.abrirModalEditarBanner(listaBanners.length - 1, true);
    };

    // Render inicial
    renderizarGridBanners();
})();
