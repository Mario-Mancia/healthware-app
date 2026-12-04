<?php

namespace App\Http\Requests;

use App\Models\Doctor;
use App\Models\Ingreso;
use App\Models\Usuario;
use Illuminate\Validation\Rule;

/**
 * Ingreso de emergencia. El paciente se indica por DUI o, si llega sin
 * documento, se marca como desconocido y se registran los datos mínimos
 * (se crea con identificación provisional). Un médico puede registrar la
 * emergencia de un paciente que todavía no atiende: en ese caso debe
 * justificar el acceso a su expediente (lo valida el servicio). Si quien
 * registra es un médico, él es el responsable; recepción y administración
 * eligen el médico.
 */
class InsertarEmergenciaRequest extends SolicitudConPaciente
{
    protected function prepareForValidation(): void
    {
        $desconocido = $this->boolean('paciente_desconocido');

        if (!$desconocido) {
            parent::prepareForValidation();
        }

        $this->merge([
            'paciente_desconocido' => $desconocido,
            'tipo_ingreso' => Ingreso::TIPO_EMERGENCIA,
        ]);

        if ($this->user()?->tieneRol(Usuario::ROL_MEDICO)) {
            $this->merge([
                'id_doctor' => Doctor::buscarPorUsuario($this->user()->getKey())?->getKey(),
            ]);
        }
    }

    /**
     * En una emergencia el médico puede registrar a un paciente que aún no
     * atiende: el acceso a su expediente lo decide el servicio.
     */
    protected function puedeAccederAlPaciente(?int $idPaciente): bool
    {
        return $idPaciente !== null;
    }

    public function rules(): array
    {
        $reglas = array_merge(Ingreso::validaciones(), [
            'tipo_ingreso' => ['required', Rule::in([Ingreso::TIPO_EMERGENCIA])],
            'paciente_desconocido' => ['boolean'],
            'motivo_acceso' => ['nullable', 'string', 'max:500'],
        ]);

        if ($this->boolean('paciente_desconocido')) {
            $reglas['id_paciente'] = ['nullable'];

            $reglas += [
                'nombres' => ['nullable', 'string', 'max:100', \App\Models\Paciente::reglaNombrePersona('Los nombres')],
                'apellidos' => ['nullable', 'string', 'max:100', \App\Models\Paciente::reglaNombrePersona('Los apellidos')],
                'genero' => ['required', Rule::in(['Masculino', 'Femenino'])],
                'edad_aproximada' => ['required', 'integer', 'min:0', 'max:120'],
                'nombre_contacto_emergencia' => ['nullable', 'string', 'max:150', \App\Models\Paciente::reglaNombrePersona('El nombre del contacto')],
                'telefono_contacto_emergencia' => ['nullable', 'string', 'max:25', \App\Models\Paciente::reglaTelefono('El teléfono del contacto')],
            ];
        }

        return $reglas;
    }

    public function messages(): array
    {
        return [
            'id_paciente.required' => 'Ingrese el DUI del paciente o marque que es un paciente desconocido.',
            'id_paciente.exists' => 'No se encontró un paciente con ese DUI.',
            'id_doctor.required' => 'Seleccione el médico responsable de la emergencia.',
            'id_doctor.exists' => 'El médico responsable no existe.',
            'id_camilla.required' => 'Seleccione la camilla.',
            'id_camilla.exists' => 'La camilla seleccionada no existe.',
            'tipo_ingreso.in' => 'Esta pantalla solo registra emergencias.',
            'prioridad.in' => 'La prioridad debe ser normal, prioritaria o urgente.',
            'motivo_ingreso.required' => 'Indique el motivo de la emergencia.',
            'motivo_ingreso.max' => 'El motivo no debe exceder los 255 caracteres.',
            'id_diagnostico.exists' => 'El diagnóstico seleccionado no existe.',
            'observaciones.max' => 'Las observaciones son demasiado extensas.',
            'motivo_acceso.max' => 'La justificación no debe exceder los 500 caracteres.',
            'nombres.max' => 'Los nombres no deben exceder los 100 caracteres.',
            'apellidos.max' => 'Los apellidos no deben exceder los 100 caracteres.',
            'genero.required' => 'Seleccione el género del paciente.',
            'genero.in' => 'El género debe ser Masculino o Femenino.',
            'edad_aproximada.required' => 'Indique la edad aproximada del paciente.',
            'edad_aproximada.integer' => 'La edad aproximada debe ser un número entero.',
            'edad_aproximada.min' => 'La edad aproximada no puede ser negativa.',
            'edad_aproximada.max' => 'La edad aproximada no puede ser mayor de 120 años.',
            'nombre_contacto_emergencia.max' => 'El nombre del contacto no debe exceder los 150 caracteres.',
            'telefono_contacto_emergencia.max' => 'El teléfono del contacto no debe exceder los 25 caracteres.',
        ];
    }
}
