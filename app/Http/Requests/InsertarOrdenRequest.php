<?php

namespace App\Http\Requests;

use App\Models\Orden;

class InsertarOrdenRequest extends SolicitudConPaciente
{
    /**
     * Obtiene las reglas de validación. El estado, la fecha y quien crea la
     * orden no se reciben del formulario: los define el sistema.
     */
    public function rules(): array
    {
        $reglas = Orden::validaciones();

        unset(
            $reglas['estado'],
            $reglas['fecha_orden'],
            $reglas['creado_por']
        );

        return $reglas;
    }

    /**
     * Mensajes personalizados de validación.
     */
    public function messages(): array
    {
        return [
            'id_paciente.required' => 'Ingrese el DUI del paciente.',
            'id_paciente.integer' => 'El paciente indicado no es válido.',
            'id_paciente.exists' => 'No se encontró un paciente con ese DUI.',
            'id_registro_medico.integer' => 'El registro médico indicado no es válido.',
            'id_registro_medico.exists' => 'El registro médico indicado no existe.',
            'id_cita.integer' => 'La cita indicada no es válida.',
            'id_cita.exists' => 'La cita indicada no existe.',
            'notas.string' => 'Las notas deben ser texto.',
            'notas.max' => 'Las notas no deben exceder los 255 caracteres.',
            'detalles.required' => 'Agregue al menos un servicio a la orden.',
            'detalles.array' => 'Los servicios de la orden no son válidos.',
            'detalles.min' => 'Agregue al menos un servicio a la orden.',
            'detalles.*.id_servicio.required' => 'Seleccione el servicio.',
            'detalles.*.id_servicio.integer' => 'El servicio seleccionado no es válido.',
            'detalles.*.id_servicio.exists' => 'El servicio seleccionado no existe.',
            'detalles.*.descripcion.string' => 'La descripción debe ser texto.',
            'detalles.*.descripcion.max' => 'La descripción no debe exceder los 255 caracteres.',
            'detalles.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
            'detalles.*.cantidad.min' => 'La cantidad mínima es 1.',
            'detalles.*.cantidad.max' => 'La cantidad máxima es 999.',
            'medicamentos.array' => 'Los medicamentos de la orden no son válidos.',
            'medicamentos.max' => 'Una orden admite hasta 50 medicamentos.',
            'medicamentos.*.id_medicamento.required' => 'Seleccione el medicamento.',
            'medicamentos.*.id_medicamento.integer' => 'El medicamento seleccionado no es válido.',
            'medicamentos.*.id_medicamento.exists' => 'El medicamento seleccionado no existe.',
            'medicamentos.*.cantidad.required' => 'Indique la cantidad del medicamento.',
            'medicamentos.*.cantidad.integer' => 'La cantidad del medicamento debe ser un número entero.',
            'medicamentos.*.cantidad.min' => 'La cantidad mínima del medicamento es 1.',
            'medicamentos.*.cantidad.max' => 'La cantidad máxima del medicamento es 999.',
        ];
    }

    /**
     * Nombres de los campos para los mensajes.
     */
    public function attributes(): array
    {
        return [
            'id_paciente' => 'DUI del paciente',
            'detalles' => 'servicios',
        ];
    }
}
