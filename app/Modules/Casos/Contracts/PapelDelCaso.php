<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Un papel digitalizado del caso (§6.1), para el módulo que lo guardó o lo necesita. */
final readonly class PapelDelCaso
{
    public function __construct(
        public int $documentoId,
        public string $tipo,
        public int $archivoId,
        public string $archivoUuid,
        public string $sha256,
        public ?string $nombre,
        public string $subidoAt,
    ) {}
}
