<?php

namespace Database\Seeders;

use App\Models\Servicio;
use App\Models\TipoSala;
use Illuminate\Database\Seeder;

class TipoSalaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Cada tipo de sala se liga al servicio que contiene su tarifa por día
     * (los crea ServicioHospitalarioSeeder).
     */
    public function run(): void
    {
        $tipos = [
            [
                'nombre' => 'Emergencias y observación',
                'descripcion' => 'Área de atención inmediata y observación de pacientes.',
                'servicio' => 'Estadía: Emergencias y observación',
                'es_emergencia' => true,
            ],
            [
                'nombre' => 'Hospitalización general',
                'descripcion' => 'Sala común para pacientes hospitalizados.',
                'servicio' => 'Estadía: Hospitalización general',
                'es_emergencia' => false,
            ],
            [
                'nombre' => 'Habitación privada',
                'descripcion' => 'Habitación individual para un paciente.',
                'servicio' => 'Estadía: Habitación privada',
                'es_emergencia' => false,
            ],
            [
                'nombre' => 'Cuidados intensivos',
                'descripcion' => 'Unidad de cuidados intensivos con vigilancia continua.',
                'servicio' => 'Estadía: Cuidados intensivos',
                'es_emergencia' => false,
            ],
        ];

        foreach ($tipos as $tipo) {
            TipoSala::updateOrCreate(
                ['nombre' => $tipo['nombre']],
                [
                    'descripcion' => $tipo['descripcion'],
                    'id_servicio' => Servicio::where('servicio', $tipo['servicio'])->value('id'),
                    'es_emergencia' => $tipo['es_emergencia'],
                ]
            );
        }
    }
}
