<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La planilla que entrega el ente y sus renglones (§6.3; modelo de datos §4.5; ADR-009 §4). El mismo PDF no entra
 * dos veces en el mismo trámite. `pieza_id` queda cargado cuando el renglón ya pasó al stock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planillas_ente', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('tramite_id')->constrained('tramites')->restrictOnDelete()->restrictOnUpdate();
            $table->string('tipo', 20);
            $table->foreignId('archivo_id')->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->char('archivo_sha256', 64);
            $table->string('estado', 12);
            $table->unsignedSmallInteger('filas_leidas');
            $table->json('encabezado')->comment('lo que trae la planilla del trámite y del vehículo, tal como está impreso');
            $table->json('avisos');
            $table->dateTime('aplicada_at')->nullable();
            $table->foreignId('aplicada_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('reemplaza_id')->nullable()->constrained('planillas_ente')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['tramite_id', 'archivo_sha256']);
        });
        DB::statement('ALTER TABLE planillas_ente ADD CONSTRAINT chk_planillas_ente_aplicada CHECK (aplicada_at IS NOT NULL OR estado = \'leida\')');

        Schema::create('planillas_ente_filas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('planilla_ente_id')->constrained('planillas_ente')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedSmallInteger('numero_fila');
            $table->string('codigo_pieza', 6)->nullable();
            $table->string('descripcion', 160);
            $table->string('numero_etiqueta_original', 40);
            $table->string('numero_etiqueta', 16)->nullable();
            $table->foreignId('pieza_catalogo_id')->nullable()->constrained('piezas_catalogo')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('tramite_pieza_id')->nullable()->constrained('tramite_piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('pieza_id')->nullable()->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->string('resultado', 24);
            $table->string('detalle', 255)->nullable();
            $table->dateTime('resuelta_at')->nullable()->comment('una persona eligió o confirmó la pieza');
            $table->foreignId('resuelta_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('created_at');
            $table->unique(['planilla_ente_id', 'numero_fila']);
        });
        DB::statement('ALTER TABLE planillas_ente_filas ADD CONSTRAINT chk_planillas_filas_resuelta CHECK ((resuelta_at IS NULL) OR (pieza_catalogo_id IS NOT NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('planillas_ente_filas');
        Schema::dropIfExists('planillas_ente');
    }
};
