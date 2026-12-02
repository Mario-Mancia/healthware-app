<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelarIngresoRequest;
use App\Http\Requests\DarAltaIngresoRequest;
use App\Http\Requests\InsertarEmergenciaRequest;
use App\Http\Requests\InsertarIngresoRequest;
use App\Http\Requests\TrasladarIngresoRequest;
use App\Models\AuditoriaExpediente;
use App\Models\Bitacora;
use App\Models\Camilla;
use App\Models\Doctor;
use App\Models\Ingreso;
use App\Models\Medicamento;
use App\Models\Servicio;
use App\Services\IngresoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class IngresoController extends Controller
{
    /**
     * Atributos con contenido clínico: solo los ve quien puede consultar el
     * expediente del paciente (recepción y administración sin acceso
     * excepcional ven el ingreso, pero no su contenido clínico).
     */
    private const ATRIBUTOS_CLINICOS = [
        'motivo_ingreso',
        'observaciones',
        'id_diagnostico',
        'resumen_alta',
        'indicaciones_alta',
    ];

    public function __construct(private readonly IngresoService $servicio)
    {
    }

    /**
     * Un médico ve los ingresos de los que es responsable y los de los
     * pacientes que atiende; recepción y administración ven todos, sin el
     * contenido clínico.
     */
    public function index(): View
    {
        $ingresos = Ingreso::mostrarTodos()
            ->filter(fn (Ingreso $ingreso) => $this->puedeVerIngreso($ingreso))
            ->values();

        $datos = [
            'ingresos' => $this->ocultarClinico($ingresos),
            'doctores' => Doctor::mostrarTodos(),
            'doctorActual' => $this->doctorActual(),
            'camillasDisponibles' => Camilla::mostrarDisponibles(),
            'tiposIngreso' => [
                Ingreso::TIPO_OBSERVACION,
                Ingreso::TIPO_HOSPITALIZACION,
            ],
            'prioridades' => Ingreso::PRIORIDADES,
        ];

        return view('ingresos.index', $datos);
    }

    /**
     * Detalle de un ingreso: estadía por tramos, medicamentos y servicios,
     * con los totales acumulados.
     */
    public function detalle(Ingreso $ingreso): View|RedirectResponse
    {
        $ingreso = Ingreso::buscarIngresoXId($ingreso->getKey());

        if (!$ingreso || !$this->puedeVerIngreso($ingreso)) {
            return $this->prohibidoRedirigir(
                'ingresos',
                'No tiene permiso para consultar este ingreso.'
            );
        }

        $totales = [
            'estadia' => $ingreso->totalEstadia(),
            'medicamentos' => $ingreso->totalMedicamentos(),
            'servicios' => $ingreso->totalServicios(),
            'cargos' => $ingreso->totalCargos(),
        ];

        $verClinico = $this->puedeConsultarExpediente($ingreso->id_paciente);

        if ($verClinico) {
            AuditoriaExpediente::registrar(
                $ingreso->id_paciente,
                AuditoriaExpediente::CONSULTA,
                'ingreso',
                $ingreso->getKey(),
                null,
                [],
                $ingreso->id_doctor
            );
        } else {
            $this->quitarClinico($ingreso);
        }

        $puedeRegistrar = $ingreso->esActivo()
            && $ingreso->paciente !== null
            && ($this->usuarioActual()?->can('registrarAtencion', $ingreso->paciente) ?? false);

        $datos = [
            'ingreso' => $ingreso,
            'totales' => $totales,
            'verClinico' => $verClinico,
            'puedeRegistrarCargos' => $puedeRegistrar,
            'medicamentos' => $puedeRegistrar ? Medicamento::mostrarTodos() : collect(),
            'servicios' => $puedeRegistrar ? Servicio::mostrarTodos() : collect(),
            'camillasDisponibles' => $ingreso->esActivo() ? Camilla::mostrarDisponibles() : collect(),
            'puedeDarAlta' => $puedeRegistrar,
            'tiposAlta' => Ingreso::TIPOS_ALTA,
        ];

        return view('ingresos.detalle', $datos);
    }

    public function buscarIngresoXId(int $id): JsonResponse
    {
        $ingreso = Ingreso::buscarIngresoXId($id);

        if (!$ingreso || !$this->puedeVerIngreso($ingreso)) {
            return response()->json(
                ['message' => 'Ingreso no encontrado.'],
                404
            );
        }

        if ($this->puedeConsultarExpediente($ingreso->id_paciente)) {
            AuditoriaExpediente::registrar(
                $ingreso->id_paciente,
                AuditoriaExpediente::CONSULTA,
                'ingreso',
                $ingreso->getKey(),
                null,
                [],
                $ingreso->id_doctor
            );
        } else {
            $this->quitarClinico($ingreso);
        }

        return response()->json($ingreso);
    }

    public function insertarIngreso(
        InsertarIngresoRequest $request
    ): RedirectResponse {
        $ingreso = $this->servicio->registrar(
            $request->validated()
        );

        Bitacora::registrar(
            Bitacora::CREADO,
            'INGRESOS',
            $ingreso->getKey(),
            'Ingreso registrado: ' . $ingreso->numero_ingreso . '.'
        );

        return redirect()
            ->route('ingresos.detalle', $ingreso->getKey())
            ->with('success', 'Ingreso registrado correctamente.');
    }

    public function trasladarIngreso(
        TrasladarIngresoRequest $request,
        Ingreso $ingreso
    ): RedirectResponse {
        if (!$this->puedeVerIngreso($ingreso)) {
            return $this->prohibidoRedirigir(
                'ingresos',
                'No tiene permiso para modificar este ingreso.'
            );
        }

        $datos = $request->validated();

        $this->servicio->trasladar(
            $ingreso,
            (int) $datos['id_camilla'],
            $datos['motivo_traslado']
        );

        Bitacora::registrar(
            Bitacora::ACTUALIZADO,
            'INGRESOS',
            $ingreso->getKey(),
            'Traslado de camilla del ingreso ' . $ingreso->numero_ingreso . '.'
        );

        return redirect()
            ->route('ingresos.detalle', $ingreso->getKey())
            ->with('success', 'Paciente trasladado correctamente.');
    }

    /**
     * Registra una emergencia, de un paciente con DUI o de uno desconocido
     * (que queda con identificación provisional).
     */
    public function insertarEmergencia(
        InsertarEmergenciaRequest $request
    ): RedirectResponse {
        $ingreso = $this->servicio->registrarEmergencia(
            $request->validated(),
            $this->usuarioActual()
        );

        Bitacora::registrar(
            Bitacora::CREADO,
            'INGRESOS',
            $ingreso->getKey(),
            'Ingreso de emergencia registrado: ' . $ingreso->numero_ingreso . '.'
        );

        return redirect()
            ->route('ingresos.detalle', $ingreso->getKey())
            ->with('success', 'Emergencia registrada correctamente.');
    }

    /**
     * Da el alta: cierra la estadía y genera la orden de cobro.
     */
    public function darAltaIngreso(
        DarAltaIngresoRequest $request,
        Ingreso $ingreso
    ): RedirectResponse {
        if (!$this->puedeVerIngreso($ingreso)) {
            return $this->prohibidoRedirigir(
                'ingresos',
                'No tiene permiso para modificar este ingreso.'
            );
        }

        $ingreso = $this->servicio->darAlta(
            $ingreso,
            $request->validated(),
            $this->usuarioActual()
        );

        Bitacora::registrar(
            Bitacora::COMPLETADO,
            'INGRESOS',
            $ingreso->getKey(),
            'Alta del ingreso ' . $ingreso->numero_ingreso
            . ($ingreso->orden ? '. Orden generada: ' . $ingreso->orden->numero_orden : '')
            . '.'
        );

        $mensaje = $ingreso->orden
            ? 'Alta registrada correctamente. Se generó la orden ' . $ingreso->orden->numero_orden . ' para facturación.'
            : 'Alta registrada correctamente. No hubo cargos que facturar.';

        if ($ingreso->esEmergencia()) {
            $mensaje .= ' El acceso al expediente de la emergencia se cerró con el alta.';
        }

        return redirect()
            ->route('ingresos.detalle', $ingreso->getKey())
            ->with('success', $mensaje);
    }

    public function cancelarIngreso(
        CancelarIngresoRequest $request,
        Ingreso $ingreso
    ): RedirectResponse {
        if (!$this->puedeVerIngreso($ingreso)) {
            return $this->prohibidoRedirigir(
                'ingresos',
                'No tiene permiso para modificar este ingreso.'
            );
        }

        $this->servicio->cancelar(
            $ingreso,
            $request->validated()
        );

        Bitacora::registrar(
            Bitacora::ACTUALIZADO,
            'INGRESOS',
            $ingreso->getKey(),
            'Ingreso cancelado: ' . $ingreso->numero_ingreso . '.'
        );

        return redirect()
            ->route('ingresos')
            ->with('success', 'Ingreso cancelado correctamente.');
    }

    /**
     * Un médico solo ve los ingresos de los que es responsable o de los
     * pacientes que atiende; los demás roles con acceso al módulo ven todos.
     */
    private function puedeVerIngreso(Ingreso $ingreso): bool
    {
        if (!$this->esMedico()) {
            return true;
        }

        $doctor = $this->doctorActual();

        return $doctor !== null
            && (
                (int) $ingreso->id_doctor === (int) $doctor->getKey()
                || $this->puedeVerPaciente((int) $ingreso->id_paciente)
            );
    }

    /**
     * Quita el contenido clínico de los ingresos de un listado cuyo paciente
     * el usuario no puede consultar (no se guarda nada).
     */
    private function ocultarClinico(Collection $ingresos): Collection
    {
        $permisos = [];

        return $ingresos->each(function (Ingreso $ingreso) use (&$permisos) {
            $idPaciente = (int) $ingreso->id_paciente;

            $permisos[$idPaciente] ??= $this->puedeConsultarExpediente($idPaciente);

            if (!$permisos[$idPaciente]) {
                $this->quitarClinico($ingreso);
            }
        });
    }

    /**
     * Deja vacío el contenido clínico de un ingreso y los cargos que
     * revelan la atención (medicamentos y servicios), sin tocar los totales
     * ya calculados.
     */
    private function quitarClinico(Ingreso $ingreso): void
    {
        foreach (self::ATRIBUTOS_CLINICOS as $atributo) {
            $ingreso->setAttribute($atributo, null);
        }

        $ingreso->setRelation('diagnostico', null);

        if ($ingreso->relationLoaded('medicamentos')) {
            $ingreso->setRelation('medicamentos', collect());
        }

        if ($ingreso->relationLoaded('servicios')) {
            $ingreso->setRelation('servicios', collect());
        }
    }
}
