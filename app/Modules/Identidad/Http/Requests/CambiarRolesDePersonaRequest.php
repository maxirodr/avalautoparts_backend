<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CambiarRolesDePersonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'roles' => ['present', 'array', 'max:20'],
            'roles.*' => ['uuid', 'distinct'],
        ];
    }

    /** @return list<string> */
    public function roles(): array
    {
        return array_values(array_map('strval', (array) $this->validated('roles', [])));
    }
}
