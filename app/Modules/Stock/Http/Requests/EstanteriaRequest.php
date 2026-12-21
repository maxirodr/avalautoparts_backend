<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use App\Modules\Stock\Domain\Enums\TipoEstanteria;
use App\Modules\Stock\Domain\Models\Estanteria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class EstanteriaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $estanteria = $this->route('estanteria');

        return [
            'nombre' => ['required', 'string', 'max:40'],
            'tipo' => [$estanteria instanceof Estanteria ? 'prohibited' : 'sometimes', Rule::enum(TipoEstanteria::class)],
            'capacidad' => ['nullable', 'integer', 'min:1', 'max:65000'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['nombre.required' => 'Escribí el nombre de la estantería.'];
    }
}
