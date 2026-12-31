<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use App\Modules\Stock\Domain\Enums\ViaCompactacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Marcar un vehículo listo para compactar (§6.4): desde dónde se decide, la parte si el vehículo está partido, y la
 * confirmación con su motivo cuando se compacta directo o con piezas todavía puestas (D-308).
 */
final class MarcarParaCompactarRequest extends FormRequest
{
    public const int MOTIVO_MAXIMO = 500;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'desde' => ['sometimes', Rule::enum(ViaCompactacion::class)],
            'estructura' => ['nullable', 'uuid'],
            'confirmada' => ['sometimes', 'boolean'],
            'motivo' => ['nullable', 'string', 'max:'.self::MOTIVO_MAXIMO],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'desde.enum' => 'No se reconoce desde dónde se está marcando el vehículo.',
            'estructura.uuid' => 'Esa parte del vehículo no es válida.',
            'motivo.max' => 'El motivo no puede tener más de '.self::MOTIVO_MAXIMO.' caracteres.',
        ];
    }

    public function via(): ViaCompactacion
    {
        return $this->enum('desde', ViaCompactacion::class) ?? ViaCompactacion::Lista;
    }

    public function estructura(): ?string
    {
        return $this->filled('estructura') ? mb_strtolower($this->string('estructura')->toString()) : null;
    }
}
