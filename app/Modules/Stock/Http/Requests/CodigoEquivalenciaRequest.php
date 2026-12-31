<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use App\Modules\Stock\Application\Data\NuevoCodigoEquivalencia;
use App\Modules\Stock\Domain\Models\CodigoEquivalencia;
use Illuminate\Foundation\Http\FormRequest;

final class CodigoEquivalenciaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'uuid' => $this->route('equivalencia') instanceof CodigoEquivalencia ? ['prohibited'] : ['required', 'uuid'],
            'codigo' => ['required', 'string', 'max:20'],
            'pieza_catalogo_id' => ['required', 'integer', 'min:1'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'modelos' => ['required', 'array', 'min:1', 'max:200'],
            'modelos.*.modelo_id' => ['required', 'integer', 'min:1'],
            'modelos.*.anio_desde' => ['required', 'integer', 'min:1900', 'max:2100'],
            'modelos.*.anio_hasta' => ['required', 'integer', 'min:1900', 'max:2100'],
            'modelos.*.nota' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'codigo.required' => 'Escribí el código de equivalencia.',
            'codigo.max' => 'El código puede tener hasta 20 caracteres.',
            'pieza_catalogo_id.required' => 'Elegí la pieza del catálogo.',
            'modelos.required' => 'Cargá al menos un modelo al que le sirve la pieza.',
            'modelos.min' => 'Cargá al menos un modelo al que le sirve la pieza.',
            'modelos.*.modelo_id.required' => 'Elegí el modelo.',
            'modelos.*.anio_desde.*' => 'Poné el año «desde» con cuatro números.',
            'modelos.*.anio_hasta.*' => 'Poné el año «hasta» con cuatro números.',
        ];
    }

    public function datos(): NuevoCodigoEquivalencia
    {
        /** @var list<array<string, mixed>> $modelos */
        $modelos = array_values($this->validated('modelos'));

        return new NuevoCodigoEquivalencia(
            codigo: $this->string('codigo')->toString(),
            piezaCatalogoId: $this->integer('pieza_catalogo_id'),
            descripcion: $this->input('descripcion'),
            modelos: array_map(static fn (array $m): array => [
                'modelo_id' => (int) $m['modelo_id'],
                'anio_desde' => (int) $m['anio_desde'],
                'anio_hasta' => (int) $m['anio_hasta'],
                'nota' => isset($m['nota']) ? (string) $m['nota'] : null,
            ], $modelos),
            uuid: $this->filled('uuid') ? $this->string('uuid')->toString() : null,
        );
    }
}
