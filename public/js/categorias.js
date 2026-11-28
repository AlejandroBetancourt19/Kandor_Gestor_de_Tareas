// Variable global para almacenar las categorías y que puedan ser leídas al editar
let listaCategoriasGlobal = [];

document.addEventListener("DOMContentLoaded", () => {
    const formCategoria = document.getElementById("form-categoria");
    const modalCategoria = document.getElementById("modal-agg-categoria");
    const btnCrear = document.getElementById("btn-crear-categoria");

    const formEditarCategoria = document.getElementById("form-categoria-editar");
    const modalEditarCategoria = document.getElementById("modal-editar-categoria");

    // Cargar las categorías al iniciar la página
    cargarCategorias();

    // 1. CREAR CATEGORÍA
    if (btnCrear && formCategoria) {
        btnCrear.addEventListener("click", async (e) => {
            e.preventDefault();

            const datos = Object.fromEntries(new FormData(formCategoria));
            const { ok, estado, cuerpo } = await api('/categorias', 'POST', datos);

            if (ok) {
                if (modalCategoria) {
                    modalCategoria.style.display = 'none';
                }
                formCategoria.reset();
                mostrarToast('¡Éxito!', cuerpo.message, 'success');
                await cargarCategorias();
                await cargarSelectCategorias();
            } else if (estado === 422) {
                // Falló la validación: por ejemplo, el nombre ya existe (tu antiguo estado "existe")
                mostrarToast('¡Atención!', mensajeDeError(cuerpo), 'warning');
            } else {
                mostrarToast('¡Error!', mensajeDeError(cuerpo), 'error');
            }
        });
    }

    // 2. EDITAR CATEGORÍA
    if (formEditarCategoria) {
        formEditarCategoria.addEventListener("submit", async (e) => {
            e.preventDefault();

            const id = document.getElementById('id_categoria_editar').value;
            const datos = Object.fromEntries(new FormData(formEditarCategoria));
            const { ok, cuerpo } = await api(`/categorias/${id}`, 'PUT', datos);

            if (ok) {
                if (modalEditarCategoria) {
                    modalEditarCategoria.style.display = 'none';
                }
                mostrarToast('¡Éxito!', cuerpo.message, 'success');
                await cargarCategorias();
                await cargarSelectCategorias();
                await cargarYRenderizarTareas(); // las tarjetas muestran el nombre y color de la categoría
            } else {
                mostrarToast('¡Error!', mensajeDeError(cuerpo), 'error');
            }
        });
    }

    // 3. ELIMINAR CATEGORÍA (Desde el modal de edición)
    const btnEliminarCategoria = document.querySelector(".btn-eliminar-categoria");
    if (btnEliminarCategoria) {
        btnEliminarCategoria.addEventListener("click", async () => {
            const idCategoria = document.getElementById("id_categoria_editar").value;

            if (!idCategoria) return;

            if (confirm("¿Estás seguro de que deseas eliminar esta categoría?")) {
                const { ok, cuerpo } = await api(`/categorias/${idCategoria}`, 'DELETE');

                if (ok) {
                    if (modalEditarCategoria) {
                        modalEditarCategoria.style.display = 'none';
                    }
                    mostrarToast('¡Éxito!', cuerpo.message, 'success');
                    await cargarCategorias();
                    await cargarSelectCategorias();
                } else {
                    // Si tiene tareas, llega aquí con el mensaje del servidor
                    mostrarToast('¡Atención!', mensajeDeError(cuerpo), 'warning');
                }
            }
        });
    }
});

// Función para obtener y pintar las categorías en la tabla dinámicamente
async function cargarCategorias() {
    const tbody = document.querySelector(".cont-tabla-categorias table tbody");
    if (!tbody) return;

    const { ok, cuerpo } = await api('/categorias');

    if (!ok) {
        mostrarToast('¡Error!', mensajeDeError(cuerpo), 'error');
        return;
    }

    listaCategoriasGlobal = cuerpo; // antes: resultado.data

    if (listaCategoriasGlobal && listaCategoriasGlobal.length > 0) {
        tbody.innerHTML = ""; // Limpiar tabla antes de pintar

        listaCategoriasGlobal.forEach(cat => {
            const tr = document.createElement("tr");

            tr.innerHTML = `
                <td>${cat.nombre}</td>
                <td>
                    <div class="color-categ" style="background-color: ${cat.color};"></div>
                </td>
                <td>
                    <p class="cant-tareas">${cat.total_tareas || 0}</p>
                </td>
                <td>
                    <img src="assets/iconos/iconos_dashboard/icono_editar.svg" alt="icono" style="width: 35px; transform: rotate(90deg); cursor: pointer;" class="btn-editar-categoria" data-id="${cat.id}">
                </td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        tbody.innerHTML = `<tr><td colspan="4" style="text-align: center; color: var(--text-secondary);">No hay categorías registradas.</td></tr>`;
    }
}