<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Contracts;

/**
 * Lo que una orden necesita saber de la pieza del stock (§6.4, §6.5). `situacion`, `confirmacion` y
 * `estadoComercial` son los valores estables de Stock (`puesta`, `sugerida`, `disponible`). `habilitada` es false
 * mientras el trámite de una pieza con documentación no está finalizado (§6.3); sin documentación, true.
 */
final readonly class PiezaParaDesarmar
{
    public function __construct(
        public int $id,
        public string $uuid,
        public ?int $casoId,
        public ?int $rp,
        public int $piezaCatalogoId,
        public string $situacion,
        public string $confirmacion,
        public string $estadoComercial,
        public bool $conDocumentacion,
        public bool $habilitada,
    ) {}

    public function estaPuesta(): bool
    {
        return $this->situacion === 'puesta';
    }

    public function estaDescartada(): bool
    {
        return $this->confirmacion === 'descartada';
    }

    public function estaAConfirmar(): bool
    {
        return $this->confirmacion === 'sugerida';
    }
}
