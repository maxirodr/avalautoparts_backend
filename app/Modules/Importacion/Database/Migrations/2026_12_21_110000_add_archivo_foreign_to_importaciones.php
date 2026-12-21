<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** La planilla de la corrida apunta a `archivos` (ADR-007), que se creó después que esta tabla. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('importaciones', function (Blueprint $table): void {
            $table->foreign('archivo_id')->references('id')->on('archivos')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('importaciones', function (Blueprint $table): void {
            $table->dropForeign(['archivo_id']);
        });
    }
};
