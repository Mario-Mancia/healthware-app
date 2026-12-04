<?php

namespace App\Mail;

use App\Models\Pago;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Confirmación del pago de una factura para el paciente. Solo cifras de
 * cobro: no incluye diagnósticos ni datos clínicos.
 */
class PagoRecibidoMail extends Mailable
{
    public function __construct(public Pago $pago)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pago recibido: factura ' . $this->pago->factura?->numero_factura
        );
    }

    public function content(): Content
    {
        return new Content(view: 'correos.pago');
    }
}
