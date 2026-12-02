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
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_usuario')
                ->constrained('usuarios')
                ->cascadeOnDelete();

            $table->string('tipo', 100);

            $table->string('titulo', 150);

            $table->text('mensaje');

            // Pantalla relacionada que se abre desde la notificación (una
            // referencia, una cita, una tarea...). Ruta relativa.
            $table->string('enlace', 255)->nullable();

            $table->timestamp('leido_en')->nullable();
            $table->timestamps();

            // Bandeja de cada usuario (por fecha y estado de lectura) y purga
            // de las notificaciones de más de 30 días.
            $table->index(['id_usuario', 'created_at']);
            $table->index(['id_usuario', 'leido_en']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};

