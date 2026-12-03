<?php

namespace App\Http\Controllers;

use App\Services\ExportacionCsv;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportacionController extends Controller
{
    /**
     * Descarga el listado completo de un módulo en CSV. Cada rol exporta solo lo
     * que ya ve en pantalla (ver ExportacionCsv) y la descarga queda en la bitácora.
     */
    public function csv(string $modulo, ExportacionCsv $exportacion): StreamedResponse
    {
        $usuario = $this->usuarioActual();

        abort_unless($exportacion->existe($modulo), 404);
        abort_unless($usuario && $exportacion->permitido($modulo, $usuario), 403);

        $exportacion->registrarEnBitacora($modulo, $exportacion->total($modulo, $usuario));

        return $exportacion->descargar($modulo, $usuario);
    }
}
