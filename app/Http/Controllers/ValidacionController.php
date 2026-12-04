<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Paciente;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Verificaciones en vivo mientras se llena un formulario: avisa si un valor
 * único (DUI, licencia, correo) ya está registrado antes de guardar. Es de
 * solo lectura y solo responde a los roles que pueden crear ese registro.
 */
class ValidacionController extends Controller
{
    /**
     * Campo verificable => roles que pueden consultarlo.
     */
    private const CAMPOS = [
        'paciente_identificacion' => [Usuario::ROL_ADMINISTRADOR, Usuario::ROL_RECEPCIONISTA],
        'doctor_dui' => [Usuario::ROL_ADMINISTRADOR],
        'doctor_licencia' => [Usuario::ROL_ADMINISTRADOR],
        'usuario_correo' => [Usuario::ROL_ADMINISTRADOR],
    ];

    /**
     * Indica si un valor único ya está en uso.
     *
     * Parámetros: campo, valor, ignorar (id del registro que se edita) y
     * ignorar_usuario (id del usuario dueño del doctor que se edita).
     */
    public function unico(Request $request): JsonResponse
    {
        $campo = (string) $request->query('campo', '');
        $valor = trim((string) $request->query('valor', ''));

        abort_unless(isset(self::CAMPOS[$campo]), 404);
        abort_unless($this->usuarioActual()?->tieneRol(...self::CAMPOS[$campo]), 403);

        if ($valor === '' || mb_strlen($valor) > 150) {
            return response()->json(['disponible' => true]);
        }

        $ignorar = $request->integer('ignorar') ?: null;
        $ignorarUsuario = $request->integer('ignorar_usuario') ?: null;

        $enUso = match ($campo) {
            'paciente_identificacion' => Paciente::existeIdentificacion($valor, $ignorar),
            'doctor_dui' => Doctor::existeDui($valor, $ignorar, $ignorarUsuario),
            'doctor_licencia' => Doctor::existeLicencia($valor, $ignorar, $ignorarUsuario),
            'usuario_correo' => Usuario::existeCorreo($valor, $ignorar),
        };

        return response()->json(['disponible' => !$enUso]);
    }
}
