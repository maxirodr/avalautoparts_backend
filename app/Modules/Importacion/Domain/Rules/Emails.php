<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Rules;

/** Una celda de correo puede traer varios ("a@x.com; b@y.com"). */
final class Emails
{
    /** @return list<string> */
    public static function separar(string $valor): array
    {
        $partes = preg_split('/[;,\s]+/', mb_strtolower(Texto::limpio($valor)), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique($partes === false ? [] : $partes));
    }

    /** @param  list<string>  $emails */
    public static function todosValidos(array $emails): bool
    {
        foreach ($emails as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                return false;
            }
        }

        return true;
    }
}
