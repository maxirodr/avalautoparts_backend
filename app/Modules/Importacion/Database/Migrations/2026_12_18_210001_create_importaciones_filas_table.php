<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Una fila por renglón de la planilla. UK (importacion_id, numero_fila): idempotente por archivo + fila.
 * `datos` = la fila cruda tal cual vino (incluidos campos que no se migran); `normalizados` = lo validado que se aplica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('importaciones_filas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('importacion_id')->constrained('importaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedInteger('numero_fila');
            $table->json('datos');
            $table->json('normalizados')->nullable();
            $table->string('estado', 10);
            $table->json('errores')->nullable();
            $table->string('entidad', 40)->nullable();
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->datetimes();

            $table->unique(['importacion_id', 'numero_fila']);
            $table->index(['importacion_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('importaciones_filas');
    }
};
