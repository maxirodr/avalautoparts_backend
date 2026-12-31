<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RecibirRemitoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'lineas' => ['required', 'array', 'min:1', 'max:300'],
            'lineas.*.pieza' => ['required', 'uuid', 'distinct:ignore_case'],
            'lineas.*.llego' => ['required', 'boolean'],
            'lineas.*.motivo' => ['nullable', 'string', 'max:200', 'required_if:lineas.*.llego,false,0'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lineas.required' => 'Confirmá cada pieza del remito.',
            'lineas.*.motivo.required_if' => 'Contá qué pasó con la pieza que no llegó.',
        ];
    }

    /** @return array<string, string|null> pieza_uuid → null si llegó, o el motivo */
    public function lineas(): array
    {
        $lineas = [];
        foreach ((array) $this->input('lineas') as $linea) {
            $linea = (array) $linea;
            $lineas[mb_strtolower((string) $linea['pieza'])] = filter_var($linea['llego'], FILTER_VALIDATE_BOOLEAN) ? null : trim((string) ($linea['motivo'] ?? ''));
        }

        return $lineas;
    }
}
