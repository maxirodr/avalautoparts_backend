<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use App\Modules\Identidad\Application\Data\CredencialesData;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'usuario' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
            'sucursal' => ['required', 'uuid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'usuario.required' => 'Escribí tu usuario.',
            'password.required' => 'Escribí tu contraseña.',
            'sucursal.required' => 'Elegí la sucursal en la que estás trabajando.',
            'sucursal.uuid' => 'Elegí una sucursal de la lista.',
        ];
    }

    public function toData(): CredencialesData
    {
        return new CredencialesData($this->string('usuario')->toString(), $this->string('password')->toString(), $this->string('sucursal')->toString());
    }
}
