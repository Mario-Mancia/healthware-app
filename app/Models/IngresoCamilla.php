<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Tramo de la estadía de un paciente en una camilla. Un traslado cierra el
 * tramo y abre otro; la tarifa diaria queda copiada al abrirlo.
 *
 * La estadía se cobra por tiempo real: los minutos del tramo entre 1440
 * (un día), con dos decimales.
 */
class IngresoCamilla extends Model
{
    use \App\Models\Concerns\RegistraAutoria;

    protected $table = 'ingreso_camillas';

    /** Minutos que equivalen a un día de estadía. */
    public const MINUTOS_POR_DIA = 1440;

    protected $fillable = [
        'id_ingreso',
        'id_camilla',
        'id_servicio',
        'tarifa_diaria',
        'fecha_inicio',
        'fecha_fin',
        'motivo_traslado',
    ];

    protected $casts = [
        'id_ingreso' => 'integer',
        'id_camilla' => 'integer',
        'id_servicio' => 'integer',
        'tarifa_diaria' => 'decimal:2',
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
    ];

    // Relaciones

    public function ingreso(): BelongsTo
    {
        return $this->belongsTo(Ingreso::class, 'id_ingreso');
    }

    public function camilla(): BelongsTo
    {
        return $this->belongsTo(Camilla::class, 'id_camilla');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'id_servicio');
    }

    // Alcances

    public function scopeAbiertas(Builder $consulta): Builder
    {
        return $consulta->whereNull('fecha_fin');
    }

    public function estaAbierto(): bool
    {
        return $this->fecha_fin === null;
    }

    // Cálculo

    /**
     * Días de estadía del tramo. Si sigue abierto se cuenta hasta $hasta (o
     * hasta ahora). Un tramo con algo de tiempo cobra al menos 0.01 días.
     */
    public function diasCobrables(?Carbon $hasta = null): float
    {
        $fin = $this->fecha_fin ?? $hasta ?? now();

        $minutos = ($fin->getTimestamp() - $this->fecha_inicio->getTimestamp()) / 60;

        if ($minutos <= 0) {
            return 0.0;
        }

        return max(0.01, round($minutos / self::MINUTOS_POR_DIA, 2));
    }

    /**
     * Monto del tramo: días cobrables por la tarifa diaria copiada.
     */
    public function subtotal(?Carbon $hasta = null): float
    {
        return round($this->diasCobrables($hasta) * (float) $this->tarifa_diaria, 2);
    }

    // Operaciones (deben llamarse dentro de una transacción)

    /**
     * Abre un tramo en una camilla y la marca ocupada. La camilla se bloquea
     * y se vuelve a comprobar, para que dos ingresos simultáneos no se la
     * quiten el uno al otro.
     */
    public static function abrir(
        int $idIngreso,
        Camilla $camilla,
        ?string $motivoTraslado = null,
        ?Carbon $desde = null
    ): IngresoCamilla {
        $camilla = Camilla::with('sala.tipoSala.servicio')
            ->lockForUpdate()
            ->findOrFail($camilla->getKey());

        if (!$camilla->estaDisponible()) {
            throw ValidationException::withMessages([
                'id_camilla' => 'La camilla seleccionada ya no está disponible.',
            ]);
        }

        if (!$camilla->sala->activa) {
            throw ValidationException::withMessages([
                'id_camilla' => 'La sala de la camilla seleccionada está inactiva.',
            ]);
        }

        $servicio = $camilla->sala->tipoSala->servicio;

        $tramo = static::create([
            'id_ingreso' => $idIngreso,
            'id_camilla' => $camilla->getKey(),
            'id_servicio' => $servicio->getKey(),
            'tarifa_diaria' => $servicio->precio,
            'fecha_inicio' => $desde ?? now(),
            'motivo_traslado' => $motivoTraslado,
        ]);

        $camilla->update(['estado' => Camilla::ESTADO_OCUPADA]);

        return $tramo;
    }

    /**
     * Cierra el tramo y libera la camilla (si no la pasaron a mantenimiento).
     */
    public function cerrar(?Carbon $hasta = null): void
    {
        $this->update(['fecha_fin' => $hasta ?? now()]);

        $camilla = Camilla::lockForUpdate()->find($this->id_camilla);

        if ($camilla && $camilla->estado === Camilla::ESTADO_OCUPADA) {
            $camilla->update(['estado' => Camilla::ESTADO_DISPONIBLE]);
        }
    }
}
