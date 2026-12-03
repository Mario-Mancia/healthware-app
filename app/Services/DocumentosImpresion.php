<?php

namespace App\Services;

use App\Models\Usuario;
use Illuminate\Routing\Route;

/**
 * Documentos que se pueden imprimir (factura, orden, comprobante de pago, receta, hoja de alta,
 * referencia y constancia de cita): quién puede imprimir cada uno y en qué pantallas aparece el
 * botón «Imprimir». El documento lo arma App\Http\Controllers\DocumentoController y se muestra en
 * una hoja aparte, en blanco y negro, lista para el administrador de impresión del navegador.
 */
class DocumentosImpresion
{
    /** Clave del documento => título y roles que pueden imprimirlo. */
    public static function documentos(): array
    {
        $admin = Usuario::ROL_ADMINISTRADOR;
        $medico = Usuario::ROL_MEDICO;
        $recepcion = Usuario::ROL_RECEPCIONISTA;
        $contador = Usuario::ROL_CONTADOR;

        return [
            'factura' => ['titulo' => 'Factura', 'roles' => [$admin, $contador]],
            'orden' => ['titulo' => 'Orden de servicio', 'roles' => [$admin, $medico, $recepcion, $contador]],
            'pago' => ['titulo' => 'Comprobante de pago', 'roles' => [$admin, $contador]],
            'receta' => ['titulo' => 'Receta médica', 'roles' => [$admin, $medico]],
            'hoja_alta' => ['titulo' => 'Hoja de alta', 'roles' => [$admin, $medico, $recepcion]],
            'referencia' => ['titulo' => 'Referencia médica', 'roles' => [$admin, $medico, $recepcion]],
            'constancia_cita' => ['titulo' => 'Constancia de cita', 'roles' => [$admin, $medico, $recepcion]],
        ];
    }

    public function existe(string $tipo): bool
    {
        return array_key_exists($tipo, self::documentos());
    }

    public function permitido(string $tipo, ?Usuario $usuario): bool
    {
        return $usuario !== null
            && $this->existe($tipo)
            && $usuario->tieneRol(...self::documentos()[$tipo]['roles']);
    }

    /**
     * Botón «Imprimir» que corresponde a la pantalla actual, para hw-documentos.js, o null.
     *   modo «filas»:   un botón por fila de la tabla (las filas traen data-doc-id)
     *   modo «detalle»: un botón en el encabezado de la página
     *
     * @return array{tipo:string, modo:string, url:string, etiqueta:string}|null
     */
    public function paraRuta(?string $ruta, ?Route $enrutada, ?Usuario $usuario): ?array
    {
        $filas = ['ordenes' => 'orden', 'recetas' => 'receta', 'referencias' => 'referencia', 'pagos' => 'pago'];
        $etiquetas = [
            'orden' => 'Imprimir orden',
            'receta' => 'Imprimir receta',
            'referencia' => 'Imprimir referencia',
            'pago' => 'Imprimir comprobante',
            'hoja_alta' => 'Hoja de alta',
            'constancia_cita' => 'Constancia de cita',
        ];

        if ($ruta !== null && isset($filas[$ruta]) && $this->permitido($filas[$ruta], $usuario)) {
            $tipo = $filas[$ruta];

            return [
                'tipo' => $tipo,
                'modo' => 'filas',
                'url' => $this->url($tipo, '__ID__'),
                'etiqueta' => $etiquetas[$tipo],
            ];
        }

        if ($ruta === 'citas.detalle' && $this->permitido('constancia_cita', $usuario)) {
            $id = (int) $enrutada?->parameter('cita')?->getKey();

            return $id > 0 ? $this->detalle('constancia_cita', $id, $etiquetas['constancia_cita']) : null;
        }

        if ($ruta === 'ingresos.detalle' && $this->permitido('hoja_alta', $usuario)) {
            $ingreso = $enrutada?->parameter('ingreso');

            return $ingreso && $ingreso->estado === 'alta'
                ? $this->detalle('hoja_alta', (int) $ingreso->getKey(), $etiquetas['hoja_alta'])
                : null;
        }

        return null;
    }

    private function detalle(string $tipo, int $id, string $etiqueta): array
    {
        return ['tipo' => $tipo, 'modo' => 'detalle', 'url' => $this->url($tipo, (string) $id), 'etiqueta' => $etiqueta];
    }

    private function url(string $tipo, string $id): string
    {
        $url = route('documentos.imprimir', ['documento' => $tipo, 'id' => 0, 'imprimir' => 1], false);

        return str_replace('/0?', '/' . $id . '?', $url);
    }
}
