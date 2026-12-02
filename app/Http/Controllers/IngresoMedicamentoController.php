<?php

namespace App\Http\Controllers;

use App\Http\Requests\InsertarIngresoMedicamentoRequest;
use App\Models\Bitacora;
use App\Models\IngresoMedicamento;
use App\Services\IngresoService;
use Illuminate\Http\RedirectResponse;

class IngresoMedicamentoController extends Controller
{
    public function __construct(private readonly IngresoService $servicio)
    {
    }

    public function insertarIngresoMedicamento(
        InsertarIngresoMedicamentoRequest $request
    ): RedirectResponse {
        $registro = $this->servicio->registrarMedicamento(
            $request->validated()
        );

        Bitacora::registrar(
            Bitacora::CREADO,
            'INGRESO_MEDICAMENTOS',
            $registro->getKey(),
            'Medicamento registrado en el ingreso ' . $registro->ingreso?->numero_ingreso . '.'
        );

        return redirect()
            ->route('ingresos.detalle', $registro->id_ingreso)
            ->with('success', 'Medicamento registrado correctamente.');
    }

    /**
     * Solo quien registró el medicamento puede retirarlo, mientras tenga
     * relación asistencial activa con el paciente y el ingreso siga activo.
     */
    public function eliminarIngresoMedicamento(
        IngresoMedicamento $ingresoMedicamento
    ): RedirectResponse {
        $ingresoMedicamento->loadMissing('ingreso');
        $ingreso = $ingresoMedicamento->ingreso;

        if (
            !$this->puedeModificarAntecedente(
                $ingreso?->id_paciente,
                $ingresoMedicamento->id_usuario_creacion
            )
        ) {
            return redirect()
                ->route('ingresos.detalle', $ingresoMedicamento->id_ingreso)
                ->with('error', 'Solo quien registró el medicamento puede retirarlo.');
        }

        $id = $ingresoMedicamento->getKey();
        $idIngreso = $ingresoMedicamento->id_ingreso;
        $numero = $ingreso?->numero_ingreso;

        if ($this->servicio->retirarMedicamento($ingresoMedicamento)) {
            Bitacora::registrar(
                Bitacora::ELIMINADO,
                'INGRESO_MEDICAMENTOS',
                $id,
                'Medicamento retirado del ingreso ' . $numero . '.'
            );

            return redirect()
                ->route('ingresos.detalle', $idIngreso)
                ->with('success', 'Medicamento retirado correctamente.');
        }

        return redirect()
            ->route('ingresos.detalle', $idIngreso)
            ->with('error', 'Medicamento no retirado: el ingreso ya no está activo.');
    }
}
