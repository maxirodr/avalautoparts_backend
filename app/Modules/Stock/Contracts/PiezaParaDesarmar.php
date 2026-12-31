<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * Lo que una orden necesita saber de la pieza del stock (§6.4, §6.5). `situacion`, `confirmacion` y
 * `estadoComercial` son los valores estables de Stock (`puesta`, `sugerida`, `disponible`). `habilitada` es false
 * mientras el trámite de una pieza con documentación no está finalizado (§6.3); sin documentación, true.
 * `ajustePendiente`: el rechazo de una orden la dejó en el control de faltantes y el ajuste espera a un superior (§6.4).
 * `estructuraId`: la parte del vehículo partido (chasis o cabina) donde sigue puesta; null si el vehículo está entero o
 * la pieza ya se sacó. La orden va adonde está esa parte, no adonde está la otra (§6.4, D-281).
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
        public bool $ajustePendiente = false,
        public ?int $estructuraId = null,
        public bool $paraCompactar = false,
    ) {}

    /** El vehículo (o la parte donde sigue puesta) ya está marcado listo para compactar: salió de lo que se desarma (§6.4). */
    public function vaACompactarse(): bool
    {
        return $this->paraCompactar;
    }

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

    /** Mientras el superior no resuelva el ajuste, no se sabe si la pieza está: no se vuelve a pedir. */
    public function esperaAjusteDeStock(): bool
    {
        return $this->ajustePendiente;
    }
}
