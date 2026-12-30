<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E1-IMP-07: cada venta del listado diario del sistema viejo, de un día al siguiente. `clave` + `orden` la identifican
 * (la oblea sin ceros, o el RP + la pieza; cuatro cubiertas iguales son orden 1…4), así subir el mismo listado dos
 * veces no descuenta dos veces y la que desaparece («Recuperar Venta») devuelve la pieza.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas_sistema_viejo', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('clave', 160);
            $table->unsignedSmallInteger('orden');
            $table->string('pieza', 120);
            $table->unsignedBigInteger('pieza_catalogo_id')->nullable();
            $table->unsignedInteger('rp')->nullable();
            $table->string('oblea', 40)->nullable();
            // descontada | pendiente | resuelta | descartada | recuperada
            $table->string('estado', 12);
            // no_cruza | mas_de_una | no_disponible
            $table->string('motivo', 16)->nullable();
            $table->foreignId('pieza_id')->nullable()->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('primera_importacion_id')->constrained('importaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('ultima_importacion_id')->constrained('importaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('resuelta_at')->nullable();
            $table->foreignId('resuelta_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();

            $table->unique(['clave', 'orden']);
            $table->index(['estado', 'created_at']);
            $table->index('ultima_importacion_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas_sistema_viejo');
    }
};
