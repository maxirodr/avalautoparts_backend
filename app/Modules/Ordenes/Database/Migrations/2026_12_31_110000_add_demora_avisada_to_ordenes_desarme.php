<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aviso por demora (E2-ORD-08, §6.5): cuándo se le avisó al vendedor que su orden lleva demasiado tiempo esperando,
 * para avisar una sola vez. El tiempo arranca con el valor declarado (dudas.md DH-40) solo donde nadie lo cargó.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ordenes_desarme', 'demora_avisada_at')) {
            Schema::table('ordenes_desarme', function (Blueprint $table): void {
                $table->dateTime('demora_avisada_at')->nullable()->after('rechazada_at');
            });
        }

        DB::table('parametros')
            ->where('clave', 'ordenes.demora.minutos_aviso')
            ->whereNull('valor')
            ->whereNull('updated_by')
            ->update(['valor' => '120']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('ordenes_desarme', 'demora_avisada_at')) {
            Schema::table('ordenes_desarme', function (Blueprint $table): void {
                $table->dropColumn('demora_avisada_at');
            });
        }
    }
};
