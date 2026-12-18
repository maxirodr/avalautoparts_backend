<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Las cinco ubicaciones y los depósitos de terceros, con funciones editables (§6.4, modelo de datos §4 y §8).
 * "Predio", "depósito" y "sucursal" no son tablas: son ubicaciones con esa función.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ubicaciones', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('nombre', 60)->unique();
            $table->string('tipo', 16);
            // FK a `provincias` (Casos) cuando exista esa tabla.
            $table->unsignedBigInteger('provincia_id')->nullable();
            $table->string('direccion', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->smallInteger('orden')->default(0);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('ubicaciones_funciones', function (Blueprint $table): void {
            $table->foreignId('ubicacion_id')->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->string('funcion', 20);
            $table->dateTime('created_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->primary(['ubicacion_id', 'funcion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ubicaciones_funciones');
        Schema::dropIfExists('ubicaciones');
    }
};
