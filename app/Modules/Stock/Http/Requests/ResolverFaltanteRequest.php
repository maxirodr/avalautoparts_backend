<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use App\Modules\Stock\Domain\Enums\ResolucionFaltante;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Qué se hizo con la diferencia (§6.4): corregir la ubicación pide la estantería donde está la pieza. */
final class ResolverFaltanteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'resolucion' => ['required', Rule::enum(ResolucionFaltante::class)],
            'estanteria' => ['nullable', 'uuid', 'required_if:resolucion,'.ResolucionFaltante::UbicacionCorregida->value],
            'nota' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'resolucion.required' => 'Elegí qué se hizo: corregir la ubicación, dar de baja o apareció.',
            'estanteria.required_if' => 'Elegí la estantería donde está la pieza.',
        ];
    }
}
