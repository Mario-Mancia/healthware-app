@extends('layouts.impresion')

@section('titulo', 'HealthWare_Referencia_' . $referencia->numero_referencia)

@section('documento')
    @php
        $fmt = fn ($valor, $formato = 'd/m/Y') => $valor ? \Illuminate\Support\Carbon::parse($valor)->format($formato) : '—';
        $paciente = $referencia->paciente;
        $nombre = fn ($doctor) => trim(($doctor?->usuario?->nombres ?? '') . ' ' . ($doctor?->usuario?->apellidos ?? ''));
        $origen = $referencia->doctorOrigen;
        $destino = $referencia->doctorDestino;
        $nombreOrigen = $nombre($origen);
        $textoDestino = $destino
            ? $nombre($destino) . ($destino->especialidad?->especialidad ? ' · ' . $destino->especialidad->especialidad : '')
            : ($referencia->especialidadDestino?->especialidad ? 'Especialidad: ' . $referencia->especialidadDestino->especialidad : null);
    @endphp

    @include('impresion.partials.encabezado', [
        'titulo' => 'Referencia médica',
        'codigo' => $referencia->numero_referencia,
        'subtitulo' => 'Fecha: ' . $fmt($referencia->fecha_referencia),
    ])

    @include('impresion.partials.datos', ['filas' => [
        ['Paciente', trim(($paciente?->nombres ?? '') . ' ' . ($paciente?->apellidos ?? ''))],
        ['DUI', $paciente?->numero_identificacion ?: 'No registrado'],
        ['Fecha de nacimiento', $fmt($paciente?->fecha_nacimiento)],
        ['Prioridad', ucfirst((string) $referencia->prioridad)],
        ['Médico de origen', $nombreOrigen . ($origen?->especialidad?->especialidad ? ' · ' . $origen->especialidad->especialidad : '')],
        ['Referido a', $textoDestino],
        ['Estado', ucfirst((string) $referencia->estado)],
        ['Licencia del médico de origen', $origen?->numero_licencia],
    ]])

    <section class="imp-seccion">
        <h2>Detalle de la referencia</h2>
        <div class="imp-bloque">
            <h3>Motivo de la referencia</h3>
            <p class="imp-texto">{{ $referencia->motivo ?: '—' }}</p>
        </div>

        @if ($clinico)
            @foreach ([
                'Resumen clínico' => $referencia->resumen_clinico,
                'Estudios solicitados' => $referencia->estudios_solicitados,
                'Observaciones' => $referencia->observaciones,
            ] as $titulo => $texto)
                @if ($texto)
                    <div class="imp-bloque">
                        <h3>{{ $titulo }}</h3>
                        <p class="imp-texto">{{ $texto }}</p>
                    </div>
                @endif
            @endforeach
        @else
            <p class="imp-nota">El resumen clínico y los estudios solicitados no se incluyen en esta copia administrativa.</p>
        @endif
    </section>

    @include('impresion.partials.firmas_documento', ['firmas' => [
        ['Firma y sello del médico que refiere', $nombreOrigen, $origen?->numero_licencia ? 'Licencia N.º ' . $origen->numero_licencia : ''],
    ]])

    @include('impresion.partials.pie', ['generado' => $generado])
@endsection
