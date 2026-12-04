<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Términos y condiciones de uso del sistema. Es una página pública (no requiere sesión)
 * para poder abrirla desde el correo de bienvenida, desde el formulario de cambio de
 * contraseña y desde el menú del usuario; siempre se abre en otra pestaña.
 *
 * Al cambiar el texto de la vista, suba VERSION: la aceptación queda registrada en la
 * bitácora junto con la versión que la persona aceptó.
 */
class TerminosController extends Controller
{
    public const VERSION = '1.0';

    public const VIGENTE_DESDE = 'diciembre de 2026';

    public function index(): View
    {
        return view('terminos.index', [
            'version' => self::VERSION,
            'vigenteDesde' => self::VIGENTE_DESDE,
        ]);
    }
}
