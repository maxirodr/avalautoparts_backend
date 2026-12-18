<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Application\Queries;

use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Enums\EstadoDestinatario;
use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use Illuminate\Database\Eloquent\Builder;

/** La bandeja de una persona: sus avisos dentro del sistema, el más nuevo primero. */
final class BandejaQuery
{
    /** @return Builder<AvisoDestinatario> */
    public function de(int $userId, bool $soloNoLeidos = false): Builder
    {
        return AvisoDestinatario::query()
            ->with('aviso')
            ->where('user_id', $userId)
            ->where('canal', Canal::Sistema)
            ->when($soloNoLeidos, fn (Builder $q): Builder => $q->where('estado', EstadoDestinatario::Pendiente))
            ->orderByDesc('aviso_id');
    }

    public function noLeidos(int $userId): int
    {
        return AvisoDestinatario::query()
            ->where('user_id', $userId)
            ->where('canal', Canal::Sistema)
            ->where('estado', EstadoDestinatario::Pendiente)
            ->count();
    }

    /** Cambia cuando llega un aviso nuevo o se lee alguno: alcanza para el ETag del sondeo (ADR-006 §6). */
    public function huella(int $userId): string
    {
        $fila = AvisoDestinatario::query()
            ->where('user_id', $userId)
            ->where('canal', Canal::Sistema)
            ->toBase()
            ->selectRaw('COUNT(*) AS total, MAX(aviso_id) AS ultimo, MAX(leido_at) AS ultima_lectura')
            ->selectRaw('SUM(estado = ?) AS no_leidos', [EstadoDestinatario::Pendiente->value])
            ->first();

        return sha1(json_encode($fila, JSON_THROW_ON_ERROR));
    }
}
