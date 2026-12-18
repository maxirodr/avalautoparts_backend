<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Requests;

use App\Modules\Predio\Application\Data\UbicacionData;
use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Domain\Enums\TipoUbicacion;
use App\Modules\Predio\Domain\Models\Ubicacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UbicacionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $ubicacion = $this->route('ubicacion');

        return [
            'nombre' => ['required', 'string', 'max:60', Rule::unique('ubicaciones', 'nombre')->ignore($ubicacion instanceof Ubicacion ? $ubicacion->id : null)],
            'tipo' => ['required', Rule::enum(TipoUbicacion::class)],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
            'orden' => ['sometimes', 'integer', 'min:0', 'max:32000'],
            'funciones' => ['present', 'array'],
            'funciones.*' => ['distinct', Rule::enum(FuncionUbicacion::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribí el nombre de la ubicación.',
            'nombre.unique' => 'Ya hay una ubicación con ese nombre.',
        ];
    }

    public function toData(): UbicacionData
    {
        /** @var list<string> $funciones */
        $funciones = $this->input('funciones', []);

        return new UbicacionData(
            nombre: $this->string('nombre')->toString(),
            tipo: TipoUbicacion::from($this->string('tipo')->toString()),
            direccion: $this->filled('direccion') ? $this->string('direccion')->toString() : null,
            activo: $this->boolean('activo', true),
            funciones: array_map(fn (string $f): FuncionUbicacion => FuncionUbicacion::from($f), $funciones),
            orden: $this->has('orden') ? $this->integer('orden') : null,
        );
    }
}
