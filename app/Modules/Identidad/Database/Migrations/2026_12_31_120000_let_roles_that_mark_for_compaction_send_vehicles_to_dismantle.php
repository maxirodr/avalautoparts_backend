<?php

declare(strict_types=1);

use App\Modules\Identidad\Application\Actions\SyncCatalogoPermisosAction;
use App\Modules\Identidad\Events\PermisosCambiados;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * «Mandar a desarmar y compactar desde ahí: Supervisión y dirección + ajuste puntual, igual que en la compactación»
 * (§6.1, E2-CAS-01; dudas.md DH-08): `casos.mandar_desarmar` existía sin ningún rol de arranque. La matriz inicial ya lo
 * trae, pero solo corre en una base sin roles: en las que ya los tienen (staging), lo recibe acá el rol que marca los
 * vehículos para compactar. Se reconoce por su casillero, no por su nombre. Idempotente: quien ya lo tiene queda igual,
 * y en una base sin roles no hace nada.
 */
return new class extends Migration
{
    private const string MANDAR_A_DESARMAR = 'casos.mandar_desarmar';

    private const string MARCA_PARA_COMPACTAR = 'stock.compactar';

    public function up(): void
    {
        if (! DB::table('roles')->exists()) {
            return;
        }

        app(SyncCatalogoPermisosAction::class)->execute();

        $mandar = DB::table('permisos')->where('clave', self::MANDAR_A_DESARMAR)->where('obsoleto', false)->value('id');
        if ($mandar === null) {
            return;
        }

        $roles = DB::table('roles')
            ->where('solo_lectura', false)
            ->whereIn('id', DB::table('rol_permiso')
                ->join('permisos', 'permisos.id', '=', 'rol_permiso.permiso_id')
                ->where('permisos.clave', self::MARCA_PARA_COMPACTAR)
                ->select('rol_permiso.rol_id'))
            ->whereNotIn('id', DB::table('rol_permiso')->where('permiso_id', $mandar)->select('rol_id'))
            ->pluck('id');

        if ($roles->isEmpty()) {
            return;
        }

        DB::table('rol_permiso')->insertOrIgnore($roles->map(fn (int $rolId): array => [
            'rol_id' => $rolId, 'permiso_id' => $mandar, 'created_at' => now(),
        ])->all());

        event(new PermisosCambiados('mandar_a_desarmar_a_quien_marca_para_compactar'));
    }

    /** No se deshace: no se distingue a quién se lo dio esta migración de a quién se lo tildó el cliente. */
    public function down(): void {}
};
