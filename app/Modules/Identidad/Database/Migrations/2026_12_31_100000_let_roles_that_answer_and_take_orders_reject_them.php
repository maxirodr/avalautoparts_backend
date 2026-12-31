<?php

declare(strict_types=1);

use App\Modules\Identidad\Events\PermisosCambiados;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * «Buscador: … toma o rechaza lo que le toca» (§5.1; dudas.md DH-37). La matriz inicial ya lo trae, pero solo corre en
 * una base sin roles: en las que ya los tienen (staging), el rol que responde consultas y toma órdenes recibe acá el
 * casillero de rechazarlas. Se reconoce por sus casilleros, no por su nombre: el cliente pudo renombrarlo o dividirlo.
 * Idempotente: quien ya lo tiene queda igual, y en una base sin roles o sin el catálogo cargado no hace nada.
 */
return new class extends Migration
{
    private const string RECHAZAR = 'ordenes.rechazar';

    /** Los dos casilleros que tiene quien hace el trabajo del buscador en «Mi trabajo de hoy». */
    private const array TRABAJO_DEL_BUSCADOR = ['ordenes.responder_consulta', 'ordenes.trabajar'];

    public function up(): void
    {
        $rechazar = DB::table('permisos')->where('clave', self::RECHAZAR)->where('obsoleto', false)->value('id');
        if ($rechazar === null) {
            return;
        }

        $roles = DB::table('roles')
            ->where('solo_lectura', false)
            ->whereIn('id', DB::table('rol_permiso')
                ->join('permisos', 'permisos.id', '=', 'rol_permiso.permiso_id')
                ->whereIn('permisos.clave', self::TRABAJO_DEL_BUSCADOR)
                ->groupBy('rol_permiso.rol_id')
                ->havingRaw('COUNT(DISTINCT permisos.clave) = ?', [count(self::TRABAJO_DEL_BUSCADOR)])
                ->select('rol_permiso.rol_id'))
            ->whereNotIn('id', DB::table('rol_permiso')->where('permiso_id', $rechazar)->select('rol_id'))
            ->pluck('id');

        if ($roles->isEmpty()) {
            return;
        }

        DB::table('rol_permiso')->insertOrIgnore($roles->map(fn (int $rolId): array => [
            'rol_id' => $rolId, 'permiso_id' => $rechazar, 'created_at' => now(),
        ])->all());

        event(new PermisosCambiados('ordenes_rechazar_al_buscador'));
    }

    /** No se deshace: no se distingue a quién se lo dio esta migración de a quién se lo tildó el cliente. */
    public function down(): void {}
};
