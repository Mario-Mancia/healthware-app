<?php

namespace App\Services;

use App\Mail\AvisoMail;
use App\Mail\CredencialesCuentaMail;
use App\Mail\PagoRecibidoMail;
use App\Models\Pago;
use App\Models\Usuario;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

/**
 * Único punto de salida de los correos de HealthWare (se configuran en el .env:
 * MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD…).
 *
 * Un fallo al enviar (sin internet, contraseña de aplicación incorrecta) se
 * reporta en el registro de Laravel y devuelve false: nunca interrumpe la
 * operación que lo originó (crear un usuario, cobrar una factura…).
 *
 *  - Credenciales y verificación de cuentas creadas desde el sistema.
 *  - Avisos muy urgentes y de seguridad al personal.
 *  - Confirmación de pago al paciente (solo si tiene un correo válido).
 *
 * Las cuentas creadas por seeders (verificacion_cuenta = omitida) y las que aún
 * no verificaron su correo no reciben avisos: solo se escribe a direcciones
 * comprobadas.
 */
class CorreosService
{
    /** Vigencia del enlace de verificación. */
    public const HORAS_VIGENCIA_ENLACE = 48;

    public const CUENTA_NUEVA = 'nueva';
    public const CUENTA_REENVIO = 'reenvio';
    public const CUENTA_RESTABLECIDA = 'restablecida';
    public const CUENTA_CORREO = 'correo';

    /**
     * Formato de correo válido y con dominio (algo@dominio.ext).
     */
    public static function direccionValida(?string $correo): bool
    {
        $correo = trim((string) $correo);

        return $correo !== ''
            && filter_var($correo, FILTER_VALIDATE_EMAIL) !== false
            && str_contains(Str::after($correo, '@'), '.');
    }

    /**
     * Enlace firmado para verificar el correo de la cuenta. Vence a las 48 horas
     * y deja de servir si el correo de la cuenta cambia.
     */
    public static function enlaceDeVerificacion(Usuario $usuario): string
    {
        return static::conRaiz(fn () => URL::temporarySignedRoute(
            'cuenta.verificar',
            now()->addHours(self::HORAS_VIGENCIA_ENLACE),
            [
                'usuario' => $usuario->getKey(),
                'huella' => static::huellaDeCorreo($usuario->correo),
            ]
        ));
    }

    /**
     * Dirección absoluta de una ruta para usar dentro de un correo. Si el .env define
     * MAIL_URL_ENLACES (por ejemplo http://192.168.1.20:8000) se usa esa dirección, para que
     * quien lee el correo en otro equipo pueda abrir el enlace; si no, la del navegador actual.
     *
     * @param  array<string, mixed>  $parametros
     */
    public static function ruta(string $nombre, array $parametros = []): string
    {
        return static::conRaiz(fn () => route($nombre, $parametros));
    }

    private static function conRaiz(callable $generar): string
    {
        $raiz = trim((string) config('mail.url_enlaces'));

        if ($raiz === '') {
            return $generar();
        }

        URL::forceRootUrl($raiz);

        try {
            return $generar();
        } finally {
            URL::forceRootUrl(null);
        }
    }

    public static function huellaDeCorreo(?string $correo): string
    {
        return sha1(Str::lower(trim((string) $correo)));
    }

    /**
     * Correo con el enlace de verificación y, si se indica, la contraseña
     * temporal de un solo uso. Si la cuenta ya está verificada no lleva enlace.
     */
    public static function credenciales(Usuario $usuario, ?string $contrasenhaTemporal, string $motivo): bool
    {
        $usuario->loadMissing('rol');

        $enlace = $usuario->verificacionPendiente()
            ? static::enlaceDeVerificacion($usuario)
            : null;

        return static::enviar(
            (string) $usuario->correo,
            new CredencialesCuentaMail($usuario, $contrasenhaTemporal, $enlace, $motivo)
        );
    }

    /**
     * Aviso a usuarios con correo verificado. Devuelve a cuántos se envió.
     *
     * @param  iterable<Usuario>  $usuarios
     * @param  array<int, string>  $parrafos
     */
    public static function avisar(
        iterable $usuarios,
        string $asunto,
        string $titulo,
        array $parrafos,
        ?string $enlace = null,
        string $textoEnlace = 'Abrir HealthWare',
        bool $urgente = true
    ): int {
        $enviados = 0;
        $vistos = [];

        foreach ($usuarios as $usuario) {
            $clave = Str::lower(trim((string) $usuario->correo));

            if (!$usuario->recibeCorreos() || isset($vistos[$clave])) {
                continue;
            }

            $vistos[$clave] = true;

            $enviado = static::enviar(
                (string) $usuario->correo,
                new AvisoMail($asunto, (string) $usuario->nombres, $titulo, $parrafos, $enlace, $textoEnlace, $urgente)
            );

            if ($enviado) {
                $enviados++;
            }
        }

        return $enviados;
    }

    /**
     * Aviso a una dirección concreta (por ejemplo el correo anterior de una cuenta).
     *
     * @param  array<int, string>  $parrafos
     */
    public static function avisarDireccion(
        string $correo,
        string $nombre,
        string $asunto,
        string $titulo,
        array $parrafos,
        bool $urgente = true
    ): bool {
        return static::enviar($correo, new AvisoMail($asunto, $nombre, $titulo, $parrafos, null, '', $urgente));
    }

    /**
     * Confirmación de un pago aprobado, solo si el paciente tiene un correo válido.
     */
    public static function pagoRecibido(Pago $pago): bool
    {
        $pago->loadMissing('factura.paciente');

        $correo = $pago->factura?->paciente?->correo;

        if (!static::direccionValida($correo)) {
            return false;
        }

        return static::enviar((string) $correo, new PagoRecibidoMail($pago));
    }

    private static function enviar(string $correo, Mailable $mensaje): bool
    {
        if (!static::direccionValida($correo)) {
            return false;
        }

        try {
            Mail::to(trim($correo))->send($mensaje);

            return true;
        } catch (Throwable $error) {
            report($error);

            return false;
        }
    }
}
