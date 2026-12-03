{{--
    Líneas de firma de un documento.
    Variable: $firmas = [['Firma y sello del médico', 'Dra. Ana Pérez', 'Licencia N.º 123'], ...]
--}}
<section class="imp-firmas" aria-label="Firmas">
    @foreach ($firmas as $firma)
        <div class="imp-firma">
            <div class="imp-firma-linea"></div>
            <strong>{{ $firma[0] }}</strong>
            <span>{{ $firma[1] ?? '' }}</span>
            <span>{{ $firma[2] ?? '' }}</span>
        </div>
    @endforeach
</section>
