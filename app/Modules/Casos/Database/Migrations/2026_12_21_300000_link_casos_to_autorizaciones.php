<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** La anulación la autoriza un superior con el mecanismo común (E1-IDE-08): el pedido vive en `autorizaciones`. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('casos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('anulacion_pedida_por');
            $table->dropColumn(['anulacion_pedida_at', 'anulacion_pedida_motivo']);
            $table->foreign('anulado_autorizacion_id')->references('id')->on('autorizaciones')->restrictOnDelete()->restrictOnUpdate();
        });
        Schema::table('casos_estados_historial', function (Blueprint $table): void {
            $table->foreign('autorizacion_id')->references('id')->on('autorizaciones')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('casos_estados_historial', fn (Blueprint $table) => $table->dropForeign(['autorizacion_id']));
        Schema::table('casos', function (Blueprint $table): void {
            $table->dropForeign(['anulado_autorizacion_id']);
            $table->dateTime('anulacion_pedida_at')->nullable();
            $table->foreignId('anulacion_pedida_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('anulacion_pedida_motivo', 500)->nullable();
        });
    }
};
