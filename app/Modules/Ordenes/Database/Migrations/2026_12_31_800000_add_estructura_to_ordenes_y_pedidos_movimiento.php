<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El vehículo partido (§6.4, D-281): el chasis y la cabina tienen cada uno su lugar, así que la orden y el pedido a las
 * grúas guardan de qué parte son. NULL = el vehículo entero. El pedido abierto pasa a ser uno por vehículo, parte y
 * destino: si hay que mover las dos partes, son dos pedidos.
 */
return new class extends Migration
{
    private const string CLAVE_POR_PARTE = "IF(estado IN ('pendiente','tomado'), CONCAT(caso_id, ':', area, ':', IFNULL(estructura_id, 0)), NULL)";

    private const string CLAVE_POR_VEHICULO = "IF(estado IN ('pendiente','tomado'), CONCAT(caso_id, ':', area), NULL)";

    public function up(): void
    {
        Schema::table('ordenes_desarme', function (Blueprint $table): void {
            $table->foreignId('estructura_id')->nullable()->after('caso_id')
                ->constrained('estructuras_vehiculo', indexName: 'fk_ordenes_estructura')->restrictOnDelete()->restrictOnUpdate();
        });
        Schema::table('pedidos_movimiento', function (Blueprint $table): void {
            $table->foreignId('estructura_id')->nullable()->after('caso_id')
                ->constrained('estructuras_vehiculo', indexName: 'fk_pedidos_movimiento_estructura')->restrictOnDelete()->restrictOnUpdate();
        });
        $this->clave(self::CLAVE_POR_PARTE, 60);
    }

    public function down(): void
    {
        $this->clave(self::CLAVE_POR_VEHICULO, 40);
        Schema::table('pedidos_movimiento', function (Blueprint $table): void {
            $table->dropForeign('fk_pedidos_movimiento_estructura');
            $table->dropColumn('estructura_id');
        });
        Schema::table('ordenes_desarme', function (Blueprint $table): void {
            $table->dropForeign('fk_ordenes_estructura');
            $table->dropColumn('estructura_id');
        });
    }

    private function clave(string $expresion, int $largo): void
    {
        DB::statement('ALTER TABLE pedidos_movimiento DROP INDEX uk_pedidos_movimiento_abierto, DROP COLUMN abierto_clave');
        DB::statement("ALTER TABLE pedidos_movimiento ADD COLUMN abierto_clave VARCHAR({$largo}) GENERATED ALWAYS AS ({$expresion}) STORED, ADD UNIQUE KEY uk_pedidos_movimiento_abierto (abierto_clave)");
    }
};
