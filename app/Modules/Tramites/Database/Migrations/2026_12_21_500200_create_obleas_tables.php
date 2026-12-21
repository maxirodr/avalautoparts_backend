<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Las obleas, una fila por número (§6.3; modelo de datos §7.2 y §9). La identidad es el número sin los ceros de
 * adelante. Una oblea es de una sola pieza para siempre: lo sostienen los UNIQUE, los CHECK y los triggers,
 * no el código de la aplicación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras_obleas', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('tipo', 12);
            $table->unsignedInteger('cantidad_comprada');
            $table->date('comprada_el');
            $table->unsignedInteger('cantidad_llegada')->nullable();
            $table->date('llegada_el')->nullable();
            $table->foreignId('archivo_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('observacion', 500)->nullable();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('obleas', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('numero', 16)->index('idx_obleas_numero');
            $table->string('numero_sin_ceros', 16)->storedAs("TRIM(LEADING '0' FROM numero)")->unique('uk_obleas_identidad');
            $table->string('numero_leido', 40);
            $table->string('codigo_escaneado', 512)->nullable();
            $table->string('formato', 20);
            $table->string('tipo', 12);
            $table->string('origen', 20);
            $table->string('estado', 12);
            $table->foreignId('compra_obleas_id')->nullable()->constrained('compras_obleas')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('tramite_id')->nullable()->constrained('tramites')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('pieza_id')->nullable()->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedBigInteger('reemplazada_por_id')->nullable();
            $table->unsignedBigInteger('pieza_vigente_id')->nullable()->storedAs('IF(reemplazada_por_id IS NULL, pieza_id, NULL)')->unique('uk_obleas_pieza_vigente');
            $table->dateTime('asignada_at')->nullable();
            $table->foreignId('asignada_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('pegada_at')->nullable();
            $table->foreignId('pegada_por')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('perdida_at')->nullable();
            $table->string('baja_motivo', 255)->nullable();
            $table->foreignId('denuncia_archivo_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['id', 'pieza_id']);
            $table->index(['estado', 'tipo']);
        });

        Schema::table('obleas', function (Blueprint $table): void {
            $table->foreign(['reemplazada_por_id', 'pieza_id'], 'fk_obleas_reemplazo_misma_pieza')
                ->references(['id', 'pieza_id'])->on('obleas')->restrictOnDelete()->restrictOnUpdate();
        });

        DB::statement("ALTER TABLE obleas ADD CONSTRAINT chk_obleas_asignada CHECK ((estado IN ('asignada','reemplazada')) = (pieza_id IS NOT NULL))");
        DB::statement("ALTER TABLE obleas ADD CONSTRAINT chk_obleas_reemplazada CHECK ((estado = 'reemplazada') = (reemplazada_por_id IS NOT NULL))");
        DB::statement('ALTER TABLE obleas ADD CONSTRAINT chk_obleas_pegada CHECK (pegada_at IS NULL OR pieza_id IS NOT NULL)');

        Schema::create('obleas_historial', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('oblea_id')->constrained('obleas')->restrictOnDelete()->restrictOnUpdate();
            $table->string('estado_desde', 12)->nullable();
            $table->string('estado_hacia', 12);
            $table->foreignId('pieza_id')->nullable()->constrained('piezas')->restrictOnDelete()->restrictOnUpdate();
            $table->string('motivo', 255)->nullable();
            $table->foreignId('archivo_id')->nullable()->constrained('archivos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('codigo_escaneado', 512)->nullable();
            $table->dateTime('created_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['oblea_id', 'created_at']);
        });

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_obleas_bu BEFORE UPDATE ON obleas FOR EACH ROW BEGIN
                IF NEW.numero <> OLD.numero THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El numero de una oblea no se cambia nunca.';
                END IF;
                IF OLD.pieza_id IS NOT NULL AND NOT (NEW.pieza_id <=> OLD.pieza_id) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una oblea nunca pasa a otra pieza.';
                END IF;
                IF OLD.reemplazada_por_id IS NOT NULL AND NOT (NEW.reemplazada_por_id <=> OLD.reemplazada_por_id) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El reemplazo de una oblea no se cambia nunca.';
                END IF;
            END
            SQL);
        DB::unprepared("CREATE TRIGGER trg_obleas_bd BEFORE DELETE ON obleas FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una oblea no se borra: se da de baja.'");
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_obleas_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_obleas_bd');
        foreach (['obleas_historial', 'obleas', 'compras_obleas'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
