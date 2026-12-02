<?php

namespace App\Http\Requests;

use App\Models\Ingreso;
use App\Models\IngresoMedicamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Registro de un medicamento de un ingreso activo. Solo un médico con relación asistencial
 * activa con el paciente puede registrar cargos clínicos; el precio sale
 * siempre del catálogo.
 */
class InsertarIngresoMedicamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ingreso = Ingreso::with('paciente')->find($this->input('id_ingreso'));

        // Si el ingreso no existe, la validación se encarga de avisarlo.
        if ($ingreso === null || $ingreso->paciente === null) {
            return true;
        }

        return $this->user()?->can('registrarAtencion', $ingreso->paciente) ?? false;
    }

    public function rules(): array
    {
        return IngresoMedicamento::validaciones();
    }

    public function messages(): array
    {
        return [
            'id_ingreso.required' => 'Seleccione el ingreso.',
            'id_ingreso.integer' => 'El ingreso seleccionado no es válido.',
            'id_ingreso.exists' => 'El ingreso seleccionado no existe.',
            'id_medicamento.required' => 'Seleccione el medicamento.',
            'id_medicamento.integer' => 'El medicamento seleccionado no es válido.',
            'id_medicamento.exists' => 'El medicamento seleccionado no existe.',
            'cantidad.numeric' => 'La cantidad debe ser un número.',
            'cantidad.gt' => 'La cantidad debe ser mayor que cero.',
            'cantidad.max' => 'La cantidad es demasiado grande.',
            'dosis.string' => 'La dosis debe ser texto.',
            'dosis.max' => 'La dosis no debe exceder los 100 caracteres.',
            'fecha_administracion.date' => 'La fecha de administración no es válida.',
            'fecha_administracion.before_or_equal' => 'La fecha de administración no puede ser futura.',
            'observaciones.string' => 'Las observaciones deben ser texto.',
            'observaciones.max' => 'Las observaciones no deben exceder los 250 caracteres.',
        ];
    }

    /**
     * Respuesta cuando el médico no tiene relación asistencial con el paciente.
     */
    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(
            $this->expectsJson()
                ? response()->json(['message' => 'No tiene permiso para registrar cargos en este ingreso.'], 403)
                : redirect()->back()->with('error', 'No tiene permiso para registrar cargos en este ingreso.')
        );
    }
}
