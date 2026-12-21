<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use App\Modules\Tramites\Domain\Obleas\ObleasQueLlegaron;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/** Los números que llegaron: uno por uno, o la primera y la última de una serie corrida. */
final class LleganObleasRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->toDateString();

        return [
            'fecha' => ['required', 'date_format:Y-m-d', "before_or_equal:{$hoy}"],
            'numeros' => ['required_without:desde', 'prohibits:desde,hasta', 'array', 'min:1', 'max:'.ObleasQueLlegaron::MAXIMO],
            'numeros.*' => ['required', 'string', 'max:40'],
            'desde' => ['required_without:numeros', 'required_with:hasta', 'string', 'max:40'],
            'hasta' => ['required_with:desde', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['numeros.required_without' => 'Cargá los números de las obleas que llegaron.', 'hasta.required_with' => 'Falta la última oblea de la serie.'];
    }

    /** @return list<string>|array{desde: string, hasta: string} */
    public function llegaron(): array
    {
        return $this->filled('desde')
            ? ['desde' => $this->string('desde')->toString(), 'hasta' => $this->string('hasta')->toString()]
            : array_values(array_filter($this->array('numeros'), is_string(...)));
    }

    public function fecha(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('fecha')->toString());
    }
}
