<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CorreoDelRegistroRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['correo' => ['present', 'nullable', 'email:rfc', 'max:190']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['correo.email' => 'Ese correo no es válido.'];
    }

    public function correo(): ?string
    {
        $correo = mb_strtolower(trim($this->string('correo')->toString()));

        return $correo === '' ? null : $correo;
    }
}
