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
        Schema::create('recetas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_registro_medico')
                ->constrained('registros_medicos')
                ->cascadeOnDelete();

            $table->dateTime('fecha_prescripcion')->useCurrent();

            $table->string('notas', 250)->nullable();

            // Usuario autenticado que realizó el alta (el médico responsable es
            // otro dato: id_doctor del registro médico).
            $table->foreignId('id_usuario_creacion')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recetas');
    }
};

