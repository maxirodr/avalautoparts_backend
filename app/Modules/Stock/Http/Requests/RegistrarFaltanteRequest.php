<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * El faltante que se registra desde el celular (§6.4): la pieza, el motivo y la foto si corresponde. La foto se valida
 * por contenido y con HEIC, como toda foto sacada con el celular (ADR-007 §4).
 */
final class RegistrarFaltanteRequest extends FormRequest
{
    private const int FOTO_MAXIMO_KB = 15 * 1024;

    private const string FOTO_FORMATOS = 'image/jpeg,image/png,image/webp,image/heic,image/heif,image/heic-sequence,image/heif-sequence';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'pieza' => ['required', 'uuid'],
            'motivo' => ['required', 'string', 'max:200'],
            'foto' => ['nullable', 'file', 'max:'.self::FOTO_MAXIMO_KB, 'mimetypes:'.self::FOTO_FORMATOS],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pieza.required' => 'Elegí la pieza que no está.',
            'motivo.required' => 'Contá qué pasó: dónde la buscaste y no estaba.',
            'foto.mimetypes' => 'El archivo no es una foto.',
            'foto.max' => 'La foto no puede pesar más de 15 MB.',
        ];
    }

    public function foto(): ?UploadedFile
    {
        $foto = $this->file('foto');

        return $foto instanceof UploadedFile ? $foto : null;
    }
}
