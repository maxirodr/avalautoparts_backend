<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Application\Actions;

use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Enums\EstadoDestinatario;
use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Leído / no leído es de cada persona: marcar el propio nunca toca el de otro. Repetirlo no cambia nada. */
final class MarcarAvisoLeidoAction
{
    public function uno(int $userId, string $avisoUuid): void
    {
        $destinatario = $this->bandeja($userId)
            ->whereHas('aviso', fn (Builder $q): Builder => $q->where('uuid', $avisoUuid))
            ->first();

        if ($destinatario === null) {
            throw (new ModelNotFoundException)->setModel(AvisoDestinatario::class);
        }

        if ($destinatario->estado === EstadoDestinatario::Pendiente) {
            $destinatario->forceFill(['estado' => EstadoDestinatario::Leido, 'leido_at' => now()])->save();
        }
    }

    public function todos(int $userId): int
    {
        return $this->bandeja($userId)
            ->where('estado', EstadoDestinatario::Pendiente)
            ->update(['estado' => EstadoDestinatario::Leido, 'leido_at' => now()]);
    }

    /** @return Builder<AvisoDestinatario> */
    private function bandeja(int $userId): Builder
    {
        return AvisoDestinatario::query()->where('user_id', $userId)->where('canal', Canal::Sistema);
    }
}
