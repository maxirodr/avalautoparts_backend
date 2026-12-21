<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El viaje del vehículo tramo por tramo y las bateas (§6.1, modelo de datos §4.4). Las ubicaciones se guardan por
 * uuid con FK: son de Predio, que depende de Casos, y Casos no puede pedirle el id (como la pieza del catálogo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bateas', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->unsignedInteger('numero')->unique();
            $table->foreignId('transporte_id')->constrained('transportes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('chofer', 80)->nullable();
            $table->bigInteger('costo_total')->nullable()->comment('centavos ARS');
            $table->unsignedSmallInteger('unidades');
            $this->ubicacion($table, 'origen_ubicacion_uuid');
            $this->ubicacion($table, 'destino_ubicacion_uuid');
            $table->dateTime('salida_at')->nullable();
            $table->dateTime('llegada_at')->nullable();
            $table->dateTime('cancelado_at')->nullable();
            $table->string('remito_talonario', 30)->nullable()->comment('número del talonario legal que usan hoy');
            $table->string('cot', 40)->nullable();
            $table->string('comentario', 255)->nullable();
            $this->auditoria($table);
            $table->index('llegada_at');
        });

        Schema::create('traslados', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('caso_id')->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedInteger('numero_orden')->unique();
            $table->string('estado', 12)->index();
            $this->ubicacion($table, 'origen_ubicacion_uuid');
            $this->ubicacion($table, 'destino_ubicacion_uuid');
            $table->dateTime('emitida_at');
            $table->string('comentario', 255)->nullable();
            $this->auditoria($table);
        });

        Schema::create('tramos_traslado', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('traslado_id')->constrained('traslados')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedTinyInteger('orden');
            $table->foreignId('batea_id')->nullable()->constrained('bateas')->restrictOnDelete()->restrictOnUpdate();
            $this->ubicacion($table, 'origen_ubicacion_uuid');
            $this->ubicacion($table, 'destino_ubicacion_uuid');
            $table->foreignId('transporte_id')->nullable()->constrained('transportes')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('grua_propia');
            $table->string('chofer', 80)->nullable();
            $table->bigInteger('costo')->nullable()->comment('centavos ARS; en batea, su parte');
            $table->string('comentario', 255)->nullable();
            $table->dateTime('salida_at')->nullable();
            $table->dateTime('llegada_at')->nullable();
            $table->dateTime('cancelado_at')->nullable();
            $this->auditoria($table);
            $table->unique(['traslado_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tramos_traslado');
        Schema::dropIfExists('traslados');
        Schema::dropIfExists('bateas');
    }

    private function ubicacion(Blueprint $table, string $columna): void
    {
        $table->char($columna, 36);
        $table->foreign($columna)->references('uuid')->on('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
    }

    private function auditoria(Blueprint $table): void
    {
        $table->datetimes();
        $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
    }
};
