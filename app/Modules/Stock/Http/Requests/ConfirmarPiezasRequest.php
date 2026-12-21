<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use App\Modules\Stock\Application\Data\RevisionDePieza;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ConfirmarPiezasRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'piezas' => ['required', 'array', 'min:1', 'max:300'],
            'piezas.*.uuid' => ['required', 'uuid', 'distinct:ignore_case'],
            'piezas.*.resultado' => ['required', Rule::enum(ConfirmacionPieza::class)->except(ConfirmacionPieza::Sugerida)],
            'piezas.*.estado_conservacion' => ['nullable', Rule::enum(EstadoConservacion::class)],
            'piezas.*.observacion' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['piezas.required' => 'Marcá al menos una pieza.'];
    }

    /** @return list<RevisionDePieza> */
    public function revisiones(): array
    {
        /** @var list<array{uuid: string, resultado: string, estado_conservacion?: string|null, observacion?: string|null}> $filas */
        $filas = array_values((array) $this->input('piezas'));

        return array_map(fn (array $fila): RevisionDePieza => new RevisionDePieza(
            piezaUuid: mb_strtolower($fila['uuid']),
            resultado: ConfirmacionPieza::from($fila['resultado']),
            estadoConservacion: isset($fila['estado_conservacion']) ? EstadoConservacion::from($fila['estado_conservacion']) : null,
            observacion: $fila['observacion'] ?? null,
        ), $filas);
    }
}
