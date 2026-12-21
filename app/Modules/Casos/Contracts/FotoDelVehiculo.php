<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Una foto del vehículo en 3×2, lista para mostrar. Verla pide sesión y permiso (ADR-007 §2). */
final readonly class FotoDelVehiculo
{
    public function __construct(
        public string $uuid,
        public string $archivoUuid,
    ) {}

    /** @return array{uuid: string, url: string, url_miniatura: string} */
    public function paraMostrar(): array
    {
        return [
            'uuid' => $this->uuid,
            'url' => route('archivos.show', $this->archivoUuid, absolute: false),
            'url_miniatura' => route('archivos.thumb', $this->archivoUuid, absolute: false),
        ];
    }
}
