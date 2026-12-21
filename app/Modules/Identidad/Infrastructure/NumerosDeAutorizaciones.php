<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure;

use App\Modules\Identidad\Application\Queries\AutorizacionesQuery;
use App\Shared\Auth\Actor;
use App\Shared\Inicio\NumeroDeInicio;
use App\Shared\Inicio\NumerosDeInicio;

/** A quien puede autorizar algo, cuántos pedidos esperan su respuesta. */
final readonly class NumerosDeAutorizaciones implements NumerosDeInicio
{
    public function __construct(private AutorizacionesQuery $autorizaciones) {}

    public function para(Actor $actor): array
    {
        $esperando = $this->autorizaciones->cuantasEsperan($actor->userId());

        return $esperando === null ? [] : [new NumeroDeInicio('autorizaciones_pendientes', 'Pedidos esperando tu autorización', $esperando, orden: 10)];
    }
}
