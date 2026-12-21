<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class AdministradoresDeAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'personas' => ['present', 'array', 'max:50'],
            'personas.*' => ['uuid', 'distinct'],
        ];
    }

    /** @return list<string> */
    public function personas(): array
    {
        return array_values(array_map('strval', (array) $this->validated('personas', [])));
    }
}
