{{--
    Encabezado simple de los documentos impresos: logo y datos de la clínica a la izquierda,
    título del documento a la derecha. Los datos salen de config/clinica.php.

    Variables: $titulo, $subtitulo (opcional), $codigo (opcional: correlativo del documento)
--}}
<header class="imp-encabezado">
    <div class="imp-marca">
        @include('impresion.partials.logo')
        <div class="imp-clinica">
            <strong>{{ config('clinica.razon_social') }}</strong>
            <span>{{ config('clinica.direccion') }}</span>
            <span>Tel. {{ config('clinica.telefono') }} · {{ config('clinica.correo') }}</span>
            <span>NIT {{ config('clinica.nit') }} · NRC {{ config('clinica.nrc') }}</span>
        </div>
    </div>

    <div class="imp-titulo">
        <h1>{{ $titulo }}</h1>
        @isset($codigo)
            <p class="imp-codigo">{{ $codigo }}</p>
        @endisset
        @isset($subtitulo)
            <p>{{ $subtitulo }}</p>
        @endisset
    </div>
</header>
