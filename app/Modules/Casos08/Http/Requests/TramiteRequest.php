<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Requests;

use App\Modules\Casos08\Domain\Enums\TipoImpositivo;
use Illuminate\Validation\Rule;

/** La gestión hecha ante el ente impositivo. */
final class TramiteRequest extends ConComprobanteRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'tipo' => ['required', Rule::enum(TipoImpositivo::class)],
            'ente' => ['required', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'ente.required' => 'Escribí en qué ente se hizo.',
        ];
    }
}
