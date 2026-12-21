<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Requests;

use App\Modules\Predio\Application\Data\SectorData;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\Zona;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SectorRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $sector = $this->route('sector');
        $zona = $this->route('zona');
        $zonaId = $sector instanceof Sector ? $sector->zona_id : ($zona instanceof Zona ? $zona->id : 0);
        $esProvisorio = $this->boolean('es_provisorio');

        return [
            'numero' => [$esProvisorio ? 'nullable' : 'required', 'integer', 'min:0', 'max:65000',
                Rule::unique('sectores', 'numero')->where('zona_id', $zonaId)->ignore($sector instanceof Sector ? $sector->id : null)],
            'nombre' => [$esProvisorio ? 'required' : 'nullable', 'string', 'max:40'],
            'es_provisorio' => ['sometimes', 'boolean'],
            'tope' => [$sector instanceof Sector && ! $esProvisorio ? 'required' : 'nullable', 'integer', 'min:0', 'max:65000'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'numero.required' => 'Indicá el número del sector.',
            'numero.unique' => 'Esa zona ya tiene un sector con ese número.',
            'nombre.required' => 'Poné un nombre a la ubicación provisoria (por ejemplo, «Descarga»).',
            'tope.required' => 'Indicá el tope de vehículos del sector.',
        ];
    }

    public function toData(): SectorData
    {
        return new SectorData(
            numero: $this->filled('numero') ? $this->integer('numero') : null,
            nombre: $this->filled('nombre') ? $this->string('nombre')->toString() : null,
            esProvisorio: $this->boolean('es_provisorio'),
            tope: $this->filled('tope') ? $this->integer('tope') : null,
            activo: $this->boolean('activo', true),
        );
    }
}
