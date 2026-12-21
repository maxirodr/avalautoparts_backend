<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seguimiento del trámite (§6.3; modelo de datos §4.5): el viaje y la anulación del caso (copias para las colas de la
 * bandeja), el anexo del ingeniero, los reenvíos y los pedidos urgentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tramites', function (Blueprint $table): void {
            $table->dateTime('en_camino_at')->nullable()->after('vehiculo_recibido_at')->comment('copia del traslado (Casos), para las colas de la bandeja');
            $table->dateTime('caso_anulado_at')->nullable()->after('en_camino_at')->comment('copia de la anulación (Casos): sale de la bandeja');
            $table->dateTime('anexo_ingeniero_emitido_at')->nullable()->after('caso_anulado_at');
            $table->foreignId('anexo_ingeniero_emitido_por')->nullable()->after('anexo_ingeniero_emitido_at')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('reenvios_tramite', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('tramite_id')->constrained('tramites')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedTinyInteger('numero');
            $table->string('motivo', 12);
            $table->dateTime('detectado_at');
            $table->foreignId('confirmado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('confirmado_at')->nullable();
            $table->dateTime('enviado_at')->nullable();
            $table->foreignId('documento_caso_id')->nullable()->constrained('documentos_caso')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['tramite_id', 'numero']);
            $table->index('enviado_at');
        });
        DB::statement('ALTER TABLE reenvios_tramite ADD CONSTRAINT chk_reenvios_confirmado CHECK (enviado_at IS NULL OR confirmado_at IS NOT NULL)');

        Schema::create('pedidos_urgentes_tramite', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('tramite_id')->constrained('tramites')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('pedido_por')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('motivo', 255)->nullable();
            $table->dateTime('resuelto_at')->nullable();
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->index(['resuelto_at', 'tramite_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos_urgentes_tramite');
        Schema::dropIfExists('reenvios_tramite');
        Schema::table('tramites', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('anexo_ingeniero_emitido_por');
            $table->dropColumn(['en_camino_at', 'caso_anulado_at', 'anexo_ingeniero_emitido_at']);
        });
    }
};
