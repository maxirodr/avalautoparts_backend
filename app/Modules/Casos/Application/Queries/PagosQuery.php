<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Queries;

use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\Costo04c;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FacturaProveedor;
use App\Modules\Casos\Domain\Models\OrdenPago;
use App\Modules\Casos\Domain\Models\TipoDocumento;
use App\Modules\Casos\Domain\Rules\DocumentosFaltantes;
use Illuminate\Database\Eloquent\Builder;

/** Qué está impago y qué no tiene su factura (§6.1, §12 criterio 7), y las facturas y órdenes de pago. */
final class PagosQuery
{
    /**
     * Los que necesitan factura del proveedor y no la tienen. El 04C que llega sin costo no la necesita.
     *
     * @param  Builder<Caso>  $casos
     * @return Builder<Caso>
     */
    public static function sinFactura(Builder $casos): Builder
    {
        $tipos = TipoDocumento::query()->where('codigo', DocumentosFaltantes::FACTURA_PROVEEDOR)->where('activo', true)->first()->requerido_para ?? [];

        return $casos->whereNotNull('rp')->whereIn('tipo_caso', $tipos)->whereDoesntHave('facturas')
            ->where(static fn (Builder $q): Builder => $q
                ->where('tipo_caso', '!=', TipoCaso::Baja04c->value)
                ->orWhereDoesntHave('compania', static fn (Builder $c): Builder => $c->where('costo_04c', Costo04c::SinCosto->value)));
    }

    /**
     * Lo que la compañía todavía debe facturar, para reclamárselo.
     *
     * @return Builder<Caso>
     */
    public function paraReclamar(string $altaHasta): Builder
    {
        return self::sinFactura(Caso::query())->where('estado', CasoEstado::Activo->value)
            ->whereNotNull('compania_id')->where('fecha_alta', '<=', $altaHasta)
            ->with(['vehiculo', 'compania'])->orderBy('rp');
    }

    /** @return Builder<FacturaProveedor> */
    public function facturas(?string $compania, bool $soloImpagas, ?string $buscar): Builder
    {
        return FacturaProveedor::query()->with(['compania', 'archivo', 'casos.vehiculo', 'ordenes'])
            ->when($compania !== null, static fn (Builder $q): Builder => $q->whereHas('compania', static fn (Builder $c): Builder => $c->where('uuid', $compania)))
            ->when($soloImpagas, static fn (Builder $q): Builder => $q->whereRaw(
                'importe_total > (SELECT COALESCE(SUM(importe_imputado), 0) FROM ordenes_pago_facturas WHERE factura_proveedor_id = facturas_proveedor.id)',
            ))
            ->when($buscar !== null, static fn (Builder $q): Builder => $q->where('numero', 'like', '%'.addcslashes((string) $buscar, '%_\\').'%'))
            ->orderByDesc('fecha')->orderByDesc('id');
    }

    /** @return Builder<OrdenPago> */
    public function ordenes(): Builder
    {
        return OrdenPago::query()->with(['compania', 'archivo', 'facturas.casos.vehiculo'])->orderByDesc('numero');
    }
}
