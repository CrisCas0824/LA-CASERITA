// Scripts/Vistas/Admin/usuarios_admin.js
// QA-204: extraido del <script> inline de Views/Usuarios/usuarios_admin.php.
// El codigo es el mismo; solo el token CSRF ahora llega por data-csrf del
// elemento #usuariosConfigData (sin JS inline), para que el SPA cargue la
// vista sin recargar la pagina completa. Es un IIFE: el SPA puede
// re-ejecutarlo al volver a la vista sin redeclarar nada.
// Recibe (data-csrf): el token CSRF de la sesion.
// Devuelve: nada; define window.mostrarAvisoToast, window.filtrarUsuariosPor,
// window.confirmarToggleUsuario, window.ejecutarCambioEstadoUsuario,
// window.confirmarEliminarUsuario, window.ejecutarEliminacionUsuario y los
// cierres de modales de usuario.
(function() {
        // QA-204: el token CSRF llega por data-csrf (sin JS inline, para que
        // el SPA cargue esta vista sin recargar la pagina).
        const cfgUsuarios = document.getElementById('usuariosConfigData');
        const csrfToken = cfgUsuarios ? (cfgUsuarios.dataset.csrf || '') : '';
        let filtroActual = 'todos';
        let userEstadoPendiente = null;
        let userEliminarPendiente = null;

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
                if (removeTimer) clearTimeout(removeTimer);
                removeTimer = null;
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-10px)';
                toast.style.transition = 'all 0.3s ease';
                setTimeout(function() { toast.remove(); }, 300);
            };
            close.addEventListener('click', removeFn);
            let remaining = 4500;
            let startedAt = Date.now();
            let removeTimer = setTimeout(removeFn, remaining);
            const pauseToast = function() {
                if (!removeTimer) return;
                clearTimeout(removeTimer);
                removeTimer = null;
                remaining = Math.max(0, remaining - (Date.now() - startedAt));
            };
            const resumeToast = function() {
                if (removeTimer || remaining <= 0) return;
                startedAt = Date.now();
                removeTimer = setTimeout(removeFn, remaining);
            };
            toast.addEventListener('pointerenter', pauseToast);
            toast.addEventListener('pointerleave', resumeToast);
            toast.addEventListener('focusin', pauseToast);
            toast.addEventListener('focusout', function(event) {
                if (!toast.contains(event.relatedTarget)) resumeToast();
            });
        };

        // FILTRADO DINÁMICO POR TARJETAS Y BUSCADOR
        window.filtrarUsuariosPor = function(tipo) {
            filtroActual = tipo;
            document.querySelectorAll('.stat-card').forEach(c => c.classList.remove('active-stat-card'));
            const map = {
                'todos': 'cardFilterTotal',
                'activos': 'cardFilterActivos',
                'inactivos': 'cardFilterInactivos',
                'admins': 'cardFilterAdmins',
                'cajeros': 'cardFilterCajeros',
                'repartidores': 'cardFilterRepartidores',
                'clientes': 'cardFilterClientes'
            };
            const target = document.getElementById(map[tipo]);
            if (target) target.classList.add('active-stat-card');
            aplicarFiltrosTabla();
        };

        function aplicarFiltrosTabla() {
            const searchInput = document.getElementById('searchUser');
            const busqueda = (searchInput ? searchInput.value : '').toLowerCase().trim();
            const rows = document.querySelectorAll('#usersTable tbody tr.user-row');
            let visibles = 0;

            rows.forEach(row => {
                const estado = row.getAttribute('data-estado');
                const rol = row.getAttribute('data-rol');
                const searchData = row.getAttribute('data-search') || '';

                let matchFiltro = true;
                if (filtroActual === 'activos' && estado !== 'activo') matchFiltro = false;
                if (filtroActual === 'inactivos' && estado !== 'inactivo') matchFiltro = false;
                if (filtroActual === 'admins' && rol !== 'admin') matchFiltro = false;
                if (filtroActual === 'cajeros' && rol !== 'cajero') matchFiltro = false;
                if (filtroActual === 'repartidores' && rol !== 'repartidor') matchFiltro = false;
                if (filtroActual === 'clientes' && rol !== 'cliente') matchFiltro = false;

                let matchSearch = true;
                if (busqueda !== '' && !searchData.includes(busqueda)) {
                    matchSearch = false;
                }

                if (matchFiltro && matchSearch) {
                    row.style.display = '';
                    visibles++;
                } else {
                    row.style.display = 'none';
                }
            });

            const noRow = document.getElementById('noUsersRow');
            if (noRow) noRow.style.display = visibles === 0 ? '' : 'none';
        }

        const inputSearch = document.getElementById('searchUser');
        if (inputSearch) {
            inputSearch.addEventListener('input', aplicarFiltrosTabla);
        }

        // CONFIRMAR ACTIVAR / INACTIVAR
        window.confirmarToggleUsuario = function(id, nuevoEstado, nombre) {
            userEstadoPendiente = { id: id, activo: nuevoEstado };
            const esInactivar = (nuevoEstado === 0);

            const iconWrap = document.getElementById('confEstadoUserIconWrapper');
            const icon = document.getElementById('confEstadoUserIcon');
            const titulo = document.getElementById('confEstadoUserTitulo');
            const msg = document.getElementById('confEstadoUserMensaje');
            const btn = document.getElementById('confBtnProcederEstado');

            if (esInactivar) {
                if (iconWrap) iconWrap.style.background = '#fee2e2';
                if (icon) {
                    icon.setAttribute('stroke', '#dc2626');
                    icon.innerHTML = '<circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>';
                }
                if (titulo) titulo.textContent = 'Inactivar usuario';
                if (msg) msg.textContent = `¿Confirmas inactivar a "${nombre}"? El usuario no podrá ingresar a la tienda.`;
                if (btn) {
                    btn.textContent = 'Inactivar';
                    btn.style.background = '#dc2626';
                }
            } else {
                if (iconWrap) iconWrap.style.background = '#dcfce7';
                if (icon) {
                    icon.setAttribute('stroke', '#15803d');
                    icon.innerHTML = '<circle cx="12" cy="12" r="10"/><polyline points="16 9 10 15 8 13"/>';
                }
                if (titulo) titulo.textContent = 'Activar usuario';
                if (msg) msg.textContent = `¿Confirmas reactivar a "${nombre}"?`;
                if (btn) {
                    btn.textContent = 'Activar';
                    btn.style.background = '#15803d';
                }
            }

            const modal = document.getElementById('modalConfirmarEstadoUser');
            if (modal) modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        };

        window.cerrarModalConfirmarEstado = function() {
            const modal = document.getElementById('modalConfirmarEstadoUser');
            if (modal) modal.classList.remove('active');
            userEstadoPendiente = null;
            if (!document.querySelector('.modal-overlay.active')) {
                document.body.style.overflow = '';
            }
        };

        window.ejecutarCambioEstadoUsuario = function() {
            if (!userEstadoPendiente) return;
            const btn = document.getElementById('confBtnProcederEstado');
            if (btn) { btn.disabled = true; btn.textContent = 'Procesando...'; }

            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('id_usuario', userEstadoPendiente.id);
            formData.append('activo', userEstadoPendiente.activo);

            fetch('index.php?action=cambiar_estado_usuario', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(response => {
                cerrarModalConfirmarEstado();
                if (response.success) {
                    window.mostrarAvisoToast('success', 'Éxito', response.message);
                    if (typeof SPA !== 'undefined' && typeof SPA.loadModule === 'function') {
                        SPA.loadModule('index.php?action=usuarios_admin', false);
                    } else {
                        setTimeout(() => window.location.reload(), 600);
                    }
                } else {
                    const msg = response.message || 'Error al cambiar estado.';
                    window.mostrarAvisoToast('error', 'Error', msg);
                }
            })
            .catch(err => {
                console.error(err);
                window.location.reload();
            })
            .finally(() => {
                if (btn) btn.disabled = false;
            });
        };

        // CONFIRMAR ELIMINAR (USUARIOS SIN ACTIVIDAD)
        window.confirmarEliminarUsuario = function(id, nombre) {
            userEliminarPendiente = id;
            const msg = document.getElementById('confEliminarUserMensaje');
            if (msg) msg.textContent = `¿Confirmas eliminar permanentemente al usuario "${nombre}"? Esta acción no se puede deshacer.`;
            const modal = document.getElementById('modalConfirmarEliminarUser');
            if (modal) modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        };

        window.cerrarModalEliminarUsuario = function() {
            const modal = document.getElementById('modalConfirmarEliminarUser');
            if (modal) modal.classList.remove('active');
            userEliminarPendiente = null;
            if (!document.querySelector('.modal-overlay.active')) {
                document.body.style.overflow = '';
            }
        };

        window.ejecutarEliminacionUsuario = function() {
            if (!userEliminarPendiente) return;
            const btn = document.getElementById('confBtnProcederEliminar');
            if (btn) { btn.disabled = true; btn.textContent = 'Eliminando...'; }

            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('id_usuario', userEliminarPendiente);

            fetch('index.php?action=eliminar_usuario', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(response => {
                cerrarModalEliminarUsuario();
                if (response.success) {
                    window.mostrarAvisoToast('success', 'Éxito', response.message);
                    if (typeof SPA !== 'undefined' && typeof SPA.loadModule === 'function') {
                        SPA.loadModule('index.php?action=usuarios_admin', false);
                    } else {
                        setTimeout(() => window.location.reload(), 600);
                    }
                } else {
                    const msg = response.message || 'Error al eliminar usuario.';
                    window.mostrarAvisoToast('error', 'Error', msg);
                }
            })
            .catch(err => {
                console.error(err);
                window.location.reload();
            })
            .finally(() => {
                if (btn) btn.disabled = false;
            });
        };
    })();
