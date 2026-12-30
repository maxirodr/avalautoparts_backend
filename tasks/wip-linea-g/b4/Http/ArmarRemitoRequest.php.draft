<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ArmarRemitoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'origen' => ['required', 'uuid'],
            'destino' => ['required', 'uuid', 'different:origen'],
            'piezas' => ['required', 'array', 'min:1', 'max:300'],
            'piezas.*' => ['required', 'uuid', 'distinct:ignore_case'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'origen.required' => 'Elegí de dónde sale.',
            'destino.required' => 'Elegí a dónde va.',
            'destino.different' => 'El remito va a otra ubicación: elegí un destino distinto del origen.',
            'piezas.required' => 'Marcá al menos una pieza.',
        ];
    }

    /** @return list<string> */
    public function piezas(): array
    {
        return array_values(array_map(static fn (mixed $uuid): string => mb_strtolower((string) $uuid), (array) $this->input('piezas')));
    }
}
