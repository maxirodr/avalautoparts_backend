<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Requests;

use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class RecepcionesDelDiaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'dia' => ['nullable', 'date_format:Y-m-d'],
            // Todos los que siguen por identificar, sin importar qué día llegaron.
            'sin_identificar' => ['sometimes', 'boolean'],
        ];
    }

    /** Sin día, el de hoy. */
    public function dia(): CarbonImmutable
    {
        return $this->filled('dia')
            ? CarbonImmutable::parse($this->string('dia')->toString(), CalendarioHabil::ZONA_HORARIA)
            : CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA);
    }
}
