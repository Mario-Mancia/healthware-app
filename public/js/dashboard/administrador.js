/*
 * HealthWare · Dashboard del administrador
 * Archivo: public/js/dashboard/administrador.js
 * Vista: resources/views/dashboards/administrador.blade.php
 *
 * Toda la lógica vive aquí: el servidor entrega las series diarias de las vistas de
 * MySQL y este archivo las filtra por período, calcula los indicadores y dibuja los
 * gráficos SVG (HWGraficos). Cambiar el período no hace ninguna petición al servidor.
 */
(function () {
    'use strict';

    var U = HWDashboard.util;
    var G = HWGraficos;

    // Estados de cita según el modelo; 'reprogramada' sigue siendo una cita pendiente.
    var CITA_COMPLETADA = 'completada';
    var CITA_NO_ASISTIO = 'no_asistio';
    var CITA_CANCELADA = 'cancelada';
    var CITAS_PENDIENTES = ['programada', 'reprogramada'];

    function numero(v) { return Number(v) || 0; }

    function normalizar(texto) {
        return String(texto || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    }

    function nota(raiz, clave) {
        return raiz.querySelector('[data-nota="' + clave + '"]');
    }

    function escapar(texto) {
        return String(texto == null ? '' : texto).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function colorUsuario(nombre, indice) {
        var n = normalizar(nombre);
        if (n.indexOf('inactiv') === 0) { return 8; }
        if (n.indexOf('activ') === 0) { return 2; }
        if (/bloque|suspend|baja/.test(n)) { return 4; }
        if (/pendiente|nuevo/.test(n)) { return 3; }
        return [1, 5, 6, 7][indice % 4];
    }

    // ------------------------------------------------------------- indicadores

    function indicadores(ctx) {
        var d = ctx.datos;
        var s = d.series;
        var a = d.actual;

        // Citas agendadas (sin canceladas)
        var citas = function (f) { return f.estado === CITA_CANCELADA ? 0 : f.total; };
        var citasAct = ctx.sumar(s.citas_por_dia, citas);
        var citasPrev = ctx.sumarPrevio(s.citas_por_dia, citas);
        var canceladas = ctx.sumar(s.citas_por_dia, function (f) { return f.estado === CITA_CANCELADA ? f.total : 0; });
        ctx.kpi('citas', {
            valor: U.entero(citasAct),
            delta: U.variacion(citasAct, citasPrev),
            detalle: U.entero(canceladas) + (canceladas === 1 ? ' cancelada' : ' canceladas')
        });

        // Inasistencia = no asistió / (completadas + no asistió)
        var tasa = function (desde) {
            var no = desde(function (f) { return f.estado === CITA_NO_ASISTIO ? f.total : 0; });
            var ok = desde(function (f) { return f.estado === CITA_COMPLETADA ? f.total : 0; });
            return { no: no, base: no + ok, pct: no + ok > 0 ? (no / (no + ok)) * 100 : null };
        };
        var tAct = tasa(function (fn) { return ctx.sumar(s.citas_por_dia, fn); });
        var tPrev = ctx.comparacion ? tasa(function (fn) { return ctx.sumarPrevio(s.citas_por_dia, fn); }) : null;
        ctx.kpi('inasistencia', {
            valor: tAct.pct == null ? '—' : U.porcentaje(tAct.pct),
            delta: tAct.pct != null && tPrev && tPrev.pct != null ? tAct.pct - tPrev.pct : null,
            unidad: 'pts',
            mejorSiSube: false,
            detalle: tAct.base > 0 ? U.entero(tAct.no) + ' de ' + U.entero(tAct.base) + ' citas cerradas' : 'Sin citas cerradas'
        });

        // Facturado y cobrado
        var facturado = ctx.sumar(s.facturacion_por_dia, function (f) { return f.total_facturado; });
        var facturadoPrev = ctx.sumarPrevio(s.facturacion_por_dia, function (f) { return f.total_facturado; });
        var facturas = ctx.sumar(s.facturacion_por_dia, function (f) { return f.facturas; });
        ctx.kpi('facturado', {
            valor: U.dinero(facturado),
            delta: U.variacion(facturado, facturadoPrev),
            detalle: U.entero(facturas) + (facturas === 1 ? ' factura' : ' facturas')
        });

        var aprobado = function (f) { return f.estado === 'aprobado' ? f.monto : 0; };
        var cobrado = ctx.sumar(s.pagos_por_dia, aprobado);
        var cobradoPrev = ctx.sumarPrevio(s.pagos_por_dia, aprobado);
        ctx.kpi('cobrado', {
            valor: U.dinero(cobrado),
            delta: U.variacion(cobrado, cobradoPrev),
            detalle: facturado > 0 ? U.porcentaje((cobrado / facturado) * 100, 0) + ' de lo facturado' : 'Pagos aprobados'
        });

        // Saldo por cobrar (situación actual, no depende del período)
        var tramos = a.cartera_por_tramo || [];
        var saldo = tramos.reduce(function (t, r) { return t + numero(r.saldo); }, 0);
        var facturasPend = tramos.reduce(function (t, r) { return t + numero(r.facturas); }, 0);
        var viejas = tramos.filter(function (r) { return numero(r.orden) === 3; })[0];
        ctx.kpi('saldo', {
            valor: U.dinero(saldo),
            delta: null,
            detalle: U.entero(facturasPend) + (facturasPend === 1 ? ' factura' : ' facturas') +
                (viejas && numero(viejas.saldo) > 0 ? ' · ' + U.dinero(viejas.saldo) + ' con más de 60 días' : '')
        });

        // Ocupación hospitalaria (situación actual)
        var h = a.resumen_hospitalario;
        var totalCamillas = h ? numero(h.camillas_totales) : 0;
        var ocupadas = h ? numero(h.camillas_ocupadas) : 0;
        ctx.kpi('ocupacion', {
            valor: totalCamillas > 0 ? U.porcentaje((ocupadas / totalCamillas) * 100, 0) : '—',
            delta: null,
            detalle: totalCamillas > 0
                ? ocupadas + ' de ' + totalCamillas + ' camillas · ' + (h ? numero(h.emergencias_activas) : 0) + ' en emergencia'
                : 'Sin camillas registradas'
        });
    }

    // --------------------------------------------------------- requiere atención

    function atencion(ctx) {
        var contenedor = ctx.grafico('atencion');
        if (!contenedor) { return; }

        var d = ctx.datos;
        var a = d.actual;
        var enlaces = d.enlaces || {};
        var at = a.atencion || {};
        var limite = numero(d.dias_estancia_prolongada) || 7;

        var prolongadas = (a.ingresos_activos || []).filter(function (i) { return numero(i.dias_estancia) >= limite; }).length;
        var rechazados = ctx.sumar(d.series.pagos_por_dia, function (f) { return f.estado === 'rechazado' ? f.pagos : 0; });
        var viejas = (a.cartera_por_tramo || []).filter(function (r) { return numero(r.orden) === 3; })[0];
        var facturasViejas = viejas ? numero(viejas.facturas) : 0;

        var pendientes = [
            { n: numero(at.accesos_sin_revisar), nivel: 'alto', texto: 'Accesos excepcionales sin revisar', nota: 'Acceso a expedientes fuera de la relación asistencial', enlace: enlaces.accesos_excepcionales },
            { n: numero(at.referencias_urgentes), nivel: 'alto', texto: 'Referencias urgentes pendientes', nota: 'Sin aceptar por el médico destino', enlace: enlaces.referencias },
            { n: facturasViejas, nivel: 'alto', texto: 'Facturas con más de 60 días sin cobrar', nota: viejas ? U.dinero(viejas.saldo) + ' en saldo' : '', enlace: enlaces.facturas },
            { n: numero(at.tickets_sin_tomar), nivel: 'medio', texto: 'Tickets de soporte sin tomar', nota: numero(at.tickets_activos) + ' abiertos o en proceso', enlace: enlaces.tickets },
            { n: prolongadas, nivel: 'medio', texto: 'Estancias prolongadas', nota: limite + ' días o más hospitalizados', enlace: enlaces.ingresos },
            { n: rechazados, nivel: 'medio', texto: 'Pagos rechazados en el período', nota: 'Tarjetas rechazadas por el procesador', enlace: enlaces.pagos }
        ].filter(function (p) { return p.n > 0; });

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

    // ------------------------------------------------------------------ gráficos

    function graficos(ctx) {
        var d = ctx.datos;
        var s = d.series;
        var a = d.actual;
        var b = ctx.buckets;
        var etiquetas = { etiquetas: b.etiquetas, etiquetasLargas: b.largas };

        // Citas por estado
        var porEstado = function (estados) {
            return ctx.serie(s.citas_por_dia, function (f) { return estados.indexOf(f.estado) >= 0 ? f.total : 0; });
        };
        G.barras(ctx.grafico('citas_estado'), Object.assign({}, etiquetas, {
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

        // Facturado vs. cobrado
        G.barras(ctx.grafico('facturado_cobrado'), Object.assign({}, etiquetas, {
            titulo: 'Facturado frente a cobrado',
            formato: U.dinero,
            formatoEje: function (v) { return '$' + G.compacto(v); },
            vacio: 'No hay facturas ni pagos en el período seleccionado',
            series: [
                { nombre: 'Facturado', color: 1, valores: ctx.serie(s.facturacion_por_dia, function (f) { return f.total_facturado; }) },
                { nombre: 'Cobrado', color: 2, valores: ctx.serie(s.pagos_por_dia, function (f) { return f.estado === 'aprobado' ? f.monto : 0; }) }
            ]
        }));

        // Cartera por antigüedad (actual)
        var colorTramo = { 1: 'var(--hw-c2)', 2: 'var(--hw-c3)', 3: 'var(--hw-c4)' };
        var tramos = {};
        (a.cartera_por_tramo || []).forEach(function (t) { tramos[numero(t.orden)] = t; });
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

        // Servicios más facturados
        var servicios = ctx.agrupar(s.servicios_por_dia, function (f) { return f.id_servicio; },
            function (f) { return f.monto; }, function (f) { return f.servicio; }).slice(0, 6);
        var cantidades = ctx.agrupar(s.servicios_por_dia, function (f) { return f.id_servicio; }, function (f) { return f.cantidad; });
        var cantidadPor = {};
        cantidades.forEach(function (c) { cantidadPor[c.clave] = c.valor; });
        G.barrasH(ctx.grafico('servicios'), {
            titulo: 'Servicios más facturados',
            vacio: 'No se facturaron servicios en el período',
            formato: U.dinero,
            items: servicios.map(function (x) {
                return { etiqueta: x.nombre, valor: x.valor, color: 1, detalle: U.entero(cantidadPor[x.clave]) + ' unidades' };
            })
        });

        // Métodos de pago (solo pagos aprobados)
        var metodo = function (clave) {
            return ctx.sumar(s.pagos_por_dia, function (f) { return f.estado === 'aprobado' && f.metodo_pago === clave ? f.monto : 0; });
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
        var notaHosp = nota(ctx.raiz, 'hospitalizacion');
        if (notaHosp) {
            notaHosp.innerHTML =
                '<span>Altas: <strong>' + U.entero(altas) + '</strong></span>' +
                '<span>Estancia promedio: <strong>' + (altas > 0 ? U.decimal(diasEstancia / altas, 1) + ' días' : '—') + '</strong></span>' +
                '<span>Hospitalizados ahora: <strong>' + U.entero(numero(resumen.ingresos_activos)) + '</strong></span>';
        }

        // Ocupación por sala (actual)
        var salas = (a.ocupacion_por_sala || []).filter(function (x) { return numero(x.activa) === 1 && numero(x.total_camillas) > 0; });
        G.barrasH(ctx.grafico('ocupacion_salas'), {
            titulo: 'Ocupación por sala',
            vacio: 'No hay salas con camillas registradas',
            maximo: 100,
            items: salas.map(function (x) {
                var pct = numero(x.porcentaje_ocupacion);
                return {
                    etiqueta: x.sala,
                    valor: pct,
                    color: pct >= 90 ? 'var(--hw-c4)' : (pct >= 70 ? 'var(--hw-c3)' : 'var(--hw-c2)'),
                    texto: numero(x.camillas_ocupadas) + '/' + numero(x.total_camillas) + ' · ' + U.decimal(pct, 0) + '%',
                    detalle: x.tipo_sala
                };
            })
        });

        // Demanda por especialidad
        var demanda = ctx.agrupar(s.citas_por_especialidad_dia, function (f) { return f.id_especialidad; },
            function (f) { return f.estado === CITA_CANCELADA ? 0 : f.total; }, function (f) { return f.especialidad; }).slice(0, 6);
        G.barrasH(ctx.grafico('demanda'), {
            titulo: 'Citas por especialidad',
            vacio: 'No hay citas en el período seleccionado',
            formato: U.entero,
            items: demanda.map(function (x) { return { etiqueta: x.nombre, valor: x.valor, color: 5 }; })
        });

        var nuevos = ctx.sumar(s.pacientes_nuevos_por_dia, function (f) { return f.total; });
        var notaDemanda = nota(ctx.raiz, 'demanda');
        if (notaDemanda) {
            notaDemanda.innerHTML = '<span>Pacientes nuevos en el período: <strong>' + U.entero(nuevos) + '</strong></span>';
        }

        // Usuarios por estado (actual)
        var usuarios = (a.usuarios_por_estado || []).map(function (u, i) {
            return { etiqueta: u.nombre_estado, valor: numero(u.total_usuarios), color: colorUsuario(u.nombre_estado, i) };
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
