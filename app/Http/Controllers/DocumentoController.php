<?php

namespace App\Http\Controllers;

use App\Models\AuditoriaExpediente;
use App\Models\Bitacora;
use App\Models\Cita;
use App\Models\Factura;
use App\Models\Ingreso;
use App\Models\Orden;
use App\Models\Pago;
use App\Models\Receta;
use App\Models\ReferenciaMedica;
use App\Models\Usuario;
use App\Services\DocumentosImpresion;
use Illuminate\Contracts\View\View;

class DocumentoController extends Controller
{
    /** Datos del ingreso que son contenido clínico (se omiten sin acceso al expediente). */
    private const ATRIBUTOS_CLINICOS_INGRESO = [
        'motivo_ingreso',
        'observaciones',
        'id_diagnostico',
        'resumen_alta',
        'indicaciones_alta',
    ];

    /**
     * Muestra un documento listo para imprimir o guardar como PDF. Cada rol imprime solo lo que ya
     * puede consultar en pantalla; el contenido clínico exige acceso al expediente y deja rastro en
     * la auditoría de expedientes. Toda impresión queda en la bitácora.
     */
    public function imprimir(string $documento, int $id, DocumentosImpresion $documentos): View
    {
        $usuario = $this->usuarioActual();

        abort_unless($documentos->existe($documento), 404);
        abort_unless($documentos->permitido($documento, $usuario), 403);

        $datos = match ($documento) {
            'factura' => $this->factura($id),
            'orden' => $this->orden($id, $usuario),
            'pago' => $this->pago($id),
            'receta' => $this->receta($id),
            'hoja_alta' => $this->hojaAlta($id),
            'referencia' => $this->referencia($id),
            'constancia_cita' => $this->constanciaCita($id),
        };

        $titulo = DocumentosImpresion::documentos()[$documento]['titulo'];

        Bitacora::registrar(
            Bitacora::DESCARGADO,
            strtoupper($documento),
            $id,
            'Impresión de documento: ' . mb_strtolower($titulo) . ' ' . ($datos['codigo'] ?? '#' . $id) . '.'
        );

        return view('impresion.documentos.' . $documento, $datos + [
            'tituloDocumento' => $titulo,
            'generado' => 'Generado el ' . now()->format('d/m/Y \a \l\a\s H:i:s'),
            'autoImprimir' => request()->boolean('imprimir'),
        ]);
    }

    // ------------------------------------------------------------- facturación

    private function factura(int $id): array
    {
        $factura = Factura::buscarFacturaXId($id) ?? abort(404);

        return ['factura' => $factura, 'codigo' => $factura->numero_factura];
    }

    private function orden(int $id, ?Usuario $usuario): array
    {
        $orden = Orden::buscarOrdenXId($id) ?? abort(404);

        // Igual que el listado: administración y contabilidad ven todas; el resto, las suyas.
        abort_unless(
            $usuario->tieneRol(Usuario::ROL_ADMINISTRADOR, Usuario::ROL_CONTADOR)
                || (int) $orden->creado_por === (int) $usuario->getKey(),
            404
        );

        return ['orden' => $orden, 'codigo' => $orden->numero_orden];
    }

    private function pago(int $id): array
    {
        $pago = Pago::buscarPagoXId($id) ?? abort(404);

        return ['pago' => $pago, 'codigo' => $pago->referencia];
    }

    // ----------------------------------------------------------------- clínicos

    private function receta(int $id): array
    {
        $receta = Receta::buscarRecetaXId($id) ?? abort(404);
        $idPaciente = (int) $receta->registroMedico?->id_paciente;

        // Receta = contenido clínico: médico con relación asistencial o acceso excepcional vigente.
        abort_unless($this->puedeConsultarExpediente($idPaciente), 404);

        $receta->load(['registroMedico.doctor.usuario', 'registroMedico.doctor.especialidad']);

        AuditoriaExpediente::registrar($idPaciente, AuditoriaExpediente::DESCARGA, 'receta', $receta->getKey(), 'Impresión de la receta');

        return ['receta' => $receta, 'codigo' => 'RX-' . str_pad((string) $receta->getKey(), 6, '0', STR_PAD_LEFT)];
    }

    private function hojaAlta(int $id): array
    {
        $ingreso = Ingreso::buscarIngresoXId($id) ?? abort(404);

        // Mismo criterio que la pantalla de detalle del ingreso.
        if ($this->esMedico()) {
            $doctor = $this->doctorActual();

            abort_unless(
                $doctor !== null
                    && ((int) $ingreso->id_doctor === (int) $doctor->getKey() || $this->puedeVerPaciente((int) $ingreso->id_paciente)),
                404
            );
        }

        abort_unless($ingreso->estado === Ingreso::ESTADO_ALTA, 404);

        $ingreso->load('usuarioAlta');
        $verClinico = $this->puedeConsultarExpediente((int) $ingreso->id_paciente);

        if ($verClinico) {
            AuditoriaExpediente::registrar(
                (int) $ingreso->id_paciente,
                AuditoriaExpediente::DESCARGA,
                'ingreso',
                $ingreso->getKey(),
                'Impresión de la hoja de alta',
                [],
                $ingreso->id_doctor
            );
        } else {
            foreach (self::ATRIBUTOS_CLINICOS_INGRESO as $atributo) {
                $ingreso->setAttribute($atributo, null);
            }

            $ingreso->setRelation('diagnostico', null);
        }

        return ['ingreso' => $ingreso, 'verClinico' => $verClinico, 'codigo' => $ingreso->numero_ingreso];
    }

    private function referencia(int $id): array
    {
        $referencia = ReferenciaMedica::find($id) ?? abort(404);
        $referencia->load([
            'paciente',
            'doctorOrigen.usuario',
            'doctorOrigen.especialidad',
            'doctorDestino.usuario',
            'doctorDestino.especialidad',
            'especialidadDestino',
        ]);

        $clinico = false;

        if ($this->esMedico()) {
            $idDoctor = (int) $this->doctorActual()?->getKey();
            $esOrigen = $idDoctor > 0 && (int) $referencia->id_doctor_origen === $idDoctor;
            $esDestino = $idDoctor > 0 && (int) $referencia->id_doctor_destino === $idDoctor;

            abort_unless($esOrigen || $esDestino, 404);
            $clinico = true;
        }

        // Recepción y administración nunca reciben el contenido clínico de la referencia.
        if ($clinico) {
            AuditoriaExpediente::registrar(
                (int) $referencia->id_paciente,
                AuditoriaExpediente::DESCARGA,
                'referencia_medica',
                $referencia->getKey(),
                'Impresión de la referencia médica'
            );
        }

        return ['referencia' => $referencia, 'clinico' => $clinico, 'codigo' => $referencia->numero_referencia];
    }

    private function constanciaCita(int $id): array
    {
        $cita = Cita::buscarCitaXId($id) ?? abort(404);

        if ($this->esMedico()) {
            abort_unless(
                $this->doctorActual() !== null && (int) $cita->id_doctor === (int) $this->doctorActual()->getKey(),
                404
            );
        }

        return ['cita' => $cita, 'codigo' => 'CITA-' . str_pad((string) $cita->getKey(), 6, '0', STR_PAD_LEFT)];
    }
}
