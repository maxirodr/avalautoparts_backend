<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El vehículo partido en chasis y cabina (§6.4, D-281, D-288, D-307; modelo de datos §4.7 y §7.4): el mismo caso y
 * el mismo RP, una estructura de cada tipo como mucho, la cabina solo en camioneta y camión, y la pieza y la
 * ubicación atadas a una estructura de su propio vehículo (FK compuesta). `estado` queda listo para la compactación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estructuras_vehiculo', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->unsignedBigInteger('caso_id');
            // Copia del tipo del vehículo, atada por FK compuesta: no puede mentir. NULL si el vehículo no lo tiene cargado.
            $table->string('tipo_vehiculo', 10)->nullable();
            $table->string('tipo', 8);
            $table->string('estado', 20);
            $table->dateTime('partido_at');
            $table->foreignId('partido_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['caso_id', 'tipo'], 'uk_estructuras_caso_tipo');
            $table->unique(['id', 'caso_id'], 'uk_estructuras_id_caso');
            $table->foreign('caso_id')->references('id')->on('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['caso_id', 'tipo_vehiculo'], 'fk_estructuras_vehiculo')->references(['caso_id', 'tipo_vehiculo'])->on('vehiculos')
                ->restrictOnDelete()->restrictOnUpdate();
        });

        DB::statement("ALTER TABLE estructuras_vehiculo ADD CONSTRAINT chk_estructura_tipo CHECK (tipo IN ('chasis','cabina'))");
        DB::statement("ALTER TABLE estructuras_vehiculo ADD CONSTRAINT chk_estructura_cabina CHECK (tipo = 'chasis' OR (tipo_vehiculo IS NOT NULL AND tipo_vehiculo IN ('camioneta','camion')))");
        DB::statement("ALTER TABLE estructuras_vehiculo ADD CONSTRAINT chk_estructura_estado CHECK (estado IN ('guardada','compactada','vendida_como_corte'))");

        Schema::table('piezas', function (Blueprint $table): void {
            $table->foreign(['estructura_id', 'caso_id'], 'fk_piezas_estructura')->references(['id', 'caso_id'])->on('estructuras_vehiculo')
                ->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::table('ubicaciones_vehiculo', function (Blueprint $table): void {
            $table->foreign(['estructura_id', 'caso_id'], 'fk_uv_estructura')->references(['id', 'caso_id'])->on('estructuras_vehiculo')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('estanteria_id', 'fk_uv_estanteria')->references('id')->on('estanterias')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('ubicaciones_vehiculo', function (Blueprint $table): void {
            $table->dropForeign('fk_uv_estanteria');
            $table->dropForeign('fk_uv_estructura');
        });
        Schema::table('piezas', fn (Blueprint $table) => $table->dropForeign('fk_piezas_estructura'));
        Schema::dropIfExists('estructuras_vehiculo');
    }
};
