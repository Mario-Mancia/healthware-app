<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Ingreso hospitalario: la estadía completa de un paciente, desde que entra
 * (emergencia, observación u hospitalización) hasta el alta. Al darla se
 * genera una orden con todos los cargos, que factura el contador como
 * cualquier otra.
 */
class Ingreso extends Model
{
    use \App\Models\Concerns\RegistraAutoria;

    protected $table = 'ingresos';

    public const TIPO_EMERGENCIA = 'emergencia';
    public const TIPO_OBSERVACION = 'observacion';
    public const TIPO_HOSPITALIZACION = 'hospitalizacion';

    public const TIPOS = [
        self::TIPO_EMERGENCIA,
        self::TIPO_OBSERVACION,
        self::TIPO_HOSPITALIZACION,
    ];

    public const PRIORIDADES = ['normal', 'prioritaria', 'urgente'];

    /** Días de estancia desde los cuales un ingreso activo se considera prolongado. */
    public const DIAS_ESTANCIA_PROLONGADA = 7;

    public const ESTADO_ACTIVO = 'activo';
    public const ESTADO_ALTA = 'alta';
    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADOS = [
        self::ESTADO_ACTIVO,
        self::ESTADO_ALTA,
        self::ESTADO_CANCELADO,
    ];

    public const ALTA_MEDICA = 'medica';
    public const ALTA_VOLUNTARIA = 'voluntaria';
    public const ALTA_TRASLADO = 'traslado';
    public const ALTA_DEFUNCION = 'defuncion';

    public const TIPOS_ALTA = [
        self::ALTA_MEDICA,
        self::ALTA_VOLUNTARIA,
        self::ALTA_TRASLADO,
        self::ALTA_DEFUNCION,
    ];

    protected $fillable = [
        'numero_ingreso',
        'id_paciente',
        'id_doctor',
        'id_cita',
        'id_registro_medico',
        'id_acceso_excepcional',
        'id_relacion_asistencial',
        'tipo_ingreso',
        'prioridad',
        'estado',
        'fecha_ingreso',
        'motivo_ingreso',
        'id_diagnostico',
        'observaciones',
        'fecha_alta',
        'tipo_alta',
        'resumen_alta',
        'indicaciones_alta',
        'id_usuario_alta',
        'id_orden',
        'motivo_cancelacion',
    ];

    protected $casts = [
        'id_paciente' => 'integer',
        'id_doctor' => 'integer',
        'id_cita' => 'integer',
        'id_registro_medico' => 'integer',
        'id_acceso_excepcional' => 'integer',
        'id_relacion_asistencial' => 'integer',
        'id_diagnostico' => 'integer',
        'id_usuario_alta' => 'integer',
        'id_orden' => 'integer',
        'fecha_ingreso' => 'datetime',
        'fecha_alta' => 'datetime',
    ];

    // Relaciones

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'id_paciente')->withTrashed();
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_doctor');
    }

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'id_cita');
    }

    public function registroMedico(): BelongsTo
    {
        return $this->belongsTo(RegistroMedico::class, 'id_registro_medico')->withTrashed();
    }

    public function accesoExcepcional(): BelongsTo
    {
        return $this->belongsTo(AccesoExcepcional::class, 'id_acceso_excepcional');
    }

    public function relacionAsistencial(): BelongsTo
    {
        return $this->belongsTo(RelacionAsistencial::class, 'id_relacion_asistencial');
    }

    public function diagnostico(): BelongsTo
    {
        return $this->belongsTo(Diagnostico::class, 'id_diagnostico');
    }

    public function usuarioAlta(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_alta');
    }

    /**
     * Orden de cobro generada al dar el alta.
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class, 'id_orden');
    }

    /**
     * Tramos de estadía por camilla, del más antiguo al más reciente.
     */
    public function estancias(): HasMany
    {
        return $this->hasMany(IngresoCamilla::class, 'id_ingreso')->orderBy('fecha_inicio');
    }

    /**
     * Tramo abierto: la camilla que ocupa ahora.
     */
    public function estanciaActual(): HasOne
    {
        return $this->hasOne(IngresoCamilla::class, 'id_ingreso')->whereNull('fecha_fin');
    }

    public function medicamentos(): HasMany
    {
        return $this->hasMany(IngresoMedicamento::class, 'id_ingreso')->orderBy('fecha_administracion');
    }

    public function servicios(): HasMany
    {
        return $this->hasMany(IngresoServicio::class, 'id_ingreso')->orderBy('fecha_servicio');
    }

    // Estado

    public function esActivo(): bool
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }

    public function esEmergencia(): bool
    {
        return $this->tipo_ingreso === self::TIPO_EMERGENCIA;
    }

    // Cargos acumulados (antes de impuesto: el IVA lo calcula la factura)

    /**
     * Días de estadía: desde el ingreso hasta el alta (o hasta $hasta / ahora).
     */
    public function diasEstancia(?Carbon $hasta = null): float
    {
        $fin = $this->fecha_alta ?? $hasta ?? now();

        $minutos = ($fin->getTimestamp() - $this->fecha_ingreso->getTimestamp()) / 60;

        return max(0.0, round($minutos / IngresoCamilla::MINUTOS_POR_DIA, 2));
    }

    public function totalEstadia(?Carbon $hasta = null): float
    {
        return round(
            $this->estancias->sum(fn (IngresoCamilla $tramo) => $tramo->subtotal($hasta)),
            2
        );
    }

    public function totalMedicamentos(): float
    {
        return round((float) $this->medicamentos()->sum('subtotal'), 2);
    }

    public function totalServicios(): float
    {
        return round((float) $this->servicios()->sum('subtotal'), 2);
    }

    public function totalCargos(?Carbon $hasta = null): float
    {
        return round(
            $this->totalEstadia($hasta) + $this->totalMedicamentos() + $this->totalServicios(),
            2
        );
    }

    // Reglas de validación

    /**
     * Reglas para registrar un ingreso. id_camilla es la camilla donde se
     * ubica al paciente; no se guarda en el ingreso sino en su primer tramo.
     */
    public static function validaciones(): array
    {
        return [
            'id_paciente' => ['required', 'integer', 'exists:pacientes,id'],
            'id_doctor' => ['required', 'integer', 'exists:doctores,id'],
            'id_cita' => ['nullable', 'integer', 'exists:citas,id'],
            'id_registro_medico' => ['nullable', 'integer', 'exists:registros_medicos,id'],
            'id_camilla' => ['required', 'integer', 'exists:camillas,id'],
            'tipo_ingreso' => ['required', Rule::in(self::TIPOS)],
            'prioridad' => ['sometimes', Rule::in(self::PRIORIDADES)],
            'motivo_ingreso' => ['required', 'string', 'max:255'],
            'id_diagnostico' => ['nullable', 'integer', 'exists:diagnosticos,id'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Valida un ingreso nuevo: el paciente no puede tener otro ingreso
     * activo, la cita y el registro médico (si se indican) deben ser suyos y
     * la camilla debe estar libre en una sala activa.
     */
    public static function rules(array $datos): array
    {
        $validator = Validator::make($datos, static::validaciones());

        $validator->after(function ($validator) use ($datos) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (static::activoDePaciente((int) $datos['id_paciente'])) {
                $validator->errors()->add(
                    'id_paciente',
                    'El paciente ya tiene un ingreso activo.'
                );
            }

            if (!empty($datos['id_cita'])) {
                $cita = Cita::find($datos['id_cita']);

                if ($cita && $cita->id_paciente != $datos['id_paciente']) {
                    $validator->errors()->add(
                        'id_cita',
                        'La cita seleccionada no pertenece al paciente indicado.'
                    );
                }
            }

            if (!empty($datos['id_registro_medico'])) {
                $registro = RegistroMedico::find($datos['id_registro_medico']);

                if ($registro && $registro->id_paciente != $datos['id_paciente']) {
                    $validator->errors()->add(
                        'id_registro_medico',
                        'El registro médico seleccionado no pertenece al paciente indicado.'
                    );
                }
            }

            $camilla = Camilla::with('sala')->find($datos['id_camilla']);

            if ($camilla && !$camilla->estaDisponible()) {
                $validator->errors()->add(
                    'id_camilla',
                    'La camilla seleccionada no está disponible.'
                );
            } elseif ($camilla && !$camilla->sala->activa) {
                $validator->errors()->add(
                    'id_camilla',
                    'La sala de la camilla seleccionada está inactiva.'
                );
            }
        });

        return $validator->validate();
    }

    /**
     * Reglas para dar el alta.
     */
    public static function validacionesAlta(): array
    {
        return [
            'tipo_alta' => ['required', Rule::in(self::TIPOS_ALTA)],
            'resumen_alta' => ['required', 'string', 'max:5000'],
            'indicaciones_alta' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public static function rulesAlta(array $datos): array
    {
        return Validator::make($datos, static::validacionesAlta())->validate();
    }

    /**
     * Reglas para cancelar un ingreso registrado por error.
     */
    public static function validacionesCancelacion(): array
    {
        return [
            'motivo_cancelacion' => ['required', 'string', 'min:10', 'max:250'],
        ];
    }

    public static function rulesCancelacion(array $datos): array
    {
        return Validator::make($datos, static::validacionesCancelacion())->validate();
    }

    // Consultas

    /**
     * Número consecutivo ING-AAAA-NNNNNN (debe llamarse dentro de una transacción).
     */
    public static function generarNumero(): string
    {
        $prefijo = 'ING-' . now()->format('Y') . '-';

        $ultimo = static::query()
            ->where('numero_ingreso', 'like', $prefijo . '%')
            ->lockForUpdate()
            ->orderByDesc('numero_ingreso')
            ->value('numero_ingreso');

        $siguiente = $ultimo ? ((int) substr($ultimo, -6)) + 1 : 1;

        return $prefijo . str_pad((string) $siguiente, 6, '0', STR_PAD_LEFT);
    }

    private static function relacionesListado(): array
    {
        return [
            'paciente',
            'doctor.usuario',
            'doctor.especialidad',
            'diagnostico',
            'estanciaActual.camilla.sala.tipoSala',
            'orden',
        ];
    }

    public static function mostrarTodos(): Collection
    {
        return static::with(static::relacionesListado())
            ->orderByRaw("FIELD(estado, 'activo', 'alta', 'cancelado')")
            ->orderByDesc('fecha_ingreso')
            ->get();
    }

    public static function mostrarActivos(): Collection
    {
        return static::with(static::relacionesListado())
            ->where('estado', self::ESTADO_ACTIVO)
            ->orderByRaw("FIELD(prioridad, 'urgente', 'prioritaria', 'normal')")
            ->orderBy('fecha_ingreso')
            ->get();
    }

    /**
     * Ingresos de los que un médico es responsable.
     */
    public static function mostrarDeDoctor(int $idDoctor): Collection
    {
        return static::with(static::relacionesListado())
            ->where('id_doctor', $idDoctor)
            ->orderByRaw("FIELD(estado, 'activo', 'alta', 'cancelado')")
            ->orderByDesc('fecha_ingreso')
            ->get();
    }

    /**
     * Ingreso con su estadía y todos sus cargos.
     */
    public static function buscarIngresoXId(int $id): ?Ingreso
    {
        return static::with(array_merge(static::relacionesListado(), [
            'estancias.camilla.sala.tipoSala',
            'medicamentos.medicamento',
            'servicios.servicio',
        ]))->find($id);
    }

    /**
     * Ingreso activo de un paciente, si lo tiene.
     */
    public static function activoDePaciente(int $idPaciente): ?Ingreso
    {
        return static::query()
            ->where('id_paciente', $idPaciente)
            ->where('estado', self::ESTADO_ACTIVO)
            ->first();
    }

    // Vistas del dashboard (la base de datos hace el trabajo; sin datos de pacientes)

    /**
     * Indicadores generales de hospitalización (vista_resumen_hospitalario).
     */
    public static function resumenHospitalario(): ?object
    {
        $resumen = DB::table('vista_resumen_hospitalario')->first();

        return $resumen ? (object) array_map('intval', (array) $resumen) : null;
    }

    /**
     * Ingresos activos con su ubicación y días de estancia (vista_ingresos_activos).
     * Con $idDoctor, solo los de ese médico.
     */
    public static function activosParaDashboard(?int $idDoctor = null): \Illuminate\Support\Collection
    {
        return DB::table('vista_ingresos_activos')
            ->when($idDoctor, fn ($consulta) => $consulta->where('id_doctor', $idDoctor))
            ->orderByDesc('dias_estancia')
            ->get();
    }

    /**
     * Ingresos activos con DIAS_ESTANCIA_PROLONGADA días o más.
     */
    public static function estanciasProlongadas(?int $idDoctor = null): \Illuminate\Support\Collection
    {
        return DB::table('vista_ingresos_activos')
            ->where('dias_estancia', '>=', self::DIAS_ESTANCIA_PROLONGADA)
            ->when($idDoctor, fn ($consulta) => $consulta->where('id_doctor', $idDoctor))
            ->orderByDesc('dias_estancia')
            ->get();
    }

    /**
     * Ingresos, emergencias, altas y estancia promedio de los últimos meses,
     * del más antiguo al más reciente (vista_ingresos_por_mes).
     */
    public static function porMes(int $meses = 12): \Illuminate\Support\Collection
    {
        return DB::table('vista_ingresos_por_mes')
            ->orderByDesc('periodo')
            ->limit($meses)
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * Órdenes, facturado y cobrado de las altas de los últimos meses, del más
     * antiguo al más reciente (vista_cobro_hospitalario).
     */
    public static function cobroPorMes(int $meses = 12): \Illuminate\Support\Collection
    {
        return DB::table('vista_cobro_hospitalario')
            ->orderByDesc('periodo')
            ->limit($meses)
            ->get()
            ->reverse()
            ->values();
    }

    // Operaciones

    /**
     * Registra un ingreso y abre el primer tramo en la camilla elegida (que
     * pasa a ocupada), todo en una transacción. $vinculos permite al
     * servicio agregar, sin pasar por el formulario, el acceso excepcional y
     * la relación asistencial que se crearon para este ingreso.
     */
    public static function insertar(array $datos, array $vinculos = []): Ingreso
    {
        return DB::transaction(function () use ($datos, $vinculos) {
            $datos = static::rules($datos);

            $camilla = Camilla::findOrFail($datos['id_camilla']);
            unset($datos['id_camilla']);

            $datos += Arr::only($vinculos, ['id_acceso_excepcional', 'id_relacion_asistencial']);

            $datos['numero_ingreso'] = static::generarNumero();
            $datos['estado'] = self::ESTADO_ACTIVO;
            $datos['fecha_ingreso'] = now();

            $ingreso = static::create($datos);

            IngresoCamilla::abrir(
                $ingreso->getKey(),
                $camilla,
                null,
                $ingreso->fecha_ingreso
            );

            return static::buscarIngresoXId($ingreso->getKey());
        });
    }
}
