<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Data\TransporteData;
use Illuminate\Foundation\Http\FormRequest;

final class TransporteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'razon_social' => ['required', 'string', 'max:160'],
            'cuit' => ['nullable', 'string', 'max:20', new CuitValido],
            'propio' => ['required', 'boolean'],
            'emails' => ['sometimes', 'array', 'max:20'],
            'emails.*' => ['required', 'email', 'max:160', 'distinct:ignore_case'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'razon_social.required' => 'Escribí el nombre del transporte o la grúa.',
            'propio.required' => 'Indicá si es propio o de un tercero.',
            'emails.*.email' => 'Uno de los correos no es válido.',
        ];
    }

    public function datos(): TransporteData
    {
        return new TransporteData(
            razonSocial: trim((string) $this->validated('razon_social')),
            cuit: CuitValido::normalizado($this->validated('cuit')),
            propio: (bool) $this->validated('propio'),
            emails: array_values(array_map(static fn (mixed $e): string => mb_strtolower(trim((string) $e)), (array) $this->validated('emails', []))),
            telefono: $this->validated('telefono'),
            direccion: $this->validated('direccion'),
            activo: (bool) $this->validated('activo', true),
        );
    }
}
