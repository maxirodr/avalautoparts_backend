<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Domain\Rules;

/**
 * Arma el texto de una plantilla reemplazando `{variable}` por su valor (`{rp}`, `{dominio}`…).
 * Una variable sin valor queda escrita tal cual, para que se note en el correo y se corrija la plantilla.
 */
final class TextoConVariables
{
    /** @param  array<string, string|int>  $variables */
    public static function armar(string $plantilla, array $variables): string
    {
        $reemplazos = [];
        foreach ($variables as $nombre => $valor) {
            $reemplazos['{'.$nombre.'}'] = (string) $valor;
        }

        return strtr($plantilla, $reemplazos);
    }
}
