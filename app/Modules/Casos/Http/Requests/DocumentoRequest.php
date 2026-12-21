<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Actions\UploadDocumentoCasoAction;
use App\Modules\Casos\Application\Data\ArchivoSubido;
use Illuminate\Foundation\Http\FormRequest;

final class DocumentoRequest extends FormRequest
{
    use LeeArchivoSubido;

    private const int MAXIMO_KB = 20 * 1024;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'tipo' => ['required', 'string', 'max:40'],
            'archivo' => ['required', 'file', 'max:'.self::MAXIMO_KB, 'mimetypes:'.implode(',', UploadDocumentoCasoAction::MIMES)],
            'observacion' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Elegí qué documento es.',
            'archivo.required' => 'Elegí el archivo.',
            'archivo.mimetypes' => 'El documento tiene que ser un PDF o una imagen JPG o PNG.',
            'archivo.max' => 'El archivo no puede pesar más de 20 MB.',
        ];
    }

    public function archivo(): ArchivoSubido
    {
        return $this->leer('archivo');
    }
}
