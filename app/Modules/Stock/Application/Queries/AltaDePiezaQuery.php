<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Contracts\PiezasPedidasDelCaso;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Modules\Tramites\Contracts\TipoVehiculo;

/**
 * Lo que necesita la pantalla del alta (§6.4): el vehículo que se eligió por su RP, las piezas del catálogo que le
 * corresponden —con cuáles llevan documentación para ese vehículo y cuántas ya tiene en el stock— y la escala de estado.
 */
final readonly class AltaDePiezaQuery
{
    public function __construct(
        private CatalogoPiezas $catalogo,
        private PiezasPedidasDelCaso $pedidas,
    ) {}

    /** @return array<string, mixed> */
    public function opciones(CasoResumen $caso): array
    {
        $recuperables = [];
        foreach ($this->pedidas->de($caso->id) as $pedida) {
            /** @var PiezaPedidaData $pedida */
            $recuperables[$pedida->piezaCatalogoUuid] = ($recuperables[$pedida->piezaCatalogoUuid] ?? false) || $pedida->recuperable;
        }
        $enStock = Pieza::query()->where('caso_id', $caso->id)->where('confirmacion', '!=', ConfirmacionPieza::Descartada)
            ->selectRaw('pieza_catalogo_id, COUNT(*) as n')->groupBy('pieza_catalogo_id')->pluck('n', 'pieza_catalogo_id');

        return [
            'caso_uuid' => $caso->uuid,
            'rp' => $caso->rp,
            'vehiculo' => trim(implode(' ', array_filter([$caso->marca, $caso->modelo, $caso->anio === null ? null : (string) $caso->anio]))),
            'piezas' => array_map(static fn (PiezaCatalogoData $pieza): array => [
                'uuid' => $pieza->uuid,
                'nombre' => $pieza->descripcion,
                'codigo' => $pieza->codigoOficial,
                'con_documentacion' => $recuperables[$pieza->uuid] ?? false,
                'en_stock' => (int) ($enStock[$pieza->id] ?? 0),
            ], $this->delCatalogo($caso->tipoVehiculo)),
            'estados' => array_map(static fn (EstadoConservacion $estado): array => ['valor' => $estado->value, 'etiqueta' => $estado->etiquetaInicial()], EstadoConservacion::cases()),
        ];
    }

    /**
     * Las del tipo de vehículo; si el caso no lo tiene cargado, las de los tres.
     *
     * @return list<PiezaCatalogoData>
     */
    private function delCatalogo(?string $tipoVehiculo): array
    {
        $tipo = $tipoVehiculo === null ? null : TipoVehiculo::tryFrom($tipoVehiculo);
        $piezas = [];
        foreach ($tipo === null ? TipoVehiculo::cases() : [$tipo] as $uno) {
            foreach ($this->catalogo->paraTipoVehiculo($uno) as $pieza) {
                $piezas[$pieza->uuid] = $pieza;
            }
        }

        return array_values($piezas);
    }
}
