<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\TipoHito;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FiltrosDeBandejaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estado' => ['sometimes', 'array'],
            'estado.*' => [Rule::enum(CasoEstado::class)],
            'movimiento' => ['sometimes', 'array'],
            'movimiento.*' => [Rule::enum(TipoHito::class)],
            'tipo_caso' => ['sometimes', 'array'],
            'tipo_caso.*' => [Rule::enum(TipoCaso::class)],
            // El estado de pago es parte del costo: quien no lo ve tampoco filtra por él.
            'estado_pago' => ['sometimes', 'array', Rule::prohibitedIf(fn (): bool => $this->user()?->can(CasosPermiso::VerCostos->value) !== true)],
            'estado_pago.*' => [Rule::enum(EstadoPago::class)],
            'compania' => ['nullable', 'uuid'],
            'ubicacion' => ['nullable', 'uuid'],
            'complicado' => ['nullable', 'boolean'],
            'sin_factura' => ['nullable', 'boolean'],
            'buscar' => ['nullable', 'string', 'max:60'],
        ];
    }

    /** @return array{estado: list<string>, movimiento: list<string>, tipo_caso: list<string>, estado_pago: list<string>, compania: string|null, ubicacion: string|null, complicado: bool|null, sin_factura: bool, buscar: string|null} */
    public function filtros(): array
    {
        return [
            'estado' => $this->lista('estado'),
            'movimiento' => $this->lista('movimiento'),
            'tipo_caso' => $this->lista('tipo_caso'),
            'estado_pago' => $this->lista('estado_pago'),
            'compania' => $this->filled('compania') ? $this->string('compania')->toString() : null,
            'ubicacion' => $this->filled('ubicacion') ? $this->string('ubicacion')->toString() : null,
            'complicado' => $this->filled('complicado') ? $this->boolean('complicado') : null,
            'sin_factura' => $this->boolean('sin_factura'),
            'buscar' => $this->filled('buscar') ? $this->string('buscar')->toString() : null,
        ];
    }

    /** @return list<string> */
    private function lista(string $clave): array
    {
        return array_values(array_map(strval(...), (array) $this->validated($clave, [])));
    }
}
