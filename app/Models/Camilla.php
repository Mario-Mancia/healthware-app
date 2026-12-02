<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Camilla: la unidad que ocupa un paciente. El sistema la marca ocupada al
 * ingresar o trasladar y la libera al trasladar o dar el alta; el
 * administrador solo gestiona disponible y mantenimiento.
 */
class Camilla extends Model
{
    use HasFactory;

    protected $table = 'camillas';

    public const ESTADO_DISPONIBLE = 'disponible';
    public const ESTADO_OCUPADA = 'ocupada';
    public const ESTADO_MANTENIMIENTO = 'mantenimiento';

    public const ESTADOS = [
        self::ESTADO_DISPONIBLE,
        self::ESTADO_OCUPADA,
        self::ESTADO_MANTENIMIENTO,
    ];

    protected $fillable = [
        'id_sala',
        'codigo',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'id_sala' => 'integer',
    ];

    // Relaciones

    public function sala(): BelongsTo
    {
        return $this->belongsTo(Sala::class, 'id_sala');
    }

    /**
     * Todos los tramos de estadía que ha tenido la camilla (historial).
     */
    public function estancias(): HasMany
    {
        return $this->hasMany(IngresoCamilla::class, 'id_camilla');
    }

    /**
     * Tramo abierto: quién la ocupa ahora.
     */
    public function estanciaActual(): HasOne
    {
        return $this->hasOne(IngresoCamilla::class, 'id_camilla')
            ->whereNull('fecha_fin');
    }

    // Alcances

    public function scopeDisponibles(Builder $consulta): Builder
    {
        return $consulta->where('estado', self::ESTADO_DISPONIBLE);
    }

    public function scopeOcupadas(Builder $consulta): Builder
    {
        return $consulta->where('estado', self::ESTADO_OCUPADA);
    }

    public function estaDisponible(): bool
    {
        return $this->estado === self::ESTADO_DISPONIBLE;
    }

    /**
     * Reglas de validación para el modelo.
     */
    public static function validaciones($id = null): array
    {
        return [
            'id_sala' => [
                'required',
                'integer',
                'exists:salas,id',
            ],
            'codigo' => [
                'required',
                'string',
                'max:20',
                Rule::unique('camillas', 'codigo')->ignore($id),
            ],
            'estado' => [
                'sometimes',
                Rule::in(self::ESTADOS),
            ],
            'observaciones' => [
                'nullable',
                'string',
                'max:250',
            ],
        ];
    }

    /**
     * Valida los datos proporcionados.
     */
    public static function rules(array $datos, $id = null): array
    {
        return Validator::make(
            $datos,
            static::validaciones($id)
        )->validate();
    }

    /**
     * Obtiene todas las camillas con su sala, su tipo y quién las ocupa.
     */
    public static function mostrarTodos(): Collection
    {
        return static::with([
            'sala.tipoSala.servicio',
            'estanciaActual.ingreso.paciente',
        ])
            ->orderBy('codigo')
            ->get();
    }

    /**
     * Camillas libres en salas activas; opcionalmente de un tipo de sala.
     */
    public static function mostrarDisponibles(?int $idTipoSala = null): Collection
    {
        return static::with('sala.tipoSala.servicio')
            ->disponibles()
            ->whereHas('sala', function ($consulta) use ($idTipoSala) {
                $consulta->where('activa', true);

                if ($idTipoSala) {
                    $consulta->where('id_tipo_sala', $idTipoSala);
                }
            })
            ->orderBy('codigo')
            ->get();
    }

    /**
     * Inserta una nueva camilla (siempre nace disponible).
     */
    public static function insertar(array $datos): Camilla
    {
        $datos['estado'] = self::ESTADO_DISPONIBLE;

        return static::create($datos)->load('sala.tipoSala.servicio');
    }

    /**
     * Busca una camilla por su ID.
     */
    public static function buscarCamillaXId(int $id): ?Camilla
    {
        return static::with('sala.tipoSala.servicio')->find($id);
    }

    /**
     * Actualiza una camilla. El estado «ocupada» solo lo cambia el sistema:
     * no se puede poner ni quitar a mano.
     */
    public static function actualizar(array $datos, int $id): bool
    {
        $camilla = static::find($id);

        if (!$camilla) {
            return false;
        }

        if (
            isset($datos['estado'])
            && $datos['estado'] !== $camilla->estado
            && ($datos['estado'] === self::ESTADO_OCUPADA || $camilla->estado === self::ESTADO_OCUPADA)
        ) {
            throw ValidationException::withMessages([
                'estado' => 'El estado «ocupada» lo gestiona el sistema con los ingresos y las altas.',
            ]);
        }

        return $camilla->update($datos);
    }

    /**
     * Elimina una camilla que nunca se haya usado.
     */
    public static function eliminar(int $id): bool
    {
        $camilla = static::find($id);

        if (!$camilla || $camilla->estancias()->exists()) {
            return false;
        }

        return (bool) $camilla->delete();
    }
}
