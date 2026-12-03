/*
 * HealthWare · Dashboard de recepción
 * Archivo: public/js/dashboard/recepcionista.js
 * Vista: resources/views/dashboards/recepcionista.blade.php
 */
(function () {
    'use strict';

    var U = HWDashboard.util;
    var G = HWGraficos;
    var P = HWPaneles;

    function indicadores(ctx) {
        var s = ctx.datos.series;
        var a = ctx.datos.actual;
        var agenda = P.contarAgenda(ctx, a.agenda);

        ctx.kpi('hoy', {
            valor: U.entero(agenda.hoy),
            delta: null,
            detalle: agenda.hoy === 0 ? 'Sin citas hoy' : U.entero(agenda.hoyPendientes) + ' por atender'
        });

        var refs = P.referenciasPorPrioridad(a.referencias_pendientes);
        ctx.kpi('referencias', {
            valor: U.entero(refs.total),
            delta: null,
            detalle: refs.total === 0 ? 'Nada por programar' : refs.urgente + P.plural(refs.urgente, ' urgente', ' urgentes') +
                (refs.masAntigua ? ' · la más antigua del ' + U.dmy(refs.masAntigua) : '')
        });

        var h = a.resumen_hospitalario;
        var total = h ? P.numero(h.camillas_totales) : 0;
        ctx.kpi('camillas', {
            valor: total > 0 ? U.entero(h.camillas_disponibles) : '—',
            delta: null,
            detalle: total > 0 ? 'de ' + total + ' camillas · ' + P.numero(h.emergencias_activas) + ' en emergencia' : 'Sin camillas registradas'
        });

        P.kpiCitas(ctx, s.citas_por_dia);

        var nuevos = function (f) { return f.total; };
        var nuevosAct = ctx.sumar(s.pacientes_nuevos_por_dia, nuevos);
        ctx.kpi('nuevos', {
            valor: U.entero(nuevosAct),
            delta: U.variacion(nuevosAct, ctx.sumarPrevio(s.pacientes_nuevos_por_dia, nuevos)),
            detalle: P.plural(nuevosAct, 'paciente registrado', 'pacientes registrados')
        });

        P.kpiInasistencia(ctx, s.citas_por_dia);
    }

    function atencion(ctx) {
        var d = ctx.datos;
        var a = d.actual;
        var enlaces = d.enlaces || {};
        var refs = P.referenciasPorPrioridad(a.referencias_pendientes);
        var h = a.resumen_hospitalario || {};
        var agenda = P.contarAgenda(ctx, a.agenda);

        P.listaAtencion(ctx, [
            { n: refs.urgente, nivel: 'alto', texto: 'Referencias urgentes por programar', nota: 'Deles fecha de cita cuanto antes', enlace: enlaces.referencias },
            { n: P.numero(h.camillas_totales) > 0 && P.numero(h.camillas_disponibles) === 0 ? 1 : 0, nivel: 'alto', texto: 'No quedan camillas disponibles', nota: 'Consulte con el médico antes de nuevos ingresos', enlace: enlaces.camillas },
            { n: refs.total - refs.urgente, nivel: 'medio', texto: 'Otras referencias por programar', nota: 'Prioritarias y normales pendientes', enlace: enlaces.referencias },
            { n: P.numero(h.emergencias_activas), nivel: 'medio', texto: 'Emergencias activas', nota: 'Pacientes atendidos en emergencia ahora', enlace: enlaces.ingresos },
            { n: agenda.hoyPendientes, nivel: 'info', texto: 'Citas de hoy por atender', nota: 'Programadas o reprogramadas', enlace: enlaces.citas }
        ]);
    }

    function graficos(ctx) {
        var s = ctx.datos.series;
        var a = ctx.datos.actual;

        P.agendaDeHoy(ctx, a.agenda, { mostrarDoctor: true });
        P.graficoProximosDias(ctx, a.agenda);
        P.graficoCitasEstado(ctx, s.citas_por_dia);
        P.graficoDemanda(ctx);
        P.graficoOcupacionSalas(ctx, 'libres');

        var b = ctx.buckets;
        G.barras(ctx.grafico('pacientes_nuevos'), {
            titulo: 'Pacientes nuevos',
            etiquetas: b.etiquetas,
            etiquetasLargas: b.largas,
            formato: U.entero,
            vacio: 'No se registraron pacientes nuevos en el período',
            series: [{ nombre: 'Pacientes nuevos', color: 7, valores: ctx.serie(s.pacientes_nuevos_por_dia, function (f) { return f.total; }) }]
        });
    }

    HWDashboard.iniciar({
        raiz: document.querySelector('[data-dashboard]'),
        nombrePdf: 'Panel_Recepcion',
        renderizar: function (ctx) {
            indicadores(ctx);
            atencion(ctx);
            graficos(ctx);
        }
    });
})();
