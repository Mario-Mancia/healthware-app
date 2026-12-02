<?php

namespace App\Listeners;

use App\Events\AltaHospitalariaRegistrada;
use App\Events\IngresoCancelado;
use App\Events\IngresoRegistrado;
use App\Events\IngresoTrasladado;
use App\Models\Ingreso;
use App\Services\AyudaNotificaciones;

/**
 * Avisos de hospitalización. Solo eventos que alguien más necesita saber:
 *
 *  - Ingreso registrado, traslado y cancelación: al médico responsable, salvo
 *    que haya sido él quien lo hizo (ya lo sabe). Un ingreso urgente o una
 *    emergencia se nota desde el título.
 *  - Alta: a contabilidad y a los administradores (menos a quien la dio), porque
 *    deja una orden de cobro pendiente de facturar.
 *
 * El contenido clínico (motivo, observaciones, diagnóstico, resumen) nunca va
 * en el texto: solo el nombre del paciente, el número de ingreso y la ubicación.
 * Un alta sin nada que cobrar (sin orden) no avisa a nadie.
 */
class NotificarIngresoHospitalario
{
    private const TIPOS = [
        Ingreso::TIPO_EMERGENCIA => 'emergencia',
        Ingreso::TIPO_OBSERVACION => 'observación',
        Ingreso::TIPO_HOSPITALIZACION => 'hospitalización',
    ];

    public function handleIngresoRegistrado(IngresoRegistrado $evento): void
    {
        $ingreso = $this->cargar($evento->idIngreso);
        $idMedico = $ingreso ? $this->medicoANotificar($ingreso, $evento->idActor) : null;

        if (!$ingreso || !$idMedico) {
            return;
        }

        $esEmergencia = $ingreso->tipo_ingreso === Ingreso::TIPO_EMERGENCIA;
        $camilla = $ingreso->estanciaActual?->camilla;

        AyudaNotificaciones::enviar(
            [$idMedico],
            'ingreso_asignado',
            AyudaNotificaciones::prefijoPrioridad($ingreso->prioridad)
                . ($esEmergencia ? 'Nueva emergencia asignada' : 'Nuevo ingreso asignado'),
            AyudaNotificaciones::nombreUsuario($evento->idActor) . ' registró el ingreso ' . $ingreso->numero_ingreso
                . ' de ' . AyudaNotificaciones::nombrePaciente((int) $ingreso->id_paciente)
                . ' a su cargo (' . (self::TIPOS[$ingreso->tipo_ingreso] ?? $ingreso->tipo_ingreso)
                . ($camilla ? ', camilla ' . $camilla->codigo . ' · ' . $camilla->sala?->nombre : '') . ').',
            route('ingresos.detalle', ['ingreso' => $ingreso->getKey()], false)
        );
    }

    public function handleIngresoTrasladado(IngresoTrasladado $evento): void
    {
        $ingreso = $this->cargar($evento->idIngreso);
        $idMedico = $ingreso ? $this->medicoANotificar($ingreso, $evento->idActor) : null;

        if (!$ingreso || !$idMedico) {
            return;
        }

        AyudaNotificaciones::enviar(
            [$idMedico],
            'ingreso_trasladado',
            'Paciente trasladado de camilla',
            AyudaNotificaciones::nombreUsuario($evento->idActor) . ' trasladó a '
                . AyudaNotificaciones::nombrePaciente((int) $ingreso->id_paciente)
                . ' (ingreso ' . $ingreso->numero_ingreso . ') de la camilla '
                . $evento->camillaOrigen . ' a la camilla ' . $evento->camillaDestino . '.',
            route('ingresos.detalle', ['ingreso' => $ingreso->getKey()], false)
        );
    }

    public function handleIngresoCancelado(IngresoCancelado $evento): void
    {
        $ingreso = $this->cargar($evento->idIngreso);
        $idMedico = $ingreso ? $this->medicoANotificar($ingreso, $evento->idActor) : null;

        if (!$ingreso || !$idMedico) {
            return;
        }

        AyudaNotificaciones::enviar(
            [$idMedico],
            'ingreso_cancelado',
            'Ingreso cancelado',
            AyudaNotificaciones::nombreUsuario($evento->idActor) . ' canceló el ingreso ' . $ingreso->numero_ingreso
                . ' de ' . AyudaNotificaciones::nombrePaciente((int) $ingreso->id_paciente)
                . '. Motivo: «' . AyudaNotificaciones::recortar($ingreso->motivo_cancelacion, 150) . '».',
            route('ingresos.detalle', ['ingreso' => $ingreso->getKey()], false)
        );
    }

    public function handleAltaHospitalariaRegistrada(AltaHospitalariaRegistrada $evento): void
    {
        $ingreso = Ingreso::query()->with('orden')->find($evento->idIngreso);

        // Sin orden no hay nada que facturar: no hay a quién avisar.
        if (!$ingreso || !$ingreso->orden) {
            return;
        }

        $total = (float) $ingreso->orden->detalles()->sum('subtotal');

        AyudaNotificaciones::enviar(
            AyudaNotificaciones::contabilidad($evento->idActor)
                ->merge(AyudaNotificaciones::administradores($evento->idActor))
                ->unique()
                ->values(),
            'alta_por_facturar',
            'Alta hospitalaria por facturar',
            AyudaNotificaciones::nombreUsuario($evento->idActor) . ' dio el alta al ingreso ' . $ingreso->numero_ingreso
                . ' de ' . AyudaNotificaciones::nombrePaciente((int) $ingreso->id_paciente)
                . '. La orden ' . $ingreso->orden->numero_orden . ' por $' . number_format($total, 2)
                . ' (antes de impuestos) está pendiente de facturar.',
            route('ordenes', [], false)
        );
    }

    private function cargar(int $idIngreso): ?Ingreso
    {
        return Ingreso::query()->with(['estanciaActual.camilla.sala'])->find($idIngreso);
    }

    /**
     * Usuario del médico responsable, salvo que él mismo haya hecho la operación.
     */
    private function medicoANotificar(Ingreso $ingreso, ?int $idActor): ?int
    {
        $idUsuario = AyudaNotificaciones::idUsuarioDeDoctor((int) $ingreso->id_doctor);

        return $idUsuario && $idUsuario !== $idActor ? $idUsuario : null;
    }
}
