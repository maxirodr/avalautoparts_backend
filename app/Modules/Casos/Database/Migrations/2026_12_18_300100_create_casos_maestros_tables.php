<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Maestros de Casos (modelo de datos §4.4; §6.1 "listas que se administran desde el sistema: se eligen de la
 * lista, no se escriben a mano"). Se desactivan, nunca se borran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companias', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('razon_social', 160);
            $table->char('cuit', 11)->nullable()->unique();
            $table->json('emails');
            $table->string('telefono', 60)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->string('costo_04c', 12)->nullable()->comment('sin_costo / con_costo (§6.1)');
            $table->boolean('activo')->default(true);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index('razon_social');
        });

        Schema::create('tramitadores', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('compania_id')->constrained('companias')->restrictOnDelete()->restrictOnUpdate();
            $table->string('nombre', 120);
            $table->string('email', 190);
            $table->string('telefono', 60)->nullable();
            $table->boolean('activo')->default(true);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['id', 'compania_id']);
            $table->unique(['compania_id', 'email']);
        });

        Schema::create('transportes', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('razon_social', 160);
            $table->char('cuit', 11)->nullable()->unique();
            $table->boolean('propio')->default(false);
            $table->json('emails');
            $table->string('telefono', 60)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('marcas', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 60)->unique();
            $table->boolean('activo')->default(true);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('modelos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marca_id')->constrained('marcas')->restrictOnDelete()->restrictOnUpdate();
            $table->string('nombre', 80);
            $table->boolean('activo')->default(true);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['marca_id', 'nombre']);
        });

        Schema::create('combustibles', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 20)->unique();
        });

        Schema::create('colores', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 30)->unique();
        });

        Schema::create('provincias', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 60)->unique();
            $table->char('codigo', 1)->unique();
        });

        Schema::create('cotizaciones_dolar', function (Blueprint $table): void {
            $table->id();
            $table->date('fecha');
            $table->string('fuente', 40);
            $table->decimal('compra', 12, 4);
            $table->decimal('venta', 12, 4);
            $table->decimal('promedio', 12, 4)->storedAs('(compra + venta) / 2');
            $table->dateTime('obtenida_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['fecha', 'fuente']);
        });

        DB::statement("ALTER TABLE companias ADD CONSTRAINT chk_companias_costo_04c CHECK (costo_04c IS NULL OR costo_04c IN ('sin_costo','con_costo'))");
    }

    public function down(): void
    {
        foreach (['cotizaciones_dolar', 'provincias', 'colores', 'combustibles', 'modelos', 'marcas', 'transportes', 'tramitadores', 'companias'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
