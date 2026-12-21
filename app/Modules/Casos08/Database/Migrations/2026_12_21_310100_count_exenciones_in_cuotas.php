<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** La exención se controla contando cuotas (completa, media o parcial), no sumando pesos (§6.11). */
return new class extends Migration
{
    public function up(): void
    {
        $this->exigirSinDatos();

        Schema::table('exenciones_cuotas', function (Blueprint $table): void {
            $table->dropColumn('importe_exento');
            $table->string('tipo', 10);
            $table->unsignedSmallInteger('centesimas')->comment('centésimas de cuota: 100 completa, 50 media');
        });
        Schema::table('exenciones_patentes', function (Blueprint $table): void {
            $table->dropColumn(['suma_esperada', 'suma_otorgada']);
            $table->unsignedSmallInteger('avisa_hasta_centesimas')->nullable()->comment('avisa si suma esto o menos; NULL = el valor general');
            $table->unsignedSmallInteger('suma_centesimas')->default(0);
        });
    }

    public function down(): void
    {
        $this->exigirSinDatos();

        Schema::table('exenciones_patentes', function (Blueprint $table): void {
            $table->dropColumn(['avisa_hasta_centesimas', 'suma_centesimas']);
            $table->bigInteger('suma_esperada')->nullable()->comment('centavos ARS');
            $table->bigInteger('suma_otorgada')->default(0)->comment('centavos ARS');
        });
        Schema::table('exenciones_cuotas', function (Blueprint $table): void {
            $table->dropColumn(['tipo', 'centesimas']);
            $table->bigInteger('importe_exento')->comment('centavos ARS');
        });
    }

    /** Pesos y cuotas no se convierten entre sí: con datos cargados hay que decidir, no perderlos. */
    private function exigirSinDatos(): void
    {
        if (DB::table('exenciones_cuotas')->exists()) {
            throw new RuntimeException('Hay cuotas de exención cargadas: no se pueden convertir solas entre pesos y cuotas.');
        }
    }
};
