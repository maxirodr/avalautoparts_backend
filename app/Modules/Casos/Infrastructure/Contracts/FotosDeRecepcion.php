<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Application\Actions\AddFotoCasoAction;
use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Contracts\FotosDelCaso;
use App\Modules\Casos\Domain\Enums\OrigenFoto;
use App\Modules\Casos\Domain\Models\Caso;

final readonly class FotosDeRecepcion implements FotosDelCaso
{
    public function __construct(private AddFotoCasoAction $agregar) {}

    public function agregarDeRecepcion(int $casoId, string $contenido, string $mime, ?string $nombreOriginal, ?int $recepcionId, ?int $subidoPor): string
    {
        return $this->agregar->execute(
            Caso::query()->findOrFail($casoId)->uuid,
            new ArchivoSubido($contenido, $mime, $nombreOriginal),
            OrigenFoto::Recepcion,
            $subidoPor,
            recepcionId: $recepcionId,
        )->uuid;
    }
}
