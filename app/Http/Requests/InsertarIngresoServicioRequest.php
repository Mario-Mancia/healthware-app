<?php

namespace App\Http\Requests;

use App\Models\Ingreso;
use App\Models\IngresoServicio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Registro de un servicio de un ingreso activo. Solo un médico con relación asistencial
 * activa con el paciente puede registrar cargos clínicos; el precio sale
 * siempre del catálogo.
 */
class InsertarIngresoServicioRequest extends FormRequest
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
        return IngresoServicio::validaciones();
    }

    public function messages(): array
    {
        return [
            'id_ingreso.required' => 'Seleccione el ingreso.',
            'id_ingreso.integer' => 'El ingreso seleccionado no es válido.',
            'id_ingreso.exists' => 'El ingreso seleccionado no existe.',
            'id_servicio.required' => 'Seleccione el servicio.',
            'id_servicio.integer' => 'El servicio seleccionado no es válido.',
            'id_servicio.exists' => 'El servicio seleccionado no existe.',
            'descripcion.string' => 'La descripción debe ser texto.',
            'descripcion.max' => 'La descripción no debe exceder los 255 caracteres.',
            'cantidad.numeric' => 'La cantidad debe ser un número.',
            'cantidad.gt' => 'La cantidad debe ser mayor que cero.',
            'cantidad.max' => 'La cantidad es demasiado grande.',
            'fecha_servicio.date' => 'La fecha del servicio no es válida.',
            'fecha_servicio.before_or_equal' => 'La fecha del servicio no puede ser futura.',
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
