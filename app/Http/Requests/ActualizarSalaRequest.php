<?php

namespace App\Http\Requests;

use App\Models\Sala;
use Illuminate\Foundation\Http\FormRequest;

class ActualizarSalaRequest extends FormRequest
{
    /**
     * La ruta ya restringe esta acción al administrador.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Una casilla sin marcar no se envía: se interpreta como falso.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'activa' => $this->boolean('activa'),
        ]);
    }

    /**
     * Obtiene las reglas de validación (ignorando el propio registro en las
     * reglas de unicidad).
     */
    public function rules(): array
    {
        $sala = $this->route('sala');

        return Sala::validaciones(
            $sala->getKey()
        );
    }

    /**
     * Mensajes personalizados de validación.
     */
    public function messages(): array
    {
        return [
            'id_tipo_sala.required' => 'Seleccione el tipo de sala.',
            'id_tipo_sala.integer' => 'El tipo de sala seleccionado no es válido.',
            'id_tipo_sala.exists' => 'El tipo de sala seleccionado no existe.',
            'codigo.required' => 'El código de la sala es obligatorio.',
            'codigo.string' => 'El código de la sala debe ser texto.',
            'codigo.max' => 'El código de la sala no debe exceder los 20 caracteres.',
            'codigo.unique' => 'Ya existe una sala con ese código.',
            'nombre.required' => 'El nombre de la sala es obligatorio.',
            'nombre.string' => 'El nombre de la sala debe ser texto.',
            'nombre.max' => 'El nombre de la sala no debe exceder los 100 caracteres.',
            'ubicacion.string' => 'La ubicación debe ser texto.',
            'ubicacion.max' => 'La ubicación no debe exceder los 100 caracteres.',
            'activa.boolean' => 'El estado de la sala no es válido.',
        ];
    }
}
