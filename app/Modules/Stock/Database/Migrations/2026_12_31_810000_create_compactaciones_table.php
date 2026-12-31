<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La compactación (§6.4, D-150, D-308): la marca «listo para compactar» de un vehículo, o de una parte del vehículo
 * partido, con la foto de lo que el sistema controló al marcarlo. La base guarda la evidencia y la hace obligatoria:
 * no hay marca sin la baja hecha, ni con pendientes sin la autorización de un superior, ni directa sin su motivo.
 * Marcar no toca la ubicación del vehículo: el lugar se libera recién con el retiro (`retirado_at`).
 * La venta de chatarra (Entrega 3) cuelga de esta fila: se suma su columna cuando exista la venta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compactaciones', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            // NULL = el vehículo entero; del partido se compacta cada parte por separado (D-307).
            $table->foreignId('estructura_id')->nullable()->constrained('estructuras_vehiculo')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado', 24);
            $table->string('via', 12);
            $table->string('motivo', 500)->nullable();
            $table->boolean('confirmada')->default(false);
            // La foto del control, tomada en la transacción de la marca con las piezas bloqueadas.
            $table->boolean('dado_de_baja');
            $table->boolean('tramite_finalizado');
            $table->unsignedSmallInteger('piezas_puestas');
            $table->unsignedSmallInteger('piezas_comprometidas');
            $table->unsignedSmallInteger('ordenes_abiertas');
            $table->foreignId('autorizacion_id')->nullable()->constrained('autorizaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->uuid('autorizacion_uuid')->nullable();
            $table->string('motivo_no_autorizada', 500)->nullable();
            $table->dateTime('marcada_at')->nullable();
            $table->foreignId('marcada_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('retirado_at')->nullable();
            $table->foreignId('retirado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['estado', 'marcada_at']);
        });

        DB::statement("ALTER TABLE compactaciones ADD CONSTRAINT chk_compactacion_estado CHECK (estado IN ('esperando_autorizacion','marcada','retirada','no_autorizada'))");
        DB::statement("ALTER TABLE compactaciones ADD CONSTRAINT chk_compactacion_via CHECK (via IN ('lista','patio','logistica'))");
        // Solo se compacta un vehículo dado de baja (D-150).
        DB::statement('ALTER TABLE compactaciones ADD CONSTRAINT chk_compactacion_baja CHECK (dado_de_baja = 1)');
        // Nunca algo que un cliente ya pagó, ni con el trámite sin finalizar, sin la autorización de un superior.
        DB::statement("ALTER TABLE compactaciones ADD CONSTRAINT chk_compactacion_pendientes CHECK (estado NOT IN ('marcada','retirada') OR (tramite_finalizado = 1 AND piezas_comprometidas = 0 AND ordenes_abiertas = 0) OR autorizacion_id IS NOT NULL)");
        // Compactar directo, o con piezas todavía puestas, lleva confirmación y motivo (D-308).
        DB::statement("ALTER TABLE compactaciones ADD CONSTRAINT chk_compactacion_motivo CHECK ((via = 'lista' AND piezas_puestas = 0) OR (confirmada = 1 AND motivo IS NOT NULL AND CHAR_LENGTH(TRIM(motivo)) > 0))");
        DB::statement("ALTER TABLE compactaciones ADD CONSTRAINT chk_compactacion_marcada CHECK (estado NOT IN ('marcada','retirada') OR marcada_at IS NOT NULL)");
        DB::statement("ALTER TABLE compactaciones ADD CONSTRAINT chk_compactacion_retirada CHECK ((estado = 'retirada') = (retirado_at IS NOT NULL))");
        // Un vehículo (o una parte) se compacta una sola vez: una fila vigente por vehículo y parte.
        DB::statement("ALTER TABLE compactaciones ADD COLUMN vigente_clave VARCHAR(41) GENERATED ALWAYS AS (IF(estado <> 'no_autorizada', CONCAT(caso_id, ':', IFNULL(estructura_id, 0)), NULL)) STORED, ADD UNIQUE KEY uk_compactaciones_vigente (vigente_clave)");
    }

    public function down(): void
    {
        Schema::dropIfExists('compactaciones');
    }
};
