<?php

namespace Database\Seeders;

use App\Models\Medicamento;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MedicamentoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $medicamentos = [
            [
                'nombre' => 'Paracetamol',
                'principio_activo' => 'Paracetamol',
                'presentacion' => 'Tableta',
                'concentracion' => '500 mg',
                'descripcion' => 'Analgésico y antipirético.',
                'precio' => 0.15,
            ],
            [
                'nombre' => 'Amoxicilina',
                'principio_activo' => 'Amoxicilina',
                'presentacion' => 'Cápsula',
                'concentracion' => '500 mg',
                'descripcion' => 'Antibiótico de amplio espectro.',
                'precio' => 0.45,
            ],
            [
                'nombre' => 'Ibuprofeno',
                'principio_activo' => 'Ibuprofeno',
                'presentacion' => 'Tableta',
                'concentracion' => '400 mg',
                'descripcion' => 'Analgésico, antiinflamatorio y antipirético.',
                'precio' => 0.20,
            ],
            [
                'nombre' => 'Omeprazol',
                'principio_activo' => 'Omeprazol',
                'presentacion' => 'Cápsula',
                'concentracion' => '20 mg',
                'descripcion' => 'Medicamento utilizado para reducir la producción de ácido gástrico.',
                'precio' => 0.30,
            ],
            [
                'nombre' => 'Loratadina',
                'principio_activo' => 'Loratadina',
                'presentacion' => 'Tableta',
                'concentracion' => '10 mg',
                'descripcion' => 'Antihistamínico utilizado para tratar síntomas de alergia.',
                'precio' => 0.25,
            ],
            [
                'nombre' => 'Losartán',
                'principio_activo' => 'Losartán potásico',
                'presentacion' => 'Tableta',
                'concentracion' => '50 mg',
                'descripcion' => 'Medicamento utilizado para el control de la presión arterial.',
                'precio' => 0.30,
            ],
            [
                'nombre' => 'Metformina',
                'principio_activo' => 'Metformina',
                'presentacion' => 'Tableta',
                'concentracion' => '850 mg',
                'descripcion' => 'Medicamento utilizado para el control de la glucosa en sangre.',
                'precio' => 0.20,
            ],
            [
                'nombre' => 'Salbutamol',
                'principio_activo' => 'Salbutamol',
                'presentacion' => 'Inhalador',
                'concentracion' => '100 mcg/dosis',
                'descripcion' => 'Broncodilatador utilizado para aliviar síntomas respiratorios.',
                'precio' => 6.50,
            ],
            [
                'nombre' => 'Aspirina',
                'principio_activo' => 'Ácido acetilsalicílico',
                'presentacion' => 'Tableta',
                'concentracion' => '100 mg',
                'descripcion' => 'Medicamento con efecto antiagregante plaquetario utilizado en determinadas condiciones cardiovasculares.',
                'precio' => 0.15,
            ],
            [
                'nombre' => 'Diclofenaco',
                'principio_activo' => 'Diclofenaco sódico',
                'presentacion' => 'Tableta',
                'concentracion' => '50 mg',
                'descripcion' => 'Antiinflamatorio no esteroideo utilizado para aliviar dolor e inflamación.',
                'precio' => 0.25,
            ],
            [
                'nombre' => 'Naproxeno',
                'principio_activo' => 'Naproxeno',
                'presentacion' => 'Tableta',
                'concentracion' => '500 mg',
                'descripcion' => 'Antiinflamatorio no esteroideo utilizado para tratar dolor e inflamación.',
                'precio' => 0.30,
            ],
            [
                'nombre' => 'Azitromicina',
                'principio_activo' => 'Azitromicina',
                'presentacion' => 'Tableta',
                'concentracion' => '500 mg',
                'descripcion' => 'Antibiótico macrólido utilizado para tratar determinadas infecciones bacterianas.',
                'precio' => 1.80,
            ],
            [
                'nombre' => 'Cefalexina',
                'principio_activo' => 'Cefalexina',
                'presentacion' => 'Cápsula',
                'concentracion' => '500 mg',
                'descripcion' => 'Antibiótico perteneciente al grupo de las cefalosporinas.',
                'precio' => 0.50,
            ],
            [
                'nombre' => 'Metronidazol',
                'principio_activo' => 'Metronidazol',
                'presentacion' => 'Tableta',
                'concentracion' => '500 mg',
                'descripcion' => 'Antibiótico y antiparasitario utilizado para tratar determinadas infecciones.',
                'precio' => 0.25,
            ],
            [
                'nombre' => 'Ciprofloxacino',
                'principio_activo' => 'Ciprofloxacino',
                'presentacion' => 'Tableta',
                'concentracion' => '500 mg',
                'descripcion' => 'Antibiótico perteneciente al grupo de las fluoroquinolonas.',
                'precio' => 0.60,
            ],
            [
                'nombre' => 'Cetirizina',
                'principio_activo' => 'Cetirizina',
                'presentacion' => 'Tableta',
                'concentracion' => '10 mg',
                'descripcion' => 'Antihistamínico utilizado para aliviar síntomas de alergias.',
                'precio' => 0.25,
            ],
            [
                'nombre' => 'Dexametasona',
                'principio_activo' => 'Dexametasona',
                'presentacion' => 'Tableta',
                'concentracion' => '4 mg',
                'descripcion' => 'Corticoide utilizado para reducir procesos inflamatorios y determinadas reacciones alérgicas.',
                'precio' => 0.35,
            ],
            [
                'nombre' => 'Prednisona',
                'principio_activo' => 'Prednisona',
                'presentacion' => 'Tableta',
                'concentracion' => '20 mg',
                'descripcion' => 'Corticoide utilizado para tratar diversas condiciones inflamatorias.',
                'precio' => 0.30,
            ],
            [
                'nombre' => 'Hidroclorotiazida',
                'principio_activo' => 'Hidroclorotiazida',
                'presentacion' => 'Tableta',
                'concentracion' => '25 mg',
                'descripcion' => 'Diurético utilizado principalmente para el tratamiento de la hipertensión arterial.',
                'precio' => 0.15,
            ],
            [
                'nombre' => 'Amlodipino',
                'principio_activo' => 'Amlodipino',
                'presentacion' => 'Tableta',
                'concentracion' => '5 mg',
                'descripcion' => 'Medicamento utilizado para el tratamiento de la hipertensión arterial y algunas enfermedades cardiovasculares.',
                'precio' => 0.25,
            ],
            [
                'nombre' => 'Enalapril',
                'principio_activo' => 'Enalapril',
                'presentacion' => 'Tableta',
                'concentracion' => '10 mg',
                'descripcion' => 'Medicamento utilizado para el tratamiento de la hipertensión arterial y la insuficiencia cardíaca.',
                'precio' => 0.20,
            ],
            [
                'nombre' => 'Atorvastatina',
                'principio_activo' => 'Atorvastatina cálcica',
                'presentacion' => 'Tableta',
                'concentracion' => '20 mg',
                'descripcion' => 'Medicamento utilizado para reducir los niveles de colesterol en sangre.',
                'precio' => 0.55,
            ],
            [
                'nombre' => 'Levotiroxina',
                'principio_activo' => 'Levotiroxina sódica',
                'presentacion' => 'Tableta',
                'concentracion' => '50 mcg',
                'descripcion' => 'Hormona tiroidea utilizada como tratamiento de reemplazo en el hipotiroidismo.',
                'precio' => 0.35,
            ],
            [
                'nombre' => 'Glibenclamida',
                'principio_activo' => 'Glibenclamida',
                'presentacion' => 'Tableta',
                'concentracion' => '5 mg',
                'descripcion' => 'Medicamento antidiabético utilizado para ayudar a controlar la glucosa en sangre.',
                'precio' => 0.15,
            ],
            [
                'nombre' => 'Furosemida',
                'principio_activo' => 'Furosemida',
                'presentacion' => 'Tableta',
                'concentracion' => '40 mg',
                'descripcion' => 'Diurético utilizado para tratar la retención de líquidos y determinadas condiciones cardiovasculares.',
                'precio' => 0.20,
            ],
            [
                'nombre' => 'Acetaminofén',
                'principio_activo' => 'Paracetamol',
                'presentacion' => 'Jarabe',
                'concentracion' => '160 mg/5 mL',
                'descripcion' => 'Analgésico y antipirético en presentación líquida.',
                'precio' => 3.75,
            ],
            [
                'nombre' => 'Ambroxol',
                'principio_activo' => 'Ambroxol',
                'presentacion' => 'Jarabe',
                'concentracion' => '15 mg/5 mL',
                'descripcion' => 'Mucolítico utilizado para facilitar la expulsión de secreciones respiratorias.',
                'precio' => 4.25,
            ],
            [
                'nombre' => 'Loperamida',
                'principio_activo' => 'Loperamida',
                'presentacion' => 'Cápsula',
                'concentracion' => '2 mg',
                'descripcion' => 'Medicamento utilizado para el tratamiento sintomático de la diarrea.',
                'precio' => 0.30,
            ],
            [
                'nombre' => 'Ondansetrón',
                'principio_activo' => 'Ondansetrón',
                'presentacion' => 'Tableta',
                'concentracion' => '4 mg',
                'descripcion' => 'Medicamento utilizado para prevenir y controlar las náuseas y los vómitos.',
                'precio' => 0.90,
            ],
            [
                'nombre' => 'Budesonida',
                'principio_activo' => 'Budesonida',
                'presentacion' => 'Inhalador',
                'concentracion' => '200 mcg/dosis',
                'descripcion' => 'Corticoide inhalado utilizado para controlar la inflamación de las vías respiratorias.',
                'precio' => 12.00,
            ],
            [
                'nombre' => 'Clotrimazol',
                'principio_activo' => 'Clotrimazol',
                'presentacion' => 'Crema',
                'concentracion' => '1%',
                'descripcion' => 'Antifúngico tópico utilizado para tratar infecciones por hongos en la piel.',
                'precio' => 3.50,
            ],
            [
                'nombre' => 'Acetaminofén',
                'principio_activo' => 'Acetaminophen',
                'presentacion' => 'Tableta',
                'concentracion' => '500mg',
                'descripcion' => 'Tabletas analgésicas para el dolor local.',
                'precio' => 0.15,
            ],
        ];

        foreach ($medicamentos as $medicamento) {
            Medicamento::create($medicamento);
        }
    }
}

