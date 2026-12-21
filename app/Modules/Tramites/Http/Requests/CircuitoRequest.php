<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CircuitoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['circuito' => ['required', Rule::enum(CircuitoBaja::class)]];
    }

    public function circuito(): CircuitoBaja
    {
        return CircuitoBaja::from($this->string('circuito')->toString());
    }
}
