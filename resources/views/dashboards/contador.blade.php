@extends('layouts.app_layout')

@section('titulo', 'Panel del contador')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('contenido')

    <div class="hw-page hw-dashboard" data-dashboard data-url-datos="{{ route('dashboard.datos') }}">

        @include('dashboards.partials.cabecera', [
            'titulo' => 'Panel del contador',
            'subtitulo' => 'Facturación, cobros, cartera y lo que falta por facturar.',
            'icono' => 'account_balance',
            'rolEtiqueta' => 'Contador',
        ])

        {{-- RESUMEN --}}
        <section class="hw-section" aria-labelledby="dash-resumen">
            <div class="hw-section-heading">
                <span class="hw-section-overline">RESUMEN</span>
                <h2 id="dash-resumen">Indicadores clave</h2>
                <p>Facturado, cobrado, anuladas y rechazados siguen el período elegido; saldo y órdenes por facturar muestran la situación de hoy.</p>
            </div>

            <div class="hw-kpi-grid">
                @include('dashboards.partials.kpi', ['clave' => 'facturado', 'titulo' => 'Facturado', 'icono' => 'receipt_long', 'tono' => 'secondary'])
                @include('dashboards.partials.kpi', ['clave' => 'cobrado', 'titulo' => 'Cobrado', 'icono' => 'payments', 'tono' => 'success'])
                @include('dashboards.partials.kpi', ['clave' => 'saldo', 'titulo' => 'Saldo por cobrar', 'icono' => 'account_balance_wallet', 'tono' => 'tertiary'])
                @include('dashboards.partials.kpi', ['clave' => 'por_facturar', 'titulo' => 'Órdenes por facturar', 'icono' => 'pending_actions', 'tono' => 'primary'])
                @include('dashboards.partials.kpi', ['clave' => 'anuladas', 'titulo' => 'Facturas anuladas', 'icono' => 'cancel', 'tono' => 'warning'])
                @include('dashboards.partials.kpi', ['clave' => 'rechazados', 'titulo' => 'Pagos rechazados', 'icono' => 'credit_card_off', 'tono' => 'error'])
            </div>
        </section>

        {{-- FACTURACIÓN Y COBRO --}}
        <section class="hw-section" aria-labelledby="dash-finanzas">
            <div class="hw-section-heading">
                <span class="hw-section-overline">FACTURACIÓN Y COBRO</span>
                <h2 id="dash-finanzas">Lo facturado y lo cobrado</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-main">
                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Facturado frente a cobrado', 'descripcion' => 'Lo cobrado son los pagos aprobados; las facturas anuladas no cuentan.', 'icono' => 'bar_chart'])
                    <div class="hw-chart-container" data-grafico="facturado_cobrado"></div>
                    <div class="hw-chart-footnote" data-nota="facturado"></div>
                </article>

                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Requiere atención', 'descripcion' => 'Solo lo que está pendiente. Toque un renglón para ir a resolverlo.', 'icono' => 'notification_important'])
                    <div class="hw-chart-container" data-grafico="atencion"></div>
                </article>
            </div>

            <div class="hw-chart-grid hw-chart-grid-equal">
                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Métodos de pago', 'descripcion' => 'Cobrado en el período, efectivo frente a tarjeta.', 'icono' => 'credit_card'])
                    <div class="hw-chart-container" data-grafico="metodos_pago"></div>
                </article>

                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Cartera por antigüedad', 'descripcion' => 'Saldo pendiente de cobro hoy, según los días desde la emisión.', 'icono' => 'hourglass_top'])
                    <div class="hw-chart-container" data-grafico="cartera"></div>
                </article>
            </div>
        </section>

        {{-- SERVICIOS Y HOSPITALIZACIÓN --}}
        <section class="hw-section" aria-labelledby="dash-servicios">
            <div class="hw-section-heading">
                <span class="hw-section-overline">SERVICIOS Y HOSPITALIZACIÓN</span>
                <h2 id="dash-servicios">Qué se factura</h2>
            </div>

            <div class="hw-chart-grid hw-chart-grid-equal">
                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Servicios más facturados', 'descripcion' => 'Los seis servicios con mayor monto en el período.', 'icono' => 'medical_services'])
                    <div class="hw-chart-container" data-grafico="servicios"></div>
                </article>

                <article class="hw-panel">
                    @include('dashboards.partials.panel', ['titulo' => 'Cobro de hospitalización', 'descripcion' => 'Facturado y cobrado de las altas hospitalarias del período.', 'icono' => 'bed'])
                    <div class="hw-chart-container" data-grafico="cobro_hospitalario"></div>
                    <div class="hw-chart-footnote" data-nota="cobro_hospitalario"></div>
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
    <script src="{{ asset('js/dashboard/contador.js') }}"></script>
@endpush
