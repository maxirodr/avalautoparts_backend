<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Id del sistema actual → id nuevo. UK (sistema, entidad_origen, id_origen): re-ejecutar la migración no duplica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapeo_legado', function (Blueprint $table): void {
            $table->id();
            $table->string('sistema', 16);
            $table->string('entidad_origen', 40);
            $table->string('id_origen', 40);
            $table->string('entidad_destino', 40);
            $table->unsignedBigInteger('id_destino');
            $table->foreignId('importacion_id')->constrained('importaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('created_at')->nullable();

            $table->unique(['sistema', 'entidad_origen', 'id_origen']);
            $table->index(['entidad_destino', 'id_destino']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapeo_legado');
    }
};
