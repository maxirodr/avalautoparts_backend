<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Documentos digitalizados y fotos 3×2 del caso (modelo de datos §4.4; §6.1, ADR-007). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_documento', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 80);
            $table->json('requerido_para')->comment('tipos de caso en los que el sistema lo muestra como faltante');
            $table->boolean('activo')->default(true);
            $table->smallInteger('orden')->default(0);
            $table->datetimes();
        });

        Schema::create('documentos_caso', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('tipo_documento_id')->constrained('tipos_documento')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('archivo_id')->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('reemplaza_id')->nullable()->constrained('documentos_caso')->restrictOnDelete()->restrictOnUpdate();
            $table->string('observacion', 255)->nullable();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['caso_id', 'tipo_documento_id']);
        });

        Schema::create('fotos_caso', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('archivo_id')->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('archivo_original_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('origen', 12);
            // FK a `recepciones` (Predio) cuando exista esa tabla.
            $table->unsignedBigInteger('recepcion_id')->nullable();
            $table->unsignedSmallInteger('orden');
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['caso_id', 'orden']);
            $table->unique(['caso_id', 'archivo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos_caso');
        Schema::dropIfExists('documentos_caso');
        Schema::dropIfExists('tipos_documento');
    }
};
