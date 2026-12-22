<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

use App\Modules\Identidad\Application\Queries\AutorizacionesQuery;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Http\FormRequest;

final class ResolverAutorizacionRequest extends FormRequest
{
    /** Quien no puede ver el pedido recibe lo mismo que si no existiera (seguridad.md §3), antes de validar nada. */
    public function authorize(AutorizacionesQuery $autorizaciones): bool
    {
        $autorizacion = $this->route('autorizacion');

        if (! $autorizacion instanceof Autorizacion || ! $autorizaciones->puedeVer($autorizacion, (int) $this->user()?->getAuthIdentifier())) {
            throw (new ModelNotFoundException)->setModel(Autorizacion::class);
        }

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
