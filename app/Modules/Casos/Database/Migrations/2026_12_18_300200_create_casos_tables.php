<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El caso del vehículo y su ficha (modelo de datos §4.4 y §7.1; §6.1). El RP es correlativo, único de por vida y
 * nunca se reutiliza: UNIQUE, CHECK (solo el "por identificar" no lo tiene), trigger que impide cambiarlo una vez
 * asignado y trigger que impide borrar un caso (la anulación es un estado que conserva el RP).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('casos', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->unsignedInteger('rp')->nullable()->unique('uk_casos_rp');
            $table->string('tipo_caso', 16)->nullable();
            $table->string('variante_08', 32)->nullable();
            $table->string('estado', 20);
            $table->dateTime('estado_desde_at');
            $table->date('fecha_alta')->nullable();
            $table->foreignId('compania_id')->nullable()->constrained('companias')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedBigInteger('tramitador_id')->nullable();
            $table->string('numero_siniestro', 40)->nullable()->index();
            $table->string('clasificacion_normativa', 16)->default('art_20_bis');
            $table->bigInteger('costo')->nullable()->comment('centavos ARS');
            $table->bigInteger('costo_usd')->nullable()->comment('centavos USD');
            $table->foreignId('cotizacion_id')->nullable()->constrained('cotizaciones_dolar')->restrictOnDelete()->restrictOnUpdate();
            $table->string('cotizacion_origen', 20)->nullable();
            $table->date('fecha_pago_unidad')->nullable();
            $table->string('estado_pago', 12)->default('se_adeuda');
            $table->boolean('complicado')->default(false);
            $table->dateTime('complicado_at')->nullable();
            $table->foreignId('complicado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('complicado_motivo', 255)->nullable();
            $table->dateTime('anulacion_pedida_at')->nullable();
            $table->foreignId('anulacion_pedida_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('anulacion_pedida_motivo', 500)->nullable();
            $table->dateTime('anulado_at')->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('anulado_motivo', 500)->nullable();
            $table->foreignId('anulado_autorizado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            // FK a `autorizaciones` (Identidad) cuando exista esa tabla (E1-IDE-08).
            $table->unsignedBigInteger('anulado_autorizacion_id')->nullable();
            $table->dateTime('historico_at')->nullable();
            $table->dateTime('vuelto_a_baja_at')->nullable()->comment('08 antieconómico que vuelve al circuito de baja (§6.11)');
            $table->string('ultimo_hito', 32)->nullable();
            $table->dateTime('ultimo_hito_at')->nullable();
            $table->foreignId('retiro_provincia_id')->nullable()->constrained('provincias')->restrictOnDelete()->restrictOnUpdate();
            $table->string('retiro_localidad', 80)->nullable();
            $table->text('datos_retiro')->nullable();
            $table->text('datos_envio')->nullable();
            $table->text('comentario')->nullable();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();

            $table->foreign(['tramitador_id', 'compania_id'], 'fk_casos_tramitador_compania')
                ->references(['id', 'compania_id'])->on('tramitadores')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['estado', 'tipo_caso']);
            $table->index(['estado', 'ultimo_hito', 'ultimo_hito_at']);
            $table->index(['estado_pago', 'estado']);
            $table->index(['complicado', 'estado']);
        });

        Schema::create('vehiculos', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->unique()->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('dominio', 10)->nullable()->index();
            $table->foreignId('marca_id')->nullable()->constrained('marcas')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('modelo_id')->nullable()->constrained('modelos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('submodelo', 80)->nullable();
            $table->unsignedSmallInteger('anio')->nullable();
            $table->string('tipo_vehiculo', 10)->nullable();
            $table->foreignId('combustible_id')->nullable()->constrained('combustibles')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('tiene_gnc')->default(false);
            $table->foreignId('color_id')->nullable()->constrained('colores')->restrictOnDelete()->restrictOnUpdate();
            $table->string('marca_motor', 40)->nullable();
            $table->string('numero_motor', 40)->nullable();
            $table->string('marca_chasis', 40)->nullable();
            $table->string('numero_chasis', 40)->nullable()->index();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['caso_id', 'tipo_vehiculo']);
            $table->index(['marca_id', 'modelo_id', 'anio']);
        });

        Schema::create('casos_estados_historial', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado_desde', 20)->nullable();
            $table->string('estado_hacia', 20);
            $table->string('motivo', 500)->nullable();
            $table->unsignedBigInteger('autorizacion_id')->nullable();
            $table->dateTime('created_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['caso_id', 'created_at']);
            $table->index(['estado_hacia', 'created_at']);
        });

        Schema::create('hitos_caso', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('tipo', 32);
            $table->dateTime('ocurrido_at');
            $table->string('comentario', 500)->nullable();
            $table->foreignId('archivo_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['caso_id', 'ocurrido_at']);
            $table->index(['tipo', 'ocurrido_at']);
        });

        Schema::create('formularios_baja', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('tipo', 8);
            $table->string('parte', 10);
            $table->string('numero_formulario', 30)->nullable();
            $table->string('numero_control', 30)->nullable();
            $table->string('numero_certificado_baja', 30)->nullable()->index();
            $table->string('numero_tramite', 30)->nullable();
            $table->date('fecha')->nullable();
            $table->unsignedBigInteger('documento_caso_id')->nullable();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['caso_id', 'parte']);
            $table->unique(['tipo', 'numero_formulario']);
        });

        // Las piezas que administración pide al dar de alta (§6.2): recuperables y las no recuperables que conviene
        // stockear. La pieza es del catálogo (Tramites): se guarda su uuid con FK, sin leer su tabla (ADR-002).
        Schema::create('casos_piezas_pedidas', function (Blueprint $table): void {
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->char('pieza_catalogo_uuid', 36);
            $table->boolean('recuperable');
            $table->dateTime('created_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->primary(['caso_id', 'pieza_catalogo_uuid']);
            $table->foreign('pieza_catalogo_uuid', 'fk_casos_piezas_pedidas_catalogo')
                ->references('uuid')->on('piezas_catalogo')->restrictOnDelete()->restrictOnUpdate();
        });

        DB::statement("ALTER TABLE casos ADD CONSTRAINT chk_casos_rp CHECK (rp IS NOT NULL OR estado = 'por_identificar')");
        DB::statement("ALTER TABLE casos ADD CONSTRAINT chk_casos_tipo CHECK (tipo_caso IS NOT NULL OR estado = 'por_identificar')");
        DB::statement("ALTER TABLE casos ADD CONSTRAINT chk_casos_variante CHECK (variante_08 IS NULL OR tipo_caso = 'formulario_08')");
        DB::statement("ALTER TABLE casos ADD CONSTRAINT chk_casos_anulado CHECK (estado <> 'anulado' OR (anulado_at IS NOT NULL AND anulado_motivo IS NOT NULL))");
        DB::statement('ALTER TABLE casos ADD CONSTRAINT chk_casos_cotizacion CHECK (cotizacion_id IS NULL OR cotizacion_origen IS NOT NULL)');
        DB::statement("ALTER TABLE vehiculos ADD CONSTRAINT chk_vehiculos_tipo CHECK (tipo_vehiculo IS NULL OR tipo_vehiculo IN ('auto','camioneta','camion'))");

        DB::unprepared("CREATE TRIGGER trg_casos_bd BEFORE DELETE ON casos FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un caso no se borra: se anula y conserva su RP.'");
        DB::unprepared("CREATE TRIGGER trg_casos_bu BEFORE UPDATE ON casos FOR EACH ROW BEGIN IF OLD.rp IS NOT NULL AND NOT (NEW.rp <=> OLD.rp) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El RP de un caso no se cambia nunca.'; END IF; END");
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_casos_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_casos_bd');
        foreach (['casos_piezas_pedidas', 'formularios_baja', 'hitos_caso', 'casos_estados_historial', 'vehiculos', 'casos'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
