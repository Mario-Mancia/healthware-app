<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sala del hospital: agrupa camillas y pertenece a un tipo que define la
 * tarifa. Una sala inactiva no recibe ingresos nuevos.
 */
class Sala extends Model
{
    use HasFactory;

    protected $table = 'salas';

    protected $fillable = [
        'id_tipo_sala',
        'codigo',
        'nombre',
        'ubicacion',
        'activa',
    ];

    protected $casts = [
        'id_tipo_sala' => 'integer',
        'activa' => 'boolean',
    ];

    // Relaciones

    public function tipoSala(): BelongsTo
    {
        return $this->belongsTo(TipoSala::class, 'id_tipo_sala');
    }

    public function camillas(): HasMany
    {
        return $this->hasMany(Camilla::class, 'id_sala');
    }

    /**
     * Reglas de validación para el modelo.
     */
    public static function validaciones($id = null): array
    {
        return [
            'id_tipo_sala' => [
                'required',
                'integer',
                'exists:tipos_sala,id',
            ],
            'codigo' => [
                'required',
                'string',
                'max:20',
                Rule::unique('salas', 'codigo')->ignore($id),
            ],
            'nombre' => [
                'required',
                'string',
                'max:100',
            ],
            'ubicacion' => [
                'nullable',
                'string',
                'max:100',
            ],
            'activa' => [
                'sometimes',
                'boolean',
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
     * Obtiene las salas con su tipo, su tarifa y la ocupación de sus camillas.
     */
    public static function mostrarTodos(): Collection
    {
        return static::with('tipoSala.servicio')
            ->withCount([
                'camillas',
                'camillas as camillas_ocupadas' => fn ($consulta) => $consulta
                    ->where('estado', Camilla::ESTADO_OCUPADA),
                'camillas as camillas_disponibles' => fn ($consulta) => $consulta
                    ->where('estado', Camilla::ESTADO_DISPONIBLE),
            ])
            ->orderBy('codigo')
            ->get();
    }

    /**
     * Inserta una nueva sala.
     */
    public static function insertar(array $datos): Sala
    {
        return static::create($datos)->load('tipoSala.servicio');
    }

    /**
     * Busca una sala por su ID.
     */
    public static function buscarSalaXId(int $id): ?Sala
    {
        return static::with('tipoSala.servicio')->find($id);
    }

    /**
     * Actualiza una sala existente. No se puede desactivar una sala con
     * pacientes en sus camillas.
     */
    public static function actualizar(array $datos, int $id): bool
    {
        $sala = static::find($id);

        if (!$sala) {
            return false;
        }

        if (
            array_key_exists('activa', $datos)
            && !$datos['activa']
            && $sala->camillas()->where('estado', Camilla::ESTADO_OCUPADA)->exists()
        ) {
            throw ValidationException::withMessages([
                'activa' => 'No se puede desactivar la sala: tiene camillas ocupadas.',
            ]);
        }

        return $sala->update($datos);
    }

    /**
     * Elimina una sala que no tenga camillas.
     */
    public static function eliminar(int $id): bool
    {
        $sala = static::find($id);

        if (!$sala || $sala->camillas()->exists()) {
            return false;
        }

        return (bool) $sala->delete();
    }

    /**
     * Ocupación de camillas por sala (vista_ocupacion_por_sala), para el dashboard.
     */
    public static function ocupacion(): \Illuminate\Support\Collection
    {
        return \Illuminate\Support\Facades\DB::table('vista_ocupacion_por_sala')
            ->orderBy('sala')
            ->get();
    }
}
