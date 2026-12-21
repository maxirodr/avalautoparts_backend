<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PedidoUrgenteRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['rp' => ['required', 'integer', 'min:1'], 'motivo' => ['nullable', 'string', 'max:255']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['rp.required' => 'Decinos de qué vehículo es, por su RP.'];
    }

    public function motivo(): ?string
    {
        $motivo = trim($this->string('motivo')->toString());

        return $motivo === '' ? null : $motivo;
    }
}
