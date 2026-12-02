<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * La camilla es la unidad que ocupa un paciente. Su estado lo mueve el
     * sistema al ingresar, trasladar o dar de alta; el administrador solo la
     * pasa a mantenimiento o la devuelve a disponible.
     */
    public function up(): void
    {
        Schema::create('camillas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_sala')
                ->constrained('salas')
                ->restrictOnDelete();

            $table->string('codigo', 20)->unique();

            $table->enum('estado', [
                'disponible',
                'ocupada',
                'mantenimiento',
            ])->default('disponible');

            $table->string('observaciones', 250)->nullable();

            $table->timestamps();

            $table->index(['id_sala', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('camillas');
    }
};
