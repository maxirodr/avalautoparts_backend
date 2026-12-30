<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ResolverVentaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pieza' => ['required_without:descartar', 'nullable', 'uuid'],
            'descartar' => ['sometimes', 'accepted', 'prohibits:pieza'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['pieza.required_without' => 'Elegí la pieza que se vendió, o descartá la venta.'];
    }
}
