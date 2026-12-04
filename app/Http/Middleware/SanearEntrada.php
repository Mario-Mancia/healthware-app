<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * Limpia todo texto que llega al sistema (formularios, Ajax y parámetros de
 * la URL): elimina emojis, símbolos raros, alfabetos distintos al latino y
 * caracteres invisibles o de control. Se conservan las letras con tildes y
 * eñes, los números y la puntuación habitual del español.
 *
 * Es la defensa del servidor; el navegador ya lo impide mientras se escribe
 * (public/js/hw/hw-formato.js usa el mismo conjunto de caracteres).
 *
 * Las contraseñas y el CVV no se modifican.
 */
class SanearEntrada extends TransformsRequest
{
    /**
     * Caracteres permitidos: tabulación y saltos de línea, ASCII imprimible,
     * Latin-1 (sin guion blando), Latin extendido A, guiones, comillas
     * tipográficas, viñeta, puntos suspensivos y euro.
     */
    private const NO_PERMITIDOS = '/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{007E}\x{00A1}-\x{00AC}\x{00AE}-\x{00FF}\x{0100}-\x{017F}\x{2013}\x{2014}\x{2018}-\x{201D}\x{2022}\x{2026}\x{20AC}]/u';

    protected function transform($key, $value)
    {
        if (!is_string($value) || $this->esReservado((string) $key)) {
            return $value;
        }

        return self::limpiar($value);
    }

    /**
     * Quita del texto todo lo que no sea parte del español escrito.
     */
    public static function limpiar(string $texto): string
    {
        if (class_exists(\Normalizer::class)) {
            $normalizado = \Normalizer::normalize($texto, \Normalizer::FORM_C);

            if ($normalizado !== false) {
                $texto = $normalizado;
            }
        }

        $limpio = preg_replace(self::NO_PERMITIDOS, '', str_replace("\u{00A0}", ' ', $texto));

        // Texto con codificación inválida: se descarta en lugar de dejarlo pasar.
        if ($limpio === null) {
            return '';
        }

        // Quitar un emoji entre dos palabras no debe dejar espacios dobles.
        return trim(preg_replace('/ {2,}/', ' ', $limpio) ?? $limpio);
    }

    /**
     * Campos que nunca se tocan: contraseñas y datos de verificación de pago.
     */
    private function esReservado(string $clave): bool
    {
        return str_contains($clave, 'contrasenha')
            || str_contains($clave, 'password')
            || $clave === 'cvv'
            || $clave === '_token';
    }
}
