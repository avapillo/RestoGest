// ============================================================
// CONFIGURACIÓN
// ============================================================

const DIRECCION_API = '/api/historial-caja';
const API_ESTADO = '/api/caja/estado';
const API_ABRIR = '/api/caja/abrir';
const API_PAGO = '/api/caja/pago';
const API_CERRAR = '/api/caja/cerrar';

let cajaAbierta = false;
let acumuladoPagos = 0;
let acumuladoCobrosPendientes = 0;
let mensajeCaja = 'Cargando estado de caja...';
let gastosPendientesCierre = [];
let montoInicialSeleccionado = 0;
let temporizadorMensajeCaja;
let resolverConfirmacionCierreCaja = null;
let focoPrevioConfirmacionCierreCaja = null;


// ============================================================
// INICIALIZACIÓN
// ============================================================

document.addEventListener('DOMContentLoaded', () => {

    cargarEstadoCaja();

    solicitarDatosServidor();

    inicializarControlesCaja();

    inicializarMontoInicial();

    inicializarRegistroGastos();

});


// ============================================================
// ELEMENTOS
// ============================================================

// Recupera los controles principales del panel de caja.
function obtenerElementosCaja() {

    return {
        btnAbrir: document.getElementById('btn-abrir-caja'),
        btnCerrar: document.getElementById('btn-cerrar-caja'),
        visorTotal: document.getElementById('total-pagos'),
        estado: document.getElementById('estado-api')
    };

}

// Muestra los avisos de caja con el estilo común de éxito/error y los oculta después de unos segundos.
function mostrarMensajeCaja(mensaje, tipo = 'error') {
    const elemento = document.getElementById('mensaje-interfaz-caja');

    if (!elemento) {
        console.error('No se encontró el contenedor de mensajes de caja.');
        return;
    }

    window.clearTimeout(temporizadorMensajeCaja);
    elemento.textContent = mensaje;
    elemento.className = `mensaje-caja-ui ${tipo === 'exito' ? 'mensaje-exito' : 'mensaje-error'}`;
    elemento.setAttribute('role', tipo === 'exito' ? 'status' : 'alert');
    elemento.hidden = false;
    temporizadorMensajeCaja = window.setTimeout(() => {
        elemento.hidden = true;
    }, 6000);
}


// ============================================================
// CARGAR ESTADO REAL DE LA CAJA
// ============================================================

// Consulta la API y actualiza el estado de caja y los montos visibles.
function cargarEstadoCaja() {

    fetch(API_ESTADO)

        .then(respuesta => {

            if (!respuesta.ok) {
                throw new Error('No se pudo obtener el estado de la caja');
            }

            return respuesta.json();

        })

        .then(datos => {

            cajaAbierta = datos.abierta;
            acumuladoPagos = parseFloat(datos.monto_actual || 0);
            acumuladoCobrosPendientes = parseFloat(datos.cobros_pendientes_hoy || 0);
            const campoMontoInicial = document.getElementById('monto-inicial');
            if (campoMontoInicial) {
                campoMontoInicial.value = Number(datos.monto_inicial || 0).toFixed(2);
                montoInicialSeleccionado = Number(datos.monto_inicial || 0);
                campoMontoInicial.disabled = cajaAbierta;
            }
            mensajeCaja = datos.mensaje || (cajaAbierta ? 'Caja abierta.' : 'La caja está cerrada.');

            actualizarInterfazCaja();

        })

        .catch(error => {

            console.error('Error al obtener estado de caja:', error);
            mensajeCaja = 'No se pudo consultar el estado de la caja.';
            actualizarInterfazCaja();
            document.getElementById('estado-api')?.classList.add('estado-error');

        });

}

// Conecta el botón de configuración con el modal del monto inicial de caja.
function inicializarMontoInicial() {
    const modal = document.getElementById('modal-monto-inicial');
    const formulario = document.getElementById('formulario-monto-inicial');
    const campo = document.getElementById('monto-inicial');
    const botonAbrir = document.getElementById('btn-configurar-monto');
    const botonCerrar = document.getElementById('btn-cerrar-monto-inicial');
    const botonCancelar = document.getElementById('btn-cancelar-monto-inicial');

    if (!modal || !formulario || !campo || !botonAbrir) {
        return;
    }

    // Cierra el modal y restaura el valor seleccionado antes de abrirlo.
    const cerrarModal = () => {
        campo.value = montoInicialSeleccionado.toFixed(2);
        modal.hidden = true;
        botonAbrir.focus();
    };

    // #btn-configurar-monto abre la grilla de configuración del monto inicial.
    botonAbrir.addEventListener('click', () => {
        campo.value = montoInicialSeleccionado.toFixed(2);
        modal.hidden = false;
        campo.focus();
    });

    botonCerrar?.addEventListener('click', cerrarModal);
    botonCancelar?.addEventListener('click', cerrarModal);

    modal.addEventListener('click', evento => {
        if (evento.target === modal) {
            cerrarModal();
        }
    });

    modal.addEventListener('keydown', evento => {
        if (evento.key === 'Escape') {
            cerrarModal();
        }
    });

    // Valida el monto y lo actualiza en el resumen sin enviarlo directamente.
    formulario.addEventListener('submit', evento => {
        evento.preventDefault();
        const monto = Number(campo.value);

        if (!Number.isFinite(monto) || monto < 0 || monto > 9999999999.99) {
            campo.reportValidity();
            return;
        }

        montoInicialSeleccionado = monto;
        actualizarResumenMontoInicial();
        modal.hidden = true;
        botonAbrir.focus();
    });
}


// ============================================================
// BOTONES
// ============================================================

// Vincula los botones de abrir/cerrar caja y el cierre del aviso.
function inicializarControlesCaja() {

    const { btnAbrir, btnCerrar } = obtenerElementosCaja();
    const modalConfirmacion = document.getElementById('modal-confirmar-cierre');
    const btnCancelarCierre = document.getElementById('btn-cancelar-cierre');
    const btnConfirmarCierre = document.getElementById('btn-confirmar-cierre');

    if (!btnAbrir || !btnCerrar || !modalConfirmacion || !btnCancelarCierre || !btnConfirmarCierre) {

        console.error('No se encontraron los controles o la confirmación de cierre de caja.');

        return;

    }


    // #btn-abrir-caja ejecuta la apertura de caja.
    btnAbrir.addEventListener('click', abrirCaja);


    // #btn-cerrar-caja ejecuta el cierre de caja.
    btnCerrar.addEventListener('click', cerrarCaja);

    btnCancelarCierre.addEventListener('click', () => completarConfirmacionCierreCaja(false));
    btnConfirmarCierre.addEventListener('click', () => completarConfirmacionCierreCaja(true));

    modalConfirmacion.addEventListener('click', evento => {
        if (evento.target === modalConfirmacion) {
            completarConfirmacionCierreCaja(false);
        }
    });

    document.addEventListener('keydown', evento => {
        if (evento.key === 'Escape' && !modalConfirmacion.hidden) {
            completarConfirmacionCierreCaja(false);
        }
    });

}

// Abre el diálogo con el monto a cerrar y espera la decisión antes de continuar.
function solicitarConfirmacionCierreCaja(mensaje) {
    const modal = document.getElementById('modal-confirmar-cierre');
    const texto = document.getElementById('texto-confirmar-cierre');
    const btnCancelar = document.getElementById('btn-cancelar-cierre');

    if (!modal || !texto || !btnCancelar || resolverConfirmacionCierreCaja) {
        console.error('No se pudo abrir la confirmación de cierre de caja.');
        mostrarMensajeCaja('No se pudo mostrar la confirmación para cerrar la caja.');
        return Promise.resolve(false);
    }

    texto.textContent = mensaje;
    focoPrevioConfirmacionCierreCaja = document.activeElement;
    modal.hidden = false;
    btnCancelar.focus();

    return new Promise(resolve => {
        resolverConfirmacionCierreCaja = resolve;
    });
}

// Cierra el diálogo, devuelve el foco y entrega al flujo de cierre la decisión del usuario.
function completarConfirmacionCierreCaja(confirmado) {
    if (!resolverConfirmacionCierreCaja) {
        return;
    }

    const resolver = resolverConfirmacionCierreCaja;
    resolverConfirmacionCierreCaja = null;
    document.getElementById('modal-confirmar-cierre').hidden = true;
    focoPrevioConfirmacionCierreCaja?.focus();
    focoPrevioConfirmacionCierreCaja = null;
    resolver(confirmado);
}


// ============================================================
// ABRIR CAJA
// ============================================================

// Envía el monto inicial a la API y refleja la caja recién abierta.
function abrirCaja() {

    if (cajaAbierta) {
        return;
    }

    const montoInicial = Number(document.getElementById('monto-inicial')?.value);
    if (!Number.isFinite(montoInicial) || montoInicial < 0) {
        mostrarMensajeCaja('Ingrese un monto inicial válido.');
        return;
    }

    fetch(API_ABRIR, {

        method: 'POST',

        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': obtenerTokenCSRF()
        },
        body: JSON.stringify({
            monto_inicial: montoInicial
        })

    })

    .then(respuesta => {

        if (!respuesta.ok) {
            throw new Error('No se pudo abrir la caja');
        }

        return respuesta.json();

    })

    .then(datos => {

        cajaAbierta = datos.abierta;
        acumuladoPagos = parseFloat(datos.monto_actual || 0);
        acumuladoCobrosPendientes = 0;
        const campoMontoInicial = document.getElementById('monto-inicial');
        if (campoMontoInicial) {
            campoMontoInicial.value = Number(datos.monto_inicial || 0).toFixed(2);
            montoInicialSeleccionado = Number(datos.monto_inicial || 0);
            campoMontoInicial.disabled = cajaAbierta;
        }
        mensajeCaja = datos.mensaje || 'Caja abierta.';

        actualizarInterfazCaja();

        mostrarMensajeCaja(datos.mensaje || 'Caja abierta correctamente.', 'exito');

    })

    .catch(error => {

        console.error(error);

        mostrarMensajeCaja(error.message || 'No se pudo abrir la caja.');

    });

}


// ============================================================
// CERRAR CAJA
// ============================================================

// Solicita confirmación visual y, si se acepta, envía los gastos y cierra la caja en el servidor.
async function cerrarCaja() {
    const monto = (acumuladoPagos + acumuladoCobrosPendientes).toFixed(2);

    const confirmado = await solicitarConfirmacionCierreCaja(
        `¿Desea cerrar la caja con un total de $${formatearMonto(monto)}?`
    );

    if (!confirmado) {
        return;
    }


    fetch(API_CERRAR, {

        method: 'POST',

// Envia los gastos pendientes registrados
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': obtenerTokenCSRF()
        },
        body: JSON.stringify({
            gastos: gastosPendientesCierre.map(gasto => ({
                producto: gasto.product.trim(),
                monto: Number(gasto.amount)
            }))
        })

    })

    .then(async respuesta => {
        const contenido = await respuesta.text();
        let datos;

        try {
            datos = contenido ? JSON.parse(contenido) : {};
        } catch {
            throw new Error(`El servidor devolvió una respuesta inválida al cerrar la caja (HTTP ${respuesta.status}).`);
        }

        if (!respuesta.ok) {
            const erroresValidacion = Object.values(datos.errors || {}).flat();
            throw new Error(
                datos.mensaje
                || datos.message
                || erroresValidacion.join(' ')
                || `No se pudo cerrar la caja (HTTP ${respuesta.status}).`
            );
        }

        return datos;

    })

    .then(datos => {

        cajaAbierta = false;
        acumuladoPagos = 0;
        acumuladoCobrosPendientes = 0;
        const campoMontoInicial = document.getElementById('monto-inicial');
        if (campoMontoInicial) {
            campoMontoInicial.value = '0.00';
            montoInicialSeleccionado = 0;
            campoMontoInicial.disabled = false;
        }
        mensajeCaja = 'La caja está cerrada.';
        window.dispatchEvent(new Event('caja:gastos-guardados'));

        actualizarInterfazCaja();

        solicitarDatosServidor();

        mostrarMensajeCaja(datos.mensaje || 'Caja cerrada exitosamente.', 'exito');

    })

    .catch(error => {

        console.error(error);

        mostrarMensajeCaja(error.message || 'No se pudo cerrar la caja.');

    });

}


// ============================================================
// REGISTRAR PAGO
// ============================================================

// Registra un pago adicional en la caja abierta; queda expuesta para llamadas desde otras vistas.
window.registrarNuevoPago = function(monto) {

    if (!cajaAbierta) {

        mostrarMensajeCaja('Debe abrir la caja primero para poder registrar un pago.');

        return;

    }


    const montoNumerico = parseFloat(monto);


    if (isNaN(montoNumerico) || montoNumerico <= 0) {

        console.error('Monto inválido:', monto);

        return;

    }


    fetch(API_PAGO, {

        method: 'POST',

        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': obtenerTokenCSRF()
        },

        body: JSON.stringify({
            monto: montoNumerico
        })

    })

    .then(respuesta => {

        if (!respuesta.ok) {
            throw new Error('No se pudo registrar el pago');
        }

        return respuesta.json();

    })

    .then(datos => {

        acumuladoPagos = parseFloat(datos.monto_actual || 0);

        actualizarInterfazCaja();

    })

    .catch(error => {

        console.error('Error al registrar pago:', error);
        mostrarMensajeCaja(error.message || 'No se pudo registrar el pago.');

    });

};


// ============================================================
// ACTUALIZAR INTERFAZ
// ============================================================

// Sincroniza los montos, controles y mensajes visibles con el estado actual.
function actualizarInterfazCaja() {

    const {
        visorTotal,
        estado
    } = obtenerElementosCaja();
    const campoMontoInicial = document.getElementById('monto-inicial');

    if (campoMontoInicial) {
        campoMontoInicial.disabled = cajaAbierta;
    }
    const botonConfigurarMonto = document.getElementById('btn-configurar-monto');
    if (botonConfigurarMonto) {
        botonConfigurarMonto.disabled = cajaAbierta;
    }
    actualizarResumenMontoInicial();

    if (visorTotal) {

        visorTotal.textContent = formatearMonto(acumuladoPagos);

    }

    const visorCobrosPendientes = document.getElementById('total-cobros-pendientes');
    if (visorCobrosPendientes) {
        visorCobrosPendientes.textContent = formatearMonto(acumuladoCobrosPendientes);
    }

    if (estado) {
        estado.textContent = mensajeCaja;
        estado.hidden = false;
        estado.classList.remove('estado-error');
    }

}

// Muestra el monto inicial seleccionado en el resumen del panel.
function actualizarResumenMontoInicial() {
    const resumen = document.getElementById('monto-inicial-resumen');

    if (resumen) {
        resumen.textContent = formatearMonto(montoInicialSeleccionado);
    }
}


// ============================================================
// FORMATO DEL MONTO
// ============================================================

// Convierte un importe a texto con separadores y dos decimales argentinos.
function formatearMonto(monto) {

    return parseFloat(monto || 0).toLocaleString('es-AR', {

        minimumFractionDigits: 2,

        maximumFractionDigits: 2

    });

}


// ============================================================
// TOKEN CSRF
// ============================================================

// Recupera el token CSRF del meta tag para las solicitudes POST.
function obtenerTokenCSRF() {

    const meta = document.querySelector('meta[name="csrf-token"]');

    return meta ? meta.getAttribute('content') : '';

}


// ============================================================
// REGISTRO DE GASTOS
// ============================================================

// Inicializa el modal, la grilla de gastos y su almacenamiento local.
function inicializarRegistroGastos() {

    const botonAbrir = document.getElementById('btn-abrir-gastos');
    const modal = document.getElementById('modal-gastos');
    const formulario = document.getElementById('formulario-gastos');
    const filas = document.getElementById('filas-formulario-gastos');
    const plantilla = document.getElementById('plantilla-fila-gasto');
    const botonAgregar = document.getElementById('btn-agregar-fila-gasto');
    const botonCerrar = document.getElementById('btn-cerrar-gastos');
    const botonCancelar = document.getElementById('btn-cancelar-gastos');
    const total = document.getElementById('total-gastos');
    const lista = document.getElementById('lista-gastos');
    const estado = document.getElementById('estado-registro-gastos');
    const claveAlmacenamiento = 'restogest.gastos';
    const formatoMoneda = new Intl.NumberFormat('es-AR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    if (!botonAbrir || !modal || !formulario || !filas || !plantilla || !total || !lista || !estado) {
        return;
    }

    let gastos = cargarGastos();
    gastosPendientesCierre = gastos;

    // Lee y valida los gastos guardados en localStorage.
    function cargarGastos() {
        try {
            const guardados = JSON.parse(localStorage.getItem(claveAlmacenamiento) || '[]');
            return Array.isArray(guardados)
                ? guardados.filter(gasto => (
                    gasto
                    && typeof gasto.product === 'string'
                    && Number.isFinite(Number(gasto.amount))
                    && Number(gasto.amount) > 0
                ))
                : [];
        } catch {
            return [];
        }
    }

    // Persiste los gastos y actualiza la lista enviada al cierre de caja.
    function guardarGastos() {
        try {
            localStorage.setItem(claveAlmacenamiento, JSON.stringify(gastos));
            gastosPendientesCierre = gastos;
            return true;
        } catch {
            estado.textContent = 'No se pudieron guardar los gastos en este navegador.';
            estado.classList.add('error');
            return false;
        }
    }

    // Evita que se quite la última fila vacía del formulario de gastos.
    function actualizarFilas() {
        const filasActuales = [...filas.querySelectorAll('.fila-form-gasto')];
        filasActuales.forEach(fila => {
            fila.querySelector('.btn-quitar-fila-gasto').disabled = filasActuales.length === 1;
        });
    }

    // Dibuja la grilla de gastos y su total en el modal.
    function renderizarGastos() {
        const suma = gastos.reduce((acumulado, gasto) => acumulado + Number(gasto.amount), 0);
        total.textContent = formatoMoneda.format(suma);
        lista.replaceChildren();

        if (!gastos.length) {
            const vacio = document.createElement('li');
            vacio.className = 'lista-gastos-vacia';
            vacio.textContent = 'Todavía no hay gastos registrados.';
            lista.append(vacio);
            return;
        }

        gastos.forEach(gasto => {
            const elemento = document.createElement('li');
            const detalle = document.createElement('div');
            const nombre = document.createElement('strong');
            const fecha = document.createElement('span');
            const monto = document.createElement('strong');
            const botonQuitar = document.createElement('button');

            nombre.textContent = gasto.product;
            fecha.textContent = gasto.date || '';
            monto.textContent = `$ ${formatoMoneda.format(Number(gasto.amount))}`;
            botonQuitar.type = 'button';
            botonQuitar.className = 'btn-eliminar-gasto';
            botonQuitar.dataset.id = gasto.id;
            botonQuitar.setAttribute('aria-label', `Eliminar gasto de ${gasto.product}`);
            botonQuitar.title = 'Eliminar gasto';
            botonQuitar.textContent = '\u00d7';

            detalle.append(nombre, fecha);
            elemento.append(detalle, monto, botonQuitar);
            lista.append(elemento);
        });
    }

    // Muestra la grilla/formulario de gastos y enfoca su primer campo.
    function abrirModal() {
        modal.hidden = false;
        filas.querySelector('input[name="producto[]"]')?.focus();
    }

    // Oculta el modal de gastos y devuelve el foco al botón que lo abrió.
    function cerrarModal() {
        modal.hidden = true;
        botonAbrir.focus();
    }

    // #btn-abrir-gastos abre la grilla para registrar gastos.
    botonAbrir.addEventListener('click', abrirModal);
    botonCerrar?.addEventListener('click', cerrarModal);
    botonCancelar?.addEventListener('click', cerrarModal);

    modal.addEventListener('click', evento => {
        if (evento.target === modal) cerrarModal();
    });

    document.addEventListener('keydown', evento => {
        if (evento.key === 'Escape' && !modal.hidden) cerrarModal();
    });

    // #btn-agregar-fila-gasto crea otra fila de captura en la grilla.
    botonAgregar?.addEventListener('click', () => {
        filas.append(plantilla.content.cloneNode(true));
        actualizarFilas();
        filas.querySelector('.fila-form-gasto:last-child input[name="producto[]"]')?.focus();
    });

    // .btn-quitar-fila-gasto quita una fila de captura si queda otra disponible.
    filas.addEventListener('click', evento => {
        const botonQuitar = evento.target.closest('.btn-quitar-fila-gasto');
        if (!botonQuitar || filas.querySelectorAll('.fila-form-gasto').length === 1) return;

        botonQuitar.closest('.fila-form-gasto').remove();
        actualizarFilas();
    });

    // .btn-eliminar-gasto quita de la grilla un gasto ya guardado localmente.
    lista.addEventListener('click', evento => {
        const botonQuitar = evento.target.closest('.btn-eliminar-gasto');
        if (!botonQuitar) return;

        const nuevosGastos = gastos.filter(gasto => String(gasto.id) !== botonQuitar.dataset.id);
        const gastosAnteriores = gastos;
        gastos = nuevosGastos;
        if (!guardarGastos()) {
            gastos = gastosAnteriores;
            return;
        }

        estado.textContent = '';
        estado.classList.remove('error');
        renderizarGastos();
    });

    window.addEventListener('caja:gastos-guardados', () => {
        gastos = [];
        guardarGastos();
        renderizarGastos();
    });

    // Valida las filas, las guarda y actualiza la grilla del modal.
    formulario.addEventListener('submit', evento => {
        evento.preventDefault();
        const nombreValido = /^\p{L}[\p{L}\p{M}]*(?: \p{L}[\p{L}\p{M}]*)*$/u;
        const nuevasFilas = [...filas.querySelectorAll('.fila-form-gasto')];
        const registros = nuevasFilas.map(fila => ({
            product: fila.querySelector('input[name="producto[]"]').value.trim(),
            amount: Number(fila.querySelector('input[name="monto[]"]').value)
        }));

        if (registros.some(gasto => !gasto.product)) {
            estado.textContent = 'Completa el nombre del gasto en cada fila.';
            estado.classList.add('error');
            return;
        }

        if (registros.some(gasto => !nombreValido.test(gasto.product))) {
            estado.textContent = 'El nombre del gasto solo puede contener letras y espacios.';
            estado.classList.add('error');
            return;
        }

        if (registros.some(gasto => !Number.isFinite(gasto.amount) || gasto.amount <= 0)) {
            estado.textContent = 'Completa el nombre y un monto mayor que cero en cada fila.';
            estado.classList.add('error');
            return;
        }

        const fecha = new Intl.DateTimeFormat('es-AR').format(new Date());
        const nuevosGastos = registros.map((gasto, indice) => ({
            id: `${Date.now()}-${indice}-${Math.random().toString(36).slice(2)}`,
            ...gasto,
            date: fecha
        }));
        const gastosAnteriores = gastos;
        gastos = [...nuevosGastos, ...gastos];

        if (!guardarGastos()) {
            gastos = gastosAnteriores;
            return;
        }

        renderizarGastos();
        estado.textContent = '';
        estado.classList.remove('error');
        formulario.reset();
        filas.querySelectorAll('.fila-form-gasto:not(:first-child)').forEach(fila => fila.remove());
        actualizarFilas();
        cerrarModal();
    });

    actualizarFilas();
    renderizarGastos();

}


// ============================================================
// CARGAR HISTORIAL
// ============================================================

// Solicita al servidor el historial de cierres de caja.
function solicitarDatosServidor() {

    const etiquetaEstado =
        document.getElementById('estado-api');


    fetch(DIRECCION_API)

        .then(respuesta => {

            if (!respuesta.ok) {

                throw new Error(
                    `Error en el servidor. Código: ${respuesta.status}`
                );

            }

            return respuesta.json();

        })

        .then(listaDeRegistros => {

            construirFilasTabla(listaDeRegistros);

        })

        .catch(error => {

            console.error('Detalles del error:', error);


            if (etiquetaEstado) {

                etiquetaEstado.hidden = false;
                etiquetaEstado.textContent =
                    'Error al conectar con el servidor';
                etiquetaEstado.classList.add('estado-error');

            }

        });

}


// ============================================================
// CONSTRUIR TABLA
// ============================================================

// Convierte cada cierre recibido en una fila de la grilla del historial de caja.
function construirFilasTabla(registrosCaja) {

    const cuerpoTabla =
        document.querySelector('#tabla-datos tbody');


    if (!cuerpoTabla) {
        return;
    }


    cuerpoTabla.innerHTML = '';


    registrosCaja.forEach(registro => {

        const nuevaFila =
            document.createElement('tr');


        const fechaObjeto =
            registro.momento_cierre
                ? new Date(registro.momento_cierre)
                : new Date();


        const fechaFormateada =
            fechaObjeto.toLocaleDateString('es-AR', {

                day: '2-digit',

                month: '2-digit',

                year: 'numeric'

            });


        const horaFormateada =
            fechaObjeto.toLocaleTimeString('es-AR', {

                hour: '2-digit',

                minute: '2-digit'

            });


        const montoCierreFormateado =
            `$${formatearMonto(registro.monto_cierre ?? registro.monto_total)}`;
        const montoDiaFormateado =
            `$${formatearMonto(registro.monto_total)}`;

        const datosFila = [
            fechaFormateada,
            horaFormateada,
            montoCierreFormateado,
            montoDiaFormateado,
            registro.usuario?.nombre || 'No disponible'
        ];

        datosFila.forEach((valor, indice) => {
            const celda = document.createElement('td');
            celda.textContent = valor;

            if (indice === 0 || indice === 2 || indice === 3) {
                const destacado = document.createElement('strong');
                destacado.textContent = valor;
                celda.replaceChildren(destacado);
            }

            nuevaFila.appendChild(celda);
        });


        cuerpoTabla.appendChild(nuevaFila);

    });

}
