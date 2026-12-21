<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Importacion (§10, modelo-datos §4.8): una corrida por archivo y tipo.
 * UK (tipo, archivo_sha256): el mismo archivo no se aplica dos veces.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('importaciones', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('tipo', 40);
            // FK a `archivos` (ADR-007) en una migración posterior: esa tabla se crea después. Hoy la corrida guarda el nombre y el hash.
            $table->unsignedBigInteger('archivo_id')->nullable();
            $table->string('archivo_nombre', 255);
            $table->char('archivo_sha256', 64);
            $table->string('hoja', 100)->nullable();
            // "Predio por predio" (§10): ubicación de Predio a la que corresponde la corrida.
            $table->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado', 16);
            $table->unsignedInteger('filas_total')->default(0);
            $table->unsignedInteger('filas_ok')->default(0);
            $table->unsignedInteger('filas_error')->default(0);
            $table->dateTime('aplicada_at')->nullable();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();

            $table->unique(['tipo', 'archivo_sha256']);
            $table->index(['tipo', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('importaciones');
    }
};
