/*
 * HealthWare · Lógica común de los dashboards
 * Archivo: public/js/hw/hw-dashboard.js
 *
 * Carga una sola vez los datos del servidor (los últimos 12 meses, ya agrupados por día
 * por las vistas de MySQL) y filtra por período en el navegador, sin volver al servidor.
 * También rellena las tarjetas KPI y genera los dos formatos de PDF del tablero, ambos con
 * fecha y hora de generación y los filtros aplicados:
 *   - PDF ejecutivo: el tablero completo a color, con sus gráficos (uso interno).
 *   - PDF para impresión: el mismo contenido en tablas simples, en blanco y negro, con
 *     encabezado con logo y espacios de firma (hw-impresion.js arma las tablas).
 *
 * Contrato del HTML (resources/views/dashboards/*.blade.php):
 *   [data-dashboard][data-url-datos]            raíz del tablero
 *   [data-dash-periodo]                         <select> de período
 *   [data-dash-rango] [data-dash-desde] [data-dash-hasta]   rango personalizado
 *   [data-dash-actualizar] [data-dash-estado] [data-dash-error] [data-dash-periodo-texto]
 *   [data-exportar="ejecutivo"|"impresion"]     opciones del menú Exportar
 *   [data-print-periodo] [data-print-generado]  encabezado que solo se ve en el PDF ejecutivo
 *   [data-imp-cuerpo] [data-imp-periodo] [data-imp-generado]   documento del PDF para impresión
 *   [data-kpi="clave"] con [data-kpi-valor] [data-kpi-delta] [data-kpi-detalle]
 *   [data-grafico="clave"]                      contenedor de un gráfico (HWGraficos)
 *
 * Uso:
 *   HWDashboard.iniciar({ raiz, nombrePdf: 'Panel_Administrador', renderizar: function (ctx) { ... } });
 */
(function (global) {
    'use strict';

    var MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    var MESES_LARGO = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    var DIAS = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
    var MAX_DIAS_DIARIO = 45;

    var PERIODOS = {
        hoy: 'Hoy',
        '7d': 'Últimos 7 días',
        mes: 'Este mes',
        mes_anterior: 'Mes anterior',
        '30d': 'Últimos 30 días',
        '90d': 'Últimos 90 días',
        anio: 'Este año',
        rango: 'Rango personalizado'
    };

    // ------------------------------------------------------------------ fechas
    // Las fechas viajan como texto 'YYYY-MM-DD' (se comparan como texto).

    function aFecha(iso) {
        var p = String(iso).slice(0, 10).split('-');
        return new Date(Date.UTC(Number(p[0]), Number(p[1]) - 1, Number(p[2])));
    }

    function aIso(fecha) {
        var m = fecha.getUTCMonth() + 1, d = fecha.getUTCDate();
        return fecha.getUTCFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (d < 10 ? '0' : '') + d;
    }

    function sumarDias(iso, dias) {
        var f = aFecha(iso);
        f.setUTCDate(f.getUTCDate() + dias);
        return aIso(f);
    }

    function diasEntre(desde, hasta) {
        return Math.round((aFecha(hasta) - aFecha(desde)) / 86400000) + 1;
    }

    function primeroDelMes(iso, desplazamiento) {
        var f = aFecha(iso);
        return aIso(new Date(Date.UTC(f.getUTCFullYear(), f.getUTCMonth() + (desplazamiento || 0), 1)));
    }

    function ultimoDelMes(iso, desplazamiento) {
        var f = aFecha(iso);
        return aIso(new Date(Date.UTC(f.getUTCFullYear(), f.getUTCMonth() + (desplazamiento || 0) + 1, 0)));
    }

    function mismoDiaMesAnterior(iso) {
        var f = aFecha(iso);
        var ultimo = aFecha(ultimoDelMes(iso, -1)).getUTCDate();
        return aIso(new Date(Date.UTC(f.getUTCFullYear(), f.getUTCMonth() - 1, Math.min(f.getUTCDate(), ultimo))));
    }

    function mismoDiaAnioAnterior(iso) {
        var f = aFecha(iso);
        var dia = f.getUTCDate();
        if (f.getUTCMonth() === 1 && dia === 29) { dia = 28; }
        return aIso(new Date(Date.UTC(f.getUTCFullYear() - 1, f.getUTCMonth(), dia)));
    }

    function dmy(iso) {
        var p = String(iso).slice(0, 10).split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    function diaCorto(iso) {
        var f = aFecha(iso);
        return f.getUTCDate() + ' ' + MESES[f.getUTCMonth()];
    }

    function diaLargo(iso) {
        var f = aFecha(iso);
        return DIAS[f.getUTCDay()] + ' ' + f.getUTCDate() + ' ' + MESES[f.getUTCMonth()] + ' ' + f.getUTCFullYear();
    }

    function mesCorto(claveMes) {
        var p = claveMes.split('-');
        return MESES[Number(p[1]) - 1] + ' ' + p[0].slice(2);
    }

    function mesLargo(claveMes) {
        var p = claveMes.split('-');
        return MESES_LARGO[Number(p[1]) - 1] + ' ' + p[0];
    }

    // --------------------------------------------------------------- formatos

    function entero(valor) {
        return Math.round(Number(valor) || 0).toLocaleString('es-SV');
    }

    function decimal(valor, digitos) {
        return (Number(valor) || 0).toLocaleString('es-SV', { minimumFractionDigits: digitos == null ? 1 : digitos, maximumFractionDigits: digitos == null ? 1 : digitos });
    }

    function dinero(valor) {
        return '$' + (Number(valor) || 0).toLocaleString('es-SV', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function dineroCorto(valor) {
        var n = Number(valor) || 0;
        return '$' + (Math.abs(n) >= 1e4 ? global.HWGraficos.compacto(n) : n.toLocaleString('es-SV', { maximumFractionDigits: 0 }));
    }

    function porcentaje(valor, digitos) {
        return decimal(valor, digitos == null ? 1 : digitos) + ' %';
    }

    // ------------------------------------------------------------- períodos

    function calcularPeriodo(clave, hoy, ventanaDesde, rango) {
        var desde, hasta = hoy, comp = null;

        switch (clave) {
            case 'hoy':
                desde = hoy;
                comp = [sumarDias(hoy, -1), sumarDias(hoy, -1)];
                break;
            case '7d':
                desde = sumarDias(hoy, -6);
                comp = [sumarDias(hoy, -13), sumarDias(hoy, -7)];
                break;
            case 'mes':
                desde = primeroDelMes(hoy);
                comp = [primeroDelMes(hoy, -1), mismoDiaMesAnterior(hoy)];
                break;
            case 'mes_anterior':
                desde = primeroDelMes(hoy, -1);
                hasta = ultimoDelMes(hoy, -1);
                comp = [primeroDelMes(hoy, -2), ultimoDelMes(hoy, -2)];
                break;
            case '30d':
                desde = sumarDias(hoy, -29);
                comp = [sumarDias(hoy, -59), sumarDias(hoy, -30)];
                break;
            case '90d':
                desde = sumarDias(hoy, -89);
                comp = [sumarDias(hoy, -179), sumarDias(hoy, -90)];
                break;
            case 'anio':
                desde = hoy.slice(0, 4) + '-01-01';
                comp = [mismoDiaAnioAnterior(desde), mismoDiaAnioAnterior(hoy)];
                break;
            default: // rango
                desde = rango && rango.desde ? rango.desde : primeroDelMes(hoy);
                hasta = rango && rango.hasta ? rango.hasta : hoy;
                if (desde > hasta) { var tmp = desde; desde = hasta; hasta = tmp; }
                if (hasta > hoy) { hasta = hoy; }
                if (desde > hasta) { desde = hasta; }
                var largo = diasEntre(desde, hasta);
                comp = [sumarDias(desde, -largo), sumarDias(desde, -1)];
        }

        if (desde < ventanaDesde) { desde = ventanaDesde; }

        var periodo = { clave: clave, desde: desde, hasta: hasta, dias: diasEntre(desde, hasta) };
        periodo.etiqueta = (PERIODOS[clave] || 'Período') + ' (' + dmy(desde) + (desde === hasta ? '' : ' – ' + dmy(hasta)) + ')';

        var comparacion = null;
        if (comp && comp[0] >= ventanaDesde && comp[0] <= comp[1]) {
            comparacion = { desde: comp[0], hasta: comp[1], etiqueta: dmy(comp[0]) + (comp[0] === comp[1] ? '' : ' – ' + dmy(comp[1])) };
        }

        return { periodo: periodo, comparacion: comparacion };
    }

    // Agrupa por día si el período es corto y por mes si es largo.
    function crearBuckets(periodo) {
        var claves = [], cortas = [], largas = [], tipo;

        if (periodo.dias <= MAX_DIAS_DIARIO) {
            tipo = 'dia';
            for (var i = 0; i < periodo.dias; i++) {
                var iso = sumarDias(periodo.desde, i);
                claves.push(iso);
                cortas.push(diaCorto(iso));
                largas.push(diaLargo(iso));
            }
        } else {
            tipo = 'mes';
            var mes = periodo.desde.slice(0, 7);
            var ultimo = periodo.hasta.slice(0, 7);
            var multiAnio = periodo.desde.slice(0, 4) !== periodo.hasta.slice(0, 4);
            while (mes <= ultimo) {
                claves.push(mes);
                cortas.push(multiAnio ? mesCorto(mes) : MESES[Number(mes.slice(5)) - 1]);
                largas.push(mesLargo(mes));
                var p = mes.split('-');
                var siguiente = new Date(Date.UTC(Number(p[0]), Number(p[1]), 1));
                mes = aIso(siguiente).slice(0, 7);
            }
        }

        var mapa = {};
        claves.forEach(function (c, i) { mapa[c] = i; });

        return {
            tipo: tipo,
            claves: claves,
            etiquetas: cortas,
            largas: largas,
            indice: function (fecha) {
                var f = String(fecha).slice(0, 10);
                var v = mapa[tipo === 'dia' ? f : f.slice(0, 7)];
                return v == null ? -1 : v;
            }
        };
    }

    // ------------------------------------------------------------ cálculo

    function enRango(fila, desde, hasta) {
        var f = String(fila.fecha).slice(0, 10);
        return f >= desde && f <= hasta;
    }

    /** Suma fn(fila) de las filas cuya fecha cae en [desde, hasta]. */
    function sumar(filas, desde, hasta, fn) {
        var total = 0;
        (filas || []).forEach(function (fila) {
            if (enRango(fila, desde, hasta)) { total += Number(fn(fila)) || 0; }
        });
        return total;
    }

    /** Serie alineada con los buckets: suma fn(fila) por bucket. */
    function serie(filas, buckets, periodo, fn) {
        var valores = buckets.claves.map(function () { return 0; });
        (filas || []).forEach(function (fila) {
            if (!enRango(fila, periodo.desde, periodo.hasta)) { return; }
            var i = buckets.indice(fila.fecha);
            if (i >= 0) { valores[i] += Number(fn(fila)) || 0; }
        });
        return valores;
    }

    /** Agrupa por una clave y suma el valor; devuelve [{clave, nombre, valor, extra}] de mayor a menor. */
    function agrupar(filas, desde, hasta, claveFn, valorFn, nombreFn) {
        var mapa = {}, orden = [];
        (filas || []).forEach(function (fila) {
            if (!enRango(fila, desde, hasta)) { return; }
            var clave = claveFn(fila);
            if (!mapa[clave]) {
                mapa[clave] = { clave: clave, nombre: nombreFn ? nombreFn(fila) : clave, valor: 0 };
                orden.push(clave);
            }
            mapa[clave].valor += Number(valorFn(fila)) || 0;
        });
        return orden.map(function (c) { return mapa[c]; }).sort(function (a, b) { return b.valor - a.valor; });
    }

    // ------------------------------------------------------------------ KPI

    function kpi(raiz, clave, opciones) {
        var tarjeta = raiz.querySelector('[data-kpi="' + clave + '"]');
        if (!tarjeta) { return; }

        var valor = tarjeta.querySelector('[data-kpi-valor]');
        if (valor) { valor.textContent = opciones.valor; }

        var detalle = tarjeta.querySelector('[data-kpi-detalle]');
        if (detalle) { detalle.textContent = opciones.detalle || ''; }

        var delta = tarjeta.querySelector('[data-kpi-delta]');
        if (!delta) { return; }

        var d = opciones.delta;
        if (d == null || !isFinite(d)) {
            delta.hidden = true;
            return;
        }

        var cero = Math.abs(d) < 0.05;
        var sube = d > 0;
        var bueno = cero ? null : (opciones.mejorSiSube === false ? !sube : sube);
        delta.hidden = false;
        delta.className = 'hw-kpi-trend ' + (opciones.neutro || bueno === null ? 'trend-neutro' : (bueno ? 'trend-bueno' : 'trend-malo'));
        var icono = delta.querySelector('[data-delta-icono]');
        if (icono) { icono.textContent = cero ? 'remove' : (sube ? 'arrow_upward' : 'arrow_downward'); }
        var texto = delta.querySelector('[data-delta-texto]');
        if (texto) {
            texto.textContent = (sube ? '+' : '') + decimal(d, 1) + (opciones.unidad === 'pts' ? ' pts' : ' %');
        }
        delta.title = opciones.comparado ? 'Frente a ' + opciones.comparado : '';
    }

    /** Variación porcentual (null si no hay base para comparar). */
    function variacion(actual, previo) {
        if (previo == null) { return null; }
        if (!(previo > 0)) { return actual > 0 ? null : 0; }
        return ((actual - previo) / previo) * 100;
    }

    // ---------------------------------------------------------------- iniciar

    function iniciar(config) {
        var raiz = config.raiz || document.querySelector('[data-dashboard]');
        if (!raiz) { return; }

        var url = raiz.getAttribute('data-url-datos');
        var selector = raiz.querySelector('[data-dash-periodo]');
        var cajaRango = raiz.querySelector('[data-dash-rango]');
        var entradaDesde = raiz.querySelector('[data-dash-desde]');
        var entradaHasta = raiz.querySelector('[data-dash-hasta]');
        var botonActualizar = raiz.querySelector('[data-dash-actualizar]');
        var botonEjecutivo = raiz.querySelector('[data-exportar="ejecutivo"]');
        var botonImpresion = raiz.querySelector('[data-exportar="impresion"]');
        var estado = raiz.querySelector('[data-dash-estado]');
        var cajaError = raiz.querySelector('[data-dash-error]');
        var textoPeriodo = raiz.querySelector('[data-dash-periodo-texto]');
        var impPeriodo = raiz.querySelector('[data-print-periodo]');
        var impGenerado = raiz.querySelector('[data-print-generado]');
        var docPeriodo = raiz.querySelector('[data-imp-periodo]');
        var docGenerado = raiz.querySelector('[data-imp-generado]');
        var docCuerpo = raiz.querySelector('[data-imp-cuerpo]');

        var datos = null;
        var contexto = null;
        var tituloOriginal = document.title;
        var CLAVE_PERIODO = 'hw_dashboard_periodo_' + (config.nombrePdf || 'general');

        function guardado() {
            try { return global.localStorage.getItem(CLAVE_PERIODO); } catch (e) { return null; }
        }

        function recordar(clave) {
            try { global.localStorage.setItem(CLAVE_PERIODO, clave); } catch (e) { /* sin almacenamiento */ }
        }

        function mostrarError(mensaje) {
            if (!cajaError) { return; }
            cajaError.hidden = !mensaje;
            var texto = cajaError.querySelector('[data-dash-error-texto]');
            if (texto && mensaje) { texto.textContent = mensaje; }
        }

        function horaActual() {
            var f = new Date();
            var dos = function (n) { return (n < 10 ? '0' : '') + n; };
            return dos(f.getHours()) + ':' + dos(f.getMinutes());
        }

        function periodoActual() {
            var clave = selector ? selector.value : 'mes';
            return calcularPeriodo(clave, datos.hoy, datos.desde, {
                desde: entradaDesde ? entradaDesde.value : '',
                hasta: entradaHasta ? entradaHasta.value : ''
            });
        }

        function dibujar() {
            if (!datos) { return; }

            var p = periodoActual();
            var buckets = crearBuckets(p.periodo);
            contexto = {
                datos: datos,
                raiz: raiz,
                periodo: p.periodo,
                comparacion: p.comparacion,
                buckets: buckets,
                grafico: function (clave) { return raiz.querySelector('[data-grafico="' + clave + '"]'); },
                kpi: function (clave, opciones) {
                    opciones.comparado = opciones.comparado || (p.comparacion ? p.comparacion.etiqueta : '');
                    kpi(raiz, clave, opciones);
                },
                sumar: function (filas, fn) { return sumar(filas, p.periodo.desde, p.periodo.hasta, fn); },
                sumarPrevio: function (filas, fn) { return p.comparacion ? sumar(filas, p.comparacion.desde, p.comparacion.hasta, fn) : null; },
                serie: function (filas, fn) { return serie(filas, buckets, p.periodo, fn); },
                agrupar: function (filas, claveFn, valorFn, nombreFn) {
                    return agrupar(filas, p.periodo.desde, p.periodo.hasta, claveFn, valorFn, nombreFn);
                }
            };

            if (textoPeriodo) {
                textoPeriodo.innerHTML = '<strong></strong>' + (p.comparacion ? '<br><span></span>' : '');
                textoPeriodo.querySelector('strong').textContent = p.periodo.etiqueta;
                if (p.comparacion) {
                    textoPeriodo.querySelector('span').textContent = 'Comparado con ' + p.comparacion.etiqueta;
                }
            }

            var textoImpresion = p.periodo.etiqueta + (p.comparacion ? ' · Comparado con ' + p.comparacion.etiqueta : '');
            if (impPeriodo) { impPeriodo.textContent = textoImpresion; }
            if (docPeriodo) { docPeriodo.textContent = 'Período: ' + textoImpresion; }

            config.renderizar(contexto);
        }

        function sincronizarRango() {
            var esRango = selector && selector.value === 'rango';
            if (cajaRango) { cajaRango.hidden = !esRango; }
            if (esRango && datos && entradaDesde && entradaHasta) {
                entradaDesde.min = entradaHasta.min = datos.desde;
                entradaDesde.max = entradaHasta.max = datos.hoy;
                if (!entradaDesde.value) { entradaDesde.value = primeroDelMes(datos.hoy); }
                if (!entradaHasta.value) { entradaHasta.value = datos.hoy; }
            }
        }

        function cargar() {
            if (botonActualizar) { botonActualizar.disabled = true; }
            if (estado) { estado.textContent = 'Cargando…'; }
            mostrarError('');

            fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store'
            }).then(function (respuesta) {
                if (!respuesta.ok) { throw new Error('HTTP ' + respuesta.status); }
                return respuesta.json();
            }).then(function (json) {
                datos = json;
                sincronizarRango();
                dibujar();
                if (estado) { estado.textContent = 'Datos de las ' + horaActual(); }
            }).catch(function () {
                if (estado) { estado.textContent = ''; }
                mostrarError('No se pudieron cargar los datos del tablero. Revise la conexión e intente de nuevo.');
            }).then(function () {
                if (botonActualizar) { botonActualizar.disabled = false; }
            });
        }

        // ---- PDF. Dos formatos sobre el mismo diálogo de impresión del navegador:
        //      ejecutivo (tablero a color en una hoja A4 de ancho fijo) e impresión (tablas en B/N).

        function dos(n) { return (n < 10 ? '0' : '') + n; }

        function marcaDeTiempo() {
            var f = new Date();
            return {
                fecha: f.getFullYear() + '-' + dos(f.getMonth() + 1) + '-' + dos(f.getDate()),
                hora: dos(f.getHours()) + dos(f.getMinutes()),
                texto: 'Generado el ' + dos(f.getDate()) + '/' + dos(f.getMonth() + 1) + '/' + f.getFullYear() +
                    ' a las ' + dos(f.getHours()) + ':' + dos(f.getMinutes()) + ':' + dos(f.getSeconds())
            };
        }

        function prepararPdf() {
            // Ctrl+P sobre el tablero: formato ejecutivo, salvo que ya se haya pedido el de impresión.
            if (!datos || raiz.classList.contains('hw-modo-pdf') || raiz.classList.contains('hw-modo-doc')) { return; }

            var t = marcaDeTiempo();
            if (impGenerado) { impGenerado.textContent = t.texto; }

            raiz.classList.add('hw-modo-pdf');
            document.title = 'HealthWare_' + (config.nombrePdf || 'Panel') + '_' + t.fecha + '_' + t.hora;
            dibujar();
        }

        function prepararDocumento() {
            if (!datos || raiz.classList.contains('hw-modo-doc')) { return; }

            var t = marcaDeTiempo();
            if (docGenerado) { docGenerado.textContent = t.texto; }

            // Se leen los gráficos tal como están dibujados (período y filtros actuales).
            if (global.HWImpresion && docCuerpo) { global.HWImpresion.llenar(docCuerpo, raiz); }

            raiz.classList.add('hw-modo-doc');
            document.title = 'HealthWare_Impresion_' + (config.nombrePdf || 'Panel') + '_' + t.fecha + '_' + t.hora;
        }

        function restaurarPdf() {
            var eraEjecutivo = raiz.classList.contains('hw-modo-pdf');
            var eraDocumento = raiz.classList.contains('hw-modo-doc');
            if (!eraEjecutivo && !eraDocumento) { return; }

            raiz.classList.remove('hw-modo-pdf', 'hw-modo-doc');
            document.title = tituloOriginal;
            if (docCuerpo) { docCuerpo.textContent = ''; }
            if (eraEjecutivo) { dibujar(); }
        }

        global.addEventListener('beforeprint', prepararPdf);
        global.addEventListener('afterprint', restaurarPdf);

        if (botonEjecutivo) {
            botonEjecutivo.addEventListener('click', function () {
                if (!datos) { return; }
                prepararPdf();
                global.setTimeout(function () { global.print(); }, 120);
            });
        }

        if (botonImpresion) {
            botonImpresion.addEventListener('click', function () {
                if (!datos) { return; }
                prepararDocumento();
                global.setTimeout(function () { global.print(); }, 120);
            });
        }

        if (selector) {
            var previo = guardado();
            if (previo && PERIODOS[previo]) { selector.value = previo; }
            selector.addEventListener('change', function () {
                recordar(selector.value);
                sincronizarRango();
                dibujar();
            });
        }

        [entradaDesde, entradaHasta].forEach(function (campo) {
            if (campo) { campo.addEventListener('change', dibujar); }
        });

        if (botonActualizar) { botonActualizar.addEventListener('click', cargar); }
        var reintentar = raiz.querySelector('[data-dash-reintentar]');
        if (reintentar) { reintentar.addEventListener('click', cargar); }

        cargar();
    }

    global.HWDashboard = {
        iniciar: iniciar,
        util: {
            sumarDias: sumarDias,
            diasEntre: diasEntre,
            dmy: dmy,
            diaCorto: diaCorto,
            diaLargo: diaLargo,
            entero: entero,
            decimal: decimal,
            dinero: dinero,
            dineroCorto: dineroCorto,
            porcentaje: porcentaje,
            variacion: variacion
        }
    };
})(window);
