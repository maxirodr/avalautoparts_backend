<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Actions\UploadDocumentoCasoAction;
use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Application\Data\FacturaData;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/** Importes en centavos. `casos` puede venir vacío si la factura dice "vehículos varios". */
final class FacturaRequest extends FormRequest
{
    use LeeArchivoSubido;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'compania' => ['nullable', 'uuid', 'exists:companias,uuid', 'required_without:emisor'],
            'emisor' => ['nullable', 'string', 'max:160'],
            'tipo_comprobante' => ['required', 'string', 'max:8'],
            'numero' => ['required', 'string', 'max:20'],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'importe_total' => ['required', 'integer', 'min:1', 'max:99999999999'],
            'sin_detalle' => ['sometimes', 'boolean'],
            'casos' => ['sometimes', 'array', 'max:200'],
            'casos.*.caso' => ['required', 'uuid', 'distinct', 'exists:casos,uuid'],
            'casos.*.importe' => ['nullable', 'integer', 'min:0', 'max:99999999999'],
            'imagen' => ['nullable', 'file', 'max:20480', 'mimetypes:'.implode(',', UploadDocumentoCasoAction::MIMES)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'compania.required_without' => 'Elegí la compañía o escribí quién la emitió.',
            'tipo_comprobante.required' => 'Elegí el tipo de comprobante.',
            'numero.required' => 'Escribí el número de la factura.',
            'fecha.required' => 'Cargá la fecha de la factura.',
            'fecha.before_or_equal' => 'La fecha de la factura no puede ser futura.',
            'importe_total.required' => 'Cargá el importe de la factura.',
            'casos.*.caso.exists' => 'Uno de los vehículos ya no está cargado.',
            'imagen.mimetypes' => 'La factura tiene que ser un PDF o una imagen JPG o PNG.',
        ];
    }

    public function datos(): FacturaData
    {
        $casos = [];
        foreach ((array) $this->validated('casos', []) as $fila) {
            $casos[(string) $fila['caso']] = isset($fila['importe']) ? (int) $fila['importe'] : null;
        }

        return new FacturaData(
            companiaUuid: $this->validated('compania'),
            emisor: $this->validated('emisor'),
            tipoComprobante: trim((string) $this->validated('tipo_comprobante')),
            numero: trim((string) $this->validated('numero')),
            fecha: CarbonImmutable::parse((string) $this->validated('fecha')),
            importeTotal: (int) $this->validated('importe_total'),
            sinDetalle: (bool) $this->validated('sin_detalle', false),
            casos: $casos,
        );
    }

    public function imagen(): ?ArchivoSubido
    {
        return $this->hasFile('imagen') ? $this->leer('imagen') : null;
    }
}
