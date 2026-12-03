{{--
    Botón «Imprimir» de los documentos (factura, orden, pago, receta, hoja de alta, referencia y
    constancia de cita). Si la pantalla actual tiene un documento imprimible para el rol del usuario
    (ver App\Services\DocumentosImpresion), deja su configuración para hw-documentos.js, que coloca
    el botón. Las demás pantallas no cargan nada.
--}}
@php
    $documentoImprimible = app(\App\Services\DocumentosImpresion::class)->paraRuta(
        request()->route()?->getName(),
        request()->route(),
        \Illuminate\Support\Facades\Auth::user()
    );
@endphp
@if ($documentoImprimible)
    <script type="application/json" id="hwDocumentosConfig">@json($documentoImprimible)</script>
    <script src="{{ asset('js/hw/hw-documentos.js') }}"></script>
@endif
