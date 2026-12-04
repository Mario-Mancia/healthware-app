<?php

namespace App\Http\Requests;

use App\Models\Doctor;
use App\Models\RegistroMedico;

class InsertarRegistroMedicoRequest extends SolicitudConPaciente
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * El registro médico siempre lo firma el médico que inició sesión:
     * su id de doctor se toma de la sesión y no del formulario.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'id_doctor' => Doctor::buscarPorUsuario($this->user()->getKey())?->getKey(),
        ]);
    }

    public function rules(): array
    {
        return RegistroMedico::validaciones();
    }

    public function messages(): array
    {
        return [
            'id_paciente.required' => 'Ingrese el DUI del paciente.',
            'id_paciente.integer' => 'El paciente indicado no es válido.',
            'id_paciente.exists' => 'No se encontró un paciente con ese DUI.',

            'id_doctor.required' => 'Su usuario no tiene un perfil de médico registrado.',
            'id_doctor.integer' => 'El doctor seleccionado no es válido.',
            'id_doctor.exists' => 'El doctor seleccionado no existe.',

            'id_cita.integer' => 'La cita seleccionada no es válida.',
            'id_cita.exists' => 'La cita seleccionada no existe.',

            'fecha_registro.required' => 'La fecha del registro médico es obligatoria.',
            'fecha_registro.date' => 'Debe ingresar una fecha y hora válidas.',

            'motivo_consulta.string' => 'El motivo de consulta debe ser texto válido.',
            'notas_clinicas.string' => 'Las notas clínicas deben ser texto válido.',
            'observaciones.string' => 'Las observaciones deben ser texto válido.',

            'signos_vitales.array' => 'Los signos vitales enviados no tienen un formato válido.',

            'signos_vitales.peso.numeric' => 'El peso debe ser numérico.',
            'signos_vitales.peso.between' => 'El peso no es realista: debe estar entre 0.5 y 400 kg.',

            'signos_vitales.altura.numeric' => 'La altura debe ser numérica.',
            'signos_vitales.altura.between' => 'La altura no es realista: debe estar entre 20 y 250 cm.',

            'signos_vitales.temperatura.numeric' => 'La temperatura debe ser numérica.',
            'signos_vitales.temperatura.between' => 'La temperatura no es realista: debe estar entre 30 y 45 °C.',

            'signos_vitales.frecuencia_cardiaca.integer' => 'La frecuencia cardíaca debe ser un número entero.',
            'signos_vitales.frecuencia_cardiaca.between' => 'La frecuencia cardíaca no es realista: debe estar entre 20 y 300 lpm.',
            'signos_vitales.frecuencia_respiratoria.integer' => 'La frecuencia respiratoria debe ser un número entero.',
            'signos_vitales.frecuencia_respiratoria.between' => 'La frecuencia respiratoria no es realista: debe estar entre 4 y 80 rpm.',

            'signos_vitales.saturacion_oxigeno.numeric' => 'La saturación de oxígeno debe ser numérica.',
            'signos_vitales.saturacion_oxigeno.between' => 'La saturación de oxígeno no es realista: debe estar entre 50 y 100 %.',

            'signos_vitales.presion_sistolica.integer' => 'La presión sistólica debe ser un número entero.',
            'signos_vitales.presion_sistolica.between' => 'La presión sistólica no es realista: debe estar entre 40 y 300 mmHg.',
            'signos_vitales.presion_sistolica.required_with' => 'Complete también la presión sistólica (el número alto).',
            'signos_vitales.presion_diastolica.integer' => 'La presión diastólica debe ser un número entero.',
            'signos_vitales.presion_diastolica.between' => 'La presión diastólica no es realista: debe estar entre 20 y 200 mmHg.',
            'signos_vitales.presion_diastolica.required_with' => 'Complete también la presión diastólica (el número bajo).',
            'signos_vitales.presion_diastolica.lt' => 'La presión diastólica (el número bajo) debe ser menor que la sistólica.',
        ];
    }

    public function attributes(): array
    {
        return [
            'id_paciente' => 'DUI del paciente',
            'id_doctor' => 'doctor',
            'id_cita' => 'cita médica',
            'fecha_registro' => 'fecha del registro',
            'motivo_consulta' => 'motivo de consulta',
            'notas_clinicas' => 'notas clínicas',
            'observaciones' => 'observaciones',
        ];
    }
}
