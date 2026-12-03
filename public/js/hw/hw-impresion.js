/*
 * HealthWare · Contenido del «PDF para impresión» de los tableros
 * Archivo: public/js/hw/hw-impresion.js
 *
 * Convierte lo que muestra el tablero (tarjetas KPI, gráficos, listas de pendientes y agenda) en
 * tablas simples para imprimir en blanco y negro. No consulta nada al servidor: lee lo que el
 * tablero ya dibujó con el período elegido, por eso el documento siempre coincide con la pantalla.
 *
 *   HWImpresion.llenar(cuerpo, raiz)   // cuerpo: [data-imp-cuerpo]; raiz: [data-dashboard]
 */
(function (global) {
    'use strict';

    var NUMERICO = /^[-+−]?\s*\$?\s*[\d.,\s]+(\s?(k|M|%|pts))?$/;

    function nodo(etiqueta, clase, texto) {
        var n = document.createElement(etiqueta);
        if (clase) { n.className = clase; }
        if (texto != null) { n.textContent = texto; }
        return n;
    }

    function limpio(texto) {
        return String(texto == null ? '' : texto).replace(/\s+/g, ' ').trim();
    }

    /** Texto de un elemento sin el de sus <small> internos. */
    function textoPropio(elemento) {
        var copia = elemento.cloneNode(true);
        Array.prototype.forEach.call(copia.querySelectorAll('small'), function (s) { s.parentNode.removeChild(s); });
        return limpio(copia.textContent);
    }

    function tabla(columnas, filas, total) {
        var t = nodo('table', 'imp-tabla');
        var cabeza = nodo('thead');
        var filaCabeza = nodo('tr');
        columnas.forEach(function (c, i) {
            var th = nodo('th', i > 0 && esNumerica(filas, i) ? 'num' : '', c);
            th.scope = 'col';
            filaCabeza.appendChild(th);
        });
        cabeza.appendChild(filaCabeza);
        t.appendChild(cabeza);

        var cuerpo = nodo('tbody');
        filas.forEach(function (fila) { cuerpo.appendChild(filaDe(fila, columnas.length, filas)); });
        if (total) {
            var f = filaDe(total, columnas.length, filas);
            f.className = 'imp-total';
            cuerpo.appendChild(f);
        }
        t.appendChild(cuerpo);
        return t;
    }

    function esNumerica(filas, indice) {
        return filas.length > 0 && filas.every(function (f) { return NUMERICO.test(limpio(f[indice])) || limpio(f[indice]) === ''; });
    }

    function filaDe(celdas, cantidad, filas) {
        var tr = nodo('tr');
        for (var i = 0; i < cantidad; i++) {
            tr.appendChild(nodo('td', i > 0 && esNumerica(filas, i) ? 'num' : '', limpio(celdas[i])));
        }
        return tr;
    }

    function bloque(titulo, descripcion) {
        var b = nodo('div', 'imp-bloque');
        if (titulo) { b.appendChild(nodo('h3', '', titulo)); }
        if (descripcion) { b.appendChild(nodo('p', '', descripcion)); }
        return b;
    }

    // --------------------------------------------------------------- KPI

    function tablaKpi(raiz) {
        var tarjetas = raiz.querySelectorAll('[data-kpi]');
        if (!tarjetas.length) { return null; }

        var filas = [];
        Array.prototype.forEach.call(tarjetas, function (t) {
            var titulo = t.querySelector('.hw-kpi-title');
            var valor = t.querySelector('[data-kpi-valor]');
            var delta = t.querySelector('[data-kpi-delta]');
            var texto = delta && !delta.hidden ? limpio((delta.querySelector('[data-delta-texto]') || {}).textContent) : '';
            var detalle = t.querySelector('[data-kpi-detalle]');
            filas.push([
                titulo ? limpio(titulo.textContent) : '',
                valor ? limpio(valor.textContent) : '',
                texto || '—',
                detalle ? limpio(detalle.textContent) : ''
            ]);
        });

        var seccion = nodo('section', 'imp-seccion');
        seccion.appendChild(nodo('h2', '', 'Indicadores clave'));
        seccion.appendChild(tabla(['Indicador', 'Valor', 'Variación', 'Detalle'], filas));
        return seccion;
    }

    // ----------------------------------------------------------- paneles

    function contenidoDe(contenedor, b) {
        var pendientes = contenedor.querySelectorAll('.hw-atencion-item');
        var agenda = contenedor.querySelectorAll('.hw-agenda-item');

        if (pendientes.length) {
            var filasP = [];
            Array.prototype.forEach.call(pendientes, function (item) {
                var numero = item.querySelector('.hw-atencion-numero');
                var texto = item.querySelector('.hw-atencion-texto');
                var nota = texto ? texto.querySelector('small') : null;
                filasP.push([
                    texto ? textoPropio(texto) : '',
                    numero ? limpio(numero.textContent) : '',
                    nota ? limpio(nota.textContent) : ''
                ]);
            });
            b.appendChild(tabla(['Pendiente', 'Cantidad', 'Detalle'], filasP));
            return;
        }

        if (agenda.length) {
            var filasA = [];
            Array.prototype.forEach.call(agenda, function (item) {
                var hora = item.querySelector('.hw-agenda-hora');
                var texto = item.querySelector('.hw-agenda-texto');
                var nota = texto ? texto.querySelector('small') : null;
                var estado = item.querySelector('.hw-agenda-estado');
                filasA.push([
                    hora ? limpio(hora.textContent) : '',
                    texto ? textoPropio(texto) : '',
                    nota ? limpio(nota.textContent) : '',
                    estado ? limpio(estado.textContent) : ''
                ]);
            });
            b.appendChild(tabla(['Hora', 'Paciente', 'Detalle', 'Estado'], filasA));
            var mas = contenedor.querySelector('.hw-agenda-mas');
            if (mas) { b.appendChild(nodo('p', 'imp-nota', limpio(mas.textContent))); }
            return;
        }

        var d = global.HWGraficos && global.HWGraficos.datos ? global.HWGraficos.datos(contenedor) : null;
        if (d) {
            b.appendChild(tabla(d.columnas, d.filas, d.total));
            return;
        }

        var ok = contenedor.querySelector('.hw-atencion-ok');
        var vacio = contenedor.querySelector('.hwg-vacio');
        var fuente = (ok || vacio || contenedor).cloneNode(true);
        Array.prototype.forEach.call(fuente.querySelectorAll('.material-symbols-outlined'), function (i) { i.parentNode.removeChild(i); });
        var mensaje = limpio(fuente.textContent);
        b.appendChild(nodo('p', 'imp-vacio', mensaje || 'Sin datos en el período seleccionado.'));
    }

    /** Texto de una nota al pie: si se compone de varios <span>, se separan con « · ». */
    function textoNota(nota) {
        var partes = Array.prototype.map.call(nota.children, function (hijo) { return limpio(hijo.textContent); })
            .filter(function (t) { return t !== ''; });
        return partes.length > 1 ? partes.join(' · ') : limpio(nota.textContent);
    }

    function seccionDe(seccion) {
        var paneles = seccion.querySelectorAll('.hw-panel');
        if (!paneles.length) { return null; }

        var encabezado = seccion.querySelector('.hw-section-heading h2');
        var s = nodo('section', 'imp-seccion');
        if (encabezado) { s.appendChild(nodo('h2', '', limpio(encabezado.textContent))); }

        Array.prototype.forEach.call(paneles, function (panel) {
            var titulo = panel.querySelector('.hw-panel-header h3');
            var descripcion = panel.querySelector('.hw-panel-header p');
            var b = bloque(titulo ? limpio(titulo.textContent) : '', descripcion ? limpio(descripcion.textContent) : '');

            var contenedores = panel.querySelectorAll('.hw-chart-container, [data-grafico]');
            var usados = [];
            Array.prototype.forEach.call(contenedores, function (c) {
                if (usados.indexOf(c) === -1) { usados.push(c); }
            });
            usados.forEach(function (c) { contenidoDe(c, b); });

            Array.prototype.forEach.call(panel.querySelectorAll('.hw-chart-footnote'), function (nota) {
                var texto = textoNota(nota);
                if (texto) { b.appendChild(nodo('p', 'imp-nota', texto)); }
            });

            s.appendChild(b);
        });

        return s;
    }

    function llenar(cuerpo, raiz) {
        if (!cuerpo || !raiz) { return; }
        cuerpo.textContent = '';

        var kpi = tablaKpi(raiz);
        if (kpi) { cuerpo.appendChild(kpi); }

        Array.prototype.forEach.call(raiz.querySelectorAll('.hw-section'), function (seccion) {
            var s = seccionDe(seccion);
            if (s) { cuerpo.appendChild(s); }
        });
    }

    global.HWImpresion = { llenar: llenar };
})(window);
