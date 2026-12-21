<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** La plata del vehículo (§6.1, modelo de datos §4.4): facturas del proveedor, órdenes de pago y gastos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facturas_proveedor', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('compania_id')->nullable()->constrained('companias')->restrictOnDelete()->restrictOnUpdate();
            $table->string('emisor_razon_social', 160)->nullable();
            $table->string('tipo_comprobante', 8);
            $table->string('numero', 20);
            $table->date('fecha');
            $table->bigInteger('importe_total')->comment('centavos ARS');
            $table->boolean('sin_detalle')->default(false)->comment('"vehículos varios"');
            $table->foreignId('archivo_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $this->auditoria($table);
            $table->unique(['compania_id', 'tipo_comprobante', 'numero'], 'uk_facturas_proveedor_numero');
        });

        Schema::create('facturas_proveedor_casos', function (Blueprint $table): void {
            $table->foreignId('factura_proveedor_id')->constrained('facturas_proveedor')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->bigInteger('importe_asignado')->nullable()->comment('centavos ARS');
            $table->dateTime('created_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->primary(['factura_proveedor_id', 'caso_id']);
        });

        Schema::create('ordenes_pago', function (Blueprint $table): void {
            $table->id();
            // Lo genera la pantalla: confirmar dos veces la misma orden choca acá y devuelve la que ya está.
            $table->uuid()->unique();
            $table->unsignedInteger('numero')->unique();
            $table->foreignId('compania_id')->nullable()->constrained('companias')->restrictOnDelete()->restrictOnUpdate();
            $table->date('fecha');
            $table->bigInteger('importe_total')->comment('centavos ARS');
            $table->string('medio', 20);
            $table->foreignId('archivo_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $this->auditoria($table);
        });

        Schema::create('ordenes_pago_facturas', function (Blueprint $table): void {
            $table->foreignId('orden_pago_id')->constrained('ordenes_pago')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('factura_proveedor_id')->constrained('facturas_proveedor')->restrictOnDelete()->restrictOnUpdate();
            $table->bigInteger('importe_imputado')->comment('centavos ARS');
            $table->primary(['orden_pago_id', 'factura_proveedor_id']);
        });

        Schema::create('gastos_caso', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('tipo', 16);
            $table->string('concepto', 160);
            $table->bigInteger('importe')->comment('centavos');
            $table->char('moneda', 3)->default('ARS');
            $table->date('fecha');
            $table->foreignId('archivo_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $this->auditoria($table);
        });
    }

    public function down(): void
    {
        foreach (['gastos_caso', 'ordenes_pago_facturas', 'ordenes_pago', 'facturas_proveedor_casos', 'facturas_proveedor'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }

    private function auditoria(Blueprint $table): void
    {
        $table->datetimes();
        $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
    }
};
