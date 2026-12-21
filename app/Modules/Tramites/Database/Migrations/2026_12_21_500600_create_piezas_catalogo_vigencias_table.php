<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Desde cuándo y hasta cuándo Aval pide cada pieza (§6.3). `piezas_catalogo.activo` es la vigencia de hoy. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('piezas_catalogo_vigencias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pieza_catalogo_id')->constrained('piezas_catalogo')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('pedida');
            $table->date('desde');
            $table->date('hasta')->nullable()->comment('no incluido; null = sigue');
            $table->unsignedBigInteger('abierta_clave')->nullable()->storedAs('IF(hasta IS NULL, pieza_catalogo_id, NULL)')->unique('uk_vigencias_abierta');
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['pieza_catalogo_id', 'desde']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('piezas_catalogo_vigencias');
    }
};
