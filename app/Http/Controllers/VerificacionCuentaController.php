<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\Usuario;
use App\Services\CorreosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Verificación del correo de una cuenta nueva. El enlace llega por correo, es
 * firmado y vence a las 48 horas; no requiere sesión. Después de verificar, la
 * persona entra con la contraseña temporal y el sistema le pide cambiarla.
 */
class VerificacionCuentaController extends Controller
{
    public function verificar(Request $request, int $usuario, string $huella): RedirectResponse
    {
        $cuenta = Usuario::query()->find($usuario);

        $valido = $request->hasValidSignature()
            && $cuenta
            && hash_equals(CorreosService::huellaDeCorreo($cuenta->correo), $huella);

        if (!$valido) {
            return redirect()
                ->route('login')
                ->with('error', 'El enlace de verificación no es válido o ya venció. Pida al administrador que le reenvíe el correo.');
        }

        if ($cuenta->verificacion_cuenta === Usuario::VERIFICACION_VERIFICADA) {
            return redirect()
                ->route('login')
                ->with('success', 'Su cuenta ya estaba verificada. Inicie sesión con su contraseña.');
        }

        if ($cuenta->verificacion_cuenta !== Usuario::VERIFICACION_PENDIENTE) {
            return redirect()
                ->route('login')
                ->with('error', 'Esta cuenta no necesita verificación.');
        }

        $cuenta->forceFill(['verificacion_cuenta' => Usuario::VERIFICACION_VERIFICADA])->save();

        Bitacora::registrar(
            Bitacora::ACTUALIZADO,
            'USUARIOS',
            $cuenta->getKey(),
            'Cuenta verificada por correo: ' . $cuenta->correo,
            trim($cuenta->nombres . ' ' . $cuenta->apellidos)
        );

        return redirect()
            ->route('login')
            ->with('success', 'Correo verificado. Inicie sesión con la contraseña temporal que recibió; el sistema le pedirá cambiarla.');
    }
}
