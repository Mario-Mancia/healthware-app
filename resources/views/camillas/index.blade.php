@extends('layouts.app_layout')

@section('titulo', 'Camillas')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/hospitalizacion.css') }}">
@endpush

@section('contenido')

    @php
        $rolActual = \Illuminate\Support\Str::of(auth()->user()?->rol?->rol ?? '')->ascii()->lower()->toString();
        $esAdmin = $rolActual === 'administrador';
        $esMedico = $rolActual === 'medico';
        $lista = $camillas ?? collect();
        // Valor y error de un campo, solo para el modal que se envió (al reabrirlo tras un error).
        $v = fn ($modal, $campo, $defecto = '') => old('_modal') === $modal ? old($campo, $defecto) : $defecto;
        $e = fn ($modal, $campo) => old('_modal') === $modal ? $errors->first($campo) : '';
        $salas = $salas ?? collect();
        $claseEstado = ['disponible' => 'success', 'ocupada' => 'warning', 'mantenimiento' => 'neutral'];
        $etiquetaEstado = ['disponible' => 'Disponible', 'ocupada' => 'Ocupada', 'mantenimiento' => 'En mantenimiento'];
    @endphp

    <div class="hw-page">

        {{-- ENCABEZADO --}}
        <header class="hw-header">
            <div class="hw-heading">
                <div class="hw-heading-icon">
                    <span class="material-symbols-outlined">king_bed</span>
                </div>
                <div>
                    <h1 class="hw-title">Camillas</h1>
                    <p class="hw-subtitle">Camas y camillas del hospital y su disponibilidad en este momento.</p>
                </div>
            </div>

            @if($esAdmin)
                <button type="button" class="btn btn-primary hw-create-button" data-bs-toggle="modal" data-bs-target="#modalNuevo">
                    <span class="material-symbols-outlined">add_circle</span>
                    Nueva camilla
                </button>
            @endif
        </header>

        {{-- SUPERFICIE --}}
        <section class="hw-surface">

            <div class="hw-surface-header">
                <div>
                    <h2 class="hw-surface-title">Camillas registradas</h2>
                    <p class="hw-surface-description">{{ $esAdmin ? 'Consulta y administra las camillas.' : 'Consulta de los datos registrados.' }}</p>
                </div>
                <div class="hw-record-indicator">
                    <span class="material-symbols-outlined">database</span>
                    <span>{{ $lista->count() }} registros</span>
                </div>
            </div>

            @if($lista->isEmpty())
                <div class="hw-empty">
                    <span class="material-symbols-outlined">king_bed</span>
                    <h3>Aún no hay registros</h3>
                    <p>Cuando existan datos aparecerán aquí.</p>
                </div>
            @else
                <div class="hw-toolbar">
                    <div class="hw-search">
                        <span class="material-symbols-outlined">search</span>
                        <input type="search" class="form-control" data-hw-buscar placeholder="Buscar en la tabla…" aria-label="Buscar en la tabla" autocomplete="off">
                        <button type="button" class="btn btn-icon hw-search-clear" data-hw-buscar-limpiar aria-label="Limpiar búsqueda">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <select class="form-select" data-hw-filtro-columna="1" aria-label="Filtrar por sala">
                        <option value="">Sala: todas</option>
                    </select>
                    <select class="form-select" data-hw-filtro-columna="2" aria-label="Filtrar por estado">
                        <option value="">Estado: todos</option>
                    </select>
                    <span class="hw-toolbar-count" data-hw-contador></span>
                    <button type="button" class="btn btn-text hw-toolbar-clear" data-filtros-limpiar>Limpiar filtros</button>
                </div>

                <div class="table-responsive hw-table-container">
                    <table id="tabla-camillas" class="table hw-data-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Código</th>
                                <th scope="col">Sala</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Ocupada por</th>
                                <th scope="col">Observaciones</th>
                                <th scope="col" class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lista as $item)
                                <tr>
                                    <td class="hw-mono">{{ $item->codigo }}</td>
                                    <td>
                                        <div class="hw-identity-data">
                                            <span class="hw-fullname">{{ $item->sala?->nombre ?? '—' }}</span>
                                            <span class="hw-identity-caption">{{ $item->sala?->tipoSala?->nombre ?? '—' }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="hw-status hw-status-{{ $claseEstado[$item->estado] ?? 'neutral' }}">
                                            <span class="hw-status-dot"></span>{{ $etiquetaEstado[$item->estado] ?? ucfirst($item->estado) }}
                                        </span>
                                    </td>
                                    <td>
                                        @php $ocupante = $item->estanciaActual?->ingreso; @endphp
                                        @if($ocupante)
                                            {{-- Un médico solo ve a quién atiende: para los demás pacientes, solo el número de ingreso. --}}
                                            <a href="{{ route('ingresos.detalle', ['ingreso' => $ocupante->id]) }}" class="hw-mono">{{ $ocupante->numero_ingreso }}</a>
                                            @unless($esMedico)
                                                <span class="hw-muted d-block">{{ trim(($ocupante->paciente?->nombres ?? '') . ' ' . ($ocupante->paciente?->apellidos ?? '')) ?: '—' }}</span>
                                            @endunless
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="hw-muted" title="{{ $item->observaciones }}">{{ \Illuminate\Support\Str::limit((string) ($item->observaciones ?? ''), 60) ?: '—' }}</td>
                                    <td>
                                        <div class="hw-actions">
                                            <button type="button" class="hw-action-button" data-bs-toggle="modal" data-bs-target="#modalVer"
                                                    data-id="{{ $item->id }}" title="Consultar" aria-label="Consultar">
                                                <span class="material-symbols-outlined">visibility</span>
                                            </button>
                                            @if($esAdmin)
                                                <button type="button" class="hw-action-button" data-bs-toggle="modal" data-bs-target="#modalEditar"
                                                        data-id="{{ $item->id }}" title="Editar" aria-label="Editar">
                                                    <span class="material-symbols-outlined">edit</span>
                                                </button>
                                                <button type="button" class="hw-action-button hw-action-delete" data-bs-toggle="modal" data-bs-target="#modalEliminar"
                                                        data-id="{{ $item->id }}" data-nombre="{{ $item->codigo }}" data-sub="{{ $item->sala?->nombre }}"
                                                        title="Eliminar" aria-label="Eliminar">
                                                    <span class="material-symbols-outlined">delete</span>
                                                </button>
                                            @endif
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

    {{-- MODAL: NUEVO --}}
    @if($esAdmin)
    <div class="modal fade hw-modal" id="modalNuevo" tabindex="-1" aria-labelledby="tituloNuevo" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="hw-modal-header">
                    <div class="hw-modal-heading">
                        <div class="hw-modal-icon"><span class="material-symbols-outlined">add_circle</span></div>
                        <div>
                            <h2 class="hw-modal-title" id="tituloNuevo">Registrar camilla</h2>
                            <p class="hw-modal-subtitle">Completa la información solicitada.</p>
                        </div>
                    </div>
                    <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form id="formNuevo" method="POST" action="{{ route('camillas.insertar') }}" novalidate>
                    @csrf
                    <input type="hidden" name="_modal" value="modalNuevo">

                    <div class="modal-body hw-modal-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <select name="id_sala" id="nuevo_id_sala" class="form-select {{ $e('modalNuevo', 'id_sala') ? 'is-invalid' : '' }}" required>
                                        <option value="">Seleccione la sala</option>
                                        @foreach($salas as $sala)
                                            <option value="{{ $sala->id }}" @selected((string) $v('modalNuevo', 'id_sala') === (string) $sala->id)>{{ $sala->codigo }} · {{ $sala->nombre }} ({{ $sala->tipoSala?->nombre }})</option>
                                        @endforeach
                                    </select>
                                    <label for="nuevo_id_sala">Sala</label>
                                </div>
                                @if($e('modalNuevo', 'id_sala'))<div class="invalid-feedback d-block">{{ $e('modalNuevo', 'id_sala') }}</div>@endif
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" name="codigo" id="nuevo_codigo" class="form-control {{ $e('modalNuevo', 'codigo') ? 'is-invalid' : '' }}" placeholder="Código de la camilla" maxlength="20" value="{{ $v('modalNuevo', 'codigo') }}" required>
                                    <label for="nuevo_codigo">Código de la camilla</label>
                                </div>
                                @if($e('modalNuevo', 'codigo'))<div class="invalid-feedback d-block">{{ $e('modalNuevo', 'codigo') }}</div>@endif
                                <div class="hw-field-hint">Único. Ejemplo: EMG-1-A.</div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <textarea name="observaciones" id="nuevo_observaciones" class="form-control {{ $e('modalNuevo', 'observaciones') ? 'is-invalid' : '' }}" placeholder="Observaciones" maxlength="250">{{ $v('modalNuevo', 'observaciones') }}</textarea>
                                    <label for="nuevo_observaciones">Observaciones</label>
                                </div>
                                @if($e('modalNuevo', 'observaciones'))<div class="invalid-feedback d-block">{{ $e('modalNuevo', 'observaciones') }}</div>@endif
                                <div class="hw-field-hint">Máximo 250 caracteres. Opcional.</div>
                            </div>
                        </div>
                    </div>

                    <div class="hw-modal-footer">
                        <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="material-symbols-outlined">save</span>
                            Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL: EDITAR --}}
    <div class="modal fade hw-modal" id="modalEditar" tabindex="-1" aria-labelledby="tituloEditar" aria-hidden="true"
         data-catalogo="editar" data-buscar-url="{{ route('camillas.buscar', ['id' => '__ID__']) }}">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="hw-modal-header">
                    <div class="hw-modal-heading">
                        <div class="hw-modal-icon"><span class="material-symbols-outlined">edit</span></div>
                        <div>
                            <h2 class="hw-modal-title" id="tituloEditar">Editar camilla #<span data-editar-id>{{ old('_modal') === 'modalEditar' ? old('_id') : '—' }}</span></h2>
                            <p class="hw-modal-subtitle">Actualiza la información y guarda los cambios.</p>
                        </div>
                    </div>
                    <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form id="formEditar" method="POST" data-url="{{ route('camillas.actualizar', ['camilla' => '__ID__']) }}" novalidate>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="modalEditar">
                    <input type="hidden" name="_id" value="{{ $v('modalEditar', '_id') }}">
                    <div class="alert alert-danger d-none" role="alert" data-catalogo-error></div>

                    <div class="modal-body hw-modal-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <select name="id_sala" id="editar_id_sala" class="form-select {{ $e('modalEditar', 'id_sala') ? 'is-invalid' : '' }}" required>
                                        <option value="">Seleccione la sala</option>
                                        @foreach($salas as $sala)
                                            <option value="{{ $sala->id }}" @selected((string) $v('modalEditar', 'id_sala') === (string) $sala->id)>{{ $sala->codigo }} · {{ $sala->nombre }} ({{ $sala->tipoSala?->nombre }})</option>
                                        @endforeach
                                    </select>
                                    <label for="editar_id_sala">Sala</label>
                                </div>
                                @if($e('modalEditar', 'id_sala'))<div class="invalid-feedback d-block">{{ $e('modalEditar', 'id_sala') }}</div>@endif
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" name="codigo" id="editar_codigo" class="form-control {{ $e('modalEditar', 'codigo') ? 'is-invalid' : '' }}" placeholder="Código de la camilla" maxlength="20" value="{{ $v('modalEditar', 'codigo') }}" required>
                                    <label for="editar_codigo">Código de la camilla</label>
                                </div>
                                @if($e('modalEditar', 'codigo'))<div class="invalid-feedback d-block">{{ $e('modalEditar', 'codigo') }}</div>@endif
                                <div class="hw-field-hint">Único. Ejemplo: EMG-1-A.</div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <select name="estado" id="editar_estado" class="form-select {{ $e('modalEditar', 'estado') ? 'is-invalid' : '' }}" data-bloquear-valor="ocupada">
                                        <option value="disponible" @selected($v('modalEditar', 'estado', 'disponible') === 'disponible')>Disponible</option>
                                        <option value="mantenimiento" @selected($v('modalEditar', 'estado') === 'mantenimiento')>En mantenimiento</option>
                                        <option value="ocupada" disabled @selected($v('modalEditar', 'estado') === 'ocupada')>Ocupada (la define el sistema)</option>
                                    </select>
                                    <label for="editar_estado">Estado</label>
                                </div>
                                @if($e('modalEditar', 'estado'))<div class="invalid-feedback d-block">{{ $e('modalEditar', 'estado') }}</div>@endif
                                <div class="hw-field-hint"><span data-bloqueado-nota="estado" hidden>Está ocupada: se libera sola al trasladar o dar el alta al paciente.</span>Una camilla nueva siempre nace disponible.</div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <textarea name="observaciones" id="editar_observaciones" class="form-control {{ $e('modalEditar', 'observaciones') ? 'is-invalid' : '' }}" placeholder="Observaciones" maxlength="250">{{ $v('modalEditar', 'observaciones') }}</textarea>
                                    <label for="editar_observaciones">Observaciones</label>
                                </div>
                                @if($e('modalEditar', 'observaciones'))<div class="invalid-feedback d-block">{{ $e('modalEditar', 'observaciones') }}</div>@endif
                                <div class="hw-field-hint">Máximo 250 caracteres. Opcional.</div>
                            </div>
                        </div>
                    </div>

                    <div class="hw-modal-footer">
                        <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="material-symbols-outlined">save</span>
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- MODAL: CONSULTA --}}
    <div class="modal fade hw-modal" id="modalVer" tabindex="-1" aria-labelledby="tituloVer" aria-hidden="true"
         data-catalogo="ver" data-buscar-url="{{ route('camillas.buscar', ['id' => '__ID__']) }}">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="hw-modal-header">
                    <div class="hw-modal-heading">
                        <div class="hw-modal-icon"><span class="material-symbols-outlined">visibility</span></div>
                        <div>
                            <h2 class="hw-modal-title" id="tituloVer">Detalle de la camilla</h2>
                            <p class="hw-modal-subtitle">Información completa del registro.</p>
                        </div>
                    </div>
                    <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <div class="alert alert-danger d-none" role="alert" data-catalogo-error></div>

                <div class="modal-body hw-modal-body">
                    <dl class="hw-detail-grid">
                        <div class="hw-detail-item"><dt>Identificador</dt><dd data-ver="id">—</dd></div>
                        <div class="hw-detail-item"><dt>Código</dt><dd data-ver="codigo">—</dd></div>
                        <div class="hw-detail-item"><dt>Sala</dt><dd data-ver="sala.nombre">—</dd></div>
                        <div class="hw-detail-item"><dt>Tipo de sala</dt><dd data-ver="sala.tipo_sala.nombre">—</dd></div>
                        <div class="hw-detail-item"><dt>Estado</dt><dd data-ver="estado">—</dd></div>
                        <div class="hw-detail-item"><dt>Tarifa por día (USD)</dt><dd data-ver="sala.tipo_sala.servicio.precio" data-formato="dinero">—</dd></div>
                        <div class="hw-detail-item is-wide"><dt>Observaciones</dt><dd data-ver="observaciones">—</dd></div>
                    </dl>
                </div>

                <div class="hw-modal-footer">
                    <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL: ELIMINAR --}}
    @if($esAdmin)
    <div class="modal fade hw-modal hw-delete-modal" id="modalEliminar" tabindex="-1" aria-labelledby="tituloEliminar" aria-hidden="true" data-catalogo="eliminar">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="hw-delete-content">
                    <div class="hw-delete-icon"><span class="material-symbols-outlined">delete</span></div>

                    <button type="button" class="hw-modal-close hw-delete-close" data-bs-dismiss="modal" aria-label="Cerrar">
                        <span class="material-symbols-outlined">close</span>
                    </button>

                    <div class="hw-delete-heading">
                        <span class="hw-delete-overline">Confirmación requerida</span>
                        <h2 id="tituloEliminar">¿Eliminar esta camilla?</h2>
                        <p>Esta acción no se puede deshacer desde la interfaz.</p>
                    </div>

                    <form id="formEliminar" method="POST" data-url="{{ route('camillas.eliminar', ['camilla' => '__ID__']) }}" novalidate>
                        @csrf
                        @method('DELETE')

                        <div class="hw-delete-identity">
                            <div class="hw-delete-avatar"><span class="material-symbols-outlined">king_bed</span></div>
                            <div class="hw-delete-data">
                                <span class="hw-delete-name" id="eliminar_nombre">—</span>
                                <span class="hw-delete-sub" id="eliminar_sub">—</span>
                                <span class="hw-delete-id">Identificador: #<span id="eliminar_id">—</span></span>
                            </div>
                        </div>

                        <div class="hw-delete-notice">
                            <span class="material-symbols-outlined">info</span>
                            <p>Solo se puede eliminar una camilla que nunca se haya usado en un ingreso: se conserva el historial.</p>
                        </div>

                        <div class="hw-delete-actions">
                            <button type="button" class="btn btn-tonal" data-bs-dismiss="modal">Conservar</button>
                            <button type="submit" class="btn hw-delete-confirm">
                                <span class="material-symbols-outlined">delete</span>
                                Eliminar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/hw/hw-catalogo.js') }}"></script>
    @include('components.reabrir_modal')
@endpush
