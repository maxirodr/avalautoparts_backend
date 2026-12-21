<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Avisos\Contracts\AvisadorDeTramitadores;
use App\Modules\Avisos\Contracts\AvisoParaTramitadores;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Application\Queries\PagosQuery;
use App\Modules\Casos\Domain\Models\Caso;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;

/**
 * Le reclama a cada compañía las facturas que faltan (§6.9, §9), en un solo correo con todos los vehículos. A quién le
 * llega lo configura el cliente como cualquier otro aviso a los tramitadores, y ahí queda registrado cada reclamo.
 */
final readonly class ReclamarFacturasAction
{
    public const string TIPO = 'factura_faltante';

    public function __construct(
        private PagosQuery $pagos,
        private AvisadorDeTramitadores $avisador,
    ) {}

    /**
     * @param  int  $cadaDias  días sin factura desde el alta para reclamar, y cada cuántos se insiste
     * @return int compañías a las que se les reclamó
     */
    public function execute(int $cadaDias): int
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->startOfDay();
        $vuelta = intdiv((int) CarbonImmutable::parse('2026-01-01', CalendarioHabil::ZONA_HORARIA)->diffInDays($hoy), $cadaDias);
        $reclamos = 0;

        foreach ($this->pagos->paraReclamar($hoy->subDays($cadaDias)->toDateString())->get()->groupBy('compania_id') as $companiaId => $casos) {
            $compania = $casos->first()?->compania;

            if ($compania === null) {
                continue;
            }

            $enviado = $this->avisador->avisarATramitadores(new AvisoParaTramitadores(
                (int) $companiaId,
                self::TIPO,
                [
                    'cantidad' => $casos->count(),
                    'vehiculos' => $casos->map(static fn (Caso $c): string => trim("RP {$c->rp} {$c->vehiculo?->dominio}"))->implode(', '),
                ],
                self::TIPO.":{$compania->uuid}:{$cadaDias}:{$vuelta}",
                new SujetoDelAviso('compania', $compania->uuid),
            ));
            $reclamos += $enviado === null ? 0 : 1;
        }

        return $reclamos;
    }
}
