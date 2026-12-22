<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Queries;

use App\Modules\Tramites\Domain\Models\ReenvioTramite;
use App\Modules\Tramites\Domain\Models\Tramite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * La pantalla propia de los reiterativos (§6.3): primero los que esperan que alguien confirme, después lo que ya se
 * reenvió. Solo de trámites que siguen esperando al ente.
 */
final readonly class ReenviosQuery
{
    public function __construct(private BandejaDeTramitesQuery $bandeja) {}

    /** @return LengthAwarePaginator<int, ReenvioTramite> */
    public function listar(int $porPagina): LengthAwarePaginator
    {
        return ReenvioTramite::query()->with('tramite')
            ->whereHas('tramite', static fn (Builder $q): Builder => $q->sinFinalizar()->where('estado', 'enviado')->whereColumn('reenvios_tramite.detectado_at', '>=', 'tramites.estado_desde_at'))
            ->orderByRaw('enviado_at IS NOT NULL')->orderBy('detectado_at')->orderBy('id')->paginate($porPagina);
    }

    /**
     * @param  array<int, ReenvioTramite>  $reenvios
     * @return list<array<string, mixed>>
     */
    public function filas(array $reenvios): array
    {
        $tramites = $this->bandeja->filas(array_map(static fn (ReenvioTramite $r): Tramite => $r->tramite, $reenvios));

        return array_map(static fn (ReenvioTramite $r, array $tramite): array => [
            'uuid' => $r->uuid,
            'numero' => $r->numero,
            'motivo' => $r->motivo->value,
            'propuesto_at' => $r->detectado_at->toIso8601String(),
            'enviado_at' => $r->enviado_at?->toIso8601String(),
            'medio' => $r->medio?->value,
            'correo_registro' => $r->correo_registro,
            'envio_estado' => $r->envio_estado?->value,
            'envio_error' => $r->envio_error,
            'tramite' => $tramite,
        ], $reenvios, $tramites);
    }
}
