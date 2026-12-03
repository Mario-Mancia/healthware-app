<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">

    {{-- El título es el nombre sugerido del PDF al guardar --}}
    <title>@yield('titulo', 'HealthWare')</title>

    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
    <link rel="stylesheet" href="{{ asset('css/impresion.css') }}">
    <link rel="stylesheet" href="{{ asset('css/documento.css') }}">
</head>

<body class="hw-doc-impresion" data-auto-imprimir="{{ !empty($autoImprimir) ? '1' : '0' }}">

    {{-- Barra que solo se ve en pantalla --}}
    <div class="doc-barra" role="toolbar" aria-label="Acciones del documento">
        <button type="button" class="doc-boton doc-boton-primario" data-imprimir>
            <span class="material-symbols-outlined" aria-hidden="true">print</span>
            Imprimir o guardar PDF
        </button>
        <button type="button" class="doc-boton" data-cerrar>
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
            Cerrar
        </button>
    </div>

    {{-- La hoja (fondo blanco y sombra) envuelve al documento, que es transparente y en blanco y negro --}}
    <div class="doc-hoja">
        <main class="hw-impresion-doc">
            @yield('documento')
        </main>
    </div>

    <script src="{{ asset('js/hw/hw-imprimir.js') }}"></script>
</body>
</html>
