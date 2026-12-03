/*
 * HealthWare · Botón «Imprimir» de los documentos (factura, orden, pago, receta, hoja de alta...)
 * Archivo: public/js/hw/hw-documentos.js
 *
 * layouts/partials/documentos.blade.php deja la configuración en
 * <script type="application/json" id="hwDocumentosConfig"> solo en las pantallas que tienen un
 * documento imprimible:
 *   modo «filas»:   agrega un botón de imprimir junto a cada [data-doc-id] de la tabla
 *   modo «detalle»: agrega un botón en el encabezado de la página
 * El documento se abre en una pestaña nueva, lista para imprimir o guardar como PDF.
 */
(function () {
    'use strict';

    function leerConfig() {
        var nodo = document.getElementById('hwDocumentosConfig');
        if (!nodo) { return null; }
        try { return JSON.parse(nodo.textContent); } catch (e) { return null; }
    }

    function icono() {
        var i = document.createElement('span');
        i.className = 'material-symbols-outlined';
        i.setAttribute('aria-hidden', 'true');
        i.textContent = 'print';
        return i;
    }

    function enlace(config, url, clase) {
        var a = document.createElement('a');
        a.href = url;
        a.target = '_blank';
        a.rel = 'noopener';
        a.className = clase;
        a.setAttribute('data-hw-documento', config.tipo);
        return a;
    }

    function porFilas(config) {
        Array.prototype.forEach.call(document.querySelectorAll('[data-doc-id]'), function (origen) {
            var id = origen.getAttribute('data-doc-id');
            var contenedor = origen.closest('.hw-actions');
            if (!id || (contenedor && contenedor.querySelector('[data-hw-documento]'))) { return; }
            if (!contenedor && origen.querySelector('[data-hw-documento]')) { return; }

            var url = config.url.replace('__ID__', encodeURIComponent(id));
            var boton = enlace(config, url, 'hw-action-button');
            boton.title = config.etiqueta;
            boton.setAttribute('aria-label', config.etiqueta);
            boton.appendChild(icono());

            if (contenedor) {
                contenedor.appendChild(boton);
            } else {
                // Sin columna de acciones (por ejemplo, la referencia del pago): botón junto al texto.
                boton.style.marginLeft = '0.35rem';
                origen.appendChild(boton);
            }
        });
    }

    function porDetalle(config) {
        var encabezado = document.querySelector('.hw-header');
        if (!encabezado || encabezado.querySelector('[data-hw-documento]')) { return; }

        var boton = enlace(config, config.url, 'btn btn-outline-primary');
        boton.appendChild(icono());
        boton.appendChild(document.createTextNode(' ' + config.etiqueta));

        var acciones = encabezado.querySelector('.hw-document-actions');
        if (!acciones) {
            acciones = document.createElement('div');
            acciones.className = 'hw-document-actions';
            Array.prototype.slice.call(encabezado.children).forEach(function (hijo) {
                if (!hijo.classList.contains('hw-heading')) { acciones.appendChild(hijo); }
            });
            encabezado.appendChild(acciones);
        }
        acciones.appendChild(boton);
    }

    function iniciar() {
        var config = leerConfig();
        if (!config) { return; }
        if (config.modo === 'filas') { porFilas(config); } else { porDetalle(config); }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
