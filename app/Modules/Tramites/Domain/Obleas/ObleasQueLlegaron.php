<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Obleas;

use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Obleas\FormatoObleaDesconocido;
use App\Shared\Obleas\NumeroOblea;

/**
 * Los números de las obleas que llegaron (§6.3), escritos uno por uno o como un rango correlativo. Todos tienen que
 * ser del tipo que se compró: las históricas son numéricas y las nuevas llevan dos letras.
 */
final class ObleasQueLlegaron
{
    public const int MAXIMO = 5000;

    /**
     * @param  list<string>  $leidos
     * @return list<NumeroOblea>
     */
    public static function deLaLista(array $leidos, TipoOblea $tipo): array
    {
        $numeros = [];
        foreach ($leidos as $leido) {
            $numero = self::numero($leido, $tipo);
            if (isset($numeros[$numero->identidad()])) {
                throw new ReglaDeNegocioException('oblea_repetida', "La oblea {$numero->valor()} está dos veces en la lista.");
            }
            $numeros[$numero->identidad()] = $numero;
        }

        return array_values($numeros);
    }

    /** @return list<NumeroOblea> */
    public static function delRango(string $desde, string $hasta, TipoOblea $tipo): array
    {
        [$primera, $ultima] = [self::numero($desde, $tipo)->valor(), self::numero($hasta, $tipo)->valor()];
        [$prefijo, $a] = self::partes($primera);
        [$otroPrefijo, $b] = self::partes($ultima);

        if ($prefijo !== $otroPrefijo || strlen($a) !== strlen($b) || (int) $a > (int) $b) {
            throw new ReglaDeNegocioException('rango_invalido', 'La primera y la última tienen que ser de la misma serie, de menor a mayor.');
        }

        if ((int) $b - (int) $a >= self::MAXIMO) {
            throw new ReglaDeNegocioException('rango_invalido', 'El rango es demasiado grande: revisá la primera y la última.');
        }

        return array_map(
            static fn (int $n): NumeroOblea => NumeroOblea::parse($prefijo.str_pad((string) $n, strlen($a), '0', STR_PAD_LEFT)),
            range((int) $a, (int) $b),
        );
    }

    private static function numero(string $leido, TipoOblea $tipo): NumeroOblea
    {
        try {
            $numero = NumeroOblea::parse($leido);
        } catch (FormatoObleaDesconocido) {
            throw new ReglaDeNegocioException('oblea_formato_desconocido', "«{$leido}» no es un número de oblea.");
        }

        if ($numero->formato()->clave() !== ($tipo === TipoOblea::Historica ? 'historica' : 'nueva')) {
            throw new ReglaDeNegocioException('oblea_de_otro_tipo', "La oblea {$numero->valor()} no es del tipo que se compró.");
        }

        return $numero;
    }

    /** @return array{string, string} las letras y las cifras */
    private static function partes(string $numero): array
    {
        $cifras = strspn(strrev($numero), '0123456789');

        return [substr($numero, 0, -$cifras), substr($numero, -$cifras)];
    }
}
