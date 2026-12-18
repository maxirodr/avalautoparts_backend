<?php

declare(strict_types=1);

namespace App\Shared\Borradores;

use App\Shared\Exceptions\ConflictoDeVersionException;
use Illuminate\Support\Facades\DB;

/**
 * Guarda el borrador con concurrencia optimista: quien guarda dice sobre qué versión trabajó;
 * si otra pestaña guardó antes, 409 con la versión vigente (ADR-006 §5).
 */
final class GuardarBorrador
{
    /**
     * @param  array<array-key, mixed>  $payload
     */
    public function execute(int $userId, string $tipo, string $clave, array $payload, int $versionBase): Borrador
    {
        return DB::transaction(function () use ($userId, $tipo, $clave, $payload, $versionBase): Borrador {
            $borrador = Borrador::query()
                ->where(['user_id' => $userId, 'tipo' => $tipo, 'clave' => $clave])
                ->lockForUpdate()
                ->first();

            $versionVigente = $borrador === null ? 0 : $borrador->version;

            if ($versionBase !== $versionVigente) {
                throw new ConflictoDeVersionException($versionVigente);
            }

            $borrador ??= new Borrador(['user_id' => $userId, 'tipo' => $tipo, 'clave' => $clave]);
            $borrador->payload = $payload;
            $borrador->version = $versionVigente + 1;
            $borrador->save();

            return $borrador;
        });
    }
}
