<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ordenes (§6.5, modelo de datos §3.5): la consulta al buscador con su hilo, la orden de desarme con su historia de
 * estados y el rechazo con su motivo. Una sola orden abierta por pieza, aunque dos vendedores la pidan a la vez.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultas_buscador', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('pieza_catalogo_id')->constrained('piezas_catalogo')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('pieza_id')->nullable()->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('vendedor_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            // Dónde está el vehículo: ahí está el buscador que la recibe. Si el vehículo se mueve, la consulta lo sigue.
            $table->foreignId('ubicacion_id')->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('buscador_id')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado', 12);
            $table->dateTime('respondida_at')->nullable();
            $table->dateTime('cerrada_at')->nullable();
            $table->unsignedBigInteger('orden_id')->nullable();
            $table->datetimes();
            $table->index(['ubicacion_id', 'estado']);
            $table->index(['vendedor_id', 'estado']);
            $table->index(['caso_id', 'estado']);
        });

        Schema::create('consultas_buscador_mensajes', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('consulta_id')->constrained('consultas_buscador')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('autor_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('de_buscador');
            $table->string('texto', 1000)->nullable();
            $table->foreignId('archivo_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('created_at');
            $table->index(['consulta_id', 'created_at']);
        });
        DB::statement("ALTER TABLE consultas_buscador_mensajes ADD CONSTRAINT chk_consulta_mensaje CHECK (CHAR_LENGTH(TRIM(COALESCE(texto, ''))) > 0 OR archivo_id IS NOT NULL)");

        Schema::create('ordenes_desarme', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('pieza_id')->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('pieza_catalogo_id')->constrained('piezas_catalogo')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('vendedor_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('consulta_id')->nullable()->constrained('consultas_buscador')->restrictOnDelete()->restrictOnUpdate();
            $table->string('area', 10);
            $table->foreignId('ubicacion_id')->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('sucursal_retiro_id')->nullable()->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->string('cliente_nombre', 120)->nullable();
            $table->foreignId('dirigida_a')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('asignada_a')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado', 24);
            $table->string('prioridad', 20);
            $table->unsignedBigInteger('autorizacion_prioridad_id')->nullable();
            $table->unsignedBigInteger('autorizacion_tramite_id')->nullable();
            $table->boolean('seniada')->default(false);
            $table->string('nota', 500)->nullable();
            $table->boolean('aviso_stock_omitido')->default(false);
            $table->dateTime('pedida_at');
            $table->dateTime('en_desarme_at')->nullable();
            $table->dateTime('lista_at')->nullable();
            $table->dateTime('rechazada_at')->nullable();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['estado', 'ubicacion_id', 'area']);
            $table->index(['vendedor_id', 'estado']);
            $table->index(['caso_id', 'estado']);
            $table->index(['asignada_a', 'estado']);
        });
        // Doble clic o dos vendedores con la misma pieza: la base deja una sola orden abierta.
        DB::statement("ALTER TABLE ordenes_desarme ADD COLUMN abierta_clave BIGINT UNSIGNED GENERATED ALWAYS AS (IF(estado IN ('esperando_autorizacion','pedida','esperando_auto','en_desarme'), pieza_id, NULL)) STORED, ADD UNIQUE KEY uk_ordenes_abierta (abierta_clave)");
        DB::statement("ALTER TABLE ordenes_desarme ADD CONSTRAINT chk_orden_tomada CHECK (estado NOT IN ('en_desarme','lista') OR asignada_a IS NOT NULL)");

        Schema::table('consultas_buscador', function (Blueprint $table): void {
            $table->foreign('orden_id')->references('id')->on('ordenes_desarme')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('ordenes_desarme_historial', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('orden_id')->constrained('ordenes_desarme')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado_desde', 24)->nullable();
            $table->string('estado_hacia', 24);
            $table->string('motivo', 255)->nullable();
            $table->dateTime('created_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['orden_id', 'created_at']);
        });

        Schema::create('rechazos_orden', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('orden_id')->unique()->constrained('ordenes_desarme')->restrictOnDelete()->restrictOnUpdate();
            $table->string('motivo', 16);
            $table->string('comentario', 500)->nullable();
            $table->foreignId('archivo_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('corrige_stock');
            // La corrección del stock (rota / no está): pendiente de un superior, aplicada o no aprobada. Null si no corrige.
            $table->string('ajuste', 12)->nullable();
            $table->char('autorizacion_uuid', 36)->nullable();
            $table->dateTime('created_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });
        // El motivo es obligatorio siempre (§6.5): si es «otro», lo dice el comentario.
        DB::statement("ALTER TABLE rechazos_orden ADD CONSTRAINT chk_rechazo_motivo CHECK (motivo IN ('rota','no_era','no_esta','otro') AND (motivo <> 'otro' OR CHAR_LENGTH(TRIM(COALESCE(comentario, ''))) > 0))");
        DB::statement('ALTER TABLE rechazos_orden ADD CONSTRAINT chk_rechazo_ajuste CHECK (corrige_stock = (ajuste IS NOT NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('rechazos_orden');
        Schema::dropIfExists('ordenes_desarme_historial');
        Schema::table('consultas_buscador', function (Blueprint $table): void {
            $table->dropForeign(['orden_id']);
        });
        Schema::dropIfExists('ordenes_desarme');
        Schema::dropIfExists('consultas_buscador_mensajes');
        Schema::dropIfExists('consultas_buscador');
    }
};
