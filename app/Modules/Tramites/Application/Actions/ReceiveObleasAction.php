<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Domain\Models\CompraObleas;
use App\Modules\Tramites\Domain\Obleas\ObleasQueLlegaron;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Exceptions\RequiereConfirmacion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Llegaron obleas de una compra, con el número de cada una (§6.3). Entran todas o ninguna: si un número ya está
 * cargado, se avisa cuál. Pueden llegar en varias veces.
 */
final readonly class ReceiveObleasAction
{
    public function __construct(private MovimientosDeObleas $obleas) {}

    /** @param  list<string>|array{desde: string, hasta: string}  $llegaron  uno por uno, o la primera y la última */
    public function execute(string $compraUuid, array $llegaron, CarbonImmutable $fecha, bool $confirmaDeMas, Actor $actor): CompraObleas
    {
        return DB::transaction(function () use ($compraUuid, $llegaron, $fecha, $confirmaDeMas, $actor): CompraObleas {
            $compra = CompraObleas::query()->where('uuid', $compraUuid)->lockForUpdate()->firstOrFail();
            if ($fecha->lessThan($compra->comprada_el)) {
                throw new ReglaDeNegocioException('fecha_invalida', 'No pueden haber llegado antes de comprarlas.');
            }

            $numeros = isset($llegaron['desde'], $llegaron['hasta'])
                ? ObleasQueLlegaron::delRango($llegaron['desde'], $llegaron['hasta'], $compra->tipo)
                : ObleasQueLlegaron::deLaLista(array_values($llegaron), $compra->tipo);
            $total = (int) $compra->cantidad_llegada + count($numeros);

            // Primero lo que no tiene vuelta: repetir por error la misma carga no tiene que preguntar por la cantidad.
            $this->obleas->controlarQueSeanNuevas($numeros);
            if ($total > $compra->cantidad_comprada && ! $confirmaDeMas) {
                throw new RequiereConfirmacion('llegan_mas_obleas', "Con estas serían {$total} y se compraron {$compra->cantidad_comprada}. ¿Las cargamos igual?");
            }

            $this->obleas->entraronAlStock($numeros, $compra->tipo, $compra->id, $actor->userId());
            $compra->update(['cantidad_llegada' => $total, 'llegada_el' => $fecha, 'updated_by' => $actor->userId()]);

            return $compra;
        });
    }
}
