@extends('layouts.impresion')

@section('titulo', 'HealthWare_Constancia_de_cita_' . $codigo)

@section('documento')
    @php
        $fmt = fn ($valor, $formato = 'd/m/Y') => $valor ? \Illuminate\Support\Carbon::parse($valor)->format($formato) : '—';
        $paciente = $cita->paciente;
        $nombrePaciente = trim(($paciente?->nombres ?? '') . ' ' . ($paciente?->apellidos ?? ''));
        $nombreDoctor = trim(($cita->doctor?->usuario?->nombres ?? '') . ' ' . ($cita->doctor?->usuario?->apellidos ?? ''));
        $horario = substr((string) $cita->hora_inicio, 0, 5) . ' a ' . substr((string) $cita->hora_fin, 0, 5);
        $estados = ['programada' => 'Programada', 'completada' => 'Completada', 'cancelada' => 'Cancelada', 'no_asistio' => 'No asistió', 'reprogramada' => 'Reprogramada'];
    @endphp

    @include('impresion.partials.encabezado', [
        'titulo' => 'Constancia de cita',
        'codigo' => $codigo,
        'subtitulo' => 'Fecha de la cita: ' . $fmt($cita->fecha_cita),
    ])

    @include('impresion.partials.datos', ['filas' => [
        ['Paciente', $nombrePaciente],
        ['DUI', $paciente?->numero_identificacion],
        ['Fecha', $fmt($cita->fecha_cita)],
        ['Horario', $horario],
        ['Médico', $nombreDoctor],
        ['Especialidad', $cita->doctor?->especialidad?->especialidad],
        ['Estado de la cita', $estados[$cita->estado] ?? ucfirst(str_replace('_', ' ', (string) $cita->estado))],
        ['Referencia', $cita->referenciaMedica?->numero_referencia],
    ]])

    <p class="imp-parrafo">
        Se hace constar que <strong>{{ $nombrePaciente ?: 'el paciente' }}</strong> tiene registrada una cita
        {{ $nombreDoctor ? 'con ' . $nombreDoctor : 'médica' }}
        el {{ $fmt($cita->fecha_cita) }}, en el horario de {{ $horario }}.
    </p>

    @include('impresion.partials.firmas_documento', ['firmas' => [
        ['Sello y firma de recepción', '', config('clinica.nombre')],
    ]])

    @include('impresion.partials.pie', ['generado' => $generado])
@endsection
