<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use App\Modules\Tramites\Application\Data\PlanillaSubida;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use LogicException;

final class PlanillaEnteRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $maximoKb = intdiv((int) config('tramites.planilla_ente.maximo_bytes'), 1024);

        return ['archivo' => ['required', 'file', "max:{$maximoKb}", 'mimetypes:application/pdf']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Elegí el PDF que entrega el ente.',
            'archivo.mimetypes' => 'Tiene que ser el PDF que entrega el ente, no una foto ni un escaneo.',
            'archivo.max' => 'El archivo es demasiado grande para ser una planilla del ente.',
        ];
    }

    public function planilla(): PlanillaSubida
    {
        $archivo = $this->file('archivo');
        if (! $archivo instanceof UploadedFile) {
            throw new LogicException('El archivo de la planilla no llegó validado.');
        }

        return new PlanillaSubida(
            rutaTemporal: $archivo->getPathname(),
            contenido: (string) $archivo->get(),
            mime: (string) $archivo->getMimeType(),
            nombre: mb_substr($archivo->getClientOriginalName(), 0, 255),
        );
    }
}
