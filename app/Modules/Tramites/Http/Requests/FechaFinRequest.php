<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class FechaFinRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->toDateString();

        return ['fecha' => ['required', 'date_format:Y-m-d', "before_or_equal:{$hoy}", 'after:2000-01-01']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fecha.required' => 'Cargá la fecha de fin de trámite que figura en el ente.',
            'fecha.before_or_equal' => 'La fecha de fin de trámite no puede ser futura.',
        ];
    }

    public function fecha(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('fecha')->toString());
    }
}
