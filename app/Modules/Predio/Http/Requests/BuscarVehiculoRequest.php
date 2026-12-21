<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class BuscarVehiculoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['buscar' => ['required', 'string', 'max:40']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['buscar.required' => 'Poné la patente, el número de chasis o el RP.'];
    }

    public function texto(): string
    {
        return $this->string('buscar')->trim()->toString();
    }
}
