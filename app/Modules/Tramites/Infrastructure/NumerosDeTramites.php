<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure;

use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Modules\Tramites\Application\Queries\BandejaDeTramitesQuery;
use App\Modules\Tramites\Contracts\TramitesInicio;
use App\Modules\Tramites\Contracts\TramitesPermiso;
use App\Modules\Tramites\Domain\Enums\ColaDeTramites;
use App\Shared\Auth\Actor;
use App\Shared\Inicio\NumeroDeInicio;
use App\Shared\Inicio\NumerosDeInicio;

/** A quien lleva los trámites, lo que no puede quedar para mañana: los mismos números que ve en su bandeja. */
final readonly class NumerosDeTramites implements NumerosDeInicio
{
    public function __construct(private BandejaDeTramitesQuery $bandeja, private PermisoResolver $permisos) {}

    public function para(Actor $actor): array
    {
        if (! $this->permisos->tiene($actor->userId(), TramitesPermiso::Gestionar)) {
            return [];
        }

        $totales = $this->bandeja->totales();
        $numero = static fn (string $clave, string $nombre, int $valor, int $orden): NumeroDeInicio => new NumeroDeInicio($clave, $nombre, $valor, TramitesInicio::Tramites->value, $orden);

        return [
            $numero('tramites_por_vencer', 'Trámites por vencer', $totales['colas'][ColaDeTramites::PorVencer->value], 40),
            $numero('tramites_por_finalizar', 'Vehículos en el depósito sin finalizar', $totales['colas'][ColaDeTramites::Finalizar->value], 41),
            $numero('reiterativos_por_confirmar', 'Reiterativos por confirmar', $totales['reiterativos'], 42),
        ];
    }
}
