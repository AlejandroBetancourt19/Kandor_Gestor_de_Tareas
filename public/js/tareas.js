// Variable global para guardar la lista de tareas actual
let listaTareasGlobal = [];
// Estado del filtro activo en la sección "Mis tareas" ('todas', 'pendiente', 'en_proceso', 'completado')
let filtroEstadoActual = "todas";

document.addEventListener("DOMContentLoaded", async () => {
    const formNuevaTarea = document.getElementById("form-nueva-tarea");
    const modalAggTarea = document.getElementById("modal-agg-tarea");
    const formEditarTarea = document.getElementById("form-editar-tarea");
    const modalEditarTarea = document.getElementById("modal-editar-tarea");
    const inputBuscar = document.getElementById("buscar");

    // Configurar buscador una sola vez con debounce para evitar duplicar listeners
    let temporizadorDeBusqueda = null;
    if (inputBuscar) {
        inputBuscar.addEventListener("input", () => {
            clearTimeout(temporizadorDeBusqueda);
            temporizadorDeBusqueda = setTimeout(() => {
                cargarYRenderizarTareas(inputBuscar.value.trim());
            }, 300); // Espera 300ms después de que el usuario deja de escribir
        });

        // Evitar que el formulario de búsqueda se envíe al presionar Enter
        const formBuscar = inputBuscar.closest("form");
        if (formBuscar) {
            formBuscar.addEventListener("submit", (e) => e.preventDefault());
        }
    }

    // Configurar botones de filtro en la sección "Mis tareas"
    const mapaFiltros = {
        "filtro-todas": "todas",
        "filtro-pendientes": "pendiente",
        "filtro-en-proceso": "en_proceso",
        "filtro-completadas": "completado"
    };

    Object.entries(mapaFiltros).forEach(([idBoton, estadoFiltro]) => {
        const btnFiltro = document.getElementById(idBoton);
        if (!btnFiltro) return;

        btnFiltro.addEventListener("click", () => {
            filtroEstadoActual = estadoFiltro;

            document.querySelectorAll(".filtros-tareas .btn-filtro").forEach(btn => {
                btn.classList.remove("activo");
            });
            btnFiltro.classList.add("activo");

            renderizarTablaTareas(obtenerTareasFiltradas());
        });
    });

    // Cargar selectores y datos iniciales al abrir la vista
    await cargarSelectCategorias();
    await cargarYRenderizarTareas(inputBuscar ? inputBuscar.value.trim() : "");

    // 1. Guardar nueva tarea
    if (formNuevaTarea) {
        formNuevaTarea.addEventListener("submit", async (e) => {
            e.preventDefault();

            const datos = Object.fromEntries(new FormData(formNuevaTarea));
            const { ok, cuerpo } = await api('/tareas', 'POST', datos);

            if (ok) {
                if (modalAggTarea) {
                    modalAggTarea.style.display = 'none';
                }
                formNuevaTarea.reset();
                mostrarToast('¡Éxito!', cuerpo.message, 'success');
                await cargarYRenderizarTareas(inputBuscar ? inputBuscar.value.trim() : "");
                if (typeof cargarCategorias === "function") {
                    await cargarCategorias();
                }
            } else {
                mostrarToast('¡Error!', mensajeDeError(cuerpo), 'error');
            }
        });
    }

    // Abrir modal de editar tarea y precargar sus datos (incluida la categoría actual)
    document.addEventListener("click", async (e) => {
        const btnEditar = e.target.closest(".btn-editar-tarea");
        if (!btnEditar) return;

        const idTarea = btnEditar.dataset.id;
        const tarea = listaTareasGlobal.find(t => String(t.id) === String(idTarea));
        if (!tarea) return;

        const inputId = document.getElementById("id_tarea_editar");
        if (inputId) inputId.value = tarea.id;

        if (formEditarTarea) {
            const inputTitulo = formEditarTarea.querySelector('[name="titulo"]');
            const inputDesc = formEditarTarea.querySelector('[name="descripcion"]');
            const inputFecha = formEditarTarea.querySelector('[name="fecha_limite"]');
            const selectEstado = formEditarTarea.querySelector('[name="estado"]');
            const selectCat = formEditarTarea.querySelector('[name="categoria_id"]') || document.getElementById("select-categoria-editar");

            if (inputTitulo) inputTitulo.value = tarea.titulo || "";
            if (inputDesc) inputDesc.value = tarea.descripcion || "";
            if (inputFecha) inputFecha.value = tarea.fecha_limite || "";
            if (selectEstado) selectEstado.value = tarea.estado || "pendiente";

            if (selectCat) {
                if (selectCat.options.length <= 1) {
                    await cargarSelectCategorias();
                }
                selectCat.value = String(tarea.categoria_id || tarea.categoria?.id || "");
            }
        }

        if (modalEditarTarea) {
            modalEditarTarea.style.display = "flex";
        }
    });

    // 2. Guardar cambios de editar tarea
    if (formEditarTarea) {
        formEditarTarea.addEventListener("submit", async (e) => {
            e.preventDefault();

            const id = document.getElementById('id_tarea_editar').value;
            const datos = Object.fromEntries(new FormData(formEditarTarea));
            const { ok, cuerpo } = await api(`/tareas/${id}`, 'PUT', datos);

            if (ok) {
                if (modalEditarTarea) {
                    modalEditarTarea.style.display = 'none';
                }
                mostrarToast('¡Éxito!', cuerpo.message, 'success');
                await cargarYRenderizarTareas(inputBuscar ? inputBuscar.value.trim() : "");
                if (typeof cargarCategorias === "function") {
                    await cargarCategorias();
                }
            } else {
                mostrarToast('¡Error!', mensajeDeError(cuerpo), 'error');
            }
        });
    }

    // Eliminar tarea (botón "Eliminar" del modal de editar)
    const btnEliminarTarea = document.querySelector(".btn-eliminar-tarea");
    let confirmandoEliminar = false;
    let temporizadorEliminar = null;

    function restablecerBotonEliminar() {
        confirmandoEliminar = false;
        if (btnEliminarTarea) btnEliminarTarea.textContent = "Eliminar";
    }

    if (btnEliminarTarea) {
        btnEliminarTarea.addEventListener("click", async () => {
            const idTarea = document.getElementById("id_tarea_editar").value;
            if (!idTarea) return;

            // Primer clic: pedimos confirmación
            if (!confirmandoEliminar) {
                confirmandoEliminar = true;
                btnEliminarTarea.textContent = "¿Seguro? Clic otra vez";
                temporizadorEliminar = setTimeout(restablecerBotonEliminar, 3000);
                return;
            }

            // Segundo clic: ahora sí eliminamos
            clearTimeout(temporizadorEliminar);
            restablecerBotonEliminar();

            const { ok, cuerpo } = await api(`/tareas/${idTarea}`, 'DELETE');

            if (ok) {
                if (modalEditarTarea) {
                    modalEditarTarea.style.display = 'none';
                }
                mostrarToast('¡Éxito!', cuerpo.message, 'success');
                await cargarYRenderizarTareas(inputBuscar ? inputBuscar.value.trim() : "");

                // Refrescar los contadores de la tabla de categorías
                if (typeof cargarCategorias === "function") {
                    await cargarCategorias();
                }
            } else {
                mostrarToast('¡Error!', mensajeDeError(cuerpo), 'error');
            }
        });
    }
});

// Función para poblar los <select> de categorías (tanto en Crear como en Editar)
async function cargarSelectCategorias() {
    const { ok, cuerpo } = await api('/categorias');

    if (!ok) {
        mostrarToast('¡Error!', mensajeDeError(cuerpo), 'error');
        return;
    }

    const opcionesHtml = `<option value="">Selecciona una categoría</option>` +
        cuerpo.map(cat => `<option value="${cat.id}">${escapeHtml(cat.nombre)}</option>`).join("");

    // Poblar select de crear tarea
    const selectCategoria = document.getElementById("select-categoria");
    if (selectCategoria) selectCategoria.innerHTML = opcionesHtml;

    // Poblar select de editar tarea
    const selectCategoriaEditar = document.getElementById("select-categoria-editar");
    if (selectCategoriaEditar) {
        const valorActual = selectCategoriaEditar.value;
        selectCategoriaEditar.innerHTML = opcionesHtml;
        if (valorActual) selectCategoriaEditar.value = valorActual;
    }
}

// Aplica el filtro de estado activo sobre las tareas cargadas
function obtenerTareasFiltradas() {
    if (filtroEstadoActual === "todas") {
        return listaTareasGlobal;
    }
    return listaTareasGlobal.filter(tarea => tarea.estado === filtroEstadoActual);
}

// Obtener todas las tareas y distribuirlas en tarjetas y tabla
async function cargarYRenderizarTareas(texto = '') {
    const query = texto ? `?buscar=${encodeURIComponent(texto)}` : "";
    const { ok, cuerpo } = await api(`/tareas${query}`);

    if (!ok) {
        mostrarToast('¡Error!', mensajeDeError(cuerpo), 'error');
        return;
    }

    listaTareasGlobal = cuerpo; // antes: resultado.data
    renderizarTarjetasInicio(listaTareasGlobal);
    renderizarTablaTareas(obtenerTareasFiltradas());
}

// Pintar las tareas en las columnas de Inicio y activar contadores
function renderizarTarjetasInicio(tareas) {
    const contPendiente = document.getElementById("pendiente");
    const contProceso = document.querySelector(".card.proceso .cont-tarea");
    const contCompletada = document.querySelector(".card.completada .cont-tarea");

    if (!contPendiente || !contProceso || !contCompletada) return;

    contPendiente.innerHTML = "";
    contProceso.innerHTML = "";
    contCompletada.innerHTML = "";

    let countPendiente = 0;
    let countProceso = 0;
    let countCompletado = 0;

    tareas.forEach(tarea => {
        const tareaDiv = document.createElement("div");
        tareaDiv.className = "tarea";
        tareaDiv.draggable = true;
        tareaDiv.id = `tarea-${tarea.id}`;
        tareaDiv.dataset.id = tarea.id;

        let claseFechaCss = "pendiente";
        let archivoIcono = "icono_fecha_pendiente.svg";

        if (tarea.estado === "en_proceso") {
            claseFechaCss = "proceso";
            archivoIcono = "icono_fecha_proceso.svg";
        } else if (tarea.estado === "completado") {
            claseFechaCss = "completada";
            archivoIcono = "icono_fecha_completada.svg";
        }

        const nombreCategoria = tarea.categoria?.nombre || "Sin categoría";
        const colorCategoria = tarea.categoria?.color || "#6c757d";

        tareaDiv.innerHTML = `
            <div class="info-tarea">
                <p class="titulo-tarea">${escapeHtml(tarea.titulo)}</p>
                <p class="categoria-tarea" style="background-color: ${escapeHtml(colorCategoria)} !important;">
                    ${escapeHtml(nombreCategoria)}
                </p>
                <p class="fecha-tarea ${claseFechaCss}">
                    <img src="assets/iconos/iconos_dashboard/${archivoIcono}" alt="icono" style="width: 25px;"> 
                    ${tarea.fecha_limite || 'Sin fecha'}
                </p>
            </div>
            <div>
                <img src="assets/iconos/iconos_dashboard/icono_editar.svg" alt="editar" class="btn-editar-tarea" data-id="${tarea.id}" style="width: 25px; cursor: pointer;">
            </div>
        `;

        tareaDiv.addEventListener("dragstart", (e) => {
            e.dataTransfer.setData("text/plain", tarea.id);
        });

        if (tarea.estado === "pendiente") {
            contPendiente.appendChild(tareaDiv);
            countPendiente++;
        } else if (tarea.estado === "en_proceso") {
            contProceso.appendChild(tareaDiv);
            countProceso++;
        } else if (tarea.estado === "completado") {
            contCompletada.appendChild(tareaDiv);
            countCompletado++;
        }
    });

    actualizarContadorCard("pendiente", countPendiente);
    actualizarContadorCard("proceso", countProceso);
    actualizarContadorCard("completada", countCompletado);
}

// Pintar las tareas en la tabla del módulo "Mis tareas"
function renderizarTablaTareas(tareas) {
    const tbody = document.querySelector(".cont-tabla-tareas table tbody");
    if (!tbody) return;

    if (tareas.length === 0) {
        const mensajeVacio = filtroEstadoActual === "todas"
            ? "No hay tareas registradas."
            : "No hay tareas que coincidan con el filtro seleccionado.";
        tbody.innerHTML = `<tr><td colspan="5" style="text-align: center; color: var(--text-secondary);">${mensajeVacio}</td></tr>`;
        return;
    }

    tbody.innerHTML = "";

    tareas.forEach(tarea => {
        const tr = document.createElement("tr");
        const nombreCategoria = tarea.categoria?.nombre || "Sin categoría";
        const colorCategoria = tarea.categoria?.color || "#6c757d";

        tr.innerHTML = `
            <td>${escapeHtml(tarea.titulo)}</td>
            <td>
                <p class="tabla-categoria color" style="background-color: ${escapeHtml(colorCategoria)} !important;">
                    ${escapeHtml(nombreCategoria)}
                </p>
            </td>
            <td>
                <p class="estado color" style="text-transform: capitalize;">
                    ${tarea.estado.replace('_', ' ')}
                </p>
            </td>
            <td>${tarea.fecha_limite || '-'}</td>
            <td>
                <img src="assets/iconos/iconos_dashboard/icono_editar.svg" alt="icono" style="width: 35px; transform: rotate(90deg); cursor: pointer;" class="btn-editar-tarea" data-id="${tarea.id}">
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function actualizarContadorCard(claseCard, cantidad) {
    const contadorElem = document.querySelector(`.card.${claseCard} .cantidad p`);
    if (contadorElem) {
        contadorElem.textContent = cantidad;
    }
}

function escapeHtml(text) {
    if (!text) return "";
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}
