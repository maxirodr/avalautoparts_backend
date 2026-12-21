<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Los 08 que vuelven a la baja (§6.11) y esperan que administración elija con qué tipo de baja. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bajas_por_definir', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('caso_id')->unique()->constrained('casos')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('tramite_id')->nullable()->comment('null = falta elegir')->constrained('tramites')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bajas_por_definir');
    }
};
