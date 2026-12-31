<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Services;

use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;

/** Dónde dice el sistema que está una pieza, en palabras: «Ruta · D-7», «Centro», «en el vehículo». */
final class LugarDePieza
{
    /** @var array<int, string> */
    private array $nombres = [];

    public function __construct(private readonly Ubicaciones $ubicaciones) {}

    public function texto(Pieza $pieza): string
    {
        $estanteria = $pieza->estanteria;
        if ($estanteria instanceof Estanteria) {
            return "{$this->nombre($estanteria->ubicacion_id)} · {$estanteria->nombre}";
        }
        if ($pieza->situacion === SituacionPieza::Puesta) {
            // Del vehículo partido, en cuál de sus partes sigue puesta (§6.4, D-307).
            $parte = $pieza->estructura_id === null ? null : $pieza->estructura?->tipo;

            return $parte === null ? 'En el vehículo' : 'En '.$parte->enDonde();
        }

        return $pieza->ubicacion_id === null ? 'Sin ubicación cargada' : $this->nombre($pieza->ubicacion_id);
    }

    public function nombre(int $ubicacionId): string
    {
        return $this->nombres[$ubicacionId] ??= $this->ubicaciones->porId($ubicacionId)->nombre ?? 'Sin ubicación cargada';
    }

    public function uuid(int $ubicacionId): ?string
    {
        return $this->ubicaciones->porId($ubicacionId)?->uuid;
    }

    /** ¿Está en ese lugar y se puede mover de ahí? En una estantería de ese lugar, o recibida ahí sin estantería. */
    public function estaEn(Pieza $pieza, int $ubicacionId): bool
    {
        return match ($pieza->situacion) {
            SituacionPieza::EnEstanteria => $pieza->estanteria?->ubicacion_id === $ubicacionId,
            SituacionPieza::Desarmada => $pieza->ubicacion_id === $ubicacionId,
            default => false,
        };
    }
}
