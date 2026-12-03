/*
 * HealthWare · Página de documento imprimible
 * Archivo: public/js/hw/hw-imprimir.js
 *
 * Botones de la barra ([data-imprimir], [data-cerrar]) y apertura automática del diálogo de
 * impresión cuando la página llega con ?imprimir=1 (body[data-auto-imprimir="1"]). El documento
 * queda visible para revisarlo; el diálogo del navegador permite imprimir o guardar como PDF.
 */
(function () {
    'use strict';

    function imprimir() {
        window.print();
    }

    function iniciar() {
        var botonImprimir = document.querySelector('[data-imprimir]');
        var botonCerrar = document.querySelector('[data-cerrar]');

        if (botonImprimir) { botonImprimir.addEventListener('click', imprimir); }

        if (botonCerrar) {
            botonCerrar.addEventListener('click', function () {
                window.close();
                // Si la pestaña no se abrió desde el sistema, el navegador no deja cerrarla.
                if (!window.closed && window.history.length > 1) { window.history.back(); }
            });
        }

        if (document.body.getAttribute('data-auto-imprimir') === '1') {
            // Se espera a que carguen las fuentes y el logo antes de abrir el diálogo.
            var abrir = function () { window.setTimeout(imprimir, 250); };
            if (document.readyState === 'complete') { abrir(); } else { window.addEventListener('load', abrir); }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
