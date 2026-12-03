@extends('layouts.app_layout')

@section('titulo', 'Panel de recepción')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('contenido')

    <div class="hw-page hw-dashboard" data-dashboard data-url-datos="{{ route('dashboard.datos') }}">

        @include('dashboards.partials.cabecera', [
            'titulo' => 'Panel de recepción',
            'subtitulo' => 'Las citas del día, lo que falta por programar y la disponibilidad de camillas.',
            'icono' => 'support_agent',
            'rolEtiqueta' => 'Recepcionista',
        ])

        {{-- RESUMEN --}}
        <section class="hw-section" aria-labelledby="dash-resumen">
            <div class="hw-section-heading">
                <span class="hw-section-overline">RESUMEN</span>
                <h2 id="dash-resumen">Indicadores clave</h2>
                <p>Citas, pacientes nuevos e inasistencia siguen el período elegido; lo demás muestra la situación de hoy.</p>
            </div>

            <div class="hw-kpi-grid">
                @include('dashboards.partials.kpi', ['clave' => 'hoy', 'titulo' => 'Citas de hoy', 'icono' => 'today', 'tono' => 'primary'])
                @include('dashboards.partials.kpi', ['clave' => 'referencias', 'titulo' => 'Referencias por programar', 'icono' => 'swap_horiz', 'tono' => 'tertiary'])
                @include('dashboards.partials.kpi', ['clave' => 'camillas', 'titulo' => 'Camillas disponibles', 'icono' => 'king_bed', 'tono' => 'success'])
                @include('dashboards.partials.kpi', ['clave' => 'citas', 'titulo' => 'Citas agendadas', 'icono' => 'event_available', 'tono' => 'secondary'])
                @include('dashboards.partials.kpi', ['clave' => 'nuevos', 'titulo' => 'Pacientes nuevos', 'icono' => 'person_add', 'tono' => 'primary'])
                @include('dashboards.partials.kpi', ['clave' => 'inasistencia', 'titulo' => 'Inasistencia', 'icono' => 'person_off', 'tono' => 'warning'])
            </div>
        </section>

        {{-- HOY --}}
        <section class="hw-section" aria-labelledby="dash-hoy">
            <div class="hw-section-heading">
                <span class="hw-section-overline">HOY</span>
                <h2 id="dash-hoy">Agenda y pendientes</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-main">
                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Citas de hoy', 'descripcion' => 'Todas las citas del día por hora; no depende del período.', 'icono' => 'event_note'])
                    <div class="hw-chart-container" data-grafico="agenda"></div>
                </article>

                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Requiere atención', 'descripcion' => 'Solo lo que está pendiente. Toque un renglón para ir a resolverlo.', 'icono' => 'notification_important'])
                    <div class="hw-chart-container" data-grafico="atencion"></div>
                </article>
            </div>
        </section>

        {{-- PROGRAMACIÓN --}}
        <section class="hw-section" aria-labelledby="dash-programacion">
            <div class="hw-section-heading">
                <span class="hw-section-overline">PROGRAMACIÓN</span>
                <h2 id="dash-programacion">Carga de citas</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-equal">
                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Próximos 14 días', 'descripcion' => 'Citas programadas por día, sin las canceladas.', 'icono' => 'calendar_month'])
                    <div class="hw-chart-container" data-grafico="proximos"></div>
                </article>

                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Citas por estado', 'descripcion' => 'Completadas, programadas, inasistencias y canceladas en el período.', 'icono' => 'bar_chart'])
                    <div class="hw-chart-container" data-grafico="citas_estado"></div>
                </article>
            </div>
        </section>

        {{-- DEMANDA Y REGISTRO --}}
        <section class="hw-section" aria-labelledby="dash-demanda">
            <div class="hw-section-heading">
                <span class="hw-section-overline">DEMANDA Y REGISTRO</span>
                <h2 id="dash-demanda">Especialidades y pacientes nuevos</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-equal">
                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Demanda por especialidad', 'descripcion' => 'Citas del período (sin canceladas), las seis más solicitadas.', 'icono' => 'stethoscope'])
                    <div class="hw-chart-container" data-grafico="demanda"></div>
                </article>

                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Pacientes nuevos', 'descripcion' => 'Pacientes registrados en el período.', 'icono' => 'person_add'])
                    <div class="hw-chart-container" data-grafico="pacientes_nuevos"></div>
                </article>
            </div>
        </section>

        {{-- CAMILLAS --}}
        <section class="hw-section" aria-labelledby="dash-camillas">
            <div class="hw-section-heading">
                <span class="hw-section-overline">CAMILLAS</span>
                <h2 id="dash-camillas">Disponibilidad por sala</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-uno">
                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Ocupación por sala', 'descripcion' => 'Camillas libres hoy. Rojo desde 90 % de ocupación, ámbar desde 70 %.', 'icono' => 'bed'])
                    <div class="hw-chart-container" data-grafico="ocupacion_salas"></div>
                </article>
            </div>
        </section>

    </div>

@endsection

@push('scripts')
    <script src="{{ asset('js/hw/hw-graficos.js') }}"></script>
    <script src="{{ asset('js/hw/hw-impresion.js') }}"></script>
    <script src="{{ asset('js/hw/hw-dashboard.js') }}"></script>
    <script src="{{ asset('js/dashboard/hw-paneles.js') }}"></script>
    <script src="{{ asset('js/dashboard/recepcionista.js') }}"></script>
@endpush
