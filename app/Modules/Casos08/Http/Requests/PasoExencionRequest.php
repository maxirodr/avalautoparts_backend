<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Requests;

use App\Modules\Casos08\Domain\Enums\EstadoExencion;
use Illuminate\Validation\Rule;

/** Un paso de la exención, con el correo del ente. */
final class PasoExencionRequest extends ConComprobanteRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'paso' => ['required', Rule::enum(EstadoExencion::class)->except([EstadoExencion::PorSolicitar])],
            'numero_tramite' => ['nullable', 'string', 'max:40', 'required_if:paso,presentada'],
            'fecha_estimada' => ['nullable', 'date_format:Y-m-d'],
            'expediente' => ['nullable', 'string', 'max:60', 'required_if:paso,derivada_expediente'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'numero_tramite.required_if' => 'Escribí el número de trámite que dio el ente.',
            'expediente.required_if' => 'Escribí el número de expediente.',
        ];
    }
}
