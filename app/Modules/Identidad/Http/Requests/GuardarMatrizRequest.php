<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use App\Modules\Identidad\Application\Data\CambioDeRolData;
use Illuminate\Foundation\Http\FormRequest;

final class GuardarMatrizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'roles' => ['required', 'array', 'min:1', 'max:200'],
            'roles.*.uuid' => ['required', 'uuid', 'distinct'],
            'roles.*.permisos' => ['present', 'array', 'max:500'],
            'roles.*.permisos.*' => ['string', 'max:80'],
        ];
    }

    /** @return list<CambioDeRolData> */
    public function toData(): array
    {
        /** @var list<array{uuid: string, permisos: list<string>}> $roles */
        $roles = $this->validated('roles');

        return array_map(
            static fn (array $rol): CambioDeRolData => new CambioDeRolData($rol['uuid'], $rol['permisos']),
            $roles,
        );
    }
}
