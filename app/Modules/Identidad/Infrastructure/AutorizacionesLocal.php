<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure;

use App\Modules\Identidad\Application\Actions\SolicitarAutorizacionAction;
use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\ResultadoDeSolicitud;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;

final readonly class AutorizacionesLocal implements Autorizaciones
{
    public function __construct(private SolicitarAutorizacionAction $solicitar) {}

    public function solicitar(SolicitudDeAutorizacion $solicitud): ResultadoDeSolicitud
    {
        return $this->solicitar->execute($solicitud);
    }

    public function pendienteDe(string $tipo, string $sujetoTipo, int $sujetoId): ?string
    {
        return $this->solicitar->pendiente($tipo, $sujetoTipo, $sujetoId)?->uuid;
    }
}
