<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Data\CostoData;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\ValueObjects\ValorDelDolar;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Importes en centavos. En dólares, el costo en pesos lo calcula el sistema: no se manda. */
final class CostoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'costo' => ['nullable', 'integer', 'min:0', 'max:99999999999', 'prohibits:costo_usd'],
            'costo_usd' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'fecha_pago' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'required_with:cotizacion_manual'],
            'estado_pago' => ['required', Rule::enum(EstadoPago::class)],
            'cotizacion_manual' => ['nullable', 'array:compra,venta', 'exclude_without:costo_usd'],
            'cotizacion_manual.compra' => ['required_with:cotizacion_manual', 'decimal:0,4', 'gt:0', 'max:9999999'],
            'cotizacion_manual.venta' => ['required_with:cotizacion_manual', 'decimal:0,4', 'gt:0', 'max:9999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'costo.prohibits' => 'Cargá el costo en pesos o en dólares, no los dos.',
            'estado_pago.required' => 'Elegí el estado de pago.',
            'fecha_pago.before_or_equal' => 'La fecha del pago no puede ser futura.',
            'fecha_pago.required_with' => 'Cargá la fecha del pago para la cotización.',
            'cotizacion_manual.compra.required_with' => 'Cargá el valor de compra.',
            'cotizacion_manual.venta.required_with' => 'Cargá el valor de venta.',
        ];
    }

    public function datos(): CostoData
    {
        $costo = $this->validated('costo');
        $costoUsd = $this->validated('costo_usd');
        $fecha = $this->validated('fecha_pago');
        $manual = $this->validated('cotizacion_manual');

        return new CostoData(
            costo: $costo === null ? null : (int) $costo,
            costoUsd: $costoUsd === null ? null : (int) $costoUsd,
            fechaPago: $fecha === null ? null : CarbonImmutable::parse((string) $fecha),
            estadoPago: EstadoPago::from((string) $this->validated('estado_pago')),
            cotizacionManual: is_array($manual)
                ? new ValorDelDolar(number_format((float) $manual['compra'], 4, '.', ''), number_format((float) $manual['venta'], 4, '.', ''))
                : null,
        );
    }
}
