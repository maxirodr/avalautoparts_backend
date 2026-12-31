<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Modules\Stock\Application\Services\FilasDelDeposito;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Lo que mira el depósito en el celular (§6.4, C.4 *Depósito*): las piezas sueltas que bajaron del predio, el lote de
 * un vehículo y lo recibido que todavía espera su estantería. Cada una con su oblea, si el trámite ya deja pegarla.
 */
final readonly class DepositoQuery
{
    public function __construct(private FilasDelDeposito $filas) {}

    /**
     * Las sueltas de distintos vehículos: desarmadas con su orden y todavía sin recibir.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function sueltas(int $porPagina): LengthAwarePaginator
    {
        $pagina = $this->enStock()->where('situacion', SituacionPieza::Desarmada)->whereNull('recibida_at')
            ->orderBy('updated_at')->orderBy('id')->paginate($porPagina);

        return $pagina->setCollection(collect($this->filas->de($pagina->getCollection())));
    }

    /**
     * El lote de un vehículo: lo que sigue puesto o desarmado sin recibir, y lo recibido que espera estantería.
     *
     * @return list<array<string, mixed>>
     */
    public function lote(int $casoId): array
    {
        return $this->filas->de($this->enStock()->where('caso_id', $casoId)
            ->where(fn (Builder $q): Builder => $q
                ->whereIn('situacion', [SituacionPieza::Puesta, SituacionPieza::Desarmada])
                ->orWhere(fn (Builder $q): Builder => $q->where('situacion', SituacionPieza::EnEstanteria)->whereNotNull('recibida_at')))
            ->orderBy('pieza_catalogo_id')->orderBy('id')->get());
    }

    /**
     * Lo recibido en ese depósito que todavía no tiene estantería.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function porUbicar(int $depositoId, int $porPagina): LengthAwarePaginator
    {
        $pagina = $this->enStock()->where(['situacion' => SituacionPieza::Desarmada, 'ubicacion_id' => $depositoId])
            ->whereNotNull('recibida_at')->orderBy('recibida_at')->orderBy('id')->paginate($porPagina);

        return $pagina->setCollection(collect($this->filas->de($pagina->getCollection())));
    }

    /** @return Builder<Pieza> */
    private function enStock(): Builder
    {
        return Pieza::query()->with('estanteria')
            ->where('confirmacion', '!=', ConfirmacionPieza::Descartada)
            ->where('estado_comercial', '!=', EstadoComercialPieza::Vendida);
    }
}
