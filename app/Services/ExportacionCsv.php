<?php

namespace App\Services;

use App\Models\AccesoExcepcional;
use App\Models\Alergia;
use App\Models\AuditoriaExpediente;
use App\Models\Bitacora;
use App\Models\Camilla;
use App\Models\Cita;
use App\Models\CondicionMedica;
use App\Models\Diagnostico;
use App\Models\Doctor;
use App\Models\Especialidad;
use App\Models\Estado;
use App\Models\Factura;
use App\Models\HorarioDoctor;
use App\Models\Ingreso;
use App\Models\Medicamento;
use App\Models\Orden;
use App\Models\Paciente;
use App\Models\Pago;
use App\Models\Receta;
use App\Models\ReferenciaMedica;
use App\Models\RelacionAsistencial;
use App\Models\Rol;
use App\Models\Sala;
use App\Models\Servicio;
use App\Models\Ticket;
use App\Models\TipoSala;
use App\Models\TipoSanguineo;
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
 * Excepción al criterio de «sin contenido clínico»: el CSV de recetas incluye los medicamentos,
 * como respaldo del médico y para entregarlo en casos excepcionales, y solo con acceso al expediente.
 *
 * Módulos que se pueden exportar: los listados principales (fase E1) y los catálogos, la
 * hospitalización, el personal, la seguridad y el soporte (fase E2). El contenido clínico
 * (expedientes, notas, signos vitales) y lo personal (tareas, notificaciones, anuncios) no se
 * exporta.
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

    /** Día de la semana según ISO (1 = lunes). */
    private const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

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
        if (!$this->existe($clave)) {
            return false;
        }

        $modulo = $this->modulos()[$clave];

        if (!$usuario->tieneRol(...$modulo['roles'])) {
            return false;
        }

        // En los módulos que el médico ve solo en lo suyo, sin registro de doctor no hay nada que exportar.
        return !($modulo['doctor'] ?? false)
            || !$usuario->tieneRol(Usuario::ROL_MEDICO)
            || $this->idDoctor($usuario) !== null;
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
        $filas = $modulo['filas'] ?? null;
        $nombre = 'healthware_' . $modulo['archivo'] . '_' . now()->format('Y-m-d_Hi') . '.csv';

        return response()->streamDownload(function () use ($consulta, $columnas, $filas, $usuario) {
            $salida = fopen('php://output', 'w');

            // BOM para que Excel abra el archivo como UTF-8.
            fwrite($salida, "\xEF\xBB\xBF");
            $this->escribirFila($salida, array_keys($columnas));

            foreach ($consulta->lazyById(self::BLOQUE) as $registro) {
                if ($filas === null) {
                    $this->escribirFila($salida, array_map(fn ($valor) => $valor($registro), array_values($columnas)));

                    continue;
                }

                // Módulos que salen en varias filas por registro (por ejemplo, una por medicamento).
                foreach ($filas($registro, $usuario) as $fila) {
                    $this->escribirFila($salida, $fila);
                }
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

    /** @var array<int, array<int, int>> Pacientes con acceso excepcional vigente, por usuario. */
    private array $accesosVigentes = [];

    /**
     * ¿Puede el usuario ver el contenido clínico de este paciente? El médico, en los pacientes
     * que ya limita la consulta del módulo; el administrador, solo con acceso excepcional vigente.
     */
    private function puedeVerClinico(Usuario $usuario, int $idPaciente): bool
    {
        if (!$usuario->tieneRol(Usuario::ROL_ADMINISTRADOR)) {
            return $usuario->tieneRol(Usuario::ROL_MEDICO);
        }

        $this->accesosVigentes[$usuario->getKey()] ??= AccesoExcepcional::query()
            ->vigentes()
            ->where('id_usuario', $usuario->getKey())
            ->pluck('id_paciente')
            ->map(fn ($id) => (int) $id)
            ->all();

        return in_array($idPaciente, $this->accesosVigentes[$usuario->getKey()], true);
    }

    private function idDoctor(Usuario $usuario): ?int
    {
        if (!$usuario->tieneRol(Usuario::ROL_MEDICO)) {
            return null;
        }

        return Doctor::buscarPorUsuario($usuario->getKey())?->getKey();
    }

    /**
     * Si un módulo trae «filas», esa función arma las filas de cada registro (en el orden de
     * «columnas», que solo aporta los encabezados); si no, sale una fila por registro.
     *
     * @return array<string, array{titulo:string, archivo:string, roles:array<int,string>, doctor?:bool, consulta:\Closure, columnas:array<string,\Closure>, filas?:\Closure}>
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
                    'Verificación del correo' => fn (Usuario $m) => $m->verificacion_cuenta,
                    'Creado' => fn (Usuario $m) => $this->fechaHora($m->created_at),
                ],
            ],

            'pacientes' => [
                'titulo' => 'Pacientes',
                'archivo' => 'pacientes',
                'doctor' => true,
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
                'doctor' => true,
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
                'doctor' => true,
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
                'doctor' => true,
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
                    'IVA incluido' => fn (Factura $m) => $this->dinero($m->impuesto),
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

            // ------------------------------------------------------------ E2 · catálogos

            'especialidades' => $this->catalogo('Especialidades', 'especialidades', [$admin, $recepcion, $medico], Especialidad::class, 'Especialidad', 'especialidad'),
            'tipos-sanguineos' => $this->catalogo('Tipos sanguíneos', 'tipos_sanguineos', [$admin, $recepcion, $medico], TipoSanguineo::class, 'Tipo sanguíneo', 'tipo_sanguineo'),
            'diagnosticos' => $this->catalogo('Diagnósticos', 'diagnosticos', [$admin, $medico], Diagnostico::class, 'Diagnóstico', 'diagnostico'),
            'condiciones-medicas' => $this->catalogo('Condiciones médicas', 'condiciones_medicas', [$admin, $medico], CondicionMedica::class, 'Condición médica', 'condicion_medica'),
            'alergias' => $this->catalogo('Alergias', 'alergias', [$admin, $medico], Alergia::class, 'Alergia', 'alergia'),
            'estados' => $this->catalogo('Estados de usuario', 'estados', [$admin], Estado::class, 'Estado', 'estado'),
            'roles' => $this->catalogo('Roles', 'roles', [$admin], Rol::class, 'Rol', 'rol'),

            // ------------------------------------------------------- E2 · hospitalización

            'tipos_sala' => [
                'titulo' => 'Tipos de sala',
                'archivo' => 'tipos_sala',
                'roles' => [$admin, $recepcion, $medico],
                'consulta' => fn () => TipoSala::query()->with('servicio')->withCount('salas'),
                'columnas' => [
                    'ID' => fn (TipoSala $m) => $m->id,
                    'Nombre' => fn (TipoSala $m) => $m->nombre,
                    'Descripción' => fn (TipoSala $m) => $m->descripcion,
                    'Servicio de cobro' => fn (TipoSala $m) => $m->servicio?->servicio,
                    'Tarifa diaria' => fn (TipoSala $m) => $this->dinero($m->tarifaDiaria()),
                    'Es de emergencia' => fn (TipoSala $m) => $this->si($m->es_emergencia),
                    'Salas' => fn (TipoSala $m) => $m->salas_count,
                ],
            ],

            'salas' => [
                'titulo' => 'Salas',
                'archivo' => 'salas',
                'roles' => [$admin, $recepcion, $medico],
                'consulta' => fn () => Sala::query()->with('tipoSala')->withCount('camillas'),
                'columnas' => [
                    'ID' => fn (Sala $m) => $m->id,
                    'Código' => fn (Sala $m) => $m->codigo,
                    'Nombre' => fn (Sala $m) => $m->nombre,
                    'Tipo de sala' => fn (Sala $m) => $m->tipoSala?->nombre,
                    'Ubicación' => fn (Sala $m) => $m->ubicacion,
                    'Activa' => fn (Sala $m) => $this->si($m->activa),
                    'Camillas' => fn (Sala $m) => $m->camillas_count,
                ],
            ],

            'camillas' => [
                'titulo' => 'Camillas',
                'archivo' => 'camillas',
                'roles' => [$admin, $recepcion, $medico],
                'consulta' => fn () => Camilla::query()->with('sala.tipoSala'),
                'columnas' => [
                    'ID' => fn (Camilla $m) => $m->id,
                    'Código' => fn (Camilla $m) => $m->codigo,
                    'Sala' => fn (Camilla $m) => $m->sala?->nombre,
                    'Tipo de sala' => fn (Camilla $m) => $m->sala?->tipoSala?->nombre,
                    'Estado' => fn (Camilla $m) => $m->estado,
                    'Observaciones' => fn (Camilla $m) => $m->observaciones,
                ],
            ],

            // ------------------------------------------------------------ E2 · personal

            'horarios' => [
                'titulo' => 'Horarios de doctores',
                'archivo' => 'horarios',
                'doctor' => true,
                'roles' => [$admin, $recepcion, $medico],
                'consulta' => fn (Usuario $u, ?int $idDoctor) => HorarioDoctor::query()
                    ->with(['doctor.usuario', 'doctor.especialidad'])
                    ->when($idDoctor, fn ($q) => $q->where('id_doctor', $idDoctor)),
                'columnas' => [
                    'ID' => fn (HorarioDoctor $m) => $m->id,
                    'Doctor' => fn (HorarioDoctor $m) => $this->nombre($m->doctor?->usuario),
                    'Especialidad' => fn (HorarioDoctor $m) => $m->doctor?->especialidad?->especialidad,
                    'Día' => fn (HorarioDoctor $m) => self::DIAS[(int) $m->dia_semana] ?? $m->dia_semana,
                    'Hora de inicio' => fn (HorarioDoctor $m) => $this->hora($m->hora_inicio),
                    'Hora de fin' => fn (HorarioDoctor $m) => $this->hora($m->hora_fin),
                ],
            ],

            'relaciones' => [
                'titulo' => 'Relaciones asistenciales',
                'archivo' => 'relaciones_asistenciales',
                'doctor' => true,
                'roles' => [$admin, $medico],
                'consulta' => fn (Usuario $u, ?int $idDoctor) => RelacionAsistencial::query()
                    ->with($paciente() + ['doctor.usuario', 'doctor.especialidad', 'referenciaMedica'])
                    ->when($idDoctor, fn ($q) => $q->where('id_doctor', $idDoctor)),
                // Sin motivo ni motivo de cierre: texto libre del expediente.
                'columnas' => [
                    'ID' => fn (RelacionAsistencial $m) => $m->id,
                    'Paciente' => fn (RelacionAsistencial $m) => $this->nombre($m->paciente),
                    'Identificación' => fn (RelacionAsistencial $m) => $m->paciente?->numero_identificacion,
                    'Doctor' => fn (RelacionAsistencial $m) => $this->nombre($m->doctor?->usuario),
                    'Especialidad' => fn (RelacionAsistencial $m) => $m->doctor?->especialidad?->especialidad,
                    'Tipo' => fn (RelacionAsistencial $m) => $m->tipo_relacion,
                    'Estado' => fn (RelacionAsistencial $m) => $m->estado,
                    'Inicio' => fn (RelacionAsistencial $m) => $this->fechaHora($m->fecha_inicio),
                    'Fin' => fn (RelacionAsistencial $m) => $this->fechaHora($m->fecha_fin),
                    'Cita' => fn (RelacionAsistencial $m) => $m->id_cita,
                    'Referencia' => fn (RelacionAsistencial $m) => $m->referenciaMedica?->numero_referencia,
                ],
            ],

            'recetas' => [
                'titulo' => 'Recetas',
                'archivo' => 'recetas',
                'doctor' => true,
                'roles' => [$admin, $medico],
                'consulta' => fn (Usuario $u, ?int $idDoctor) => Receta::query()
                    ->with(['registroMedico' => fn ($q) => $q->with($paciente() + ['doctor.usuario']), 'detalles.medicamento'])
                    ->when($idDoctor, fn ($q) => $q->whereHas(
                        'registroMedico',
                        fn ($registro) => $registro->whereIn('id_paciente', Paciente::idsAtendidosPor($idDoctor))
                    )),
                // Una fila por medicamento recetado. El contenido clínico (medicamentos, dosis,
                // indicaciones y notas) sale solo si el usuario puede consultar ese expediente:
                // el médico en sus pacientes y el administrador solo con acceso excepcional vigente.
                'columnas' => [
                    'ID' => null,
                    'Fecha de prescripción' => null,
                    'Paciente' => null,
                    'Identificación' => null,
                    'Médico' => null,
                    'Medicamento' => null,
                    'Principio activo' => null,
                    'Presentación' => null,
                    'Concentración' => null,
                    'Dosis' => null,
                    'Frecuencia' => null,
                    'Duración' => null,
                    'Vía de administración' => null,
                    'Indicaciones' => null,
                    'Notas de la receta' => null,
                ],
                'filas' => function (Receta $receta, Usuario $u) {
                    $registro = $receta->registroMedico;
                    $base = [
                        $receta->id,
                        $this->fechaHora($receta->fecha_prescripcion),
                        $this->nombre($registro?->paciente),
                        $registro?->paciente?->numero_identificacion,
                        $this->nombre($registro?->doctor?->usuario),
                    ];
                    $vacias = array_fill(0, 10, '');

                    if (!$this->puedeVerClinico($u, (int) $registro?->id_paciente)) {
                        return [array_merge($base, $vacias)];
                    }

                    if ($receta->detalles->isEmpty()) {
                        return [array_merge($base, array_slice($vacias, 0, 9), [$receta->notas])];
                    }

                    return $receta->detalles->map(fn ($d) => array_merge($base, [
                        $d->medicamento?->nombre,
                        $d->medicamento?->principio_activo,
                        $d->medicamento?->presentacion,
                        $d->medicamento?->concentracion,
                        $d->dosis,
                        $d->frecuencia,
                        $d->duracion,
                        $d->via_administracion,
                        $d->instrucciones,
                        $receta->notas,
                    ]))->all();
                },
            ],

            // ------------------------------------------------- E2 · seguridad y soporte

            'accesos_excepcionales' => [
                'titulo' => 'Accesos excepcionales',
                'archivo' => 'accesos_excepcionales',
                'roles' => [$admin, $medico],
                'consulta' => fn (Usuario $u) => AccesoExcepcional::query()
                    ->with($paciente() + ['usuario.rol', 'revisor'])
                    ->when(!$u->tieneRol($admin), fn ($q) => $q->where('id_usuario', $u->getKey())),
                'columnas' => [
                    'ID' => fn (AccesoExcepcional $m) => $m->id,
                    'Paciente' => fn (AccesoExcepcional $m) => $this->nombre($m->paciente),
                    'Identificación' => fn (AccesoExcepcional $m) => $m->paciente?->numero_identificacion,
                    'Usuario' => fn (AccesoExcepcional $m) => $this->nombre($m->usuario),
                    'Rol' => fn (AccesoExcepcional $m) => $m->usuario?->rol?->rol,
                    'Inicio' => fn (AccesoExcepcional $m) => $this->fechaHora($m->fecha_inicio),
                    'Expira' => fn (AccesoExcepcional $m) => $this->fechaHora($m->fecha_expiracion),
                    'Estado' => fn (AccesoExcepcional $m) => $m->estadoVisible(),
                    'Motivo' => fn (AccesoExcepcional $m) => $m->motivo,
                    'Revisado por' => fn (AccesoExcepcional $m) => $this->nombre($m->revisor),
                    'Revisado en' => fn (AccesoExcepcional $m) => $this->fechaHora($m->revisado_en),
                    'Observación de la revisión' => fn (AccesoExcepcional $m) => $m->observacion_revision,
                    'IP' => fn (AccesoExcepcional $m) => $m->ip,
                ],
            ],

            'auditoria_expedientes' => [
                'titulo' => 'Auditoría de expedientes',
                'archivo' => 'auditoria_expedientes',
                'roles' => [$admin],
                'consulta' => fn () => AuditoriaExpediente::query()->with($paciente() + ['usuario', 'doctor.usuario']),
                // Sin «datos relevantes»: puede traer contenido del expediente.
                'columnas' => [
                    'ID' => fn (AuditoriaExpediente $m) => $m->id,
                    'Fecha' => fn (AuditoriaExpediente $m) => $this->fechaHora($m->created_at),
                    'Acción' => fn (AuditoriaExpediente $m) => $m->tipo_accion,
                    'Entidad' => fn (AuditoriaExpediente $m) => $m->entidad,
                    'ID del registro' => fn (AuditoriaExpediente $m) => $m->id_registro,
                    'Paciente' => fn (AuditoriaExpediente $m) => $this->nombre($m->paciente),
                    'Identificación' => fn (AuditoriaExpediente $m) => $m->paciente?->numero_identificacion,
                    'Usuario' => fn (AuditoriaExpediente $m) => $this->nombre($m->usuario),
                    'Doctor' => fn (AuditoriaExpediente $m) => $this->nombre($m->doctor?->usuario),
                    'Motivo' => fn (AuditoriaExpediente $m) => $m->motivo,
                    'IP' => fn (AuditoriaExpediente $m) => $m->ip,
                ],
            ],

            'tickets' => [
                'titulo' => 'Tickets de soporte',
                'archivo' => 'tickets',
                'roles' => [$admin, $medico, $recepcion, $contador],
                'consulta' => fn (Usuario $u) => Ticket::query()
                    ->with(['usuario', 'administrador'])
                    ->when(!$u->tieneRol($admin), fn ($q) => $q->where('id_usuario', $u->getKey())),
                // Sin descripción ni resolución: texto libre.
                'columnas' => [
                    'Código' => fn (Ticket $m) => $m->codigo(),
                    'Título' => fn (Ticket $m) => $m->titulo,
                    'Tipo' => fn (Ticket $m) => $m->tipo,
                    'Prioridad' => fn (Ticket $m) => $m->prioridad,
                    'Estado' => fn (Ticket $m) => $m->estado,
                    'Módulo afectado' => fn (Ticket $m) => $m->modulo_afectado,
                    'Reportado por' => fn (Ticket $m) => $this->nombre($m->usuario),
                    'Atendido por' => fn (Ticket $m) => $this->nombre($m->administrador),
                    'Creado' => fn (Ticket $m) => $this->fechaHora($m->created_at),
                    'Tomado' => fn (Ticket $m) => $this->fechaHora($m->tomado_en),
                    'Finalizado' => fn (Ticket $m) => $this->fechaHora($m->finalizado_en),
                ],
            ],
        ];
    }

    /**
     * Catálogo sencillo de tres columnas: ID, nombre y descripción.
     *
     * @param  array<int, string>  $roles
     * @param  class-string<Model>  $modelo
     * @return array{titulo:string, archivo:string, roles:array<int,string>, consulta:\Closure, columnas:array<string,\Closure>}
     */
    private function catalogo(string $titulo, string $archivo, array $roles, string $modelo, string $etiqueta, string $campo): array
    {
        return [
            'titulo' => $titulo,
            'archivo' => $archivo,
            'roles' => $roles,
            'consulta' => fn () => $modelo::query(),
            'columnas' => [
                'ID' => fn (Model $m) => $m->getKey(),
                $etiqueta => fn (Model $m) => $m->{$campo},
                'Descripción' => fn (Model $m) => $m->descripcion,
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
