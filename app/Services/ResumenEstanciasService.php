<?php

namespace App\Services;

use App\Models\Ingreso;
use Illuminate\Support\Collection;

/**
 * Aviso diario de los ingresos con estancia prolongada (Ingreso::DIAS_ESTANCIA_PROLONGADA
 * días o más). Se lee de la vista vista_ingresos_activos.
 *
 * Un solo aviso por persona, no uno por ingreso: cada médico recibe el resumen
 * de sus ingresos y los administradores el de todo el hospital. Si el aviso
 * anterior sigue sin leerse, se actualiza en lugar de crear otro. Si no hay
 * estancias prolongadas, no envía nada. Solo menciona números de ingreso
 * (nunca datos del paciente).
 */
class ResumenEstanciasService
{
    /** Cuántos números de ingreso se listan en el texto antes de decir «y N más». */
    private const MAXIMO_EN_TEXTO = 5;

    /**
     * @return array{ingresos:int, destinatarios:int}
     */
    public function enviar(): array
    {
        $prolongados = Ingreso::estanciasProlongadas();

        if ($prolongados->isEmpty()) {
            return ['ingresos' => 0, 'destinatarios' => 0];
        }

        $enlace = route('ingresos', [], false);
        $titulo = 'Ingresos con estancia prolongada';
        $dias = Ingreso::DIAS_ESTANCIA_PROLONGADA;
        $destinatarios = 0;

        foreach ($prolongados->groupBy('id_doctor') as $idDoctor => $delMedico) {
            $idUsuario = AyudaNotificaciones::idUsuarioDeDoctor((int) $idDoctor);

            if (!$idUsuario) {
                continue;
            }

            $destinatarios += AyudaNotificaciones::enviar(
                [$idUsuario],
                'estancia_prolongada',
                $titulo,
                'Tiene ' . $delMedico->count() . ' '
                    . AyudaNotificaciones::plural($delMedico->count(), 'ingreso activo', 'ingresos activos')
                    . ' con ' . $dias . ' días o más: ' . $this->listar($delMedico) . '.',
                $enlace,
                true
            );
        }

        $destinatarios += AyudaNotificaciones::enviar(
            AyudaNotificaciones::administradores(),
            'estancia_prolongada',
            $titulo,
            'Hay ' . $prolongados->count() . ' '
                . AyudaNotificaciones::plural($prolongados->count(), 'ingreso activo', 'ingresos activos')
                . ' con ' . $dias . ' días o más: ' . $this->listar($prolongados) . '.',
            $enlace,
            true
        );

        return ['ingresos' => $prolongados->count(), 'destinatarios' => $destinatarios];
    }

    /**
     * «INGR-… (9 días), INGR-… (8 días) y 3 más», del más largo al más corto.
     */
    private function listar(Collection $ingresos): string
    {
        $primeros = $ingresos->take(self::MAXIMO_EN_TEXTO)->map(
            fn ($ingreso) => $ingreso->numero_ingreso . ' (' . (int) floor((float) $ingreso->dias_estancia) . ' días)'
        )->implode(', ');

        $restantes = $ingresos->count() - self::MAXIMO_EN_TEXTO;

        return $restantes > 0 ? $primeros . ' y ' . $restantes . ' más' : $primeros;
    }
}
