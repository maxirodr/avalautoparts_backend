<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Requests;

use App\Modules\Casos08\Domain\Enums\TipoCompra;
use Illuminate\Validation\Rule;

/** La factura de compra, o la autofactura, que se emite en papel y acá se registra. */
final class CompraRequest extends ConComprobanteRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'tipo' => ['required', Rule::enum(TipoCompra::class)],
            'numero' => ['required', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'tipo.required' => 'Elegí de quién es la factura.',
            'numero.required' => 'Escribí el número de la factura.',
        ];
    }
}
