<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Requests;

use App\Modules\Predio\Application\Data\VehiculoSinCaso;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class PorIdentificarRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'sector_uuid' => ['required', 'uuid'],
            'dominio' => ['nullable', 'string', 'max:10'],
            'comentario' => ['nullable', 'string', 'max:2000'],
            'recibida_at' => ['nullable', 'date'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sector_uuid.required' => 'Elegí dónde queda el vehículo.',
            'dominio.max' => 'La patente es demasiado larga.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('dominio'))) {
            $this->merge(['dominio' => mb_strtoupper((string) preg_replace('/[\s\-.]+/', '', $this->input('dominio')))]);
        }
    }

    public function toData(): VehiculoSinCaso
    {
        return new VehiculoSinCaso(
            uuid: $this->string('uuid')->lower()->toString(),
            sectorUuid: $this->string('sector_uuid')->lower()->toString(),
            dominio: $this->filled('dominio') ? $this->string('dominio')->toString() : null,
            comentario: $this->filled('comentario') ? $this->string('comentario')->toString() : null,
            recibidaAt: $this->filled('recibida_at')
                ? CarbonImmutable::parse($this->string('recibida_at')->toString())->setTimezone((string) config('app.timezone'))
                : null,
        );
    }
}
