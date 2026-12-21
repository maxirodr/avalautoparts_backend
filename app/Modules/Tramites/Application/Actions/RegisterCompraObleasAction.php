<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Data\PapelSubido;
use App\Modules\Tramites\Application\Services\PapelesDeObleas;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\CompraObleas;
use App\Shared\Auth\Actor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Se compraron obleas al ente (§6.3): cuántas y de qué tipo. Los números se cargan cuando llegan. */
final readonly class RegisterCompraObleasAction
{
    public function __construct(private PapelesDeObleas $papeles) {}

    public function execute(TipoOblea $tipo, int $cantidad, CarbonImmutable $fecha, ?string $observacion, ?PapelSubido $comprobante, Actor $actor): CompraObleas
    {
        return DB::transaction(function () use ($tipo, $cantidad, $fecha, $observacion, $comprobante, $actor): CompraObleas {
            $compra = CompraObleas::query()->create([
                'tipo' => $tipo,
                'cantidad_comprada' => $cantidad,
                'comprada_el' => $fecha,
                'observacion' => $observacion,
                'created_by' => $actor->userId(),
                'updated_by' => $actor->userId(),
            ]);

            if ($comprobante !== null) {
                $compra->update(['archivo_id' => $this->papeles->guardar($comprobante, 'comprobante_obleas', 'compra_obleas', $compra->uuid, $actor->userId())]);
            }

            return $compra;
        });
    }
}
