<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class FinalizarTramiteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->toDateString();

        return ['aprobado_el' => ['nullable', 'date_format:Y-m-d', "before_or_equal:{$hoy}"]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['aprobado_el.before_or_equal' => 'La fecha de aprobación no puede ser futura.'];
    }

    /** Sin fecha, o con la de hoy, es ahora. */
    public function aprobadoEl(): ?CarbonImmutable
    {
        $fecha = $this->input('aprobado_el');
        if (! is_string($fecha) || $fecha === CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->toDateString()) {
            return null;
        }

        return CarbonImmutable::parse($fecha, CalendarioHabil::ZONA_HORARIA)->setTimezone((string) config('app.timezone'));
    }
}
