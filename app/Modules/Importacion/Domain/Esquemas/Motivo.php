<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

/**
 * Por qué se rechaza una fila: un código estable (para contar y agrupar) y un detalle legible.
 * 🔴 El detalle nunca repite el valor de la celda: el informe agregado no lleva datos personales.
 */
final readonly class Motivo
{
    public function __construct(
        public string $codigo,
        public string $detalle,
    ) {}

    public static function faltaDato(string $columna): self
    {
        return new self("falta_{$columna}", "Falta el dato \"{$columna}\".");
    }

    public static function demasiadoLargo(string $columna, int $maximo): self
    {
        return new self("largo_{$columna}", "\"{$columna}\" supera los {$maximo} caracteres.");
    }

    public static function invalido(string $columna, string $explicacion): self
    {
        return new self("invalido_{$columna}", "\"{$columna}\" no es válido: {$explicacion}.");
    }

    /** @param  list<int>  $otrasFilas */
    public static function duplicada(string $columna, array $otrasFilas): self
    {
        return new self(
            "duplicada_{$columna}",
            "Mismo \"{$columna}\" que la(s) fila(s) ".implode(', ', $otrasFilas).': no se carga ninguna, decide el cliente.',
        );
    }

    /** @return array{codigo: string, detalle: string} */
    public function toArray(): array
    {
        return ['codigo' => $this->codigo, 'detalle' => $this->detalle];
    }

    /** @param  array{codigo: string, detalle: string}  $datos */
    public static function fromArray(array $datos): self
    {
        return new self($datos['codigo'], $datos['detalle']);
    }
}
