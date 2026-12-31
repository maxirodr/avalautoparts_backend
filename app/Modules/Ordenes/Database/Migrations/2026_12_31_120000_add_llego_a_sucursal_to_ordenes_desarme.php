<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** «Llegó a tu sucursal» (E2-ORD-10, §6.5): cuándo la pieza de la orden llegó a la sucursal donde se retira. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ordenes_desarme', 'llego_a_sucursal_at')) {
            Schema::table('ordenes_desarme', function (Blueprint $table): void {
                $table->dateTime('llego_a_sucursal_at')->nullable()->after('lista_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ordenes_desarme', 'llego_a_sucursal_at')) {
            Schema::table('ordenes_desarme', function (Blueprint $table): void {
                $table->dropColumn('llego_a_sucursal_at');
            });
        }
    }
};
