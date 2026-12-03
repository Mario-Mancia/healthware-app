{{--
    Pie de los documentos impresos: fecha de generación y usuario.
    Variable opcional $generado (texto). Si no se da, lo completa el JS en [data-imp-generado].
--}}
<footer class="imp-pie">
    <span data-imp-generado>{{ $generado ?? '' }}</span>
    <span>{{ config('clinica.nombre') }} · {{ trim((auth()->user()?->nombres ?? '') . ' ' . (auth()->user()?->apellidos ?? '')) }}</span>
</footer>
