<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Requests;

use App\Modules\Casos08\Domain\Enums\EntePatente;
use App\Modules\Casos08\Domain\Enums\TipoTransferencia;
use Illuminate\Validation\Rule;

/** La transferencia con su título y dónde queda radicado el vehículo. */
final class TransferenciaRequest extends ConComprobanteRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'tipo' => ['required', Rule::enum(TipoTransferencia::class)],
            'comprador' => ['nullable', 'string', 'max:160', 'required_if:tipo,directa_comprador'],
            'registro' => ['required', 'string', 'max:80'],
            'provincia_id' => ['required', 'integer', 'exists:provincias,id'],
            'ente' => ['required', Rule::enum(EntePatente::class)],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'comprador.required_if' => 'Escribí el nombre completo de quien lo compró.',
            'registro.required' => 'Escribí en qué registro queda radicado.',
            'provincia_id.required' => 'Elegí la provincia donde queda radicado.',
            'ente.required' => 'Elegí quién cobra la patente ahí.',
        ];
    }
}
