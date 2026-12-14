// Elementos del formulario de registro, selección de cliente y mensajes de estado.
const altaForm = document.getElementById('formNuevoRegistro');
const nombreInput = document.getElementById('nombre');
const clienteIdInput = document.getElementById('cliente_id');
const dniInput = document.getElementById('dni_ultimos_4');
const matchesPanel = document.getElementById('coincidenciasCliente');
const statusMessage = document.getElementById('estadoAltaCliente');
const selectionMessage = document.getElementById('seleccionCliente');
const registerButton = document.getElementById('btnRegistrarCliente');

// Muestra un mensaje en pantalla; lo oculta cuando el texto está vacío.
function setMessage(element, message) {
    element.textContent = message;
    element.hidden = message === '';
}

// Construye la grilla de coincidencias para elegir un cliente o registrar un homónimo.
function renderMatches(clients, nombre) {
    matchesPanel.replaceChildren();
    matchesPanel.hidden = false;

    const heading = document.createElement('h3');
    heading.textContent = 'Encontramos clientes con ese nombre';
    matchesPanel.append(heading);

    const explanation = document.createElement('p');
    explanation.textContent = 'Elegí si se trata de una persona existente o si es un cliente nuevo.';
    matchesPanel.append(explanation);

    clients.forEach(client => {
        const card = document.createElement('article');
        card.className = 'pendientes-cliente-coincidente';

        const description = document.createElement('p');
        const identifier = client.dni_ultimos_4
            ? `DNI terminado en ${client.dni_ultimos_4}`
            : 'Sin DNI registrado';
        const lastRecord = client.ultimo_registro
            ? `Último movimiento: ${client.ultimo_registro.fecha_registro} · ${formatAmount(client.ultimo_registro.monto)}`
            : 'Todavía no tiene movimientos';
        description.textContent = `${client.nombre} · ${identifier} · ${lastRecord}`;

        const chooseButton = document.createElement('button');
        chooseButton.type = 'button';
        chooseButton.className = 'pendientes-btn-editar';
        chooseButton.textContent = 'Es esta persona';
        chooseButton.addEventListener('click', () => {
            clienteIdInput.value = client.id;
            dniInput.value = '';
            dniInput.required = false;
            setMessage(selectionMessage, `El movimiento se asociará a ${client.nombre}${client.dni_ultimos_4 ? ` (DNI terminado en ${client.dni_ultimos_4})` : ''}.`);
            setMessage(statusMessage, '');
            altaForm.dataset.readyToSubmit = 'true';
        });

        card.append(description, chooseButton);
        matchesPanel.append(card);
    });

    // Verifica ya ay un cliente con el mismo nombre y permite registrar los ultimos 4 numeros del DNI para diferenciarlo.
    const createButton = document.createElement('button');
    createButton.type = 'button';
    createButton.className = 'pendientes-btn-nuevo-homonimo';
    createButton.textContent = 'Es un cliente nuevo con el mismo nombre';
    createButton.addEventListener('click', () => {
        clienteIdInput.value = '';
        dniInput.value = '';
        dniInput.required = true;
        setMessage(selectionMessage, 'Ingresá los últimos 4 dígitos del DNI para diferenciar a este cliente.');
        setMessage(statusMessage, '');
        altaForm.dataset.readyToSubmit = 'true';
        dniInput.focus();
    });
    matchesPanel.append(createButton);
    altaForm.dataset.checkedName = nombre;
}

// Formatea una cantidad como moneda argentina para mostrarla en la interfaz.
function formatAmount(amount) {
    return Number(amount).toLocaleString('es-AR', {
        style: 'currency',
        currency: 'ARS',
    });
}

if (altaForm) {
    let checkingName = false;

    // Al pulsar Registrar, busca coincidencias antes de enviar el formulario de alta.
    altaForm.addEventListener('submit', async event => {
        const nombre = nombreInput.value.trim();

        if (!nombre) {
            event.preventDefault();
            nombreInput.setCustomValidity('Ingresá el nombre del cliente.');
            nombreInput.reportValidity();
            nombreInput.setCustomValidity('');
            return;
        }

        nombreInput.value = nombre;

        if (altaForm.dataset.readyToSubmit === 'true') {
            delete altaForm.dataset.readyToSubmit;
            return;
        }

        if (checkingName) {
            event.preventDefault();
            return;
        }

        event.preventDefault();

        if (altaForm.dataset.checkedName === nombre) {
            setMessage(statusMessage, 'Elegí un cliente existente o indicá que es un cliente nuevo.');
            return;
        }

        checkingName = true;
        registerButton.disabled = true;
        setMessage(statusMessage, 'Buscando coincidencias...');
        matchesPanel.hidden = true;

        try {
            const url = new URL(altaForm.dataset.searchUrl, window.location.origin);
            url.searchParams.set('nombre', nombre);
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error('No se pudo consultar la lista de clientes.');
            }

            const data = await response.json();

            if (data.coincidencias.length > 0) {
                setMessage(statusMessage, 'Elegí si es un cliente existente o si querés registrar un homónimo.');
                renderMatches(data.coincidencias, nombre);
                return;
            }

            matchesPanel.replaceChildren();
            matchesPanel.hidden = true;
            clienteIdInput.value = '';
            dniInput.value = '';
            dniInput.required = false;
            setMessage(selectionMessage, '');
            setMessage(statusMessage, '');
            altaForm.dataset.readyToSubmit = 'true';
            registerButton.disabled = false;
            altaForm.requestSubmit(registerButton);
        } catch (error) {
            setMessage(statusMessage, error.message || 'Ocurrió un error al buscar el cliente.');
        } finally {
            checkingName = false;
            registerButton.disabled = false;
        }
    });

    // Cambiar el nombre invalida la selección previa y oculta la grilla de coincidencias.
    nombreInput.addEventListener('input', () => {
        delete altaForm.dataset.checkedName;
        delete altaForm.dataset.readyToSubmit;
        matchesPanel.hidden = true;
        clienteIdInput.value = '';
        dniInput.value = '';
        dniInput.required = false;
        setMessage(selectionMessage, '');
        setMessage(statusMessage, '');
    });
}

// Búsqueda de clientes y movimientos
const searchForm = document.getElementById('formBuscarClientes');
const searchInput = document.getElementById('busquedaCliente');
const searchResults = document.getElementById('resultadosBusqueda');

// Añade una celda de texto a una fila de la grilla de resultados de búsqueda.
function appendCell(row, value, className = '') {
    const cell = document.createElement('td');
    cell.textContent = value;
    if (className) {
        cell.className = className;
    }
    row.append(cell);
}

if (searchForm) {
    // El botón Buscar solicita clientes/movimientos y dibuja la grilla de resultados.
    searchForm.addEventListener('submit', async event => {
        event.preventDefault();
        const query = searchInput.value.trim();
        searchResults.replaceChildren();

        if (!query) {
            searchResults.textContent = 'Ingresá un nombre o los últimos 4 dígitos del DNI.';
            return;
        }

        searchResults.textContent = 'Buscando...';

        try {
            const url = new URL(searchForm.dataset.searchUrl, window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error('No se pudieron cargar los resultados.');
            }

            const { resultados } = await response.json();
            searchResults.replaceChildren();

            if (resultados.length === 0) {
                searchResults.textContent = 'No se encontraron clientes ni movimientos.';
                return;
            }

            const table = document.createElement('table');
            table.className = 'pendientes-tabla';
            const header = document.createElement('tr');
            ['Fecha del registro', 'Cliente', 'DNI (últimos 4)', 'Monto', 'Acciones'].forEach(label => {
                const cell = document.createElement('th');
                cell.scope = 'col';
                cell.textContent = label;
                header.append(cell);
            });
            const head = document.createElement('thead');
            head.append(header);
            const body = document.createElement('tbody');

            resultados.forEach(result => {
                const row = document.createElement('tr');
                appendCell(row, result.fecha_registro || '—');
                appendCell(row, result.nombre);
                appendCell(row, result.dni_ultimos_4 || '—');
                appendCell(row, formatAmount(result.monto), 'pendientes-monto');

                // Usa los datos y las URLs del resultado para crear las acciones de edición y eliminación.
                const actionsCell = document.createElement('td');
                actionsCell.dataset.label = 'Acciones';
                const actions = document.createElement('div');
                actions.className = 'pendientes-acciones';

                const chargeButton = document.createElement('button');
                chargeButton.type = 'button';
                chargeButton.className = 'pendientes-btn-cobrar btn-cobrar-pendiente';
                chargeButton.dataset.url = result.cobrar_url;
                chargeButton.dataset.nombre = result.nombre;
                chargeButton.dataset.monto = result.monto;
                chargeButton.textContent = '💰 Cobrar';

                const editButton = document.createElement('button');
                editButton.type = 'button';
                editButton.className = 'pendientes-btn-editar btn-editar-pendiente';
                editButton.dataset.url = result.edit_url;
                editButton.dataset.nombre = result.nombre;
                editButton.dataset.monto = result.monto;
                editButton.textContent = '✏️ Editar';

                const deleteForm = document.createElement('form');
                deleteForm.action = result.delete_url;
                deleteForm.method = 'POST';
                deleteForm.className = 'form-confirmar-eliminacion';
                deleteForm.dataset.mensajeConfirmacion = '¿Estás seguro de eliminar este pendiente?';

                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = document.querySelector('input[name="_token"]').value;

                const methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                methodInput.value = 'DELETE';

                const deleteButton = document.createElement('button');
                deleteButton.type = 'submit';
                deleteButton.className = 'pendientes-btn-eliminar';
                deleteButton.textContent = '🗑️ Eliminar';

                deleteForm.append(csrfInput, methodInput, deleteButton);
                actions.append(chargeButton, editButton, deleteForm);
                actionsCell.append(actions);
                row.append(actionsCell);
                body.append(row);
            });

            table.append(head, body);
            const wrapper = document.createElement('div');
            wrapper.className = 'pendientes-tabla-envoltura';
            wrapper.append(table);
            searchResults.append(wrapper);
        } catch (error) {
            searchResults.textContent = error.message || 'Ocurrió un error al buscar.';
        }
    });
}

// Botones de edicion de pendientes.
const modalPendiente = document.getElementById('modalEditarPendiente');
const formularioEditar = document.getElementById('formEditarPendiente');

// Los botones Editar de cada movimiento abren el modal y cargan sus datos.
document.querySelectorAll('.btn-editar-pendiente').forEach(button => {
    button.addEventListener('click', function () {
        abrirModalEdicionPendiente(this);
    });
});

// Toma del botón la URL y los valores del movimiento, los carga en el formulario y abre el modal.
function abrirModalEdicionPendiente(button) {
    formularioEditar.action = button.dataset.url;
    document.getElementById('editar_nombre').value = button.dataset.nombre;
    document.getElementById('editar_monto').value = button.dataset.monto;
    modalPendiente.hidden = false;
    document.getElementById('editar_monto').focus();
}

// Delega los clics de los resultados dinámicos y abre el modal con los datos del botón seleccionado.
searchResults?.addEventListener('click', event => {
    const button = event.target.closest('.btn-editar-pendiente');
    if (button) {
        abrirModalEdicionPendiente(button);
    }
});

// Oculta el modal de edición del movimiento.
function cerrarModalPendiente() {
    modalPendiente.hidden = true;
}

document.getElementById('btnCancelarEdicion').addEventListener('click', cerrarModalPendiente);

modalPendiente.addEventListener('click', event => {
    if (event.target === modalPendiente) {
        cerrarModalPendiente();
    }
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !modalPendiente.hidden) {
        cerrarModalPendiente();
    }
});

const modalCobrarPendiente = document.getElementById('modalCobrarPendiente');
const formularioCobrarPendiente = document.getElementById('formCobrarPendiente');
const montoCobroPendiente = document.getElementById('montoCobroPendiente');

// Abre el modal para un movimiento, incluso si el botón fue creado por una búsqueda.
function abrirModalCobroPendiente(button) {
    formularioCobrarPendiente.action = button.dataset.url;
    montoCobroPendiente.max = button.dataset.monto;
    montoCobroPendiente.value = button.dataset.monto;
    document.getElementById('clienteCobroPendiente').textContent =
        `Cliente: ${button.dataset.nombre} · Saldo: ${formatAmount(button.dataset.monto)}`;
    modalCobrarPendiente.hidden = false;
    montoCobroPendiente.focus();
}

document.querySelectorAll('.btn-cobrar-pendiente').forEach(button => {
    button.addEventListener('click', () => abrirModalCobroPendiente(button));
});

searchResults?.addEventListener('click', event => {
    const button = event.target.closest('.btn-cobrar-pendiente');
    if (button) {
        abrirModalCobroPendiente(button);
    }
});

// Oculta el modal para registrar el pago total o parcial de una cuenta.
function cerrarModalCobroPendiente() {
    modalCobrarPendiente.hidden = true;
}

document.getElementById('btnCancelarCobroPendiente').addEventListener('click', cerrarModalCobroPendiente);

modalCobrarPendiente.addEventListener('click', event => {
    if (event.target === modalCobrarPendiente) {
        cerrarModalCobroPendiente();
    }
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !modalCobrarPendiente.hidden) {
        cerrarModalCobroPendiente();
    }
});
