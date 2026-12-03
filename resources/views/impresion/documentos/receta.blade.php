@extends('layouts.impresion')

@section('titulo', 'HealthWare_Receta_' . $codigo)

@section('documento')
    @php
        $fmt = fn ($valor, $formato = 'd/m/Y') => $valor ? \Illuminate\Support\Carbon::parse($valor)->format($formato) : '—';
        $registro = $receta->registroMedico;
        $paciente = $registro?->paciente;
        $doctor = $registro?->doctor;
        $nombreDoctor = trim(($doctor?->usuario?->nombres ?? '') . ' ' . ($doctor?->usuario?->apellidos ?? ''));
    @endphp

    @include('impresion.partials.encabezado', [
        'titulo' => 'Receta médica',
        'codigo' => $codigo,
        'subtitulo' => 'Fecha: ' . $fmt($receta->fecha_prescripcion, 'd/m/Y H:i'),
    ])

    @include('impresion.partials.datos', ['filas' => [
        ['Paciente', trim(($paciente?->nombres ?? '') . ' ' . ($paciente?->apellidos ?? ''))],
        ['DUI', $paciente?->numero_identificacion],
        ['Fecha de nacimiento', $fmt($paciente?->fecha_nacimiento)],
        ['Género', $paciente?->genero ? ucfirst((string) $paciente->genero) : null],
        ['Médico', $nombreDoctor],
        ['Especialidad', $doctor?->especialidad?->especialidad],
        ['N.º de licencia', $doctor?->numero_licencia],
    ]])

    <section class="imp-seccion">
        <h2>Medicamentos prescritos</h2>
        <table class="imp-tabla">
            <thead>
                <tr>
                    <th>N.º</th>
                    <th>Medicamento</th>
                    <th>Dosis</th>
                    <th>Frecuencia</th>
                    <th>Duración</th>
                    <th>Vía</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($receta->detalles as $i => $detalle)
                    <tr>
                        <td class="num">{{ $i + 1 }}</td>
                        <td>
                            <strong>{{ $detalle->medicamento?->nombre ?? '—' }}</strong>
                            @php($presentacion = trim(($detalle->medicamento?->presentacion ?? '') . ' ' . ($detalle->medicamento?->concentracion ?? '')))
                            @if ($presentacion !== '')
                                <br><small>{{ $presentacion }}</small>
                            @endif
                            @if ($detalle->instrucciones)
                                <br><small>{{ $detalle->instrucciones }}</small>
                            @endif
                        </td>
                        <td>{{ $detalle->dosis ?: '—' }}</td>
                        <td>{{ $detalle->frecuencia ?: '—' }}</td>
                        <td>{{ $detalle->duracion ?: '—' }}</td>
                        <td>{{ $detalle->via_administracion ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Sin medicamentos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @if ($receta->notas)
        <section class="imp-bloque">
            <h3>Indicaciones generales</h3>
            <p class="imp-texto">{{ $receta->notas }}</p>
        </section>
    @endif

    @include('impresion.partials.firmas_documento', ['firmas' => [
        ['Firma y sello del médico', $nombreDoctor, $doctor?->numero_licencia ? 'Licencia N.º ' . $doctor->numero_licencia : ''],
    ]])

    @include('impresion.partials.pie', ['generado' => $generado])
@endsection
