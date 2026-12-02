<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Se dio el alta a un ingreso (la orden de cobro ya quedó generada). Lleva solo identificadores
 * (y los códigos de camilla, si aplica); $idActor es quien hizo la operación.
 *
 * Se despacha cuando la transacción que lo originó se confirma, para no
 * avisar de acciones que finalmente se revirtieron.
 */
class AltaHospitalariaRegistrada implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public int $idIngreso, public ?int $idActor)
    {
    }
}
