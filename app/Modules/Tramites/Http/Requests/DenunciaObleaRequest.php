<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests;

use App\Modules\Tramites\Application\Data\PapelSubido;
use App\Modules\Tramites\Http\Requests\Concerns\ConPapel;
use Illuminate\Foundation\Http\FormRequest;
use LogicException;

final class DenunciaObleaRequest extends FormRequest
{
    use ConPapel;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['archivo' => ['required', ...$this->reglasDelPapel()]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['archivo.required' => 'Adjuntá la denuncia.'];
    }

    public function denuncia(): PapelSubido
    {
        return $this->papel() ?? throw new LogicException('La denuncia no llegó validada.');
    }
}
