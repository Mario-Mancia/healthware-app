<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
class Paciente extends Model
{
    use HasFactory, SoftDeletes, \App\Models\Concerns\ValidaFormatos;

    protected $table = 'pacientes';

    protected $fillable = [
        'nombres',
        'apellidos',
        'fecha_nacimiento',
        'genero',
        'id_tipo_sanguineo',
        'numero_identificacion',
        'documento_alterno',
        'telefono',
        'correo',
        'direccion',
        'nombre_contacto_emergencia',
        'telefono_contacto_emergencia',
        'parentesco_contacto_emergencia',
        'identidad_provisional',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'id_tipo_sanguineo' => 'integer',
        'identidad_provisional' => 'boolean',
        'documento_alterno' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Obtiene el tipo sanguíneo del paciente.
     */
    public function tipoSanguineo(): BelongsTo
    {
        return $this->belongsTo(
            TipoSanguineo::class,
            'id_tipo_sanguineo'
        );
    }

    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class, 'id_paciente');
    }

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class, 'id_paciente');
    }

    public function registrosMedicos(): HasMany
    {
        return $this->hasMany(RegistroMedico::class, 'id_paciente');
    }

    public function alergias(): HasMany
    {
        return $this->hasMany(PacienteAlergia::class, 'id_paciente');
    }

    public function condiciones(): HasMany
    {
        return $this->hasMany(PacienteCondicion::class, 'id_paciente');
    }

    public function ordenes(): HasMany
    {
        return $this->hasMany(Orden::class, 'id_paciente');
    }

    /**
     * Ingresos hospitalarios del paciente.
     */
    public function ingresos(): HasMany
    {
        return $this->hasMany(Ingreso::class, 'id_paciente');
    }

    /*
    |--------------------------------------------------------------------------
    | Identidad provisional (pacientes de emergencia sin documento)
    |--------------------------------------------------------------------------
    */

    /** Prefijo de la identificación provisional: EMG-000001 (10 caracteres). */
    public const PREFIJO_PROVISIONAL = 'EMG-';

    /**
     * Indica si el paciente todavía tiene una identificación provisional.
     */
    public function esProvisional(): bool
    {
        return (bool) $this->identidad_provisional;
    }

    /**
     * Siguiente identificación provisional (debe llamarse dentro de una
     * transacción). Cuenta también a los pacientes en la papelera.
     */
    public static function generarIdentificacionProvisional(): string
    {
        $ultimo = static::withTrashed()
            ->where('numero_identificacion', 'like', self::PREFIJO_PROVISIONAL . '%')
            ->lockForUpdate()
            ->orderByDesc('numero_identificacion')
            ->value('numero_identificacion');

        $siguiente = $ultimo ? ((int) substr($ultimo, strlen(self::PREFIJO_PROVISIONAL))) + 1 : 1;

        return self::PREFIJO_PROVISIONAL . str_pad((string) $siguiente, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Registra a un paciente de emergencia sin documento: su identificación
     * es provisional (EMG-000001) hasta que se regularice con la real.
     */
    public static function insertarProvisional(array $datos): Paciente
    {
        return DB::transaction(function () use ($datos) {
            $datos['numero_identificacion'] = static::generarIdentificacionProvisional();

            return static::create(
                static::rules($datos) + ['identidad_provisional' => true]
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Validaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Define las reglas para insertar o actualizar pacientes.
     */
    public static function validaciones($id = null): array
    {
        return [
            'nombres' => [
                'required',
                'string',
                'max:100',
                static::reglaNombrePersona('Los nombres'),
            ],

            'apellidos' => [
                'required',
                'string',
                'max:100',
                static::reglaNombrePersona('Los apellidos'),
            ],

            'fecha_nacimiento' => [
                'required',
                'date',
                'before_or_equal:today',
                'after_or_equal:' . now()->subYears(120)->toDateString(),
            ],

            'genero' => [
                'required',
                Rule::in([
                    'Masculino',
                    'Femenino'
                ]),
            ],

            'id_tipo_sanguineo' => [
                'nullable',
                'integer',
                'exists:tipos_sanguineos,id',
            ],

            'numero_identificacion' => [
                'required',
                'string',
                'max:20',
                Rule::unique(
                    'pacientes',
                    'numero_identificacion'
                )->ignore($id),
            ],

            // Casilla «el paciente no tiene DUI»: el documento puede ser otro (carné de minoridad, pasaporte…).
            'documento_alterno' => [
                'sometimes',
                'boolean',
            ],

            'telefono' => [
                'nullable',
                'string',
                'max:25',
                static::reglaTelefono('El teléfono'),
            ],

            'correo' => [
                'nullable',
                'email',
                'max:150',
            ],

            'direccion' => [
                'nullable',
                'string',
            ],

            'nombre_contacto_emergencia' => [
                'nullable',
                'string',
                'max:150',
                static::reglaNombrePersona('El nombre del contacto'),
            ],

            'telefono_contacto_emergencia' => [
                'nullable',
                'string',
                'max:25',
                static::reglaTelefono('El teléfono del contacto'),
            ],

            'parentesco_contacto_emergencia' => [
                'nullable',
                'string',
                'max:50',
                static::reglaNombrePersona('El parentesco'),
            ],
        ];
    }

    /**
     * Valida los datos y devuelve los datos validados.
     */
    public static function rules(
        array $datos,
              $id = null
    ): array {
        return Validator::make(
            $datos,
            static::validaciones($id)
        )->validate();
    }

    /**
     * Indica si un número de identificación ya está registrado. Cuenta también
     * a los pacientes en la papelera, igual que la regla de unicidad.
     */
    public static function existeIdentificacion(string $valor, ?int $ignorarId = null): bool
    {
        return static::withTrashed()
            ->where('numero_identificacion', $valor)
            ->when($ignorarId, fn ($consulta) => $consulta->whereKeyNot($ignorarId))
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas
    |--------------------------------------------------------------------------
    */

    /**
     * Obtiene todos los pacientes con su tipo sanguíneo.
     */
    public static function mostrarTodos(): Collection
    {
        return static::with('tipoSanguineo')
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get();
    }

    /**
     * Busca un paciente por su identificador.
     */
    public static function buscarPacienteXId(
        int $id
    ): ?Paciente {
        return static::with('tipoSanguineo')
            ->find($id);
    }

    /*
    |--------------------------------------------------------------------------
    | Operaciones CRUD
    |--------------------------------------------------------------------------
    */

    /**
     * Inserta un nuevo paciente.
     */
    public static function insertar(
        array $datos
    ): Paciente {
        $datosValidados = static::rules($datos);

        return static::create($datosValidados);
    }

    /**
     * Actualiza un paciente existente.
     */
    public static function actualizar(
        array $datos,
        int $id
    ): bool {
        $paciente = static::find($id);

        if (!$paciente) {
            return false;
        }

        $datosValidados = static::rules(
            $datos,
            $id
        );

        // Se regulariza la identidad: al registrar un documento real deja de ser provisional.
        if (
            $paciente->identidad_provisional
            && !str_starts_with((string) $datosValidados['numero_identificacion'], self::PREFIJO_PROVISIONAL)
        ) {
            $datosValidados['identidad_provisional'] = false;
        }

        return $paciente->update($datosValidados);
    }

    /**
     * Elimina un paciente existente.
     */
    public static function eliminar(int $id): bool
    {
        $paciente = static::find($id);

        if (!$paciente) {
            return false;
        }

        return $paciente->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Búsqueda por DUI, atención médica y papelera
    |--------------------------------------------------------------------------
    */

    /**
     * Busca un paciente por su DUI (numero_identificacion). Es la forma de
     * identificar pacientes en los formularios: se escribe el DUI y debajo
     * aparece el nombre para confirmar.
     */
    public static function buscarPacienteXDui(string $dui): ?Paciente
    {
        return static::with('tipoSanguineo')
            ->where('numero_identificacion', trim($dui))
            ->first();
    }

    /**
     * Relaciones asistenciales del paciente (historial de quién lo atendió).
     */
    public function relacionesAsistenciales(): HasMany
    {
        return $this->hasMany(RelacionAsistencial::class, 'id_paciente');
    }

    /**
     * Indica si un médico atiende a un paciente: tiene con él una relación
     * asistencial activa (ver AccesoAsistencialService). Las relaciones se
     * crean al programar una cita o una referencia y se cierran de forma
     * explícita; una cita cancelada o terminada no las elimina.
     */
    public static function atendidoPor(int $idPaciente, int $idDoctor): bool
    {
        return RelacionAsistencial::query()
            ->activas()
            ->where('id_paciente', $idPaciente)
            ->where('id_doctor', $idDoctor)
            ->exists();
    }

    /**
     * Ids de los pacientes que atiende un médico (una sola consulta).
     */
    public static function idsAtendidosPor(int $idDoctor): array
    {
        return RelacionAsistencial::query()
            ->activas()
            ->where('id_doctor', $idDoctor)
            ->pluck('id_paciente')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Pacientes que atiende un médico (ver atendidoPor).
     */
    public static function mostrarTodosDeDoctor(int $idDoctor): Collection
    {
        return static::with('tipoSanguineo')
            ->whereIn(
                'id',
                RelacionAsistencial::query()
                    ->activas()
                    ->select('id_paciente')
                    ->where('id_doctor', $idDoctor)
            )
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get();
    }

    /**
     * Pacientes eliminados (papelera).
     */
    public static function mostrarEliminados(): Collection
    {
        return static::onlyTrashed()
            ->with('tipoSanguineo')
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get();
    }

    /**
     * Restaura un paciente de la papelera.
     */
    public static function restaurar(int $id): bool
    {
        $paciente = static::onlyTrashed()->find($id);

        if (!$paciente) {
            return false;
        }

        return (bool) $paciente->restore();
    }
}
