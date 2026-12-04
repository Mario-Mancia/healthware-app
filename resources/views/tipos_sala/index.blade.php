@extends('layouts.app_layout')

@section('titulo', 'Tipos de sala')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/hospitalizacion.css') }}">
@endpush

@section('contenido')

    @php
        $rolActual = \Illuminate\Support\Str::of(auth()->user()?->rol?->rol ?? '')->ascii()->lower()->toString();
        $esAdmin = $rolActual === 'administrador';
        $esMedico = $rolActual === 'medico';
        $lista = $tiposSala ?? collect();
        // Valor y error de un campo, solo para el modal que se envió (al reabrirlo tras un error).
        $v = fn ($modal, $campo, $defecto = '') => old('_modal') === $modal ? old($campo, $defecto) : $defecto;
        $e = fn ($modal, $campo) => old('_modal') === $modal ? $errors->first($campo) : '';

    @endphp

    <div class="hw-page">

        {{-- ENCABEZADO --}}
        <header class="hw-header">
            <div class="hw-heading">
                <div class="hw-heading-icon">
                    <span class="material-symbols-outlined">apartment</span>
                </div>
                <div>
                    <h1 class="hw-title">Tipos de sala</h1>
                    <p class="hw-subtitle">Categorías de sala (emergencias, hospitalización, cuidados intensivos…) y la tarifa por día de cada una.</p>
                </div>
            </div>

            @if($esAdmin)
                <button type="button" class="btn btn-primary hw-create-button" data-bs-toggle="modal" data-bs-target="#modalNuevo">
                    <span class="material-symbols-outlined">add_circle</span>
                    Nuevo tipo de sala
                </button>
            @endif
        </header>

        {{-- SUPERFICIE --}}
        <section class="hw-surface">

            <div class="hw-surface-header">
                <div>
                    <h2 class="hw-surface-title">Tipos de sala registrados</h2>
                    <p class="hw-surface-description">{{ $esAdmin ? 'Consulta y administra los tipos de sala.' : 'Consulta de los datos registrados.' }}</p>
                </div>
                <div class="hw-record-indicator">
                    <span class="material-symbols-outlined">database</span>
                    <span>{{ $lista->count() }} registros</span>
                </div>
            </div>

            @if($lista->isEmpty())
                <div class="hw-empty">
                    <span class="material-symbols-outlined">apartment</span>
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
                    <select class="form-select" data-hw-filtro-columna="4" aria-label="Filtrar por emergencias">
                        <option value="">Emergencias: todas</option>
                    </select>
                    <span class="hw-toolbar-count" data-hw-contador></span>
                    <button type="button" class="btn btn-text hw-toolbar-clear" data-filtros-limpiar>Limpiar filtros</button>
                </div>

                <div class="table-responsive hw-table-container">
                    <table id="tabla-tipos-sala" class="table hw-data-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="hw-column-id">ID</th>
                                <th scope="col">Tipo de sala</th>
                                <th scope="col">Servicio de tarifa</th>
                                <th scope="col" class="text-end">Tarifa por día</th>
                                <th scope="col">Emergencias</th>
                                <th scope="col" class="text-end">Salas</th>
                                <th scope="col" class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lista as $item)
                                <tr>
                                    <td class="hw-id">#{{ $item->id }}</td>
                                    <td>
                                        <div class="hw-identity-data">
                                            <span class="hw-fullname">{{ $item->nombre }}</span>
                                            <span class="hw-identity-caption">{{ \Illuminate\Support\Str::limit((string) ($item->descripcion ?? ''), 70) ?: '—' }}</span>
                                        </div>
                                    </td>
                                    <td>{{ $item->servicio?->servicio ?? '—' }}</td>
                                    <td class="text-end hw-mono">${{ number_format($item->tarifaDiaria(), 2) }}</td>
                                    <td>{{ $item->es_emergencia ? 'Sí' : 'No' }}</td>
                                    <td class="text-end hw-mono">{{ $item->salas_count }}</td>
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
                                                        data-id="{{ $item->id }}" data-nombre="{{ $item->nombre }}" data-sub="{{ $item->servicio?->servicio }}"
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
                            <h2 class="hw-modal-title" id="tituloNuevo">Registrar tipo de sala</h2>
                            <p class="hw-modal-subtitle">Completa la información solicitada.</p>
                        </div>
                    </div>
                    <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form id="formNuevo" method="POST" action="{{ route('tipos_sala.insertar') }}" novalidate>
                    @csrf
                    <input type="hidden" name="_modal" value="modalNuevo">

                    <div class="modal-body hw-modal-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <input type="text" name="nombre" id="nuevo_nombre" class="form-control {{ $e('modalNuevo', 'nombre') ? 'is-invalid' : '' }}" placeholder="Nombre del tipo de sala" maxlength="60" value="{{ $v('modalNuevo', 'nombre') }}" required>
                                    <label for="nuevo_nombre">Nombre del tipo de sala</label>
                                </div>
                                @if($e('modalNuevo', 'nombre'))<div class="invalid-feedback d-block">{{ $e('modalNuevo', 'nombre') }}</div>@endif
                            </div>
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <textarea name="descripcion" id="nuevo_descripcion" class="form-control {{ $e('modalNuevo', 'descripcion') ? 'is-invalid' : '' }}" placeholder="Descripción" maxlength="250">{{ $v('modalNuevo', 'descripcion') }}</textarea>
                                    <label for="nuevo_descripcion">Descripción</label>
                                </div>
                                @if($e('modalNuevo', 'descripcion'))<div class="invalid-feedback d-block">{{ $e('modalNuevo', 'descripcion') }}</div>@endif
                                <div class="hw-field-hint">Máximo 250 caracteres.</div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <select name="id_servicio" id="nuevo_id_servicio" class="form-select {{ $e('modalNuevo', 'id_servicio') ? 'is-invalid' : '' }}" required>
                                        <option value="">Seleccione el servicio</option>
                                        @foreach($servicios as $servicio)
                                            <option value="{{ $servicio->id }}" @selected((string) $v('modalNuevo', 'id_servicio') === (string) $servicio->id)>{{ $servicio->servicio }} (${{ number_format((float) $servicio->precio, 2) }})</option>
                                        @endforeach
                                    </select>
                                    <label for="nuevo_id_servicio">Servicio que define la tarifa por día</label>
                                </div>
                                @if($e('modalNuevo', 'id_servicio'))<div class="invalid-feedback d-block">{{ $e('modalNuevo', 'id_servicio') }}</div>@endif
                                <div class="hw-field-hint">La tarifa por día es el precio de este servicio en el catálogo. Al ingresar a un paciente la tarifa se copia: cambiar el precio después no altera estadías en curso.</div>
                            </div>
                            <div class="col-md-12">
                                <div class="hosp-interruptor">
                                    <input type="hidden" name="es_emergencia" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" name="es_emergencia" id="nuevo_es_emergencia" value="1" {{ (old('_modal') === 'modalNuevo' ? (bool) old('es_emergencia') : false) ? 'checked' : '' }}>
                                    <label for="nuevo_es_emergencia"><strong>Sala de emergencias</strong><span>Solo las camillas de este tipo de sala se usan para ingresos de emergencia.</span></label>
                                </div>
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
         data-catalogo="editar" data-buscar-url="{{ route('tipos_sala.buscar', ['id' => '__ID__']) }}">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="hw-modal-header">
                    <div class="hw-modal-heading">
                        <div class="hw-modal-icon"><span class="material-symbols-outlined">edit</span></div>
                        <div>
                            <h2 class="hw-modal-title" id="tituloEditar">Editar tipo de sala #<span data-editar-id>{{ old('_modal') === 'modalEditar' ? old('_id') : '—' }}</span></h2>
                            <p class="hw-modal-subtitle">Actualiza la información y guarda los cambios.</p>
                        </div>
                    </div>
                    <button type="button" class="hw-modal-close" data-bs-dismiss="modal" aria-label="Cerrar">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form id="formEditar" method="POST" data-url="{{ route('tipos_sala.actualizar', ['tipoSala' => '__ID__']) }}" novalidate>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="modalEditar">
                    <input type="hidden" name="_id" value="{{ $v('modalEditar', '_id') }}">
                    <div class="alert alert-danger d-none" role="alert" data-catalogo-error></div>

                    <div class="modal-body hw-modal-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <input type="text" name="nombre" id="editar_nombre" class="form-control {{ $e('modalEditar', 'nombre') ? 'is-invalid' : '' }}" placeholder="Nombre del tipo de sala" maxlength="60" value="{{ $v('modalEditar', 'nombre') }}" required>
                                    <label for="editar_nombre">Nombre del tipo de sala</label>
                                </div>
                                @if($e('modalEditar', 'nombre'))<div class="invalid-feedback d-block">{{ $e('modalEditar', 'nombre') }}</div>@endif
                            </div>
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <textarea name="descripcion" id="editar_descripcion" class="form-control {{ $e('modalEditar', 'descripcion') ? 'is-invalid' : '' }}" placeholder="Descripción" maxlength="250">{{ $v('modalEditar', 'descripcion') }}</textarea>
                                    <label for="editar_descripcion">Descripción</label>
                                </div>
                                @if($e('modalEditar', 'descripcion'))<div class="invalid-feedback d-block">{{ $e('modalEditar', 'descripcion') }}</div>@endif
                                <div class="hw-field-hint">Máximo 250 caracteres.</div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <select name="id_servicio" id="editar_id_servicio" class="form-select {{ $e('modalEditar', 'id_servicio') ? 'is-invalid' : '' }}" required>
                                        <option value="">Seleccione el servicio</option>
                                        @foreach($servicios as $servicio)
                                            <option value="{{ $servicio->id }}" @selected((string) $v('modalEditar', 'id_servicio') === (string) $servicio->id)>{{ $servicio->servicio }} (${{ number_format((float) $servicio->precio, 2) }})</option>
                                        @endforeach
                                    </select>
                                    <label for="editar_id_servicio">Servicio que define la tarifa por día</label>
                                </div>
                                @if($e('modalEditar', 'id_servicio'))<div class="invalid-feedback d-block">{{ $e('modalEditar', 'id_servicio') }}</div>@endif
                                <div class="hw-field-hint">La tarifa por día es el precio de este servicio en el catálogo. Al ingresar a un paciente la tarifa se copia: cambiar el precio después no altera estadías en curso.</div>
                            </div>
                            <div class="col-md-12">
                                <div class="hosp-interruptor">
                                    <input type="hidden" name="es_emergencia" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" name="es_emergencia" id="editar_es_emergencia" value="1" {{ (old('_modal') === 'modalEditar' ? (bool) old('es_emergencia') : false) ? 'checked' : '' }}>
                                    <label for="editar_es_emergencia"><strong>Sala de emergencias</strong><span>Solo las camillas de este tipo de sala se usan para ingresos de emergencia.</span></label>
                                </div>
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
         data-catalogo="ver" data-buscar-url="{{ route('tipos_sala.buscar', ['id' => '__ID__']) }}">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="hw-modal-header">
                    <div class="hw-modal-heading">
                        <div class="hw-modal-icon"><span class="material-symbols-outlined">visibility</span></div>
                        <div>
                            <h2 class="hw-modal-title" id="tituloVer">Detalle del tipo de sala</h2>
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
                        <div class="hw-detail-item"><dt>Tipo de sala</dt><dd data-ver="nombre">—</dd></div>
                        <div class="hw-detail-item is-wide"><dt>Descripción</dt><dd data-ver="descripcion">—</dd></div>
                        <div class="hw-detail-item"><dt>Servicio de tarifa</dt><dd data-ver="servicio.servicio">—</dd></div>
                        <div class="hw-detail-item"><dt>Tarifa por día (USD, IVA incluido)</dt><dd data-ver="servicio.precio" data-formato="dinero">—</dd></div>
                        <div class="hw-detail-item"><dt>Sala de emergencias</dt><dd data-ver="es_emergencia" data-formato="bool">—</dd></div>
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
                        <h2 id="tituloEliminar">¿Eliminar este tipo de sala?</h2>
                        <p>Esta acción no se puede deshacer desde la interfaz.</p>
                    </div>

                    <form id="formEliminar" method="POST" data-url="{{ route('tipos_sala.eliminar', ['tipoSala' => '__ID__']) }}" novalidate>
                        @csrf
                        @method('DELETE')

                        <div class="hw-delete-identity">
                            <div class="hw-delete-avatar"><span class="material-symbols-outlined">apartment</span></div>
                            <div class="hw-delete-data">
                                <span class="hw-delete-name" id="eliminar_nombre">—</span>
                                <span class="hw-delete-sub" id="eliminar_sub">—</span>
                                <span class="hw-delete-id">Identificador: #<span id="eliminar_id">—</span></span>
                            </div>
                        </div>

                        <div class="hw-delete-notice">
                            <span class="material-symbols-outlined">info</span>
                            <p>Solo se puede eliminar un tipo de sala que no tenga salas asociadas.</p>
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
