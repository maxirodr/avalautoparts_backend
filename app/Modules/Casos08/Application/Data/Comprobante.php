<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Data;

/** El comprobante que acompaña a cada fecha (§6.11), ya leído. `$mime` es el detectado por contenido. */
final readonly class Comprobante
{
    public const array MIMES = ['application/pdf', 'image/jpeg', 'image/png'];

    public function __construct(
        public string $contenido,
        public string $mime,
        public ?string $nombreOriginal,
    ) {}
}
