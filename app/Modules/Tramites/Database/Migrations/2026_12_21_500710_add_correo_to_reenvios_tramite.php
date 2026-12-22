<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** El reiterativo sale por correo al registro (§6.3): a qué casilla, qué pasó con el envío, o si se mandó por fuera. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tramites', function (Blueprint $table): void {
            $table->string('correo_registro', 190)->nullable()->after('circuito')->comment('casilla del registro; se migra del MailRegistro del sistema actual');
        });

        Schema::table('reenvios_tramite', function (Blueprint $table): void {
            $table->string('medio', 10)->nullable()->after('motivo')->comment('correo o por_fuera; null = propuesto');
            $table->string('correo_registro', 190)->nullable()->after('confirmado_at')->comment('la casilla a la que se mandó, copiada al confirmar');
            $table->string('envio_estado', 10)->nullable()->after('correo_registro');
            $table->string('envio_error', 255)->nullable()->after('envio_estado');
        });
        DB::table('reenvios_tramite')->whereNotNull('enviado_at')->update(['medio' => 'por_fuera']);
        DB::statement("ALTER TABLE reenvios_tramite ADD CONSTRAINT chk_reenvios_correo CHECK (medio IS NULL OR medio <> 'correo' OR (confirmado_por IS NOT NULL AND correo_registro IS NOT NULL AND documento_caso_id IS NOT NULL AND envio_estado IS NOT NULL))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE reenvios_tramite DROP CONSTRAINT chk_reenvios_correo');
        Schema::table('reenvios_tramite', fn (Blueprint $table) => $table->dropColumn(['medio', 'correo_registro', 'envio_estado', 'envio_error']));
        Schema::table('tramites', fn (Blueprint $table) => $table->dropColumn('correo_registro'));
    }
};
