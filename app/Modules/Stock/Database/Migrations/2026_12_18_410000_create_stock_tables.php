<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stock de la Entrega 1 (§6.4, modelo de datos §4.7): estanterías con capacidad opcional, la pieza con o
 * sin documentación, su historia, sus fotos y la proyección de la consulta del mostrador (ADR-008).
 * `caso_id` todavía sin FK: la tabla `casos` la crea Casos (Línea B); la FK se suma cuando exista.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estanterias', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('ubicacion_id')->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->string('nombre', 40);
            $table->string('tipo', 16);
            $table->unsignedSmallInteger('capacidad')->nullable();
            $table->boolean('activo')->default(true);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['ubicacion_id', 'nombre']);
        });

        Schema::create('piezas', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->unsignedBigInteger('caso_id')->nullable();
            $table->unsignedInteger('rp')->nullable();
            $table->foreignId('pieza_catalogo_id')->constrained('piezas_catalogo')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('con_documentacion');
            // El 04 del motor del 04CAM, su documentación propia (Casos).
            $table->unsignedBigInteger('documento_caso_id')->nullable();
            $table->string('confirmacion', 12);
            $table->string('habilitacion', 12);
            $table->string('situacion', 16);
            $table->string('estado_comercial', 12);
            // Estructura del vehículo partido (Entrega 2).
            $table->unsignedBigInteger('estructura_id')->nullable();
            $table->foreignId('estanteria_id')->nullable()->constrained('estanterias')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado_conservacion', 12)->nullable();
            $table->string('observacion', 255)->nullable();
            $table->string('numero_grabado', 40)->nullable();
            $table->boolean('solo_venta_directa')->default(false);
            $table->string('origen', 20);
            $table->string('codigo_interno_legado', 20)->nullable()->index();
            $table->string('codigo_interno_auto_legado', 20)->nullable()->index();
            // La recepción que la propuso (Predio): una recepción no carga dos veces las mismas piezas.
            $table->string('recepcion_uuid', 36)->nullable()->index();
            $table->dateTime('confirmada_at')->nullable();
            $table->foreignId('confirmada_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('stockeada_at')->nullable();
            $table->foreignId('stockeada_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['caso_id', 'situacion']);
            $table->index(['caso_id', 'estructura_id']);
            $table->index(['pieza_catalogo_id', 'situacion']);
            $table->index('rp');
            $table->index(['estado_comercial', 'situacion']);
        });

        DB::statement("ALTER TABLE piezas ADD CONSTRAINT chk_piezas_estante CHECK ((situacion = 'en_estanteria') = (estanteria_id IS NOT NULL))");
        DB::statement("ALTER TABLE piezas ADD CONSTRAINT chk_piezas_estructura CHECK (estructura_id IS NULL OR situacion = 'puesta')");
        DB::statement('ALTER TABLE piezas ADD CONSTRAINT chk_piezas_doc_propio CHECK (documento_caso_id IS NULL OR con_documentacion = 1)');
        DB::statement("ALTER TABLE piezas ADD CONSTRAINT chk_piezas_habilitacion CHECK ((con_documentacion = 0) = (habilitacion = 'no_aplica'))");
        DB::statement("ALTER TABLE piezas ADD CONSTRAINT chk_piezas_caso_legado CHECK (caso_id IS NOT NULL OR (origen = 'migracion' AND codigo_interno_legado IS NOT NULL))");
        DB::statement('ALTER TABLE piezas ADD CONSTRAINT chk_piezas_rp CHECK ((caso_id IS NULL) = (rp IS NULL))');
        DB::statement("ALTER TABLE piezas ADD CONSTRAINT chk_piezas_confirmacion CHECK (confirmacion IN ('sugerida','confirmada','descartada'))");

        Schema::create('piezas_historial', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('pieza_id')->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->string('maquina', 20);
            $table->string('desde', 16)->nullable();
            $table->string('hacia', 16);
            $table->foreignId('estanteria_desde_id')->nullable()->constrained('estanterias')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('estanteria_hacia_id')->nullable()->constrained('estanterias')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('ubicacion_desde_id')->nullable()->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('ubicacion_hacia_id')->nullable()->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->string('motivo', 255)->nullable();
            $table->string('referencia_tipo', 32)->nullable();
            $table->string('referencia_id', 36)->nullable();
            $table->unsignedBigInteger('autorizacion_id')->nullable();
            $table->dateTime('created_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['pieza_id', 'created_at']);
            $table->index(['maquina', 'hacia', 'created_at']);
        });

        Schema::create('mostrador_piezas', function (Blueprint $table): void {
            $table->unsignedBigInteger('pieza_id')->primary();
            $table->foreign('pieza_id')->references('id')->on('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->char('pieza_uuid', 36);
            $table->unsignedBigInteger('caso_id')->nullable();
            $table->unsignedInteger('rp')->nullable();
            $table->string('oblea_numero', 16)->nullable();
            $table->string('oblea_sin_ceros', 16)->nullable()->unique('uk_mp_oblea');
            $table->string('codigo_historico', 20)->nullable();
            $table->unsignedBigInteger('pieza_catalogo_id');
            $table->string('nombre_pieza', 160);
            $table->unsignedBigInteger('codigo_equivalencia_id')->nullable();
            $table->string('grupo', 8);
            $table->boolean('es_corte')->default(false);
            $table->unsignedBigInteger('marca_id')->nullable();
            $table->unsignedBigInteger('modelo_id')->nullable();
            $table->string('marca', 80)->nullable();
            $table->string('modelo', 80)->nullable();
            $table->string('version', 80)->nullable();
            $table->unsignedSmallInteger('anio')->nullable();
            $table->string('combustible', 20)->nullable();
            $table->string('tipo_vehiculo', 10)->nullable();
            $table->string('confirmacion', 12);
            $table->boolean('con_documentacion');
            $table->string('estado_pieza', 16);
            $table->string('conservacion', 12)->nullable();
            $table->boolean('habilitada');
            $table->string('paso_tramite', 60)->nullable();
            $table->string('donde', 10);
            $table->unsignedBigInteger('ubicacion_id')->nullable();
            $table->unsignedBigInteger('estanteria_id')->nullable();
            $table->unsignedBigInteger('estructura_id')->nullable();
            $table->unsignedBigInteger('zona_id')->nullable();
            $table->unsignedBigInteger('sector_id')->nullable();
            $table->string('etiqueta_ubicacion', 120);
            $table->boolean('reservada')->default(false);
            $table->string('reserva_cliente_nombre', 120)->nullable();
            $table->dateTime('reserva_desde')->nullable();
            $table->dateTime('reserva_hasta')->nullable();
            $table->char('foto_archivo_uuid', 36)->nullable();
            $table->boolean('foto_es_del_caso')->default(false);
            $table->dateTime('proyectado_at');
            $table->unsignedBigInteger('version_fuente');
            $table->index(['pieza_catalogo_id', 'modelo_id', 'anio'], 'idx_mp_pieza_modelo_anio');
            $table->index('codigo_equivalencia_id', 'idx_mp_equivalencia');
            $table->index(['marca_id', 'modelo_id', 'anio', 'combustible'], 'idx_mp_vehiculo');
            $table->index('rp', 'idx_mp_rp');
            $table->index(['ubicacion_id', 'estanteria_id'], 'idx_mp_ubicacion');
            $table->index('sector_id', 'idx_mp_sector');
            $table->index('codigo_historico', 'idx_mp_historico');
            $table->index(['donde', 'ubicacion_id', 'rp'], 'idx_mp_orden');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mostrador_piezas');
        Schema::dropIfExists('piezas_historial');
        Schema::dropIfExists('piezas');
        Schema::dropIfExists('estanterias');
    }
};
