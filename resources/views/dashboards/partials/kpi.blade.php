{{-- Tarjeta KPI. La rellena public/js/hw/hw-dashboard.js. Variables: $clave, $titulo, $icono, $tono --}}
<article class="hw-kpi-card" data-kpi="{{ $clave }}">
    <div class="hw-kpi-top">
        <span class="hw-kpi-icon hw-icon-{{ $tono ?? 'primary' }}">
            <span class="material-symbols-outlined">{{ $icono }}</span>
        </span>
        <h3 class="hw-kpi-title">{{ $titulo }}</h3>
    </div>
    <p class="hw-kpi-value" data-kpi-valor>—</p>
    <div class="hw-kpi-footer">
        <span class="hw-kpi-trend trend-neutro" data-kpi-delta hidden>
            <span class="material-symbols-outlined" data-delta-icono>remove</span>
            <span data-delta-texto></span>
        </span>
        <span class="hw-kpi-detail" data-kpi-detalle></span>
    </div>
</article>
