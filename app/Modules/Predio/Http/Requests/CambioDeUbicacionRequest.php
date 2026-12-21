<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CambioDeUbicacionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'sector_uuid' => ['required', 'uuid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['sector_uuid.required' => 'Elegí dónde queda el vehículo.'];
    }

    public function uuidDelCelular(): string
    {
        return $this->string('uuid')->lower()->toString();
    }

    public function sectorUuid(): string
    {
        return $this->string('sector_uuid')->lower()->toString();
    }
}
