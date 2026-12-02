<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Un ingreso es toda la estadía hospitalaria de un paciente: desde que
     * entra (por emergencia, para observación o para hospitalización) hasta
     * el alta. Al dar el alta se genera una orden con todos los cargos, y esa
     * orden sigue el flujo de siempre: la factura el contador.
     */
    public function up(): void
    {
        Schema::create('ingresos', function (Blueprint $table) {
            $table->id();

            $table->string('numero_ingreso', 20)->unique();

            $table->foreignId('id_paciente')
                ->constrained('pacientes')
                ->restrictOnDelete();

            // Médico responsable del paciente durante el ingreso.
            $table->foreignId('id_doctor')
                ->constrained('doctores')
                ->restrictOnDelete();

            // De dónde viene el ingreso (todo opcional).
            $table->foreignId('id_cita')
                ->nullable()
                ->constrained('citas')
                ->nullOnDelete();

            $table->foreignId('id_registro_medico')
                ->nullable()
                ->constrained('registros_medicos')
                ->nullOnDelete();

            // Ingreso por emergencia: acceso excepcional que se usó, y la
            // relación asistencial que se abre con el médico responsable.
            $table->foreignId('id_acceso_excepcional')
                ->nullable()
                ->constrained('accesos_excepcionales')
                ->nullOnDelete();

            $table->foreignId('id_relacion_asistencial')
                ->nullable()
                ->constrained('relaciones_asistenciales')
                ->nullOnDelete();

            $table->enum('tipo_ingreso', [
                'emergencia',
                'observacion',
                'hospitalizacion',
            ])->default('hospitalizacion');

            $table->enum('prioridad', [
                'normal',
                'prioritaria',
                'urgente',
            ])->default('normal');

            $table->enum('estado', [
                'activo',
                'alta',
                'cancelado',
            ])->default('activo');

            $table->dateTime('fecha_ingreso')->useCurrent();

            $table->string('motivo_ingreso', 255);

            $table->foreignId('id_diagnostico')
                ->nullable()
                ->constrained('diagnosticos')
                ->nullOnDelete();

            $table->text('observaciones')->nullable();

            // Alta
            $table->dateTime('fecha_alta')->nullable();

            $table->enum('tipo_alta', [
                'medica',
                'voluntaria',
                'traslado',
                'defuncion',
            ])->nullable();

            $table->text('resumen_alta')->nullable();
            $table->text('indicaciones_alta')->nullable();

            $table->foreignId('id_usuario_alta')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            // Orden de cobro generada al dar el alta (una sola).
            $table->foreignId('id_orden')
                ->nullable()
                ->unique()
                ->constrained('ordenes')
                ->nullOnDelete();

            // Cancelación (ingreso registrado por error, sin cargos).
            $table->string('motivo_cancelacion', 250)->nullable();

            $table->foreignId('id_usuario_creacion')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['estado', 'tipo_ingreso']);
            $table->index(['id_paciente', 'estado']);
            $table->index(['id_doctor', 'estado']);
            $table->index('fecha_ingreso');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ingresos');
    }
};
