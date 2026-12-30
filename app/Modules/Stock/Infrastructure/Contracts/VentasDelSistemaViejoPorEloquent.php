<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Application\Actions\VentaDelSistemaAnteriorAction;
use App\Modules\Stock\Contracts\PiezaDisponible;
use App\Modules\Stock\Contracts\VentasDelSistemaViejo;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;

/**
 * Las candidatas son las piezas que siguen en el stock (ni descartadas, ni entregadas, compactadas o dadas de baja) y
 * no están vendidas. La sugerida cuenta: si el sistema anterior la vendió, no está, y el mostrador no la tiene que
 * ofrecer. Primero las disponibles, las confirmadas y las que están en estantería, que es de donde sale lo que se vende.
 */
final readonly class VentasDelSistemaViejoPorEloquent implements VentasDelSistemaViejo
{
    public function __construct(private VentaDelSistemaAnteriorAction $ventas) {}

    public function candidatas(int $rp, int $piezaCatalogoId): array
    {
        $enStock = array_values(array_map(
            static fn (SituacionPieza $s): string => $s->value,
            array_filter(SituacionPieza::cases(), static fn (SituacionPieza $s): bool => $s->visibleEnMostrador()),
        ));

        return array_values(Pieza::query()->with('estanteria')
            ->where('rp', $rp)
            ->where('pieza_catalogo_id', $piezaCatalogoId)
            ->where('confirmacion', '!=', ConfirmacionPieza::Descartada)
            ->where('estado_comercial', '!=', EstadoComercialPieza::Vendida)
            ->whereIn('situacion', $enStock)
            ->orderByRaw('estado_comercial <> ?', [EstadoComercialPieza::Disponible->value])
            ->orderByRaw('confirmacion <> ?', [ConfirmacionPieza::Confirmada->value])
            ->orderByRaw('situacion <> ?', [SituacionPieza::EnEstanteria->value])
            ->orderBy('id')
            ->get()
            ->map(self::aDato(...))
            ->all());
    }

    public function pieza(int $piezaId): ?PiezaDisponible
    {
        $pieza = Pieza::query()->with('estanteria')->find($piezaId);

        return $pieza === null ? null : self::aDato($pieza);
    }

    public function descontar(int $piezaId, ?int $actorId): void
    {
        $this->ventas->descontar($piezaId, $actorId);
    }

    public function devolver(int $piezaId, ?int $actorId): void
    {
        $this->ventas->devolver($piezaId, $actorId);
    }

    private static function aDato(Pieza $pieza): PiezaDisponible
    {
        return new PiezaDisponible(
            id: $pieza->id,
            uuid: $pieza->uuid,
            rp: $pieza->rp,
            piezaCatalogoId: $pieza->pieza_catalogo_id,
            estadoComercial: $pieza->estado_comercial->value,
            estanteria: $pieza->estanteria?->nombre,
        );
    }
}
