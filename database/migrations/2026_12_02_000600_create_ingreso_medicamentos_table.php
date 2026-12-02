<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Registro de uso: qué medicamento se le dio al paciente durante el
     * ingreso, cuánto y a qué precio. No hay inventario; solo el cargo.
     */
    public function up(): void
    {
        Schema::create('ingreso_medicamentos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_ingreso')
                ->constrained('ingresos')
                ->cascadeOnDelete();

            $table->foreignId('id_medicamento')
                ->constrained('medicamentos')
                ->restrictOnDelete();

            $table->decimal('cantidad', 10, 2)->default(1);
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('subtotal', 10, 2);

            $table->string('dosis', 100)->nullable();
            $table->dateTime('fecha_administracion')->useCurrent();
            $table->string('observaciones', 250)->nullable();

            $table->foreignId('id_usuario_creacion')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['id_ingreso', 'fecha_administracion']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ingreso_medicamentos');
    }
};
