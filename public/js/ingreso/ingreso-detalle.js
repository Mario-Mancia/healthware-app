/* ============================================================
   HEALTHWARE - SCRIPTS DE LA VISTA: Detalle de un ingreso
   Archivo: public/js/ingreso/ingreso-detalle.js
   Blade: resources/views/ingresos/detalle.blade.php

   - Importe estimado de un medicamento o servicio (precio x cantidad). El
     importe definitivo lo calcula el servidor con el precio vigente.
   - Confirmación antes de retirar un cargo (formularios con data-confirmar).
   - Evita el doble envío de los formularios de los modales.
   ============================================================ */
(() => {
    'use strict';

    const dinero = (valor) => `$${(Number(valor) || 0).toFixed(2)}`;

    /* ----- Importe estimado ----- */
    document.querySelectorAll('form[data-estimar-cargo]').forEach((formulario) => {
        const selector = formulario.querySelector('[data-cargo-item]');
        const cantidad = formulario.querySelector('[data-cargo-cantidad]');
        const salida = formulario.querySelector('[data-cargo-estimado]');

        if (!selector || !cantidad || !salida) return;

        const calcular = () => {
            const opcion = selector.options[selector.selectedIndex];
            const precio = Number(opcion?.dataset.precio ?? 0);
            const unidades = Number(cantidad.value);
            salida.textContent = dinero(precio * (unidades > 0 ? unidades : 0));
        };

        selector.addEventListener('change', calcular);
        cantidad.addEventListener('input', calcular);
        calcular();
    });

    /* ----- Confirmar el retiro de un cargo ----- */
    document.querySelectorAll('form[data-confirmar]').forEach((formulario) => {
        formulario.addEventListener('submit', (evento) => {
            if (!window.confirm(formulario.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });

    /* ----- Evitar el doble envío en los modales ----- */
    document.querySelectorAll('.hw-modal form').forEach((formulario) => {
        formulario.addEventListener('submit', (evento) => {
            if (evento.defaultPrevented) return;
            const boton = formulario.querySelector('button[type="submit"]');
            if (boton) {
                window.setTimeout(() => { boton.disabled = true; }, 0);
            }
        });
    });
})();
