<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class EditarPlantillaRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'asunto' => ['required', 'string', 'max:160'],
            'cuerpo' => ['required', 'string', 'max:5000'],
            'activo' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'asunto.required' => 'Escribí el asunto del correo.',
            'cuerpo.required' => 'Escribí el texto del aviso.',
        ];
    }
}
