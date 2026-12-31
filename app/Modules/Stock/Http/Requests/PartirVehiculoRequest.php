<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Partir el vehículo (§6.4): qué piezas de las que siguen puestas quedan en la cabina. El resto queda en el chasis. */
final class PartirVehiculoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'piezas_de_cabina' => ['sometimes', 'array', 'max:300'],
            'piezas_de_cabina.*' => ['uuid', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['piezas_de_cabina.*.uuid' => 'Una de las piezas elegidas para la cabina no es válida.'];
    }

    /** @return list<string> */
    public function piezasDeCabina(): array
    {
        return array_values(array_map(static fn (mixed $uuid): string => mb_strtolower((string) $uuid), (array) $this->input('piezas_de_cabina', [])));
    }
}
