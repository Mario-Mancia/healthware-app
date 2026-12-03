{{--
    Cabecera común de los dashboards: encabezado estándar, menú Exportar (PDF ejecutivo y PDF para
    impresión), filtros que se aplican en el navegador (sin consultar al servidor) y los bloques que
    solo aparecen al guardar en PDF. La lógica está en public/js/hw/hw-dashboard.js e hw-impresion.js.

    Variables: $titulo, $subtitulo, $icono, $rolEtiqueta
--}}
@php
    $nombreCompleto = trim((auth()->user()?->nombres ?? '') . ' ' . (auth()->user()?->apellidos ?? '')) ?: 'Usuario';
@endphp

{{-- Encabezado que solo se imprime en el PDF ejecutivo --}}
<div class="hw-dash-print-header">
    <h1>HealthWare · {{ $titulo }}</h1>
    <p>{{ $rolEtiqueta }} · {{ $nombreCompleto }}</p>
    <p data-print-periodo></p>
    <p data-print-generado></p>
</div>

<header class="hw-header">
    <div class="hw-heading">
        <div class="hw-heading-icon">
            <span class="material-symbols-outlined">{{ $icono }}</span>
        </div>
        <div>
            <h1 class="hw-title">{{ $titulo }}</h1>
            <p class="hw-subtitle">{{ $subtitulo }}</p>
        </div>
    </div>

    <div class="hw-document-actions">
        @include('components.exportar_menu', ['opciones' => [
            [
                'icono' => 'picture_as_pdf',
                'etiqueta' => 'PDF ejecutivo',
                'nota' => 'A color y con gráficos, para uso interno.',
                'exportar' => 'ejecutivo',
            ],
            [
                'icono' => 'print',
                'etiqueta' => 'PDF para impresión',
                'nota' => 'Tablas en blanco y negro, con logo y firmas.',
                'exportar' => 'impresion',
            ],
        ]])
    </div>
</header>

<section class="hw-surface hw-dash-toolbar" aria-label="Filtros del tablero">
    <div class="hw-toolbar">
        <select class="form-select" data-dash-periodo aria-label="Período">
            <option value="hoy">Hoy</option>
            <option value="7d">Últimos 7 días</option>
            <option value="mes" selected>Este mes</option>
            <option value="mes_anterior">Mes anterior</option>
            <option value="30d">Últimos 30 días</option>
            <option value="90d">Últimos 90 días</option>
            <option value="anio">Este año</option>
            <option value="rango">Rango personalizado</option>
        </select>

        <div class="hw-dash-rango" data-dash-rango hidden>
            <input type="date" class="form-control" data-dash-desde aria-label="Desde">
            <span>a</span>
            <input type="date" class="form-control" data-dash-hasta aria-label="Hasta">
        </div>

        <button type="button" class="btn btn-outline-secondary" data-dash-actualizar>
            <span class="material-symbols-outlined">refresh</span>
            Actualizar
        </button>

        <span class="hw-toolbar-count" data-dash-estado role="status"></span>

        <div class="hw-dash-periodo-texto" data-dash-periodo-texto></div>
    </div>
</section>

<div class="hw-dash-error" data-dash-error role="alert" hidden>
    <span class="material-symbols-outlined" aria-hidden="true">error</span>
    <span data-dash-error-texto></span>
    <button type="button" class="btn btn-outline-danger btn-sm" data-dash-reintentar>Reintentar</button>
</div>

{{-- Documento del PDF para impresión: solo se muestra al imprimir en ese formato --}}
<div class="hw-impresion-doc" aria-hidden="true">
    @include('impresion.partials.encabezado', [
        'titulo' => $titulo,
        'subtitulo' => $rolEtiqueta . ' · ' . $nombreCompleto,
    ])
    <p class="imp-meta" data-imp-periodo></p>
    <div data-imp-cuerpo></div>
    @include('impresion.partials.firmas')
    @include('impresion.partials.pie')
</div>
