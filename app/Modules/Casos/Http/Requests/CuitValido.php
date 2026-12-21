<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Domain\ValueObjects\Cuit;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Con o sin guiones; el dígito verificador tiene que cerrar. */
final class CuitValido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || Cuit::normalizar($value) === null) {
            $fail('El CUIT no es válido: revisá los números.');
        }
    }

    public static function normalizado(mixed $valor): ?string
    {
        return is_string($valor) && $valor !== '' ? Cuit::normalizar($valor) : null;
    }
}
