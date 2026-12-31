<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** El alta de una pieza en el depósito (§6.4). El `uuid` lo genera el celular: el reenvío no la carga dos veces. */
final class AltaDePiezaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'rp' => ['required', 'integer', 'min:1'],
            'pieza_catalogo' => ['required', 'uuid'],
            'estado_conservacion' => ['required', Rule::enum(EstadoConservacion::class)],
            'observacion' => ['nullable', 'string', 'max:255'],
            'estanteria' => ['nullable', 'uuid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rp.required' => 'Tipeá el RP del vehículo.',
            'pieza_catalogo.required' => 'Elegí la pieza del catálogo.',
            'estado_conservacion.required' => 'Ponele el estado a la pieza.',
        ];
    }
}
