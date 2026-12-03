@extends('layouts.app_layout')

@section('titulo', 'Panel del médico')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('contenido')

    <div class="hw-page hw-dashboard" data-dashboard data-url-datos="{{ route('dashboard.datos') }}">

        @include('dashboards.partials.cabecera', [
            'titulo' => 'Panel del médico',
            'subtitulo' => 'Su agenda, sus pacientes ingresados y lo que espera su respuesta.',
            'icono' => 'stethoscope',
            'rolEtiqueta' => 'Médico',
        ])

        {{-- RESUMEN --}}
        <section class="hw-section" aria-labelledby="dash-resumen">
            <div class="hw-section-heading">
                <span class="hw-section-overline">RESUMEN</span>
                <h2 id="dash-resumen">Indicadores clave</h2>
                <p>Atendidas e inasistencia siguen el período elegido; lo demás muestra la situación de hoy.</p>
            </div>

            <div class="hw-kpi-grid">
                @include('dashboards.partials.kpi', ['clave' => 'hoy', 'titulo' => 'Citas de hoy', 'icono' => 'today', 'tono' => 'primary'])
                @include('dashboards.partials.kpi', ['clave' => 'semana', 'titulo' => 'Próximos 7 días', 'icono' => 'date_range', 'tono' => 'secondary'])
                @include('dashboards.partials.kpi', ['clave' => 'atendidas', 'titulo' => 'Citas atendidas', 'icono' => 'task_alt', 'tono' => 'success'])
                @include('dashboards.partials.kpi', ['clave' => 'inasistencia', 'titulo' => 'Inasistencia', 'icono' => 'person_off', 'tono' => 'warning'])
                @include('dashboards.partials.kpi', ['clave' => 'hospitalizados', 'titulo' => 'Pacientes ingresados', 'icono' => 'bed', 'tono' => 'error'])
                @include('dashboards.partials.kpi', ['clave' => 'referencias', 'titulo' => 'Referencias recibidas', 'icono' => 'swap_horiz', 'tono' => 'tertiary'])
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
                    @include('dashboards.partials.panel', ['titulo' => 'Agenda de hoy', 'descripcion' => 'Sus citas del día por hora; no depende del período.', 'icono' => 'event_note'])
                    <div class="hw-chart-container" data-grafico="agenda"></div>
                </article>

                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Requiere atención', 'descripcion' => 'Solo lo que está pendiente. Toque un renglón para ir a resolverlo.', 'icono' => 'notification_important'])
                    <div class="hw-chart-container" data-grafico="atencion"></div>
                </article>
            </div>
        </section>

        {{-- ACTIVIDAD --}}
        <section class="hw-section" aria-labelledby="dash-actividad">
            <div class="hw-section-heading">
                <span class="hw-section-overline">ACTIVIDAD</span>
                <h2 id="dash-actividad">Carga de consulta</h2>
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

        {{-- HOSPITALIZACIÓN --}}
        <section class="hw-section" aria-labelledby="dash-ingresos">
            <div class="hw-section-heading">
                <span class="hw-section-overline">HOSPITALIZACIÓN</span>
                <h2 id="dash-ingresos">Sus pacientes ingresados</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-uno">
                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Días de estancia', 'descripcion' => 'Ingresos activos a su cargo. Rojo: ya es una estancia prolongada.', 'icono' => 'king_bed'])
                    <div class="hw-chart-container" data-grafico="mis_ingresos"></div>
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
    <script src="{{ asset('js/dashboard/medico.js') }}"></script>
@endpush
