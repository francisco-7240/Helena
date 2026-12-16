import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/*
 * Comportamientos que antes eran JavaScript en línea (onclick, onsubmit, <script>).
 * Viven aquí para que la Content-Security-Policy no tenga que permitir 'unsafe-inline'.
 */

// <a data-enviar-formulario>: envía el formulario que lo contiene (p. ej. "Cerrar sesión").
document.addEventListener('click', (evento) => {
    const enlace = evento.target.closest('[data-enviar-formulario]');

    if (enlace) {
        evento.preventDefault();
        enlace.closest('form')?.submit();
    }
});

// <form data-confirmar="¿Seguro?">: pide confirmación antes de enviar.
document.addEventListener('submit', (evento) => {
    const mensaje = evento.target.dataset?.confirmar;

    if (mensaje && ! window.confirm(mensaje)) {
        evento.preventDefault();
    }
});

// <input data-enviar-al-cambiar>: envía su formulario al cambiar el valor.
document.addEventListener('change', (evento) => {
    if (evento.target.matches?.('[data-enviar-al-cambiar]')) {
        evento.target.form?.submit();
    }
});

document.addEventListener('DOMContentLoaded', () => {
    // <div data-recargar-en="20000">: recarga la página tras esa cantidad de milisegundos.
    document.querySelectorAll('[data-recargar-en]').forEach((elemento) => {
        setTimeout(() => window.location.reload(), Number(elemento.dataset.recargarEn));
    });

    // <div data-enviar-formulario-en="id" data-espera="1500">: envía ese formulario tras la espera.
    document.querySelectorAll('[data-enviar-formulario-en]').forEach((elemento) => {
        setTimeout(() => document.getElementById(elemento.dataset.enviarFormularioEn)?.submit(), Number(elemento.dataset.espera ?? 0));
    });
});
