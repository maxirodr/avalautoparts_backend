<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Requests;

use App\Modules\Predio\Application\Data\ZonaData;
use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Predio\Domain\Models\Zona;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ZonaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('letra'))) {
            $this->merge(['letra' => mb_strtoupper(trim($this->input('letra')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $zona = $this->route('zona');
        $ubicacion = $this->route('ubicacion');
        $ubicacionId = $zona instanceof Zona ? $zona->ubicacion_id : ($ubicacion instanceof Ubicacion ? $ubicacion->id : 0);

        return [
            'letra' => ['required', 'string', 'max:4', Rule::unique('zonas', 'letra')->where('ubicacion_id', $ubicacionId)->ignore($zona instanceof Zona ? $zona->id : null)],
            'nombre' => ['nullable', 'string', 'max:40'],
            'tope' => [$zona instanceof Zona ? 'required' : 'nullable', 'integer', 'min:0', 'max:65000'],
            'activo' => ['sometimes', 'boolean'],
            'orden' => ['sometimes', 'integer', 'min:0', 'max:32000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'letra.required' => 'Indicá la letra de la zona.',
            'letra.unique' => 'Ese predio ya tiene una zona con esa letra.',
            'tope.required' => 'Indicá el tope de vehículos de la zona.',
        ];
    }

    public function toData(): ZonaData
    {
        return new ZonaData(
            letra: $this->string('letra')->toString(),
            nombre: $this->filled('nombre') ? $this->string('nombre')->toString() : null,
            tope: $this->filled('tope') ? $this->integer('tope') : null,
            activo: $this->boolean('activo', true),
            orden: $this->has('orden') ? $this->integer('orden') : null,
        );
    }
}
