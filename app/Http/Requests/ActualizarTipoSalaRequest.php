<?php

namespace App\Http\Requests;

use App\Models\TipoSala;
use Illuminate\Foundation\Http\FormRequest;

class ActualizarTipoSalaRequest extends FormRequest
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
            'es_emergencia' => $this->boolean('es_emergencia'),
        ]);
    }

    /**
     * Obtiene las reglas de validación (ignorando el propio registro en las
     * reglas de unicidad).
     */
    public function rules(): array
    {
        $tipoSala = $this->route('tipoSala');

        return TipoSala::validaciones(
            $tipoSala->getKey()
        );
    }

    /**
     * Mensajes personalizados de validación.
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del tipo de sala es obligatorio.',
            'nombre.string' => 'El nombre del tipo de sala debe ser texto.',
            'nombre.max' => 'El nombre del tipo de sala no debe exceder los 60 caracteres.',
            'nombre.unique' => 'Ya existe un tipo de sala con ese nombre.',
            'descripcion.string' => 'La descripción debe ser texto.',
            'descripcion.max' => 'La descripción no debe exceder los 250 caracteres.',
            'id_servicio.required' => 'Seleccione el servicio que define la tarifa por día.',
            'id_servicio.integer' => 'El servicio seleccionado no es válido.',
            'id_servicio.exists' => 'El servicio seleccionado no existe.',
            'es_emergencia.boolean' => 'El indicador de emergencias no es válido.',
        ];
    }
}
