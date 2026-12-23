<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use App\Modules\Identidad\Application\Data\NuevoRolData;
use Illuminate\Foundation\Http\FormRequest;

final class CrearRolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:60', 'unique:roles,nombre'],
            'solo_lectura' => ['sometimes', 'boolean'],
            'externo' => ['sometimes', 'boolean'],
            'basado_en' => ['sometimes', 'array', 'max:20'],
            'basado_en.*' => ['uuid', 'distinct'],
            'area' => ['sometimes', 'nullable', 'uuid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Poné un nombre al rol.',
            'nombre.max' => 'El nombre puede tener hasta 60 caracteres.',
            'nombre.unique' => 'Ya hay un rol con ese nombre.',
        ];
    }

    public function toData(): NuevoRolData
    {
        /** @var list<string> $basadoEn */
        $basadoEn = array_values((array) $this->validated('basado_en', []));

        return new NuevoRolData(
            trim($this->string('nombre')->toString()),
            $this->boolean('solo_lectura'),
            $this->boolean('externo'),
            $basadoEn,
            $this->filled('area') ? $this->string('area')->toString() : null,
        );
    }
}
