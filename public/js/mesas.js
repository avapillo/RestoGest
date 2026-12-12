document.addEventListener('DOMContentLoaded', () => {
    // Cada .btn-filtro navega a la grilla correspondiente a la sección seleccionada.
    document.querySelectorAll('.btn-filtro').forEach(boton => {
        boton.addEventListener('click', () => {
            const seccionID = boton.getAttribute('data-id');

            // Redirige pasando únicamente el ID de la sección elegida
            const urlActual = window.location.pathname;
            window.location.href = `${urlActual}?id_seccion=${seccionID}`;
        });
    });
});
