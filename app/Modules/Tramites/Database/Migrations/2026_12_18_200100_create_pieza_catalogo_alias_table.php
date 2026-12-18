<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cómo escribe el ente cada pieza en sus planillas (ADR-009 §5; modelo-datos §4.5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pieza_catalogo_alias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pieza_catalogo_id')->constrained('piezas_catalogo')->restrictOnDelete()->restrictOnUpdate();
            $table->string('alias', 160)->unique();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pieza_catalogo_alias');
    }
};
