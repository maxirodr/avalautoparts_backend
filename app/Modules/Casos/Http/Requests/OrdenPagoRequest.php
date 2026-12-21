<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Actions\UploadDocumentoCasoAction;
use App\Modules\Casos\Application\Data\ArchivoSubido;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/** `uuid` lo genera la pantalla al abrir la orden: es lo que impide imputar dos veces si se confirma dos veces. */
final class OrdenPagoRequest extends FormRequest
{
    use LeeArchivoSubido;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'facturas' => ['required', 'array', 'min:1', 'max:200'],
            'facturas.*.factura' => ['required', 'uuid', 'distinct', 'exists:facturas_proveedor,uuid'],
            'facturas.*.importe' => ['nullable', 'integer', 'min:1', 'max:99999999999'],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'medio' => ['required', 'string', 'max:20'],
            'comprobante' => ['nullable', 'file', 'max:20480', 'mimetypes:'.implode(',', UploadDocumentoCasoAction::MIMES)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'facturas.required' => 'Elegí las facturas que se pagan.',
            'fecha.required' => 'Cargá la fecha del pago.',
            'fecha.before_or_equal' => 'La fecha del pago no puede ser futura.',
            'medio.required' => 'Indicá el medio de pago.',
            'comprobante.mimetypes' => 'El comprobante tiene que ser un PDF o una imagen JPG o PNG.',
        ];
    }

    /** @return non-empty-array<string, int|null> */
    public function facturas(): array
    {
        $facturas = [];
        foreach ((array) $this->validated('facturas') as $fila) {
            $facturas[(string) $fila['factura']] = isset($fila['importe']) ? (int) $fila['importe'] : null;
        }

        /** @var non-empty-array<string, int|null> */
        return $facturas;
    }

    public function fecha(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->validated('fecha'));
    }

    public function comprobante(): ?ArchivoSubido
    {
        return $this->hasFile('comprobante') ? $this->leer('comprobante') : null;
    }
}
