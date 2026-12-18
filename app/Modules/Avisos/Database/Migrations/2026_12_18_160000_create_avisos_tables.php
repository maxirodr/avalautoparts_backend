<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Avisos (modelo de datos §4.3; §4 y §6.1 del documento): el aviso una sola vez, a quién y por qué canal,
 * el correo opcional de cada persona, a qué tramitador de cada compañía le llega cada aviso y los textos armados.
 * `compania_id` y `tramitador_id` van sin FK: `companias` y `tramitadores` son de Casos y todavía no existen.
 * La FK compuesta (tramitador_id, compania_id) → tramitadores(id, compania_id) se agrega cuando Casos las cree.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plantillas_aviso', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('tipo_aviso', 48);
            $table->string('nombre', 160);
            $table->string('canal', 8);
            $table->string('asunto', 160);
            $table->text('cuerpo');
            $table->boolean('activo')->default(true);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['tipo_aviso', 'canal']);
        });

        Schema::create('avisos', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('tipo', 48);
            $table->string('titulo', 160);
            $table->text('cuerpo');
            $table->string('sujeto_tipo', 40)->nullable();
            $table->char('sujeto_uuid', 36)->nullable();
            $table->char('evento_id', 36)->nullable();
            $table->string('idempotency_key', 120)->unique();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['sujeto_tipo', 'sujeto_uuid']);
        });

        Schema::create('avisos_destinatarios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('aviso_id')->constrained('avisos')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedBigInteger('compania_id')->nullable();
            $table->unsignedBigInteger('tramitador_id')->nullable();
            $table->string('email', 190)->nullable();
            $table->string('canal', 8);
            $table->string('estado', 10);
            $table->dateTime('enviado_at')->nullable();
            $table->dateTime('leido_at')->nullable();
            $table->string('error', 255)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->unique(['aviso_id', 'user_id', 'canal']);
            $table->unique(['aviso_id', 'tramitador_id', 'canal']);
            $table->index(['user_id', 'estado', 'aviso_id']);
            $table->index(['compania_id', 'created_at']);
        });

        Schema::create('avisos_preferencias', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('recibir_email')->default(false);
            $table->dateTime('updated_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('avisos_tramitadores', function (Blueprint $table): void {
            $table->unsignedBigInteger('compania_id');
            $table->unsignedBigInteger('tramitador_id');
            $table->string('tipo_aviso', 48);
            $table->dateTime('created_at')->useCurrent();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->primary(['compania_id', 'tramitador_id', 'tipo_aviso']);
        });

        DB::statement('ALTER TABLE avisos_destinatarios ADD CONSTRAINT chk_aviso_destinatario_uno CHECK ((user_id IS NOT NULL) + (tramitador_id IS NOT NULL) = 1)');
        DB::statement("ALTER TABLE avisos_destinatarios ADD CONSTRAINT chk_aviso_destinatario_canal CHECK (canal IN ('sistema','email'))");
        DB::statement("ALTER TABLE avisos_destinatarios ADD CONSTRAINT chk_aviso_destinatario_estado CHECK (estado IN ('pendiente','enviado','fallido','leido'))");
        DB::statement("ALTER TABLE plantillas_aviso ADD CONSTRAINT chk_plantilla_aviso_canal CHECK (canal IN ('sistema','email'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_tramitadores');
        Schema::dropIfExists('avisos_preferencias');
        Schema::dropIfExists('avisos_destinatarios');
        Schema::dropIfExists('avisos');
        Schema::dropIfExists('plantillas_aviso');
    }
};
