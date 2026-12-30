<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Importacion\Application\Services\CruceDeVentasViejas;
use App\Modules\Importacion\Domain\Enums\EstadoVentaVieja;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Models\VentaSistemaViejo;
use App\Modules\Importacion\Domain\Ports\CierreDeCorrida;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;
use App\Modules\Stock\Contracts\VentasDelSistemaViejo;
use App\Modules\Tramites\Contracts\PiezaDelCatalogoPorNombre;
use Illuminate\Support\Facades\DB;

/**
 * E1-IMP-07: cada venta del listado diario, de un día al siguiente. Una venta nueva se cruza con su pieza y se
 * descuenta sola si cruza con una sola; si no, queda pendiente para resolver a mano. La que ya estaba no se vuelve a
 * descontar. Al cerrar la corrida, las que ya no figuran en el listado devuelven su pieza («Recuperar Venta»).
 */
final class VentasSistemaViejoDestino extends DestinoConMapeoLegado implements CierreDeCorrida
{
    public function __construct(
        MapeoLegadoRepository $mapeo,
        private readonly CruceDeVentasViejas $cruce,
        private readonly VentasDelSistemaViejo $ventas,
        private readonly PiezaDelCatalogoPorNombre $catalogo,
    ) {
        parent::__construct($mapeo);
    }

    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada
    {
        $clave = self::textoRequerido($normalizados, 'clave');
        // Cuatro filas iguales son cuatro ventas: se distinguen por su orden dentro del listado.
        $orden = 1 + VentaSistemaViejo::query()->where('clave', $clave)->where('ultima_importacion_id', $corrida->importacionId)->count();
        $venta = VentaSistemaViejo::query()->where(['clave' => $clave, 'orden' => $orden])->lockForUpdate()->first();

        if ($venta !== null && $venta->estado !== EstadoVentaVieja::Recuperada) {
            $venta->update(['ultima_importacion_id' => $corrida->importacionId]);

            return new EntidadAplicada('ventas_sistema_viejo', $venta->id, self::avisoSiPendiente($venta));
        }

        $pieza = self::textoRequerido($normalizados, 'pieza');
        $venta ??= new VentaSistemaViejo(['clave' => $clave, 'orden' => $orden, 'primera_importacion_id' => $corrida->importacionId]);
        $venta->fill([
            'pieza' => $pieza,
            'pieza_catalogo_id' => $this->catalogo->porNombre($pieza)?->id,
            'rp' => self::entero($normalizados, 'rp'),
            'oblea' => self::texto($normalizados, 'oblea'),
            'ultima_importacion_id' => $corrida->importacionId,
            'pieza_id' => null,
            'resuelta_at' => null,
            'resuelta_por' => null,
        ]);
        self::rechazandoReglas(fn () => $this->cruce->cruzar($venta, $corrida->actorId));
        $venta->save();

        return new EntidadAplicada('ventas_sistema_viejo', $venta->id, self::avisoSiPendiente($venta));
    }

    public function alCerrar(ContextoDeCorrida $corrida): void
    {
        VentaSistemaViejo::query()
            ->where('ultima_importacion_id', '<', $corrida->importacionId)
            ->whereIn('estado', [EstadoVentaVieja::Descontada->value, EstadoVentaVieja::Resuelta->value, EstadoVentaVieja::Pendiente->value])
            ->chunkById(200, function ($ventas) use ($corrida): void {
                foreach ($ventas as $venta) {
                    DB::transaction(function () use ($venta, $corrida): void {
                        if ($venta->pieza_id !== null && $venta->estado->descontoPieza()) {
                            $this->ventas->devolver($venta->pieza_id, $corrida->actorId);
                        }

                        $venta->update(['estado' => EstadoVentaVieja::Recuperada, 'motivo' => null]);
                    });
                }
            });
    }

    /** @return list<Motivo> */
    private static function avisoSiPendiente(VentaSistemaViejo $venta): array
    {
        return $venta->estado === EstadoVentaVieja::Pendiente && $venta->motivo !== null
            ? [new Motivo("venta_{$venta->motivo->value}", $venta->motivo->texto().' Quedó en la lista para resolver a mano.')]
            : [];
    }
}
