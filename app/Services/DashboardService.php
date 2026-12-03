<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\Ingreso;
use App\Models\Sala;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Datos de los dashboards. No calcula nada: lee las vistas de MySQL (migración
 * create_vistas_dashboard), que ya vienen agrupadas por día, y entrega las
 * series de los últimos 12 meses para que el navegador filtre por período sin
 * volver al servidor. Cada rol recibe solo lo suyo; el servidor decide qué se
 * entrega (el navegador nunca elige el médico ni el rol).
 */
class DashboardService
{
    /** Meses hacia atrás (desde el día 1) que se entregan al navegador. */
    private const MESES_VENTANA = 12;

    /**
     * @return array<string, mixed>
     */
    public function datos(Usuario $usuario): array
    {
        return match (true) {
            $usuario->tieneRol(Usuario::ROL_ADMINISTRADOR) => $this->administrador(),
            $usuario->tieneRol(Usuario::ROL_MEDICO) => $this->medico($this->idDoctor($usuario) ?? abort(404)),
            $usuario->tieneRol(Usuario::ROL_RECEPCIONISTA) => $this->recepcionista(),
            $usuario->tieneRol(Usuario::ROL_CONTADOR) => $this->contador(),
            default => abort(404),
        };
    }

    /**
     * Roles que ya tienen dashboard con datos (el médico, además, debe tener
     * su registro de doctor).
     */
    public function disponiblePara(Usuario $usuario): bool
    {
        if ($usuario->tieneRol(Usuario::ROL_MEDICO)) {
            return $this->idDoctor($usuario) !== null;
        }

        return $usuario->tieneRol(
            Usuario::ROL_ADMINISTRADOR,
            Usuario::ROL_RECEPCIONISTA,
            Usuario::ROL_CONTADOR
        );
    }

    // ------------------------------------------------------------------ roles

    /**
     * @return array<string, mixed>
     */
    private function administrador(): array
    {
        $desde = $this->inicioDeVentana();

        return $this->base('administrador', $desde, [
            'accesos_excepcionales' => 'accesos_excepcionales',
            'tickets' => 'tickets',
            'referencias' => 'referencias',
            'ingresos' => 'ingresos',
            'facturas' => 'facturas',
            'pagos' => 'pagos',
        ]) + [
            'series' => [
                'citas_por_dia' => $this->serie('vista_citas_por_dia', $desde),
                'citas_por_especialidad_dia' => $this->serie('vista_citas_por_especialidad_dia', $desde),
                'facturacion_por_dia' => $this->serie('vista_facturacion_por_dia', $desde),
                'pagos_por_dia' => $this->serie('vista_pagos_por_dia', $desde),
                'servicios_por_dia' => $this->serie('vista_servicios_por_dia', $desde),
                'pacientes_nuevos_por_dia' => $this->serie('vista_pacientes_nuevos_por_dia', $desde),
                'ingresos_por_dia' => $this->serie('vista_ingresos_por_dia', $desde),
                'altas_por_dia' => $this->serie('vista_altas_por_dia', $desde),
            ],
            'actual' => [
                'cartera_por_tramo' => DB::table('vista_cartera_por_tramo')->orderBy('orden')->get(),
                'ocupacion_por_sala' => Sala::ocupacion(),
                'resumen_hospitalario' => Ingreso::resumenHospitalario(),
                'ingresos_activos' => Ingreso::activosParaDashboard(),
                'atencion' => DB::table('vista_atencion_administrativa')->first(),
                'usuarios_por_estado' => Usuario::estadosDeUsuario(),
            ],
        ];
    }

    /**
     * Solo la agenda, los ingresos y las referencias del médico indicado.
     *
     * @return array<string, mixed>
     */
    private function medico(int $idDoctor): array
    {
        $desde = $this->inicioDeVentana();

        return $this->base('medico', $desde, [
            'citas' => 'citas',
            'referencias' => 'referencias',
            'ingresos' => 'ingresos',
            'pacientes' => 'pacientes',
        ]) + [
            'series' => [
                'citas_por_dia' => $this->serie('vista_citas_por_doctor_dia', $desde, ['id_doctor' => $idDoctor]),
            ],
            'actual' => [
                'agenda' => $this->agenda($idDoctor),
                'ingresos_activos' => Ingreso::activosParaDashboard($idDoctor),
                'referencias_recibidas' => DB::table('vista_referencias_resumen')
                    ->where('estado', 'pendiente')
                    ->where('id_doctor_destino', $idDoctor)
                    ->get(),
                'referencias_enviadas' => DB::table('vista_referencias_resumen')
                    ->where('estado', 'pendiente')
                    ->where('id_doctor_origen', $idDoctor)
                    ->get(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function recepcionista(): array
    {
        $desde = $this->inicioDeVentana();

        return $this->base('recepcionista', $desde, [
            'citas' => 'citas',
            'referencias' => 'referencias',
            'ingresos' => 'ingresos',
            'camillas' => 'camillas',
            'pacientes' => 'pacientes',
        ]) + [
            'series' => [
                'citas_por_dia' => $this->serie('vista_citas_por_dia', $desde),
                'citas_por_especialidad_dia' => $this->serie('vista_citas_por_especialidad_dia', $desde),
                'pacientes_nuevos_por_dia' => $this->serie('vista_pacientes_nuevos_por_dia', $desde),
            ],
            'actual' => [
                'agenda' => $this->agenda(),
                'referencias_pendientes' => DB::table('vista_referencias_resumen')->where('estado', 'pendiente')->get(),
                'resumen_hospitalario' => Ingreso::resumenHospitalario(),
                'ocupacion_por_sala' => Sala::ocupacion(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function contador(): array
    {
        $desde = $this->inicioDeVentana();

        return $this->base('contador', $desde, [
            'ordenes' => 'ordenes',
            'facturas' => 'facturas',
            'pagos' => 'pagos',
        ]) + [
            'series' => [
                'facturacion_por_dia' => $this->serie('vista_facturacion_por_dia', $desde),
                'pagos_por_dia' => $this->serie('vista_pagos_por_dia', $desde),
                'servicios_por_dia' => $this->serie('vista_servicios_por_dia', $desde),
                'cobro_hospitalario_por_dia' => $this->serie('vista_cobro_hospitalario_por_dia', $desde),
            ],
            'actual' => [
                'cartera_por_tramo' => DB::table('vista_cartera_por_tramo')->orderBy('orden')->get(),
                'ordenes_por_facturar' => DB::table('vista_ordenes_por_facturar')->first(),
            ],
        ];
    }

    // ---------------------------------------------------------------- ayudas

    private function idDoctor(Usuario $usuario): ?int
    {
        return Doctor::buscarPorUsuario($usuario->getKey())?->getKey();
    }

    /**
     * Citas de hoy y los próximos 14 días (vista_agenda_proxima), de un médico o de todos.
     *
     * @return array<int, object>
     */
    private function agenda(?int $idDoctor = null): array
    {
        return DB::table('vista_agenda_proxima')
            ->when($idDoctor, fn ($consulta) => $consulta->where('id_doctor', $idDoctor))
            ->orderBy('fecha_cita')
            ->orderBy('hora_inicio')
            ->get()
            ->all();
    }

    /**
     * Encabezado común de la respuesta: fecha del servidor, ventana de datos y
     * enlaces a las pantallas que el dashboard menciona (solo los que existen).
     *
     * @param  array<string, string>  $enlaces  clave => nombre de ruta
     * @return array<string, mixed>
     */
    private function base(string $rol, Carbon $desde, array $enlaces): array
    {
        $hoy = Carbon::today();

        return [
            'rol' => $rol,
            'hoy' => $hoy->toDateString(),
            'desde' => $desde->toDateString(),
            'dias_estancia_prolongada' => Ingreso::DIAS_ESTANCIA_PROLONGADA,
            'enlaces' => collect($enlaces)
                ->filter(fn (string $ruta) => Route::has($ruta))
                ->map(fn (string $ruta) => route($ruta, [], false))
                ->all(),
        ];
    }

    private function inicioDeVentana(): Carbon
    {
        return Carbon::today()->subMonths(self::MESES_VENTANA)->startOfMonth();
    }

    /**
     * Filas de una vista desde la fecha indicada, en orden cronológico.
     *
     * @param  array<string, mixed>  $filtros  columna => valor (por ejemplo id_doctor)
     * @return array<int, object>
     */
    private function serie(string $vista, Carbon $desde, array $filtros = []): array
    {
        return DB::table($vista)
            ->where('fecha', '>=', $desde->toDateString())
            ->where($filtros)
            ->orderBy('fecha')
            ->get()
            ->all();
    }
}
