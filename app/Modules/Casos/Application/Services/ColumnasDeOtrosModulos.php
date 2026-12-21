<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Contracts\LugaresDeLaBandeja;
use App\Modules\Casos\Contracts\TramitesDeLaBandeja;
use App\Modules\Casos\Domain\Models\Caso;

/** En qué está el trámite y dónde está el vehículo. Se cargan de una vez para toda la página, no caso por caso. */
final class ColumnasDeOtrosModulos
{
    /** @var array<int, array{tramite: array{valor: string, etiqueta: string, color: string|null}|null, donde: string|null}> */
    private array $porCaso = [];

    public function __construct(
        private readonly TramitesDeLaBandeja $tramites,
        private readonly LugaresDeLaBandeja $lugares,
    ) {}

    /** @param  iterable<Caso>  $casos  con `tramos` cargados */
    public function cargar(iterable $casos): void
    {
        $posiciones = [];
        foreach ($casos as $caso) {
            $posiciones[$caso->id] = PosicionDelCaso::de($caso);
        }

        $ids = array_keys($posiciones);
        $semaforos = $this->tramites->semaforos($ids);
        $etiquetas = $this->lugares->etiquetas($ids);
        $nombres = $this->lugares->nombres(array_values(array_unique(array_filter(array_column($posiciones, 'ubicacion')))));

        foreach ($posiciones as $id => $posicion) {
            $this->porCaso[$id] = [
                'tramite' => $semaforos[$id] ?? null,
                'donde' => ($posicion['en_viaje'] ?? false) ? 'Viajando' : ($etiquetas[$id] ?? $nombres[$posicion['ubicacion'] ?? ''] ?? null),
            ];
        }
    }

    /** @return array{tramite: array{valor: string, etiqueta: string, color: string|null}|null, donde: string|null} */
    public function de(Caso $caso): array
    {
        if (! isset($this->porCaso[$caso->id])) {
            $this->cargar([$caso]);
        }

        return $this->porCaso[$caso->id];
    }
}
