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
        Schema::create('detalle_ordenes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_orden')
                ->constrained('ordenes')
                ->cascadeOnDelete();

            // Cada línea es un servicio del catálogo o, en las órdenes de
            // alta hospitalaria, un medicamento (una u otra).
            $table->foreignId('id_servicio')
                ->nullable()
                ->constrained('servicios')
                ->restrictOnDelete();

            $table->foreignId('id_medicamento')
                ->nullable()
                ->constrained('medicamentos')
                ->restrictOnDelete();

            $table->string('descripcion')->nullable();
            $table->decimal('cantidad', 10, 2)->default(1);
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_ordenes');
    }
};

