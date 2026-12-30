<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Entrega 2 del stock (§6.4, modelo de datos §5): el remito interno que sale solo al mover piezas, con la confirmación
 * pieza por pieza en destino; los faltantes con su motivo y quién los cargó; y los ajustes de stock que nacen de ellos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remitos_internos', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            // Se numera al despachar (secuencia `remito_interno`, sin huecos): el que se arma y no sale no gasta número.
            $table->unsignedInteger('numero')->nullable()->unique();
            $table->foreignId('origen_ubicacion_id')->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('destino_ubicacion_id')->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado', 16);
            $table->dateTime('despachado_at')->nullable();
            $table->foreignId('despachado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('recibido_at')->nullable();
            $table->foreignId('recibido_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['origen_ubicacion_id', 'estado']);
            $table->index(['destino_ubicacion_id', 'estado']);
        });
        DB::statement('ALTER TABLE remitos_internos ADD CONSTRAINT chk_remitos_destino CHECK (origen_ubicacion_id <> destino_ubicacion_id)');
        DB::statement("ALTER TABLE remitos_internos ADD CONSTRAINT chk_remitos_numero CHECK ((estado = 'armado') = (numero IS NULL))");

        Schema::create('remitos_internos_lineas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('remito_interno_id')->constrained('remitos_internos')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('pieza_id')->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            // Lo que dice el remito al despachar, para el libro de actas: no cambia aunque la pieza cambie después.
            $table->unsignedInteger('rp')->nullable();
            $table->string('descripcion', 160)->nullable();
            $table->string('oblea_numero', 16)->nullable();
            $table->string('estado_conservacion', 12)->nullable();
            $table->string('origen_texto', 120)->nullable();
            $table->boolean('recibida')->nullable();
            $table->string('diferencia_motivo', 255)->nullable();
            $table->dateTime('created_at');
            $table->unique(['remito_interno_id', 'pieza_id']);
            $table->index('pieza_id');
        });

        Schema::create('ajustes_stock', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('pieza_id')->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->string('tipo', 20);
            $table->string('motivo', 255);
            $table->string('origen', 16);
            $table->unsignedBigInteger('autorizacion_id')->nullable();
            $table->dateTime('aplicado_at')->nullable();
            $table->foreignId('aplicado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['pieza_id', 'created_at']);
        });
        // El ajuste que nace del rechazo de una orden no se aplica sin la aprobación de un superior (§6.4).
        DB::statement("ALTER TABLE ajustes_stock ADD CONSTRAINT chk_ajustes_rechazo CHECK (origen <> 'rechazo_orden' OR aplicado_at IS NULL OR autorizacion_id IS NOT NULL)");

        Schema::create('faltantes', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('pieza_id')->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->string('origen', 16);
            $table->foreignId('remito_interno_id')->nullable()->constrained('remitos_internos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('motivo', 255);
            $table->foreignId('archivo_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('el_sistema_decia', 160);
            $table->string('estado', 24);
            $table->string('resolucion', 20)->nullable();
            $table->string('nota', 255)->nullable();
            $table->foreignId('ajuste_stock_id')->nullable()->constrained('ajustes_stock')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('resuelto_at')->nullable();
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['estado', 'created_at']);
            $table->index('pieza_id');
        });
        DB::statement('ALTER TABLE faltantes ADD CONSTRAINT chk_faltantes_motivo CHECK (CHAR_LENGTH(TRIM(motivo)) > 0)');
        DB::statement("ALTER TABLE faltantes ADD CONSTRAINT chk_faltantes_resuelto CHECK ((estado = 'resuelto') = (resolucion IS NOT NULL))");
    }

    public function down(): void
    {
        foreach (['faltantes', 'ajustes_stock', 'remitos_internos_lineas', 'remitos_internos'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
