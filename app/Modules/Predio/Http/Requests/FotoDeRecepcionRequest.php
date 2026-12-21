<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** Una foto que sacó el receptor. Se valida por contenido y con HEIC, las del iPhone (ADR-007 §4). */
final class FotoDeRecepcionRequest extends FormRequest
{
    private const int MAXIMO_KB = 15 * 1024;

    private const string FORMATOS = 'image/jpeg,image/png,image/webp,image/heic,image/heif,image/heic-sequence,image/heif-sequence';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['foto' => ['required', 'file', 'max:'.self::MAXIMO_KB, 'mimetypes:'.self::FORMATOS]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'foto.required' => 'Sacá o elegí la foto.',
            'foto.mimetypes' => 'El archivo no es una foto.',
            'foto.max' => 'La foto no puede pesar más de 15 MB.',
        ];
    }

    public function foto(): UploadedFile
    {
        $foto = $this->file('foto');
        abort_unless($foto instanceof UploadedFile, 422, 'Sacá o elegí la foto.');

        return $foto;
    }
}
