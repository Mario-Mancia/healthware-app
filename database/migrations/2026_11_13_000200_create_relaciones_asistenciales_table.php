<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Vínculo entre un paciente y un médico que participa en su atención. No
     * hay restricción única sobre (paciente, doctor): se conservan todos los
     * episodios asistenciales. Una relación cerrada queda como historial.
     */
    public function up(): void
    {
        Schema::create('relaciones_asistenciales', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_paciente')
                ->constrained('pacientes')
                ->restrictOnDelete();

            $table->foreignId('id_doctor')
                ->constrained('doctores')
                ->restrictOnDelete();

            $table->foreignId('id_cita')
                ->nullable()
                ->constrained('citas')
                ->nullOnDelete();

            $table->foreignId('id_referencia_medica')
                ->nullable()
                ->constrained('referencias_medicas')
                ->nullOnDelete();

            $table->enum('tipo_relacion', [
                'principal',
                'especializada',
                'referencia',
                'seguimiento',
            ])->default('principal');

            $table->enum('estado', [
                'activa',
                'suspendida',
                'cerrada',
                'revocada',
            ])->default('activa');

            $table->dateTime('fecha_inicio')->useCurrent();
            $table->dateTime('fecha_fin')->nullable();

            $table->string('motivo', 255);

            // Cierre explícito: fecha, motivo y quién lo realizó.
            $table->string('motivo_cierre', 255)->nullable();
            $table->foreignId('id_usuario_cierre')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['id_paciente', 'id_doctor', 'estado']);
            $table->index(['id_doctor', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('relaciones_asistenciales');
    }
};

