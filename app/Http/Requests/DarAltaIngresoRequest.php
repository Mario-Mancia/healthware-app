<?php

namespace App\Http\Requests;

use App\Models\Ingreso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Alta de un ingreso. La da el médico con relación asistencial activa con el
 * paciente: el alta cierra la estadía y genera la orden de cobro.
 */
class DarAltaIngresoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ingreso = $this->route('ingreso');

        if (!$ingreso instanceof Ingreso || $ingreso->paciente === null) {
            return false;
        }

        return $this->user()?->can('registrarAtencion', $ingreso->paciente) ?? false;
    }

    public function rules(): array
    {
        return Ingreso::validacionesAlta();
    }

    public function messages(): array
    {
        return [
            'tipo_alta.required' => 'Seleccione el tipo de alta.',
            'tipo_alta.in' => 'El tipo de alta debe ser médica, voluntaria, traslado o defunción.',
            'resumen_alta.required' => 'Escriba el resumen del alta.',
            'resumen_alta.max' => 'El resumen del alta es demasiado extenso.',
            'indicaciones_alta.max' => 'Las indicaciones del alta son demasiado extensas.',
        ];
    }

    /**
     * Respuesta cuando el médico no tiene relación asistencial con el paciente.
     */
    protected function failedAuthorization(): void
    {
        $mensaje = 'No tiene permiso para dar el alta a este ingreso.';

        throw new HttpResponseException(
            $this->expectsJson()
                ? response()->json(['message' => $mensaje], 403)
                : redirect()->back()->with('error', $mensaje)
        );
    }
}
