<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class PiezasPedidasRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'piezas' => ['required', 'array', 'min:1', 'max:500'],
            'piezas.*' => ['required', 'uuid', 'distinct'],
            'pedida' => ['required', 'boolean'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['piezas.required' => 'Elegí al menos una pieza.', 'desde.date_format' => 'La fecha no es válida.'];
    }

    /** @return list<string> */
    public function piezas(): array
    {
        return array_values(array_filter($this->array('piezas'), is_string(...)));
    }

    public function desde(): ?CarbonImmutable
    {
        return $this->filled('desde') ? CarbonImmutable::parse($this->string('desde')->toString()) : null;
    }
}
