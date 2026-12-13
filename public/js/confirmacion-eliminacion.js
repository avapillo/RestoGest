const modalConfirmacionEliminacion = document.getElementById('modalConfirmacionEliminacion');
const mensajeConfirmacionEliminacion = document.getElementById('mensajeConfirmacionEliminacion');
const botonCancelarConfirmacionEliminacion = document.getElementById('btnCancelarConfirmacionEliminacion');
const botonAceptarConfirmacionEliminacion = document.getElementById('btnAceptarConfirmacionEliminacion');
let formularioEnConfirmacion = null;
let focoPrevioConfirmacion = null;

// Intercepta la eliminación, conserva el formulario y muestra el mensaje específico del registro.
document.addEventListener('submit', event => {
    const formulario = event.target.closest('form.form-confirmar-eliminacion');
    if (!formulario) {
        return;
    }

    if (formulario.dataset.confirmado === 'true') {
        delete formulario.dataset.confirmado;
        return;
    }

    event.preventDefault();
    formularioEnConfirmacion = formulario;
    focoPrevioConfirmacion = document.activeElement;
    mensajeConfirmacionEliminacion.textContent =
        formulario.dataset.mensajeConfirmacion || '¿Seguro que deseas eliminar este registro?';
    modalConfirmacionEliminacion.hidden = false;
    botonCancelarConfirmacionEliminacion.focus();
});

// Cierra el diálogo y restaura el foco sin enviar el formulario.
function cancelarConfirmacionEliminacion() {
    modalConfirmacionEliminacion.hidden = true;
    formularioEnConfirmacion = null;
    focoPrevioConfirmacion?.focus();
    focoPrevioConfirmacion = null;
}

botonCancelarConfirmacionEliminacion.addEventListener('click', cancelarConfirmacionEliminacion);

botonAceptarConfirmacionEliminacion.addEventListener('click', () => {
    if (!formularioEnConfirmacion) {
        return;
    }

    const formulario = formularioEnConfirmacion;
    cancelarConfirmacionEliminacion();
    formulario.dataset.confirmado = 'true';
    formulario.requestSubmit();
});

modalConfirmacionEliminacion.addEventListener('click', event => {
    if (event.target === modalConfirmacionEliminacion) {
        cancelarConfirmacionEliminacion();
    }
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !modalConfirmacionEliminacion.hidden) {
        cancelarConfirmacionEliminacion();
    }
});
