<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** `franjas: null` = cualquier horario. Una franja que cruza la medianoche se carga en dos: 22:00 a 24:00 y 00:00 a 06:00. */
final class FranjaDeRolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'franjas' => ['present', 'nullable', 'array', 'list', 'min:1', 'max:21'],
            'franjas.*.dias' => ['required', 'array', 'list', 'min:1', 'max:7'],
            'franjas.*.dias.*' => ['integer', 'between:1,7'],
            'franjas.*.desde' => ['required', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'franjas.*.hasta' => ['required', 'string', 'regex:/^(([01]\d|2[0-3]):[0-5]\d|24:00)$/', $this->despuesDeDesde()],
            'confirmado' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'franjas.min' => 'Cargá al menos una franja o elegí cualquier horario.',
            'franjas.*.dias.required' => 'Elegí al menos un día.',
            'franjas.*.dias.min' => 'Elegí al menos un día.',
            'franjas.*.desde.*' => 'Escribí la hora de entrada, por ejemplo 08:00.',
            'franjas.*.hasta.required' => 'Escribí la hora de salida, por ejemplo 18:00.',
            'franjas.*.hasta.regex' => 'Escribí la hora de salida, por ejemplo 18:00.',
        ];
    }

    /** @return list<array{dias: list<int>, desde: string, hasta: string}>|null */
    public function franjas(): ?array
    {
        /** @var list<array{dias: list<int|string>, desde: string, hasta: string}>|null $franjas */
        $franjas = $this->validated('franjas');

        return $franjas === null ? null : array_map(function (array $franja): array {
            $dias = array_values(array_unique(array_map(intval(...), $franja['dias'])));
            sort($dias);

            return ['dias' => $dias, 'desde' => $franja['desde'], 'hasta' => $franja['hasta']];
        }, $franjas);
    }

    private function despuesDeDesde(): Closure
    {
        return function (string $atributo, mixed $hasta, Closure $fallar): void {
            $desde = $this->input(str_replace('.hasta', '.desde', $atributo));

            if (is_string($desde) && is_string($hasta) && $hasta <= $desde) {
                $fallar('La hora de salida tiene que ser después de la de entrada. Si cruza la medianoche, cargá dos franjas.');
            }
        };
    }
}
