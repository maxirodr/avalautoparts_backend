<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Application\Queries;

use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use Illuminate\Database\Eloquent\Builder;

/** Qué se le avisó a cada tramitador de la compañía, a qué correo y cuándo (§6.1), el más nuevo primero. */
final class EnviosDeCompaniaQuery
{
    /** @return Builder<AvisoDestinatario> */
    public function de(int $companiaId, ?string $sujetoUuid = null): Builder
    {
        return AvisoDestinatario::query()
            ->with('aviso')
            ->where('compania_id', $companiaId)
            ->when($sujetoUuid !== null, fn (Builder $q): Builder => $q->whereHas('aviso', fn (Builder $a): Builder => $a->where('sujeto_uuid', $sujetoUuid)))
            ->orderByDesc('id');
    }
}
