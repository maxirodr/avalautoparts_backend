<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Catalogo;

/** Resultado de buscar una descripción del ente en el catálogo. Solo `Encontrada` trae `pieza`. */
final readonly class CorrespondenciaCatalogo
{
    /** @param list<PiezaDelIndice> $candidatas */
    private function __construct(
        public ResultadoCorrespondencia $resultado,
        public ?PiezaDelIndice $pieza,
        public array $candidatas,
    ) {}

    public static function encontrada(PiezaDelIndice $pieza): self
    {
        return new self(ResultadoCorrespondencia::Encontrada, $pieza, [$pieza]);
    }

    /** @param list<PiezaDelIndice> $candidatas */
    public static function ambigua(array $candidatas): self
    {
        return new self(ResultadoCorrespondencia::Ambigua, null, $candidatas);
    }

    public static function sinCorrespondencia(): self
    {
        return new self(ResultadoCorrespondencia::SinCorrespondencia, null, []);
    }

    public static function conCaracterIlegible(PiezaDelIndice $sugerida): self
    {
        return new self(ResultadoCorrespondencia::CaracterIlegible, null, [$sugerida]);
    }
}
