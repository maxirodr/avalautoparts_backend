<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Resources;

use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PlantillaAviso */
final class PlantillaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'tipo_aviso' => $this->tipo_aviso,
            'nombre' => $this->nombre,
            'destinatario' => $this->destinatario,
            'canal' => $this->canal->value,
            'asunto' => $this->asunto,
            'cuerpo' => $this->cuerpo,
            'activo' => $this->activo,
        ];
    }
}
