<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class CambiarContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'actual' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', 'max:255', Password::min(ContrasenaNueva::LARGO_MINIMO)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['actual.required' => 'Escribí tu contraseña actual.', ...ContrasenaNueva::mensajes('password')];
    }
}
