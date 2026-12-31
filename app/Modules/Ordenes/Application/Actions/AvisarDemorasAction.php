<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Ordenes\Application\Services\Demoras;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Events\OrdenDemorada;
use Carbon\CarbonImmutable;

/**
 * §6.5: «cuando una pieza lleva demasiado tiempo esperando, el aviso le llega al vendedor que la pidió, para que pueda
 * reclamarla sin depender de la memoria». Un aviso por orden: la marca `demora_avisada_at` hace que correrlo de nuevo
 * no avise dos veces.
 */
final readonly class AvisarDemorasAction
{
    public function __construct(private Demoras $demoras) {}

    /** @return int cuántas órdenes se avisaron en esta pasada */
    public function execute(): int
    {
        $avisadas = 0;
        $this->demoras->soloDemoradas(OrdenDesarme::query())
            ->whereNull('demora_avisada_at')
            ->orderBy('id')
            ->each(function (OrdenDesarme $orden) use (&$avisadas): void {
                $marcadas = OrdenDesarme::query()->whereKey($orden->id)->whereNull('demora_avisada_at')
                    ->update(['demora_avisada_at' => CarbonImmutable::now()]);
                if ($marcadas === 1) {
                    event(new OrdenDemorada($orden->id, $orden->uuid, $orden->vendedor_id));
                    $avisadas++;
                }
            });

        return $avisadas;
    }
}
