<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Medicamento que se le dio al paciente durante un ingreso. El precio
 * unitario sale del catálogo al registrar el uso y queda copiado.
 */
class IngresoMedicamento extends Model
{
    use \App\Models\Concerns\RegistraAutoria;

    protected $table = 'ingreso_medicamentos';

    protected $fillable = [
        'id_ingreso',
        'id_medicamento',
        'cantidad',
        'precio_unitario',
        'subtotal',
        'dosis',
        'fecha_administracion',
        'observaciones',
    ];

    protected $casts = [
        'id_ingreso' => 'integer',
        'id_medicamento' => 'integer',
        'cantidad' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'fecha_administracion' => 'datetime',
    ];

    // Relaciones

    public function ingreso(): BelongsTo
    {
        return $this->belongsTo(Ingreso::class, 'id_ingreso');
    }

    public function medicamento(): BelongsTo
    {
        return $this->belongsTo(Medicamento::class, 'id_medicamento');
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
            'id_medicamento' => [
                'required',
                'integer',
                'exists:medicamentos,id',
            ],
            'cantidad' => [
                'sometimes',
                'numeric',
                'gt:0',
                'max:99999999.99',
            ],
            'dosis' => [
                'nullable',
                'string',
                'max:100',
            ],
            'fecha_administracion' => [
                'sometimes',
                'date',
                'before_or_equal:now',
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
    public static function rules(array $datos): array
    {
        return Validator::make(
            $datos,
            static::validaciones()
        )->validate();
    }

    /**
     * Registra el uso de un medicamento en un ingreso activo. El precio sale
     * siempre del catálogo y el subtotal se calcula aquí.
     */
    public static function agregar(int $idIngreso, array $datos): IngresoMedicamento
    {
        $ingreso = Ingreso::findOrFail($idIngreso);

        if (!$ingreso->esActivo()) {
            throw ValidationException::withMessages([
                'id_ingreso' => 'Solo se pueden registrar medicamentos en un ingreso activo.',
            ]);
        }

        $medicamento = Medicamento::findOrFail($datos['id_medicamento']);

        $cantidad = $datos['cantidad'] ?? 1;
        $precio = (float) $medicamento->precio;

        return static::create([
            'id_ingreso' => $ingreso->getKey(),
            'id_medicamento' => $medicamento->getKey(),
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'subtotal' => round((float) $cantidad * $precio, 2),
            'dosis' => $datos['dosis'] ?? null,
            'fecha_administracion' => $datos['fecha_administracion'] ?? now(),
            'observaciones' => $datos['observaciones'] ?? null,
        ]);
    }

    /**
     * Valida y registra el uso de un medicamento.
     */
    public static function insertar(array $datos): IngresoMedicamento
    {
        $datos = static::rules($datos);

        return static::agregar($datos['id_ingreso'], $datos)->load('medicamento');
    }

    /**
     * Elimina un registro de uso, mientras el ingreso siga activo.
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
