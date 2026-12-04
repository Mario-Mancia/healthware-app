/*
 * HealthWare · Dashboard del médico
 * Archivo: public/js/dashboard/medico.js
 * Vista: resources/views/dashboards/medico.blade.php
 *
 * El servidor entrega solo la agenda, los ingresos y las referencias del propio médico.
 */
(function () {
    'use strict';

    var U = HWDashboard.util;
    var G = HWGraficos;
    var P = HWPaneles;

    function indicadores(ctx) {
        var d = ctx.datos;
        var a = d.actual;
        var citas = d.series.citas_por_dia;
        var agenda = P.contarAgenda(ctx, a.agenda);
        var limite = P.numero(d.dias_estancia_prolongada) || 7;

        ctx.kpi('hoy', {
            valor: U.entero(agenda.hoy),
            delta: null,
            detalle: agenda.hoy === 0 ? 'Sin citas hoy' : U.entero(agenda.hoyPendientes) + P.plural(agenda.hoyPendientes, ' por atender', ' por atender')
        });

        ctx.kpi('semana', {
            valor: U.entero(agenda.semana),
            delta: null,
            detalle: 'Hoy y los próximos 6 días'
        });

        var atendidas = function (f) { return f.estado === 'completada' ? f.total : 0; };
        var atendidasAct = ctx.sumar(citas, atendidas);
        ctx.kpi('atendidas', {
            valor: U.entero(atendidasAct),
            delta: U.variacion(atendidasAct, ctx.sumarPrevio(citas, atendidas)),
            detalle: P.plural(atendidasAct, 'cita completada', 'citas completadas')
        });

        P.kpiInasistencia(ctx, citas);

        var activos = a.ingresos_activos || [];
        var emergencias = activos.filter(function (i) { return i.tipo_ingreso === 'emergencia'; }).length;
        var prolongados = activos.filter(function (i) { return P.numero(i.dias_estancia) >= limite; }).length;
        ctx.kpi('hospitalizados', {
            valor: U.entero(activos.length),
            delta: null,
            detalle: activos.length === 0 ? 'Sin pacientes ingresados' :
                emergencias + ' en emergencia · ' + prolongados + P.plural(prolongados, ' estancia prolongada', ' estancias prolongadas')
        });

        var recibidas = P.referenciasPorPrioridad(a.referencias_recibidas);
        ctx.kpi('referencias', {
            valor: U.entero(recibidas.total),
            delta: null,
            detalle: recibidas.total === 0 ? 'Sin referencias pendientes' : recibidas.urgente + P.plural(recibidas.urgente, ' urgente', ' urgentes')
        });
    }

    function atencion(ctx) {
        var d = ctx.datos;
        var a = d.actual;
        var enlaces = d.enlaces || {};
        var limite = P.numero(d.dias_estancia_prolongada) || 7;
        var recibidas = P.referenciasPorPrioridad(a.referencias_recibidas);
        var enviadas = P.referenciasPorPrioridad(a.referencias_enviadas);
        var agenda = P.contarAgenda(ctx, a.agenda);
        var prolongados = (a.ingresos_activos || []).filter(function (i) { return P.numero(i.dias_estancia) >= limite; }).length;

        P.listaAtencion(ctx, [
            { n: recibidas.urgente, nivel: 'alto', texto: 'Referencias urgentes recibidas', nota: 'Esperan su respuesta', enlace: enlaces.referencias },
            { n: recibidas.total - recibidas.urgente, nivel: 'medio', texto: 'Otras referencias recibidas', nota: 'Prioritarias y normales pendientes', enlace: enlaces.referencias },
            { n: prolongados, nivel: 'medio', texto: 'Estancias prolongadas', nota: limite + ' días o más hospitalizados', enlace: enlaces.ingresos },
            { n: agenda.hoyPendientes, nivel: 'info', texto: 'Citas de hoy por atender', nota: 'Programadas o reprogramadas', enlace: enlaces.citas },
            { n: enviadas.total, nivel: 'info', texto: 'Referencias enviadas sin programar', nota: 'Aún esperan que recepción les dé fecha', enlace: enlaces.referencias }
        ]);
    }

    function graficos(ctx) {
        var a = ctx.datos.actual;
        var limite = P.numero(ctx.datos.dias_estancia_prolongada) || 7;

        P.agendaDeHoy(ctx, a.agenda, { mostrarDoctor: false });
        P.graficoProximosDias(ctx, a.agenda);
        P.graficoCitasEstado(ctx, ctx.datos.series.citas_por_dia);

        var activos = (a.ingresos_activos || []).slice(0, 8);
        var maximo = Math.max.apply(null, [limite].concat(activos.map(function (i) { return P.numero(i.dias_estancia); })));
        G.barrasH(ctx.grafico('mis_ingresos'), {
            titulo: 'Mis pacientes ingresados',
            vacio: 'No tiene pacientes ingresados',
            maximo: maximo,
            mostrarCeros: true,
            items: activos.map(function (i) {
                var dias = P.numero(i.dias_estancia);
                return {
                    etiqueta: i.numero_ingreso + (i.codigo_camilla ? ' · ' + i.codigo_camilla : ''),
                    valor: dias,
                    color: dias >= limite ? 'var(--hw-c4)' : (i.tipo_ingreso === 'emergencia' ? 'var(--hw-c3)' : 'var(--hw-c5)'),
                    texto: dias * 24 < 1 ? 'Recién ingresado' : (dias < 1 ? Math.round(dias * 24) + ' h' : U.decimal(dias, 1) + ' días'),
                    detalle: (i.tipo_ingreso || '') + (i.sala ? ' · ' + i.sala : '')
                };
            })
        });
    }

    HWDashboard.iniciar({
        raiz: document.querySelector('[data-dashboard]'),
        nombrePdf: 'Panel_Medico',
        renderizar: function (ctx) {
            indicadores(ctx);
            atencion(ctx);
            graficos(ctx);
        }
    });
})();
