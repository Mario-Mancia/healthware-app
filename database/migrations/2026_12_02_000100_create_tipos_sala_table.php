<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Catálogo de tipos de sala (emergencias, hospitalización, habitación
     * privada, cuidados intensivos...). Cada tipo está ligado a una fila de
     * servicios, que es su tarifa por día de estadía: así el cobro de la
     * hospitalización usa el mismo catálogo de precios que ya factura contabilidad.
     */
    public function up(): void
    {
        Schema::create('tipos_sala', function (Blueprint $table) {
            $table->id();

            $table->string('nombre', 60)->unique();
            $table->string('descripcion', 250)->nullable();

            // Tarifa por día de estadía (servicios.precio).
            $table->foreignId('id_servicio')
                ->constrained('servicios')
                ->restrictOnDelete();

            // Área de emergencias: allí se ubica a quien ingresa por urgencia.
            $table->boolean('es_emergencia')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tipos_sala');
    }
};
