<?php

namespace App\Http\Requests;

use App\Models\Ingreso;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Cancelación de un ingreso registrado por error. La ruta ya restringe quién
 * puede hacerlo y el controlador comprueba que pueda ver el ingreso.
 */
class CancelarIngresoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return Ingreso::validacionesCancelacion();
    }

    public function messages(): array
    {
        return [
            'motivo_cancelacion.required' => 'Indique el motivo de la cancelación.',
            'motivo_cancelacion.min' => 'El motivo de la cancelación debe tener al menos 10 caracteres.',
            'motivo_cancelacion.max' => 'El motivo de la cancelación no debe exceder los 250 caracteres.',
        ];
    }
}
