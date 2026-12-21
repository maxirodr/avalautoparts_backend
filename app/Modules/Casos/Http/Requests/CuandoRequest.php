<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/** La salida o la llegada: ahora, o cuando pasó de verdad. */
final class CuandoRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['fecha' => ['nullable', 'date', 'before_or_equal:now']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['fecha.before_or_equal' => 'La fecha no puede ser futura.', 'fecha.date' => 'La fecha no es válida.'];
    }

    public function cuando(): CarbonImmutable
    {
        $fecha = $this->validated('fecha');

        return ($fecha === null ? CarbonImmutable::now() : CarbonImmutable::parse((string) $fecha))->utc();
    }
}
