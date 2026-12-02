<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarTipoSalaRequest;
use App\Http\Requests\InsertarTipoSalaRequest;
use App\Models\Bitacora;
use App\Models\TipoSala;
use App\Models\Servicio;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TipoSalaController extends Controller
{
    public function index(): View
    {
        $datos = [
            'tiposSala' => TipoSala::mostrarTodos(),
            'servicios' => Servicio::orderBy('servicio')->get(),
        ];

        return view('tipos_sala.index', $datos);
    }

    public function insertarTipoSala(
        InsertarTipoSalaRequest $request
    ): RedirectResponse {
        $tipoSala = TipoSala::insertar(
            $request->validated()
        );

        Bitacora::registrar(
            Bitacora::CREADO,
            'TIPOS_SALA',
            $tipoSala->getKey(),
            'Tipo de sala registrado: ' . $tipoSala->nombre . '.'
        );

        return redirect()
            ->route('tipos_sala')
            ->with('success', 'Tipo de sala registrado correctamente.');
    }

    public function buscarTipoSalaXId(int $id): JsonResponse
    {
        $tipoSala = TipoSala::buscarTipoSalaXId($id);

        if (!$tipoSala) {
            return response()->json(
                ['message' => 'Tipo de sala no encontrado.'],
                404
            );
        }

        return response()->json($tipoSala);
    }

    public function actualizarTipoSala(
        ActualizarTipoSalaRequest $request,
        TipoSala $tipoSala
    ): RedirectResponse {
        if (
            TipoSala::actualizar(
                $request->validated(),
                $tipoSala->getKey()
            )
        ) {
            Bitacora::registrar(
                Bitacora::ACTUALIZADO,
                'TIPOS_SALA',
                $tipoSala->getKey(),
                'Tipo de sala actualizado: ' . $tipoSala->nombre . '.'
            );

            return redirect()
                ->route('tipos_sala')
                ->with('success', 'Tipo de sala actualizado correctamente.');
        }

        return redirect()
            ->route('tipos_sala')
            ->with('error', 'Tipo de sala no actualizado.');
    }

    public function eliminarTipoSala(
        TipoSala $tipoSala
    ): RedirectResponse {
        $id = $tipoSala->getKey();
        $nombre = $tipoSala->nombre;

        try {
            if (TipoSala::eliminar($id)) {
                Bitacora::registrar(
                    Bitacora::ELIMINADO,
                    'TIPOS_SALA',
                    $id,
                    'Tipo de sala eliminado: ' . $nombre . '.'
                );

                return redirect()
                    ->route('tipos_sala')
                    ->with('success', 'Tipo de sala eliminado correctamente.');
            }
        } catch (QueryException $e) {
            return redirect()
                ->route('tipos_sala')
                ->with('error', 'No se puede eliminar el tipo de sala: está en uso.');
        }

        return redirect()
            ->route('tipos_sala')
            ->with('error', 'No se puede eliminar el tipo de sala: tiene salas asociadas.');
    }
}
