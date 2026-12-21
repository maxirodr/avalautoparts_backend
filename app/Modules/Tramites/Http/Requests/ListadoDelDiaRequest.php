<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use LogicException;

final class ListadoDelDiaRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['archivo' => ['required', 'file', 'max:5120', 'extensions:xlsx,csv']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Elegí el listado del día.',
            'archivo.extensions' => 'El listado tiene que ser un Excel (.xlsx) o un CSV.',
        ];
    }

    public function ruta(): string
    {
        return $this->subido()->getPathname();
    }

    public function extension(): string
    {
        return mb_strtolower($this->subido()->getClientOriginalExtension());
    }

    private function subido(): UploadedFile
    {
        $archivo = $this->file('archivo');

        return $archivo instanceof UploadedFile ? $archivo : throw new LogicException('El listado no llegó validado.');
    }
}
