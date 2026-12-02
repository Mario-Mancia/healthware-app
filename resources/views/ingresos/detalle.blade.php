@extends('layouts.app_layout')

@section('titulo', 'Ingreso ' . $ingreso->numero_ingreso)

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/clinico.css') }}">
    <link rel="stylesheet" href="{{ asset('css/hospitalizacion.css') }}">
@endpush

@section('contenido')

    @php
        $rolActual = \Illuminate\Support\Str::of(auth()->user()?->rol?->rol ?? '')->ascii()->lower()->toString();
        $fmt = fn ($valor, $formato = 'd/m/Y H:i') => $valor ? \Illuminate\Support\Carbon::parse($valor)->format($formato) : '—';
        $dinero = fn ($valor) => '$' . number_format((float) $valor, 2);
        $cantidad = fn ($valor) => rtrim(rtrim(number_format((float) $valor, 2), '0'), '.');

        $activo = $ingreso->esActivo();
        $paciente = $ingreso->paciente;
        $provisional = (bool) $paciente?->identidad_provisional;
        $nombrePaciente = trim(($paciente?->nombres ?? '') . ' ' . ($paciente?->apellidos ?? ''));
        $nombreDoctor = trim(($ingreso->doctor?->usuario?->nombres ?? '') . ' ' . ($ingreso->doctor?->usuario?->apellidos ?? ''));
        $camillaActual = $ingreso->estanciaActual?->camilla;
        $conCargosClinicos = ((float) $totales['medicamentos'] + (float) $totales['servicios']) > 0;

        $etiquetaTipo = ['emergencia' => 'Emergencia', 'observacion' => 'Observación', 'hospitalizacion' => 'Hospitalización'];
        $etiquetaPrioridad = ['normal' => 'Normal', 'prioritaria' => 'Prioritaria', 'urgente' => 'Urgente'];
        $etiquetaAlta = ['medica' => 'Alta médica', 'voluntaria' => 'Alta voluntaria', 'traslado' => 'Traslado a otro centro', 'defuncion' => 'Defunción'];
        $claseEstado = ['activo' => 'info', 'alta' => 'success', 'cancelado' => 'neutral'];
        $etiquetaEstado = ['activo' => 'Activo', 'alta' => 'Alta', 'cancelado' => 'Cancelado'];

        $v = fn ($modal, $campo, $defecto = '') => old('_modal') === $modal ? old($campo, $defecto) : $defecto;
        $e = fn ($modal, $campo) => old('_modal') === $modal ? $errors->first($campo) : '';
        $textoCamilla = fn ($camilla) => $camilla->codigo . ' · ' . ($camilla->sala?->nombre ?? '') . ' (' . ($camilla->sala?->tipoSala?->nombre ?? '') . ', $' . number_format($camilla->sala?->tipoSala?->tarifaDiaria() ?? 0, 2) . ' por día)';

        // Médico, administrador y recepción pueden trasladar o cancelar; el servidor valida el permiso real.
        $puedeGestionar = $activo && in_array($rolActual, ['administrador', 'medico', 'recepcionista'], true);
        $usuarioId = auth()->id();
        $puedeRetirar = fn ($registro) => $puedeRegistrarCargos
            && ($registro->id_usuario_creacion === null || (int) $registro->id_usuario_creacion === (int) $usuarioId);
    @endphp

    <div class="hw-page">

        {{-- ENCABEZADO --}}
        <header class="hw-header">
            <div class="hw-heading">
                <div class="hw-heading-icon">
                    <span class="material-symbols-outlined">bed</span>
                </div>
                <div>
                    <h1 class="hw-title">Ingreso {{ $ingreso->numero_ingreso }}</h1>
                    <p class="hw-subtitle">
                        {{ $nombrePaciente ?: '—' }} · {{ $etiquetaTipo[$ingreso->tipo_ingreso] ?? $ingreso->tipo_ingreso }}
                    </p>
                </div>
            </div>

            <div class="hw-document-actions">
                <a href="{{ route('ingresos') }}" class="btn btn-tonal">
                    <span class="material-symbols-outlined">arrow_back</span>
                    Volver al listado
                </a>
                @if($puedeGestionar)
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalTrasladar">
                        <span class="material-symbols-outlined">swap_horiz</span>
                        Trasladar
                    </button>
                    @unless($conCargosClinicos)
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalCancelar">
                            <span class="material-symbols-outlined">block</span>
                            Cancelar ingreso
                        </button>
                    @endunless
                @endif
                @if($activo && $puedeDarAlta)
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAlta">
                        <span class="material-symbols-outlined">logout</span>
                        Dar de alta
                    </button>
                @endif
            </div>
        </header>

        {{-- RESUMEN --}}
        <div class="hw-stats">
            <div class="hw-stat">
                <span class="material-symbols-outlined">schedule</span>
                <div><strong>{{ number_format($ingreso->diasEstancia(), 2) }}</strong><span>Días de estancia</span></div>
            </div>
            <div class="hw-stat">
                <span class="material-symbols-outlined">king_bed</span>
                <div><strong>{{ $dinero($totales['estadia']) }}</strong><span>Estadía</span></div>
            </div>
            <div class="hw-stat">
                <span class="material-symbols-outlined">medication</span>
                <div><strong>{{ $dinero($totales['medicamentos']) }}</strong><span>Medicamentos</span></div>
            </div>
            <div class="hw-stat">
                <span class="material-symbols-outlined">receipt_long</span>
                <div><strong>{{ $dinero($totales['cargos']) }}</strong><span>Total acumulado</span></div>
            </div>
        </div>

        @if($ingreso->estado === 'cancelado')
            <div class="hosp-aviso hosp-aviso-peligro" style="margin-inline: 0;">
                <span class="material-symbols-outlined">block</span>
                <p><strong>Ingreso cancelado.</strong> @if($verClinico || $rolActual === 'administrador'){{ $ingreso->motivo_cancelacion }}@endif</p>
            </div>
        @endif

        @if(!$verClinico)
            <div class="hosp-aviso" style="margin-inline: 0;">
                <span class="material-symbols-outlined">lock</span>
                <p>El contenido clínico (motivo, observaciones, diagnóstico, medicamentos, servicios y resumen de alta) solo lo ve el médico con relación asistencial activa con el paciente. Los totales sí se muestran.</p>
            </div>
        @endif

        {{-- DATOS GENERALES --}}
        <section class="hw-surface">
            <div class="hw-surface-header">
                <div>
                    <h2 class="hw-surface-title">Datos del ingreso</h2>
                    <p class="hw-surface-description">Paciente, responsable y ubicación actual.</p>
                </div>
                <span class="hw-status hw-status-{{ $claseEstado[$ingreso->estado] ?? 'neutral' }}">
                    <span class="hw-status-dot"></span>{{ $etiquetaEstado[$ingreso->estado] ?? ucfirst($ingreso->estado) }}
                </span>
            </div>

            <div class="hosp-cuerpo">
                <div class="hw-detail-grid">
                    <div class="hw-detail-item">
                        <span>Paciente</span>
                        <strong>{{ $nombrePaciente ?: '—' }}</strong>
                        @if($provisional)
                            <span class="hosp-etiquetas"><span class="hosp-etiqueta hosp-etiqueta-provisional">Identidad provisional</span></span>
                        @endif
                    </div>
                    <div class="hw-detail-item">
                        <span>{{ $provisional ? 'Identificación provisional' : 'DUI' }}</span>
                        <strong class="hw-mono">{{ $paciente?->numero_identificacion ?? '—' }}</strong>
                    </div>
                    <div class="hw-detail-item">
                        <span>Tipo y prioridad</span>
                        <strong>
                            {{ $etiquetaTipo[$ingreso->tipo_ingreso] ?? $ingreso->tipo_ingreso }}
                            · {{ $etiquetaPrioridad[$ingreso->prioridad] ?? $ingreso->prioridad }}
                        </strong>
                    </div>
                    <div class="hw-detail-item">
                        <span>Médico responsable</span>
                        <strong>{{ $nombreDoctor ?: '—' }}</strong>
                        @if($ingreso->doctor?->especialidad?->especialidad)
                            <span>{{ $ingreso->doctor->especialidad->especialidad }}</span>
                        @endif
                    </div>
                    <div class="hw-detail-item">
                        <span>Fecha de ingreso</span>
                        <strong>{{ $fmt($ingreso->fecha_ingreso) }}</strong>
                    </div>
                    <div class="hw-detail-item">
                        <span>Ubicación actual</span>
                        <strong>
                            @if($camillaActual)
                                {{ $camillaActual->codigo }} · {{ $camillaActual->sala?->nombre }}
                            @else
                                —
                            @endif
                        </strong>
                        @if($camillaActual)<span>{{ $camillaActual->sala?->tipoSala?->nombre }}</span>@endif
                    </div>
                    @if($ingreso->fecha_alta)
                        <div class="hw-detail-item">
                            <span>Fecha de alta</span>
                            <strong>{{ $fmt($ingreso->fecha_alta) }}</strong>
                        </div>
                        <div class="hw-detail-item">
                            <span>Tipo de alta</span>
                            <strong>{{ $etiquetaAlta[$ingreso->tipo_alta] ?? ($ingreso->tipo_alta ?: '—') }}</strong>
                        </div>
                        <div class="hw-detail-item">
                            <span>Dio el alta</span>
                            <strong>{{ trim(($ingreso->usuarioAlta?->nombres ?? '') . ' ' . ($ingreso->usuarioAlta?->apellidos ?? '')) ?: '—' }}</strong>
                        </div>
                    @endif
                    @if($ingreso->orden)
                        <div class="hw-detail-item">
                            <span>Orden de cobro</span>
                            <strong class="hw-mono">{{ $ingreso->orden->numero_orden }}</strong>
                        </div>
                    @endif
                </div>

                @if($verClinico)
                    @if($ingreso->motivo_ingreso)
                        <div class="hosp-bloque"><h3>Motivo del ingreso</h3><p class="hosp-texto">{{ $ingreso->motivo_ingreso }}</p></div>
                    @endif
                    @if($ingreso->observaciones)
                        <div class="hosp-bloque"><h3>Observaciones</h3><p class="hosp-texto">{{ $ingreso->observaciones }}</p></div>
                    @endif
                    @if($ingreso->diagnostico)
                        <div class="hosp-bloque"><h3>Diagnóstico</h3><p class="hosp-texto">{{ $ingreso->diagnostico->diagnostico ?? '—' }}</p></div>
                    @endif
                    @if($ingreso->resumen_alta)
                        <div class="hosp-bloque"><h3>Resumen del alta</h3><p class="hosp-texto">{{ $ingreso->resumen_alta }}</p></div>
                    @endif
                    @if($ingreso->indicaciones_alta)
                        <div class="hosp-bloque"><h3>Indicaciones al alta</h3><p class="hosp-texto">{{ $ingreso->indicaciones_alta }}</p></div>
                    @endif
                @endif
            </div>
        </section>

        {{-- ESTADÍA --}}
        <section class="hw-surface">
            <div class="hw-surface-header">
                <div>
                    <h2 class="hw-surface-title">Estadía</h2>
                    <p class="hw-surface-description">Un tramo por cada camilla ocupada. Se cobra por tiempo real con la tarifa del tipo de sala vigente al ocupar.</p>
                </div>
                <div class="hw-record-indicator">
                    <span class="material-symbols-outlined">timeline</span>
                    <span>{{ $ingreso->estancias->count() }} tramos</span>
                </div>
            </div>

            <div class="table-responsive hw-table-container">
                <table class="table hw-data-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Camilla</th>
                            <th>Desde</th>
                            <th>Hasta</th>
                            <th class="text-end">Días cobrables</th>
                            <th class="text-end">Tarifa diaria</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ingreso->estancias as $tramo)
                            <tr @class(['hosp-tramo-actual' => $tramo->estaAbierto()])>
                                <td>
                                    {{ $tramo->camilla?->codigo ?? '—' }}
                                    <span class="hw-muted d-block">{{ $tramo->camilla?->sala?->nombre }} · {{ $tramo->camilla?->sala?->tipoSala?->nombre }}</span>
                                    @if($tramo->motivo_traslado && $verClinico)
                                        <span class="hw-muted d-block">Traslado: {{ $tramo->motivo_traslado }}</span>
                                    @endif
                                </td>
                                <td>{{ $fmt($tramo->fecha_inicio) }}</td>
                                <td>{{ $tramo->estaAbierto() ? 'En curso' : $fmt($tramo->fecha_fin) }}</td>
                                <td class="text-end">{{ number_format($tramo->diasCobrables(), 2) }}</td>
                                <td class="text-end">{{ $dinero($tramo->tarifa_diaria) }}</td>
                                <td class="text-end">{{ $dinero($tramo->subtotal()) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center hw-muted">Sin tramos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- MEDICAMENTOS --}}
        <section class="hw-surface">
            <div class="hw-surface-header">
                <div>
                    <h2 class="hw-surface-title">Medicamentos administrados</h2>
                    <p class="hw-surface-description">Registro de uso con el precio vigente. No se maneja inventario.</p>
                </div>
                @if($activo && $puedeRegistrarCargos)
                    <button type="button" class="btn btn-primary hw-create-button" data-bs-toggle="modal" data-bs-target="#modalMedicamento">
                        <span class="material-symbols-outlined">add_circle</span>
                        Agregar medicamento
                    </button>
                @endif
            </div>

            @if(!$verClinico)
                <div class="hw-empty">
                    <span class="material-symbols-outlined">lock</span>
                    <h3>Contenido clínico reservado</h3>
                    <p>Total de medicamentos: {{ $dinero($totales['medicamentos']) }}.</p>
                </div>
            @elseif($ingreso->medicamentos->isEmpty())
                <div class="hw-empty">
                    <span class="material-symbols-outlined">medication</span>
                    <h3>Sin medicamentos registrados</h3>
                    <p>Los medicamentos que se agreguen se cobrarán al dar el alta.</p>
                </div>
            @else
                <div class="table-responsive hw-table-container">
                    <table class="table hw-data-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Medicamento</th>
                                <th>Fecha</th>
                                <th>Dosis</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end">Subtotal</th>
                                @if($activo)<th class="text-center">Acciones</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ingreso->medicamentos as $registro)
                                <tr>
                                    <td>
                                        {{ $registro->medicamento?->nombre ?? '—' }}
                                        <span class="hw-muted d-block">{{ $registro->medicamento?->presentacion }} {{ $registro->medicamento?->concentracion }}</span>
                                        @if($registro->observaciones)<span class="hw-muted d-block">{{ $registro->observaciones }}</span>@endif
                                    </td>
                                    <td>{{ $fmt($registro->fecha_administracion) }}</td>
                                    <td>{{ $registro->dosis ?: '—' }}</td>
                                    <td class="text-end">{{ $cantidad($registro->cantidad) }}</td>
                                    <td class="text-end">{{ $dinero($registro->precio_unitario) }}</td>
                                    <td class="text-end">{{ $dinero($registro->subtotal) }}</td>
                                    @if($activo)
                                        <td>
                                            <div class="hw-actions">
                                                @if($puedeRetirar($registro))
                                                    <form method="POST" action="{{ route('ingreso_medicamentos.eliminar', ['ingresoMedicamento' => $registro->id]) }}"
                                                          data-confirmar="¿Retirar este medicamento del ingreso?">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="hw-action-button hw-action-delete" title="Retirar" aria-label="Retirar medicamento">
                                                            <span class="material-symbols-outlined">delete</span>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- SERVICIOS --}}
        <section class="hw-surface">
            <div class="hw-surface-header">
                <div>
                    <h2 class="hw-surface-title">Servicios adicionales</h2>
                    <p class="hw-surface-description">Procedimientos, estudios u otros servicios prestados durante el ingreso.</p>
                </div>
                @if($activo && $puedeRegistrarCargos)
                    <button type="button" class="btn btn-primary hw-create-button" data-bs-toggle="modal" data-bs-target="#modalServicio">
                        <span class="material-symbols-outlined">add_circle</span>
                        Agregar servicio
                    </button>
                @endif
            </div>

            @if(!$verClinico)
                <div class="hw-empty">
                    <span class="material-symbols-outlined">lock</span>
                    <h3>Contenido clínico reservado</h3>
                    <p>Total de servicios: {{ $dinero($totales['servicios']) }}.</p>
                </div>
            @elseif($ingreso->servicios->isEmpty())
                <div class="hw-empty">
                    <span class="material-symbols-outlined">medical_services</span>
                    <h3>Sin servicios registrados</h3>
                    <p>Los servicios que se agreguen se cobrarán al dar el alta.</p>
                </div>
            @else
                <div class="table-responsive hw-table-container">
                    <table class="table hw-data-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Servicio</th>
                                <th>Fecha</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end">Subtotal</th>
                                @if($activo)<th class="text-center">Acciones</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ingreso->servicios as $registro)
                                <tr>
                                    <td>{{ $registro->descripcion ?: ($registro->servicio?->servicio ?? '—') }}</td>
                                    <td>{{ $fmt($registro->fecha_servicio) }}</td>
                                    <td class="text-end">{{ $cantidad($registro->cantidad) }}</td>
                                    <td class="text-end">{{ $dinero($registro->precio_unitario) }}</td>
                                    <td class="text-end">{{ $dinero($registro->subtotal) }}</td>
                                    @if($activo)
                                        <td>
                                            <div class="hw-actions">
                                                @if($puedeRetirar($registro))
                                                    <form method="POST" action="{{ route('ingreso_servicios.eliminar', ['ingresoServicio' => $registro->id]) }}"
                                                          data-confirmar="¿Retirar este servicio del ingreso?">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="hw-action-button hw-action-delete" title="Retirar" aria-label="Retirar servicio">
                                                            <span class="material-symbols-outlined">delete</span>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- TOTALES --}}
        <section class="hw-surface">
            <div class="hw-surface-header">
                <div>
                    <h2 class="hw-surface-title">Total acumulado</h2>
                    <p class="hw-surface-description">
                        {{ $activo ? 'Se calcula con el tiempo transcurrido hasta este momento.' : 'Importe final del ingreso.' }}
                        Al dar el alta se genera una orden pendiente de facturar (más el impuesto al emitir la factura).
                    </p>
                </div>
            </div>
            <div class="hosp-totales">
                <div><span>Estadía</span><span>{{ $dinero($totales['estadia']) }}</span></div>
                <div><span>Medicamentos</span><span>{{ $dinero($totales['medicamentos']) }}</span></div>
                <div><span>Servicios</span><span>{{ $dinero($totales['servicios']) }}</span></div>
                <div class="is-total"><span>Total</span><span>{{ $dinero($totales['cargos']) }}</span></div>
            </div>
        </section>
    </div>

    {{-- MODAL: TRASLADAR --}}
    @if($puedeGestionar)
        <div class="modal fade hw-modal" id="modalTrasladar" tabindex="-1" aria-labelledby="tmodalTrasladar" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="hw-modal-header">
                        <div class="hw-modal-heading">
                            <div class="hw-modal-icon"><span class="material-symbols-outlined">swap_horiz</span></div>
                            <div>
                                <h2 class="hw-modal-title" id="tmodalTrasladar">Trasladar de camilla</h2>
                                <p class="hw-modal-subtitle">Cierra el tramo actual y abre uno nuevo con la tarifa del tipo de sala de destino.</p>
                            </div>
                        </div>
                        <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('ingresos.trasladar', ['ingreso' => $ingreso->id]) }}" novalidate>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_modal" value="modalTrasladar">
                        <div class="modal-body hw-modal-body">
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <div class="form-floating">
                                        <select name="id_camilla" id="traslado_id_camilla" class="form-select {{ $e('modalTrasladar', 'id_camilla') ? 'is-invalid' : '' }}" required>
                                            <option value="">{{ $camillasDisponibles->isEmpty() ? 'No hay camillas disponibles' : 'Seleccione la camilla de destino' }}</option>
                                            @foreach($camillasDisponibles as $camilla)
                                                <option value="{{ $camilla->id }}" @selected((string) $v('modalTrasladar', 'id_camilla') === (string) $camilla->id)>{{ $textoCamilla($camilla) }}</option>
                                            @endforeach
                                        </select>
                                        <label for="traslado_id_camilla">Camilla de destino</label>
                                    </div>
                                    @if($e('modalTrasladar', 'id_camilla'))
                                        <div class="invalid-feedback d-block">{{ $e('modalTrasladar', 'id_camilla') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-12">
                                    <div class="form-floating">
                                        <textarea name="motivo_traslado" id="traslado_motivo" class="form-control hosp-textarea {{ $e('modalTrasladar', 'motivo_traslado') ? 'is-invalid' : '' }}"
                                                  placeholder="Motivo del traslado" maxlength="250" required>{{ $v('modalTrasladar', 'motivo_traslado') }}</textarea>
                                        <label for="traslado_motivo">Motivo del traslado</label>
                                    </div>
                                    @if($e('modalTrasladar', 'motivo_traslado'))
                                        <div class="invalid-feedback d-block">{{ $e('modalTrasladar', 'motivo_traslado') }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="hw-modal-footer">
                            <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">
                                <span class="material-symbols-outlined">swap_horiz</span>
                                Trasladar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- MODAL: CANCELAR --}}
        @unless($conCargosClinicos)
            <div class="modal fade hw-modal" id="modalCancelar" tabindex="-1" aria-labelledby="tmodalCancelar" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="hw-modal-header">
                            <div class="hw-modal-heading">
                                <div class="hw-modal-icon"><span class="material-symbols-outlined">block</span></div>
                                <div>
                                    <h2 class="hw-modal-title" id="tmodalCancelar">Cancelar ingreso</h2>
                                    <p class="hw-modal-subtitle">Para ingresos registrados por error. Libera la camilla y no genera cobro.</p>
                                </div>
                            </div>
                            <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                                <span class="material-symbols-outlined">close</span>
                            </button>
                        </div>
                        <form method="POST" action="{{ route('ingresos.cancelar', ['ingreso' => $ingreso->id]) }}" novalidate>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_modal" value="modalCancelar">
                            <div class="modal-body hw-modal-body">
                                <div class="hosp-aviso hosp-aviso-peligro" style="margin: 0 0 1rem;">
                                    <span class="material-symbols-outlined">warning</span>
                                    <p>Esta acción no se puede deshacer. Si el paciente recibió atención o medicamentos corresponde dar el alta, no cancelar.</p>
                                </div>
                                <div class="form-floating">
                                    <textarea name="motivo_cancelacion" id="cancelar_motivo" class="form-control hosp-textarea {{ $e('modalCancelar', 'motivo_cancelacion') ? 'is-invalid' : '' }}"
                                              placeholder="Motivo de la cancelación" maxlength="250" required>{{ $v('modalCancelar', 'motivo_cancelacion') }}</textarea>
                                    <label for="cancelar_motivo">Motivo de la cancelación (mínimo 10 caracteres)</label>
                                </div>
                                @if($e('modalCancelar', 'motivo_cancelacion'))
                                    <div class="invalid-feedback d-block">{{ $e('modalCancelar', 'motivo_cancelacion') }}</div>
                                @endif
                            </div>
                            <div class="hw-modal-footer">
                                <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Volver</button>
                                <button type="submit" class="btn btn-danger">
                                    <span class="material-symbols-outlined">block</span>
                                    Cancelar ingreso
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endunless
    @endif

    {{-- MODAL: ALTA --}}
    @if($activo && $puedeDarAlta)
        <div class="modal fade hw-modal" id="modalAlta" tabindex="-1" aria-labelledby="tmodalAlta" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="hw-modal-header">
                        <div class="hw-modal-heading">
                            <div class="hw-modal-icon"><span class="material-symbols-outlined">logout</span></div>
                            <div>
                                <h2 class="hw-modal-title" id="tmodalAlta">Dar de alta</h2>
                                <p class="hw-modal-subtitle">Cierra la estadía, libera la camilla y genera la orden de cobro con {{ $dinero($totales['cargos']) }} acumulados.</p>
                            </div>
                        </div>
                        <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('ingresos.alta', ['ingreso' => $ingreso->id]) }}" novalidate>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_modal" value="modalAlta">
                        <div class="modal-body hw-modal-body">
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <div class="form-floating">
                                        <select name="tipo_alta" id="alta_tipo" class="form-select {{ $e('modalAlta', 'tipo_alta') ? 'is-invalid' : '' }}" required>
                                            <option value="">Seleccione el tipo de alta</option>
                                            @foreach($tiposAlta as $tipo)
                                                <option value="{{ $tipo }}" @selected($v('modalAlta', 'tipo_alta') === $tipo)>{{ $etiquetaAlta[$tipo] ?? $tipo }}</option>
                                            @endforeach
                                        </select>
                                        <label for="alta_tipo">Tipo de alta</label>
                                    </div>
                                    @if($e('modalAlta', 'tipo_alta'))
                                        <div class="invalid-feedback d-block">{{ $e('modalAlta', 'tipo_alta') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-12">
                                    <div class="form-floating">
                                        <textarea name="resumen_alta" id="alta_resumen" class="form-control hosp-textarea {{ $e('modalAlta', 'resumen_alta') ? 'is-invalid' : '' }}"
                                                  placeholder="Resumen del alta" maxlength="5000" required>{{ $v('modalAlta', 'resumen_alta') }}</textarea>
                                        <label for="alta_resumen">Resumen clínico del alta</label>
                                    </div>
                                    @if($e('modalAlta', 'resumen_alta'))
                                        <div class="invalid-feedback d-block">{{ $e('modalAlta', 'resumen_alta') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-12">
                                    <div class="form-floating">
                                        <textarea name="indicaciones_alta" id="alta_indicaciones" class="form-control hosp-textarea {{ $e('modalAlta', 'indicaciones_alta') ? 'is-invalid' : '' }}"
                                                  placeholder="Indicaciones" maxlength="5000">{{ $v('modalAlta', 'indicaciones_alta') }}</textarea>
                                        <label for="alta_indicaciones">Indicaciones al paciente (opcional)</label>
                                    </div>
                                    @if($e('modalAlta', 'indicaciones_alta'))
                                        <div class="invalid-feedback d-block">{{ $e('modalAlta', 'indicaciones_alta') }}</div>
                                    @endif
                                </div>
                                @if($ingreso->tipo_ingreso === 'emergencia')
                                    <div class="col-md-12">
                                        <div class="hosp-aviso hosp-aviso-peligro" style="margin: 0;">
                                            <span class="material-symbols-outlined">info</span>
                                            <p>Al dar el alta de una emergencia se cierra la relación asistencial creada para ella: después ya no verá el contenido clínico del paciente, salvo que lo atienda por otra vía.</p>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="hw-modal-footer">
                            <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">
                                <span class="material-symbols-outlined">logout</span>
                                Confirmar alta
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- MODALES DE CARGOS --}}
    @if($activo && $puedeRegistrarCargos)
        <div class="modal fade hw-modal" id="modalMedicamento" tabindex="-1" aria-labelledby="tmodalMedicamento" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="hw-modal-header">
                        <div class="hw-modal-heading">
                            <div class="hw-modal-icon"><span class="material-symbols-outlined">medication</span></div>
                            <div>
                                <h2 class="hw-modal-title" id="tmodalMedicamento">Agregar medicamento</h2>
                                <p class="hw-modal-subtitle">Queda registrado con el precio vigente del catálogo.</p>
                            </div>
                        </div>
                        <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('ingreso_medicamentos.insertar') }}" novalidate data-estimar-cargo>
                        @csrf
                        <input type="hidden" name="_modal" value="modalMedicamento">
                        <input type="hidden" name="id_ingreso" value="{{ $ingreso->id }}">
                        <div class="modal-body hw-modal-body">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <div class="form-floating">
                                        <select name="id_medicamento" id="med_id" class="form-select {{ $e('modalMedicamento', 'id_medicamento') ? 'is-invalid' : '' }}" data-cargo-item required>
                                            <option value="" data-precio="0">Seleccione el medicamento</option>
                                            @foreach($medicamentos as $medicamento)
                                                <option value="{{ $medicamento->id }}" data-precio="{{ $medicamento->precio }}" @selected((string) $v('modalMedicamento', 'id_medicamento') === (string) $medicamento->id)>
                                                    {{ $medicamento->nombre }} {{ $medicamento->concentracion }} {{ $medicamento->presentacion }} · {{ $dinero($medicamento->precio) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <label for="med_id">Medicamento</label>
                                    </div>
                                    @if($e('modalMedicamento', 'id_medicamento'))
                                        <div class="invalid-feedback d-block">{{ $e('modalMedicamento', 'id_medicamento') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-4">
                                    <div class="form-floating">
                                        <input type="number" name="cantidad" id="med_cantidad" class="form-control {{ $e('modalMedicamento', 'cantidad') ? 'is-invalid' : '' }}"
                                               placeholder="Cantidad" min="0.01" step="0.01" value="{{ $v('modalMedicamento', 'cantidad', '1') }}" data-cargo-cantidad required>
                                        <label for="med_cantidad">Cantidad</label>
                                    </div>
                                    @if($e('modalMedicamento', 'cantidad'))
                                        <div class="invalid-feedback d-block">{{ $e('modalMedicamento', 'cantidad') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-12">
                                    <div class="form-floating">
                                        <input type="text" name="dosis" id="med_dosis" class="form-control {{ $e('modalMedicamento', 'dosis') ? 'is-invalid' : '' }}"
                                               placeholder="Dosis" maxlength="150" value="{{ $v('modalMedicamento', 'dosis') }}">
                                        <label for="med_dosis">Dosis (opcional)</label>
                                    </div>
                                    @if($e('modalMedicamento', 'dosis'))
                                        <div class="invalid-feedback d-block">{{ $e('modalMedicamento', 'dosis') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-12">
                                    <div class="form-floating">
                                        <textarea name="observaciones" id="med_observaciones" class="form-control hosp-textarea" placeholder="Observaciones" maxlength="500">{{ $v('modalMedicamento', 'observaciones') }}</textarea>
                                        <label for="med_observaciones">Observaciones (opcional)</label>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="hw-orden-total"><span>Importe estimado</span><strong data-cargo-estimado>$0.00</strong></div>
                                </div>
                            </div>
                        </div>
                        <div class="hw-modal-footer">
                            <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">
                                <span class="material-symbols-outlined">save</span>
                                Agregar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade hw-modal" id="modalServicio" tabindex="-1" aria-labelledby="tmodalServicio" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="hw-modal-header">
                        <div class="hw-modal-heading">
                            <div class="hw-modal-icon"><span class="material-symbols-outlined">medical_services</span></div>
                            <div>
                                <h2 class="hw-modal-title" id="tmodalServicio">Agregar servicio</h2>
                                <p class="hw-modal-subtitle">Queda registrado con el precio vigente del catálogo de servicios.</p>
                            </div>
                        </div>
                        <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('ingreso_servicios.insertar') }}" novalidate data-estimar-cargo>
                        @csrf
                        <input type="hidden" name="_modal" value="modalServicio">
                        <input type="hidden" name="id_ingreso" value="{{ $ingreso->id }}">
                        <div class="modal-body hw-modal-body">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <div class="form-floating">
                                        <select name="id_servicio" id="serv_id" class="form-select {{ $e('modalServicio', 'id_servicio') ? 'is-invalid' : '' }}" data-cargo-item required>
                                            <option value="" data-precio="0">Seleccione el servicio</option>
                                            @foreach($servicios as $servicio)
                                                <option value="{{ $servicio->id }}" data-precio="{{ $servicio->precio }}" @selected((string) $v('modalServicio', 'id_servicio') === (string) $servicio->id)>
                                                    {{ $servicio->servicio }} · {{ $dinero($servicio->precio) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <label for="serv_id">Servicio</label>
                                    </div>
                                    @if($e('modalServicio', 'id_servicio'))
                                        <div class="invalid-feedback d-block">{{ $e('modalServicio', 'id_servicio') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-4">
                                    <div class="form-floating">
                                        <input type="number" name="cantidad" id="serv_cantidad" class="form-control {{ $e('modalServicio', 'cantidad') ? 'is-invalid' : '' }}"
                                               placeholder="Cantidad" min="0.01" step="0.01" value="{{ $v('modalServicio', 'cantidad', '1') }}" data-cargo-cantidad required>
                                        <label for="serv_cantidad">Cantidad</label>
                                    </div>
                                    @if($e('modalServicio', 'cantidad'))
                                        <div class="invalid-feedback d-block">{{ $e('modalServicio', 'cantidad') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-12">
                                    <div class="form-floating">
                                        <input type="text" name="descripcion" id="serv_descripcion" class="form-control {{ $e('modalServicio', 'descripcion') ? 'is-invalid' : '' }}"
                                               placeholder="Descripción" maxlength="255" value="{{ $v('modalServicio', 'descripcion') }}">
                                        <label for="serv_descripcion">Descripción (opcional, por defecto el nombre del servicio)</label>
                                    </div>
                                    @if($e('modalServicio', 'descripcion'))
                                        <div class="invalid-feedback d-block">{{ $e('modalServicio', 'descripcion') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-12">
                                    <div class="hw-orden-total"><span>Importe estimado</span><strong data-cargo-estimado>$0.00</strong></div>
                                </div>
                            </div>
                        </div>
                        <div class="hw-modal-footer">
                            <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">
                                <span class="material-symbols-outlined">save</span>
                                Agregar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/ingreso/ingreso-detalle.js') }}"></script>
    @include('components.reabrir_modal')
@endpush
