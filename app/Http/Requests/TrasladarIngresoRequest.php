<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Traslado de un ingreso activo a otra camilla. La ruta ya restringe quién
 * puede hacerlo y el controlador comprueba que pueda ver el ingreso.
 */
class TrasladarIngresoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_camilla' => ['required', 'integer', 'exists:camillas,id'],
            'motivo_traslado' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_camilla.required' => 'Seleccione la camilla de destino.',
            'id_camilla.integer' => 'La camilla seleccionada no es válida.',
            'id_camilla.exists' => 'La camilla seleccionada no existe.',
            'motivo_traslado.required' => 'Indique el motivo del traslado.',
            'motivo_traslado.min' => 'El motivo del traslado debe tener al menos 5 caracteres.',
            'motivo_traslado.max' => 'El motivo del traslado no debe exceder los 255 caracteres.',
        ];
    }
}
