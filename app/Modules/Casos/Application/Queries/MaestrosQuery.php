<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Queries;

use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\Transporte;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Las listas de compañías y de transportes, para elegir y para administrar (§6.1). */
final class MaestrosQuery
{
    /** @return Builder<Compania> */
    public function companias(string $buscar, bool $soloActivas): Builder
    {
        return Compania::query()
            ->with(['tramitadores' => static fn (HasMany $q): HasMany => $q->orderBy('nombre')])
            ->when($soloActivas, static fn (Builder $q): Builder => $q->where('activo', true))
            ->when($buscar !== '', static fn (Builder $q): Builder => $q->where('razon_social', 'like', '%'.addcslashes($buscar, '%_\\').'%'))
            ->orderBy('razon_social')->orderBy('id');
    }

    public function compania(string $uuid): Compania
    {
        return Compania::query()->where('uuid', $uuid)
            ->with(['tramitadores' => static fn (HasMany $q): HasMany => $q->orderBy('nombre')])
            ->firstOrFail();
    }

    /** @return Builder<Transporte> */
    public function transportes(string $buscar, bool $soloActivos): Builder
    {
        return Transporte::query()
            ->when($soloActivos, static fn (Builder $q): Builder => $q->where('activo', true))
            ->when($buscar !== '', static fn (Builder $q): Builder => $q->where('razon_social', 'like', '%'.addcslashes($buscar, '%_\\').'%'))
            ->orderByDesc('propio')->orderBy('razon_social')->orderBy('id');
    }
}
