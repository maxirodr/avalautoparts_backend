<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A quién le escribe cada texto: los del ente (§6.3) no se le ofrecen a un tramitador. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plantillas_aviso', function (Blueprint $table): void {
            $table->string('destinatario', 12)->default('tramitador')->after('canal');
        });
        DB::statement("ALTER TABLE plantillas_aviso ADD CONSTRAINT chk_plantilla_aviso_destinatario CHECK (destinatario IN ('tramitador','ente'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE plantillas_aviso DROP CONSTRAINT chk_plantilla_aviso_destinatario');
        Schema::table('plantillas_aviso', fn (Blueprint $table) => $table->dropColumn('destinatario'));
    }
};
