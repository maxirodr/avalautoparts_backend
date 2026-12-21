<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Controllers;

use App\Modules\Casos\Application\Queries\BandejaDeCasosQuery;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FacturaProveedor;
use App\Modules\Casos\Http\Requests\FiltrosDeBandejaRequest;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Etiquetas\EtiquetasEstado;
use App\Shared\Planillas\Planilla;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * El listado de vehículos con su plata, en Excel y con los mismos filtros que la bandeja: qué está impago y qué no
 * tiene factura (§12 criterio 7), con dominio y certificado de baja como los pide el libro de compras.
 */
final readonly class ExportarCasosController
{
    private const array ENCABEZADOS = [
        'RP', 'Dominio', 'Vehículo', 'Tipo de caso', 'Compañía', 'Certificado de baja', 'Costo', 'Costo en dólares', 'Estado de pago', 'Fecha de pago', 'Facturas', 'Factura cargada',
    ];

    public function __construct(
        private BandejaDeCasosQuery $bandeja,
        private EtiquetasEstado $etiquetas,
    ) {}

    public function __invoke(FiltrosDeBandejaRequest $request, Planilla $planilla): StreamedResponse
    {
        $filtros = $request->filtros();
        $archivo = 'vehiculos-'.CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->format('Y-m-d-His').'.xlsx';

        return new StreamedResponse(fn () => $planilla->escribir('php://output', self::ENCABEZADOS, $this->filas($filtros)), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$archivo.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * @param  array{estado: list<string>, movimiento: list<string>, tipo_caso: list<string>, estado_pago: list<string>, compania: string|null, complicado: bool|null, sin_factura: bool, buscar: string|null}  $filtros
     * @return iterable<list<string|int|float|null>>
     */
    private function filas(array $filtros): iterable
    {
        foreach ($this->bandeja->consulta($filtros)->with(['facturas', 'formularios'])->lazy(500) as $caso) {
            /** @var Caso $caso */
            $v = $caso->vehiculo;

            yield [
                $caso->rp,
                $v?->dominio,
                trim("{$v?->marca?->nombre} {$v?->modelo?->nombre} {$v?->submodelo} {$v?->anio}"),
                $caso->tipo_caso?->etiqueta(),
                $caso->compania?->razon_social,
                $caso->formularios->pluck('numero_certificado_baja')->filter()->implode(', '),
                $caso->costo === null ? null : $caso->costo / 100,
                $caso->costo_usd === null ? null : $caso->costo_usd / 100,
                $this->etiquetas->de($caso->estado_pago)['etiqueta'],
                $caso->fecha_pago_unidad?->format('d/m/Y'),
                $caso->facturas->map(static fn (FacturaProveedor $f): string => "{$f->tipo_comprobante} {$f->numero}")->implode(', '),
                $caso->facturas->isEmpty() ? 'No' : 'Sí',
            ];
        }
    }
}
