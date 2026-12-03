/*
 * HealthWare · Paneles y gráficos compartidos de los dashboards
 * Archivo: public/js/dashboard/hw-paneles.js
 *
 * Funciones que usan varios roles (citas, inasistencia, facturación, cartera, ocupación,
 * lista «Requiere atención», agenda...). Cada una recibe el contexto de HWDashboard
 * (ctx) y rellena su indicador o gráfico. Se carga después de hw-graficos.js y
 * hw-dashboard.js y antes del archivo de cada rol.
 */
(function (global) {
    'use strict';

    var U = global.HWDashboard.util;
    var G = global.HWGraficos;

    // Estados de cita; 'reprogramada' sigue siendo una cita pendiente.
    var CITA_COMPLETADA = 'completada';
    var CITA_NO_ASISTIO = 'no_asistio';
    var CITA_CANCELADA = 'cancelada';
    var CITAS_PENDIENTES = ['programada', 'reprogramada'];

    function numero(v) { return Number(v) || 0; }

    function normalizar(texto) {
        return String(texto || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    }

    function escapar(texto) {
        return String(texto == null ? '' : texto).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function nota(ctx, clave) {
        return ctx.raiz.querySelector('[data-nota="' + clave + '"]');
    }

    function plural(n, singular, plural) {
        return n === 1 ? singular : plural;
    }

    function etiquetasDe(ctx) {
        return { etiquetas: ctx.buckets.etiquetas, etiquetasLargas: ctx.buckets.largas };
    }

    // ------------------------------------------------------------- indicadores

    /** Citas agendadas en el período (sin canceladas), con variación y canceladas. */
    function kpiCitas(ctx, filas, clave) {
        var citas = function (f) { return f.estado === CITA_CANCELADA ? 0 : f.total; };
        var actual = ctx.sumar(filas, citas);
        var previo = ctx.sumarPrevio(filas, citas);
        var canceladas = ctx.sumar(filas, function (f) { return f.estado === CITA_CANCELADA ? f.total : 0; });
        ctx.kpi(clave || 'citas', {
            valor: U.entero(actual),
            delta: U.variacion(actual, previo),
            detalle: U.entero(canceladas) + plural(canceladas, ' cancelada', ' canceladas')
        });
    }

    /** Inasistencia = no asistió / (completadas + no asistió); la variación va en puntos. */
    function kpiInasistencia(ctx, filas, clave) {
        var tasa = function (desde) {
            var no = desde(function (f) { return f.estado === CITA_NO_ASISTIO ? f.total : 0; });
            var ok = desde(function (f) { return f.estado === CITA_COMPLETADA ? f.total : 0; });
            return { no: no, base: no + ok, pct: no + ok > 0 ? (no / (no + ok)) * 100 : null };
        };
        var actual = tasa(function (fn) { return ctx.sumar(filas, fn); });
        var previo = ctx.comparacion ? tasa(function (fn) { return ctx.sumarPrevio(filas, fn); }) : null;
        ctx.kpi(clave || 'inasistencia', {
            valor: actual.pct == null ? '—' : U.porcentaje(actual.pct),
            delta: actual.pct != null && previo && previo.pct != null ? actual.pct - previo.pct : null,
            unidad: 'pts',
            mejorSiSube: false,
            detalle: actual.base > 0 ? U.entero(actual.no) + ' de ' + U.entero(actual.base) + ' citas cerradas' : 'Sin citas cerradas'
        });
    }

    /** Facturado del período (vista_facturacion_por_dia). */
    function kpiFacturado(ctx, clave) {
        var s = ctx.datos.series.facturacion_por_dia;
        var total = function (f) { return f.total_facturado; };
        var actual = ctx.sumar(s, total);
        var facturas = ctx.sumar(s, function (f) { return f.facturas; });
        ctx.kpi(clave || 'facturado', {
            valor: U.dinero(actual),
            delta: U.variacion(actual, ctx.sumarPrevio(s, total)),
            detalle: U.entero(facturas) + plural(facturas, ' factura', ' facturas')
        });
        return actual;
    }

    function cobradoDe(f) { return f.estado === 'aprobado' ? f.monto : 0; }

    /** Cobrado del período = pagos aprobados. */
    function kpiCobrado(ctx, facturado, clave) {
        var s = ctx.datos.series.pagos_por_dia;
        var actual = ctx.sumar(s, cobradoDe);
        ctx.kpi(clave || 'cobrado', {
            valor: U.dinero(actual),
            delta: U.variacion(actual, ctx.sumarPrevio(s, cobradoDe)),
            detalle: facturado > 0 ? U.porcentaje((actual / facturado) * 100, 0) + ' de lo facturado' : 'Pagos aprobados'
        });
    }

    /** Saldo por cobrar de hoy (no depende del período). */
    function kpiSaldo(ctx, clave) {
        var tramos = ctx.datos.actual.cartera_por_tramo || [];
        var saldo = tramos.reduce(function (t, r) { return t + numero(r.saldo); }, 0);
        var facturas = tramos.reduce(function (t, r) { return t + numero(r.facturas); }, 0);
        var viejas = tramos.filter(function (r) { return numero(r.orden) === 3; })[0];
        ctx.kpi(clave || 'saldo', {
            valor: U.dinero(saldo),
            delta: null,
            detalle: U.entero(facturas) + plural(facturas, ' factura', ' facturas') +
                (viejas && numero(viejas.saldo) > 0 ? ' · ' + U.dinero(viejas.saldo) + ' con más de 60 días' : '')
        });
    }

    // --------------------------------------------------------- requiere atención

    /**
     * Pinta la lista «Requiere atención» con los renglones que tengan n > 0.
     * items: [{ n, nivel: 'alto'|'medio'|'info', texto, nota, enlace }]
     */
    function listaAtencion(ctx, items) {
        var contenedor = ctx.grafico('atencion');
        if (!contenedor) { return; }

        var pendientes = items.filter(function (p) { return p.n > 0; });

        if (!pendientes.length) {
            contenedor.innerHTML = '<div class="hw-atencion-ok"><span class="material-symbols-outlined" aria-hidden="true">task_alt</span>' +
                '<strong>Todo al día</strong><span>No hay pendientes que requieran atención.</span></div>';
            return;
        }

        contenedor.innerHTML = '<ul class="hw-atencion-lista">' + pendientes.map(function (p) {
            var contenido = '<span class="hw-atencion-numero">' + U.entero(p.n) + '</span>' +
                '<span class="hw-atencion-texto">' + escapar(p.texto) + (p.nota ? '<small>' + escapar(p.nota) + '</small>' : '') + '</span>' +
                (p.enlace ? '<span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>' : '');
            return '<li>' + (p.enlace
                ? '<a class="hw-atencion-item nivel-' + p.nivel + '" href="' + escapar(p.enlace) + '">' + contenido + '</a>'
                : '<div class="hw-atencion-item nivel-' + p.nivel + '">' + contenido + '</div>') + '</li>';
        }).join('') + '</ul>';
    }

    /** Suma de referencias pendientes por prioridad (filas de vista_referencias_resumen). */
    function referenciasPorPrioridad(filas) {
        var r = { urgente: 0, prioritaria: 0, normal: 0, total: 0, masAntigua: null };
        (filas || []).forEach(function (f) {
            var n = numero(f.total);
            r[f.prioridad] = (r[f.prioridad] || 0) + n;
            r.total += n;
            if (f.mas_antigua && (!r.masAntigua || String(f.mas_antigua) < r.masAntigua)) { r.masAntigua = String(f.mas_antigua).slice(0, 10); }
        });
        return r;
    }

    // ------------------------------------------------------------------ gráficos

    function graficoCitasEstado(ctx, filas) {
        var porEstado = function (estados) {
            return ctx.serie(filas, function (f) { return estados.indexOf(f.estado) >= 0 ? f.total : 0; });
        };
        G.barras(ctx.grafico('citas_estado'), Object.assign({}, etiquetasDe(ctx), {
            titulo: 'Citas por estado',
            apilado: true,
            formato: U.entero,
            vacio: 'No hay citas en el período seleccionado',
            series: [
                { nombre: 'Completadas', color: 2, valores: porEstado([CITA_COMPLETADA]) },
                { nombre: 'Programadas', color: 1, valores: porEstado(CITAS_PENDIENTES) },
                { nombre: 'No asistió', color: 3, valores: porEstado([CITA_NO_ASISTIO]) },
                { nombre: 'Canceladas', color: 4, valores: porEstado([CITA_CANCELADA]) }
            ]
        }));
    }

    function graficoFacturadoCobrado(ctx) {
        var s = ctx.datos.series;
        G.barras(ctx.grafico('facturado_cobrado'), Object.assign({}, etiquetasDe(ctx), {
            titulo: 'Facturado frente a cobrado',
            formato: U.dinero,
            formatoEje: function (v) { return '$' + G.compacto(v); },
            vacio: 'No hay facturas ni pagos en el período seleccionado',
            series: [
                { nombre: 'Facturado', color: 1, valores: ctx.serie(s.facturacion_por_dia, function (f) { return f.total_facturado; }) },
                { nombre: 'Cobrado', color: 2, valores: ctx.serie(s.pagos_por_dia, cobradoDe) }
            ]
        }));
    }

    function graficoCartera(ctx) {
        var colorTramo = { 1: 'var(--hw-c2)', 2: 'var(--hw-c3)', 3: 'var(--hw-c4)' };
        var tramos = {};
        (ctx.datos.actual.cartera_por_tramo || []).forEach(function (t) { tramos[numero(t.orden)] = t; });
        G.barrasH(ctx.grafico('cartera'), {
            titulo: 'Saldo por cobrar según antigüedad',
            vacio: 'No hay saldo pendiente de cobro',
            formato: U.dinero,
            items: [
                { orden: 1, etiqueta: '0-30 días' }, { orden: 2, etiqueta: '31-60 días' }, { orden: 3, etiqueta: 'Más de 60 días' }
            ].map(function (t) {
                var fila = tramos[t.orden];
                return {
                    etiqueta: t.etiqueta,
                    valor: fila ? numero(fila.saldo) : 0,
                    color: colorTramo[t.orden],
                    detalle: (fila ? U.entero(fila.facturas) : 0) + ' facturas'
                };
            })
        });
    }

    function graficoServicios(ctx) {
        var s = ctx.datos.series.servicios_por_dia;
        var servicios = ctx.agrupar(s, function (f) { return f.id_servicio; },
            function (f) { return f.monto; }, function (f) { return f.servicio; }).slice(0, 6);
        var cantidadPor = {};
        ctx.agrupar(s, function (f) { return f.id_servicio; }, function (f) { return f.cantidad; })
            .forEach(function (c) { cantidadPor[c.clave] = c.valor; });
        G.barrasH(ctx.grafico('servicios'), {
            titulo: 'Servicios más facturados',
            vacio: 'No se facturaron servicios en el período',
            formato: U.dinero,
            items: servicios.map(function (x) {
                return { etiqueta: x.nombre, valor: x.valor, color: 1, detalle: U.entero(cantidadPor[x.clave]) + ' unidades' };
            })
        });
    }

    function graficoMetodosPago(ctx) {
        var s = ctx.datos.series.pagos_por_dia;
        var metodo = function (clave) {
            return ctx.sumar(s, function (f) { return f.estado === 'aprobado' && f.metodo_pago === clave ? f.monto : 0; });
        };
        var efectivo = metodo('efectivo');
        var tarjeta = metodo('tarjeta');
        G.rosca(ctx.grafico('metodos_pago'), {
            titulo: 'Cobrado por método de pago',
            vacio: 'No hay pagos aprobados en el período',
            formato: U.dinero,
            centro: { valor: U.dineroCorto(efectivo + tarjeta), texto: 'Cobrado' },
            items: [
                { etiqueta: 'Efectivo', valor: efectivo, color: 2 },
                { etiqueta: 'Tarjeta', valor: tarjeta, color: 5 }
            ]
        });
    }

    function graficoOcupacionSalas(ctx, modo) {
        var salas = (ctx.datos.actual.ocupacion_por_sala || []).filter(function (x) {
            return numero(x.activa) === 1 && numero(x.total_camillas) > 0;
        });
        G.barrasH(ctx.grafico('ocupacion_salas'), {
            titulo: 'Ocupación por sala',
            vacio: 'No hay salas con camillas registradas',
            maximo: 100,
            items: salas.map(function (x) {
                var pct = numero(x.porcentaje_ocupacion);
                var libres = numero(x.camillas_disponibles);
                return {
                    etiqueta: x.sala,
                    valor: pct,
                    color: pct >= 90 ? 'var(--hw-c4)' : (pct >= 70 ? 'var(--hw-c3)' : 'var(--hw-c2)'),
                    texto: modo === 'libres'
                        ? libres + (libres === 1 ? ' libre' : ' libres') + ' de ' + numero(x.total_camillas)
                        : numero(x.camillas_ocupadas) + '/' + numero(x.total_camillas) + ' · ' + U.decimal(pct, 0) + '%',
                    detalle: x.tipo_sala
                };
            })
        });
    }

    /** Las seis especialidades con más citas del período (sin canceladas). */
    function graficoDemanda(ctx) {
        var demanda = ctx.agrupar(ctx.datos.series.citas_por_especialidad_dia, function (f) { return f.id_especialidad; },
            function (f) { return f.estado === CITA_CANCELADA ? 0 : f.total; }, function (f) { return f.especialidad; }).slice(0, 6);
        G.barrasH(ctx.grafico('demanda'), {
            titulo: 'Citas por especialidad',
            vacio: 'No hay citas en el período seleccionado',
            formato: U.entero,
            items: demanda.map(function (x) { return { etiqueta: x.nombre, valor: x.valor, color: 5 }; })
        });
    }

    /** Citas de los próximos 14 días (agenda, sin canceladas), una barra por día. */
    function graficoProximosDias(ctx, agenda) {
        var hoy = ctx.datos.hoy;
        var claves = [], etiquetas = [], largas = [];
        for (var i = 0; i < 14; i++) {
            var iso = U.sumarDias(hoy, i);
            claves.push(iso);
            etiquetas.push(U.diaCorto(iso));
            largas.push(U.diaLargo(iso));
        }
        var valores = claves.map(function (c) {
            return (agenda || []).reduce(function (t, f) { return t + (String(f.fecha_cita).slice(0, 10) === c ? 1 : 0); }, 0);
        });
        G.barras(ctx.grafico('proximos'), {
            titulo: 'Citas de los próximos 14 días',
            etiquetas: etiquetas,
            etiquetasLargas: largas,
            formato: U.entero,
            vacio: 'No hay citas programadas en los próximos 14 días',
            series: [{ nombre: 'Citas', color: 1, valores: valores }]
        });
    }

    // -------------------------------------------------------------------- agenda

    var ETIQUETA_ESTADO = {
        programada: 'Programada',
        reprogramada: 'Reprogramada',
        completada: 'Completada',
        no_asistio: 'No asistió'
    };

    /**
     * Lista de las citas de hoy. opciones.mostrarDoctor agrega médico y especialidad;
     * opciones.enlace es la pantalla de citas (para «y N más»).
     */
    function agendaDeHoy(ctx, agenda, opciones) {
        var contenedor = ctx.grafico('agenda');
        if (!contenedor) { return; }
        opciones = opciones || {};

        var hoy = ctx.datos.hoy;
        var filas = (agenda || []).filter(function (f) { return String(f.fecha_cita).slice(0, 10) === hoy; });
        var maximo = opciones.maximo || 10;

        if (!filas.length) {
            contenedor.innerHTML = '<div class="hwg-vacio"><span class="material-symbols-outlined" aria-hidden="true">event_available</span>' +
                '<span>No hay citas para hoy</span></div>';
            return;
        }

        var html = '<ul class="hw-agenda-lista">' + filas.slice(0, maximo).map(function (f) {
            var estado = String(f.estado);
            var detalle = opciones.mostrarDoctor ? escapar(f.doctor) + ' · ' + escapar(f.especialidad) : escapar(f.especialidad || '');
            return '<li class="hw-agenda-item">' +
                '<span class="hw-agenda-hora">' + escapar(String(f.hora_inicio).slice(0, 5)) + '</span>' +
                '<span class="hw-agenda-texto">' + escapar(f.paciente) + (detalle ? '<small>' + detalle + '</small>' : '') + '</span>' +
                '<span class="hw-agenda-estado estado-' + escapar(estado) + '">' + escapar(ETIQUETA_ESTADO[estado] || estado) + '</span></li>';
        }).join('') + '</ul>';

        if (filas.length > maximo) {
            var resto = filas.length - maximo;
            var enlace = ctx.datos.enlaces && ctx.datos.enlaces.citas;
            html += '<p class="hw-agenda-mas">' + (enlace
                ? '<a href="' + escapar(enlace) + '">Y ' + resto + plural(resto, ' cita más', ' citas más') + ' · ver todas</a>'
                : 'Y ' + resto + plural(resto, ' cita más', ' citas más')) + '</p>';
        }

        contenedor.innerHTML = html;
    }

    /** Citas de hoy y de los próximos 7 días (incluye hoy), sin canceladas. */
    function contarAgenda(ctx, agenda) {
        var hoy = ctx.datos.hoy;
        var fin = U.sumarDias(hoy, 6);
        var r = { hoy: 0, hoyPendientes: 0, semana: 0 };
        (agenda || []).forEach(function (f) {
            var d = String(f.fecha_cita).slice(0, 10);
            if (d === hoy) {
                r.hoy++;
                if (CITAS_PENDIENTES.indexOf(f.estado) >= 0) { r.hoyPendientes++; }
            }
            if (d >= hoy && d <= fin) { r.semana++; }
        });
        return r;
    }

    global.HWPaneles = {
        numero: numero,
        normalizar: normalizar,
        escapar: escapar,
        nota: nota,
        plural: plural,
        kpiCitas: kpiCitas,
        kpiInasistencia: kpiInasistencia,
        kpiFacturado: kpiFacturado,
        kpiCobrado: kpiCobrado,
        kpiSaldo: kpiSaldo,
        listaAtencion: listaAtencion,
        referenciasPorPrioridad: referenciasPorPrioridad,
        graficoCitasEstado: graficoCitasEstado,
        graficoFacturadoCobrado: graficoFacturadoCobrado,
        graficoCartera: graficoCartera,
        graficoServicios: graficoServicios,
        graficoMetodosPago: graficoMetodosPago,
        graficoOcupacionSalas: graficoOcupacionSalas,
        graficoDemanda: graficoDemanda,
        graficoProximosDias: graficoProximosDias,
        agendaDeHoy: agendaDeHoy,
        contarAgenda: contarAgenda,
        cobradoDe: cobradoDe
    };
})(window);
