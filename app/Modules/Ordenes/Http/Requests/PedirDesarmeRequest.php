<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Http\Requests;

use App\Modules\Ordenes\Application\Data\NuevoPedido;
use Illuminate\Foundation\Http\FormRequest;

final class PedirDesarmeRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'pieza_uuid' => ['required', 'uuid'],
            'cliente_esperando' => ['sometimes', 'boolean'],
            'nota' => ['nullable', 'string', 'max:500'],
            'cliente_nombre' => ['nullable', 'string', 'max:120'],
            'sucursal_retiro_uuid' => ['nullable', 'uuid'],
            'dirigida_a_uuid' => ['nullable', 'uuid'],
            'consulta_uuid' => ['nullable', 'uuid'],
            'motivo_excepcion' => ['nullable', 'string', 'max:500'],
            // «Seguir igual» (C.5): pedirla aunque ya haya una igual o equivalente en el depósito.
            'seguir_igual' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pieza_uuid.required' => 'Elegí la pieza.',
            'nota.max' => 'La nota puede tener hasta 500 caracteres.',
            'cliente_nombre.max' => 'El nombre del cliente puede tener hasta 120 caracteres.',
        ];
    }

    public function pedido(): NuevoPedido
    {
        return new NuevoPedido(
            uuid: $this->string('uuid')->toString(),
            piezaUuid: $this->string('pieza_uuid')->toString(),
            clienteEsperando: $this->boolean('cliente_esperando'),
            nota: $this->input('nota'),
            clienteNombre: $this->input('cliente_nombre'),
            sucursalRetiroUuid: $this->input('sucursal_retiro_uuid'),
            dirigidaAUuid: $this->input('dirigida_a_uuid'),
            consultaUuid: $this->input('consulta_uuid'),
            motivoExcepcion: $this->input('motivo_excepcion'),
            seguirIgual: $this->boolean('seguir_igual'),
        );
    }
}
