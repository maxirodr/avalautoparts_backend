<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Códigos de equivalencia (§6.5): «la misma pieza que sirve en varios modelos lleva el mismo código, con su rango de
 * años». La tabla la arma el cliente con su experiencia y la amplía con el uso: arranca vacía.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codigos_equivalencia', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('codigo', 20)->unique();
            $table->foreignId('pieza_catalogo_id')->constrained('piezas_catalogo')->restrictOnDelete()->restrictOnUpdate();
            $table->string('descripcion', 255)->nullable();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index('pieza_catalogo_id');
        });

        Schema::create('codigos_equivalencia_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('codigo_equivalencia_id')->constrained('codigos_equivalencia')->cascadeOnDelete()->restrictOnUpdate();
            $table->foreignId('marca_id')->constrained('marcas')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('modelo_id')->constrained('modelos')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedSmallInteger('anio_desde');
            $table->unsignedSmallInteger('anio_hasta');
            // «Hay motores que sirven en otros autos… por adaptación» (§6.5): lo que hay que saber de ese modelo.
            $table->string('nota', 255)->nullable();
            $table->index(['modelo_id', 'anio_desde', 'anio_hasta'], 'idx_equivalencia_modelo_anios');
            $table->unique(['codigo_equivalencia_id', 'modelo_id', 'anio_desde', 'anio_hasta'], 'uk_equivalencia_item');
        });

        DB::statement('ALTER TABLE codigos_equivalencia_items ADD CONSTRAINT chk_equivalencia_anios CHECK (anio_desde <= anio_hasta)');
    }

    public function down(): void
    {
        Schema::dropIfExists('codigos_equivalencia_items');
        Schema::dropIfExists('codigos_equivalencia');
    }
};
