{{--
    Espacios de firma de los documentos ejecutivos.

    Variables (opcionales): $elaboradoPor (nombre de quien emite, por defecto el usuario actual),
    $elaboradoCargo, $autorizadoPor (nombre), $autorizadoCargo (por defecto «Administrador»)
--}}
@php
    $usuarioImp = auth()->user();
    $nombreEmisor = $elaboradoPor ?? trim(($usuarioImp?->nombres ?? '') . ' ' . ($usuarioImp?->apellidos ?? ''));
    $cargoEmisor = $elaboradoCargo ?? ($usuarioImp?->rol?->rol ?? '');
@endphp
<section class="imp-firmas" aria-label="Firmas">
    <div class="imp-firma">
        <div class="imp-firma-linea"></div>
        <strong>Elaborado por</strong>
        <span>{{ $nombreEmisor }}</span>
        <span>{{ $cargoEmisor }}</span>
    </div>
    <div class="imp-firma">
        <div class="imp-firma-linea"></div>
        <strong>Autorizado por</strong>
        <span>{{ $autorizadoPor ?? '' }}</span>
        <span>{{ $autorizadoCargo ?? 'Administrador' }}</span>
    </div>
</section>
