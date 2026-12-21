<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Requests;

use App\Modules\Casos08\Domain\Enums\TipoTenencia;
use Illuminate\Validation\Rule;

/** Cuándo entra en estadía o en flota. */
final class TenenciaRequest extends ConComprobanteRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'tipo' => ['required', Rule::enum(TipoTenencia::class)],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'tipo.required' => 'Elegí si queda en estadía o en flota.',
        ];
    }
}
