{{--
    Logo para los documentos impresos. Es lo único que lleva color (el resto sale en blanco y negro).
    Logo provisional: para usar el definitivo basta reemplazar este archivo (por ejemplo, con un <img>);
    todos los PDF para impresión y documentos lo toman de aquí.
--}}
<span class="imp-logo" role="img" aria-label="{{ config('clinica.nombre') }}">
    <svg class="imp-logo-marca" viewBox="0 0 48 48" width="40" height="40" aria-hidden="true" focusable="false">
        <path d="M24 3 6 10v13c0 11 7.6 19.4 18 22 10.4-2.6 18-11 18-22V10L24 3z" fill="#6750a4"/>
        <path d="M21 14h6v7h7v6h-7v7h-6v-7h-7v-6h7z" fill="#ffffff"/>
    </svg>
    <span class="imp-logo-nombre">{{ config('clinica.nombre') }}</span>
</span>
