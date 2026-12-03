{{--
    Cabecera de un panel del dashboard. Se usa dentro de <article class="hw-panel">:
        @include('dashboards.partials.panel', ['titulo' => ..., 'descripcion' => ..., 'icono' => ...])
--}}
<div class="hw-panel-header">
    <div>
        <h3>{{ $titulo }}</h3>
        <p>{{ $descripcion }}</p>
    </div>
    <span class="hw-panel-icon"><span class="material-symbols-outlined">{{ $icono }}</span></span>
</div>
