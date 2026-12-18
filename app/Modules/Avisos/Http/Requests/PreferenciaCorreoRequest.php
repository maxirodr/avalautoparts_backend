<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PreferenciaCorreoRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['recibir_email' => ['required', 'boolean']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['recibir_email.required' => 'Indicá si querés recibir los avisos también por correo.'];
    }
}
