<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shared kernel (modelo de datos §4.1): parámetros de negocio con su historial,
 * palabras de los estados, feriados y borradores de las cargas largas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametros', function (Blueprint $table): void {
            $table->id();
            $table->string('clave', 80)->unique();
            $table->string('modulo', 20);
            $table->string('tipo', 16);
            $table->json('valor')->nullable()->comment('NULL = a definir con el cliente: leerlo falla, nunca se inventa');
            $table->dateTime('vigente_desde');
            $table->string('descripcion', 255);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('parametros_historial', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parametro_id')->constrained('parametros')->restrictOnDelete()->restrictOnUpdate();
            $table->json('valor_anterior')->nullable();
            $table->json('valor_nuevo')->nullable();
            $table->dateTime('vigente_desde');
            $table->dateTime('vigente_hasta')->nullable();
            $table->string('motivo', 255)->nullable();
            $table->dateTime('created_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['parametro_id', 'vigente_desde']);
        });

        Schema::create('etiquetas_estado', function (Blueprint $table): void {
            $table->id();
            $table->string('maquina', 48);
            $table->string('valor', 32);
            $table->string('etiqueta', 60);
            $table->string('color', 16)->nullable();
            $table->smallInteger('orden')->default(0);
            $table->dateTime('updated_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['maquina', 'valor']);
        });

        Schema::create('feriados', function (Blueprint $table): void {
            $table->date('fecha')->primary();
            $table->string('descripcion', 80);
            $table->dateTime('created_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('borradores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('tipo', 40);
            $table->string('clave', 64);
            $table->json('payload');
            $table->unsignedInteger('version');
            $table->datetimes();
            $table->unique(['user_id', 'tipo', 'clave']);
            $table->index(['user_id', 'tipo', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borradores');
        Schema::dropIfExists('feriados');
        Schema::dropIfExists('etiquetas_estado');
        Schema::dropIfExists('parametros_historial');
        Schema::dropIfExists('parametros');
    }
};
