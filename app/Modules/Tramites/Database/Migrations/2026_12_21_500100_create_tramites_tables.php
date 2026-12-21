<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La baja ante el ente y su lista de piezas recuperables (§6.3; modelo de datos §4.5). El semáforo es una columna
 * generada: no puede quedar distinto del estado. El número grabado lo exige la base recién al congelar la lista:
 * antes se puede estar armando sin él, pero no se avanza (`chk_tramite_piezas_numero_grabado`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tramites', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->unique()->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('circuito', 12);
            $table->string('estado', 20);
            $table->string('semaforo', 8)->storedAs("CASE estado WHEN 'enviado' THEN 'blanco' WHEN 'finalizado' THEN 'azul' ELSE 'rojo' END");
            $table->dateTime('estado_desde_at');
            $table->dateTime('documentacion_en_bahia_at')->nullable();
            $table->dateTime('vehiculo_recibido_at')->nullable()->comment('copia de la recepción (Predio), para las colas de la bandeja');
            $table->dateTime('lista_congelada_at')->nullable();
            $table->foreignId('lista_congelada_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('enviado_at')->nullable();
            $table->unsignedTinyInteger('reenvios')->default(0);
            $table->dateTime('finalizado_at')->nullable();
            $table->foreignId('finalizado_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->date('fecha_fin_tramite')->nullable();
            $table->dateTime('vence_tramite_at')->nullable();
            $table->unsignedSmallInteger('plazo_dias_aplicado')->nullable();
            $table->string('rechazo_motivo', 500)->nullable();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['estado', 'estado_desde_at']);
            $table->index('vence_tramite_at');
            $table->index('semaforo');
        });

        DB::statement("ALTER TABLE tramites ADD CONSTRAINT chk_tramites_circuito CHECK (circuito IN ('fisica_04d','digital_ipv'))");
        DB::statement("ALTER TABLE tramites ADD CONSTRAINT chk_tramites_finalizado CHECK (finalizado_at IS NULL OR estado = 'finalizado')");
        DB::statement("ALTER TABLE tramites ADD CONSTRAINT chk_tramites_rechazado CHECK (estado <> 'rechazado' OR rechazo_motivo IS NOT NULL)");
        DB::statement('ALTER TABLE tramites ADD CONSTRAINT chk_tramites_vencimiento CHECK ((fecha_fin_tramite IS NULL) = (vence_tramite_at IS NULL))');

        Schema::create('tramites_estados_historial', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tramite_id')->constrained('tramites')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado_desde', 20)->nullable();
            $table->string('estado_hacia', 20);
            $table->string('motivo', 500)->nullable();
            $table->dateTime('created_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['tramite_id', 'created_at']);
        });

        Schema::create('tramite_piezas', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('tramite_id')->constrained('tramites')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('pieza_catalogo_id')->constrained('piezas_catalogo')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('recuperable');
            $table->boolean('congelada')->default(false);
            $table->boolean('exige_numero_grabado');
            $table->string('numero_grabado', 40)->nullable();
            $table->boolean('requiere_ingeniero');
            $table->string('numero_etiqueta', 16)->nullable();
            $table->boolean('figura_en_planilla')->default(false);
            $table->dateTime('destildada_at')->nullable();
            $table->foreignId('pieza_id')->nullable()->unique()->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['tramite_id', 'pieza_catalogo_id']);
        });

        DB::statement('ALTER TABLE tramite_piezas ADD CONSTRAINT chk_tramite_piezas_numero_grabado CHECK (congelada = 0 OR recuperable = 0 OR exige_numero_grabado = 0 OR numero_grabado IS NOT NULL)');
    }

    public function down(): void
    {
        foreach (['tramite_piezas', 'tramites_estados_historial', 'tramites'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
