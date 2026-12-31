<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El vehículo partido (§6.4, D-281, D-288): cada parte tiene su propia ubicación. `parte` dice cuál es (chasis o
 * cabina) sin que Predio lea las tablas de Stock; va siempre junto con `estructura_id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ubicaciones_vehiculo', function (Blueprint $table): void {
            $table->string('parte', 8)->nullable()->after('estructura_id');
        });

        DB::statement('ALTER TABLE ubicaciones_vehiculo ADD CONSTRAINT chk_uv_parte CHECK ((parte IS NULL) = (estructura_id IS NULL))');
        DB::statement("ALTER TABLE ubicaciones_vehiculo ADD CONSTRAINT chk_uv_parte_valor CHECK (parte IS NULL OR parte IN ('chasis','cabina'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE ubicaciones_vehiculo DROP CHECK chk_uv_parte_valor');
        DB::statement('ALTER TABLE ubicaciones_vehiculo DROP CHECK chk_uv_parte');
        Schema::table('ubicaciones_vehiculo', fn (Blueprint $table) => $table->dropColumn('parte'));
    }
};
