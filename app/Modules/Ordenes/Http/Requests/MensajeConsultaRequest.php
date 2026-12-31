<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Http\Requests;

use App\Modules\Ordenes\Application\Data\FotoSubida;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** Texto, foto o las dos (C.5: el buscador contesta «con foto»). Fotos como las del celular (ADR-007 §4). */
final class MensajeConsultaRequest extends FormRequest
{
    public const string FORMATOS = 'image/jpeg,image/png,image/webp,image/heic,image/heif,image/heic-sequence,image/heif-sequence';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'texto' => ['nullable', 'string', 'max:1000', 'required_without:foto'],
            'foto' => ['nullable', 'file', 'max:15360', 'mimetypes:'.self::FORMATOS, 'required_without:texto'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'texto.required_without' => 'Escribí algo o mandá una foto.',
            'foto.required_without' => 'Escribí algo o mandá una foto.',
            'texto.max' => 'El mensaje puede tener hasta 1000 caracteres.',
            'foto.mimetypes' => 'El archivo no es una foto.',
            'foto.max' => 'La foto no puede pesar más de 15 MB.',
        ];
    }

    public function foto(): ?FotoSubida
    {
        $foto = $this->file('foto');

        return $foto instanceof UploadedFile ? new FotoSubida((string) $foto->get(), (string) $foto->getMimeType()) : null;
    }
}
