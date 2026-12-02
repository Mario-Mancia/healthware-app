<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Anuncios con evento opcional, recordatorio, destinatario, confirmación
     * de recepción y archivos adjuntos.
     */
    public function up(): void
    {
        Schema::create('anuncios_globales', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 150);

            $table->text('mensaje');

            $table->enum('prioridad', [
                'baja',
                'normal',
                'alta',
                'urgente'
            ])->default('normal');

            // Datos extra del anuncio
            $table->string('lugar', 150)->nullable();
            $table->text('datos_extra')->nullable();

            // Evento opcional: sin fecha, el anuncio es solo informativo
            $table->dateTime('fecha_evento')->nullable();
            $table->dateTime('recordatorio_enviado_en')->nullable();

            $table->dateTime('inicia_en')->nullable();
            $table->dateTime('finaliza_en')->nullable();

            $table->boolean('activo')->default(true);

            $table->foreignId('creado_por')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            // Destinatario opcional (solo él y el administrador ven el anuncio).
            // restrict: si el usuario desapareciera, el anuncio no puede volverse
            // público por accidente.
            $table->foreignId('id_destinatario')
                ->nullable()
                ->constrained('usuarios')
                ->restrictOnDelete();

            // Confirmación de recepción (control y auditoría)
            $table->dateTime('confirmado_en')->nullable();
            $table->string('confirmado_ip', 45)->nullable();

            $table->timestamps();

            $table->index(['fecha_evento', 'recordatorio_enviado_en'], 'idx_anuncios_evento');
            $table->index(['id_destinatario', 'activo'], 'idx_anuncios_destinatario');
        });

        Schema::create('anuncio_adjuntos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_anuncio')
                ->constrained('anuncios_globales')
                ->cascadeOnDelete();
            $table->string('nombre_original', 255);
            $table->string('ruta', 255);
            $table->string('mime', 120)->nullable();
            $table->unsignedInteger('tamanho');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('anuncio_adjuntos');
        Schema::dropIfExists('anuncios_globales');
    }
};

