/*
 * HealthWare · Dashboard del contador
 * Archivo: public/js/dashboard/contador.js
 * Vista: resources/views/dashboards/contador.blade.php
 */
(function () {
    'use strict';

    var U = HWDashboard.util;
    var G = HWGraficos;
    var P = HWPaneles;

    function indicadores(ctx) {
        var s = ctx.datos.series;
        var a = ctx.datos.actual;

        P.kpiCobrado(ctx, P.kpiFacturado(ctx));
        P.kpiSaldo(ctx);

        var por = a.ordenes_por_facturar || {};
        var ordenes = P.numero(por.ordenes);
        ctx.kpi('por_facturar', {
            valor: U.entero(ordenes),
            delta: null,
            detalle: ordenes === 0 ? 'Todo facturado' : U.dinero(por.monto) + ' · ' + U.entero(por.de_alta_hospitalaria) + ' de altas hospitalarias'
        });

        var anuladas = function (f) { return f.anuladas; };
        var anuladasAct = ctx.sumar(s.facturacion_por_dia, anuladas);
        ctx.kpi('anuladas', {
            valor: U.entero(anuladasAct),
            delta: U.variacion(anuladasAct, ctx.sumarPrevio(s.facturacion_por_dia, anuladas)),
            mejorSiSube: false,
            detalle: U.dinero(ctx.sumar(s.facturacion_por_dia, function (f) { return f.total_anulado; })) + ' anulados'
        });

        var rechazados = function (f) { return f.estado === 'rechazado' ? f.pagos : 0; };
        var rechazadosAct = ctx.sumar(s.pagos_por_dia, rechazados);
        ctx.kpi('rechazados', {
            valor: U.entero(rechazadosAct),
            delta: U.variacion(rechazadosAct, ctx.sumarPrevio(s.pagos_por_dia, rechazados)),
            mejorSiSube: false,
            detalle: U.dinero(ctx.sumar(s.pagos_por_dia, function (f) { return f.estado === 'rechazado' ? f.monto : 0; })) + ' no cobrados'
        });
    }

    function atencion(ctx) {
        var d = ctx.datos;
        var a = d.actual;
        var enlaces = d.enlaces || {};
        var por = a.ordenes_por_facturar || {};
        var deAlta = P.numero(por.de_alta_hospitalaria);
        var viejas = (a.cartera_por_tramo || []).filter(function (r) { return P.numero(r.orden) === 3; })[0];
        var rechazados = ctx.sumar(d.series.pagos_por_dia, function (f) { return f.estado === 'rechazado' ? f.pagos : 0; });

        P.listaAtencion(ctx, [
            { n: deAlta, nivel: 'alto', texto: 'Altas hospitalarias por facturar', nota: 'El paciente ya salió; falta emitir la factura', enlace: enlaces.ordenes },
            { n: viejas ? P.numero(viejas.facturas) : 0, nivel: 'alto', texto: 'Facturas con más de 60 días sin cobrar', nota: viejas ? U.dinero(viejas.saldo) + ' en saldo' : '', enlace: enlaces.facturas },
            { n: P.numero(por.ordenes) - deAlta, nivel: 'medio', texto: 'Órdenes pendientes de facturar', nota: por.mas_antigua ? 'La más antigua es del ' + U.dmy(por.mas_antigua) : '', enlace: enlaces.ordenes },
            { n: rechazados, nivel: 'medio', texto: 'Pagos rechazados en el período', nota: 'Tarjetas rechazadas por el procesador', enlace: enlaces.pagos }
        ]);
    }

    function graficos(ctx) {
        var s = ctx.datos.series;
        var b = ctx.buckets;

        P.graficoFacturadoCobrado(ctx);

        var subtotal = ctx.sumar(s.facturacion_por_dia, function (f) { return f.subtotal; });
        var impuesto = ctx.sumar(s.facturacion_por_dia, function (f) { return f.impuesto; });
        var totalFacturado = ctx.sumar(s.facturacion_por_dia, function (f) { return f.total_facturado; });
        var notaFact = P.nota(ctx, 'facturado');
        if (notaFact) {
            notaFact.innerHTML =
                '<span>Subtotal (IVA incluido): <strong>' + U.dinero(subtotal) + '</strong></span>' +
                '<span>Total facturado: <strong>' + U.dinero(totalFacturado) + '</strong></span>' +
                '<span>IVA incluido: <strong>' + U.dinero(impuesto) + '</strong></span>';
        }

        P.graficoMetodosPago(ctx);
        P.graficoCartera(ctx);
        P.graficoServicios(ctx);

        G.barras(ctx.grafico('cobro_hospitalario'), {
            titulo: 'Cobro de hospitalización',
            etiquetas: b.etiquetas,
            etiquetasLargas: b.largas,
            formato: U.dinero,
            formatoEje: function (v) { return '$' + G.compacto(v); },
            vacio: 'No hubo altas hospitalarias con cobro en el período',
            series: [
                { nombre: 'Facturado', color: 1, valores: ctx.serie(s.cobro_hospitalario_por_dia, function (f) { return f.total_facturado; }) },
                { nombre: 'Cobrado', color: 2, valores: ctx.serie(s.cobro_hospitalario_por_dia, function (f) { return f.total_cobrado; }) }
            ]
        });

        var altas = ctx.sumar(s.cobro_hospitalario_por_dia, function (f) { return f.altas_con_cobro; });
        var pendientes = ctx.sumar(s.cobro_hospitalario_por_dia, function (f) { return f.ordenes_pendientes; });
        var notaHosp = P.nota(ctx, 'cobro_hospitalario');
        if (notaHosp) {
            notaHosp.innerHTML =
                '<span>Altas con cobro: <strong>' + U.entero(altas) + '</strong></span>' +
                '<span>Órdenes sin facturar: <strong>' + U.entero(pendientes) + '</strong></span>';
        }
    }

    HWDashboard.iniciar({
        raiz: document.querySelector('[data-dashboard]'),
        nombrePdf: 'Panel_Contador',
        renderizar: function (ctx) {
            indicadores(ctx);
            atencion(ctx);
            graficos(ctx);
        }
    });
})();
