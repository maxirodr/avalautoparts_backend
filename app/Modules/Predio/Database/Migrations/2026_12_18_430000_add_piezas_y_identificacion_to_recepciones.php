<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** §6.2: cuántas quedan buenas de una pieza ("llegaron dos cubiertas y no cinco") y cuándo se identificó el vehículo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recepciones_diferencias', function (Blueprint $table): void {
            $table->unsignedTinyInteger('quedan')->default(0)->after('cantidad');
        });

        Schema::table('recepciones', function (Blueprint $table): void {
            $table->dateTime('identificada_at')->nullable()->after('por_identificar');
            $table->index(['por_identificar', 'identificada_at']);
        });
    }

    public function down(): void
    {
        Schema::table('recepciones', function (Blueprint $table): void {
            $table->dropIndex(['por_identificar', 'identificada_at']);
            $table->dropColumn('identificada_at');
        });
        Schema::table('recepciones_diferencias', fn (Blueprint $table) => $table->dropColumn('quedan'));
    }
};
