<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarCamillaRequest;
use App\Http\Requests\InsertarCamillaRequest;
use App\Models\Bitacora;
use App\Models\Camilla;
use App\Models\Sala;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CamillaController extends Controller
{
    public function index(): View
    {
        $datos = [
            'camillas' => Camilla::mostrarTodos(),
            'salas' => Sala::mostrarTodos(),
            'estados' => Camilla::ESTADOS,
        ];

        return view('camillas.index', $datos);
    }

    public function insertarCamilla(
        InsertarCamillaRequest $request
    ): RedirectResponse {
        $camilla = Camilla::insertar(
            $request->validated()
        );

        Bitacora::registrar(
            Bitacora::CREADO,
            'CAMILLAS',
            $camilla->getKey(),
            'Camilla registrada: ' . $camilla->codigo . '.'
        );

        return redirect()
            ->route('camillas')
            ->with('success', 'Camilla registrada correctamente.');
    }

    public function buscarCamillaXId(int $id): JsonResponse
    {
        $camilla = Camilla::buscarCamillaXId($id);

        if (!$camilla) {
            return response()->json(
                ['message' => 'Camilla no encontrada.'],
                404
            );
        }

        return response()->json($camilla);
    }

    /**
     * Camillas disponibles (opcionalmente de un tipo de sala), para los
     * selectores de ingreso y traslado.
     */
    public function disponibles(Request $request): JsonResponse
    {
        $idTipoSala = $request->integer('id_tipo_sala') ?: null;

        return response()->json(
            Camilla::mostrarDisponibles($idTipoSala)
        );
    }

    public function actualizarCamilla(
        ActualizarCamillaRequest $request,
        Camilla $camilla
    ): RedirectResponse {
        if (
            Camilla::actualizar(
                $request->validated(),
                $camilla->getKey()
            )
        ) {
            Bitacora::registrar(
                Bitacora::ACTUALIZADO,
                'CAMILLAS',
                $camilla->getKey(),
                'Camilla actualizada: ' . $camilla->codigo . '.'
            );

            return redirect()
                ->route('camillas')
                ->with('success', 'Camilla actualizada correctamente.');
        }

        return redirect()
            ->route('camillas')
            ->with('error', 'Camilla no actualizada.');
    }

    public function eliminarCamilla(
        Camilla $camilla
    ): RedirectResponse {
        $id = $camilla->getKey();
        $nombre = $camilla->codigo;

        try {
            if (Camilla::eliminar($id)) {
                Bitacora::registrar(
                    Bitacora::ELIMINADO,
                    'CAMILLAS',
                    $id,
                    'Camilla eliminada: ' . $nombre . '.'
                );

                return redirect()
                    ->route('camillas')
                    ->with('success', 'Camilla eliminada correctamente.');
            }
        } catch (QueryException $e) {
            return redirect()
                ->route('camillas')
                ->with('error', 'No se puede eliminar la camilla: está en uso.');
        }

        return redirect()
            ->route('camillas')
            ->with('error', 'No se puede eliminar la camilla: tiene historial de ingresos.');
    }
}
