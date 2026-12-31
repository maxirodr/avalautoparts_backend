<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

/** Un pedido de autorización que espera sobre algo (una orden, un caso): qué se pidió y el uuid para abrirlo. */
final readonly class AutorizacionPendiente
{
    public function __construct(
        public string $tipo,
        public string $accion,
        public string $uuid,
    ) {}

    /** @return array{tipo: string, accion: string, uuid: string} */
    public function aArray(): array
    {
        return ['tipo' => $this->tipo, 'accion' => $this->accion, 'uuid' => $this->uuid];
    }
}
