@extends('layouts.impresion')

@section('titulo', 'HealthWare_Pago_' . $pago->referencia)

@section('documento')
    @php
        $fmt = fn ($valor, $formato = 'd/m/Y') => $valor ? \Illuminate\Support\Carbon::parse($valor)->format($formato) : '—';
        $dinero = fn ($valor) => '$' . number_format((float) $valor, 2);
        $paciente = $pago->factura?->paciente;
        $aprobado = $pago->estado === 'aprobado';
        $esTarjeta = $pago->metodo_pago === 'tarjeta';
    @endphp

    @include('impresion.partials.encabezado', [
        'titulo' => $aprobado ? 'Comprobante de pago' : 'Intento de pago',
        'codigo' => $pago->referencia,
        'subtitulo' => 'Fecha: ' . $fmt($pago->fecha_pago, 'd/m/Y H:i'),
    ])

    @unless ($aprobado)
        <p class="imp-sello">PAGO RECHAZADO</p>
    @endunless

    @include('impresion.partials.datos', ['filas' => [
        ['Paciente', trim(($paciente?->nombres ?? '') . ' ' . ($paciente?->apellidos ?? ''))],
        ['DUI', $paciente?->numero_identificacion],
        ['Factura', $pago->factura?->numero_factura],
        ['Método de pago', ucfirst((string) $pago->metodo_pago)],
        ['Estado', ucfirst((string) $pago->estado)],
        ['Registrado por', trim(($pago->registrador?->nombres ?? '') . ' ' . ($pago->registrador?->apellidos ?? ''))],
    ]])

    <section class="imp-seccion">
        <h2>Detalle del cobro</h2>
        <table class="imp-tabla">
            <thead>
                <tr>
                    <th>Concepto</th>
                    <th class="num">Monto</th>
                </tr>
            </thead>
            <tbody>
                @if ($esTarjeta)
                    <tr><td>Tarjeta terminada en</td><td class="num">{{ $pago->ultimos_digitos ?: '—' }}</td></tr>
                @else
                    <tr><td>Monto recibido</td><td class="num">{{ $dinero($pago->monto_recibido) }}</td></tr>
                    <tr><td>Cambio</td><td class="num">{{ $dinero($pago->cambio) }}</td></tr>
                @endif
                <tr class="imp-total"><td>{{ $aprobado ? 'Monto aplicado a la factura' : 'Monto del intento' }}</td><td class="num">{{ $dinero($pago->monto) }}</td></tr>
            </tbody>
        </table>
    </section>

    @if (!$aprobado && $pago->motivo_rechazo)
        <p class="imp-nota"><strong>Motivo del rechazo:</strong> {{ $pago->motivo_rechazo }}</p>
    @endif

    @include('impresion.partials.pie', ['generado' => $generado])
@endsection
