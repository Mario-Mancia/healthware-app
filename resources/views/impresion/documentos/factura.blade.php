@extends('layouts.impresion')

@section('titulo', 'HealthWare_Factura_' . $factura->numero_factura)

@section('documento')
    @php
        $fmt = fn ($valor, $formato = 'd/m/Y') => $valor ? \Illuminate\Support\Carbon::parse($valor)->format($formato) : '—';
        $dinero = fn ($valor) => '$' . number_format((float) $valor, 2);
        $paciente = $factura->paciente;
        $anulada = $factura->estado === 'cancelada';
        $pagosAprobados = $factura->pagos->where('estado', 'aprobado');
        $pagado = (float) $pagosAprobados->sum('monto');
        $saldo = $anulada ? 0.0 : max(0.0, (float) $factura->total - $pagado);
        $tasa = rtrim(rtrim(number_format(\App\Models\Factura::TASA_IMPUESTO * 100, 2), '0'), '.');
        $estados = ['pendiente' => 'Pendiente de pago', 'pago_parcial' => 'Pago parcial', 'pagada' => 'Pagada', 'cancelada' => 'Anulada'];
    @endphp

    @include('impresion.partials.encabezado', [
        'titulo' => 'Factura',
        'codigo' => $factura->numero_factura,
        'subtitulo' => 'Emitida el ' . $fmt($factura->fecha_emision),
    ])

    @if ($anulada)
        <p class="imp-sello">ANULADA</p>
    @endif

    @include('impresion.partials.datos', ['filas' => [
        ['Paciente', trim(($paciente?->nombres ?? '') . ' ' . ($paciente?->apellidos ?? ''))],
        ['DUI', $paciente?->numero_identificacion],
        ['Teléfono', $paciente?->telefono],
        ['Orden', $factura->orden?->numero_orden],
        ['Estado', $estados[$factura->estado] ?? ucfirst((string) $factura->estado)],
        ['Emitida por', trim(($factura->emisor?->nombres ?? '') . ' ' . ($factura->emisor?->apellidos ?? ''))],
    ]])

    <section class="imp-seccion">
        <h2>Detalle</h2>
        <table class="imp-tabla">
            <thead>
                <tr>
                    <th>N.º</th>
                    <th>Concepto</th>
                    <th class="num">Cantidad</th>
                    <th class="num">Precio unitario</th>
                    <th class="num">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($factura->detalles as $i => $linea)
                    <tr>
                        <td class="num">{{ $i + 1 }}</td>
                        <td>{{ $linea->descripcion ?: ($linea->servicio?->servicio ?? '—') }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $linea->cantidad, 2), '0'), '.') }}</td>
                        <td class="num">{{ $dinero($linea->precio_unitario) }}</td>
                        <td class="num">{{ $dinero($linea->subtotal) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Sin conceptos.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table class="imp-tabla imp-totales">
            <tbody>
                <tr><th>Subtotal (IVA incluido)</th><td class="num">{{ $dinero($factura->subtotal) }}</td></tr>
                <tr><th>Descuento</th><td class="num">-{{ $dinero($factura->descuento) }}</td></tr>
                <tr class="imp-total"><th>Total</th><td class="num">{{ $dinero($factura->total) }}</td></tr>
                <tr><th>IVA incluido ({{ $tasa }} %)</th><td class="num">{{ $dinero($factura->impuesto) }}</td></tr>
                <tr><th>Pagado</th><td class="num">{{ $dinero($pagado) }}</td></tr>
                <tr class="imp-total"><th>Saldo pendiente</th><td class="num">{{ $dinero($saldo) }}</td></tr>
            </tbody>
        </table>
    </section>

    @if ($pagosAprobados->isNotEmpty())
        <section class="imp-seccion">
            <h2>Pagos aplicados</h2>
            <table class="imp-tabla">
                <thead>
                    <tr>
                        <th>Referencia</th>
                        <th>Fecha</th>
                        <th>Método</th>
                        <th class="num">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pagosAprobados->sortBy('fecha_pago') as $pago)
                        <tr>
                            <td>{{ $pago->referencia }}</td>
                            <td>{{ $fmt($pago->fecha_pago, 'd/m/Y H:i') }}</td>
                            <td>{{ ucfirst($pago->metodo_pago) }}{{ $pago->ultimos_digitos ? ' •• ' . $pago->ultimos_digitos : '' }}</td>
                            <td class="num">{{ $dinero($pago->monto) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    @if ($factura->notas)
        <p class="imp-nota"><strong>Notas:</strong> {{ $factura->notas }}</p>
    @endif

    @if ($anulada)
        <p class="imp-nota"><strong>Factura anulada.</strong> {{ $factura->motivo_anulacion }}</p>
    @endif

    @include('impresion.partials.pie', ['generado' => $generado])
@endsection
