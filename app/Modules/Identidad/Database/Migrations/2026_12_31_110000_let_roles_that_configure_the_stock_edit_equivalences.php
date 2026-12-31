<?php

declare(strict_types=1);

use App\Modules\Identidad\Application\Actions\SyncCatalogoPermisosAction;
use App\Modules\Identidad\Events\PermisosCambiados;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * «La tabla la arman ustedes con su experiencia» (§6.5; dudas.md DH-41): `stock.equivalencias` es un casillero nuevo.
 * La matriz inicial ya lo trae, pero solo corre en una base sin roles: en las que ya los tienen (staging), lo recibe acá
 * el rol que configura los depósitos (Supervisión y dirección de arranque). Se reconoce por su casillero, no por su
 * nombre. Como el casillero es nuevo, primero se lleva el catálogo a la base (lo mismo que corre en cada deploy).
 * Idempotente: quien ya lo tiene queda igual, y en una base sin roles no hace nada.
 */
return new class extends Migration
{
    private const string EQUIVALENCIAS = 'stock.equivalencias';

    private const string CONFIGURA_EL_STOCK = 'stock.configurar_deposito';

    public function up(): void
    {
        if (! DB::table('roles')->exists()) {
            return;
        }

        app(SyncCatalogoPermisosAction::class)->execute();

        $equivalencias = DB::table('permisos')->where('clave', self::EQUIVALENCIAS)->where('obsoleto', false)->value('id');
        if ($equivalencias === null) {
            return;
        }

        $roles = DB::table('roles')
            ->where('solo_lectura', false)
            ->whereIn('id', DB::table('rol_permiso')
                ->join('permisos', 'permisos.id', '=', 'rol_permiso.permiso_id')
                ->where('permisos.clave', self::CONFIGURA_EL_STOCK)
                ->select('rol_permiso.rol_id'))
            ->whereNotIn('id', DB::table('rol_permiso')->where('permiso_id', $equivalencias)->select('rol_id'))
            ->pluck('id');

        if ($roles->isEmpty()) {
            return;
        }

        DB::table('rol_permiso')->insertOrIgnore($roles->map(fn (int $rolId): array => [
            'rol_id' => $rolId, 'permiso_id' => $equivalencias, 'created_at' => now(),
        ])->all());

        event(new PermisosCambiados('stock_equivalencias_a_quien_configura_el_stock'));
    }

    /** No se deshace: no se distingue a quién se lo dio esta migración de a quién se lo tildó el cliente. */
    public function down(): void {}
};
