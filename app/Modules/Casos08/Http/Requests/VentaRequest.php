<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Requests;

/** A quién se le vendió y cuándo, con su comprobante. */
final class VentaRequest extends ConComprobanteRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'cliente' => ['required', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'cliente.required' => 'Escribí el nombre completo de quien lo compró.',
        ];
    }
}
