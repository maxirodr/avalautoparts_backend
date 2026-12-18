<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use App\Models\User;
use App\Modules\Identidad\Application\Data\CambiosDePersonaData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class EditarPersonaRequest extends FormRequest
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

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $persona = $this->route('persona');
        $id = $persona instanceof User ? $persona->id : null;

        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:120'],
            'usuario' => ['sometimes', 'required', 'string', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'usuario')->ignore($id), Rule::unique('users', 'email')->ignore($id)],
            'email' => ['sometimes', 'required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($id), Rule::unique('users', 'usuario')->ignore($id)],
            'area' => ['sometimes', 'nullable', 'uuid'],
            'sucursales' => ['sometimes', 'array', 'max:20'],
            'sucursales.*' => ['uuid', 'distinct'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function toData(): CambiosDePersonaData
    {
        $area = $this->validated('area');
        /** @var list<string>|null $sucursales */
        $sucursales = $this->has('sucursales') ? array_values((array) $this->validated('sucursales', [])) : null;

        return new CambiosDePersonaData(
            nombre: $this->has('nombre') ? trim($this->string('nombre')->toString()) : null,
            usuario: $this->has('usuario') ? $this->string('usuario')->toString() : null,
            email: $this->has('email') ? $this->string('email')->toString() : null,
            cambiaArea: $this->has('area'),
            areaUuid: is_string($area) ? $area : null,
            sucursalUuids: $sucursales,
            activo: $this->has('activo') ? $this->boolean('activo') : null,
        );
    }
}
