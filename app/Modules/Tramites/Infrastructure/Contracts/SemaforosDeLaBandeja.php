<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\TramitesDeLaBandeja;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Etiquetas\EtiquetasEstado;

final readonly class SemaforosDeLaBandeja implements TramitesDeLaBandeja
{
    public function __construct(private EtiquetasEstado $etiquetas) {}

    public function semaforos(array $casoIds): array
    {
        return $casoIds === [] ? [] : Tramite::query()->whereIn('caso_id', $casoIds)->get(['id', 'caso_id', 'estado'])
            ->mapWithKeys(fn (Tramite $t): array => [$t->caso_id => $this->etiquetas->de($t->estado->semaforo())])
            ->all();
    }
}
