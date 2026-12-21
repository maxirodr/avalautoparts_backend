<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** El caso ya existe como tabla (Casos): la pieza, la recepción y la posición del vehículo cuelgan de uno real. */
return new class extends Migration
{
    private const array TABLAS = ['piezas', 'recepciones', 'ubicaciones_vehiculo'];

    public function up(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $table): void {
                $table->foreign('caso_id')->references('id')->on('casos')->restrictOnDelete()->restrictOnUpdate();
            });
        }

        Schema::table('piezas', function (Blueprint $table): void {
            $table->foreign('documento_caso_id')->references('id')->on('documentos_caso')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('piezas', fn (Blueprint $table) => $table->dropForeign(['documento_caso_id']));
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->dropForeign(['caso_id']));
        }
    }
};
