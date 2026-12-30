<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Application\Services\RpDelCaso;
use App\Modules\Casos\Contracts\NumeracionDelRp;
use App\Modules\Casos\Domain\Models\Caso;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Secuencias\Secuencias;
use LogicException;

final readonly class NumeracionDelRpPorSecuencia implements NumeracionDelRp
{
    public function __construct(private Secuencias $secuencias) {}

    public function mayorCargado(): ?int
    {
        $mayor = Caso::query()->max('rp');

        return $mayor === null ? null : (int) $mayor;
    }

    public function siguiente(): int
    {
        return $this->secuencias->proximo(RpDelCaso::SECUENCIA);
    }

    public function continuarDesde(int $numero): void
    {
        $tope = max($this->mayorCargado() ?? 0, $this->siguiente() - 1);

        if ($numero <= $tope) {
            throw self::yaUsado($numero, $tope);
        }

        try {
            $this->secuencias->continuarDesde(RpDelCaso::SECUENCIA, $numero);
        } catch (LogicException) {
            // Otra alta tomó un número entre la lectura y el bloqueo de la secuencia.
            throw self::yaUsado($numero, $this->siguiente() - 1);
        }
    }

    private static function yaUsado(int $numero, int $tope): ReglaDeNegocioException
    {
        return new ReglaDeNegocioException('rp_ya_usado', "El RP {$numero} ya está usado: el próximo tiene que ser mayor a {$tope}.");
    }
}
