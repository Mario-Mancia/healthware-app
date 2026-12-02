<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Una sala agrupa camillas y pertenece a un tipo (que define la tarifa).
     * Una sala inactiva no recibe ingresos nuevos pero conserva su historial.
     */
    public function up(): void
    {
        Schema::create('salas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_tipo_sala')
                ->constrained('tipos_sala')
                ->restrictOnDelete();

            $table->string('codigo', 20)->unique();
            $table->string('nombre', 100);
            $table->string('ubicacion', 100)->nullable();

            $table->boolean('activa')->default(true);

            $table->timestamps();

            $table->index(['id_tipo_sala', 'activa']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salas');
    }
};
