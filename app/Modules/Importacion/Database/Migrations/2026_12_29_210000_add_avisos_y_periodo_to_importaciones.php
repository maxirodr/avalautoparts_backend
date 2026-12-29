<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lo que entra pero hay que revisar (§10: "lo que no entra derecho queda señalado para revisar, sin cortar la carga")
 * y el filtro por fecha de la corrida (E1-IMP-03 crit. 2: cuánto histórico se trae).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('importaciones', function (Blueprint $table): void {
            $table->date('desde')->nullable()->after('ubicacion_id');
            $table->unsignedInteger('filas_omitidas')->default(0)->after('filas_error');
            $table->unsignedInteger('filas_con_aviso')->default(0)->after('filas_omitidas');
        });
        Schema::table('importaciones_filas', function (Blueprint $table): void {
            $table->json('avisos')->nullable()->after('errores');
        });
    }

    public function down(): void
    {
        Schema::table('importaciones_filas', function (Blueprint $table): void {
            $table->dropColumn('avisos');
        });
        Schema::table('importaciones', function (Blueprint $table): void {
            $table->dropColumn(['desde', 'filas_omitidas', 'filas_con_aviso']);
        });
    }
};
