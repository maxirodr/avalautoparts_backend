<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** La foto sabe en qué recepción se sacó (§6.2). `fotos_caso` se crea antes que `recepciones`: el vínculo va acá. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fotos_caso', function (Blueprint $table): void {
            $table->foreign('recepcion_id')->references('id')->on('recepciones')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('fotos_caso', fn (Blueprint $table) => $table->dropForeign(['recepcion_id']));
    }
};
