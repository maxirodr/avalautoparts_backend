<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Pedir la anulación o marcar el caso complicado: siempre con su motivo. */
final class MotivoRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        // `complicado_motivo` entra en 255 y el de la anulación en 500: se usa el más corto para los dos.
        return ['motivo' => ['required', 'string', 'max:255']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['motivo.required' => 'Escribí el motivo.'];
    }

    public function motivo(): string
    {
        return trim((string) $this->validated('motivo'));
    }
}
