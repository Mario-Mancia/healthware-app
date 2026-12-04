@extends('layouts.app_layout')

@section('titulo', 'Ingresos hospitalarios')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/clinico.css') }}">
    <link rel="stylesheet" href="{{ asset('css/hospitalizacion.css') }}">
@endpush

@section('contenido')

    @php
        $rolActual = \Illuminate\Support\Str::of(auth()->user()?->rol?->rol ?? '')->ascii()->lower()->toString();
        $esMedico = $rolActual === 'medico';
        $lista = $ingresos ?? collect();
        $camillas = $camillasDisponibles ?? collect();
        $camillasEmergencia = $camillas->filter(fn ($camilla) => (bool) $camilla->sala?->tipoSala?->es_emergencia)->values();
        $fmt = fn ($valor, $formato = 'd/m/Y H:i') => $valor ? \Illuminate\Support\Carbon::parse($valor)->format($formato) : '—';

        $etiquetaTipo = ['emergencia' => 'Emergencia', 'observacion' => 'Observación', 'hospitalizacion' => 'Hospitalización'];
        $etiquetaPrioridad = ['normal' => 'Normal', 'prioritaria' => 'Prioritaria', 'urgente' => 'Urgente'];
        $claseEstado = ['activo' => 'info', 'alta' => 'success', 'cancelado' => 'neutral'];
        $etiquetaEstado = ['activo' => 'Activo', 'alta' => 'Alta', 'cancelado' => 'Cancelado'];

        // Valor, casilla y error de un campo, solo del modal que se envió (al reabrirlo tras un error).
        $v = fn ($modal, $campo, $defecto = '') => old('_modal') === $modal ? old($campo, $defecto) : $defecto;
        $e = fn ($modal, $campo) => old('_modal') === $modal ? $errors->first($campo) : '';
        $desconocido = old('_modal') === 'modalEmergencia' && (bool) old('paciente_desconocido');

        $nombreDoctor = fn ($doctor) => trim(($doctor->usuario?->nombres ?? '') . ' ' . ($doctor->usuario?->apellidos ?? ''))
            . ($doctor->especialidad?->especialidad ? ' · ' . $doctor->especialidad->especialidad : '');
        $textoCamilla = fn ($camilla) => $camilla->codigo . ' · ' . ($camilla->sala?->nombre ?? '') . ' (' . ($camilla->sala?->tipoSala?->nombre ?? '') . ', $' . number_format($camilla->sala?->tipoSala?->tarifaDiaria() ?? 0, 2) . ' por día)';
    @endphp

    <div class="hw-page">

        {{-- ENCABEZADO --}}
        <header class="hw-header">
            <div class="hw-heading">
                <div class="hw-heading-icon">
                    <span class="material-symbols-outlined">bed</span>
                </div>
                <div>
                    <h1 class="hw-title">Ingresos hospitalarios</h1>
                    <p class="hw-subtitle">Emergencias, observación y hospitalización: ubicación de cada paciente, traslados y alta.</p>
                </div>
            </div>

            <div class="hw-document-actions">
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalEmergencia">
                    <span class="material-symbols-outlined">emergency</span>
                    Registrar emergencia
                </button>
                <button type="button" class="btn btn-primary hw-create-button" data-bs-toggle="modal" data-bs-target="#modalNuevoIngreso">
                    <span class="material-symbols-outlined">add_circle</span>
                    Nuevo ingreso
                </button>
            </div>
        </header>

        {{-- RESUMEN --}}
        <div class="hw-stats">
            <div class="hw-stat">
                <span class="material-symbols-outlined">bed</span>
                <div><strong>{{ $lista->where('estado', 'activo')->count() }}</strong><span>Pacientes ingresados</span></div>
            </div>
            <div class="hw-stat">
                <span class="material-symbols-outlined">emergency</span>
                <div><strong>{{ $lista->where('estado', 'activo')->where('tipo_ingreso', 'emergencia')->count() }}</strong><span>Emergencias activas</span></div>
            </div>
            <div class="hw-stat">
                <span class="material-symbols-outlined">logout</span>
                <div><strong>{{ $lista->where('estado', 'alta')->count() }}</strong><span>Altas</span></div>
            </div>
            <div class="hw-stat">
                <span class="material-symbols-outlined">king_bed</span>
                <div><strong>{{ $camillas->count() }}</strong><span>Camillas disponibles</span></div>
            </div>
        </div>

        {{-- SUPERFICIE --}}
        <section class="hw-surface">

            <div class="hw-surface-header">
                <div>
                    <h2 class="hw-surface-title">Ingresos</h2>
                    <p class="hw-surface-description">
                        {{ $esMedico ? 'Los ingresos de los que usted es responsable y los de los pacientes que atiende.' : 'Todos los ingresos. El contenido clínico solo lo ve el médico que atiende al paciente.' }}
                    </p>
                </div>
                <div class="hw-record-indicator">
                    <span class="material-symbols-outlined">database</span>
                    <span>{{ $lista->count() }} registros</span>
                </div>
            </div>

            @if($lista->isEmpty())
                <div class="hw-empty">
                    <span class="material-symbols-outlined">bed</span>
                    <h3>Aún no hay ingresos</h3>
                    <p>Cuando se registre un ingreso o una emergencia aparecerá aquí.</p>
                </div>
            @else
                <div class="hw-toolbar">
                    <div class="hw-search">
                        <span class="material-symbols-outlined">search</span>
                        <input type="search" class="form-control" data-hw-buscar placeholder="Buscar por ingreso, paciente, DUI o camilla…" aria-label="Buscar en la tabla" autocomplete="off">
                        <button type="button" class="btn btn-icon hw-search-clear" data-hw-buscar-limpiar aria-label="Limpiar búsqueda">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <select class="form-select" data-hw-filtro-columna="2" aria-label="Filtrar por tipo">
                        <option value="">Tipo: todos</option>
                    </select>
                    <select class="form-select" data-hw-filtro-columna="6" aria-label="Filtrar por estado">
                        <option value="">Estado: todos</option>
                    </select>
                    <span class="hw-toolbar-count" data-hw-contador></span>
                    <button type="button" class="btn btn-text hw-toolbar-clear" data-filtros-limpiar>Limpiar filtros</button>
                </div>

                <div class="table-responsive hw-table-container">
                    <table id="tabla-ingresos" class="table hw-data-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Ingreso</th>
                                <th scope="col">Paciente</th>
                                <th scope="col">Tipo</th>
                                <th scope="col">Ubicación</th>
                                <th scope="col">Médico responsable</th>
                                <th scope="col">Fecha de ingreso</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lista as $item)
                                @php
                                    $camillaActual = $item->estanciaActual?->camilla;
                                    $provisional = (bool) $item->paciente?->identidad_provisional;
                                @endphp
                                <tr>
                                    <td class="hw-mono">{{ $item->numero_ingreso }}</td>
                                    <td>
                                        <div class="hw-identity-data">
                                            <span class="hw-fullname">{{ trim(($item->paciente?->nombres ?? '') . ' ' . ($item->paciente?->apellidos ?? '')) ?: '—' }}</span>
                                            <span class="hw-identity-caption">{{ $provisional ? 'ID provisional' : 'DUI' }} {{ $item->paciente?->numero_identificacion ?? '—' }}</span>
                                            @if($provisional)
                                                <span class="hosp-etiquetas"><span class="hosp-etiqueta hosp-etiqueta-provisional">Identidad provisional</span></span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <span class="d-none">{{ $etiquetaTipo[$item->tipo_ingreso] ?? $item->tipo_ingreso }}</span>
                                        <span class="hosp-etiquetas">
                                            <span class="hosp-etiqueta hosp-etiqueta-{{ $item->tipo_ingreso }}">{{ $etiquetaTipo[$item->tipo_ingreso] ?? $item->tipo_ingreso }}</span>
                                            @if($item->prioridad && $item->prioridad !== 'normal')
                                                <span class="hosp-etiqueta hosp-etiqueta-{{ $item->prioridad }}">{{ $etiquetaPrioridad[$item->prioridad] ?? $item->prioridad }}</span>
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        @if($camillaActual)
                                            {{ $camillaActual->codigo }}
                                            <span class="hw-muted d-block">{{ $camillaActual->sala?->nombre }} · {{ $camillaActual->sala?->tipoSala?->nombre }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        {{ trim(($item->doctor?->usuario?->nombres ?? '') . ' ' . ($item->doctor?->usuario?->apellidos ?? '')) ?: '—' }}
                                        <span class="hw-muted d-block">{{ $item->doctor?->especialidad?->especialidad }}</span>
                                    </td>
                                    <td>
                                        {{ $fmt($item->fecha_ingreso) }}
                                        @if($item->fecha_alta)
                                            <span class="hw-muted d-block">Alta: {{ $fmt($item->fecha_alta) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="hw-status hw-status-{{ $claseEstado[$item->estado] ?? 'neutral' }}">
                                            <span class="hw-status-dot"></span>{{ $etiquetaEstado[$item->estado] ?? ucfirst($item->estado) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="hw-actions">
                                            <a href="{{ route('ingresos.detalle', ['ingreso' => $item->id]) }}" class="hw-action-button"
                                               title="Ver ingreso" aria-label="Ver ingreso">
                                                <span class="material-symbols-outlined">visibility</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="hw-no-results">
                    <span class="material-symbols-outlined">search_off</span>
                    No se encontraron coincidencias con la búsqueda.
                </div>
            @endif

        </section>
    </div>

    {{-- MODAL: NUEVO INGRESO --}}
    <div class="modal fade hw-modal" id="modalNuevoIngreso" tabindex="-1" aria-labelledby="tmodalNuevoIngreso" aria-hidden="true" data-abrir-con-dui>
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="hw-modal-header">
                    <div class="hw-modal-heading">
                        <div class="hw-modal-icon"><span class="material-symbols-outlined">bed</span></div>
                        <div>
                            <h2 class="hw-modal-title" id="tmodalNuevoIngreso">Nuevo ingreso</h2>
                            <p class="hw-modal-subtitle">Observación u hospitalización de un paciente ya registrado. Para una emergencia use «Registrar emergencia».</p>
                        </div>
                    </div>
                    <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form id="formNuevoIngreso" method="POST" action="{{ route('ingresos.insertar') }}" novalidate>
                    @csrf
                    <input type="hidden" name="_modal" value="modalNuevoIngreso">

                    <div class="modal-body hw-modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                @include('components.campo_dui', ['id' => 'ingreso_dui_paciente', 'valor' => $v('modalNuevoIngreso', 'dui_paciente')])
                                @if($e('modalNuevoIngreso', 'dui_paciente'))
                                    <div class="invalid-feedback d-block">{{ $e('modalNuevoIngreso', 'dui_paciente') }}</div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                @if($esMedico)
                                    <div class="hosp-interruptor">
                                        <span class="material-symbols-outlined">stethoscope</span>
                                        <label><strong>Médico responsable: usted</strong><span>Solo puede ingresar a pacientes que atiende.</span></label>
                                    </div>
                                @else
                                    <div class="form-floating">
                                        <select name="id_doctor" id="ingreso_id_doctor" class="form-select {{ $e('modalNuevoIngreso', 'id_doctor') ? 'is-invalid' : '' }}" required>
                                            <option value="">Seleccione al médico responsable</option>
                                            @foreach($doctores as $doctor)
                                                <option value="{{ $doctor->id }}" @selected((string) $v('modalNuevoIngreso', 'id_doctor') === (string) $doctor->id)>{{ $nombreDoctor($doctor) }}</option>
                                            @endforeach
                                        </select>
                                        <label for="ingreso_id_doctor">Médico responsable</label>
                                    </div>
                                    @if($e('modalNuevoIngreso', 'id_doctor'))
                                        <div class="invalid-feedback d-block">{{ $e('modalNuevoIngreso', 'id_doctor') }}</div>
                                    @endif
                                @endif
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select name="tipo_ingreso" id="ingreso_tipo" class="form-select {{ $e('modalNuevoIngreso', 'tipo_ingreso') ? 'is-invalid' : '' }}" required>
                                        @foreach($tiposIngreso as $tipo)
                                            <option value="{{ $tipo }}" @selected($v('modalNuevoIngreso', 'tipo_ingreso', 'observacion') === $tipo)>{{ $etiquetaTipo[$tipo] ?? $tipo }}</option>
                                        @endforeach
                                    </select>
                                    <label for="ingreso_tipo">Tipo de ingreso</label>
                                </div>
                                @if($e('modalNuevoIngreso', 'tipo_ingreso'))
                                    <div class="invalid-feedback d-block">{{ $e('modalNuevoIngreso', 'tipo_ingreso') }}</div>
                                @endif
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select name="prioridad" id="ingreso_prioridad" class="form-select">
                                        @foreach($prioridades as $prioridad)
                                            <option value="{{ $prioridad }}" @selected($v('modalNuevoIngreso', 'prioridad', 'normal') === $prioridad)>{{ $etiquetaPrioridad[$prioridad] ?? $prioridad }}</option>
                                        @endforeach
                                    </select>
                                    <label for="ingreso_prioridad">Prioridad</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select name="id_camilla" id="ingreso_id_camilla" class="form-select {{ $e('modalNuevoIngreso', 'id_camilla') ? 'is-invalid' : '' }}" required>
                                        <option value="">{{ $camillas->isEmpty() ? 'No hay camillas disponibles' : 'Seleccione la camilla' }}</option>
                                        @foreach($camillas as $camilla)
                                            <option value="{{ $camilla->id }}" @selected((string) $v('modalNuevoIngreso', 'id_camilla') === (string) $camilla->id)>{{ $textoCamilla($camilla) }}</option>
                                        @endforeach
                                    </select>
                                    <label for="ingreso_id_camilla">Camilla</label>
                                </div>
                                @if($e('modalNuevoIngreso', 'id_camilla'))
                                    <div class="invalid-feedback d-block">{{ $e('modalNuevoIngreso', 'id_camilla') }}</div>
                                @endif
                            </div>

                            <div class="col-md-{{ $esMedico ? '6' : '12' }}">
                                <div class="form-floating">
                                    <select name="id_cita" id="ingreso_id_cita" class="form-select" data-dui-citas data-valor-inicial="{{ $v('modalNuevoIngreso', 'id_cita') }}">
                                        <option value="">Sin cita asociada</option>
                                    </select>
                                    <label for="ingreso_id_cita">Cita (opcional)</label>
                                </div>
                            </div>

                            @if($esMedico)
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <select name="id_registro_medico" id="ingreso_id_registro" class="form-select" data-dui-registros data-valor-inicial="{{ $v('modalNuevoIngreso', 'id_registro_medico') }}">
                                            <option value="">Sin registro médico</option>
                                        </select>
                                        <label for="ingreso_id_registro">Registro médico (opcional)</label>
                                    </div>
                                </div>
                            @endif

                            <div class="col-md-12">
                                <div class="form-floating">
                                    <input type="text" name="motivo_ingreso" id="ingreso_motivo" class="form-control {{ $e('modalNuevoIngreso', 'motivo_ingreso') ? 'is-invalid' : '' }}"
                                           placeholder="Motivo del ingreso" maxlength="255" value="{{ $v('modalNuevoIngreso', 'motivo_ingreso') }}" required>
                                    <label for="ingreso_motivo">Motivo del ingreso</label>
                                </div>
                                @if($e('modalNuevoIngreso', 'motivo_ingreso'))
                                    <div class="invalid-feedback d-block">{{ $e('modalNuevoIngreso', 'motivo_ingreso') }}</div>
                                @endif
                            </div>

                            <div class="col-md-12">
                                <div class="form-floating">
                                    <textarea name="observaciones" id="ingreso_observaciones" class="form-control hosp-textarea" placeholder="Observaciones" maxlength="2000">{{ $v('modalNuevoIngreso', 'observaciones') }}</textarea>
                                    <label for="ingreso_observaciones">Observaciones (opcional)</label>
                                </div>
                                <div class="hw-field-hint">Solo las verá el personal con relación asistencial con el paciente. La estadía se cobra por tiempo real con la tarifa del tipo de sala.</div>
                            </div>
                        </div>
                    </div>

                    <div class="hw-modal-footer">
                        <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="material-symbols-outlined">save</span>
                            Registrar ingreso
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL: EMERGENCIA --}}
    <div class="modal fade hw-modal" id="modalEmergencia" tabindex="-1" aria-labelledby="tmodalEmergencia" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="hw-modal-header">
                    <div class="hw-modal-heading">
                        <div class="hw-modal-icon"><span class="material-symbols-outlined">emergency</span></div>
                        <div>
                            <h2 class="hw-modal-title" id="tmodalEmergencia">Registrar emergencia</h2>
                            <p class="hw-modal-subtitle">Se ubica en una camilla de emergencias. Si el paciente llega sin documento se crea con identidad provisional.</p>
                        </div>
                    </div>
                    <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form id="formEmergencia" method="POST" action="{{ route('ingresos.emergencia') }}" novalidate>
                    @csrf
                    <input type="hidden" name="_modal" value="modalEmergencia">

                    <div class="modal-body hw-modal-body">
                        <div class="row g-3">

                            <div class="col-md-12">
                                <div class="hosp-interruptor">
                                    <input type="hidden" name="paciente_desconocido" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" name="paciente_desconocido" id="emergencia_desconocido" value="1" data-emergencia-desconocido @checked($desconocido)>
                                    <label for="emergencia_desconocido">
                                        <strong>Paciente sin documento o sin identificar</strong>
                                        <span>Se crea con identificación provisional (EMG-000001). Se regulariza después editando al paciente con su documento real.</span>
                                    </label>
                                </div>
                            </div>

                            {{-- Paciente con DUI --}}
                            <div class="col-md-6" data-hosp-bloque="con-dui" @if($desconocido) hidden @endif>
                                <div class="form-floating">
                                    <input type="text" name="dui_paciente" id="emergencia_dui" class="form-control {{ $e('modalEmergencia', 'dui_paciente') ? 'is-invalid' : '' }}"
                                           placeholder="00000000-0" maxlength="10" inputmode="numeric" autocomplete="off"
                                           value="{{ $v('modalEmergencia', 'dui_paciente') }}" data-emergencia-dui @disabled($desconocido)>
                                    <label for="emergencia_dui">DUI del paciente</label>
                                </div>
                                @if($e('modalEmergencia', 'dui_paciente'))
                                    <div class="invalid-feedback d-block">{{ $e('modalEmergencia', 'dui_paciente') }}</div>
                                @endif
                                <div class="hw-field-hint">En una emergencia puede registrar a un paciente que aún no atiende.</div>
                                <div class="form-check hw-doc-alterno">
                                    <input class="form-check-input" type="checkbox" name="documento_alterno" id="emergencia_alterno" value="1" data-documento-alterno @checked(old('_modal') === 'modalEmergencia' && old('documento_alterno')) @disabled($desconocido)>
                                    <label class="form-check-label" for="emergencia_alterno">El paciente no tiene DUI (usar otro documento)</label>
                                </div>
                            </div>

                            @if($esMedico)
                                <div class="col-md-6" data-hosp-bloque="con-dui" @if($desconocido) hidden @endif>
                                    <div class="form-floating">
                                        <textarea name="motivo_acceso" id="emergencia_motivo_acceso" class="form-control {{ $e('modalEmergencia', 'motivo_acceso') ? 'is-invalid' : '' }}"
                                                  placeholder="Justificación del acceso" maxlength="500" @disabled($desconocido)>{{ $v('modalEmergencia', 'motivo_acceso') }}</textarea>
                                        <label for="emergencia_motivo_acceso">Justificación del acceso al expediente</label>
                                    </div>
                                    @if($e('modalEmergencia', 'motivo_acceso'))
                                        <div class="invalid-feedback d-block">{{ $e('modalEmergencia', 'motivo_acceso') }}</div>
                                    @endif
                                    <div class="hw-field-hint">Obligatoria (mínimo 20 caracteres) solo si usted aún no atiende al paciente: queda registrada como acceso excepcional y la revisa un administrador.</div>
                                </div>
                            @endif

                            {{-- Paciente desconocido --}}
                            <div class="col-md-6" data-hosp-bloque="desconocido" @unless($desconocido) hidden @endunless>
                                <div class="form-floating">
                                    <input type="text" name="nombres" id="emergencia_nombres" class="form-control {{ $e('modalEmergencia', 'nombres') ? 'is-invalid' : '' }}"
                                           placeholder="Nombres" maxlength="100" value="{{ $v('modalEmergencia', 'nombres') }}" @disabled(!$desconocido)>
                                    <label for="emergencia_nombres">Nombres (si se conocen)</label>
                                </div>
                                @if($e('modalEmergencia', 'nombres'))
                                    <div class="invalid-feedback d-block">{{ $e('modalEmergencia', 'nombres') }}</div>
                                @endif
                                <div class="hw-field-hint">Si se deja vacío queda «Paciente sin identificar».</div>
                            </div>
                            <div class="col-md-6" data-hosp-bloque="desconocido" @unless($desconocido) hidden @endunless>
                                <div class="form-floating">
                                    <input type="text" name="apellidos" id="emergencia_apellidos" class="form-control {{ $e('modalEmergencia', 'apellidos') ? 'is-invalid' : '' }}"
                                           placeholder="Apellidos" maxlength="100" value="{{ $v('modalEmergencia', 'apellidos') }}" @disabled(!$desconocido)>
                                    <label for="emergencia_apellidos">Apellidos (si se conocen)</label>
                                </div>
                                @if($e('modalEmergencia', 'apellidos'))
                                    <div class="invalid-feedback d-block">{{ $e('modalEmergencia', 'apellidos') }}</div>
                                @endif
                            </div>
                            <div class="col-md-3" data-hosp-bloque="desconocido" @unless($desconocido) hidden @endunless>
                                <div class="form-floating">
                                    <select name="genero" id="emergencia_genero" class="form-select {{ $e('modalEmergencia', 'genero') ? 'is-invalid' : '' }}" @disabled(!$desconocido)>
                                        <option value="">Seleccione</option>
                                        <option value="Masculino" @selected($v('modalEmergencia', 'genero') === 'Masculino')>Masculino</option>
                                        <option value="Femenino" @selected($v('modalEmergencia', 'genero') === 'Femenino')>Femenino</option>
                                    </select>
                                    <label for="emergencia_genero">Género</label>
                                </div>
                                @if($e('modalEmergencia', 'genero'))
                                    <div class="invalid-feedback d-block">{{ $e('modalEmergencia', 'genero') }}</div>
                                @endif
                            </div>
                            <div class="col-md-3" data-hosp-bloque="desconocido" @unless($desconocido) hidden @endunless>
                                <div class="form-floating">
                                    <input type="number" name="edad_aproximada" id="emergencia_edad" class="form-control {{ $e('modalEmergencia', 'edad_aproximada') ? 'is-invalid' : '' }}"
                                           placeholder="Edad aproximada" min="0" max="120" step="1" value="{{ $v('modalEmergencia', 'edad_aproximada') }}" @disabled(!$desconocido)>
                                    <label for="emergencia_edad">Edad aproximada (años)</label>
                                </div>
                                @if($e('modalEmergencia', 'edad_aproximada'))
                                    <div class="invalid-feedback d-block">{{ $e('modalEmergencia', 'edad_aproximada') }}</div>
                                @endif
                            </div>
                            <div class="col-md-3" data-hosp-bloque="desconocido" @unless($desconocido) hidden @endunless>
                                <div class="form-floating">
                                    <input type="text" name="nombre_contacto_emergencia" id="emergencia_contacto" class="form-control"
                                           placeholder="Contacto" maxlength="150" value="{{ $v('modalEmergencia', 'nombre_contacto_emergencia') }}" @disabled(!$desconocido)>
                                    <label for="emergencia_contacto">Contacto (opcional)</label>
                                </div>
                            </div>
                            <div class="col-md-3" data-hosp-bloque="desconocido" @unless($desconocido) hidden @endunless>
                                <div class="form-floating">
                                    <input type="text" name="telefono_contacto_emergencia" id="emergencia_telefono" class="form-control"
                                           placeholder="Teléfono del contacto" maxlength="25" value="{{ $v('modalEmergencia', 'telefono_contacto_emergencia') }}" @disabled(!$desconocido)>
                                    <label for="emergencia_telefono">Teléfono del contacto</label>
                                </div>
                            </div>

                            {{-- Datos de la emergencia --}}
                            <div class="col-md-6">
                                @if($esMedico)
                                    <div class="hosp-interruptor">
                                        <span class="material-symbols-outlined">stethoscope</span>
                                        <label><strong>Médico responsable: usted</strong><span>Queda como responsable de la emergencia.</span></label>
                                    </div>
                                @else
                                    <div class="form-floating">
                                        <select name="id_doctor" id="emergencia_id_doctor" class="form-select {{ $e('modalEmergencia', 'id_doctor') ? 'is-invalid' : '' }}" required>
                                            <option value="">Seleccione al médico responsable</option>
                                            @foreach($doctores as $doctor)
                                                <option value="{{ $doctor->id }}" @selected((string) $v('modalEmergencia', 'id_doctor') === (string) $doctor->id)>{{ $nombreDoctor($doctor) }}</option>
                                            @endforeach
                                        </select>
                                        <label for="emergencia_id_doctor">Médico responsable</label>
                                    </div>
                                    @if($e('modalEmergencia', 'id_doctor'))
                                        <div class="invalid-feedback d-block">{{ $e('modalEmergencia', 'id_doctor') }}</div>
                                    @endif
                                @endif
                            </div>

                            <div class="col-md-3">
                                <div class="form-floating">
                                    <select name="prioridad" id="emergencia_prioridad" class="form-select">
                                        @foreach($prioridades as $prioridad)
                                            <option value="{{ $prioridad }}" @selected($v('modalEmergencia', 'prioridad', 'urgente') === $prioridad)>{{ $etiquetaPrioridad[$prioridad] ?? $prioridad }}</option>
                                        @endforeach
                                    </select>
                                    <label for="emergencia_prioridad">Prioridad</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-floating">
                                    <select name="id_camilla" id="emergencia_id_camilla" class="form-select {{ $e('modalEmergencia', 'id_camilla') ? 'is-invalid' : '' }}" required>
                                        <option value="">{{ $camillasEmergencia->isEmpty() ? 'No hay camillas de emergencias disponibles' : 'Seleccione la camilla' }}</option>
                                        @foreach($camillasEmergencia as $camilla)
                                            <option value="{{ $camilla->id }}" @selected((string) $v('modalEmergencia', 'id_camilla') === (string) $camilla->id)>{{ $textoCamilla($camilla) }}</option>
                                        @endforeach
                                    </select>
                                    <label for="emergencia_id_camilla">Camilla de emergencias</label>
                                </div>
                                @if($e('modalEmergencia', 'id_camilla'))
                                    <div class="invalid-feedback d-block">{{ $e('modalEmergencia', 'id_camilla') }}</div>
                                @endif
                            </div>

                            <div class="col-md-12">
                                <div class="form-floating">
                                    <input type="text" name="motivo_ingreso" id="emergencia_motivo" class="form-control {{ $e('modalEmergencia', 'motivo_ingreso') ? 'is-invalid' : '' }}"
                                           placeholder="Motivo de la emergencia" maxlength="255" value="{{ $v('modalEmergencia', 'motivo_ingreso') }}" required>
                                    <label for="emergencia_motivo">Motivo de la emergencia</label>
                                </div>
                                @if($e('modalEmergencia', 'motivo_ingreso'))
                                    <div class="invalid-feedback d-block">{{ $e('modalEmergencia', 'motivo_ingreso') }}</div>
                                @endif
                            </div>

                            <div class="col-md-12">
                                <div class="form-floating">
                                    <textarea name="observaciones" id="emergencia_observaciones" class="form-control hosp-textarea" placeholder="Observaciones" maxlength="2000">{{ $v('modalEmergencia', 'observaciones') }}</textarea>
                                    <label for="emergencia_observaciones">Observaciones (opcional)</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="hw-modal-footer">
                        <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="material-symbols-outlined">emergency</span>
                            Registrar emergencia
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/hw/hw-dui.js') }}"></script>
    <script src="{{ asset('js/ingreso/ingresos.js') }}"></script>
    @include('components.reabrir_modal')
@endpush
