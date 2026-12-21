<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Actions\UploadDocumentoCasoAction;
use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Domain\Enums\TipoGasto;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GastoRequest extends FormRequest
{
    use LeeArchivoSubido;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoGasto::class)],
            'concepto' => ['required', 'string', 'max:160'],
            'importe' => ['required', 'integer', 'min:1', 'max:99999999999'],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'comprobante' => ['nullable', 'file', 'max:20480', 'mimetypes:'.implode(',', UploadDocumentoCasoAction::MIMES)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Elegí si es de traslado, trámite o reparación.',
            'concepto.required' => 'Escribí de qué es el gasto.',
            'importe.required' => 'Cargá el importe.',
            'fecha.required' => 'Cargá la fecha.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'comprobante.mimetypes' => 'El comprobante tiene que ser un PDF o una imagen JPG o PNG.',
        ];
    }

    public function tipo(): TipoGasto
    {
        return TipoGasto::from((string) $this->validated('tipo'));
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
