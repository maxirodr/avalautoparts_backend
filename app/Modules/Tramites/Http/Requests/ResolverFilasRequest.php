<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use App\Modules\Tramites\Application\Data\FilaResuelta;
use Illuminate\Foundation\Http\FormRequest;

final class ResolverFilasRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'filas' => ['required', 'array', 'min:1', 'max:500'],
            'filas.*.fila' => ['required', 'integer', 'min:1', 'distinct'],
            'filas.*.pieza_uuid' => ['required', 'uuid'],
            'filas.*.recordar' => ['sometimes', 'boolean'],
        ];
    }

    /** @return list<FilaResuelta> */
    public function filas(): array
    {
        /** @var list<array{fila: int|string, pieza_uuid: string, recordar?: bool|int|string}> $filas */
        $filas = array_values((array) $this->validated('filas'));

        return array_map(static fn (array $f): FilaResuelta => new FilaResuelta(
            (int) $f['fila'],
            $f['pieza_uuid'],
            filter_var($f['recordar'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ), $filas);
    }
}
