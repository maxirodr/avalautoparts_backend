<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Http\Requests;

use App\Modules\Ordenes\Application\Data\FotoSubida;
use App\Modules\Ordenes\Domain\Enums\MotivoRechazo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

final class RechazarOrdenRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'motivo' => ['required', Rule::enum(MotivoRechazo::class)],
            'comentario' => ['nullable', 'string', 'max:500', 'required_if:motivo,otro'],
            'foto' => ['nullable', 'file', 'max:15360', 'mimetypes:'.MensajeConsultaRequest::FORMATOS],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'motivo.required' => 'Elegí el motivo del rechazo.',
            'comentario.required_if' => 'Contá el motivo del rechazo.',
            'comentario.max' => 'El comentario puede tener hasta 500 caracteres.',
            'foto.mimetypes' => 'El archivo no es una foto.',
            'foto.max' => 'La foto no puede pesar más de 15 MB.',
        ];
    }

    public function motivo(): MotivoRechazo
    {
        return MotivoRechazo::from($this->string('motivo')->toString());
    }

    public function foto(): ?FotoSubida
    {
        $foto = $this->file('foto');

        return $foto instanceof UploadedFile ? new FotoSubida((string) $foto->get(), (string) $foto->getMimeType()) : null;
    }
}
