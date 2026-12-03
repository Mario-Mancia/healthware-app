/*
 * HealthWare · Botón «Exportar CSV» de los listados
 * Archivo: public/js/hw/hw-exportar.js
 *
 * layouts/partials/exportar.blade.php deja el botón dentro de <template id="hwExportarPlantilla">
 * solo en los listados que se pueden exportar. Aquí se coloca en el encabezado de la página:
 *   - si el encabezado ya tiene .hw-document-actions, el botón entra al inicio;
 *   - si no, los botones sueltos del encabezado se agrupan en un .hw-document-actions junto con el
 *     botón, para que todos los listados queden con la misma disposición.
 */
(function () {
    'use strict';

    function iniciar() {
        var plantilla = document.getElementById('hwExportarPlantilla');
        var encabezado = document.querySelector('.hw-page .hw-header, .hw-header');
        if (!plantilla || !encabezado || encabezado.querySelector('.hw-exportar-boton')) { return; }

        var contenido = plantilla.content.cloneNode(true);
        var acciones = encabezado.querySelector('.hw-document-actions');

        if (!acciones) {
            acciones = document.createElement('div');
            acciones.className = 'hw-document-actions';
            Array.prototype.slice.call(encabezado.children).forEach(function (hijo) {
                if (!hijo.classList.contains('hw-heading')) { acciones.appendChild(hijo); }
            });
            encabezado.appendChild(acciones);
        }

        acciones.insertBefore(contenido, acciones.firstChild);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
