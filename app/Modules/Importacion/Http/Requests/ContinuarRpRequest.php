<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ContinuarRpRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['siguiente' => ['required', 'integer', 'min:1', 'max:999999999']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['siguiente.required' => 'Escribí desde qué número sigue el RP.', 'siguiente.integer' => 'El RP es un número entero.'];
    }
}
