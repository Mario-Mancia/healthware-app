<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarUsuarioRequest;
use App\Http\Requests\InsertarUsuarioRequest;
use App\Models\Bitacora;
use App\Models\Especialidad;
use App\Models\Estado;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\CorreosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    /**
     * Muestra todos los usuarios registrados.
     */
    public function index(): View
    {
        $datos = [
            'usuarios' => Usuario::mostrarTodos()->load('doctor.especialidad'),
            'roles' => Rol::mostrarTodos(),
            'estados' => Estado::mostrarTodos(),
            'especialidades' => Especialidad::mostrarTodos(),
        ];

        return view('usuarios.index', $datos);
    }

    /**
     * Inserta un nuevo usuario. Si su rol es Médico, en la misma transacción
     * se registran los datos del doctor.
     */
    public function insertarUsuario(
        InsertarUsuarioRequest $request
    ): RedirectResponse | JsonResponse {
        // La contraseña la define el administrador: el usuario debe cambiarla al entrar y debe
        // verificar su correo con el enlace que recibe junto a ella.
        $datosUsuario = $request->validated();
        $contrasenhaTemporal = (string) ($datosUsuario['contrasenha'] ?? '');

        $usuario = Usuario::insertar(
            $datosUsuario + [
                'debe_cambiar_contrasenha' => true,
                'verificacion_cuenta' => Usuario::VERIFICACION_PENDIENTE,
            ]
        );

        Bitacora::registrar(
            Bitacora::CREADO,
            'USUARIOS',
            $usuario->getKey(),
            'Usuario creado correctamente: '
            . trim($usuario->nombres . ' ' . $usuario->apellidos)
            . ' (' . $usuario->correo . ')'
            . ($usuario->doctor ? '. Licencia: ' . $usuario->doctor->numero_licencia : '')
        );

        $correoEnviado = CorreosService::credenciales($usuario, $contrasenhaTemporal, CorreosService::CUENTA_NUEVA);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Usuario creado correctamente',
                'usuario' => $usuario,
                'correo_enviado' => $correoEnviado,
            ], 201);
        }

        return redirect()
            ->route('usuarios')
            ->with(
                $correoEnviado ? 'success' : 'warning',
                $correoEnviado
                    ? 'Usuario creado correctamente. Se envió el correo de verificación a ' . $usuario->correo . '.'
                    : 'Usuario creado, pero no se pudo enviar el correo de verificación. Revise la configuración del correo y use «Reenviar correo» en la lista.'
            );
    }

    /**
     * Busca un usuario por su ID (incluye los datos del doctor si los tiene).
     */
    public function buscarUsuarioXId(int $id): JsonResponse
    {
        $usuario = Usuario::buscarUsuarioXId($id);

        if (!$usuario) {
            return response()->json(
                [
                    'message' => 'Usuario no encontrado.'
                ],
                404
            );
        }

        return response()->json($usuario->load('doctor')->makeVisible('salario')->setAttribute('es_principal', $usuario->esAdministradorPrincipal()));
    }

    /**
     * Actualiza un usuario existente (y sus datos de doctor si es médico).
     */
    public function actualizarUsuario(
        ActualizarUsuarioRequest $request,
        Usuario $usuario
    ): RedirectResponse | JsonResponse {
        $datos = $request->validated();

        // Si el administrador asigna una contraseña nueva, el usuario debe cambiarla al entrar.
        $contrasenhaNueva = !blank($datos['contrasenha'] ?? null) ? (string) $datos['contrasenha'] : null;

        if ($contrasenhaNueva !== null) {
            $datos['debe_cambiar_contrasenha'] = true;
        }

        // Si cambia el correo, la dirección nueva debe verificarse (también en cuentas de seeders).
        $cambiaCorreo = Str::lower(trim((string) ($datos['correo'] ?? $usuario->correo)))
            !== Str::lower(trim((string) $usuario->correo));

        // Principal: su correo es su identidad, no se cambia.
        if ($cambiaCorreo && $usuario->esAdministradorPrincipal()) {
            return $this->rechazar(
                $request,
                'El correo de la cuenta del administrador principal no se puede cambiar.'
            );
        }

        if ($cambiaCorreo) {
            $datos['verificacion_cuenta'] = Usuario::VERIFICACION_PENDIENTE;
        }

        // El monto del salario no se guarda en la bitácora: solo que cambió.
        $salarioAnterior = $usuario->salario === null ? null : round((float) $usuario->salario, 2);
        $salarioNuevo = blank($datos['salario'] ?? null) ? null : round((float) $datos['salario'], 2);
        $cambiaSalario = array_key_exists('salario', $datos) && $salarioAnterior !== $salarioNuevo;

        $cambiaRolOEstado =
            (int) $datos['id_rol'] !== (int) $usuario->id_rol ||
            (int) $datos['id_estado'] !== (int) $usuario->id_estado;

        if ($cambiaRolOEstado) {
            // Principal: rol y estado no se tocan.
            if ($usuario->esAdministradorPrincipal()) {
                return $this->rechazar(
                    $request,
                    'La cuenta del administrador principal no se puede desactivar ni cambiar de rol.'
                );
            }

            if ($usuario->getKey() === $this->usuarioActual()->getKey()) {
                return $this->rechazar(
                    $request,
                    'No puede cambiar su propio rol ni su estado.'
                );
            }

            if (Usuario::esUltimoAdministrador($usuario->getKey())) {
                return $this->rechazar(
                    $request,
                    'Debe existir al menos un administrador activo.'
                );
            }
        }

        if (
            Usuario::actualizar(
                $datos,
                $usuario->getKey()
            )
        ) {
            Bitacora::registrar(
                Bitacora::ACTUALIZADO,
                'USUARIOS',
                $usuario->getKey(),
                ($cambiaSalario ? 'Usuario actualizado correctamente (incluye cambio de salario): ' : 'Usuario actualizado correctamente: ')
                . trim($usuario->nombres . ' ' . $usuario->apellidos)
                . ' (' . $usuario->correo . ')'
            );

            $correoEnviado = $this->correosDeCuenta($usuario, $contrasenhaNueva, $cambiaCorreo);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Usuario actualizado correctamente',
                    'usuario' => $usuario->refresh()->load(['rol', 'estado', 'doctor']),
                ]);
            }

            return redirect()
                ->route('usuarios')
                ->with(
                    $correoEnviado === false ? 'warning' : 'success',
                    $correoEnviado === false
                        ? 'Usuario actualizado, pero no se pudo enviar el correo. Revise la configuración del correo e inténtelo de nuevo.'
                        : 'Usuario actualizado correctamente' . ($correoEnviado ? '. Se envió un correo a ' . $usuario->correo . '.' : '')
                );
        }

        return redirect()
            ->route('usuarios')
            ->with(
                'error',
                'Usuario no actualizado'
            );
    }

    /**
     * Elimina un usuario existente (eliminación lógica).
     */
    public function eliminarUsuario(
        Request $request,
        Usuario $usuario
    ): RedirectResponse | JsonResponse
    {
        if ($usuario->getKey() === $this->usuarioActual()->getKey()) {
            return $this->rechazar($request, $usuario->esAdministradorPrincipal() ? 'La cuenta del administrador principal no se puede eliminar.' : 'No puede eliminar su propio usuario.');
        }

        // Principal: no se elimina (ni siquiera otro administrador).
        if ($usuario->esAdministradorPrincipal()) {
            return $this->rechazar($request, 'La cuenta del administrador principal no se puede eliminar.');
        }

        if (Usuario::esUltimoAdministrador($usuario->getKey())) {
            return $this->rechazar($request, 'Debe existir al menos un administrador activo.');
        }

        $registroId = $usuario->getKey();

        $descripcion = 'Usuario eliminado correctamente: '
            . trim($usuario->nombres . ' ' . $usuario->apellidos)
            . ' (' . $usuario->correo . ')';

        if (Usuario::eliminar($registroId)) {
            Bitacora::registrar(
                Bitacora::ELIMINADO,
                'USUARIOS',
                $registroId,
                $descripcion
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Usuario eliminado correctamente',
                    'id' => $registroId,
                ]);
            }

            return redirect()
                ->route('usuarios')
                ->with('success', 'Usuario eliminado correctamente');
        }

        return redirect()
            ->route('usuarios')
            ->with(
                'error',
                'Usuario no eliminado'
            );
    }

    /**
     * Respuesta cuando una acción sobre un usuario no está permitida.
     */
    private function rechazar(Request $request, string $mensaje): RedirectResponse | JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $mensaje], 422);
        }

        return redirect()
            ->route('usuarios')
            ->with('error', $mensaje);
    }

    /**
     * Reenvía el correo de verificación de una cuenta que aún no la completó. La contraseña
     * anterior no se guarda en claro, así que se genera una temporal nueva (de un solo uso)
     * que viaja en el mismo correo; no se muestra en pantalla.
     */
    public function reenviarCredenciales(Usuario $usuario): RedirectResponse
    {
        if (!$usuario->verificacionPendiente() || $usuario->id_estado === Usuario::ESTADO_ELIMINADO) {
            return redirect()
                ->route('usuarios')
                ->with('error', 'Solo se puede reenviar el correo a cuentas que aún no verificaron su correo.');
        }

        $contrasenhaTemporal = Usuario::generarContrasenhaTemporal();

        $usuario->forceFill([
            'contrasenha' => $contrasenhaTemporal,
            'debe_cambiar_contrasenha' => true,
        ])->save();

        Bitacora::registrar(
            Bitacora::ACTUALIZADO,
            'USUARIOS',
            $usuario->getKey(),
            'Correo de verificación reenviado a ' . $usuario->correo . ' con una contraseña temporal nueva.'
        );

        $enviado = CorreosService::credenciales($usuario, $contrasenhaTemporal, CorreosService::CUENTA_REENVIO);

        return redirect()
            ->route('usuarios')
            ->with(
                $enviado ? 'success' : 'warning',
                $enviado
                    ? 'Se reenvió el correo de verificación a ' . $usuario->correo . ' con una contraseña temporal nueva.'
                    : 'No se pudo enviar el correo. Revise la configuración del correo e inténtelo de nuevo.'
            );
    }

    /**
     * Correos al editar una cuenta. Devuelve null si no corresponde enviar nada, o si se envió.
     * Contraseña nueva: contraseña temporal (con el enlace si la cuenta sigue sin verificar).
     * Correo nuevo: enlace para verificar la dirección. Las cuentas de los seeders no reciben correos.
     */
    private function correosDeCuenta(Usuario $usuario, ?string $contrasenhaNueva, bool $cambiaCorreo): ?bool
    {
        $usuario->refresh();

        if (
            $usuario->verificacion_cuenta === Usuario::VERIFICACION_OMITIDA ||
            ($contrasenhaNueva === null && !$cambiaCorreo)
        ) {
            return null;
        }

        return CorreosService::credenciales(
            $usuario,
            $contrasenhaNueva,
            $contrasenhaNueva !== null ? CorreosService::CUENTA_RESTABLECIDA : CorreosService::CUENTA_CORREO
        );
    }
}
