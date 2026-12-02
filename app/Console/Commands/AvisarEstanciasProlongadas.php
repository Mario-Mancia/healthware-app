<?php

namespace App\Console\Commands;

use App\Services\ResumenEstanciasService;
use Illuminate\Console\Command;

class AvisarEstanciasProlongadas extends Command
{
    protected $signature = 'ingresos:estancias-prolongadas';

    protected $description = 'Avisa, en una sola notificación diaria, de los ingresos activos con estancia prolongada';

    public function handle(ResumenEstanciasService $servicio): int
    {
        $resultado = $servicio->enviar();

        $this->info(
            'Ingresos con estancia prolongada: ' . $resultado['ingresos']
            . ' · Usuarios avisados: ' . $resultado['destinatarios']
        );

        return self::SUCCESS;
    }
}
