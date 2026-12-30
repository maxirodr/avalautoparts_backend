<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El límite de «cliente esperando» nació sin valor (a definir). Arranca con el valor declarado (dudas.md), solo donde
 * nadie lo cargó todavía: lo que el cliente ya editó no se toca.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('parametros')
            ->where('clave', 'ordenes.cliente_esperando.limite_por_vendedor')
            ->whereNull('valor')
            ->whereNull('updated_by')
            ->update(['valor' => '3']);
    }

    public function down(): void {}
};
