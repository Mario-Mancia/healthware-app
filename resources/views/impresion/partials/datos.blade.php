{{--
    Cuadro de datos del documento: pares «etiqueta / valor» en tabla, dos pares por fila.

    Variables: $filas = [['Paciente', 'Ana Pérez'], ['DUI', '...'], ...]   (los null se omiten)
               $columnas (opcional, pares por fila; por defecto 2)
--}}
@php
    $porFila = $columnas ?? 2;
    $pares = array_chunk(array_values(array_filter($filas, fn ($fila) => $fila !== null)), $porFila);
@endphp
<table class="imp-tabla imp-datos">
    <tbody>
        @foreach ($pares as $par)
            <tr>
                @foreach ($par as $dato)
                    <th scope="row">{{ $dato[0] }}</th>
                    <td>{{ isset($dato[1]) && $dato[1] !== '' && $dato[1] !== null ? $dato[1] : '—' }}</td>
                @endforeach
                @if (count($par) < $porFila)
                    <td colspan="{{ ($porFila - count($par)) * 2 }}"></td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>
