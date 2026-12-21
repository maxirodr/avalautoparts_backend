<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Data\CompaniaData;
use App\Modules\Casos\Domain\Enums\Costo04c;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CompaniaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'razon_social' => ['required', 'string', 'max:160'],
            'cuit' => ['nullable', 'string', 'max:20', new CuitValido],
            'emails' => ['sometimes', 'array', 'max:20'],
            'emails.*' => ['required', 'email', 'max:160', 'distinct:ignore_case'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'costo_04c' => ['nullable', Rule::enum(Costo04c::class)],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'razon_social.required' => 'Escribí la razón social de la compañía.',
            'emails.*.email' => 'Uno de los correos no es válido.',
        ];
    }

    public function datos(): CompaniaData
    {
        return new CompaniaData(
            razonSocial: trim((string) $this->validated('razon_social')),
            cuit: CuitValido::normalizado($this->validated('cuit')),
            emails: array_values(array_map(static fn (mixed $e): string => mb_strtolower(trim((string) $e)), (array) $this->validated('emails', []))),
            telefono: $this->validated('telefono'),
            direccion: $this->validated('direccion'),
            costo04c: Costo04c::tryFrom((string) $this->validated('costo_04c')),
            activo: (bool) $this->validated('activo', true),
        );
    }
}
