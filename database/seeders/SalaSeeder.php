<?php

namespace Database\Seeders;

use App\Models\Camilla;
use App\Models\Sala;
use App\Models\TipoSala;
use Illuminate\Database\Seeder;

class SalaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Salas de ejemplo con sus camillas. El código de cada camilla es el de
     * su sala más una letra (HG-101-A).
     */
    public function run(): void
    {
        $salas = [
            ['tipo' => 'Emergencias y observación', 'codigo' => 'EME-01', 'nombre' => 'Sala de emergencias', 'ubicacion' => 'Planta baja', 'camillas' => 4],
            ['tipo' => 'Hospitalización general', 'codigo' => 'HG-101', 'nombre' => 'Hospitalización 101', 'ubicacion' => 'Primer piso', 'camillas' => 4],
            ['tipo' => 'Hospitalización general', 'codigo' => 'HG-102', 'nombre' => 'Hospitalización 102', 'ubicacion' => 'Primer piso', 'camillas' => 4],
            ['tipo' => 'Habitación privada', 'codigo' => 'HP-201', 'nombre' => 'Habitación privada 201', 'ubicacion' => 'Segundo piso', 'camillas' => 1],
            ['tipo' => 'Habitación privada', 'codigo' => 'HP-202', 'nombre' => 'Habitación privada 202', 'ubicacion' => 'Segundo piso', 'camillas' => 1],
            ['tipo' => 'Habitación privada', 'codigo' => 'HP-203', 'nombre' => 'Habitación privada 203', 'ubicacion' => 'Segundo piso', 'camillas' => 1],
            ['tipo' => 'Cuidados intensivos', 'codigo' => 'UCI-01', 'nombre' => 'Unidad de cuidados intensivos', 'ubicacion' => 'Tercer piso', 'camillas' => 3],
        ];

        foreach ($salas as $datos) {
            $sala = Sala::updateOrCreate(
                ['codigo' => $datos['codigo']],
                [
                    'id_tipo_sala' => TipoSala::where('nombre', $datos['tipo'])->value('id'),
                    'nombre' => $datos['nombre'],
                    'ubicacion' => $datos['ubicacion'],
                    'activa' => true,
                ]
            );

            foreach (range(1, $datos['camillas']) as $numero) {
                Camilla::firstOrCreate(
                    ['codigo' => $datos['codigo'] . '-' . chr(64 + $numero)],
                    [
                        'id_sala' => $sala->getKey(),
                        'estado' => Camilla::ESTADO_DISPONIBLE,
                    ]
                );
            }
        }
    }
}
