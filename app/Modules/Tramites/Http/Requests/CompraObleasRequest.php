<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Http\Requests\Concerns\ConPapel;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CompraObleasRequest extends FormRequest
{
    use ConPapel;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->toDateString();

        return [
            'tipo' => ['required', Rule::enum(TipoOblea::class)],
            'cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
            'fecha' => ['required', 'date_format:Y-m-d', "before_or_equal:{$hoy}"],
            'observacion' => ['nullable', 'string', 'max:500'],
            'archivo' => ['nullable', ...$this->reglasDelPapel()],
        ];
    }

    public function tipo(): TipoOblea
    {
        return TipoOblea::from($this->string('tipo')->toString());
    }

    public function fecha(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('fecha')->toString());
    }

    public function observacion(): ?string
    {
        $texto = trim($this->string('observacion')->toString());

        return $texto === '' ? null : $texto;
    }
}
