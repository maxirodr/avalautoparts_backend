<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Resources;

use App\Modules\Avisos\Domain\Enums\EstadoDestinatario;
use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AvisoDestinatario */
final class AvisoDeBandejaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $aviso = $this->aviso;

        return [
            'uuid' => $aviso->uuid,
            'tipo' => $aviso->tipo,
            'titulo' => $aviso->titulo,
            'cuerpo' => $aviso->cuerpo,
            'sujeto' => $aviso->sujeto_tipo === null ? null : ['tipo' => $aviso->sujeto_tipo, 'uuid' => $aviso->sujeto_uuid],
            'leido' => $this->estado === EstadoDestinatario::Leido,
            'leido_at' => $this->leido_at?->toIso8601String(),
            'created_at' => $aviso->created_at->toIso8601String(),
        ];
    }
}
