<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Se trasladó a un paciente ingresado a otra camilla. Lleva solo identificadores
 * (y los códigos de camilla, si aplica); $idActor es quien hizo la operación.
 *
 * Se despacha cuando la transacción que lo originó se confirma, para no
 * avisar de acciones que finalmente se revirtieron.
 */
class IngresoTrasladado implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public int $idIngreso, public ?int $idActor, public string $camillaOrigen, public string $camillaDestino)
    {
    }
}
