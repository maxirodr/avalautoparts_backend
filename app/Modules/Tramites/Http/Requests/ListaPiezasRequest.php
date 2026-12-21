<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use App\Modules\Tramites\Application\Data\PiezaDeclarada;
use Illuminate\Foundation\Http\FormRequest;

final class ListaPiezasRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'piezas' => ['present', 'array', 'max:300'],
            'piezas.*.pieza_uuid' => ['required', 'uuid', 'distinct:ignore_case'],
            'piezas.*.numero_grabado' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'piezas.*.pieza_uuid.distinct' => 'Hay una pieza repetida en la lista.',
            'piezas.*.numero_grabado.max' => 'El número grabado es demasiado largo.',
        ];
    }

    /** @return list<PiezaDeclarada> */
    public function piezas(): array
    {
        /** @var list<array{pieza_uuid: string, numero_grabado?: string|null}> $filas */
        $filas = array_values((array) $this->validated('piezas'));

        return array_map(static fn (array $fila): PiezaDeclarada => new PiezaDeclarada(
            mb_strtolower($fila['pieza_uuid']),
            isset($fila['numero_grabado']) ? mb_strtoupper($fila['numero_grabado']) : null,
        ), $filas);
    }
}
