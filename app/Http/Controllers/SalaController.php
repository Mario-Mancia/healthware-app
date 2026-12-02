<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarSalaRequest;
use App\Http\Requests\InsertarSalaRequest;
use App\Models\Bitacora;
use App\Models\Sala;
use App\Models\TipoSala;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SalaController extends Controller
{
    public function index(): View
    {
        $datos = [
            'salas' => Sala::mostrarTodos(),
            'tiposSala' => TipoSala::mostrarTodos(),
        ];

        return view('salas.index', $datos);
    }

    public function insertarSala(
        InsertarSalaRequest $request
    ): RedirectResponse {
        $sala = Sala::insertar(
            $request->validated()
        );

        Bitacora::registrar(
            Bitacora::CREADO,
            'SALAS',
            $sala->getKey(),
            'Sala registrada: ' . $sala->nombre . '.'
        );

        return redirect()
            ->route('salas')
            ->with('success', 'Sala registrada correctamente.');
    }

    public function buscarSalaXId(int $id): JsonResponse
    {
        $sala = Sala::buscarSalaXId($id);

        if (!$sala) {
            return response()->json(
                ['message' => 'Sala no encontrada.'],
                404
            );
        }

        return response()->json($sala);
    }

    public function actualizarSala(
        ActualizarSalaRequest $request,
        Sala $sala
    ): RedirectResponse {
        if (
            Sala::actualizar(
                $request->validated(),
                $sala->getKey()
            )
        ) {
            Bitacora::registrar(
                Bitacora::ACTUALIZADO,
                'SALAS',
                $sala->getKey(),
                'Sala actualizada: ' . $sala->nombre . '.'
            );

            return redirect()
                ->route('salas')
                ->with('success', 'Sala actualizada correctamente.');
        }

        return redirect()
            ->route('salas')
            ->with('error', 'Sala no actualizada.');
    }

    public function eliminarSala(
        Sala $sala
    ): RedirectResponse {
        $id = $sala->getKey();
        $nombre = $sala->nombre;

        try {
            if (Sala::eliminar($id)) {
                Bitacora::registrar(
                    Bitacora::ELIMINADO,
                    'SALAS',
                    $id,
                    'Sala eliminada: ' . $nombre . '.'
                );

                return redirect()
                    ->route('salas')
                    ->with('success', 'Sala eliminada correctamente.');
            }
        } catch (QueryException $e) {
            return redirect()
                ->route('salas')
                ->with('error', 'No se puede eliminar la sala: está en uso.');
        }

        return redirect()
            ->route('salas')
            ->with('error', 'No se puede eliminar la sala: tiene camillas asociadas.');
    }
}
