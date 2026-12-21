<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Requests;

/** Un pago del seguro de flota. */
final class SeguroRequest extends ConComprobanteRequest
{
    public function rules(): array
    {
        return [
            'comprobante' => parent::rules()['comprobante'],
            'poliza' => ['required', 'string', 'max:40'],
            'importe' => ['required', 'integer', 'min:1', 'max:99999999999'],
            'vence_el' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'poliza.required' => 'Escribí el número de póliza.',
            'importe.required' => 'Cargá el importe.',
        ];
    }
}
