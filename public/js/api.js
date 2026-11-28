const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;

//envia una peticion al servidor y devuelve (ok, estado, cuerpo)
async function api(url, metodo = 'GET', datos = null) {

    //se arma el paquete, el tipo de contenido mas la llave de seguridad
    const opciones = {
        method: metodo,
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN
        }
    };

    //si hay datos los covierte en JSON y los guarda en el paquete
    if (datos !== null) {
        opciones.headers['Content-Type'] = 'application/json';
        opciones.body = JSON.stringify(datos);
    };

    const respuesta = await fetch(url, opciones); //envia el pedido y espera la respuesta

    //si la sesión espiró volvemos al login
    if (respuesta.status === 401) {
        window.location.href = '/login';
    }

    const cuerpo = await respuesta.json().catch(() => ({})); //convierte la respuesta en JSON, si no puede devuelve un objeto vacio
    return { ok: respuesta.ok, estado: respuesta.status, cuerpo }; //devuelve un objeto con el estado de la respuesta y el cuerpo
}

function mensajeDeError(cuerpo) {
    // Saca un mensaje legible de una respuesta de error
    if (cuerpo && cuerpo.errors) {
        return Object.values(cuerpo.errors)[0][0]; //primer error de validacion
    }
    return (cuerpo && cuerpo.message) || 'Ocurrió un problema. Intenta de nuevo.';
}

