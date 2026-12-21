<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Data\TramitadorData;
use Illuminate\Foundation\Http\FormRequest;

final class TramitadorRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribí el nombre del tramitador.',
            'email.required' => 'El tramitador necesita un correo: ahí le llegan los avisos.',
            'email.email' => 'El correo no es válido.',
        ];
    }

    public function datos(): TramitadorData
    {
        return new TramitadorData(
            nombre: trim((string) $this->validated('nombre')),
            email: mb_strtolower(trim((string) $this->validated('email'))),
            telefono: $this->validated('telefono'),
            activo: (bool) $this->validated('activo', true),
        );
    }
}
