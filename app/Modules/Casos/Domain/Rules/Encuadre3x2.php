<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Rules;

/**
 * La foto del vehículo en relación 3×2 (§6.1): si no la tiene, se centra sobre fondo blanco completando el lado que
 * falte — a los costados si es más angosta (vertical), arriba y abajo si es más apaisada. No fuerza una medida:
 * solo limita el lado largo para bajar el peso (ADR-007 §4).
 */
final readonly class Encuadre3x2
{
    public const float TOLERANCIA = 0.01;

    public function __construct(
        public int $lienzoAncho,
        public int $lienzoAlto,
        public int $fotoAncho,
        public int $fotoAlto,
        public int $x,
        public int $y,
    ) {}

    public static function para(int $ancho, int $alto, int $ladoLargoMaximo): self
    {
        $escala = min(1.0, $ladoLargoMaximo / max($ancho, $alto));
        $fotoAncho = max(1, (int) round($ancho * $escala));
        $fotoAlto = max(1, (int) round($alto * $escala));
        $proporcion = $fotoAncho / $fotoAlto;

        if (abs($proporcion - 1.5) / 1.5 <= self::TOLERANCIA) {
            return new self($fotoAncho, $fotoAlto, $fotoAncho, $fotoAlto, 0, 0);
        }

        if ($proporcion < 1.5) {
            $lienzoAncho = (int) round($fotoAlto * 1.5);

            return new self($lienzoAncho, $fotoAlto, $fotoAncho, $fotoAlto, intdiv($lienzoAncho - $fotoAncho, 2), 0);
        }

        $lienzoAlto = (int) round($fotoAncho / 1.5);

        return new self($fotoAncho, $lienzoAlto, $fotoAncho, $fotoAlto, 0, intdiv($lienzoAlto - $fotoAlto, 2));
    }

    public function rellena(): bool
    {
        return $this->lienzoAncho !== $this->fotoAncho || $this->lienzoAlto !== $this->fotoAlto;
    }
}
