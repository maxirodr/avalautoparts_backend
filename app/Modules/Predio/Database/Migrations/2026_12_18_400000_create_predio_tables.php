<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Predio (§6.2, modelo de datos §4.6 y §8): zonas y sectores con su tope propio, dónde está cada vehículo
 * y desde cuándo, y la recepción desde el celular con sus diferencias.
 * `caso_id` todavía sin FK: la tabla `casos` la crea Casos (Línea B); la FK se suma cuando exista.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zonas', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('ubicacion_id')->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->string('letra', 4);
            $table->string('nombre', 40)->nullable();
            $table->unsignedSmallInteger('tope');
            $table->boolean('activo')->default(true);
            $table->smallInteger('orden')->default(0);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['ubicacion_id', 'letra']);
        });

        Schema::create('sectores', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('zona_id')->constrained('zonas')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedSmallInteger('numero')->nullable();
            $table->string('nombre', 40)->nullable();
            $table->boolean('es_provisorio')->default(false);
            $table->unsignedSmallInteger('tope')->nullable();
            $table->boolean('activo')->default(true);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['zona_id', 'numero']);
        });

        Schema::create('ubicaciones_vehiculo', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->unsignedBigInteger('caso_id');
            // Estructura del vehículo partido (Stock, Entrega 2). NULL = el vehículo entero.
            $table->unsignedBigInteger('estructura_id')->nullable();
            $table->string('situacion', 24);
            $table->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('sector_id')->nullable()->constrained('sectores')->restrictOnDelete()->restrictOnUpdate();
            // Chasis guardado en el depósito (Stock, Entrega 2).
            $table->unsignedBigInteger('estanteria_id')->nullable();
            $table->unsignedBigInteger('tramo_traslado_id')->nullable();
            $table->string('motivo', 16);
            $table->dateTime('desde_at');
            $table->dateTime('retirado_at')->nullable();
            $table->foreignId('retirado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('motivo_retiro', 16)->nullable();
            $table->string('vigente_clave', 41)->nullable()
                ->storedAs("IF(retirado_at IS NULL, CONCAT(caso_id, '-', IFNULL(estructura_id, 0)), NULL)")
                ->unique();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['sector_id', 'retirado_at']);
            $table->index(['estanteria_id', 'retirado_at']);
            $table->index(['caso_id', 'retirado_at']);
            $table->index(['ubicacion_id', 'retirado_at', 'situacion']);
        });

        DB::statement('ALTER TABLE ubicaciones_vehiculo ADD CONSTRAINT chk_uv_sector_o_estante CHECK (NOT (sector_id IS NOT NULL AND estanteria_id IS NOT NULL))');
        DB::statement("ALTER TABLE ubicaciones_vehiculo ADD CONSTRAINT chk_uv_ubicacion CHECK (situacion = 'en_transito' OR ubicacion_id IS NOT NULL)");
        DB::statement("ALTER TABLE ubicaciones_vehiculo ADD CONSTRAINT chk_uv_predio_con_sector CHECK (situacion <> 'en_predio' OR sector_id IS NOT NULL)");

        Schema::create('recepciones', function (Blueprint $table): void {
            $table->id();
            // Generado en el celular: un reenvío sin señal choca contra el UNIQUE y no duplica (ADR-006).
            $table->uuid()->unique();
            $table->unsignedBigInteger('caso_id');
            $table->foreignId('recibida_por')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('recibida_at');
            $table->boolean('apto');
            $table->string('motivo_no_apto', 255)->nullable();
            $table->boolean('caso_sin_fotos')->default(false);
            $table->boolean('por_identificar')->default(false);
            $table->text('comentario')->nullable();
            $table->string('estado', 10);
            $table->dateTime('cerrada_at')->nullable();
            $table->foreignId('ubicacion_vehiculo_id')->nullable()->constrained('ubicaciones_vehiculo')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index('caso_id');
            $table->index('recibida_at');
        });

        DB::statement('ALTER TABLE recepciones ADD CONSTRAINT chk_recepciones_motivo CHECK (apto = 1 OR motivo_no_apto IS NOT NULL)');

        Schema::create('recepciones_diferencias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('recepcion_id')->constrained('recepciones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('pieza_catalogo_id')->constrained('piezas_catalogo')->restrictOnDelete()->restrictOnUpdate();
            $table->string('tipo', 6);
            $table->unsignedTinyInteger('cantidad')->default(1);
            $table->string('comentario', 255)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->unique(['recepcion_id', 'pieza_catalogo_id', 'tipo'], 'uk_recepciones_diferencias');
        });

        DB::statement("ALTER TABLE recepciones_diferencias ADD CONSTRAINT chk_recepciones_diferencias_tipo CHECK (tipo IN ('falta','rota'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('recepciones_diferencias');
        Schema::dropIfExists('recepciones');
        Schema::dropIfExists('ubicaciones_vehiculo');
        Schema::dropIfExists('sectores');
        Schema::dropIfExists('zonas');
    }
};
