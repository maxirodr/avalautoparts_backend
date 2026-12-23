<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Las fotos propias de cada pieza (§6.4). La que no tiene muestra las de su vehículo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fotos_pieza', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('pieza_id')->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('archivo_id')->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedSmallInteger('orden');
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['pieza_id', 'archivo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos_pieza');
    }
};
