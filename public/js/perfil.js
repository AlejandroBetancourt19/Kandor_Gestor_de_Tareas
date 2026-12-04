document.addEventListener('DOMContentLoaded', () => {
    const formPerfil = document.getElementById('form-editar-perfil');
    const inputNombre = document.getElementById('input-nombre');
    const inputCorreo = document.getElementById('input-correo');
    const btnGuardar = document.getElementById('btn-guardar-perfil');
    const errorCorreo = document.getElementById('error-correo');
    const errorGeneral = document.getElementById('error-perfil');
    const mensajeExito = document.getElementById('mensaje-perfil-exito');

    if (!formPerfil) return;

    function limpiarAlertas() {
        if (errorCorreo) {
            errorCorreo.textContent = '';
            errorCorreo.style.display = 'none';
        }
        if (errorGeneral) {
            errorGeneral.textContent = '';
            errorGeneral.style.display = 'none';
        }
        if (mensajeExito) {
            mensajeExito.textContent = '';
            mensajeExito.style.display = 'none';
        }
    }

    function mostrarError(texto, campo = null) {
        if (campo === 'email' && errorCorreo) {
            errorCorreo.textContent = texto;
            errorCorreo.style.display = 'block';
            return;
        }

        if (errorGeneral) {
            errorGeneral.textContent = texto;
            errorGeneral.style.display = 'block';
        }
    }

    function mostrarExito(texto) {
        if (!mensajeExito) return;
        mensajeExito.textContent = texto;
        mensajeExito.style.display = 'block';
    }

    formPerfil.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limpiarAlertas();

        const name = inputNombre ? inputNombre.value.trim() : '';
        const email = inputCorreo ? inputCorreo.value.trim().toLowerCase() : '';

        if (!name) {
            mostrarError('Escribe tu nombre.');
            inputNombre?.focus();
            return;
        }

        if (!email) {
            mostrarError('Escribe tu correo electrónico.', 'email');
            inputCorreo?.focus();
            return;
        }

        if (btnGuardar) {
            btnGuardar.disabled = true;
            btnGuardar.textContent = 'Guardando...';
        }

        try {
            // Usa tu función global api() definida en api.js
            const { ok, estado, cuerpo } = await api('/perfil', 'PATCH', {
                name,
                email,
            });

            if (!ok) {
                // Si el correo ya existe en otro usuario, Laravel responde con estado 422
                // y mensajeDeError(cuerpo) extrae el mensaje de cuerpo.errors.email
                const mensaje = mensajeDeError(cuerpo);

                if (cuerpo?.errors?.email) {
                    mostrarError(cuerpo.errors.email[0], 'email');
                    inputCorreo?.focus();
                } else {
                    mostrarError(mensaje);
                }

                // Detiene aquí: no se guarda ni se muestra éxito
                return;
            }

            // Actualización exitosa (estado 200)
            if (cuerpo?.user) {
                if (inputNombre) inputNombre.value = cuerpo.user.name;
                if (inputCorreo) inputCorreo.value = cuerpo.user.email;

                // Si tienes algún texto visible con el nombre del usuario en el panel, actualízalo aquí
                const etiquetaUsuario = document.getElementById('nombre-usuario-actual');
                if (etiquetaUsuario) {
                    etiquetaUsuario.textContent = cuerpo.user.name;
                }
            }

            mostrarExito(cuerpo?.message || 'Perfil actualizado correctamente.');
        } catch (error) {
            mostrarError('No se pudo conectar con el servidor. Intenta de nuevo.');
            console.error('Error al actualizar perfil:', error);
        } finally {
            if (btnGuardar) {
                btnGuardar.disabled = false;
                btnGuardar.textContent = 'Guardar cambios';
            }
        }
    });
});