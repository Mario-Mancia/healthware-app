<?php

namespace App\Services;

use App\Events\AltaHospitalariaRegistrada;
use App\Events\IngresoCancelado;
use App\Events\IngresoRegistrado;
use App\Events\IngresoTrasladado;
use App\Models\AccesoExcepcional;
use App\Models\AuditoriaExpediente;
use App\Models\Camilla;
use App\Models\Ingreso;
use App\Models\IngresoCamilla;
use App\Models\IngresoMedicamento;
use App\Models\IngresoServicio;
use App\Models\Orden;
use App\Models\Paciente;
use App\Models\Usuario;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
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
 *  - Una emergencia puede ser de un paciente sin documento (se crea con
 *    identificación provisional) o de uno ya registrado; si el médico que la
 *    registra no lo atiende, el acceso a su expediente pasa por un acceso
 *    excepcional (justificado, de lectura, auditado).
 *  - El alta cierra la estadía, genera la orden de cobro (estadía,
 *    medicamentos y servicios con los precios copiados al registrarlos) y,
 *    en una emergencia, cierra la relación asistencial que el ingreso creó.
 *  - Todo se hace en transacción y con el ingreso bloqueado, y deja rastro
 *    en la auditoría del expediente (sin copiar contenido clínico).
 *  - Al confirmarse cada operación se despacha su evento (ingreso registrado,
 *    traslado, cancelación, alta): de ahí salen las notificaciones.
 */
class IngresoService
{
    public function __construct(
        private readonly AccesoAsistencialService $acceso,
        private readonly AccesoExcepcionalService $accesoExcepcional
    ) {
    }

    /**
     * Registra un ingreso (observación u hospitalización) con su primera
     * camilla.
     */
    public function registrar(array $datos): Ingreso
    {
        return DB::transaction(fn () => $this->abrirIngreso(
            $datos,
            [],
            'Ingreso hospitalario registrado.',
            []
        ));
    }

    /**
     * Registra una emergencia. Si el paciente no tiene documento se crea con
     * identificación provisional; si ya existe y quien la registra es un
     * médico que no lo atiende, se solicita un acceso excepcional con la
     * justificación indicada.
     */
    public function registrarEmergencia(array $datos, Usuario $actor): Ingreso
    {
        return DB::transaction(function () use ($datos, $actor) {
            $this->exigirCamillaDeEmergencia((int) ($datos['id_camilla'] ?? 0));

            $vinculos = [];
            $auditoria = [];

            if (!empty($datos['paciente_desconocido'])) {
                $paciente = Paciente::insertarProvisional([
                    'nombres' => trim((string) ($datos['nombres'] ?? '')) ?: 'Paciente',
                    'apellidos' => trim((string) ($datos['apellidos'] ?? '')) ?: 'sin identificar',
                    'genero' => $datos['genero'] ?? null,
                    'fecha_nacimiento' => now()->subYears((int) ($datos['edad_aproximada'] ?? 0))->toDateString(),
                    'nombre_contacto_emergencia' => $datos['nombre_contacto_emergencia'] ?? null,
                    'telefono_contacto_emergencia' => $datos['telefono_contacto_emergencia'] ?? null,
                ]);

                $auditoria['paciente_provisional'] = $paciente->numero_identificacion;
            } else {
                $paciente = Paciente::findOrFail((int) ($datos['id_paciente'] ?? 0));

                if (
                    $actor->tieneRol(Usuario::ROL_MEDICO)
                    && !$actor->can('viewExpediente', $paciente)
                ) {
                    $motivo = trim((string) ($datos['motivo_acceso'] ?? ''));

                    if (mb_strlen($motivo) < AccesoExcepcional::MOTIVO_MINIMO) {
                        throw ValidationException::withMessages([
                            'motivo_acceso' => 'Para un paciente que no atiende, justifique el acceso a su expediente (mínimo '
                                . AccesoExcepcional::MOTIVO_MINIMO . ' caracteres).',
                        ]);
                    }

                    $acceso = $this->accesoExcepcional->solicitar($actor, $paciente, $motivo);
                    $vinculos['id_acceso_excepcional'] = $acceso->getKey();
                    $auditoria['acceso_excepcional'] = $acceso->getKey();
                }
            }

            $datosIngreso = Arr::only($datos, [
                'id_doctor',
                'id_camilla',
                'prioridad',
                'motivo_ingreso',
                'id_diagnostico',
                'observaciones',
            ]) + [
                'id_paciente' => $paciente->getKey(),
                'tipo_ingreso' => Ingreso::TIPO_EMERGENCIA,
            ];

            return $this->abrirIngreso(
                $datosIngreso,
                $vinculos,
                'Ingreso de emergencia registrado.',
                $auditoria
            );
        });
    }

    /**
     * Da el alta: cierra la estadía, genera la orden de cobro y deja el
     * ingreso como finalizado.
     */
    public function darAlta(Ingreso $ingreso, array $datos, ?Usuario $actor): Ingreso
    {
        $datos = Ingreso::rulesAlta($datos);

        return DB::transaction(function () use ($ingreso, $datos, $actor) {
            $ingreso = $this->bloquearActivo($ingreso, 'dar de alta');
            $ahora = now();

            IngresoCamilla::query()
                ->abiertas()
                ->where('id_ingreso', $ingreso->getKey())
                ->lockForUpdate()
                ->get()
                ->each(fn (IngresoCamilla $tramo) => $tramo->cerrar($ahora));

            $orden = Orden::insertarDeAlta($ingreso);

            $ingreso->update([
                'estado' => Ingreso::ESTADO_ALTA,
                'fecha_alta' => $ahora,
                'tipo_alta' => $datos['tipo_alta'],
                'resumen_alta' => $datos['resumen_alta'],
                'indicaciones_alta' => $datos['indicaciones_alta'] ?? null,
                'id_usuario_alta' => $actor?->getKey(),
                'id_orden' => $orden?->getKey(),
            ]);

            $this->acceso->cerrarPorAltaEmergencia($ingreso, $actor);

            AuditoriaExpediente::registrar(
                $ingreso->id_paciente,
                AuditoriaExpediente::MODIFICACION,
                'ingreso',
                $ingreso->getKey(),
                null,
                [
                    'accion' => 'alta',
                    'numero' => $ingreso->numero_ingreso,
                    'tipo_alta' => $datos['tipo_alta'],
                    'orden' => $orden?->numero_orden,
                ],
                $ingreso->id_doctor
            );

            event(new AltaHospitalariaRegistrada(
                (int) $ingreso->getKey(),
                $actor?->getKey() !== null ? (int) $actor->getKey() : null
            ));

            return Ingreso::buscarIngresoXId($ingreso->getKey());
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

            event(new IngresoTrasladado(
                (int) $ingreso->getKey(),
                Auth::id() !== null ? (int) Auth::id() : null,
                (string) $tramo->camilla?->codigo,
                (string) $destino->codigo
            ));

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

            event(new IngresoCancelado(
                (int) $ingreso->getKey(),
                Auth::id() !== null ? (int) Auth::id() : null
            ));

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
     * Crea la relación asistencial del médico responsable, abre el ingreso
     * con su primera camilla y lo deja auditado. Debe llamarse dentro de una
     * transacción.
     *
     * @param  array<string, mixed>  $vinculos   Acceso excepcional, si lo hubo
     * @param  array<string, mixed>  $auditoria  Datos extra para la auditoría
     */
    private function abrirIngreso(
        array $datos,
        array $vinculos,
        string $motivoRelacion,
        array $auditoria
    ): Ingreso {
        $relacion = $this->acceso->activarPorIngreso(
            (int) ($datos['id_paciente'] ?? 0),
            (int) ($datos['id_doctor'] ?? 0),
            !empty($datos['id_cita']) ? (int) $datos['id_cita'] : null,
            $motivoRelacion
        );

        $ingreso = Ingreso::insertar($datos, $vinculos + [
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
            ] + $auditoria,
            $ingreso->id_doctor
        );

        event(new IngresoRegistrado(
            (int) $ingreso->getKey(),
            Auth::id() !== null ? (int) Auth::id() : null
        ));

        return $ingreso;
    }

    /**
     * Las emergencias se ubican en camillas de una sala de emergencias.
     */
    private function exigirCamillaDeEmergencia(int $idCamilla): void
    {
        $camilla = Camilla::with('sala.tipoSala')->find($idCamilla);

        if ($camilla && !$camilla->sala?->tipoSala?->es_emergencia) {
            throw ValidationException::withMessages([
                'id_camilla' => 'Las emergencias se ubican en una camilla de una sala de emergencias.',
            ]);
        }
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
