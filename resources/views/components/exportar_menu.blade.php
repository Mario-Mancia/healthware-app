{{--
    Botón «Exportar». Con una sola opción es un botón simple; con varias, un menú.

    Variable: $opciones = [
        ['icono' => 'download', 'etiqueta' => 'CSV', 'nota' => '...', 'href' => '...'],        // enlace (descarga)
        ['icono' => 'picture_as_pdf', 'etiqueta' => '...', 'nota' => '...', 'exportar' => 'ejecutivo'],  // lo atiende el JS
    ]
--}}
@php($opciones = $opciones ?? [])
@if (count($opciones) === 1)
    @php($unica = $opciones[0])
    <a class="btn btn-outline-primary hw-exportar-boton" href="{{ $unica['href'] ?? '#' }}" rel="nofollow">
        <span class="material-symbols-outlined" aria-hidden="true">{{ $unica['icono'] ?? 'download' }}</span>
        {{ $unica['etiqueta'] }}
    </a>
@elseif (count($opciones) > 1)
    <div class="dropdown hw-exportar">
        <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="material-symbols-outlined" aria-hidden="true">ios_share</span>
            Exportar
        </button>
        <ul class="dropdown-menu dropdown-menu-end hw-exportar-menu">
            @foreach ($opciones as $opcion)
                <li>
                    @if (isset($opcion['exportar']))
                        <button type="button" class="dropdown-item" data-exportar="{{ $opcion['exportar'] }}">
                    @else
                        <a class="dropdown-item" href="{{ $opcion['href'] ?? '#' }}" rel="nofollow">
                    @endif
                        <span class="material-symbols-outlined" aria-hidden="true">{{ $opcion['icono'] ?? 'download' }}</span>
                        <span class="hw-exportar-texto">
                            <strong>{{ $opcion['etiqueta'] }}</strong>
                            @if (!empty($opcion['nota']))
                                <small>{{ $opcion['nota'] }}</small>
                            @endif
                        </span>
                    @if (isset($opcion['exportar']))
                        </button>
                    @else
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
