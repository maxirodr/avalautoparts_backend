<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Http\Requests;

use App\Modules\Importacion\Application\Services\CatalogoImportadores;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SubirPlanillaRequest extends FormRequest
{
    /** Máximo del archivo, en KB: el libro de compras exportado es el más grande que se conoce. */
    public const int MAXIMO_KB = 51200;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $disponibles = array_map(static fn (TipoImportacion $t): string => $t->value, app(CatalogoImportadores::class)->disponibles());

        return [
            'tipo' => ['required', 'string', Rule::in($disponibles)],
            'archivo' => ['required', 'file', 'max:'.self::MAXIMO_KB],
            'ubicacion' => ['nullable', 'uuid'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hoja' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Elegí qué planilla vas a subir.',
            'tipo.in' => 'Esa planilla no se puede importar.',
            'archivo.required' => 'Elegí el archivo.',
            'archivo.max' => 'El archivo es demasiado grande.',
            'desde.date_format' => 'La fecha no es válida.',
        ];
    }
}
