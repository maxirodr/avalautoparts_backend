<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CrearConsultaRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'caso_uuid' => ['required', 'uuid'],
            'pieza_catalogo_uuid' => ['required', 'uuid'],
            'pieza_uuid' => ['nullable', 'uuid'],
            'texto' => ['required', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'caso_uuid.required' => 'Elegí el vehículo.',
            'pieza_catalogo_uuid.required' => 'Elegí la pieza.',
            'texto.required' => 'Escribí la consulta.',
            'texto.max' => 'La consulta puede tener hasta 1000 caracteres.',
        ];
    }
}
