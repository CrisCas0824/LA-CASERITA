/**
 * users-admin.js — Gestión de Usuarios y Cajeros POS (Pure Vanilla JS)
 */

var ultimoUsuarioDetalles = null;

// escape para interpolar datos de usuario en innerHTML.
function escHUsuario(str) {
    var d = document.createElement('div');
    d.textContent = String(str == null ? '' : str);
    return d.innerHTML;
}

var formDesactivacionActual = null;

/*
al abrir el modal, las contrasenas vuelven a ocultas y el ojo
   a su icono inicial (abierto, gris). Antes, si el usuario habia mostrado
   la contrasena y cerraba el modal, al reabrirlo el campo seguia en texto
   y el ojo en "cerrado", y parecia que el ojo estaba mal. form.reset()
   no resetea ni el type ni el icono, asi que se hace a mano.
*/
window.resetUserPassToggles = function() {
    var eyeOpen = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    ['formPassword', 'formConfirmPassword'].forEach(function(id) {
        var input = document.getElementById(id);
        if (!input) return;
        input.type = 'password';
        var wrap = input.closest ? input.closest('.user-pass-wrap') : null;
        var btn = wrap ? wrap.querySelector('.user-pass-toggle') : null;
        if (btn) {
            btn.style.color = '#94a3b8';
            btn.innerHTML = eyeOpen;
        }
        input.classList.remove('confirm-ok', 'confirm-bad');
    });
    var fb = document.getElementById('userConfirmFeedback');
    if (fb) fb.style.display = 'none';
    var icon = document.getElementById('userConfirmIcon');
    if (icon) {
        icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
        icon.style.color = '#94a3b8';
    }
};

// Abrir modal para crear Administrador o Cajero POS
window.abrirModalUsuario = function(tipo = 'admin') {
    const modal = document.getElementById('modalUsuario');
    const form = document.getElementById('formUsuario');
    const btnBack = document.getElementById('btnBackModalUsuario');
    const modalTitle = document.getElementById('modalUsuarioTitle');
    const btnSubmit = document.getElementById('btnSubmitUsuario');
    const formRol = document.getElementById('formRol');
    const rolHelper = document.getElementById('rolHelper');
    const estadoGroup = document.getElementById('estadoGroup');
    const passwordSection = document.getElementById('passwordSection');
    const formPassword = document.getElementById('formPassword');
    const formConfirm = document.getElementById('formConfirmPassword');

    if (!modal || !form) return;

    if (btnBack) btnBack.style.display = 'none';
    modal.classList.add('active');
    form.reset();
    if (typeof window.resetUserPassToggles === 'function') window.resetUserPassToggles();

    const idInput = document.getElementById('formIdUsuario');
    if (idInput) idInput.value = '';

    ['formNombre', 'formApellido', 'formCorreo', 'formTelefono'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.readOnly = false;
    });

    if (tipo === 'cajero') {
        if (modalTitle) modalTitle.textContent = 'Crear Cajero POS';
        if (btnSubmit) btnSubmit.textContent = 'Guardar Cajero';
        form.setAttribute('action', 'index.php?action=crear_cajero');
        if (formRol) {
            formRol.value = 'cajero';
            formRol.style.pointerEvents = 'none';
        }
        if (rolHelper) {
            rolHelper.textContent = 'Registrarás una cuenta de Cajero para el Punto de Venta (POS).';
            rolHelper.style.display = 'block';
        }
    } else if (tipo === 'repartidor') {
        if (modalTitle) modalTitle.textContent = 'Crear Repartidor Delivery';
        if (btnSubmit) btnSubmit.textContent = 'Guardar Repartidor';
        form.setAttribute('action', 'index.php?action=crear_repartidor');
        if (formRol) {
            formRol.value = 'repartidor';
            formRol.style.pointerEvents = 'none';
        }
        if (rolHelper) {
            rolHelper.textContent = 'Registrarás un repartidor para despachos y entregas de pedidos.';
            rolHelper.style.display = 'block';
        }
    } else if (tipo === 'nuevo') {
        if (modalTitle) modalTitle.textContent = 'Crear Usuario';
        if (btnSubmit) btnSubmit.textContent = 'Guardar Usuario';
        
        if (formRol) {
            formRol.value = 'admin';
            formRol.style.pointerEvents = 'auto';
            form.setAttribute('action', 'index.php?action=crear_' + (formRol.value === 'admin' ? 'administrador' : formRol.value));
            
            formRol.onchange = function() {
                let action = formRol.value;
                if (action === 'admin') action = 'administrador';
                form.setAttribute('action', 'index.php?action=crear_' + action);
                if (rolHelper) {
                    if (action === 'administrador') rolHelper.textContent = 'Crearás un Administrador con acceso total.';
                    else if (action === 'cajero') rolHelper.textContent = 'Crearás un Cajero para el POS.';
                    else if (action === 'repartidor') rolHelper.textContent = 'Crearás un Repartidor para delivery.';
                    else rolHelper.textContent = '';
                }
            };
        }
        if (rolHelper) {
            rolHelper.textContent = 'Crearás un Administrador con acceso total.';
            rolHelper.style.display = 'block';
        }
    } else {
        if (modalTitle) modalTitle.textContent = 'Crear Administrador';
        if (btnSubmit) btnSubmit.textContent = 'Guardar Administrador';
        form.setAttribute('action', 'index.php?action=crear_administrador');
        if (formRol) {
            formRol.value = 'admin';
            formRol.style.pointerEvents = 'none';
        }
        if (rolHelper) {
            rolHelper.textContent = 'Por seguridad, crearás un Administrador.';
            rolHelper.style.display = 'block';
        }
    }

    if (estadoGroup) estadoGroup.style.display = 'none';
    const cambiarPassGroup = document.getElementById('cambiarPassGroup');
    if (cambiarPassGroup) cambiarPassGroup.style.display = 'none';
    if (passwordSection) passwordSection.style.display = 'block';
    if (formPassword) formPassword.required = true;
    if (formConfirm) formConfirm.required = true;

    document.body.style.overflow = 'hidden';
};

// Cerrar modal de usuario
window.cerrarModalUsuario = function() {
    const modal = document.getElementById('modalUsuario');
    if (modal) modal.classList.remove('active');
    if (!document.querySelector('.modal-overlay.active')) {
        document.body.style.overflow = '';
    }
};

// Abrir modal en modo edición
window.editarUsuario = function(usuario) {
    if (!usuario) return;

    const modal = document.getElementById('modalUsuario');
    const form = document.getElementById('formUsuario');
    const btnBack = document.getElementById('btnBackModalUsuario');
    const modalTitle = document.getElementById('modalUsuarioTitle');
    const btnSubmit = document.getElementById('btnSubmitUsuario');
    const formRol = document.getElementById('formRol');
    const rolHelper = document.getElementById('rolHelper');
    const estadoGroup = document.getElementById('estadoGroup');
    const formActivo = document.getElementById('formActivo');
    const passwordSection = document.getElementById('passwordSection');
    const formPassword = document.getElementById('formPassword');
    const formConfirm = document.getElementById('formConfirmPassword');

    if (!modal || !form) return;

    if (btnBack) btnBack.style.display = 'none';
    modal.classList.add('active');
    form.reset();
    if (typeof window.resetUserPassToggles === 'function') window.resetUserPassToggles();

    if (modalTitle) modalTitle.textContent = 'Editar Usuario';
    if (btnSubmit) btnSubmit.textContent = 'Actualizar Usuario';
    form.setAttribute('action', 'index.php?action=actualizar_usuario');

    const idInput = document.getElementById('formIdUsuario');
    if (idInput) idInput.value = usuario.id_usuario;

    const setField = (id, val, readonly = true) => {
        const el = document.getElementById(id);
        if (el) {
            el.value = val || '';
            el.readOnly = readonly;
        }
    };

    setField('formNombre', usuario.nombre, true);
    setField('formApellido', usuario.apellido, true);
    setField('formCorreo', usuario.correo, true);
    setField('formTelefono', usuario.telefono, true);

    if (formRol) {
        formRol.value = usuario.rol;
        formRol.style.pointerEvents = 'auto';
    }
    if (rolHelper) rolHelper.style.display = 'none';

    if (estadoGroup) estadoGroup.style.display = 'block';
    if (formActivo) formActivo.value = usuario.activo;

    // al editar, la contraseña no se muestra (esta cifrada y
    // no se puede ver) y no se cambia salvo que el admin marque la casilla
    // "Cambiar contraseña". La casilla muestra los campos con la misma
    // validacion que al crear; sin marcarla, la contraseña no cambia.
    const cambiarPassGroup = document.getElementById('cambiarPassGroup');
    const chkCambiarPass = document.getElementById('chkCambiarPass');
    if (cambiarPassGroup) cambiarPassGroup.style.display = 'block';
    if (chkCambiarPass) chkCambiarPass.checked = false;
    if (passwordSection) passwordSection.style.display = 'none';
    if (formPassword) formPassword.required = false;
    if (formConfirm) formConfirm.required = false;

    document.body.style.overflow = 'hidden';
};

// muestra u oculta los campos de contraseña al editar, segun
// la casilla "Cambiar contraseña". Al mostrarlos, la contraseña es
// obligatoria y se valida igual que al crear.
window.toggleCambiarPassUsuario = function(mostrar) {
    const passwordSection = document.getElementById('passwordSection');
    const formPassword = document.getElementById('formPassword');
    const formConfirm = document.getElementById('formConfirmPassword');
    if (passwordSection) passwordSection.style.display = mostrar ? 'block' : 'none';
    if (formPassword) {
        formPassword.required = !!mostrar;
        if (!mostrar) formPassword.value = '';
    }
    if (formConfirm) {
        formConfirm.required = !!mostrar;
        if (!mostrar) formConfirm.value = '';
    }
    if (mostrar && formPassword) formPassword.focus();
};

// Abrir edición desde la ficha de detalles
window.abrirEditarDesdeDetalles = function(u) {
    cerrarModalDetalles();
    editarUsuario(u);
    const btnBack = document.getElementById('btnBackModalUsuario');
    if (btnBack) btnBack.style.display = 'inline-flex';
};

// Regresar a la ficha de detalles desde edición
window.regresarAModalDetalles = function() {
    cerrarModalUsuario();
    if (ultimoUsuarioDetalles) {
        verDetallesUsuario(ultimoUsuarioDetalles.u, ultimoUsuarioDetalles.currentUserId);
    }
};

// Modal de confirmación para desactivación
window.abrirModalDesactivacion = function(formId) {
    formDesactivacionActual = document.getElementById(formId);
    const modal = document.getElementById('modalConfirmarDesactivacion');
    if (modal) modal.classList.add('active');
    document.body.style.overflow = 'hidden';
};

window.cerrarModalDesactivacion = function() {
    const modal = document.getElementById('modalConfirmarDesactivacion');
    if (modal) modal.classList.remove('active');
    if (formDesactivacionActual) {
        formDesactivacionActual.dataset.confirmed = 'false';
    }
    formDesactivacionActual = null;
    if (!document.querySelector('.modal-overlay.active')) {
        document.body.style.overflow = '';
    }
};

// Ficha de detalles de usuario
window.verDetallesUsuario = function(u, currentUserId) {
    ultimoUsuarioDetalles = { u: u, currentUserId: currentUserId };
    const avatarChar = u.nombre ? escHUsuario(u.nombre.charAt(0).toUpperCase()) : 'U';

    let rolText = 'Cliente';
    let rolClass = 'status-tag-user';
    const rolLower = (u.rol || '').toLowerCase();
    if (rolLower === 'admin') {
        rolText = 'Administrador';
        rolClass = 'status-tag-admin';
    } else if (rolLower === 'cajero') {
        rolText = 'Cajero POS';
        rolClass = 'status-tag-teal';
    } else if (rolLower === 'repartidor') {
        rolText = 'Repartidor Delivery';
        rolClass = 'status-tag-delivery';
    }

    const estadoText = (parseInt(u.activo) === 1) ? 'Activo' : 'Desactivado';
    const estadoClass = (parseInt(u.activo) === 1) ? 'status-tag-success' : 'status-tag-error';
    const isSelf = (parseInt(currentUserId) === parseInt(u.id_usuario));

    let html = `
        <div class="user-detail-card-header">
            <div class="user-detail-avatar">${avatarChar}</div>
            <div class="user-detail-info">
                <h4>${escHUsuario(u.nombre)} ${escHUsuario(u.apellido || '')}</h4>
                <span class="user-detail-id">ID de usuario: #${parseInt(u.id_usuario, 10) || 0}</span>
            </div>
        </div>
        
        <div class="user-detail-badges">
            <span class="status-tag ${rolClass}">${rolText}</span>
            <span class="status-tag ${estadoClass}">${estadoText}</span>
        </div>

        <div class="user-detail-group">
            <div class="user-detail-row">
                <span class="detail-label">✉️ Correo:</span>
                <span class="detail-value">${escHUsuario(u.correo)}</span>
            </div>
            <div class="user-detail-row">
                <span class="detail-label">📞 Teléfono:</span>
                <span class="detail-value">${escHUsuario(u.telefono || 'Sin registrar')}</span>
            </div>
            <div class="user-detail-row">
                <span class="detail-label">🗓️ Registro:</span>
                <span class="detail-value">${escHUsuario(u.fecha_registro ? u.fecha_registro : '-')}</span>
            </div>
        </div>
    `;

    if (!isSelf) {
        html += `<div class="user-detail-actions">`;
        html += `
            <button type="button" class="btn btn-edit-modal btn-full" data-du-accion="editar">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Editar Usuario
            </button>
        `;
        if (parseInt(u.activo) === 1) {
            html += `
                <button type="button" class="btn btn-danger-modal btn-full" data-du-accion="desactivar" data-du-form="formDesactivar_${parseInt(u.id_usuario, 10) || 0}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    Desactivar Cuenta
                </button>
            `;
        } else {
            html += `
                <button type="button" class="btn btn-success-modal btn-full" data-du-accion="reactivar" data-du-form="formReactivar_${parseInt(u.id_usuario, 10) || 0}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    Reactivar Cuenta
                </button>
            `;
        }
        html += `</div>`;
    }

    const bodyEl = document.getElementById('detallesUsuarioBody');
    if (bodyEl) bodyEl.innerHTML = html;

    const modal = document.getElementById('modalDetallesUsuario');
    if (modal) modal.classList.add('active');
    document.body.style.overflow = 'hidden';
};

window.cerrarModalDetalles = function() {
    const modal = document.getElementById('modalDetallesUsuario');
    if (modal) modal.classList.remove('active');
    if (!document.querySelector('.modal-overlay.active')) {
        document.body.style.overflow = '';
    }
};

// acciones del modal de detalles por data-* (sin onclick con JSON).
document.addEventListener('click', function(e) {
    const btn = e.target && e.target.closest ? e.target.closest('[data-du-accion]') : null;
    if (!btn) return;
    const accion = btn.getAttribute('data-du-accion');
    if (accion === 'editar') {
        if (ultimoUsuarioDetalles) window.abrirEditarDesdeDetalles(ultimoUsuarioDetalles.u);
    } else if (accion === 'desactivar') {
        window.cerrarModalDetalles();
        window.abrirModalDesactivacion(btn.getAttribute('data-du-form'));
    } else if (accion === 'reactivar') {
        window.cerrarModalDetalles();
        const form = document.getElementById(btn.getAttribute('data-du-form') || '');
        if (form) form.submit();
    }
});

// Filtrado de usuarios en tiempo real
function filtrarUsuarios() {
    const searchInput = document.getElementById('searchUser');
    if (!searchInput) return;
    const value = searchInput.value.toLowerCase().trim();
    const rows = document.querySelectorAll('#usersTable tbody tr');

    rows.forEach(row => {
        if (row.children.length === 1) return;
        const text = row.textContent.toLowerCase();
        if (value === '' || text.indexOf(value) !== -1) {
            row.classList.remove('search-hidden');
            row.style.display = '';
        } else {
            row.classList.add('search-hidden');
            row.style.display = 'none';
        }
    });
}

// Inicialización de eventos nativos
document.addEventListener('input', function(e) {
    if (e.target && e.target.id === 'searchUser') {
        filtrarUsuarios();
    }
});

// acciones de fila por data-* (sin onclick con JSON embebido).
// El botón Editar lleva solo los 7 campos seguros en data-usuario.
document.addEventListener('click', function(e) {
    const btn = e.target && e.target.closest ? e.target.closest('[data-accion-usuario]') : null;
    if (!btn) return;
    const accion = btn.getAttribute('data-accion-usuario');
    const id = parseInt(btn.getAttribute('data-id-usuario'), 10) || 0;
    if (accion === 'editar') {
        try {
            const u = JSON.parse(btn.getAttribute('data-usuario') || 'null');
            if (u && typeof window.editarUsuario === 'function') window.editarUsuario(u);
        } catch (err) {
            console.error('Datos de usuario inválidos:', err);
        }
    } else if (accion === 'toggle') {
        if (typeof window.confirmarToggleUsuario === 'function') {
            window.confirmarToggleUsuario(id, parseInt(btn.getAttribute('data-nuevo-estado'), 10) || 0, btn.getAttribute('data-nombre') || '');
        }
    } else if (accion === 'eliminar') {
        if (typeof window.confirmarEliminarUsuario === 'function') {
            window.confirmarEliminarUsuario(id, btn.getAttribute('data-nombre') || '');
        }
    }
});

// Cerrar modales al hacer clic fuera del contenido
document.addEventListener('click', function(e) {
    if (e.target && e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
        if (!document.querySelector('.modal-overlay.active')) {
            document.body.style.overflow = '';
        }
    }
});

// Envío AJAX del formulario de usuarios (Crear/Editar)
document.addEventListener('submit', function(e) {
    if (e.target && e.target.id === 'formUsuario') {
        e.preventDefault();
        const form = e.target;
        const telInput = document.getElementById('formTelefono');
        if (telInput) {
            const telVal = telInput.value.trim();
            if (telVal !== '' && !/^9\d{8}$/.test(telVal)) {
                const msgTel = 'El teléfono debe tener 9 dígitos y empezar con 9';
                telInput.setCustomValidity(msgTel);
                telInput.reportValidity();
                telInput.focus();
                if (typeof window.mostrarAvisoToast === 'function') {
                    window.mostrarAvisoToast('error', 'Teléfono inválido', msgTel);
                } else if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                    SPA.toast('error', 'Teléfono inválido', msgTel);
                }
                telInput.addEventListener('input', () => telInput.setCustomValidity(''), { once: true });
                return;
            }
            telInput.setCustomValidity('');
        }
        // al crear un usuario la contraseña debe cumplir los 4
        // requisitos y coincidir con la confirmacion. Si no, no se envia
        // y se muestra que falta (la lista se abre para que se vea).
        const passwordSection = document.getElementById('passwordSection');
        if (passwordSection && passwordSection.style.display !== 'none') {
            const passInput = document.getElementById('formPassword');
            const confInput = document.getElementById('formConfirmPassword');
            if (passInput && passInput.required) {
                if (typeof window.passwordUsuarioValida === 'function' && !window.passwordUsuarioValida()) {
                    if (typeof window.validarPasswordUsuario === 'function') window.validarPasswordUsuario(passInput.value);
                    var card = document.getElementById('userPassChecklist');
                    if (card) card.style.display = 'block';
                    passInput.focus();
                    // era el unico alert() nativo del proyecto.
                    // Ahora usa el toast de la app (mostrarAvisoToast, que a su vez
                    // cae a SPA.toast o a su propio toast DOM; nunca un dialogo
                    // nativo del navegador). La lista de requisitos ya se abre y
                    // el campo queda enfocado, asi que el aviso no se pierde.
                    if (typeof window.mostrarAvisoToast === 'function') {
                        window.mostrarAvisoToast('error', 'Contraseña débil', 'La contraseña debe tener mínimo 8 caracteres, 1 mayúscula, 1 número y 1 carácter especial.');
                    } else if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                        SPA.toast('error', 'Contraseña débil', 'La contraseña debe tener mínimo 8 caracteres, 1 mayúscula, 1 número y 1 carácter especial.');
                    }
                    return;
                }
                if (confInput && passInput.value !== confInput.value) {
                    if (typeof window.validarConfirmUsuario === 'function') window.validarConfirmUsuario();
                    confInput.focus();
                    return;
                }
            }
        }
        const url = form.getAttribute('action') || 'index.php?action=crear_administrador';
        const formData = new FormData(form);
        const btnSubmit = document.getElementById('btnSubmitUsuario');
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
                cerrarModalUsuario();
                if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                    SPA.toast('success', 'Éxito', response.message);
                    SPA.loadModule('index.php?action=usuarios_admin', false);
                } else {
                    window.location.reload();
                }
            } else {
                const msg = response.message || 'Ocurrió un error.';
                if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                    SPA.toast('error', 'Error', msg);
                } else if (typeof window.mostrarAvisoToast === 'function') {
                    window.mostrarAvisoToast('error', 'Error', msg);
                }
            }
        })
        .catch(err => {
            console.error('Error al guardar usuario:', err);
            // Fallback: submit standard
            form.submit();
        })
        .finally(() => {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.textContent = btnText;
            }
        });
    }

    // Formularios de desactivación / reactivación
    if (e.target && e.target.classList.contains('form-estado-usuario')) {
        const form = e.target;
        if (form.id && form.id.startsWith('formDesactivar_')) {
            if (form.dataset.confirmed !== 'true') {
                e.preventDefault();
                abrirModalDesactivacion(form.id);
                return;
            }
        }

        e.preventDefault();
        const url = form.getAttribute('action');
        const formData = new FormData(form);

        fetch(url, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(response => {
            if (response.success) {
                if (formDesactivacionActual) cerrarModalDesactivacion();
                if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                    SPA.toast('success', 'Éxito', response.message);
                    SPA.loadModule('index.php?action=usuarios_admin', false);
                } else {
                    window.location.reload();
                }
            } else {
                const msg = response.message || 'No se pudo cambiar el estado.';
                if (typeof SPA !== 'undefined' && typeof SPA.toast === 'function') {
                    SPA.toast('error', 'Error', msg);
                } else if (typeof window.mostrarAvisoToast === 'function') {
                    window.mostrarAvisoToast('error', 'Error', msg);
                }
                if (formDesactivacionActual) cerrarModalDesactivacion();
            }
        })
        .catch(() => {
            form.submit();
        });
    }
});

/*
el ojo muestra u oculta la contraseña que se escribe en el
   modal Crear Usuario. Recibe el id del campo y el boton que se pulso.
*/
/*
el ojo es igual al del registro desde el login: cuando la
   contraseña se muestra, el icono cambia a ojo cerrado (tachado) y se
   pone verde; cuando se oculta, vuelve al ojo abierto gris. Antes solo
   cambiaba el color y el icono no cambiaba.
*/
window.toggleUserPass = function(inputId, btn) {
    var input = document.getElementById(inputId);
    if (!input || !btn) return;
    var eyeOpen = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    var eyeClosed = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
    if (input.type === 'password') {
        input.type = 'text';
        btn.style.color = '#15803d';
        btn.innerHTML = eyeClosed;
    } else {
        input.type = 'password';
        btn.style.color = '#94a3b8';
        btn.innerHTML = eyeOpen;
    }
};

/*
validacion de la contraseña en el modal Crear Usuario. Igual
   que el registro desde el login: minimo 8 caracteres, al menos 1
   mayuscula, al menos 1 numero y al menos 1 caracter especial. Cada
   requisito se marca en verde en la lista mientras se escribe, y el
   recuadro se oculta cuando ya estan todos.
*/
window.validarPasswordUsuario = function(val) {
    var card = document.getElementById('userPassChecklist');
    var passInput = document.getElementById('formPassword');
    var hasMin = val.length >= 8;
    var hasUpper = /[A-Z]/.test(val);
    var hasNum = /[0-9]/.test(val);
    var hasSpecial = /[^A-Za-z0-9]/.test(val);
    var updateItem = function(id, valid) {
        var el = document.getElementById(id);
        if (!el) return;
        if (valid) { el.classList.add('valid'); } else { el.classList.remove('valid'); }
    };
    updateItem('userChkMinChar', hasMin);
    updateItem('userChkUpper', hasUpper);
    updateItem('userChkNum', hasNum);
    updateItem('userChkSpecial', hasSpecial);
    var todoCompleto = hasMin && hasUpper && hasNum && hasSpecial;
    if (card) {
        if (todoCompleto) { card.style.display = 'none'; }
        else if (document.activeElement === passInput) { card.style.display = 'block'; }
    }
    validarConfirmUsuario();
    return todoCompleto;
};

window.mostrarRequisitosPassUsuario = function() {
    var card = document.getElementById('userPassChecklist');
    var input = document.getElementById('formPassword');
    var val = input ? input.value : '';
    var todoCompleto = val.length >= 8 && /[A-Z]/.test(val) && /[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val);
    if (card && !todoCompleto) { card.style.display = 'block'; }
};

window.ocultarRequisitosPassUsuario = function() {
    setTimeout(function() {
        var card = document.getElementById('userPassChecklist');
        if (card) { card.style.display = 'none'; }
    }, 150);
};

/*
comprueba que la confirmacion sea igual a la contraseña y
   muestra el aviso debajo del campo. Devuelve true si coinciden.
*/
/*
el borde del campo confirmar ahora tambien dice si coincide
   con la contrasena (verde si coincide, rojo si no). Antes solo habia el
   texto debajo y no se veia de un vistazo. La validacion ya existia y
   sigue igual: se comprueba al escribir en ambos campos y al guardar.
*/
/*
el icono de estado de Confirmar (gris si esta vacio, verde
   con check si coincide, rojo con X si no), igual que el del registro.
   Antes Confirmar tenia el candado fijo y solo el borde cambiaba.
*/
window.validarConfirmUsuario = function() {
    var pass = document.getElementById('formPassword');
    var conf = document.getElementById('formConfirmPassword');
    var fb = document.getElementById('userConfirmFeedback');
    var icon = document.getElementById('userConfirmIcon');
    var checkSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
    var xSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
    if (!pass || !conf || !fb) return true;
    if (!conf.value) {
        fb.style.display = 'none';
        conf.classList.remove('confirm-ok', 'confirm-bad');
        if (icon) { icon.innerHTML = checkSvg; icon.style.color = '#94a3b8'; }
        return false;
    }
    fb.style.display = 'block';
    if (pass.value === conf.value) {
        fb.textContent = 'Las contraseñas coinciden.';
        fb.className = 'user-confirm-msg ok';
        conf.classList.add('confirm-ok');
        conf.classList.remove('confirm-bad');
        if (icon) { icon.innerHTML = checkSvg; icon.style.color = '#15803d'; }
        return true;
    }
    fb.textContent = 'Las contraseñas no coinciden.';
    fb.className = 'user-confirm-msg error';
    conf.classList.add('confirm-bad');
    conf.classList.remove('confirm-ok');
    if (icon) { icon.innerHTML = xSvg; icon.style.color = '#dc2626'; }
    return false;
};

/*
dice si la contraseña cumple los 4 requisitos. Se usa al
   guardar para no enviar una contraseña debil.
*/
window.passwordUsuarioValida = function() {
    var input = document.getElementById('formPassword');
    var val = input ? input.value : '';
    return val.length >= 8 && /[A-Z]/.test(val) && /[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val);
};
