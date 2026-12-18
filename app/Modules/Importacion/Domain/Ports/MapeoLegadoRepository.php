<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Ports;

/** Id del sistema actual → id nuevo (`mapeo_legado`): lo que hace segura la re-ejecución. */
interface MapeoLegadoRepository
{
    public function idDestino(string $entidadOrigen, string $idOrigen): ?int;

    public function registrar(string $entidadOrigen, string $idOrigen, string $entidadDestino, int $idDestino, int $importacionId): void;
}
