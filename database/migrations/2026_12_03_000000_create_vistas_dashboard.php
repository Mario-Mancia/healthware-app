<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Todas las vistas que alimentan los dashboards. La base de datos hace el
     * trabajo (agrupar, sumar, clasificar) y Laravel solo lee con DB::table().
     * Las series vienen por día para que el navegador pueda filtrar por período
     * sin volver al servidor. Ninguna vista incluye datos clínicos; solo la de
     * agenda trae el nombre del paciente (citas de hoy en adelante).
     *
     * USUARIOS
     *   vista_usuarios_por_estado
     * CITAS
     *   vista_citas_por_dia, vista_citas_por_doctor_dia, vista_citas_por_especialidad_dia,
     *   vista_agenda_proxima, vista_pacientes_nuevos_por_dia
     * FACTURACIÓN
     *   vista_facturacion_por_dia, vista_pagos_por_dia, vista_cartera_por_tramo,
     *   vista_ordenes_por_facturar, vista_servicios_por_dia
     * REFERENCIAS Y ATENCIÓN ADMINISTRATIVA
     *   vista_referencias_resumen, vista_atencion_administrativa
     * HOSPITALIZACIÓN
     *   vista_ingresos_activos, vista_ocupacion_por_sala, vista_resumen_hospitalario,
     *   vista_ingresos_por_dia, vista_altas_por_dia, vista_cobro_hospitalario_por_dia
     */
    public function up(): void
    {
        // ------------------------------------------------------------ USUARIOS

        DB::statement('
            CREATE OR REPLACE VIEW vista_usuarios_por_estado AS
            SELECT
                e.estado AS nombre_estado,
                COUNT(u.id) AS total_usuarios
            FROM estados e
            LEFT JOIN usuarios u ON u.id_estado = e.id
            GROUP BY e.id, e.estado
        ');

        // --------------------------------------------------------------- CITAS

        // Todas las citas de la clínica por día y estado.
        DB::statement('
            CREATE OR REPLACE VIEW vista_citas_por_dia AS
            SELECT
                c.fecha_cita AS fecha,
                c.estado,
                COUNT(*) AS total
            FROM citas c
            GROUP BY c.fecha_cita, c.estado
        ');

        // Por médico (el dashboard del médico filtra por su id_doctor).
        DB::statement('
            CREATE OR REPLACE VIEW vista_citas_por_doctor_dia AS
            SELECT
                c.fecha_cita AS fecha,
                c.id_doctor,
                c.estado,
                COUNT(*) AS total,
                COUNT(DISTINCT c.id_paciente) AS pacientes
            FROM citas c
            GROUP BY c.fecha_cita, c.id_doctor, c.estado
        ');

        // Demanda por especialidad (la del médico de la cita).
        DB::statement('
            CREATE OR REPLACE VIEW vista_citas_por_especialidad_dia AS
            SELECT
                c.fecha_cita AS fecha,
                esp.id AS id_especialidad,
                esp.especialidad,
                c.estado,
                COUNT(*) AS total
            FROM citas c
            INNER JOIN doctores d ON d.id = c.id_doctor
            INNER JOIN especialidades esp ON esp.id = d.especialidad_id
            GROUP BY c.fecha_cita, esp.id, esp.especialidad, c.estado
        ');

        // Agenda de hoy y los próximos 14 días (sin las canceladas).
        DB::statement("
            CREATE OR REPLACE VIEW vista_agenda_proxima AS
            SELECT
                c.id AS id_cita,
                c.fecha_cita,
                c.hora_inicio,
                c.hora_fin,
                c.estado,
                c.id_doctor,
                CONCAT(p.nombres, ' ', p.apellidos) AS paciente,
                CONCAT(u.nombres, ' ', u.apellidos) AS doctor,
                esp.especialidad
            FROM citas c
            INNER JOIN pacientes p ON p.id = c.id_paciente
            INNER JOIN doctores d ON d.id = c.id_doctor
            INNER JOIN usuarios u ON u.id = d.usuario_id
            INNER JOIN especialidades esp ON esp.id = d.especialidad_id
            WHERE c.fecha_cita >= CURDATE()
              AND c.fecha_cita <= DATE_ADD(CURDATE(), INTERVAL 14 DAY)
              AND c.estado <> 'cancelada'
        ");

        DB::statement('
            CREATE OR REPLACE VIEW vista_pacientes_nuevos_por_dia AS
            SELECT
                DATE(p.created_at) AS fecha,
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN p.identidad_provisional = 1 THEN 1 ELSE 0 END), 0) AS provisionales
            FROM pacientes p
            WHERE p.deleted_at IS NULL
            GROUP BY DATE(p.created_at)
        ');

        // -------------------------------------------------------- FACTURACIÓN

        // Facturas emitidas por día; las anuladas se separan y no cuentan como facturado.
        DB::statement("
            CREATE OR REPLACE VIEW vista_facturacion_por_dia AS
            SELECT
                DATE(f.fecha_emision) AS fecha,
                COALESCE(SUM(CASE WHEN f.estado <> 'cancelada' THEN 1 ELSE 0 END), 0) AS facturas,
                COALESCE(SUM(CASE WHEN f.estado <> 'cancelada' THEN f.subtotal ELSE 0 END), 0) AS subtotal,
                COALESCE(SUM(CASE WHEN f.estado <> 'cancelada' THEN f.impuesto ELSE 0 END), 0) AS impuesto,
                COALESCE(SUM(CASE WHEN f.estado <> 'cancelada' THEN f.total ELSE 0 END), 0) AS total_facturado,
                COALESCE(SUM(CASE WHEN f.estado = 'cancelada' THEN 1 ELSE 0 END), 0) AS anuladas,
                COALESCE(SUM(CASE WHEN f.estado = 'cancelada' THEN f.total ELSE 0 END), 0) AS total_anulado
            FROM facturas f
            GROUP BY DATE(f.fecha_emision)
        ");

        // Pagos por día, método y resultado (lo cobrado son los aprobados).
        DB::statement('
            CREATE OR REPLACE VIEW vista_pagos_por_dia AS
            SELECT
                DATE(p.fecha_pago) AS fecha,
                p.metodo_pago,
                p.estado,
                COUNT(*) AS pagos,
                COALESCE(SUM(p.monto), 0) AS monto
            FROM pagos p
            GROUP BY DATE(p.fecha_pago), p.metodo_pago, p.estado
        ');

        // Saldo por cobrar según antigüedad de la factura (pendientes y con pago parcial).
        DB::statement("
            CREATE OR REPLACE VIEW vista_cartera_por_tramo AS
            SELECT
                x.tramo,
                MIN(x.orden) AS orden,
                COUNT(*) AS facturas,
                COALESCE(SUM(x.saldo), 0) AS saldo
            FROM (
                SELECT
                    CASE
                        WHEN DATEDIFF(CURDATE(), DATE(f.fecha_emision)) <= 30 THEN '0-30 días'
                        WHEN DATEDIFF(CURDATE(), DATE(f.fecha_emision)) <= 60 THEN '31-60 días'
                        ELSE 'Más de 60 días'
                    END AS tramo,
                    CASE
                        WHEN DATEDIFF(CURDATE(), DATE(f.fecha_emision)) <= 30 THEN 1
                        WHEN DATEDIFF(CURDATE(), DATE(f.fecha_emision)) <= 60 THEN 2
                        ELSE 3
                    END AS orden,
                    f.total - COALESCE(pg.pagado, 0) AS saldo
                FROM facturas f
                LEFT JOIN (
                    SELECT id_factura, SUM(monto) AS pagado
                    FROM pagos
                    WHERE estado = 'aprobado'
                    GROUP BY id_factura
                ) pg ON pg.id_factura = f.id
                WHERE f.estado IN ('pendiente', 'pago_parcial')
            ) x
            GROUP BY x.tramo
        ");

        // Órdenes que esperan factura (un solo renglón).
        DB::statement("
            CREATE OR REPLACE VIEW vista_ordenes_por_facturar AS
            SELECT
                COUNT(o.id) AS ordenes,
                COALESCE(SUM(d.total_orden), 0) AS monto,
                COALESCE(SUM(CASE WHEN i.id IS NOT NULL THEN 1 ELSE 0 END), 0) AS de_alta_hospitalaria,
                MIN(o.fecha_orden) AS mas_antigua
            FROM ordenes o
            LEFT JOIN (
                SELECT id_orden, SUM(subtotal) AS total_orden
                FROM detalle_ordenes
                GROUP BY id_orden
            ) d ON d.id_orden = o.id
            LEFT JOIN ingresos i ON i.id_orden = o.id
            WHERE o.estado = 'pendiente'
        ");

        // Servicios facturados por día (los medicamentos no se incluyen).
        DB::statement("
            CREATE OR REPLACE VIEW vista_servicios_por_dia AS
            SELECT
                DATE(f.fecha_emision) AS fecha,
                s.id AS id_servicio,
                s.servicio,
                COALESCE(SUM(d.cantidad), 0) AS cantidad,
                COALESCE(SUM(d.subtotal), 0) AS monto
            FROM detalle_facturas d
            INNER JOIN facturas f ON f.id = d.id_factura AND f.estado <> 'cancelada'
            INNER JOIN servicios s ON s.id = d.id_servicio
            GROUP BY DATE(f.fecha_emision), s.id, s.servicio
        ");

        // ------------------------------------- REFERENCIAS Y ATENCIÓN ADMIN.

        DB::statement('
            CREATE OR REPLACE VIEW vista_referencias_resumen AS
            SELECT
                r.estado,
                r.prioridad,
                r.id_doctor_origen,
                r.id_doctor_destino,
                COUNT(*) AS total,
                MIN(r.fecha_referencia) AS mas_antigua
            FROM referencias_medicas r
            GROUP BY r.estado, r.prioridad, r.id_doctor_origen, r.id_doctor_destino
        ');

        // Pendientes que el administrador debe atender (un solo renglón).
        DB::statement("
            CREATE OR REPLACE VIEW vista_atencion_administrativa AS
            SELECT
                (SELECT COUNT(*) FROM accesos_excepcionales WHERE revisado_por IS NULL) AS accesos_sin_revisar,
                (SELECT COUNT(*) FROM tickets WHERE estado = 'abierto' AND id_admin IS NULL) AS tickets_sin_tomar,
                (SELECT COUNT(*) FROM tickets WHERE estado IN ('abierto', 'en_proceso')) AS tickets_activos,
                (SELECT COUNT(*) FROM referencias_medicas WHERE estado = 'pendiente' AND prioridad = 'urgente') AS referencias_urgentes,
                (SELECT COUNT(*) FROM referencias_medicas WHERE estado = 'pendiente') AS referencias_pendientes
        ");

        // ----------------------------------------------------- HOSPITALIZACIÓN

        DB::statement("
            CREATE OR REPLACE VIEW vista_ingresos_activos AS
            SELECT
                i.id AS id_ingreso,
                i.numero_ingreso,
                i.id_doctor,
                i.tipo_ingreso,
                i.prioridad,
                i.fecha_ingreso,
                ic.id_camilla,
                c.codigo AS codigo_camilla,
                s.id AS id_sala,
                s.nombre AS sala,
                ts.id AS id_tipo_sala,
                ts.nombre AS tipo_sala,
                ROUND(TIMESTAMPDIFF(MINUTE, i.fecha_ingreso, NOW()) / 1440, 2) AS dias_estancia
            FROM ingresos i
            LEFT JOIN ingreso_camillas ic ON ic.id_ingreso = i.id AND ic.fecha_fin IS NULL
            LEFT JOIN camillas c ON c.id = ic.id_camilla
            LEFT JOIN salas s ON s.id = c.id_sala
            LEFT JOIN tipos_sala ts ON ts.id = s.id_tipo_sala
            WHERE i.estado = 'activo'
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vista_ocupacion_por_sala AS
            SELECT
                s.id AS id_sala,
                s.codigo AS codigo_sala,
                s.nombre AS sala,
                s.activa,
                ts.id AS id_tipo_sala,
                ts.nombre AS tipo_sala,
                ts.es_emergencia,
                COUNT(c.id) AS total_camillas,
                COALESCE(SUM(CASE WHEN c.estado = 'ocupada' THEN 1 ELSE 0 END), 0) AS camillas_ocupadas,
                COALESCE(SUM(CASE WHEN c.estado = 'disponible' THEN 1 ELSE 0 END), 0) AS camillas_disponibles,
                COALESCE(SUM(CASE WHEN c.estado = 'mantenimiento' THEN 1 ELSE 0 END), 0) AS camillas_mantenimiento,
                CASE
                    WHEN COUNT(c.id) = 0 THEN 0
                    ELSE ROUND(100 * SUM(CASE WHEN c.estado = 'ocupada' THEN 1 ELSE 0 END) / COUNT(c.id), 1)
                END AS porcentaje_ocupacion
            FROM salas s
            INNER JOIN tipos_sala ts ON ts.id = s.id_tipo_sala
            LEFT JOIN camillas c ON c.id_sala = s.id
            GROUP BY s.id, s.codigo, s.nombre, s.activa, ts.id, ts.nombre, ts.es_emergencia
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vista_resumen_hospitalario AS
            SELECT
                (SELECT COUNT(*) FROM camillas c INNER JOIN salas s ON s.id = c.id_sala WHERE s.activa = 1) AS camillas_totales,
                (SELECT COUNT(*) FROM camillas c INNER JOIN salas s ON s.id = c.id_sala WHERE s.activa = 1 AND c.estado = 'ocupada') AS camillas_ocupadas,
                (SELECT COUNT(*) FROM camillas c INNER JOIN salas s ON s.id = c.id_sala WHERE s.activa = 1 AND c.estado = 'disponible') AS camillas_disponibles,
                (SELECT COUNT(*) FROM ingresos WHERE estado = 'activo') AS ingresos_activos,
                (SELECT COUNT(*) FROM ingresos WHERE estado = 'activo' AND tipo_ingreso = 'emergencia') AS emergencias_activas,
                (SELECT COUNT(*) FROM ingresos WHERE estado = 'alta' AND fecha_alta >= DATE_FORMAT(NOW(), '%Y-%m-01')) AS altas_del_mes,
                (SELECT COUNT(*) FROM ingresos WHERE estado <> 'cancelado' AND fecha_ingreso >= DATE_FORMAT(NOW(), '%Y-%m-01')) AS ingresos_del_mes,
                (SELECT COUNT(*) FROM ordenes o INNER JOIN ingresos i ON i.id_orden = o.id WHERE o.estado = 'pendiente') AS altas_por_facturar
        ");

        // Ingresos por día de ingreso y tipo (sin los cancelados).
        DB::statement("
            CREATE OR REPLACE VIEW vista_ingresos_por_dia AS
            SELECT
                DATE(i.fecha_ingreso) AS fecha,
                i.tipo_ingreso,
                COUNT(*) AS total
            FROM ingresos i
            WHERE i.estado <> 'cancelado'
            GROUP BY DATE(i.fecha_ingreso), i.tipo_ingreso
        ");

        // Altas por día; dias_estancia suma los días de todas las altas del día
        // (estancia promedio = dias_estancia / altas).
        DB::statement("
            CREATE OR REPLACE VIEW vista_altas_por_dia AS
            SELECT
                DATE(i.fecha_alta) AS fecha,
                COUNT(*) AS altas,
                ROUND(COALESCE(SUM(TIMESTAMPDIFF(MINUTE, i.fecha_ingreso, i.fecha_alta)), 0) / 1440, 2) AS dias_estancia
            FROM ingresos i
            WHERE i.estado = 'alta' AND i.fecha_alta IS NOT NULL
            GROUP BY DATE(i.fecha_alta)
        ");

        // Cobro de las altas por día de alta.
        DB::statement("
            CREATE OR REPLACE VIEW vista_cobro_hospitalario_por_dia AS
            SELECT
                DATE(i.fecha_alta) AS fecha,
                COUNT(i.id) AS altas_con_cobro,
                COALESCE(SUM(CASE WHEN o.estado = 'pendiente' THEN 1 ELSE 0 END), 0) AS ordenes_pendientes,
                COALESCE(SUM(CASE WHEN o.estado = 'facturada' THEN 1 ELSE 0 END), 0) AS ordenes_facturadas,
                COALESCE(SUM(d.total_orden), 0) AS total_ordenes,
                COALESCE(SUM(f.total), 0) AS total_facturado,
                COALESCE(SUM(pg.total_cobrado), 0) AS total_cobrado
            FROM ingresos i
            INNER JOIN ordenes o ON o.id = i.id_orden
            LEFT JOIN (
                SELECT id_orden, SUM(subtotal) AS total_orden
                FROM detalle_ordenes
                GROUP BY id_orden
            ) d ON d.id_orden = o.id
            LEFT JOIN facturas f ON f.id_orden = o.id AND f.estado <> 'cancelada'
            LEFT JOIN (
                SELECT id_factura, SUM(monto) AS total_cobrado
                FROM pagos
                WHERE estado = 'aprobado'
                GROUP BY id_factura
            ) pg ON pg.id_factura = f.id
            WHERE i.estado = 'alta' AND i.fecha_alta IS NOT NULL
            GROUP BY DATE(i.fecha_alta)
        ");
    }

    public function down(): void
    {
        foreach ([
            'vista_cobro_hospitalario_por_dia',
            'vista_altas_por_dia',
            'vista_ingresos_por_dia',
            'vista_resumen_hospitalario',
            'vista_ocupacion_por_sala',
            'vista_ingresos_activos',
            'vista_atencion_administrativa',
            'vista_referencias_resumen',
            'vista_servicios_por_dia',
            'vista_ordenes_por_facturar',
            'vista_cartera_por_tramo',
            'vista_pagos_por_dia',
            'vista_facturacion_por_dia',
            'vista_pacientes_nuevos_por_dia',
            'vista_agenda_proxima',
            'vista_citas_por_especialidad_dia',
            'vista_citas_por_doctor_dia',
            'vista_citas_por_dia',
            'vista_usuarios_por_estado',
        ] as $vista) {
            DB::statement("DROP VIEW IF EXISTS {$vista}");
        }
    }
};
