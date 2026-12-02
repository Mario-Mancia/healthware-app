<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Tipo de sala (emergencias, hospitalización, habitación privada, cuidados
 * intensivos...). Su tarifa por día es el precio de su servicio asociado.
 */
class TipoSala extends Model
{
    use HasFactory;

    protected $table = 'tipos_sala';

    protected $fillable = [
        'nombre',
        'descripcion',
        'id_servicio',
        'es_emergencia',
    ];

    protected $casts = [
        'id_servicio' => 'integer',
        'es_emergencia' => 'boolean',
    ];

    // Relaciones

    /**
     * Servicio del catálogo cuyo precio es la tarifa diaria de este tipo.
     */
    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'id_servicio');
    }

    public function salas(): HasMany
    {
        return $this->hasMany(Sala::class, 'id_tipo_sala');
    }

    /**
     * Tarifa vigente por día de estadía.
     */
    public function tarifaDiaria(): float
    {
        return (float) ($this->servicio?->precio ?? 0);
    }

    /**
     * Reglas de validación para el modelo.
     */
    public static function validaciones($id = null): array
    {
        return [
            'nombre' => [
                'required',
                'string',
                'max:60',
                Rule::unique('tipos_sala', 'nombre')->ignore($id),
            ],
            'descripcion' => [
                'nullable',
                'string',
                'max:250',
            ],
            'id_servicio' => [
                'required',
                'integer',
                'exists:servicios,id',
            ],
            'es_emergencia' => [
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
     * Obtiene todos los tipos de sala con su tarifa y cuántas salas tienen.
     */
    public static function mostrarTodos(): Collection
    {
        return static::with('servicio')
            ->withCount('salas')
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Inserta un nuevo tipo de sala.
     */
    public static function insertar(array $datos): TipoSala
    {
        return static::create($datos)->load('servicio');
    }

    /**
     * Busca un tipo de sala por su ID.
     */
    public static function buscarTipoSalaXId(int $id): ?TipoSala
    {
        return static::with('servicio')->find($id);
    }

    /**
     * Actualiza un tipo de sala existente.
     */
    public static function actualizar(array $datos, int $id): bool
    {
        $tipo = static::find($id);

        if (!$tipo) {
            return false;
        }

        return $tipo->update($datos);
    }

    /**
     * Elimina un tipo de sala que no tenga salas.
     */
    public static function eliminar(int $id): bool
    {
        $tipo = static::find($id);

        if (!$tipo || $tipo->salas()->exists()) {
            return false;
        }

        return (bool) $tipo->delete();
    }
}
