<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El pedido de movimiento al equipo de grúas (§6.5, §6.1): el vehículo está donde no se hace ese desarme y hay órdenes
 * esperándolo. Un solo pedido abierto por vehículo y destino (el área de desarme), aunque lo esperen varias órdenes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos_movimiento', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            // El destino: adonde se hace ese desarme (exterior / interior). Las ubicaciones que lo hacen las edita el cliente.
            $table->string('area', 10);
            $table->string('estado', 12);
            // Dónde estaba el vehículo al pedirse y dónde quedó al cerrarse.
            $table->foreignId('origen_ubicacion_id')->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('destino_ubicacion_id')->nullable()->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('tomado_at')->nullable();
            $table->dateTime('cerrado_at')->nullable();
            $table->foreignId('cerrado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['estado', 'created_at']);
            $table->index(['caso_id', 'estado']);
        });

        DB::statement("ALTER TABLE pedidos_movimiento ADD CONSTRAINT chk_pedido_movimiento_estado CHECK (estado IN ('pendiente','tomado','cumplido','cancelado'))");
        DB::statement("ALTER TABLE pedidos_movimiento ADD CONSTRAINT chk_pedido_movimiento_tomado CHECK (estado <> 'tomado' OR responsable_id IS NOT NULL)");
        // Dos órdenes a la vez sobre el mismo vehículo: la base deja un solo pedido abierto por vehículo y destino.
        DB::statement("ALTER TABLE pedidos_movimiento ADD COLUMN abierto_clave VARCHAR(40) GENERATED ALWAYS AS (IF(estado IN ('pendiente','tomado'), CONCAT(caso_id, ':', area), NULL)) STORED, ADD UNIQUE KEY uk_pedidos_movimiento_abierto (abierto_clave)");
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos_movimiento');
    }
};
