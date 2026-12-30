<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El depósito de autopartes recibe la pieza que bajó del predio (§6.4, Entrega 2): quién la recibió y cuándo.
 * Recibida y sin estantería es la que espera su lugar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('piezas', function (Blueprint $table): void {
            $table->dateTime('recibida_at')->nullable()->after('stockeada_por');
            $table->foreignId('recibida_por')->nullable()->after('recibida_at')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['situacion', 'ubicacion_id', 'recibida_at'], 'idx_piezas_deposito');
        });
    }

    public function down(): void
    {
        Schema::table('piezas', function (Blueprint $table): void {
            $table->dropIndex('idx_piezas_deposito');
            $table->dropConstrainedForeignId('recibida_por');
            $table->dropColumn('recibida_at');
        });
    }
};
