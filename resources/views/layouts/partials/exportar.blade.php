{{--
    Botón «Exportar CSV» de los listados. Si la pantalla actual es un listado exportable para el rol
    del usuario (ver App\Services\ExportacionCsv), deja el botón en una plantilla y hw-exportar.js lo
    coloca en el encabezado de la página. Las pantallas que no se exportan no cargan nada.
--}}
@php
    $exportable = app(\App\Services\ExportacionCsv::class)->paraRuta(
        request()->route()?->getName(),
        \Illuminate\Support\Facades\Auth::user()
    );
@endphp
@if ($exportable)
    <template id="hwExportarPlantilla">
        @include('components.exportar_menu', ['opciones' => [[
            'icono' => 'download',
            'etiqueta' => 'Exportar CSV',
            'href' => route('exportar.csv', ['modulo' => $exportable['clave']]),
        ]]])
    </template>
    <script src="{{ asset('js/hw/hw-exportar.js') }}"></script>
@endif
