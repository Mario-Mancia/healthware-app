@extends('layouts.app_layout')

@section('titulo', 'Panel del administrador')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('contenido')

    <div class="hw-page hw-dashboard" data-dashboard data-url-datos="{{ route('dashboard.datos') }}">

        @include('dashboards.partials.cabecera', [
            'titulo' => 'Panel del administrador',
            'subtitulo' => 'Lo esencial de la operación, las finanzas y la hospitalización para decidir.',
            'icono' => 'monitoring',
            'rolEtiqueta' => 'Administrador',
        ])

        {{-- RESUMEN --}}
        <section class="hw-section" aria-labelledby="dash-resumen">
            <div class="hw-section-heading">
                <span class="hw-section-overline">RESUMEN</span>
                <h2 id="dash-resumen">Indicadores clave</h2>
                <p>Los indicadores de citas y dinero siguen el período elegido; saldo y ocupación muestran la situación de hoy.</p>
            </div>

            <div class="hw-kpi-grid">
                @include('dashboards.partials.kpi', ['clave' => 'citas', 'titulo' => 'Citas agendadas', 'icono' => 'event_available', 'tono' => 'primary'])
                @include('dashboards.partials.kpi', ['clave' => 'inasistencia', 'titulo' => 'Inasistencia', 'icono' => 'person_off', 'tono' => 'warning'])
                @include('dashboards.partials.kpi', ['clave' => 'facturado', 'titulo' => 'Facturado', 'icono' => 'receipt_long', 'tono' => 'secondary'])
                @include('dashboards.partials.kpi', ['clave' => 'cobrado', 'titulo' => 'Cobrado', 'icono' => 'payments', 'tono' => 'success'])
                @include('dashboards.partials.kpi', ['clave' => 'saldo', 'titulo' => 'Saldo por cobrar', 'icono' => 'account_balance_wallet', 'tono' => 'tertiary'])
                @include('dashboards.partials.kpi', ['clave' => 'ocupacion', 'titulo' => 'Ocupación hospitalaria', 'icono' => 'bed', 'tono' => 'error'])
            </div>
        </section>

        {{-- OPERACIÓN --}}
        <section class="hw-section" aria-labelledby="dash-operacion">
            <div class="hw-section-heading">
                <span class="hw-section-overline">OPERACIÓN</span>
                <h2 id="dash-operacion">Citas y pendientes</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-main">
                <article class="hw-panel">
                    <div class="hw-panel-header">
                        <div>
                            <h3>Citas por estado</h3>
                            <p>Completadas, programadas, inasistencias y canceladas en el período.</p>
                        </div>
                        <span class="hw-panel-icon"><span class="material-symbols-outlined">calendar_month</span></span>
                    </div>
                    <div class="hw-chart-container" data-grafico="citas_estado"></div>
                </article>

                <article class="hw-panel">
                    <div class="hw-panel-header">
                        <div>
                            <h3>Requiere atención</h3>
                            <p>Solo lo que está pendiente. Toque un renglón para ir a resolverlo.</p>
                        </div>
                        <span class="hw-panel-icon"><span class="material-symbols-outlined">notification_important</span></span>
                    </div>
                    <div class="hw-chart-container" data-grafico="atencion"></div>
                </article>
            </div>
        </section>

        {{-- FINANZAS --}}
        <section class="hw-section" aria-labelledby="dash-finanzas">
            <div class="hw-section-heading">
                <span class="hw-section-overline">FINANZAS</span>
                <h2 id="dash-finanzas">Facturación y cobro</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-main">
                <article class="hw-panel">
                    <div class="hw-panel-header">
                        <div>
                            <h3>Facturado frente a cobrado</h3>
                            <p>Lo cobrado son los pagos aprobados; las facturas anuladas no cuentan.</p>
                        </div>
                        <span class="hw-panel-icon"><span class="material-symbols-outlined">bar_chart</span></span>
                    </div>
                    <div class="hw-chart-container" data-grafico="facturado_cobrado"></div>
                </article>

                <article class="hw-panel">
                    <div class="hw-panel-header">
                        <div>
                            <h3>Métodos de pago</h3>
                            <p>Cobrado en el período, efectivo frente a tarjeta.</p>
                        </div>
                        <span class="hw-panel-icon"><span class="material-symbols-outlined">credit_card</span></span>
                    </div>
                    <div class="hw-chart-container" data-grafico="metodos_pago"></div>
                </article>
            </div>

            <div class="hw-chart-grid hw-chart-grid-equal">
                <article class="hw-panel">
                    <div class="hw-panel-header">
                        <div>
                            <h3>Cartera por antigüedad</h3>
                            <p>Saldo pendiente de cobro hoy, según los días desde la emisión.</p>
                        </div>
                        <span class="hw-panel-icon"><span class="material-symbols-outlined">hourglass_top</span></span>
                    </div>
                    <div class="hw-chart-container" data-grafico="cartera"></div>
                </article>

                <article class="hw-panel">
                    <div class="hw-panel-header">
                        <div>
                            <h3>Servicios más facturados</h3>
                            <p>Los seis servicios con mayor monto en el período.</p>
                        </div>
                        <span class="hw-panel-icon"><span class="material-symbols-outlined">medical_services</span></span>
                    </div>
                    <div class="hw-chart-container" data-grafico="servicios"></div>
                </article>
            </div>
        </section>

        {{-- HOSPITALIZACIÓN --}}
        <section class="hw-section" aria-labelledby="dash-hospitalizacion">
            <div class="hw-section-heading">
                <span class="hw-section-overline">HOSPITALIZACIÓN</span>
                <h2 id="dash-hospitalizacion">Ingresos y camillas</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-main">
                <article class="hw-panel">
                    <div class="hw-panel-header">
                        <div>
                            <h3>Ingresos por tipo</h3>
                            <p>Emergencias, observación y hospitalización registradas en el período.</p>
                        </div>
                        <span class="hw-panel-icon"><span class="material-symbols-outlined">emergency</span></span>
                    </div>
                    <div class="hw-chart-container" data-grafico="ingresos_tipo"></div>
                    <div class="hw-chart-footnote" data-nota="hospitalizacion"></div>
                </article>

                <article class="hw-panel">
                    <div class="hw-panel-header">
                        <div>
                            <h3>Ocupación por sala</h3>
                            <p>Camillas ocupadas hoy. Rojo desde 90 %, ámbar desde 70 %.</p>
                        </div>
                        <span class="hw-panel-icon"><span class="material-symbols-outlined">king_bed</span></span>
                    </div>
                    <div class="hw-chart-container" data-grafico="ocupacion_salas"></div>
                </article>
            </div>
        </section>

        {{-- DEMANDA Y USUARIOS --}}
        <section class="hw-section" aria-labelledby="dash-demanda">
            <div class="hw-section-heading">
                <span class="hw-section-overline">DEMANDA Y USUARIOS</span>
                <h2 id="dash-demanda">Especialidades y cuentas</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-equal">
                <article class="hw-panel">
                    <div class="hw-panel-header">
                        <div>
                            <h3>Demanda por especialidad</h3>
                            <p>Citas del período (sin canceladas), las seis más solicitadas.</p>
                        </div>
                        <span class="hw-panel-icon"><span class="material-symbols-outlined">stethoscope</span></span>
                    </div>
                    <div class="hw-chart-container" data-grafico="demanda"></div>
                    <div class="hw-chart-footnote" data-nota="demanda"></div>
                </article>

                <article class="hw-panel">
                    <div class="hw-panel-header">
                        <div>
                            <h3>Usuarios por estado</h3>
                            <p>Cuentas del sistema según su estado actual.</p>
                        </div>
                        <span class="hw-panel-icon"><span class="material-symbols-outlined">groups</span></span>
                    </div>
                    <div class="hw-chart-container" data-grafico="usuarios"></div>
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
    <script src="{{ asset('js/dashboard/administrador.js') }}"></script>
@endpush
