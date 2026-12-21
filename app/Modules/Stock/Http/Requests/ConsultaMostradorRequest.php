<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use App\Modules\Stock\Application\Data\FiltrosDelMostrador;
use Illuminate\Foundation\Http\FormRequest;

final class ConsultaMostradorRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pieza_catalogo_id' => ['nullable', 'integer', 'min:1'],
            'rp' => ['nullable', 'integer', 'min:1'],
            'oblea' => ['nullable', 'string', 'max:40'],
            'codigo_historico' => ['nullable', 'string', 'max:20'],
            'marca_id' => ['nullable', 'integer', 'min:1'],
            'modelo_id' => ['nullable', 'integer', 'min:1'],
            'anio' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'version' => ['nullable', 'string', 'max:80'],
            'combustible' => ['nullable', 'string', 'max:20'],
            'ubicacion_id' => ['nullable', 'integer', 'min:1'],
            'estanteria_id' => ['nullable', 'integer', 'min:1'],
            'sector_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rp.integer' => 'El RP es un número.',
            'anio.*' => 'Poné el año con cuatro números.',
        ];
    }

    public function toData(): FiltrosDelMostrador
    {
        return new FiltrosDelMostrador(
            piezaCatalogoId: $this->numero('pieza_catalogo_id'),
            rp: $this->numero('rp'),
            oblea: $this->texto('oblea'),
            codigoHistorico: $this->texto('codigo_historico'),
            marcaId: $this->numero('marca_id'),
            modeloId: $this->numero('modelo_id'),
            anio: $this->numero('anio'),
            version: $this->texto('version'),
            combustible: $this->texto('combustible'),
            ubicacionId: $this->numero('ubicacion_id'),
            estanteriaId: $this->numero('estanteria_id'),
            sectorId: $this->numero('sector_id'),
        );
    }

    private function numero(string $campo): ?int
    {
        return $this->filled($campo) ? $this->integer($campo) : null;
    }

    private function texto(string $campo): ?string
    {
        return $this->filled($campo) ? $this->string($campo)->trim()->toString() : null;
    }
}
