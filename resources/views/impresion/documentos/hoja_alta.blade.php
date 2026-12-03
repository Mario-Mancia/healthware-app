@extends('layouts.impresion')

@section('titulo', 'HealthWare_Hoja_de_alta_' . $ingreso->numero_ingreso)

@section('documento')
    @php
        $fmt = fn ($valor, $formato = 'd/m/Y') => $valor ? \Illuminate\Support\Carbon::parse($valor)->format($formato) : '—';
        $paciente = $ingreso->paciente;
        $doctor = $ingreso->doctor;
        $nombreDoctor = trim(($doctor?->usuario?->nombres ?? '') . ' ' . ($doctor?->usuario?->apellidos ?? ''));
        $etiquetaAlta = ['medica' => 'Alta médica', 'voluntaria' => 'Alta voluntaria', 'traslado' => 'Traslado a otro centro', 'defuncion' => 'Defunción'];
        $etiquetaTipo = ['emergencia' => 'Emergencia', 'observacion' => 'Observación', 'hospitalizacion' => 'Hospitalización'];
        $dias = number_format((float) $ingreso->diasEstancia(), 1);
    @endphp

    @include('impresion.partials.encabezado', [
        'titulo' => 'Hoja de alta',
        'codigo' => $ingreso->numero_ingreso,
        'subtitulo' => 'Alta: ' . $fmt($ingreso->fecha_alta, 'd/m/Y H:i'),
    ])

    @include('impresion.partials.datos', ['filas' => [
        ['Paciente', trim(($paciente?->nombres ?? '') . ' ' . ($paciente?->apellidos ?? ''))],
        ['DUI', $paciente?->numero_identificacion],
        ['Fecha de nacimiento', $fmt($paciente?->fecha_nacimiento)],
        ['Género', $paciente?->genero ? ucfirst((string) $paciente->genero) : null],
        ['Tipo de ingreso', $etiquetaTipo[$ingreso->tipo_ingreso] ?? ucfirst((string) $ingreso->tipo_ingreso)],
        ['Médico responsable', $nombreDoctor],
        ['Fecha de ingreso', $fmt($ingreso->fecha_ingreso, 'd/m/Y H:i')],
        ['Fecha de alta', $fmt($ingreso->fecha_alta, 'd/m/Y H:i')],
        ['Estancia', $dias . ' días'],
        ['Tipo de alta', $etiquetaAlta[$ingreso->tipo_alta] ?? $ingreso->tipo_alta],
        ['Especialidad', $doctor?->especialidad?->especialidad],
        ['Orden de cobro', $ingreso->orden?->numero_orden],
    ]])

    <section class="imp-seccion">
        <h2>Ubicación durante la estancia</h2>
        <table class="imp-tabla">
            <thead>
                <tr>
                    <th>Sala</th>
                    <th>Tipo de sala</th>
                    <th>Camilla</th>
                    <th>Desde</th>
                    <th>Hasta</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ingreso->estancias as $tramo)
                    <tr>
                        <td>{{ $tramo->camilla?->sala?->nombre ?? '—' }}</td>
                        <td>{{ $tramo->camilla?->sala?->tipoSala?->nombre ?? '—' }}</td>
                        <td>{{ $tramo->camilla?->codigo ?? '—' }}</td>
                        <td>{{ $fmt($tramo->fecha_inicio, 'd/m/Y H:i') }}</td>
                        <td>{{ $fmt($tramo->fecha_fin, 'd/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Sin ubicaciones registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @if ($verClinico)
        <section class="imp-seccion">
            <h2>Resumen clínico</h2>
            @foreach ([
                'Motivo de ingreso' => $ingreso->motivo_ingreso,
                'Diagnóstico' => $ingreso->diagnostico?->diagnostico,
                'Resumen del alta' => $ingreso->resumen_alta,
                'Indicaciones al alta' => $ingreso->indicaciones_alta,
                'Observaciones' => $ingreso->observaciones,
            ] as $titulo => $texto)
                @if ($texto)
                    <div class="imp-bloque">
                        <h3>{{ $titulo }}</h3>
                        <p class="imp-texto">{{ $texto }}</p>
                    </div>
                @endif
            @endforeach
        </section>
    @else
        <p class="imp-nota">El contenido clínico de esta hoja (motivo, diagnóstico, resumen e indicaciones) se omite porque su usuario no tiene acceso al expediente de este paciente.</p>
    @endif

    @include('impresion.partials.firmas_documento', ['firmas' => [
        ['Firma y sello del médico responsable', $nombreDoctor, $doctor?->numero_licencia ? 'Licencia N.º ' . $doctor->numero_licencia : ''],
        ['Firma del paciente o responsable', '', 'Nombre y DUI'],
    ]])

    @include('impresion.partials.pie', ['generado' => $generado])
@endsection
