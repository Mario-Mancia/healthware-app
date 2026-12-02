<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Servicio del catálogo prestado durante un ingreso (curación, estudio,
 * procedimiento). El precio queda copiado al registrarlo.
 */
class IngresoServicio extends Model
{
    use \App\Models\Concerns\RegistraAutoria;

    protected $table = 'ingreso_servicios';

    protected $fillable = [
        'id_ingreso',
        'id_servicio',
        'descripcion',
        'cantidad',
        'precio_unitario',
        'subtotal',
        'fecha_servicio',
    ];

    protected $casts = [
        'id_ingreso' => 'integer',
        'id_servicio' => 'integer',
        'cantidad' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'fecha_servicio' => 'datetime',
    ];

    // Relaciones

    public function ingreso(): BelongsTo
    {
        return $this->belongsTo(Ingreso::class, 'id_ingreso');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'id_servicio');
    }

    /**
     * Reglas de validación para el modelo.
     */
    public static function validaciones(): array
    {
        return [
            'id_ingreso' => [
                'required',
                'integer',
                'exists:ingresos,id',
            ],
            'id_servicio' => [
                'required',
                'integer',
                'exists:servicios,id',
            ],
            'descripcion' => [
                'nullable',
                'string',
                'max:255',
            ],
            'cantidad' => [
                'sometimes',
                'numeric',
                'gt:0',
                'max:99999999.99',
            ],
            'fecha_servicio' => [
                'sometimes',
                'date',
                'before_or_equal:now',
            ],
        ];
    }

    /**
     * Valida los datos proporcionados.
     */
    public static function rules(array $datos): array
    {
        return Validator::make(
            $datos,
            static::validaciones()
        )->validate();
    }

    /**
     * Registra un servicio en un ingreso activo. El precio sale siempre del
     * catálogo y el subtotal se calcula aquí.
     */
    public static function agregar(int $idIngreso, array $datos): IngresoServicio
    {
        $ingreso = Ingreso::findOrFail($idIngreso);

        if (!$ingreso->esActivo()) {
            throw ValidationException::withMessages([
                'id_ingreso' => 'Solo se pueden registrar servicios en un ingreso activo.',
            ]);
        }

        $servicio = Servicio::findOrFail($datos['id_servicio']);

        $cantidad = $datos['cantidad'] ?? 1;
        $precio = (float) $servicio->precio;

        return static::create([
            'id_ingreso' => $ingreso->getKey(),
            'id_servicio' => $servicio->getKey(),
            'descripcion' => $datos['descripcion'] ?? $servicio->servicio,
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'subtotal' => round((float) $cantidad * $precio, 2),
            'fecha_servicio' => $datos['fecha_servicio'] ?? now(),
        ]);
    }

    /**
     * Valida y registra un servicio.
     */
    public static function insertar(array $datos): IngresoServicio
    {
        $datos = static::rules($datos);

        return static::agregar($datos['id_ingreso'], $datos)->load('servicio');
    }

    /**
     * Elimina un servicio registrado, mientras el ingreso siga activo.
     */
    public static function eliminar(int $id): bool
    {
        $registro = static::with('ingreso')->find($id);

        if (!$registro || !$registro->ingreso->esActivo()) {
            return false;
        }

        return (bool) $registro->delete();
    }
}
