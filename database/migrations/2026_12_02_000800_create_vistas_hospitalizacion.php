<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Vistas de hospitalización que alimentan el dashboard. Hacen el trabajo
     * pesado en la base de datos y no incluyen datos personales de pacientes:
     * solo números de ingreso, médicos, salas y totales.
     *
     *  - vista_ingresos_activos     un renglón por ingreso activo (ubicación y días de estancia)
     *  - vista_ocupacion_por_sala   camillas totales, ocupadas y disponibles por sala
     *  - vista_ingresos_por_mes     ingresos, emergencias, altas y estancia promedio por mes
     *  - vista_cobro_hospitalario   órdenes y facturas de las altas, por mes de alta
     *  - vista_resumen_hospitalario un solo renglón con los indicadores generales
     *
     * Se leen desde los models (Ingreso y Sala) con DB::table().
     */
    public function up(): void
    {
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
            CREATE OR REPLACE VIEW vista_ingresos_por_mes AS
            SELECT
                DATE_FORMAT(i.fecha_ingreso, '%Y-%m') AS periodo,
                COUNT(*) AS total_ingresos,
                COALESCE(SUM(CASE WHEN i.tipo_ingreso = 'emergencia' THEN 1 ELSE 0 END), 0) AS emergencias,
                COALESCE(SUM(CASE WHEN i.estado = 'alta' THEN 1 ELSE 0 END), 0) AS altas,
                COALESCE(SUM(CASE WHEN i.estado = 'cancelado' THEN 1 ELSE 0 END), 0) AS cancelados,
                ROUND(AVG(CASE
                    WHEN i.estado = 'alta' AND i.fecha_alta IS NOT NULL
                    THEN TIMESTAMPDIFF(MINUTE, i.fecha_ingreso, i.fecha_alta) / 1440
                END), 2) AS estancia_promedio_dias
            FROM ingresos i
            WHERE i.estado <> 'cancelado'
            GROUP BY DATE_FORMAT(i.fecha_ingreso, '%Y-%m')
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vista_cobro_hospitalario AS
            SELECT
                DATE_FORMAT(i.fecha_alta, '%Y-%m') AS periodo,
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
            GROUP BY DATE_FORMAT(i.fecha_alta, '%Y-%m')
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
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vista_resumen_hospitalario');
        DB::statement('DROP VIEW IF EXISTS vista_cobro_hospitalario');
        DB::statement('DROP VIEW IF EXISTS vista_ingresos_por_mes');
        DB::statement('DROP VIEW IF EXISTS vista_ocupacion_por_sala');
        DB::statement('DROP VIEW IF EXISTS vista_ingresos_activos');
    }
};
