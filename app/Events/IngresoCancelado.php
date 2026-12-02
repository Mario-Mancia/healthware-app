<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Se canceló un ingreso registrado por error. Lleva solo identificadores
 * (y los códigos de camilla, si aplica); $idActor es quien hizo la operación.
 *
 * Se despacha cuando la transacción que lo originó se confirma, para no
 * avisar de acciones que finalmente se revirtieron.
 */
class IngresoCancelado implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public int $idIngreso, public ?int $idActor)
    {
    }
}
