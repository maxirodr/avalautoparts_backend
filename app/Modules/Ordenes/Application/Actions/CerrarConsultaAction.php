<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use Carbon\CarbonImmutable;

/** El vendedor da por terminada la consulta sin pedir el desarme (el cliente no la quiso). Cerrarla dos veces no hace nada. */
final readonly class CerrarConsultaAction
{
    public function execute(ConsultaBuscador $consulta): ConsultaBuscador
    {
        if ($consulta->estado !== EstadoConsulta::Cerrada) {
            $consulta->forceFill(['estado' => EstadoConsulta::Cerrada, 'cerrada_at' => CarbonImmutable::now()])->save();
        }

        return $consulta;
    }
}
