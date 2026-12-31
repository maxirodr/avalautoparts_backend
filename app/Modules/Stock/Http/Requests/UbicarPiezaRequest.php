<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UbicarPiezaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estanteria' => ['required', 'uuid'],
            'estado_conservacion' => ['nullable', Rule::enum(EstadoConservacion::class)],
            'observacion' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['estanteria.required' => 'Elegí la estantería.'];
    }
}
