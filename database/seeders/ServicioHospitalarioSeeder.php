<?php

namespace Database\Seeders;

use App\Models\Servicio;
use Illuminate\Database\Seeder;

class ServicioHospitalarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Servicios propios de la hospitalización: las tarifas por día de cada
     * tipo de sala (ver TipoSalaSeeder) y procedimientos frecuentes durante
     * un ingreso. Se pueden repetir sin duplicar registros.
     */
    public function run(): void
    {
        $servicios = [
            // Tarifas por día de estadía
            [
                'servicio' => 'Estadía: Emergencias y observación',
                'descripcion' => 'Tarifa por día en el área de emergencias u observación.',
                'precio' => 45.00,
            ],
            [
                'servicio' => 'Estadía: Hospitalización general',
                'descripcion' => 'Tarifa por día en sala de hospitalización general.',
                'precio' => 60.00,
            ],
            [
                'servicio' => 'Estadía: Habitación privada',
                'descripcion' => 'Tarifa por día en habitación privada.',
                'precio' => 120.00,
            ],
            [
                'servicio' => 'Estadía: Cuidados intensivos',
                'descripcion' => 'Tarifa por día en la unidad de cuidados intensivos.',
                'precio' => 350.00,
            ],

            // Procedimientos durante el ingreso
            [
                'servicio' => 'Atención de emergencia',
                'descripcion' => 'Atención inicial y estabilización del paciente en emergencias.',
                'precio' => 40.00,
            ],
            [
                'servicio' => 'Canalización de vía periférica',
                'descripcion' => 'Colocación de vía venosa periférica.',
                'precio' => 10.00,
            ],
            [
                'servicio' => 'Sutura de herida',
                'descripcion' => 'Limpieza y cierre de heridas con sutura.',
                'precio' => 35.00,
            ],
            [
                'servicio' => 'Nebulización',
                'descripcion' => 'Terapia respiratoria con nebulizador.',
                'precio' => 12.00,
            ],
            [
                'servicio' => 'Oxigenoterapia (por día)',
                'descripcion' => 'Administración continua de oxígeno suplementario.',
                'precio' => 25.00,
            ],
            [
                'servicio' => 'Radiografía',
                'descripcion' => 'Estudio de imagen por rayos X.',
                'precio' => 28.00,
            ],
        ];

        foreach ($servicios as $servicio) {
            Servicio::updateOrCreate(
                ['servicio' => $servicio['servicio']],
                [
                    'descripcion' => $servicio['descripcion'],
                    'precio' => $servicio['precio'],
                ]
            );
        }
    }
}
