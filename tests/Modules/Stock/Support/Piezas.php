<?php

declare(strict_types=1);

namespace Tests\Modules\Stock\Support;

use App\Modules\Stock\Application\Actions\RegisterPiezaAction;
use App\Modules\Stock\Application\Data\NuevaPieza;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;

/** Piezas ficticias para los tests, dadas de alta por el caso de uso real. */
final class Piezas
{
    public static function catalogoId(): int
    {
        return PiezaCatalogo::factory()->create()->id;
    }

    public static function nueva(
        int $casoId = 1,
        int $rp = 99001,
        bool $conDocumentacion = true,
        ConfirmacionPieza $confirmacion = ConfirmacionPieza::Sugerida,
        ?int $catalogoId = null,
        ?int $estanteriaId = null,
    ): Pieza {
        casoConId($casoId, $rp);

        return app(RegisterPiezaAction::class)->execute(new NuevaPieza(
            casoId: $casoId,
            rp: $rp,
            piezaCatalogoId: $catalogoId ?? self::catalogoId(),
            conDocumentacion: $conDocumentacion,
            origen: OrigenPieza::Recepcion,
            confirmacion: $confirmacion,
            situacion: $estanteriaId === null ? SituacionPieza::Puesta : SituacionPieza::EnEstanteria,
            estanteriaId: $estanteriaId,
        ), null);
    }
}
