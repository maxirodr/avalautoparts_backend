<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use Illuminate\Foundation\Http\FormRequest;

final class ResolverAutorizacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rechaza = $this->routeIs('*.autorizaciones.rechazar');

        return ['motivo' => [$rechaza ? 'required' : 'nullable', 'string', 'max:'.SolicitudDeAutorizacion::TEXTO_MAX]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['motivo.required' => 'Contá por qué lo rechazás: le llega a quien lo pidió.'];
    }

    public function motivo(): ?string
    {
        $motivo = trim($this->string('motivo')->toString());

        return $motivo === '' ? null : $motivo;
    }
}
