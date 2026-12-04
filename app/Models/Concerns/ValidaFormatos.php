<?php

namespace App\Models\Concerns;

use Closure;

/**
 * Reglas de formato compartidas por los modelos y las solicitudes: teléfono,
 * DUI, documento alterno, licencia médica y nombres de persona.
 *
 * Son las mismas que aplica el navegador en public/js/hw/hw-formato.js: el
 * navegador guía al usuario mientras escribe y el servidor no confía en él.
 * Cada método devuelve una regla de Laravel (una función) con su propio mensaje.
 */
trait ValidaFormatos
{
    /**
     * Teléfono: +503 2222-2222 (fijos con 2; móviles con 6 o 7).
     */
    public static function reglaTelefono(string $etiqueta = 'El teléfono'): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar) use ($etiqueta): void {
            if (!is_string($valor)) {
                return;
            }

            if (!preg_match('/^\+503 [267]\d{3}-\d{4}$/', $valor)) {
                $fallar("{$etiqueta} debe tener el formato +503 2222-2222 y empezar con 2, 6 o 7.");
            }
        };
    }

    /**
     * Comprueba el dígito verificador de un DUI (00000000-0).
     */
    public static function duiValido(string $dui): bool
    {
        if (!preg_match('/^(\d{8})-(\d)$/', $dui, $partes)) {
            return false;
        }

        $suma = 0;

        foreach (str_split($partes[1]) as $posicion => $digito) {
            $suma += (int) $digito * (9 - $posicion);
        }

        return ((10 - ($suma % 10)) % 10) === (int) $partes[2];
    }

    /**
     * DUI: formato 00000000-0 con dígito verificador correcto.
     */
    public static function reglaDui(string $etiqueta = 'El DUI'): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar) use ($etiqueta): void {
            if (!is_string($valor)) {
                return;
            }

            if (!preg_match('/^\d{8}-\d$/', $valor)) {
                $fallar("{$etiqueta} debe tener el formato 00000000-0.");

                return;
            }

            if (!static::duiValido($valor)) {
                $fallar("{$etiqueta} no es válido: revise que los números estén bien escritos.");
            }
        };
    }

    /**
     * Documento distinto al DUI (carné de minoridad, pasaporte…): se acepta
     * cualquier número o código razonable bajo responsabilidad de quien lo
     * registra. El prefijo EMG- queda reservado para pacientes sin identificar.
     */
    public static function reglaDocumentoAlterno(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar): void {
            if (!is_string($valor)) {
                return;
            }

            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9\-\/.]{2,19}$/', $valor)) {
                $fallar('El documento debe tener entre 3 y 20 caracteres: solo letras, números, guion, punto o diagonal.');

                return;
            }

            if (stripos($valor, 'EMG-') === 0) {
                $fallar('El prefijo EMG- está reservado para pacientes sin identificar. Escriba el documento real.');
            }
        };
    }

    /**
     * Número de licencia médica: JVPM-00001.
     */
    public static function reglaLicencia(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar): void {
            if (is_string($valor) && !preg_match('/^JVPM-\d{5}$/', $valor)) {
                $fallar('El número de licencia debe tener el formato JVPM-00001.');
            }
        };
    }

    /**
     * Nombre de persona: letras (con tildes), espacios, guion, apóstrofo y punto.
     */
    public static function reglaNombrePersona(string $etiqueta = 'El nombre'): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar) use ($etiqueta): void {
            if (!is_string($valor)) {
                return;
            }

            if (!preg_match("/^\p{L}[\p{L} '.\-]*$/u", $valor) || preg_match_all('/\p{L}/u', $valor) < 2) {
                $fallar("{$etiqueta} solo admite letras, espacios, guion, apóstrofo y punto (mínimo 2 letras).");
            }
        };
    }
}
