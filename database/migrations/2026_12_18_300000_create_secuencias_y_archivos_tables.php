<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shared kernel (modelo de datos §4.1): numeradores correlativos sin huecos (`secuencias`: el RP, las órdenes
 * de traslado, las bateas, las órdenes de pago) y todo archivo subido o generado (`archivos`, ADR-007).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secuencias', function (Blueprint $table): void {
            $table->string('nombre', 40)->primary();
            $table->unsignedBigInteger('ultimo_valor');
            $table->unsignedBigInteger('valor_inicial');
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('archivos', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('disco', 20);
            $table->string('ruta', 255);
            $table->string('nombre_original', 255)->nullable();
            $table->string('mime', 80);
            $table->unsignedBigInteger('bytes');
            $table->char('sha256', 64)->index();
            $table->unsignedSmallInteger('ancho')->nullable();
            $table->unsignedSmallInteger('alto')->nullable();
            $table->string('tipo', 24);
            $table->string('propietario_modulo', 20);
            $table->string('propietario_tipo', 40);
            $table->char('propietario_uuid', 36);
            $table->foreignId('subido_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('thumbnail_ruta', 255)->nullable();
            $table->foreignId('derivado_de_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['propietario_tipo', 'propietario_uuid']);
            $table->unique(['propietario_tipo', 'propietario_uuid', 'sha256'], 'uk_archivos_propietario_sha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos');
        Schema::dropIfExists('secuencias');
    }
};
