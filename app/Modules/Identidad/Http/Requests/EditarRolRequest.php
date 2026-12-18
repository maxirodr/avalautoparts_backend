<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use App\Modules\Identidad\Domain\Models\Rol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class EditarRolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $rol = $this->route('rol');

        return [
            'nombre' => ['sometimes', 'string', 'max:60', Rule::unique('roles', 'nombre')->ignore($rol instanceof Rol ? $rol->id : null)],
            'fijo' => ['sometimes', 'boolean'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['nombre.unique' => 'Ya hay un rol con ese nombre.', 'nombre.max' => 'El nombre puede tener hasta 60 caracteres.'];
    }
}
