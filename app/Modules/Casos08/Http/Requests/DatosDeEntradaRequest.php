<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Requests;

use App\Modules\Casos08\Application\Data\DatosDeEntrada;
use App\Modules\Casos08\Domain\Enums\EntePatente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Si lleva factura y si eso ya está determinado son dos datos distintos (§6.11). Importes en centavos. */
final class DatosDeEntradaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'registro' => ['nullable', 'string', 'max:80'],
            'provincia_id' => ['nullable', 'integer', 'exists:provincias,id'],
            'ente' => ['nullable', Rule::enum(EntePatente::class)],
            'tipo_gestion' => ['nullable', 'string', 'max:20'],
            'lleva_factura' => ['nullable', 'boolean', 'required_if_accepted:factura_determinada'],
            'factura_determinada' => ['required', 'boolean'],
            'deuda_patentes' => ['nullable', 'integer', 'min:0', 'max:99999999999'],
            'deuda_multas' => ['nullable', 'integer', 'min:0', 'max:99999999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['lleva_factura.required_if_accepted' => 'Indicá si lleva factura.'];
    }

    public function datos(): DatosDeEntrada
    {
        return new DatosDeEntrada(
            radicacionOrigen: $this->validated('registro'),
            radicacionProvinciaId: $this->entero('provincia_id'),
            patenteEnte: $this->enum('ente', EntePatente::class),
            tipoGestion: $this->validated('tipo_gestion'),
            llevaFactura: $this->filled('lleva_factura') ? $this->boolean('lleva_factura') : null,
            facturaDeterminada: $this->boolean('factura_determinada'),
            deudaPatentes: $this->entero('deuda_patentes'),
            deudaMultas: $this->entero('deuda_multas'),
        );
    }

    private function entero(string $campo): ?int
    {
        return $this->filled($campo) ? $this->integer($campo) : null;
    }
}
