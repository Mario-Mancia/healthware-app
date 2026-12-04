/*
 * HealthWare · Gráficos SVG ligeros (sin librerías ni internet)
 * Archivo: public/js/hw/hw-graficos.js
 *
 * Uso (global HWGraficos). Cada función dibuja dentro de un contenedor y lo vuelve
 * a dibujar sola si cambia su ancho:
 *   HWGraficos.lineas(el,   { etiquetas, etiquetasLargas?, series:[{nombre, valores, color?, area?}], formato?, titulo?, alto? })
 *   HWGraficos.barras(el,   { etiquetas, etiquetasLargas?, series:[{nombre, valores, color?}], apilado?, formato?, titulo?, alto? })
 *   HWGraficos.barrasH(el,  { items:[{etiqueta, valor, color?, texto?, detalle?}], formato?, titulo?, maximo? })
 *   HWGraficos.rosca(el,    { items:[{etiqueta, valor, color?}], formato?, centro?:{valor, texto}, titulo? })
 *   HWGraficos.vacio(el, mensaje)
 *   HWGraficos.datos(el)         // datos del gráfico como tabla (formato «PDF para impresión»)
 *   HWGraficos.redibujar(raiz)   // fuerza el redibujado (por ejemplo al pasar a modo PDF)
 *
 * Los colores salen de las variables CSS --hw-c1 ... --hw-c8 (dashboard.css), por eso
 * respetan el tema claro/oscuro y la paleta clara del PDF. `color` puede ser un número
 * 1-8 o un color CSS (por ejemplo 'var(--hw-error)').
 */
(function (global) {
    'use strict';

    var COLORES = 8;

    function esc(texto) {
        return String(texto == null ? '' : texto).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function color(valor, indice) {
        if (typeof valor === 'string' && valor !== '') {
            return valor;
        }
        var n = typeof valor === 'number' ? valor - 1 : indice;
        return 'var(--hw-c' + (((n % COLORES) + COLORES) % COLORES + 1) + ')';
    }

    function numero(valor) {
        var n = Number(valor);
        return isFinite(n) ? n : 0;
    }

    function formatoPorDefecto(valor) {
        return numero(valor).toLocaleString('es-SV', { maximumFractionDigits: 2 });
    }

    function compacto(valor) {
        var n = numero(valor), abs = Math.abs(n);
        if (abs >= 1e6) { return (n / 1e6).toLocaleString('es-SV', { maximumFractionDigits: 1 }) + ' M'; }
        if (abs >= 1e4) { return (n / 1e3).toLocaleString('es-SV', { maximumFractionDigits: 0 }) + ' k'; }
        if (abs >= 1e3) { return (n / 1e3).toLocaleString('es-SV', { maximumFractionDigits: 1 }) + ' k'; }
        return n.toLocaleString('es-SV', { maximumFractionDigits: 1 });
    }

    function escala(maximo, marcas) {
        if (!(maximo > 0)) {
            return { max: 4, paso: 1 };
        }
        var crudo = maximo / marcas;
        var magnitud = Math.pow(10, Math.floor(Math.log(crudo) / Math.LN10));
        var r = crudo / magnitud;
        var paso = (r <= 1 ? 1 : r <= 2 ? 2 : r <= 5 ? 5 : 10) * magnitud;
        return { max: Math.ceil(maximo / paso - 1e-9) * paso, paso: paso };
    }

    function recortar(texto, maximo) {
        texto = String(texto == null ? '' : texto);
        return texto.length > maximo ? texto.slice(0, Math.max(1, maximo - 1)) + '…' : texto;
    }

    function ancho(el) {
        return Math.max(240, Math.round(el.clientWidth || 600));
    }

    function redondeo(n) {
        return Math.round(n * 10) / 10;
    }

    // Barra con las esquinas superiores redondeadas (r = 0 para esquinas rectas).
    function rectArriba(x, y, w, h, r) {
        r = Math.max(0, Math.min(r, w / 2, h));
        return 'M' + redondeo(x) + ' ' + redondeo(y + h) +
            'V' + redondeo(y + r) +
            'Q' + redondeo(x) + ' ' + redondeo(y) + ' ' + redondeo(x + r) + ' ' + redondeo(y) +
            'H' + redondeo(x + w - r) +
            'Q' + redondeo(x + w) + ' ' + redondeo(y) + ' ' + redondeo(x + w) + ' ' + redondeo(y + r) +
            'V' + redondeo(y + h) + 'Z';
    }

    // Barra con las esquinas derechas redondeadas (para barras horizontales).
    function rectDerecha(x, y, w, h, r) {
        r = Math.max(0, Math.min(r, h / 2, w));
        return 'M' + redondeo(x) + ' ' + redondeo(y) +
            'H' + redondeo(x + w - r) +
            'Q' + redondeo(x + w) + ' ' + redondeo(y) + ' ' + redondeo(x + w) + ' ' + redondeo(y + r) +
            'V' + redondeo(y + h - r) +
            'Q' + redondeo(x + w) + ' ' + redondeo(y + h) + ' ' + redondeo(x + w - r) + ' ' + redondeo(y + h) +
            'H' + redondeo(x) + 'Z';
    }

    // ----------------------------------------------------------- montaje común

    var observador = null;

    function observar(el) {
        if (typeof ResizeObserver === 'undefined') {
            return;
        }
        if (!observador) {
            observador = new ResizeObserver(function (entradas) {
                entradas.forEach(function (entrada) {
                    var destino = entrada.target;
                    var estado = destino.__hwg;
                    if (estado && Math.abs((destino.clientWidth || 0) - estado.ancho) > 2) {
                        dibujar(destino);
                    }
                });
            });
        }
        observador.observe(el);
    }

    function montar(el, dibujo, opciones) {
        if (!el) {
            return;
        }
        var primera = !el.__hwg;
        el.__hwg = { dibujo: dibujo, opciones: opciones, ancho: 0 };
        dibujar(el);
        if (primera) {
            observar(el);
        }
    }

    function dibujar(el) {
        var estado = el.__hwg;
        if (!estado) {
            return;
        }
        estado.ancho = el.clientWidth || 0;
        estado.dibujo(el, estado.opciones || {});
    }

    function vacio(el, mensaje) {
        if (!el) {
            return;
        }
        el.__hwg = null;
        el.innerHTML = '<div class="hwg-vacio"><span class="material-symbols-outlined" aria-hidden="true">monitoring</span>' +
            '<span>' + esc(mensaje || 'Sin datos en el período seleccionado') + '</span></div>';
    }

    function marco(el, contenido, opciones) {
        el.innerHTML = '<div class="hwg">' + contenido + '<div class="hwg-tooltip" hidden></div></div>';
        var caja = el.firstChild;
        var svg = caja.querySelector('svg');
        if (svg) {
            svg.setAttribute('role', 'img');
            svg.setAttribute('aria-label', opciones.titulo || 'Gráfico');
        }
        return { caja: caja, svg: svg, tip: caja.querySelector('.hwg-tooltip') };
    }

    function mostrarTip(m, html, evento) {
        var rect = m.caja.getBoundingClientRect();
        m.tip.innerHTML = html;
        m.tip.hidden = false;
        var x = evento.clientX - rect.left + 14;
        var y = evento.clientY - rect.top + 14;
        var w = m.tip.offsetWidth;
        var h = m.tip.offsetHeight;
        if (x + w > rect.width) {
            x = Math.max(0, evento.clientX - rect.left - w - 14);
        }
        if (y + h > rect.height) {
            y = Math.max(0, evento.clientY - rect.top - h - 14);
        }
        m.tip.style.left = x + 'px';
        m.tip.style.top = y + 'px';
    }

    function ocultarTip(m) {
        m.tip.hidden = true;
    }

    function leyenda(series) {
        if (series.length < 2) {
            return '';
        }
        return '<ul class="hwg-leyenda">' + series.map(function (s, i) {
            return '<li><span class="hwg-muestra" style="background:' + color(s.color, i) + '"></span>' + esc(s.nombre) + '</li>';
        }).join('') + '</ul>';
    }

    function tablaAccesible(titulo, etiquetas, series, formato) {
        var filas = etiquetas.map(function (etiqueta, i) {
            return '<tr><th scope="row">' + esc(etiqueta) + '</th>' + series.map(function (s) {
                return '<td>' + esc(formato(s.valores[i])) + '</td>';
            }).join('') + '</tr>';
        }).join('');
        return '<table class="hwg-tabla-sr"><caption>' + esc(titulo || 'Datos del gráfico') + '</caption><thead><tr><th></th>' +
            series.map(function (s) { return '<th scope="col">' + esc(s.nombre) + '</th>'; }).join('') +
            '</tr></thead><tbody>' + filas + '</tbody></table>';
    }

    function tooltipFilas(titulo, series, indice, formato, total) {
        var html = '<strong>' + esc(titulo) + '</strong>';
        series.forEach(function (s, i) {
            html += '<div class="hwg-tooltip-fila"><span class="hwg-muestra" style="background:' + color(s.color, i) + '"></span>' +
                esc(s.nombre) + '<b>' + esc(formato(s.valores[indice])) + '</b></div>';
        });
        if (total && series.length > 1) {
            var suma = series.reduce(function (a, s) { return a + numero(s.valores[indice]); }, 0);
            html += '<div class="hwg-tooltip-fila">Total<b>' + esc(formato(suma)) + '</b></div>';
        }
        return html;
    }

    // ------------------------------------------- marco común de ejes verticales

    function ejesVerticales(el, opciones, maximoDatos) {
        var W = ancho(el);
        var H = opciones.alto || (W < 420 ? 220 : 260);
        var sc = escala(maximoDatos, 4);
        var formatoEje = opciones.formatoEje || compacto;
        var anchoEtiqueta = 0;
        for (var v = 0; v <= sc.max + sc.paso / 2; v += sc.paso) {
            anchoEtiqueta = Math.max(anchoEtiqueta, formatoEje(v).length);
        }
        var m = { t: 12, r: 12, b: 28, l: Math.max(30, anchoEtiqueta * 6.4 + 14) };
        var g = { W: W, H: H, sc: sc, m: m, x0: m.l, x1: W - m.r, y0: H - m.b, y1: m.t };
        g.ancho = g.x1 - g.x0;
        g.alto = g.y0 - g.y1;
        g.y = function (valor) { return g.y0 - (valor / sc.max) * g.alto; };

        var capa = '';
        for (var t = 0; t <= sc.max + sc.paso / 2; t += sc.paso) {
            var yy = redondeo(g.y(t));
            capa += (t === 0
                ? '<line class="hwg-base" x1="' + g.x0 + '" x2="' + g.x1 + '" y1="' + yy + '" y2="' + yy + '"/>'
                : '<line class="hwg-grid" x1="' + g.x0 + '" x2="' + g.x1 + '" y1="' + yy + '" y2="' + yy + '"/>') +
                '<text class="hwg-eje" x="' + (g.x0 - 8) + '" y="' + (yy + 4) + '" text-anchor="end">' + esc(formatoEje(t)) + '</text>';
        }
        g.ejes = capa;
        return g;
    }

    function etiquetasX(g, etiquetas, centro) {
        var n = etiquetas.length;
        var maxEtiquetas = Math.max(1, Math.floor(g.ancho / 40));
        var paso = Math.max(1, Math.ceil(n / maxEtiquetas));
        var html = '';
        for (var i = 0; i < n; i += paso) {
            html += '<text class="hwg-eje" x="' + redondeo(centro(i)) + '" y="' + (g.y0 + 18) + '" text-anchor="middle">' + esc(etiquetas[i]) + '</text>';
        }
        return html;
    }

    function normalizarSeries(opciones) {
        return (opciones.series || []).map(function (s, i) {
            return {
                nombre: s.nombre || ('Serie ' + (i + 1)),
                valores: (s.valores || []).map(numero),
                color: s.color,
                area: !!s.area
            };
        });
    }

    // ------------------------------------------------------------------ barras

    function dibujarBarras(el, opciones) {
        var etiquetas = opciones.etiquetas || [];
        var series = normalizarSeries(opciones);
        var formato = opciones.formato || formatoPorDefecto;
        var apilado = !!opciones.apilado;
        var n = etiquetas.length;

        var hayDatos = series.some(function (s) { return s.valores.some(function (v) { return v > 0; }); });
        if (!n || !series.length || !hayDatos) {
            vacio(el, opciones.vacio);
            el.__hwg = { dibujo: dibujarBarras, opciones: opciones, ancho: el.clientWidth || 0 };
            return;
        }

        var maximo = 0;
        for (var i = 0; i < n; i++) {
            var suma = 0, mayor = 0;
            series.forEach(function (s) {
                var v = Math.max(0, s.valores[i] || 0);
                suma += v;
                mayor = Math.max(mayor, v);
            });
            maximo = Math.max(maximo, apilado ? suma : mayor);
        }

        var g = ejesVerticales(el, opciones, maximo);
        var banda = g.ancho / n;
        var cuerpo = '';

        for (var c = 0; c < n; c++) {
            var centro = g.x0 + banda * (c + 0.5);
            cuerpo += '<rect class="hwg-pista" data-fondo="' + c + '" x="' + redondeo(g.x0 + banda * c) + '" y="' + g.y1 + '" width="' + redondeo(banda) + '" height="' + g.alto + '" opacity="0"/>';

            if (apilado) {
                var anchoBarra = Math.min(banda * 0.62, 46);
                var acumulado = 0;
                var ultimo = -1;
                series.forEach(function (s, k) { if ((s.valores[c] || 0) > 0) { ultimo = k; } });
                series.forEach(function (s, k) {
                    var v = Math.max(0, s.valores[c] || 0);
                    if (v <= 0) { return; }
                    var yArriba = g.y(acumulado + v);
                    var alto = g.y(acumulado) - yArriba;
                    cuerpo += '<path class="hwg-barra" d="' + rectArriba(centro - anchoBarra / 2, yArriba, anchoBarra, alto, k === ultimo ? 3 : 0) +
                        '" style="fill:' + color(s.color, k) + '"/>';
                    acumulado += v;
                });
            } else {
                var grupo = Math.min(banda * 0.76, series.length * 30);
                var una = grupo / series.length;
                series.forEach(function (s, k) {
                    var v = Math.max(0, s.valores[c] || 0);
                    if (v <= 0) { return; }
                    var yArriba = g.y(v);
                    cuerpo += '<path class="hwg-barra" d="' + rectArriba(centro - grupo / 2 + una * k + 1, yArriba, Math.max(2, una - 2), g.y0 - yArriba, 3) +
                        '" style="fill:' + color(s.color, k) + '"/>';
                });
            }

            cuerpo += '<rect data-i="' + c + '" x="' + redondeo(g.x0 + banda * c) + '" y="' + g.y1 + '" width="' + redondeo(banda) + '" height="' + g.alto + '" fill="transparent"/>';
        }

        var svg = '<svg class="hwg-svg" viewBox="0 0 ' + g.W + ' ' + g.H + '" width="' + g.W + '" height="' + g.H + '">' +
            g.ejes + etiquetasX(g, etiquetas, function (i) { return g.x0 + banda * (i + 0.5); }) + cuerpo + '</svg>';

        var m = marco(el, svg + leyenda(series) + tablaAccesible(opciones.titulo, etiquetas, series, formato), opciones);
        var largas = opciones.etiquetasLargas || etiquetas;

        m.svg.addEventListener('mousemove', function (e) {
            var zona = e.target.closest ? e.target.closest('[data-i]') : null;
            if (!zona) { ocultarTip(m); return; }
            var idx = Number(zona.getAttribute('data-i'));
            Array.prototype.forEach.call(m.svg.querySelectorAll('[data-fondo]'), function (f) {
                f.setAttribute('opacity', Number(f.getAttribute('data-fondo')) === idx ? '0.6' : '0');
            });
            mostrarTip(m, tooltipFilas(largas[idx], series, idx, formato, apilado), e);
        });
        m.svg.addEventListener('mouseleave', function () {
            ocultarTip(m);
            Array.prototype.forEach.call(m.svg.querySelectorAll('[data-fondo]'), function (f) { f.setAttribute('opacity', '0'); });
        });
    }

    function barras(el, opciones) {
        montar(el, dibujarBarras, opciones);
    }

    // ------------------------------------------------------------------ líneas

    function dibujarLineas(el, opciones) {
        var etiquetas = opciones.etiquetas || [];
        var series = normalizarSeries(opciones);
        var formato = opciones.formato || formatoPorDefecto;
        var n = etiquetas.length;

        var hayDatos = series.some(function (s) { return s.valores.some(function (v) { return v > 0; }); });
        if (!n || !series.length || !hayDatos) {
            vacio(el, opciones.vacio);
            el.__hwg = { dibujo: dibujarLineas, opciones: opciones, ancho: el.clientWidth || 0 };
            return;
        }

        var maximo = 0;
        series.forEach(function (s) { s.valores.forEach(function (v) { maximo = Math.max(maximo, v); }); });

        var g = ejesVerticales(el, opciones, maximo);
        var banda = g.ancho / n;
        var cx = function (i) { return g.x0 + banda * (i + 0.5); };
        var cuerpo = '';

        series.forEach(function (s, k) {
            var puntos = s.valores.map(function (v, i) { return redondeo(cx(i)) + ',' + redondeo(g.y(Math.max(0, v))); });
            var col = color(s.color, k);
            if (s.area) {
                cuerpo += '<polygon points="' + redondeo(cx(0)) + ',' + g.y0 + ' ' + puntos.join(' ') + ' ' + redondeo(cx(n - 1)) + ',' + g.y0 +
                    '" style="fill:' + col + '" opacity="0.12"/>';
            }
            cuerpo += '<polyline points="' + puntos.join(' ') + '" fill="none" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round" style="stroke:' + col + '"/>';
            if (n <= 31) {
                s.valores.forEach(function (v, i) {
                    cuerpo += '<circle class="hwg-punto" cx="' + redondeo(cx(i)) + '" cy="' + redondeo(g.y(Math.max(0, v))) + '" r="' + (n <= 14 ? 3.6 : 2.6) + '" style="fill:' + col + '"/>';
                });
            }
        });

        var zonas = '';
        for (var c = 0; c < n; c++) {
            zonas += '<rect data-i="' + c + '" x="' + redondeo(g.x0 + banda * c) + '" y="' + g.y1 + '" width="' + redondeo(banda) + '" height="' + g.alto + '" fill="transparent"/>';
        }

        var svg = '<svg class="hwg-svg" viewBox="0 0 ' + g.W + ' ' + g.H + '" width="' + g.W + '" height="' + g.H + '">' +
            g.ejes + etiquetasX(g, etiquetas, cx) +
            '<line class="hwg-guia" data-guia x1="0" x2="0" y1="' + g.y1 + '" y2="' + g.y0 + '" opacity="0"/>' +
            cuerpo + zonas + '</svg>';

        var m = marco(el, svg + leyenda(series) + tablaAccesible(opciones.titulo, etiquetas, series, formato), opciones);
        var largas = opciones.etiquetasLargas || etiquetas;
        var guia = m.svg.querySelector('[data-guia]');

        m.svg.addEventListener('mousemove', function (e) {
            var zona = e.target.closest ? e.target.closest('[data-i]') : null;
            if (!zona) { ocultarTip(m); guia.setAttribute('opacity', '0'); return; }
            var idx = Number(zona.getAttribute('data-i'));
            guia.setAttribute('x1', redondeo(cx(idx)));
            guia.setAttribute('x2', redondeo(cx(idx)));
            guia.setAttribute('opacity', '1');
            mostrarTip(m, tooltipFilas(largas[idx], series, idx, formato, false), e);
        });
        m.svg.addEventListener('mouseleave', function () {
            ocultarTip(m);
            guia.setAttribute('opacity', '0');
        });
    }

    function lineas(el, opciones) {
        montar(el, dibujarLineas, opciones);
    }

    // --------------------------------------------------------- barras horizontales

    function dibujarBarrasH(el, opciones) {
        var items = (opciones.items || []).map(function (it) {
            return { etiqueta: it.etiqueta, valor: Math.max(0, numero(it.valor)), color: it.color, texto: it.texto, detalle: it.detalle };
        });
        var formato = opciones.formato || formatoPorDefecto;

        if (!items.length || (!opciones.mostrarCeros && !items.some(function (it) { return it.valor > 0; }))) {
            vacio(el, opciones.vacio);
            el.__hwg = { dibujo: dibujarBarrasH, opciones: opciones, ancho: el.clientWidth || 0 };
            return;
        }

        var W = ancho(el);
        var fila = 32;
        var H = items.length * fila + 6;
        var maxLetras = Math.max(8, Math.min(26, Math.floor(W * 0.36 / 6.4)));
        var largo = 0;
        items.forEach(function (it) { largo = Math.max(largo, Math.min(maxLetras, String(it.etiqueta).length)); });
        var etiquetaAncho = Math.round(largo * 6.4 + 8);
        var textos = items.map(function (it) { return it.texto != null ? String(it.texto) : formato(it.valor); });
        var valorAncho = Math.round(Math.max.apply(null, textos.map(function (t) { return t.length; })) * 7.2 + 10);
        var x0 = etiquetaAncho + 6;
        var x1 = Math.max(x0 + 40, W - valorAncho);
        var maximo = opciones.maximo != null ? opciones.maximo : Math.max.apply(null, items.map(function (it) { return it.valor; }));
        maximo = maximo > 0 ? maximo : 1;

        var cuerpo = '';
        items.forEach(function (it, i) {
            var y = 3 + i * fila;
            var largoBarra = Math.max(it.valor > 0 ? 3 : 0, (it.valor / maximo) * (x1 - x0));
            cuerpo += '<text class="hwg-etiqueta" x="0" y="' + (y + 19) + '">' + esc(recortar(it.etiqueta, maxLetras)) + '</text>' +
                '<rect class="hwg-pista" x="' + x0 + '" y="' + (y + 7) + '" width="' + (x1 - x0) + '" height="14" rx="7"/>' +
                (largoBarra > 0 ? '<path class="hwg-barra" d="' + rectDerecha(x0, y + 7, largoBarra, 14, 7) + '" style="fill:' + color(it.color, 0) + '"/>' : '') +
                '<text class="hwg-valor" x="' + (x1 + 8) + '" y="' + (y + 19) + '">' + esc(textos[i]) + '</text>' +
                '<rect data-i="' + i + '" x="0" y="' + y + '" width="' + W + '" height="' + fila + '" fill="transparent"/>';
        });

        var svg = '<svg class="hwg-svg" viewBox="0 0 ' + W + ' ' + H + '" width="' + W + '" height="' + H + '">' + cuerpo + '</svg>';
        var tabla = tablaAccesible(opciones.titulo, items.map(function (it) { return it.etiqueta; }),
            [{ nombre: 'Valor', valores: items.map(function (it) { return it.valor; }) }], formato);
        var m = marco(el, svg + tabla, opciones);

        m.svg.addEventListener('mousemove', function (e) {
            var zona = e.target.closest ? e.target.closest('[data-i]') : null;
            if (!zona) { ocultarTip(m); return; }
            var it = items[Number(zona.getAttribute('data-i'))];
            var html = '<strong>' + esc(it.etiqueta) + '</strong><div class="hwg-tooltip-fila"><span class="hwg-muestra" style="background:' +
                color(it.color, 0) + '"></span>' + esc(it.texto != null ? it.texto : formato(it.valor)) + '</div>';
            if (it.detalle) { html += '<div>' + esc(it.detalle) + '</div>'; }
            mostrarTip(m, html, e);
        });
        m.svg.addEventListener('mouseleave', function () { ocultarTip(m); });
    }

    function barrasH(el, opciones) {
        montar(el, dibujarBarrasH, opciones);
    }

    // ------------------------------------------------------------------- rosca

    function arco(cx, cy, rExt, rInt, a0, a1) {
        var p = function (r, a) { return redondeo(cx + r * Math.cos(a)) + ' ' + redondeo(cy + r * Math.sin(a)); };
        var grande = a1 - a0 > Math.PI ? 1 : 0;
        return 'M' + p(rExt, a0) + 'A' + rExt + ' ' + rExt + ' 0 ' + grande + ' 1 ' + p(rExt, a1) +
            'L' + p(rInt, a1) + 'A' + rInt + ' ' + rInt + ' 0 ' + grande + ' 0 ' + p(rInt, a0) + 'Z';
    }

    function dibujarRosca(el, opciones) {
        var items = (opciones.items || []).map(function (it, i) {
            return { etiqueta: it.etiqueta, valor: Math.max(0, numero(it.valor)), color: it.color, indice: i };
        });
        var formato = opciones.formato || formatoPorDefecto;
        var total = items.reduce(function (a, it) { return a + it.valor; }, 0);

        if (!items.length || total <= 0) {
            vacio(el, opciones.vacio);
            el.__hwg = { dibujo: dibujarRosca, opciones: opciones, ancho: el.clientWidth || 0 };
            return;
        }

        var S = 190, c = S / 2, rExt = 88, rInt = 58;
        var cuerpo = '';
        var angulo = -Math.PI / 2;
        var activos = items.filter(function (it) { return it.valor > 0; });

        activos.forEach(function (it) {
            if (activos.length === 1) {
                cuerpo += '<circle class="hwg-porcion" data-i="' + it.indice + '" cx="' + c + '" cy="' + c + '" r="' + ((rExt + rInt) / 2) +
                    '" fill="none" stroke-width="' + (rExt - rInt) + '" style="stroke:' + color(it.color, it.indice) + '"/>';
                return;
            }
            var fin = angulo + (it.valor / total) * Math.PI * 2;
            cuerpo += '<path class="hwg-porcion" data-i="' + it.indice + '" d="' + arco(c, c, rExt, rInt, angulo, fin - 0.012) +
                '" style="fill:' + color(it.color, it.indice) + '"/>';
            angulo = fin;
        });

        var centro = opciones.centro || { valor: formato(total), texto: 'Total' };
        cuerpo += '<text class="hwg-centro-valor" x="' + c + '" y="' + (c + 6) + '" text-anchor="middle">' + esc(centro.valor) + '</text>' +
            '<text class="hwg-centro-texto" x="' + c + '" y="' + (c + 24) + '" text-anchor="middle">' + esc(centro.texto) + '</text>';

        var svg = '<svg class="hwg-svg" viewBox="0 0 ' + S + ' ' + S + '" width="' + S + '" height="' + S + '">' + cuerpo + '</svg>';
        var lista = '<ul class="hwg-leyenda">' + items.map(function (it) {
            var pct = total > 0 ? Math.round((it.valor / total) * 100) : 0;
            return '<li><span><span class="hwg-muestra" style="background:' + color(it.color, it.indice) + '"></span> ' + esc(it.etiqueta) +
                '</span><b>' + esc(formato(it.valor)) + ' · ' + pct + '%</b></li>';
        }).join('') + '</ul>';
        var tabla = tablaAccesible(opciones.titulo, items.map(function (it) { return it.etiqueta; }),
            [{ nombre: 'Valor', valores: items.map(function (it) { return it.valor; }) }], formato);

        var m = marco(el, '<div class="hwg-rosca-caja">' + svg + lista + '</div>' + tabla, opciones);

        m.svg.addEventListener('mousemove', function (e) {
            var zona = e.target.closest ? e.target.closest('[data-i]') : null;
            if (!zona) { ocultarTip(m); return; }
            var it = items[Number(zona.getAttribute('data-i'))];
            var pct = Math.round((it.valor / total) * 100);
            mostrarTip(m, '<strong>' + esc(it.etiqueta) + '</strong><div class="hwg-tooltip-fila"><span class="hwg-muestra" style="background:' +
                color(it.color, it.indice) + '"></span>' + esc(formato(it.valor)) + '<b>' + pct + '%</b></div>', e);
        });
        m.svg.addEventListener('mouseleave', function () { ocultarTip(m); });
    }

    function rosca(el, opciones) {
        montar(el, dibujarRosca, opciones);
    }

    // ----------------------------------------------------------------- general

    function redibujar(raiz) {
        var contenedores = (raiz || document).querySelectorAll('[data-grafico]');
        Array.prototype.forEach.call(contenedores, function (el) {
            if (el.__hwg) {
                dibujar(el);
            }
        });
    }

    // ------------------------------------------------- datos para impresión

    /**
     * Devuelve los datos del gráfico como tabla simple, para el formato «PDF para impresión»:
     *   { columnas: ['Período', 'Facturado', ...], filas: [['3 dic', '$10.00', ...]], total: [...]|null }
     * o null si el contenedor no tiene un gráfico con datos.
     */
    function datos(el) {
        var estado = el && el.__hwg;
        if (!estado || !estado.opciones) {
            return null;
        }

        var o = estado.opciones;
        var formato = o.formato || formatoPorDefecto;
        var dibujo = estado.dibujo;

        if (dibujo === dibujarBarras || dibujo === dibujarLineas) {
            var series = normalizarSeries(o);
            var etiquetas = o.etiquetasLargas || o.etiquetas || [];
            var apilado = dibujo === dibujarBarras && !!o.apilado && series.length > 1;
            var columnas = ['Período'].concat(series.map(function (s) { return s.nombre; }));
            if (apilado) { columnas.push('Total'); }

            var filas = [];
            var sumas = series.map(function () { return 0; });
            etiquetas.forEach(function (etiqueta, i) {
                var valores = series.map(function (s) { return numero(s.valores[i]); });
                if (!valores.some(function (v) { return v !== 0; })) { return; }
                valores.forEach(function (v, k) { sumas[k] += v; });
                var fila = [etiqueta].concat(valores.map(function (v) { return formato(v); }));
                if (apilado) { fila.push(formato(valores.reduce(function (a, v) { return a + v; }, 0))); }
                filas.push(fila);
            });

            if (!filas.length) { return null; }

            var total = null;
            if (dibujo === dibujarBarras && filas.length > 1) {
                total = ['Total'].concat(sumas.map(function (v) { return formato(v); }));
                if (apilado) { total.push(formato(sumas.reduce(function (a, v) { return a + v; }, 0))); }
            }

            return { columnas: columnas, filas: filas, total: total };
        }

        if (dibujo === dibujarBarrasH) {
            var items = (o.items || []).filter(function (it) { return numero(it.valor) > 0; });
            if (!items.length) { return null; }
            var conDetalle = items.some(function (it) { return it.detalle; });
            return {
                columnas: conDetalle ? ['Concepto', 'Valor', 'Detalle'] : ['Concepto', 'Valor'],
                filas: items.map(function (it) {
                    var fila = [it.etiqueta, it.texto != null ? String(it.texto) : formato(numero(it.valor))];
                    if (conDetalle) { fila.push(it.detalle || ''); }
                    return fila;
                }),
                total: null
            };
        }

        if (dibujo === dibujarRosca) {
            var partes = (o.items || []).filter(function (it) { return numero(it.valor) > 0; });
            var suma = partes.reduce(function (a, it) { return a + numero(it.valor); }, 0);
            if (!partes.length || !(suma > 0)) { return null; }
            return {
                columnas: ['Concepto', 'Valor', 'Porción'],
                filas: partes.map(function (it) {
                    return [it.etiqueta, formato(numero(it.valor)), Math.round((numero(it.valor) / suma) * 100) + ' %'];
                }),
                total: ['Total', formato(suma), '100 %']
            };
        }

        return null;
    }

    global.HWGraficos = {
        lineas: lineas,
        barras: barras,
        barrasH: barrasH,
        rosca: rosca,
        vacio: vacio,
        redibujar: redibujar,
        compacto: compacto,
        datos: datos
    };
})(window);
