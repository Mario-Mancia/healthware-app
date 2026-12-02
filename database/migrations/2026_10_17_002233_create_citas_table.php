<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('citas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_paciente')
                ->constrained('pacientes')
                ->restrictOnDelete();

            $table->foreignId('id_doctor')
                ->constrained('doctores')
                ->restrictOnDelete();

            // Una referencia puede originar una sola cita (única). La llave
            // foránea se agrega en create_referencias_medicas_table, porque
            // referencias_medicas se crea después y depende de registros_medicos,
            // que a su vez depende de citas.
            $table->unsignedBigInteger('id_referencia_medica')
                ->nullable()
                ->unique();

            $table->date('fecha_cita');

            $table->time('hora_inicio');
            $table->time('hora_fin');

            $table->enum('estado', [
                'programada',
                'completada',
                'cancelada',
                'no_asistio',
                'reprogramada'
            ])->default('programada');

            $table->string('motivo')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index(['id_doctor', 'fecha_cita']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('citas');
    }
};

