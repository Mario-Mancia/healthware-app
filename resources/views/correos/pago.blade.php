@extends('correos.plantilla')

@section('asunto', 'Pago recibido')

@php
    $factura = $pago->factura;
    $paciente = $factura?->paciente;
    $saldo = $factura ? $factura->saldoPendiente() : 0;
@endphp

@section('contenido')
    <h1 style="margin:0 0 16px;font-size:22px;color:#1d1b20;">Pago recibido</h1>

    <p style="margin:0 0 12px;">Hola, {{ trim($paciente?->nombres ?? '') }}.</p>
    <p style="margin:0 0 16px;">Registramos su pago. Gracias por su confianza.</p>

    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:0 0 16px;background-color:#f4eff4;border-radius:12px;">
        <tr>
            <td style="padding:16px 20px;font-size:14px;line-height:1.9;">
                <span style="color:#625b71;">Factura</span> <strong>{{ $factura?->numero_factura }}</strong><br>
                <span style="color:#625b71;">Referencia del pago</span> <strong>{{ $pago->referencia }}</strong><br>
                <span style="color:#625b71;">Fecha</span> <strong>{{ $pago->fecha_pago?->format('d/m/Y H:i') }}</strong><br>
                <span style="color:#625b71;">Método</span>
                <strong>
                    {{ $pago->metodo_pago === \App\Models\Pago::METODO_TARJETA ? 'Tarjeta' . ($pago->ultimos_digitos ? ' terminada en ' . $pago->ultimos_digitos : '') : 'Efectivo' }}
                </strong><br>
                <span style="color:#625b71;">Monto pagado</span> <strong>${{ number_format((float) $pago->monto, 2) }}</strong><br>
                <span style="color:#625b71;">Total de la factura</span> <strong>${{ number_format((float) ($factura?->total ?? 0), 2) }}</strong>
            </td>
        </tr>
    </table>

    @if($saldo > 0)
        <p style="margin:0 0 12px;">Le queda un saldo pendiente de <strong>${{ number_format($saldo, 2) }}</strong> en esta factura.</p>
    @else
        <p style="margin:0 0 12px;">Su factura quedó <strong>pagada en su totalidad</strong>.</p>
    @endif

    <p style="margin:0;font-size:13px;color:#625b71;">Conserve este mensaje como constancia. Si no reconoce este pago, comuníquese con el hospital.</p>
@endsection
