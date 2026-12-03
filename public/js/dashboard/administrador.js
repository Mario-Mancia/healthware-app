/*
 * HealthWare · Dashboard del administrador
 * Archivo: public/js/dashboard/administrador.js
 * Vista: resources/views/dashboards/administrador.blade.php
 *
 * Toda la lógica vive aquí y en hw-paneles.js: el servidor entrega las series diarias de
 * las vistas de MySQL y este archivo las filtra por período, calcula los indicadores y
 * dibuja los gráficos SVG. Cambiar el período no hace ninguna petición al servidor.
 */
(function () {
    'use strict';

    var U = HWDashboard.util;
    var G = HWGraficos;
    var P = HWPaneles;

    function colorUsuario(nombre, indice) {
        var n = P.normalizar(nombre);
        if (n.indexOf('inactiv') === 0) { return 8; }
        if (n.indexOf('activ') === 0) { return 2; }
        if (/bloque|suspend|baja/.test(n)) { return 4; }
        if (/pendiente|nuevo/.test(n)) { return 3; }
        return [1, 5, 6, 7][indice % 4];
    }

    function indicadores(ctx) {
        var s = ctx.datos.series;
        var a = ctx.datos.actual;

        P.kpiCitas(ctx, s.citas_por_dia);
        P.kpiInasistencia(ctx, s.citas_por_dia);
        P.kpiCobrado(ctx, P.kpiFacturado(ctx));
        P.kpiSaldo(ctx);

        var h = a.resumen_hospitalario;
        var totalCamillas = h ? P.numero(h.camillas_totales) : 0;
        var ocupadas = h ? P.numero(h.camillas_ocupadas) : 0;
        ctx.kpi('ocupacion', {
            valor: totalCamillas > 0 ? U.porcentaje((ocupadas / totalCamillas) * 100, 0) : '—',
            delta: null,
            detalle: totalCamillas > 0
                ? ocupadas + ' de ' + totalCamillas + ' camillas · ' + (h ? P.numero(h.emergencias_activas) : 0) + ' en emergencia'
                : 'Sin camillas registradas'
        });
    }

    function atencion(ctx) {
        var d = ctx.datos;
        var a = d.actual;
        var enlaces = d.enlaces || {};
        var at = a.atencion || {};
        var limite = P.numero(d.dias_estancia_prolongada) || 7;

        var prolongadas = (a.ingresos_activos || []).filter(function (i) { return P.numero(i.dias_estancia) >= limite; }).length;
        var rechazados = ctx.sumar(d.series.pagos_por_dia, function (f) { return f.estado === 'rechazado' ? f.pagos : 0; });
        var viejas = (a.cartera_por_tramo || []).filter(function (r) { return P.numero(r.orden) === 3; })[0];

        P.listaAtencion(ctx, [
            { n: P.numero(at.accesos_sin_revisar), nivel: 'alto', texto: 'Accesos excepcionales sin revisar', nota: 'Acceso a expedientes fuera de la relación asistencial', enlace: enlaces.accesos_excepcionales },
            { n: P.numero(at.referencias_urgentes), nivel: 'alto', texto: 'Referencias urgentes pendientes', nota: 'Sin aceptar por el médico destino', enlace: enlaces.referencias },
            { n: viejas ? P.numero(viejas.facturas) : 0, nivel: 'alto', texto: 'Facturas con más de 60 días sin cobrar', nota: viejas ? U.dinero(viejas.saldo) + ' en saldo' : '', enlace: enlaces.facturas },
            { n: P.numero(at.tickets_sin_tomar), nivel: 'medio', texto: 'Tickets de soporte sin tomar', nota: P.numero(at.tickets_activos) + ' abiertos o en proceso', enlace: enlaces.tickets },
            { n: prolongadas, nivel: 'medio', texto: 'Estancias prolongadas', nota: limite + ' días o más hospitalizados', enlace: enlaces.ingresos },
            { n: rechazados, nivel: 'medio', texto: 'Pagos rechazados en el período', nota: 'Tarjetas rechazadas por el procesador', enlace: enlaces.pagos }
        ]);
    }

    function graficos(ctx) {
        var s = ctx.datos.series;
        var a = ctx.datos.actual;
        var b = ctx.buckets;
        var etiquetas = { etiquetas: b.etiquetas, etiquetasLargas: b.largas };

        P.graficoCitasEstado(ctx, s.citas_por_dia);
        P.graficoFacturadoCobrado(ctx);
        P.graficoCartera(ctx);
        P.graficoServicios(ctx);
        P.graficoMetodosPago(ctx);

        // Ingresos hospitalarios por tipo
        var porTipo = function (tipo) {
            return ctx.serie(s.ingresos_por_dia, function (f) { return f.tipo_ingreso === tipo ? f.total : 0; });
        };
        G.barras(ctx.grafico('ingresos_tipo'), Object.assign({}, etiquetas, {
            titulo: 'Ingresos hospitalarios por tipo',
            apilado: true,
            formato: U.entero,
            vacio: 'No hubo ingresos hospitalarios en el período',
            series: [
                { nombre: 'Emergencia', color: 4, valores: porTipo('emergencia') },
                { nombre: 'Observación', color: 3, valores: porTipo('observacion') },
                { nombre: 'Hospitalización', color: 1, valores: porTipo('hospitalizacion') }
            ]
        }));

        var altas = ctx.sumar(s.altas_por_dia, function (f) { return f.altas; });
        var diasEstancia = ctx.sumar(s.altas_por_dia, function (f) { return f.dias_estancia; });
        var resumen = a.resumen_hospitalario || {};
        var notaHosp = P.nota(ctx, 'hospitalizacion');
        if (notaHosp) {
            notaHosp.innerHTML =
                '<span>Altas: <strong>' + U.entero(altas) + '</strong></span>' +
                '<span>Estancia promedio: <strong>' + (altas > 0 ? U.decimal(diasEstancia / altas, 1) + ' días' : '—') + '</strong></span>' +
                '<span>Hospitalizados ahora: <strong>' + U.entero(P.numero(resumen.ingresos_activos)) + '</strong></span>';
        }

        P.graficoOcupacionSalas(ctx);
        P.graficoDemanda(ctx);

        var nuevos = ctx.sumar(s.pacientes_nuevos_por_dia, function (f) { return f.total; });
        var notaDemanda = P.nota(ctx, 'demanda');
        if (notaDemanda) {
            notaDemanda.innerHTML = '<span>Pacientes nuevos en el período: <strong>' + U.entero(nuevos) + '</strong></span>';
        }

        // Usuarios por estado (actual)
        var usuarios = (a.usuarios_por_estado || []).map(function (u, i) {
            return { etiqueta: u.nombre_estado, valor: P.numero(u.total_usuarios), color: colorUsuario(u.nombre_estado, i) };
        });
        var totalUsuarios = usuarios.reduce(function (t, u) { return t + u.valor; }, 0);
        G.rosca(ctx.grafico('usuarios'), {
            titulo: 'Usuarios por estado',
            vacio: 'No hay usuarios registrados',
            formato: U.entero,
            centro: { valor: U.entero(totalUsuarios), texto: 'Usuarios' },
            items: usuarios
        });
    }

    HWDashboard.iniciar({
        raiz: document.querySelector('[data-dashboard]'),
        nombrePdf: 'Panel_Administrador',
        renderizar: function (ctx) {
            indicadores(ctx);
            atencion(ctx);
            graficos(ctx);
        }
    });
})();
