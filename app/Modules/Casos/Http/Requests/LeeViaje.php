<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Data\ViajeData;
use Illuminate\Validation\Rule;

/** Lo común de un tramo y de una batea: quién lo lleva, con qué costo (en centavos) y con qué comentario. */
trait LeeViaje
{
    /** @return array<string, mixed> */
    private function reglasDelViaje(): array
    {
        return [
            'transporte' => ['nullable', 'uuid', Rule::exists('transportes', 'uuid')->where('activo', true)],
            'grua_propia' => ['required', 'boolean'],
            'chofer' => ['nullable', 'string', 'max:80'],
            'costo' => ['nullable', 'integer', 'min:0', 'max:99999999999'],
            'comentario' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return list<mixed> */
    private function reglaDeUbicacion(): array
    {
        return ['required', 'uuid', Rule::exists('ubicaciones', 'uuid')->where('activo', true)];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'origen.required' => 'Elegí de dónde sale.',
            'destino.required' => 'Elegí a dónde va.',
            'destino.different' => 'El origen y el destino no pueden ser el mismo lugar.',
            'transporte.required' => 'Elegí el transporte.',
            'transporte.required_if' => 'Elegí el transporte del tercero.',
            'transporte.exists' => 'Ese transporte ya no está en la lista.',
            'grua_propia.required' => 'Indicá si va con grúa propia o de un tercero.',
            'costo.integer' => 'El costo no es válido.',
            'casos.required' => 'Elegí los vehículos que viajan.',
            'casos.*.exists' => 'Uno de los vehículos ya no está cargado.',
        ];
    }

    public function viaje(): ViajeData
    {
        $costo = $this->validated('costo');

        return new ViajeData(
            transporteUuid: $this->validated('transporte'),
            gruaPropia: (bool) $this->validated('grua_propia'),
            chofer: $this->validated('chofer'),
            costo: $costo === null ? null : (int) $costo,
            comentario: $this->validated('comentario'),
        );
    }
}
