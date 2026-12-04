@extends('layouts.impresion')

@section('titulo', 'HealthWare_Orden_' . $orden->numero_orden)

@section('documento')
    @php
        $fmt = fn ($valor, $formato = 'd/m/Y') => $valor ? \Illuminate\Support\Carbon::parse($valor)->format($formato) : '—';
        $dinero = fn ($valor) => '$' . number_format((float) $valor, 2);
        $paciente = $orden->paciente;
        $estados = ['pendiente' => 'Pendiente de facturar', 'facturada' => 'Facturada', 'cancelada' => 'Cancelada'];
    @endphp

    @include('impresion.partials.encabezado', [
        'titulo' => 'Orden de servicio',
        'codigo' => $orden->numero_orden,
        'subtitulo' => 'Fecha: ' . $fmt($orden->fecha_orden, 'd/m/Y H:i'),
    ])

    @if ($orden->estado === 'cancelada')
        <p class="imp-sello">CANCELADA</p>
    @endif

    @include('impresion.partials.datos', ['filas' => [
        ['Paciente', trim(($paciente?->nombres ?? '') . ' ' . ($paciente?->apellidos ?? ''))],
        ['DUI', $paciente?->numero_identificacion],
        ['Estado', $estados[$orden->estado] ?? ucfirst((string) $orden->estado)],
        ['Factura', $orden->factura?->numero_factura],
        ['Creada por', trim(($orden->creador?->nombres ?? '') . ' ' . ($orden->creador?->apellidos ?? ''))],
    ]])

    <section class="imp-seccion">
        <h2>Servicios</h2>
        <table class="imp-tabla">
            <thead>
                <tr>
                    <th>N.º</th>
                    <th>Servicio</th>
                    <th class="num">Cantidad</th>
                    <th class="num">Precio unitario</th>
                    <th class="num">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orden->detalles as $i => $linea)
                    <tr>
                        <td class="num">{{ $i + 1 }}</td>
                        <td>{{ $linea->descripcion ?: ($linea->servicio?->servicio ?? '—') }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $linea->cantidad, 2), '0'), '.') }}</td>
                        <td class="num">{{ $dinero($linea->precio_unitario) }}</td>
                        <td class="num">{{ $dinero($linea->subtotal) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Sin servicios.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table class="imp-tabla imp-totales">
            <tbody>
                <tr class="imp-total"><th>Total de la orden</th><td class="num">{{ $dinero($orden->detalles->sum('subtotal')) }}</td></tr>
            </tbody>
        </table>
    </section>

    @if ($orden->notas)
        <p class="imp-nota"><strong>Notas:</strong> {{ $orden->notas }}</p>
    @endif

    <p class="imp-nota">Los precios de esta orden incluyen el IVA; si corresponde un descuento, la factura lo detalla.</p>

    @include('impresion.partials.pie', ['generado' => $generado])
@endsection
