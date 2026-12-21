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
            'comprador' => ['required', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'comprador.required' => 'Escribí el nombre completo de quien lo compró.',
        ];
    }
}
