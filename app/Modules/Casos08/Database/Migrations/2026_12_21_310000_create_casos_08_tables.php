<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El circuito del 08 (§6.11, modelo de datos §4.9). "Cada fecha que se registra lleva su comprobante adjunto": lo
 * exige la base con NOT NULL o con un CHECK donde la fecha puede faltar.
 */
return new class extends Migration
{
    private const array TABLAS = [
        'denuncias_venta', 'multas', 'cuotas_patente', 'seguros_flota', 'tenencias_08', 'exenciones_cuotas', 'exenciones_pasos',
        'exenciones_patentes', 'tramites_impositivos', 'comprobantes_compra_08', 'transferencias_08', 'casos_08',
    ];

    public function up(): void
    {
        Schema::create('casos_08', function (Blueprint $table): void {
            $table->foreignId('caso_id')->primary()->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('radicacion_origen', 80)->nullable()->comment('registro donde está radicado');
            $table->foreignId('radicacion_provincia_id')->nullable()->constrained('provincias')->restrictOnDelete()->restrictOnUpdate();
            $table->string('radicacion_actual', 80)->nullable()->comment('la de Aval desde que se transfiere a su nombre');
            $table->foreignId('radicacion_actual_provincia_id')->nullable()->constrained('provincias')->restrictOnDelete()->restrictOnUpdate();
            $table->string('patente_ente', 12)->nullable()->comment('quién cobra la patente: provincia o municipio');
            $table->string('tipo_gestion', 20)->nullable();
            $table->boolean('lleva_factura')->nullable();
            $table->boolean('factura_determinada')->default(false);
            $table->bigInteger('deuda_patentes')->nullable()->comment('centavos ARS');
            $table->bigInteger('deuda_multas')->nullable()->comment('centavos ARS');
            $table->string('camino', 8)->nullable();
            $table->date('espera_desde')->nullable();
            $table->date('espera_vence_at')->nullable();
            $table->boolean('a_autofacturar')->default(false)->comment('se venció la espera sin venderlo');
            $table->string('venta_cliente', 160)->nullable();
            $table->date('venta_fecha')->nullable();
            $this->archivo($table, 'venta_archivo_id')->nullable();
            $table->boolean('denuncia_requerida')->nullable();
            $table->dateTime('decidido_desarmar_at')->nullable();
            $table->foreignId('decidido_desarmar_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('decidido_desarmar_motivo', 500)->nullable();
            $table->dateTime('cerrado_at')->nullable();
            $this->auditoria($table);
            $table->index(['camino', 'espera_vence_at']);
        });
        $this->conComprobante('casos_08', 'venta_fecha', 'venta_archivo_id');

        Schema::create('transferencias_08', function (Blueprint $table): void {
            $this->base($table);
            $table->string('tipo', 20);
            $table->date('fecha');
            $table->string('cliente_nombre', 160)->nullable();
            $this->archivo($table, 'archivo_id');
            $this->auditoria($table);
            $table->unique(['caso_id', 'tipo']);
        });

        Schema::create('comprobantes_compra_08', function (Blueprint $table): void {
            $this->base($table);
            $table->string('tipo', 20);
            $table->string('numero', 30);
            $table->date('fecha');
            $this->archivo($table, 'archivo_id');
            $this->auditoria($table);
            $table->unique(['caso_id', 'tipo', 'numero']);
        });

        Schema::create('tramites_impositivos', function (Blueprint $table): void {
            $this->base($table);
            $table->string('momento', 8);
            $table->string('tipo', 8);
            $table->string('ente', 80)->nullable();
            $table->string('radicacion_anterior', 160)->nullable();
            $table->string('radicacion_nueva', 160)->nullable();
            $table->date('fecha')->nullable();
            $this->archivo($table, 'archivo_id')->nullable();
            $this->auditoria($table);
        });
        $this->conComprobante('tramites_impositivos', 'fecha', 'archivo_id');

        Schema::create('exenciones_patentes', function (Blueprint $table): void {
            $this->base($table);
            $table->unique('caso_id');
            $table->string('estado', 24)->index();
            $table->string('numero_tramite', 40)->nullable();
            $table->date('fecha_estimada_respuesta')->nullable();
            $table->string('expediente', 60)->nullable();
            $table->bigInteger('suma_esperada')->nullable()->comment('centavos ARS');
            $table->bigInteger('suma_otorgada')->default(0)->comment('centavos ARS');
            $table->boolean('cierra')->nullable();
            $this->auditoria($table);
        });

        Schema::create('exenciones_pasos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exencion_id')->constrained('exenciones_patentes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('paso', 24);
            $table->date('fecha');
            $this->archivo($table, 'archivo_id');
            $table->dateTime('created_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('exenciones_cuotas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exencion_id')->constrained('exenciones_patentes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('cuota', 20);
            $table->bigInteger('importe_exento')->comment('centavos ARS');
            $table->unique(['exencion_id', 'cuota']);
        });

        Schema::create('tenencias_08', function (Blueprint $table): void {
            $this->base($table);
            $table->string('tipo', 8);
            $table->date('desde');
            $this->archivo($table, 'desde_archivo_id');
            $table->date('hasta')->nullable();
            $this->archivo($table, 'hasta_archivo_id')->nullable();
            $this->auditoria($table);
            $table->index(['tipo', 'hasta']);
        });
        $this->conComprobante('tenencias_08', 'hasta', 'hasta_archivo_id');

        Schema::create('seguros_flota', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('tenencia_08_id')->constrained('tenencias_08')->restrictOnDelete()->restrictOnUpdate();
            $table->string('poliza', 40);
            $table->date('vence_el')->nullable();
            $table->bigInteger('importe_cuota')->comment('centavos ARS');
            $this->archivo($table, 'archivo_id');
            $this->auditoria($table);
        });

        Schema::create('cuotas_patente', function (Blueprint $table): void {
            $this->base($table);
            $table->string('ente', 12);
            $table->string('periodo', 20);
            $table->bigInteger('importe')->comment('centavos ARS');
            $table->date('vence_el')->index();
            $table->date('pagada_at')->nullable();
            $this->archivo($table, 'archivo_pago_id')->nullable();
            $table->string('a_cargo_de', 8);
            $this->auditoria($table);
            $table->unique(['caso_id', 'ente', 'periodo']);
        });
        $this->conComprobante('cuotas_patente', 'pagada_at', 'archivo_pago_id');

        Schema::create('multas', function (Blueprint $table): void {
            $this->base($table);
            $table->date('fecha');
            $table->bigInteger('importe')->comment('centavos ARS');
            $this->archivo($table, 'archivo_id');
            $table->string('a_cargo_de', 8);
            $this->auditoria($table);
        });

        Schema::create('denuncias_venta', function (Blueprint $table): void {
            $this->base($table);
            $table->unique('caso_id');
            $table->date('fecha');
            $this->archivo($table, 'archivo_id');
            $this->auditoria($table);
        });
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }

    private function base(Blueprint $table): void
    {
        $table->id();
        $table->uuid()->unique();
        $table->foreignId('caso_id')->constrained('casos_08', 'caso_id')->restrictOnDelete()->restrictOnUpdate();
    }

    private function archivo(Blueprint $table, string $columna): Illuminate\Database\Schema\ColumnDefinition
    {
        $definicion = $table->unsignedBigInteger($columna);
        $table->foreign($columna)->references('id')->on('archivos')->restrictOnDelete()->restrictOnUpdate();

        return $definicion;
    }

    private function auditoria(Blueprint $table): void
    {
        $table->datetimes();
        $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
    }

    private function conComprobante(string $tabla, string $fecha, string $archivo): void
    {
        DB::statement("ALTER TABLE {$tabla} ADD CONSTRAINT chk_{$tabla}_comprobante CHECK ({$fecha} IS NULL OR {$archivo} IS NOT NULL)");
    }
};
