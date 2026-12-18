<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Identidad (modelo de datos §4.2, ADR-004): áreas, permisos, roles, matriz, ajustes por persona,
 * administradores por área, sucursales de cada persona y registro de actividad.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('nombre', 60)->unique();
            $table->boolean('activo')->default(true);
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->uuid()->nullable()->unique()->after('id');
            $table->string('usuario', 60)->nullable()->unique()->after('name');
            $table->foreignId('area_id')->nullable()->after('password')->constrained('areas')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('activo')->default(true)->after('area_id');
            $table->dateTime('ultimo_acceso_at')->nullable()->after('activo');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('permisos', function (Blueprint $table): void {
            $table->id();
            $table->string('clave', 80)->unique();
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete()->restrictOnUpdate();
            $table->string('tipo', 10);
            $table->boolean('protegido')->default(false);
            $table->boolean('obsoleto')->default(false);
            $table->string('descripcion', 255);
            $table->datetimes();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('nombre', 60)->unique();
            $table->foreignId('area_id')->nullable()->constrained('areas')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('fijo')->default(false);
            $table->boolean('solo_lectura')->default(false);
            $table->boolean('externo')->default(false);
            $table->boolean('activo')->default(true);
            $table->json('franja_acceso')->nullable();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('rol_permiso', function (Blueprint $table): void {
            $table->foreignId('rol_id')->constrained('roles')->cascadeOnDelete()->restrictOnUpdate();
            $table->foreignId('permiso_id')->constrained('permisos')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('created_at')->useCurrent();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->primary(['rol_id', 'permiso_id']);
        });

        Schema::create('rol_user', function (Blueprint $table): void {
            $table->foreignId('rol_id')->constrained('roles')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('created_at')->useCurrent();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->primary(['rol_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('user_permiso_ajuste', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('permiso_id')->constrained('permisos')->restrictOnDelete()->restrictOnUpdate();
            $table->string('efecto', 8);
            $table->string('motivo', 255);
            $table->foreignId('otorgado_por')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('created_at');
            $table->primary(['user_id', 'permiso_id']);
        });
        DB::statement("ALTER TABLE user_permiso_ajuste ADD CONSTRAINT chk_ajuste_efecto CHECK (efecto IN ('concede','quita'))");

        Schema::create('user_area_admin', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('created_at')->useCurrent();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->primary(['user_id', 'area_id']);
        });

        Schema::create('user_ubicacion', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('ubicacion_id')->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('principal')->default(false);
            $table->dateTime('created_at')->useCurrent();
            $table->primary(['user_id', 'ubicacion_id']);
        });

        Schema::create('registro_actividad', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('accion', 80);
            $table->string('resultado', 10);
            $table->string('entidad', 40)->nullable();
            $table->char('entidad_uuid', 36)->nullable();
            $table->json('detalle')->nullable();
            $table->binary('ip', 16)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones')->restrictOnDelete()->restrictOnUpdate();
            $table->dateTime('created_at', 3);
            $table->index(['user_id', 'created_at']);
            $table->index(['entidad', 'entidad_uuid']);
            $table->index(['accion', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registro_actividad');
        Schema::dropIfExists('user_ubicacion');
        Schema::dropIfExists('user_area_admin');
        Schema::dropIfExists('user_permiso_ajuste');
        Schema::dropIfExists('rol_user');
        Schema::dropIfExists('rol_permiso');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permisos');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('area_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn(['uuid', 'usuario', 'activo', 'ultimo_acceso_at']);
        });

        Schema::dropIfExists('areas');
    }
};
