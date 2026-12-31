<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Dónde queda la parte del vehículo partido (§6.4): un sector del predio o un lugar del depósito, uno de los dos. */
final class UbicarEstructuraRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'sector' => ['required_without:estanteria', 'prohibits:estanteria', 'uuid'],
            'estanteria' => ['required_without:sector', 'uuid'],
            // Lo genera el celular: un reenvío sin señal no la ubica dos veces.
            'uuid' => ['nullable', 'uuid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sector.required_without' => 'Elegí dónde queda: un sector del predio o un lugar del depósito.',
            'estanteria.required_without' => 'Elegí dónde queda: un sector del predio o un lugar del depósito.',
            'sector.prohibits' => 'Elegí un solo lugar: el sector del predio o el lugar del depósito.',
        ];
    }
}
