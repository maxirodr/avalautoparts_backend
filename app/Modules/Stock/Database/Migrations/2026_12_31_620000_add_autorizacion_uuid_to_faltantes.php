<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El control de faltantes lleva hasta la aprobación del ajuste (§6.4, C.4 «Aprobar el ajuste / Rechazarlo»): la
 * diferencia que nace del rechazo de una orden guarda el pedido de autorización que la espera. La aprobación sigue
 * viviendo en el mecanismo común de autorizaciones; acá solo queda la referencia para que la pantalla lleve hasta ahí.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('faltantes', 'autorizacion_uuid')) {
            Schema::table('faltantes', function (Blueprint $table): void {
                $table->uuid('autorizacion_uuid')->nullable()->after('ajuste_stock_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('faltantes', 'autorizacion_uuid')) {
            Schema::table('faltantes', function (Blueprint $table): void {
                $table->dropColumn('autorizacion_uuid');
            });
        }
    }
};
