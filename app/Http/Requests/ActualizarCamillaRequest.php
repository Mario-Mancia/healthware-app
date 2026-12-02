<?php

namespace App\Http\Requests;

use App\Models\Camilla;
use Illuminate\Foundation\Http\FormRequest;

class ActualizarCamillaRequest extends FormRequest
{
    /**
     * La ruta ya restringe esta acción al administrador.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Obtiene las reglas de validación (ignorando el propio registro en las
     * reglas de unicidad).
     */
    public function rules(): array
    {
        $camilla = $this->route('camilla');

        return Camilla::validaciones(
            $camilla->getKey()
        );
    }

    /**
     * Mensajes personalizados de validación.
     */
    public function messages(): array
    {
        return [
            'id_sala.required' => 'Seleccione la sala.',
            'id_sala.integer' => 'La sala seleccionada no es válida.',
            'id_sala.exists' => 'La sala seleccionada no existe.',
            'codigo.required' => 'El código de la camilla es obligatorio.',
            'codigo.string' => 'El código de la camilla debe ser texto.',
            'codigo.max' => 'El código de la camilla no debe exceder los 20 caracteres.',
            'codigo.unique' => 'Ya existe una camilla con ese código.',
            'estado.in' => 'El estado debe ser disponible, ocupada o mantenimiento.',
            'observaciones.string' => 'Las observaciones deben ser texto.',
            'observaciones.max' => 'Las observaciones no deben exceder los 250 caracteres.',
        ];
    }
}
