<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\View as Vistas;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard del rol del usuario. La página solo trae el marcado; los datos
     * los pide el JS a datos() y todo el cálculo se hace allí.
     */
    public function index(DashboardService $servicio): View
    {
        $usuario = $this->usuarioActual();
        $rol = Str::of($usuario?->rol?->rol ?? '')->ascii()->lower()->toString();

        $vista = 'dashboards.' . $rol;

        if (!$servicio->disponiblePara($usuario) || !Vistas::exists($vista)) {
            return view('dashboards.pendiente', compact('rol'));
        }

        return view($vista, ['nombreUsuario' => trim(($usuario->nombres ?? '') . ' ' . ($usuario->apellidos ?? ''))]);
    }

    /**
     * Series y totales del dashboard del rol, tal como los leen las vistas SQL.
     */
    public function datos(DashboardService $servicio): JsonResponse
    {
        return response()
            ->json($servicio->datos($this->usuarioActual()))
            ->header('Cache-Control', 'no-store');
    }
}
