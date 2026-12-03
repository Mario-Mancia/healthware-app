<?php

namespace App\Services;

use App\Models\ReferenciaMedica;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Resumen diario para recepción de las referencias pendientes de programar.
 *
 * Reemplaza un aviso por cada referencia (solo las urgentes avisan una por
 * una). Si recepción no ha leído el resumen anterior, ese mismo aviso se
 * actualiza en lugar de crear otro. Si no hay pendientes, no envía nada.
 *
 * Los conteos salen de la vista vista_referencias_resumen (la base de datos
 * agrupa; aquí solo se suman los renglones por prioridad).
 */
class ResumenReferenciasService
{
    /**
     * @return array{pendientes:int, destinatarios:int}
     */
    public function enviar(): array
    {
        $porPrioridad = DB::table('vista_referencias_resumen')
            ->where('estado', ReferenciaMedica::ESTADO_PENDIENTE)
            ->get()
            ->groupBy('prioridad')
            ->map(fn ($filas) => (object) [
                'total' => (int) $filas->sum('total'),
                'mas_antigua' => $filas->min('mas_antigua'),
            ]);

        $pendientes = (int) $porPrioridad->sum('total');

        if ($pendientes === 0) {
            return ['pendientes' => 0, 'destinatarios' => 0];
        }

        $detalle = [];

        foreach (['urgente' => ['urgente', 'urgentes'], 'prioritaria' => ['prioritaria', 'prioritarias'], 'normal' => ['normal', 'normales']] as $prioridad => [$singular, $plural]) {
            $total = (int) ($porPrioridad->get($prioridad)?->total ?? 0);

            if ($total > 0) {
                $detalle[] = $total . ' ' . AyudaNotificaciones::plural($total, $singular, $plural);
            }
        }

        $masAntigua = Carbon::parse($porPrioridad->min('mas_antigua'))->format('d/m/Y');

        $mensaje = 'Hay ' . $pendientes . ' '
            . AyudaNotificaciones::plural($pendientes, 'referencia pendiente', 'referencias pendientes')
            . ' de programar (' . implode(', ', $detalle) . '). La más antigua es del ' . $masAntigua . '.';

        $destinatarios = AyudaNotificaciones::enviar(
            AyudaNotificaciones::recepcion(),
            'resumen_referencias',
            'Resumen diario: referencias pendientes',
            $mensaje,
            route('referencias', [], false),
            true
        );

        return ['pendientes' => $pendientes, 'destinatarios' => $destinatarios];
    }
}
