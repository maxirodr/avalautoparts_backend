<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Data\HitoData;
use App\Modules\Casos\Domain\Enums\TipoHito;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class HitoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoHito::class)],
            'fecha' => ['nullable', 'date', 'before_or_equal:now'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Elegí qué movimiento registrás.',
            'fecha.before_or_equal' => 'La fecha del movimiento no puede ser futura.',
        ];
    }

    public function datos(): HitoData
    {
        $fecha = $this->validated('fecha');

        return new HitoData(
            tipo: TipoHito::from((string) $this->validated('tipo')),
            ocurridoAt: is_string($fecha) ? CarbonImmutable::parse($fecha) : null,
            comentario: $this->validated('comentario'),
        );
    }
}
