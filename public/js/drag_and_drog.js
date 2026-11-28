document.addEventListener("DOMContentLoaded", () => {
    const columnas = document.querySelectorAll(".cont-tarea");

    columnas.forEach(columna => {
        columna.addEventListener("dragover", (e) => {
            e.preventDefault(); // Necesario para permitir el drop
        });

        columna.addEventListener("drop", async (e) => {
            e.preventDefault();
            const idTarea = e.dataTransfer.getData("text/plain");
            const elementoTarea = document.getElementById(`tarea-${idTarea}`);

            if (elementoTarea && columna) {
                // Mover visualmente el elemento a la columna destino
                columna.appendChild(elementoTarea);

                // Obtener el nuevo estado desde el atributo data-estado de la tarjeta contenedora padre
                const cardPadre = columna.closest(".card");
                let nuevoEstado = cardPadre ? cardPadre.dataset.estado : null;

                // Normalizar por si data-estado viene como "proceso" o "completada"
                if (nuevoEstado === "proceso") nuevoEstado = "en_proceso";
                if (nuevoEstado === "completada") nuevoEstado = "completado";

                if (nuevoEstado && idTarea) {
                    try {
                        const { ok, cuerpo } = await api(`/tareas/${idTarea}/estado`, "PATCH", {
                            estado: nuevoEstado
                        });

                        if (ok) {
                            // Refrescar para sincronizar contadores y la tabla de Mis Tareas
                            if (typeof cargarYRenderizarTareas === "function") {
                                await cargarYRenderizarTareas();
                            }
                        } else {
                            mostrarToast("Error", mensajeDeError(cuerpo), "error");
                            if (typeof cargarYRenderizarTareas === "function") {
                                await cargarYRenderizarTareas();
                            }
                        }
                    } catch (error) {
                        console.error("Error en Drag & Drop fetch:", error);
                    }
                }
            }
        });
    });
});