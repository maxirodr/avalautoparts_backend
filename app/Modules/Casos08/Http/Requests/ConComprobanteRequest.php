<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Requests;

use App\Modules\Casos08\Application\Data\Comprobante;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use LogicException;

/** Cada fecha que se registra lleva su comprobante adjunto (§6.11). Importes en centavos. */
class ConComprobanteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'comprobante' => ['required', 'file', 'max:20480', 'mimetypes:'.implode(',', Comprobante::MIMES)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fecha.required' => 'Cargá la fecha.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'comprobante.required' => 'Adjuntá el comprobante: cada fecha lleva el suyo.',
            'comprobante.mimetypes' => 'El comprobante tiene que ser un PDF o una imagen JPG o PNG.',
            'comprobante.max' => 'El comprobante no puede pesar más de 20 MB.',
        ];
    }

    public function fecha(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->texto('fecha'));
    }

    public function fechaOpcional(string $campo): ?CarbonImmutable
    {
        $valor = $this->textoOpcional($campo);

        return $valor === null ? null : CarbonImmutable::parse($valor);
    }

    public function texto(string $campo): string
    {
        return $this->string($campo)->trim()->toString();
    }

    public function textoOpcional(string $campo): ?string
    {
        return $this->filled($campo) ? $this->texto($campo) : null;
    }

    /** El tipo sale del contenido, nunca de la extensión (ADR-007 §4). */
    public function comprobante(): Comprobante
    {
        $archivo = $this->file('comprobante');

        if (! $archivo instanceof UploadedFile) {
            throw new LogicException('El comprobante no llegó validado.');
        }

        return new Comprobante((string) $archivo->get(), (string) $archivo->getMimeType(), mb_substr($archivo->getClientOriginalName(), 0, 255));
    }
}
