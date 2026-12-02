<?php

namespace App\Services;

use App\Models\AuditoriaExpediente;
use App\Models\Camilla;
use App\Models\Ingreso;
use App\Models\IngresoCamilla;
use App\Models\IngresoMedicamento;
use App\Models\IngresoServicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ciclo de vida de un ingreso hospitalario.
 *
 *  - Registrar un ingreso abre su primer tramo en una camilla y crea (o
 *    reutiliza) la relación asistencial del médico responsable con el
 *    paciente: el médico atiende al paciente mientras esté ingresado.
 *  - Trasladar cierra el tramo actual (libera la camilla) y abre otro; el
 *    historial de tramos es lo que se cobra como estadía.
 *  - Cancelar solo es posible mientras el ingreso no tenga cargos; si ya
 *    hubo atención, corresponde dar el alta.
 *  - Todo se hace en transacción y con el ingreso bloqueado, y deja rastro
 *    en la auditoría del expediente (sin copiar contenido clínico).
 */
class IngresoService
{
    public function __construct(private readonly AccesoAsistencialService $acceso)
    {
    }

    /**
     * Registra un ingreso con su primera camilla.
     */
    public function registrar(array $datos): Ingreso
    {
        return DB::transaction(function () use ($datos) {
            $relacion = $this->acceso->activarPorIngreso(
                (int) ($datos['id_paciente'] ?? 0),
                (int) ($datos['id_doctor'] ?? 0),
                !empty($datos['id_cita']) ? (int) $datos['id_cita'] : null,
                'Ingreso hospitalario registrado.'
            );

            $ingreso = Ingreso::insertar($datos, [
                'id_relacion_asistencial' => $relacion->getKey(),
            ]);

            AuditoriaExpediente::registrar(
                $ingreso->id_paciente,
                AuditoriaExpediente::CREACION,
                'ingreso',
                $ingreso->getKey(),
                null,
                [
                    'numero' => $ingreso->numero_ingreso,
                    'tipo' => $ingreso->tipo_ingreso,
                    'prioridad' => $ingreso->prioridad,
                    'camilla' => $ingreso->estanciaActual?->camilla?->codigo,
                ],
                $ingreso->id_doctor
            );

            return $ingreso;
        });
    }

    /**
     * Traslada al paciente a otra camilla.
     */
    public function trasladar(Ingreso $ingreso, int $idCamilla, string $motivo): Ingreso
    {
        return DB::transaction(function () use ($ingreso, $idCamilla, $motivo) {
            $ingreso = $this->bloquearActivo($ingreso, 'trasladar');

            $tramo = IngresoCamilla::query()
                ->abiertas()
                ->where('id_ingreso', $ingreso->getKey())
                ->lockForUpdate()
                ->with('camilla')
                ->first();

            if (!$tramo) {
                throw ValidationException::withMessages([
                    'id_ingreso' => 'El ingreso no tiene una camilla asignada.',
                ]);
            }

            if ((int) $tramo->id_camilla === $idCamilla) {
                throw ValidationException::withMessages([
                    'id_camilla' => 'El paciente ya se encuentra en esa camilla.',
                ]);
            }

            $destino = Camilla::findOrFail($idCamilla);
            $ahora = now();

            // Si la camilla de destino ya no está disponible, abrir() lanza
            // la excepción y la transacción devuelve todo a como estaba.
            $tramo->cerrar($ahora);
            IngresoCamilla::abrir($ingreso->getKey(), $destino, $motivo, $ahora);

            AuditoriaExpediente::registrar(
                $ingreso->id_paciente,
                AuditoriaExpediente::MODIFICACION,
                'ingreso',
                $ingreso->getKey(),
                mb_substr($motivo, 0, 500),
                [
                    'accion' => 'traslado',
                    'numero' => $ingreso->numero_ingreso,
                    'desde' => $tramo->camilla?->codigo,
                    'hacia' => $destino->codigo,
                ],
                $ingreso->id_doctor
            );

            return Ingreso::buscarIngresoXId($ingreso->getKey());
        });
    }

    /**
     * Cancela un ingreso registrado por error. No se permite si ya tiene
     * medicamentos o servicios registrados.
     */
    public function cancelar(Ingreso $ingreso, array $datos): Ingreso
    {
        $datos = Ingreso::rulesCancelacion($datos);

        return DB::transaction(function () use ($ingreso, $datos) {
            $ingreso = $this->bloquearActivo($ingreso, 'cancelar');

            $conCargos = IngresoMedicamento::query()->where('id_ingreso', $ingreso->getKey())->exists()
                || IngresoServicio::query()->where('id_ingreso', $ingreso->getKey())->exists();

            if ($conCargos) {
                throw ValidationException::withMessages([
                    'motivo_cancelacion' => 'No se puede cancelar un ingreso con medicamentos o servicios registrados: corresponde dar el alta.',
                ]);
            }

            $ahora = now();

            IngresoCamilla::query()
                ->abiertas()
                ->where('id_ingreso', $ingreso->getKey())
                ->lockForUpdate()
                ->get()
                ->each(fn (IngresoCamilla $tramo) => $tramo->cerrar($ahora));

            $ingreso->update([
                'estado' => Ingreso::ESTADO_CANCELADO,
                'motivo_cancelacion' => $datos['motivo_cancelacion'],
            ]);

            $this->acceso->revocarPorIngresoCancelado($ingreso);

            AuditoriaExpediente::registrar(
                $ingreso->id_paciente,
                AuditoriaExpediente::MODIFICACION,
                'ingreso',
                $ingreso->getKey(),
                mb_substr($datos['motivo_cancelacion'], 0, 500),
                [
                    'accion' => 'cancelacion',
                    'numero' => $ingreso->numero_ingreso,
                ],
                $ingreso->id_doctor
            );

            return Ingreso::buscarIngresoXId($ingreso->getKey());
        });
    }

    /**
     * Registra el uso de un medicamento durante el ingreso.
     */
    public function registrarMedicamento(array $datos): IngresoMedicamento
    {
        return DB::transaction(function () use ($datos) {
            $ingreso = $this->bloquearPorId((int) ($datos['id_ingreso'] ?? 0));

            $registro = IngresoMedicamento::insertar($datos);

            AuditoriaExpediente::registrar(
                $ingreso->id_paciente,
                AuditoriaExpediente::MODIFICACION,
                'ingreso_medicamento',
                $registro->getKey(),
                null,
                [
                    'accion' => 'medicamento_registrado',
                    'ingreso' => $ingreso->numero_ingreso,
                    'medicamento' => $registro->id_medicamento,
                    'cantidad' => $registro->cantidad,
                ],
                $ingreso->id_doctor
            );

            return $registro;
        });
    }

    /**
     * Registra un servicio prestado durante el ingreso.
     */
    public function registrarServicio(array $datos): IngresoServicio
    {
        return DB::transaction(function () use ($datos) {
            $ingreso = $this->bloquearPorId((int) ($datos['id_ingreso'] ?? 0));

            $registro = IngresoServicio::insertar($datos);

            AuditoriaExpediente::registrar(
                $ingreso->id_paciente,
                AuditoriaExpediente::MODIFICACION,
                'ingreso_servicio',
                $registro->getKey(),
                null,
                [
                    'accion' => 'servicio_registrado',
                    'ingreso' => $ingreso->numero_ingreso,
                    'servicio' => $registro->id_servicio,
                    'cantidad' => $registro->cantidad,
                ],
                $ingreso->id_doctor
            );

            return $registro;
        });
    }

    /**
     * Quita un medicamento registrado por error (solo con el ingreso activo).
     */
    public function retirarMedicamento(IngresoMedicamento $registro): bool
    {
        return DB::transaction(function () use ($registro) {
            $ingreso = $this->bloquearPorId((int) $registro->id_ingreso);
            $idRegistro = $registro->getKey();
            $idMedicamento = $registro->id_medicamento;

            if (!IngresoMedicamento::eliminar($idRegistro)) {
                return false;
            }

            AuditoriaExpediente::registrar(
                $ingreso->id_paciente,
                AuditoriaExpediente::ELIMINACION,
                'ingreso_medicamento',
                $idRegistro,
                null,
                [
                    'accion' => 'medicamento_retirado',
                    'ingreso' => $ingreso->numero_ingreso,
                    'medicamento' => $idMedicamento,
                ],
                $ingreso->id_doctor
            );

            return true;
        });
    }

    /**
     * Quita un servicio registrado por error (solo con el ingreso activo).
     */
    public function retirarServicio(IngresoServicio $registro): bool
    {
        return DB::transaction(function () use ($registro) {
            $ingreso = $this->bloquearPorId((int) $registro->id_ingreso);
            $idRegistro = $registro->getKey();
            $idServicio = $registro->id_servicio;

            if (!IngresoServicio::eliminar($idRegistro)) {
                return false;
            }

            AuditoriaExpediente::registrar(
                $ingreso->id_paciente,
                AuditoriaExpediente::ELIMINACION,
                'ingreso_servicio',
                $idRegistro,
                null,
                [
                    'accion' => 'servicio_retirado',
                    'ingreso' => $ingreso->numero_ingreso,
                    'servicio' => $idServicio,
                ],
                $ingreso->id_doctor
            );

            return true;
        });
    }

    /**
     * Bloquea el ingreso y comprueba que siga activo.
     */
    private function bloquearActivo(Ingreso $ingreso, string $accion): Ingreso
    {
        $bloqueado = $this->bloquearPorId($ingreso->getKey());

        if (!$bloqueado->esActivo()) {
            throw ValidationException::withMessages([
                'id_ingreso' => "No se puede {$accion} un ingreso que ya no está activo.",
            ]);
        }

        return $bloqueado;
    }

    private function bloquearPorId(int $id): Ingreso
    {
        return Ingreso::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }
}
