<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use App\Modules\Identidad\Domain\Enums\EfectoAjuste;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AjusteDePersonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'efecto' => ['required', Rule::enum(EfectoAjuste::class)],
            'motivo' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'efecto.required' => 'Elegí si se le suma o se le quita el acceso.',
            'motivo.required' => 'Contá por qué se hace el ajuste: queda registrado.',
            'motivo.min' => 'Contá por qué se hace el ajuste: queda registrado.',
        ];
    }

    public function efecto(): EfectoAjuste
    {
        return EfectoAjuste::from($this->string('efecto')->toString());
    }

    public function motivo(): string
    {
        return trim($this->string('motivo')->toString());
    }
}
