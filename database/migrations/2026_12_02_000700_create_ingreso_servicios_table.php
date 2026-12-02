<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Servicios del catálogo prestados durante el ingreso (curaciones,
     * estudios, procedimientos), con el precio vigente al prestarlos.
     */
    public function up(): void
    {
        Schema::create('ingreso_servicios', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_ingreso')
                ->constrained('ingresos')
                ->cascadeOnDelete();

            $table->foreignId('id_servicio')
                ->constrained('servicios')
                ->restrictOnDelete();

            $table->string('descripcion', 255)->nullable();

            $table->decimal('cantidad', 10, 2)->default(1);
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('subtotal', 10, 2);

            $table->dateTime('fecha_servicio')->useCurrent();

            $table->foreignId('id_usuario_creacion')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['id_ingreso', 'fecha_servicio']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ingreso_servicios');
    }
};
