<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Cita;
use App\Models\Doctor;
use App\Models\Factura;
use App\Models\Ingreso;
use App\Models\Medicamento;
use App\Models\Orden;
use App\Models\Paciente;
use App\Models\Pago;
use App\Models\ReferenciaMedica;
use App\Models\Servicio;
use App\Models\Usuario;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportación de listados completos a CSV (respaldo de la información).
 *
 * Cada módulo se declara una sola vez en modulos(): quién puede exportarlo, qué
 * registros le corresponden a cada rol y qué columnas salen. La clave de cada
 * módulo es el nombre de la ruta de su listado: así el encabezado de esa pantalla
 * sabe sola si debe ofrecer el botón «Exportar».
 *
 * Reglas fijas: nunca salen contraseñas ni textos clínicos; cada rol exporta solo
 * lo que ya ve en pantalla; el archivo es UTF-8 con BOM (Excel respeta las tildes),
 * separado por comas, con fechas ISO y montos con punto decimal; las celdas que
 * Excel podría interpretar como fórmula se neutralizan; las filas se leen por
 * bloques, de modo que un listado grande no agota la memoria.
 */
class ExportacionCsv
{
    private const BLOQUE = 500;

    // ---------------------------------------------------------------- consulta

    /**
     * Módulo que corresponde a la ruta actual, si el usuario puede exportarlo.
     *
     * @return array{clave:string, titulo:string}|null
     */
    public function paraRuta(?string $ruta, ?Usuario $usuario): ?array
    {
        if ($ruta === null || $usuario === null || !$this->existe($ruta) || !$this->permitido($ruta, $usuario)) {
            return null;
        }

        return ['clave' => $ruta, 'titulo' => $this->modulos()[$ruta]['titulo']];
    }

    public function existe(string $clave): bool
    {
        return array_key_exists($clave, $this->modulos());
    }

    public function permitido(string $clave, Usuario $usuario): bool
    {
        if (!$this->existe($clave) || !$usuario->tieneRol(...$this->modulos()[$clave]['roles'])) {
            return false;
        }

        // Un médico sin registro de doctor no tiene registros propios que exportar.
        return !$usuario->tieneRol(Usuario::ROL_MEDICO) || $this->idDoctor($usuario) !== null;
    }

    /**
     * Cantidad de registros que se exportarían (para la bitácora).
     */
    public function total(string $clave, Usuario $usuario): int
    {
        return $this->consulta($clave, $usuario)->count();
    }

    // --------------------------------------------------------------- descarga

    public function descargar(string $clave, Usuario $usuario): StreamedResponse
    {
        $modulo = $this->modulos()[$clave];
        $consulta = $this->consulta($clave, $usuario);
        $columnas = $modulo['columnas'];
        $nombre = 'healthware_' . $modulo['archivo'] . '_' . now()->format('Y-m-d_Hi') . '.csv';

        return response()->streamDownload(function () use ($consulta, $columnas) {
            $salida = fopen('php://output', 'w');

            // BOM para que Excel abra el archivo como UTF-8.
            fwrite($salida, "\xEF\xBB\xBF");
            $this->escribirFila($salida, array_keys($columnas));

            foreach ($consulta->lazyById(self::BLOQUE) as $registro) {
                $this->escribirFila($salida, array_map(fn ($valor) => $valor($registro), array_values($columnas)));
            }

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * @param  resource  $salida
     * @param  array<int, mixed>  $fila
     */
    private function escribirFila($salida, array $fila): void
    {
        fputcsv($salida, array_map(fn ($celda) => $this->neutralizar($celda), $fila), ',', '"', '\\', "\r\n");
    }

    /**
     * Evita que Excel ejecute como fórmula una celda de texto que empiece con = + - @.
     */
    private function neutralizar(mixed $celda): string
    {
        $texto = (string) ($celda ?? '');

        if ($texto !== '' && !is_numeric($texto) && in_array($texto[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $texto;
        }

        return $texto;
    }

    // --------------------------------------------------------------- registro

    /**
     * Anota la exportación en la bitácora (quién, qué módulo y cuántos registros).
     */
    public function registrarEnBitacora(string $clave, int $total): void
    {
        Bitacora::registrar(
            Bitacora::EXPORTADO,
            strtoupper($clave),
            null,
            'Exportación a CSV de ' . mb_strtolower($this->modulos()[$clave]['titulo']) . ': ' . $total . ' registros.'
        );
    }

    // ---------------------------------------------------------------- módulos

    private function consulta(string $clave, Usuario $usuario): Builder
    {
        return $this->modulos()[$clave]['consulta']($usuario, $this->idDoctor($usuario));
    }

    private function idDoctor(Usuario $usuario): ?int
    {
        if (!$usuario->tieneRol(Usuario::ROL_MEDICO)) {
            return null;
        }

        return Doctor::buscarPorUsuario($usuario->getKey())?->getKey();
    }

    /**
     * @return array<string, array{titulo:string, archivo:string, roles:array<int,string>, consulta:\Closure, columnas:array<string,\Closure>}>
     */
    private function modulos(): array
    {
        $admin = Usuario::ROL_ADMINISTRADOR;
        $medico = Usuario::ROL_MEDICO;
        $recepcion = Usuario::ROL_RECEPCIONISTA;
        $contador = Usuario::ROL_CONTADOR;

        // El paciente puede estar en la papelera y aun así figurar en un documento.
        $paciente = fn () => ['paciente' => fn ($consulta) => $consulta->withTrashed()];

        return [
            'usuarios' => [
                'titulo' => 'Usuarios',
                'archivo' => 'usuarios',
                'roles' => [$admin],
                'consulta' => fn (Usuario $u) => Usuario::query()->with(['rol', 'estado']),
                'columnas' => [
                    'ID' => fn (Usuario $m) => $m->id,
                    'Nombres' => fn (Usuario $m) => $m->nombres,
                    'Apellidos' => fn (Usuario $m) => $m->apellidos,
                    'Correo' => fn (Usuario $m) => $m->correo,
                    'Teléfono' => fn (Usuario $m) => $m->telefono,
                    'Rol' => fn (Usuario $m) => $m->rol?->rol,
                    'Estado' => fn (Usuario $m) => $m->estado?->estado,
                    'Salario' => fn (Usuario $m) => $this->dinero($m->salario),
                    'Debe cambiar contraseña' => fn (Usuario $m) => $this->si($m->debe_cambiar_contrasenha),
                    'Creado' => fn (Usuario $m) => $this->fechaHora($m->created_at),
                ],
            ],

            'pacientes' => [
                'titulo' => 'Pacientes',
                'archivo' => 'pacientes',
                'roles' => [$admin, $recepcion, $medico],
                'consulta' => fn (Usuario $u, ?int $idDoctor) => Paciente::query()
                    ->with('tipoSanguineo')
                    ->when($idDoctor, fn ($q) => $q->whereIn('id', Paciente::idsAtendidosPor($idDoctor))),
                'columnas' => [
                    'ID' => fn (Paciente $m) => $m->id,
                    'Identificación' => fn (Paciente $m) => $m->numero_identificacion,
                    'Identidad provisional' => fn (Paciente $m) => $this->si($m->identidad_provisional),
                    'Nombres' => fn (Paciente $m) => $m->nombres,
                    'Apellidos' => fn (Paciente $m) => $m->apellidos,
                    'Fecha de nacimiento' => fn (Paciente $m) => $this->fecha($m->fecha_nacimiento),
                    'Género' => fn (Paciente $m) => $m->genero,
                    'Tipo sanguíneo' => fn (Paciente $m) => $m->tipoSanguineo?->tipo_sanguineo,
                    'Teléfono' => fn (Paciente $m) => $m->telefono,
                    'Correo' => fn (Paciente $m) => $m->correo,
                    'Dirección' => fn (Paciente $m) => $m->direccion,
                    'Contacto de emergencia' => fn (Paciente $m) => $m->nombre_contacto_emergencia,
                    'Teléfono del contacto' => fn (Paciente $m) => $m->telefono_contacto_emergencia,
                    'Parentesco del contacto' => fn (Paciente $m) => $m->parentesco_contacto_emergencia,
                    'Registrado' => fn (Paciente $m) => $this->fechaHora($m->created_at),
                ],
            ],

            'doctores' => [
                'titulo' => 'Doctores',
                'archivo' => 'doctores',
                'roles' => [$admin, $recepcion, $medico],
                'consulta' => fn () => Doctor::query()->with(['usuario', 'especialidad']),
                'columnas' => [
                    'ID' => fn (Doctor $m) => $m->id,
                    'Nombres' => fn (Doctor $m) => $m->usuario?->nombres,
                    'Apellidos' => fn (Doctor $m) => $m->usuario?->apellidos,
                    'Correo' => fn (Doctor $m) => $m->usuario?->correo,
                    'Teléfono' => fn (Doctor $m) => $m->usuario?->telefono,
                    'Especialidad' => fn (Doctor $m) => $m->especialidad?->especialidad,
                    'DUI' => fn (Doctor $m) => $m->dui,
                    'Número de licencia' => fn (Doctor $m) => $m->numero_licencia,
                    'Fecha de nacimiento' => fn (Doctor $m) => $this->fecha($m->fecha_nacimiento),
                    'Sexo' => fn (Doctor $m) => $m->sexo,
                ],
            ],

            'citas' => [
                'titulo' => 'Citas médicas',
                'archivo' => 'citas',
                'roles' => [$admin, $recepcion, $medico],
                'consulta' => fn (Usuario $u, ?int $idDoctor) => Cita::query()
                    ->with($paciente() + ['doctor.usuario', 'doctor.especialidad'])
                    ->when($idDoctor, fn ($q) => $q->where('id_doctor', $idDoctor)),
                'columnas' => [
                    'ID' => fn (Cita $m) => $m->id,
                    'Fecha' => fn (Cita $m) => $this->fecha($m->fecha_cita),
                    'Hora de inicio' => fn (Cita $m) => $this->hora($m->hora_inicio),
                    'Hora de fin' => fn (Cita $m) => $this->hora($m->hora_fin),
                    'Estado' => fn (Cita $m) => $m->estado,
                    'Paciente' => fn (Cita $m) => $this->nombre($m->paciente),
                    'Identificación' => fn (Cita $m) => $m->paciente?->numero_identificacion,
                    'Doctor' => fn (Cita $m) => $this->nombre($m->doctor?->usuario),
                    'Especialidad' => fn (Cita $m) => $m->doctor?->especialidad?->especialidad,
                    'Motivo' => fn (Cita $m) => $m->motivo,
                    'Creada' => fn (Cita $m) => $this->fechaHora($m->created_at),
                ],
            ],

            'referencias' => [
                'titulo' => 'Referencias médicas',
                'archivo' => 'referencias',
                'roles' => [$admin, $recepcion, $medico],
                'consulta' => fn (Usuario $u, ?int $idDoctor) => ReferenciaMedica::query()
                    ->with($paciente() + ['doctorOrigen.usuario', 'doctorDestino.usuario', 'especialidadDestino'])
                    ->when($idDoctor, fn ($q) => $q->where(
                        fn ($sub) => $sub->where('id_doctor_origen', $idDoctor)->orWhere('id_doctor_destino', $idDoctor)
                    )),
                // Sin resumen clínico, estudios ni observaciones: eso solo lo ve el médico en pantalla.
                'columnas' => [
                    'Número' => fn (ReferenciaMedica $m) => $m->numero_referencia,
                    'Fecha' => fn (ReferenciaMedica $m) => $this->fechaHora($m->fecha_referencia),
                    'Paciente' => fn (ReferenciaMedica $m) => $this->nombre($m->paciente),
                    'Identificación' => fn (ReferenciaMedica $m) => $m->paciente?->numero_identificacion,
                    'Médico de origen' => fn (ReferenciaMedica $m) => $this->nombre($m->doctorOrigen?->usuario),
                    'Médico de destino' => fn (ReferenciaMedica $m) => $this->nombre($m->doctorDestino?->usuario),
                    'Especialidad de destino' => fn (ReferenciaMedica $m) => $m->especialidadDestino?->especialidad,
                    'Prioridad' => fn (ReferenciaMedica $m) => $m->prioridad,
                    'Estado' => fn (ReferenciaMedica $m) => $m->estado,
                    'Motivo' => fn (ReferenciaMedica $m) => $m->motivo,
                ],
            ],

            'ingresos' => [
                'titulo' => 'Ingresos hospitalarios',
                'archivo' => 'ingresos',
                'roles' => [$admin, $recepcion, $medico],
                'consulta' => fn (Usuario $u, ?int $idDoctor) => Ingreso::query()
                    ->with($paciente() + ['doctor.usuario', 'orden'])
                    ->when($idDoctor, fn ($q) => $q->where(
                        fn ($sub) => $sub->where('id_doctor', $idDoctor)
                            ->orWhereIn('id_paciente', Paciente::idsAtendidosPor($idDoctor))
                    )),
                // Sin motivo, diagnóstico, observaciones ni resumen de alta: contenido clínico.
                'columnas' => [
                    'Número' => fn (Ingreso $m) => $m->numero_ingreso,
                    'Tipo' => fn (Ingreso $m) => $m->tipo_ingreso,
                    'Prioridad' => fn (Ingreso $m) => $m->prioridad,
                    'Estado' => fn (Ingreso $m) => $m->estado,
                    'Paciente' => fn (Ingreso $m) => $this->nombre($m->paciente),
                    'Identificación' => fn (Ingreso $m) => $m->paciente?->numero_identificacion,
                    'Médico responsable' => fn (Ingreso $m) => $this->nombre($m->doctor?->usuario),
                    'Fecha de ingreso' => fn (Ingreso $m) => $this->fechaHora($m->fecha_ingreso),
                    'Fecha de alta' => fn (Ingreso $m) => $this->fechaHora($m->fecha_alta),
                    'Tipo de alta' => fn (Ingreso $m) => $m->tipo_alta,
                    'Orden de cobro' => fn (Ingreso $m) => $m->orden?->numero_orden,
                ],
            ],

            'ordenes' => [
                'titulo' => 'Órdenes de servicio',
                'archivo' => 'ordenes',
                'roles' => [$admin, $medico, $recepcion, $contador],
                'consulta' => fn (Usuario $u) => Orden::query()
                    ->with($paciente() + ['creador', 'detalles'])
                    ->when(!$u->tieneRol($admin, $contador), fn ($q) => $q->where('creado_por', $u->getKey())),
                'columnas' => [
                    'Número' => fn (Orden $m) => $m->numero_orden,
                    'Fecha' => fn (Orden $m) => $this->fechaHora($m->fecha_orden),
                    'Estado' => fn (Orden $m) => $m->estado,
                    'Paciente' => fn (Orden $m) => $this->nombre($m->paciente),
                    'Identificación' => fn (Orden $m) => $m->paciente?->numero_identificacion,
                    'Total' => fn (Orden $m) => $this->dinero($m->detalles->sum('subtotal')),
                    'Creada por' => fn (Orden $m) => $this->nombre($m->creador),
                    'Notas' => fn (Orden $m) => $m->notas,
                ],
            ],

            'facturas' => [
                'titulo' => 'Facturas',
                'archivo' => 'facturas',
                'roles' => [$admin, $contador],
                'consulta' => fn () => Factura::query()->with($paciente() + ['orden', 'emisor', 'pagos']),
                'columnas' => [
                    'Número' => fn (Factura $m) => $m->numero_factura,
                    'Fecha de emisión' => fn (Factura $m) => $this->fechaHora($m->fecha_emision),
                    'Estado' => fn (Factura $m) => $m->estado,
                    'Paciente' => fn (Factura $m) => $this->nombre($m->paciente),
                    'Identificación' => fn (Factura $m) => $m->paciente?->numero_identificacion,
                    'Orden' => fn (Factura $m) => $m->orden?->numero_orden,
                    'Subtotal' => fn (Factura $m) => $this->dinero($m->subtotal),
                    'Impuesto' => fn (Factura $m) => $this->dinero($m->impuesto),
                    'Descuento' => fn (Factura $m) => $this->dinero($m->descuento),
                    'Total' => fn (Factura $m) => $this->dinero($m->total),
                    'Pagado' => fn (Factura $m) => $this->dinero($m->pagos->where('estado', 'aprobado')->sum('monto')),
                    'Emitida por' => fn (Factura $m) => $this->nombre($m->emisor),
                    'Motivo de anulación' => fn (Factura $m) => $m->motivo_anulacion,
                ],
            ],

            'pagos' => [
                'titulo' => 'Pagos',
                'archivo' => 'pagos',
                'roles' => [$admin, $contador],
                'consulta' => fn () => Pago::query()->with(['factura', 'registrador']),
                'columnas' => [
                    'Referencia' => fn (Pago $m) => $m->referencia,
                    'Fecha' => fn (Pago $m) => $this->fechaHora($m->fecha_pago),
                    'Factura' => fn (Pago $m) => $m->factura?->numero_factura,
                    'Método' => fn (Pago $m) => $m->metodo_pago,
                    'Estado' => fn (Pago $m) => $m->estado,
                    'Monto' => fn (Pago $m) => $this->dinero($m->monto),
                    'Monto recibido' => fn (Pago $m) => $this->dinero($m->monto_recibido),
                    'Cambio' => fn (Pago $m) => $this->dinero($m->cambio),
                    'Últimos dígitos' => fn (Pago $m) => $m->ultimos_digitos,
                    'Motivo de rechazo' => fn (Pago $m) => $m->motivo_rechazo,
                    'Registrado por' => fn (Pago $m) => $this->nombre($m->registrador),
                ],
            ],

            'servicios' => [
                'titulo' => 'Servicios',
                'archivo' => 'servicios',
                'roles' => [$admin, $medico, $recepcion, $contador],
                'consulta' => fn () => Servicio::query(),
                'columnas' => [
                    'ID' => fn (Servicio $m) => $m->id,
                    'Servicio' => fn (Servicio $m) => $m->servicio,
                    'Descripción' => fn (Servicio $m) => $m->descripcion,
                    'Precio' => fn (Servicio $m) => $this->dinero($m->precio),
                ],
            ],

            'medicamentos' => [
                'titulo' => 'Medicamentos',
                'archivo' => 'medicamentos',
                'roles' => [$admin, $medico],
                'consulta' => fn () => Medicamento::query(),
                'columnas' => [
                    'ID' => fn (Medicamento $m) => $m->id,
                    'Nombre' => fn (Medicamento $m) => $m->nombre,
                    'Principio activo' => fn (Medicamento $m) => $m->principio_activo,
                    'Presentación' => fn (Medicamento $m) => $m->presentacion,
                    'Concentración' => fn (Medicamento $m) => $m->concentracion,
                    'Descripción' => fn (Medicamento $m) => $m->descripcion,
                    'Precio' => fn (Medicamento $m) => $this->dinero($m->precio),
                ],
            ],

            'bitacora' => [
                'titulo' => 'Bitácora del sistema',
                'archivo' => 'bitacora',
                'roles' => [$admin],
                'consulta' => fn () => Bitacora::query(),
                'columnas' => [
                    'ID' => fn (Bitacora $m) => $m->id,
                    'Fecha' => fn (Bitacora $m) => $this->fechaHora($m->created_at),
                    'Usuario' => fn (Bitacora $m) => $m->usuario_nombre,
                    'Evento' => fn (Bitacora $m) => $m->evento,
                    'Módulo' => fn (Bitacora $m) => $m->modulo,
                    'Registro' => fn (Bitacora $m) => $m->registro_id,
                    'Descripción' => fn (Bitacora $m) => $m->descripcion,
                    'IP' => fn (Bitacora $m) => $m->ip_address,
                ],
            ],
        ];
    }

    // --------------------------------------------------------------- formatos

    private function fecha(mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }

        return $valor instanceof DateTimeInterface ? $valor->format('Y-m-d') : substr((string) $valor, 0, 10);
    }

    private function fechaHora(mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }

        return $valor instanceof DateTimeInterface ? $valor->format('Y-m-d H:i:s') : substr((string) $valor, 0, 19);
    }

    private function hora(mixed $valor): string
    {
        return $valor === null || $valor === '' ? '' : substr((string) $valor, 0, 5);
    }

    private function dinero(mixed $valor): string
    {
        return $valor === null || $valor === '' ? '' : number_format((float) $valor, 2, '.', '');
    }

    private function si(mixed $valor): string
    {
        return $valor ? 'Sí' : 'No';
    }

    private function nombre(?Model $modelo): string
    {
        return $modelo ? trim(($modelo->nombres ?? '') . ' ' . ($modelo->apellidos ?? '')) : '';
    }
}
