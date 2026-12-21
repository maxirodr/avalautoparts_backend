<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use App\Modules\Identidad\Application\Queries\ActividadQuery;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FiltrosDeActividadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'persona' => ['sometimes', 'nullable', 'uuid'],
            'accion' => ['sometimes', 'nullable', 'string', 'max:80'],
            'resultado' => ['sometimes', 'nullable', Rule::enum(ResultadoActividad::class)],
            'desde' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'hasta' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'categoria' => ['sometimes', 'nullable', Rule::in([ActividadQuery::EXCEPCIONES, ActividadQuery::INGRESOS])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['hasta.after_or_equal' => 'La fecha «hasta» no puede ser anterior a «desde».'];
    }

    /** @return array{persona: string|null, accion: string|null, resultado: string|null, desde: string|null, hasta: string|null, categoria: string|null} */
    public function filtros(): array
    {
        $valor = fn (string $campo): ?string => is_string($v = $this->validated($campo)) && $v !== '' ? $v : null;

        return [
            'persona' => $valor('persona'),
            'accion' => $valor('accion'),
            'resultado' => $valor('resultado'),
            'desde' => $valor('desde'),
            'hasta' => $valor('hasta'),
            'categoria' => $valor('categoria'),
        ];
    }
}
