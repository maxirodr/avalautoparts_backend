<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Resources;

use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Domain\Models\Ubicacion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ubicacion */
final class UbicacionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'tipo' => $this->tipo->value,
            'direccion' => $this->direccion,
            'activo' => $this->activo,
            'orden' => $this->orden,
            'funciones' => array_map(
                fn (FuncionUbicacion $f): string => $f->value,
                app(Ubicaciones::class)->funciones($this->id),
            ),
        ];
    }
}
