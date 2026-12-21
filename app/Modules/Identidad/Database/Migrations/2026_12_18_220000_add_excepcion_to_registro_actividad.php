<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Las excepciones siempre dejan huella" (§6.5) y se filtran aparte en el registro de actividad (C.11,
 * boceto 99 "Solo excepciones"): las que se resolvieron solas y las que pidieron autorización.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registro_actividad', function (Blueprint $table): void {
            $table->boolean('excepcion')->default(false)->after('resultado');
            $table->index(['excepcion', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('registro_actividad', function (Blueprint $table): void {
            $table->dropIndex(['excepcion', 'created_at']);
            $table->dropColumn('excepcion');
        });
    }
};
