<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Resources;

use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un envío al tramitador: qué se avisó, a quién y cuándo (§6.1).
 *
 * @mixin AvisoDestinatario
 */
final class EnvioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $aviso = $this->aviso;

        return [
            'aviso_uuid' => $aviso->uuid,
            'tipo_aviso' => $aviso->tipo,
            'asunto' => $aviso->titulo,
            'cuerpo' => $aviso->cuerpo,
            'sujeto' => $aviso->sujeto_tipo === null ? null : ['tipo' => $aviso->sujeto_tipo, 'uuid' => $aviso->sujeto_uuid],
            'tramitador_id' => $this->tramitador_id,
            'email' => $this->email,
            'estado' => $this->estado->value,
            'error' => $this->error,
            'creado_at' => $this->created_at->toIso8601String(),
            'enviado_at' => $this->enviado_at?->toIso8601String(),
        ];
    }
}
