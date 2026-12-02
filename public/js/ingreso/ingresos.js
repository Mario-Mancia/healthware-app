/* ============================================================
   HEALTHWARE - SCRIPTS DE LA VISTA: Ingresos hospitalarios (listado)
   Archivo: public/js/ingreso/ingresos.js
   Blade: resources/views/ingresos/index.blade.php

   - Formulario de emergencia: alterna entre «paciente con DUI» y
     «paciente desconocido». Los campos del bloque oculto se deshabilitan
     para que no se envíen.
   - Da formato 00000000-0 al DUI de la emergencia mientras se escribe (no
     consulta al paciente: en una emergencia un médico puede registrar a
     alguien que todavía no atiende).
   ============================================================ */
(() => {
    'use strict';

    /* ----- Emergencia: paciente con DUI o desconocido ----- */
    const interruptor = document.querySelector('[data-emergencia-desconocido]');

    function aplicarModo() {
        if (!interruptor) return;
        const formulario = interruptor.closest('form');
        const desconocido = interruptor.checked;

        formulario.querySelectorAll('[data-hosp-bloque]').forEach((bloque) => {
            const activo = (bloque.dataset.hospBloque === 'desconocido') === desconocido;
            bloque.hidden = !activo;
            bloque.querySelectorAll('input, select, textarea').forEach((campo) => { campo.disabled = !activo; });
        });
    }

    if (interruptor) {
        interruptor.addEventListener('change', aplicarModo);
        interruptor.closest('form').addEventListener('reset', () => window.setTimeout(aplicarModo, 0));
        aplicarModo();
    }

    /* ----- Formato del DUI de la emergencia ----- */
    const dui = document.querySelector('[data-emergencia-dui]');

    if (dui) {
        dui.addEventListener('input', () => {
            const digitos = dui.value.replace(/\D/g, '').slice(0, 9);
            dui.value = digitos.length > 8 ? `${digitos.slice(0, 8)}-${digitos.slice(8)}` : digitos;
        });
    }
})();
