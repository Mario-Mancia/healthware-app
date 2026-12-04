<?php

namespace App\Mail;

use App\Models\Usuario;
use App\Services\CorreosService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correo de alta de una cuenta: enlace para verificar el correo y, cuando
 * corresponde, la contraseña temporal de un solo uso (se debe cambiar al entrar).
 *
 * Motivos (CorreosService::CUENTA_*): nueva, reenvio, restablecida, correo.
 */
class CredencialesCuentaMail extends Mailable
{
    public function __construct(
        public Usuario $usuario,
        public ?string $contrasenhaTemporal,
        public ?string $enlaceVerificacion,
        public string $motivo
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: match ($this->motivo) {
                CorreosService::CUENTA_NUEVA => 'Bienvenido a HealthWare: verifique su cuenta',
                CorreosService::CUENTA_REENVIO => 'HealthWare: nuevas credenciales y verificación de su cuenta',
                CorreosService::CUENTA_RESTABLECIDA => 'HealthWare: su contraseña fue restablecida',
                default => 'HealthWare: verifique su nuevo correo',
            }
        );
    }

    public function content(): Content
    {
        return new Content(view: 'correos.credenciales');
    }
}
