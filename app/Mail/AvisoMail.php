<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Aviso breve para el personal: alertas muy urgentes (por ejemplo una emergencia)
 * y avisos de seguridad de la cuenta. Nunca lleva datos clínicos: solo lo
 * necesario para que la persona entre al sistema a revisar.
 */
class AvisoMail extends Mailable
{
    /**
     * @param  array<int, string>  $parrafos
     */
    public function __construct(
        public string $asunto,
        public string $nombre,
        public string $titulo,
        public array $parrafos,
        public ?string $enlace = null,
        public string $textoEnlace = 'Abrir HealthWare',
        public bool $urgente = true
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->asunto);
    }

    public function content(): Content
    {
        return new Content(view: 'correos.aviso');
    }
}
