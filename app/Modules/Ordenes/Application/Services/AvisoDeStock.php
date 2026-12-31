<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Identidad\Contracts\HechoDeActividad;
use App\Modules\Identidad\Contracts\RegistradorDeActividad;
use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Stock\Contracts\PiezaYaEnDeposito;
use App\Modules\Stock\Contracts\StockExistente;
use App\Shared\Auth\Actor;
use App\Shared\Parametros\Parametros;

/**
 * El aviso de stock existente (§6.5): «si el vendedor manda a desarmar algo que ya está en el depósito, el sistema se
 * lo avisa sin bloquearlo — puede seguir adelante igual, y esa decisión queda registrada para las estadísticas».
 * Qué cuenta como «ya lo tenés» lo dice Stock (igual o equivalente por código); acá se muestra y se deja la huella.
 */
final readonly class AvisoDeStock
{
    public const string ACCION = 'ordenes.aviso_stock_omitido';

    public function __construct(
        private StockExistente $stock,
        private Parametros $parametros,
        private RegistradorDeActividad $actividad,
    ) {}

    /**
     * @param  list<int>  $piezaIds
     * @return array<int, array{cantidad: int, piezas: list<array<string, mixed>>}> por pieza_id; solo las que tienen aviso
     */
    public function para(array $piezaIds): array
    {
        $tolerancia = max(0, $this->parametros->entero(OrdenesParametro::AvisoStockAniosDeDiferencia));

        return array_map(static fn (array $aviso): array => [
            'cantidad' => $aviso['cantidad'],
            'piezas' => array_map(static fn (PiezaYaEnDeposito $p): array => [
                'uuid' => $p->uuid,
                'rp' => $p->rp,
                'oblea' => $p->oblea,
                'vehiculo' => ['marca' => $p->marca, 'modelo' => $p->modelo, 'version' => $p->version, 'anio' => $p->anio],
                'donde' => $p->donde,
                'equivalente' => $p->equivalente,
                'codigo_equivalencia' => $p->codigo,
            ], $aviso['piezas']),
        ], $this->stock->paraPiezas($piezaIds, $tolerancia));
    }

    /** Cuántas iguales o equivalentes hay hoy en un depósito para esa pieza; 0 = no hay aviso. */
    public function cuantas(int $piezaId): int
    {
        return $this->para([$piezaId])[$piezaId]['cantidad'] ?? 0;
    }

    /** La excepción que se resuelve sola (§6.5 «omitir el aviso de stock»): queda en la orden y en el registro de actividad. */
    public function registrarQueSiguioIgual(OrdenDesarme $orden, int $cantidad, Actor $actor): void
    {
        $this->actividad->registrar(new HechoDeActividad(
            accion: self::ACCION,
            descripcion: 'Pidió el desarme con el aviso de stock existente a la vista',
            actor: $actor,
            excepcion: true,
            entidad: 'orden_desarme',
            entidadUuid: $orden->uuid,
            detalle: ['piezas_en_deposito' => $cantidad],
        ));
    }
}
