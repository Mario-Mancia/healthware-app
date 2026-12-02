<?php

namespace App\Http\Requests;

use App\Models\Doctor;
use App\Models\Ingreso;
use App\Models\Usuario;
use Illuminate\Validation\Rule;

/**
 * Nuevo ingreso (observación u hospitalización). El paciente se indica por
 * DUI. Un médico solo puede ingresar a pacientes que atiende y él mismo es el
 * responsable; recepción y administración indican el médico responsable.
 * Los ingresos de emergencia tienen su propio flujo.
 */
class InsertarIngresoRequest extends SolicitudConPaciente
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->user()?->tieneRol(Usuario::ROL_MEDICO)) {
            $this->merge([
                'id_doctor' => Doctor::buscarPorUsuario($this->user()->getKey())?->getKey(),
            ]);
        }
    }

    public function rules(): array
    {
        return array_merge(Ingreso::validaciones(), [
            'tipo_ingreso' => [
                'required',
                Rule::in([
                    Ingreso::TIPO_OBSERVACION,
                    Ingreso::TIPO_HOSPITALIZACION,
                ]),
            ],
        ]);
    }

    public function messages(): array
    {
        return [
            'id_paciente.required' => 'Ingrese el DUI del paciente.',
            'id_paciente.exists' => 'No se encontró un paciente con ese DUI entre los que puede ingresar.',
            'id_doctor.required' => 'Seleccione el médico responsable del ingreso.',
            'id_doctor.exists' => 'El médico responsable no existe.',
            'id_cita.exists' => 'La cita seleccionada no existe.',
            'id_registro_medico.exists' => 'El registro médico seleccionado no existe.',
            'id_camilla.required' => 'Seleccione la camilla.',
            'id_camilla.exists' => 'La camilla seleccionada no existe.',
            'tipo_ingreso.required' => 'Seleccione el tipo de ingreso.',
            'tipo_ingreso.in' => 'El tipo de ingreso debe ser observación u hospitalización.',
            'prioridad.in' => 'La prioridad debe ser normal, prioritaria o urgente.',
            'motivo_ingreso.required' => 'Indique el motivo del ingreso.',
            'motivo_ingreso.max' => 'El motivo del ingreso no debe exceder los 255 caracteres.',
            'id_diagnostico.exists' => 'El diagnóstico seleccionado no existe.',
            'observaciones.max' => 'Las observaciones son demasiado extensas.',
        ];
    }
}
