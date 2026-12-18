<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Catálogo oficial de piezas del ente + las piezas propias sin oblea (§6.3, §6.2; modelo-datos §4.5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('piezas_catalogo', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->char('codigo_oficial', 4)->nullable()->unique();
            $table->string('descripcion', 160)->collation('utf8mb4_0900_ai_ci');
            $table->string('clase', 3)->nullable();
            $table->boolean('aplica_auto');
            $table->boolean('aplica_camioneta');
            $table->boolean('aplica_camion');
            $table->boolean('requiere_ingeniero');
            $table->boolean('tiene_numero_grabado');
            $table->string('condicion_entrega', 160)->nullable();
            $table->string('origen', 8);
            $table->boolean('stockeable_no_recuperable')->default(false);
            $table->string('estructura_sugerida', 8)->nullable();
            $table->boolean('activo')->default(false);
            $table->string('rubro', 40)->nullable();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();

            $table->index(['origen', 'activo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('piezas_catalogo');
    }
};
