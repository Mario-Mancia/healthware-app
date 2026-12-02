<?php

namespace App\Http\Controllers;

use App\Http\Requests\InsertarIngresoServicioRequest;
use App\Models\Bitacora;
use App\Models\IngresoServicio;
use App\Services\IngresoService;
use Illuminate\Http\RedirectResponse;

class IngresoServicioController extends Controller
{
    public function __construct(private readonly IngresoService $servicio)
    {
    }

    public function insertarIngresoServicio(
        InsertarIngresoServicioRequest $request
    ): RedirectResponse {
        $registro = $this->servicio->registrarServicio(
            $request->validated()
        );

        Bitacora::registrar(
            Bitacora::CREADO,
            'INGRESO_SERVICIOS',
            $registro->getKey(),
            'Servicio registrado en el ingreso ' . $registro->ingreso?->numero_ingreso . '.'
        );

        return redirect()
            ->route('ingresos.detalle', $registro->id_ingreso)
            ->with('success', 'Servicio registrado correctamente.');
    }

    /**
     * Solo quien registró el servicio puede retirarlo, mientras tenga
     * relación asistencial activa con el paciente y el ingreso siga activo.
     */
    public function eliminarIngresoServicio(
        IngresoServicio $ingresoServicio
    ): RedirectResponse {
        $ingresoServicio->loadMissing('ingreso');
        $ingreso = $ingresoServicio->ingreso;

        if (
            !$this->puedeModificarAntecedente(
                $ingreso?->id_paciente,
                $ingresoServicio->id_usuario_creacion
            )
        ) {
            return redirect()
                ->route('ingresos.detalle', $ingresoServicio->id_ingreso)
                ->with('error', 'Solo quien registró el servicio puede retirarlo.');
        }

        $id = $ingresoServicio->getKey();
        $idIngreso = $ingresoServicio->id_ingreso;
        $numero = $ingreso?->numero_ingreso;

        if ($this->servicio->retirarServicio($ingresoServicio)) {
            Bitacora::registrar(
                Bitacora::ELIMINADO,
                'INGRESO_SERVICIOS',
                $id,
                'Servicio retirado del ingreso ' . $numero . '.'
            );

            return redirect()
                ->route('ingresos.detalle', $idIngreso)
                ->with('success', 'Servicio retirado correctamente.');
        }

        return redirect()
            ->route('ingresos.detalle', $idIngreso)
            ->with('error', 'Servicio no retirado: el ingreso ya no está activo.');
    }
}
