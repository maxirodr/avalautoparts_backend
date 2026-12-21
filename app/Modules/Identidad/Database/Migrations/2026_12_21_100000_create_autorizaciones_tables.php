<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** "Las excepciones siempre dejan huella" (§6.5, modelo de datos §4.2) y qué tipos piden autorización (§6.4). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autorizaciones', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('tipo', 48);
            $table->string('estado', 12);
            $table->string('sujeto_tipo', 40);
            $table->unsignedBigInteger('sujeto_id');
            $table->uuid('sujeto_uuid');
            $table->string('resumen', 255);
            $table->foreignId('solicitada_por')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('motivo_solicitud', 500);
            $table->json('datos');
            $table->foreignId('resuelta_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('resuelta_at')->nullable();
            $table->dateTime('consumida_at')->nullable();
            $table->string('motivo_resolucion', 500)->nullable();
            // Un solo pedido pendiente por tipo y sujeto, aunque lleguen dos a la vez.
            $table->string('pendiente_clave', 120)->nullable()
                ->virtualAs("IF(estado = 'pendiente', CONCAT(tipo, ':', sujeto_tipo, ':', sujeto_id), NULL)")->unique();
            $table->datetimes();
            $table->index(['estado', 'tipo', 'created_at']);
            $table->index(['sujeto_tipo', 'sujeto_id']);
        });

        DB::statement("ALTER TABLE autorizaciones ADD CONSTRAINT chk_autorizacion_estado CHECK (estado IN ('pendiente','aprobada','rechazada','consumida','vencida'))");
        DB::statement("ALTER TABLE autorizaciones ADD CONSTRAINT chk_autorizacion_resuelta CHECK (estado = 'pendiente' OR resuelta_por IS NOT NULL)");
        DB::statement('ALTER TABLE autorizaciones ADD CONSTRAINT chk_autorizacion_no_propia CHECK (resuelta_por IS NULL OR resuelta_por <> solicitada_por)');

        Schema::create('autorizaciones_config', function (Blueprint $table): void {
            $table->string('tipo', 48)->primary();
            $table->boolean('requiere');
            $table->dateTime('updated_at');
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autorizaciones_config');
        Schema::dropIfExists('autorizaciones');
    }
};
