<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dónde está el vehículo el día del alta (§6.1: "ubicación y estado desde el primer día, incluso antes de llegar"),
 * hasta que el primer traslado sale. La FK va al uuid, como en los tramos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('casos', function (Blueprint $table): void {
            $table->char('ubicacion_inicial_uuid', 36)->nullable()->after('datos_retiro');
            $table->foreign('ubicacion_inicial_uuid')->references('uuid')->on('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('casos', function (Blueprint $table): void {
            $table->dropForeign(['ubicacion_inicial_uuid']);
            $table->dropColumn('ubicacion_inicial_uuid');
        });
    }
};
