<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

/** Un código de equivalencia tal como lo carga el cliente (§6.5): la pieza y los modelos a los que les sirve, con sus años. */
final readonly class NuevoCodigoEquivalencia
{
    /** @param  list<array{modelo_id: int, anio_desde: int, anio_hasta: int, nota: string|null}>  $modelos */
    public function __construct(
        public string $codigo,
        public int $piezaCatalogoId,
        public ?string $descripcion,
        public array $modelos,
        public ?string $uuid = null,
    ) {}
}
