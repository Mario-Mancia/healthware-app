<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

class DetalleOrden extends Model
{
    use HasFactory;

    protected $table = 'detalle_ordenes';

    protected $fillable = [
        'id_orden',
        'id_servicio',
        'id_medicamento',
        'descripcion',
        'cantidad',
        'precio_unitario',
        'subtotal',
    ];

    protected $casts = [
        'id_orden' => 'integer',
        'id_servicio' => 'integer',
        'id_medicamento' => 'integer',
        'cantidad' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class, 'id_orden');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'id_servicio');
    }

    /**
     * Medicamento de la línea (solo en las órdenes de alta hospitalaria).
     */
    public function medicamento(): BelongsTo
    {
        return $this->belongsTo(Medicamento::class, 'id_medicamento');
    }

    public static function validaciones(): array
    {
        return [
            'id_orden' => [
                'required',
                'integer',
                'exists:ordenes,id',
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
                'integer',
                'min:1',
                'max:999',
            ],
        ];
    }

    public static function rules(array $datos): array
    {
        return Validator::make(
            $datos,
            static::validaciones()
        )->validate();
    }

    /**
     * Agrega un servicio a una orden. El precio unitario se toma del
     * catálogo de servicios y el subtotal se calcula aquí.
     */
    public static function agregar(int $idOrden, array $detalle): DetalleOrden
    {
        $servicio = Servicio::findOrFail($detalle['id_servicio']);

        $cantidad = $detalle['cantidad'] ?? 1;
        $precio = (float) $servicio->precio;

        return static::create([
            'id_orden' => $idOrden,
            'id_servicio' => $servicio->getKey(),
            'descripcion' => $detalle['descripcion'] ?? $servicio->servicio,
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'subtotal' => round((float) $cantidad * $precio, 2),
        ]);
    }

    /**
     * Agrega un medicamento a una orden de servicios. Igual que con los servicios, el
     * precio sale siempre del catálogo y se copia a la línea al registrarla.
     */
    public static function agregarMedicamento(int $idOrden, array $detalle): DetalleOrden
    {
        $medicamento = Medicamento::findOrFail($detalle['id_medicamento']);

        $cantidad = (int) ($detalle['cantidad'] ?? 1);
        $precio = (float) $medicamento->precio;

        $nombre = trim(
            $medicamento->nombre
            . ($medicamento->concentracion ? ' ' . $medicamento->concentracion : '')
            . ($medicamento->presentacion ? ' · ' . $medicamento->presentacion : '')
        );

        return static::create([
            'id_orden' => $idOrden,
            'id_medicamento' => $medicamento->getKey(),
            'descripcion' => mb_substr($nombre, 0, 255),
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'subtotal' => round($cantidad * $precio, 2),
        ]);
    }

    /**
     * Agrega una línea a una orden de alta hospitalaria. A diferencia de
     * agregar(), el precio no sale del catálogo de hoy sino del que se copió
     * al registrar el cargo en el ingreso. La línea es un servicio o un
     * medicamento.
     */
    public static function agregarCargo(int $idOrden, array $cargo): DetalleOrden
    {
        $cantidad = (float) $cargo['cantidad'];
        $precio = (float) $cargo['precio_unitario'];

        return static::create([
            'id_orden' => $idOrden,
            'id_servicio' => $cargo['id_servicio'] ?? null,
            'id_medicamento' => $cargo['id_medicamento'] ?? null,
            'descripcion' => $cargo['descripcion'] ?? null,
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'subtotal' => round($cantidad * $precio, 2),
        ]);
    }

    public static function insertar(array $datos): DetalleOrden
    {
        $datos = static::rules($datos);

        return static::agregar($datos['id_orden'], $datos);
    }
}
