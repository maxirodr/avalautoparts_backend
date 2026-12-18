<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** La grilla entera: `tramitadores: [{ id, avisos: ['vehiculo_retirado', …] }]`. Un tramitador sin avisos no recibe ninguno. */
final class GuardarAvisosDeCompaniaRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'tramitadores' => ['present', 'array'],
            'tramitadores.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'tramitadores.*.avisos' => ['present', 'array'],
            'tramitadores.*.avisos.*' => ['string', 'max:48'],
        ];
    }

    /** @return array<int, list<string>> */
    public function avisosPorTramitador(): array
    {
        $grilla = [];
        foreach ((array) $this->validated('tramitadores') as $fila) {
            $grilla[(int) $fila['id']] = array_values(array_map('strval', (array) $fila['avisos']));
        }

        return $grilla;
    }
}
