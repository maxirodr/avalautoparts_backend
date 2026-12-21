<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Requests;

/** Una multa con su comprobante. */
final class MultaRequest extends ConComprobanteRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'importe' => ['required', 'integer', 'min:1', 'max:99999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'importe.required' => 'Cargá el importe de la multa.',
        ];
    }
}
