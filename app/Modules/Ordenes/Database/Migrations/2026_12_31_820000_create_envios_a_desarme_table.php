<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * «Desde ahí se lo manda al desarme de interior, con el pedido a las grúas si hace falta» (§6.1, D-305): la decisión
 * de logística sobre un vehículo, con quién la tomó y cuándo. Mientras espera sostiene el pedido de movimiento de ese
 * vehículo al interior; se cumple sola cuando el vehículo queda donde se hace ese desarme.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('envios_a_desarme', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            // NULL = el vehículo entero; del partido se manda una parte (D-281).
            $table->foreignId('estructura_id')->nullable()->constrained('estructuras_vehiculo')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado', 12);
            $table->foreignId('origen_ubicacion_id')->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('destino_ubicacion_id')->nullable()->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->string('nota', 500)->nullable();
            $table->dateTime('cerrado_at')->nullable();
            $table->foreignId('cerrado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['caso_id', 'estado']);
        });

        DB::statement("ALTER TABLE envios_a_desarme ADD CONSTRAINT chk_envio_a_desarme_estado CHECK (estado IN ('pendiente','cumplido','cancelado'))");
        DB::statement("ALTER TABLE envios_a_desarme ADD CONSTRAINT chk_envio_a_desarme_cierre CHECK ((estado = 'pendiente') = (cerrado_at IS NULL))");
        DB::statement("ALTER TABLE envios_a_desarme ADD CONSTRAINT chk_envio_a_desarme_llego CHECK (estado <> 'cumplido' OR destino_ubicacion_id IS NOT NULL)");
        // Un solo envío esperando por vehículo y parte.
        DB::statement("ALTER TABLE envios_a_desarme ADD COLUMN abierto_clave VARCHAR(41) GENERATED ALWAYS AS (IF(estado = 'pendiente', CONCAT(caso_id, ':', IFNULL(estructura_id, 0)), NULL)) STORED, ADD UNIQUE KEY uk_envios_a_desarme_abierto (abierto_clave)");
    }

    public function down(): void
    {
        Schema::dropIfExists('envios_a_desarme');
    }
};
