<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use App\Modules\Identidad\Application\Data\NuevaPersonaData;
use Illuminate\Foundation\Http\FormRequest;

final class CrearPersonaRequest extends FormRequest
{
    use MensajesDePersona;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'usuario' => is_string($this->input('usuario')) ? mb_strtolower(trim($this->input('usuario'))) : null,
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : null,
        ], fn (mixed $v): bool => $v !== null));
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'usuario' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9._-]+$/', 'unique:users,usuario', 'unique:users,email'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email', 'unique:users,usuario'],
            'area' => ['nullable', 'uuid'],
            'roles' => ['present', 'array', 'max:20'],
            'roles.*' => ['uuid', 'distinct'],
            'sucursales' => ['sometimes', 'array', 'max:20'],
            'sucursales.*' => ['uuid', 'distinct'],
        ];
    }

    public function toData(): NuevaPersonaData
    {
        /** @var list<string> $roles */
        $roles = array_values((array) $this->validated('roles', []));
        /** @var list<string> $sucursales */
        $sucursales = array_values((array) $this->validated('sucursales', []));
        $area = $this->validated('area');

        return new NuevaPersonaData(
            trim($this->string('nombre')->toString()),
            $this->string('usuario')->toString(),
            $this->string('email')->toString(),
            is_string($area) ? $area : null,
            $roles,
            $sucursales,
        );
    }
}
