<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RechazarTramiteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'max:500']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['motivo.required' => 'Escribí el motivo del rechazo.'];
    }

    public function motivo(): string
    {
        return $this->string('motivo')->toString();
    }
}
