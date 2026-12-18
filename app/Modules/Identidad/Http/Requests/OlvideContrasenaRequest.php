<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class OlvideContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['email' => ['required', 'string', 'email', 'max:190']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['email.required' => 'Escribí tu correo.', 'email.email' => 'Revisá el correo: no tiene la forma nombre@dominio.'];
    }
}
