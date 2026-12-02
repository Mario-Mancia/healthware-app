<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Cada fila es un tramo de la estadía en una camilla. Al trasladar al
     * paciente se cierra el tramo (fecha_fin) y se abre otro. La tarifa diaria
     * queda copiada en el tramo: cambiar el precio del catálogo después no
     * altera lo que ya se está cobrando.
     */
    public function up(): void
    {
        Schema::create('ingreso_camillas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_ingreso')
                ->constrained('ingresos')
                ->cascadeOnDelete();

            $table->foreignId('id_camilla')
                ->constrained('camillas')
                ->restrictOnDelete();

            $table->foreignId('id_servicio')
                ->constrained('servicios')
                ->restrictOnDelete();

            $table->decimal('tarifa_diaria', 10, 2);

            $table->dateTime('fecha_inicio')->useCurrent();
            $table->dateTime('fecha_fin')->nullable();

            $table->string('motivo_traslado', 255)->nullable();

            $table->foreignId('id_usuario_creacion')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['id_camilla', 'fecha_fin']);
            $table->index(['id_ingreso', 'fecha_fin']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ingreso_camillas');
    }
};
