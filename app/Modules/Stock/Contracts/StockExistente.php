<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * «Si el vendedor manda a desarmar algo que ya está en el depósito, el sistema se lo avisa» (§6.5). Lo lee Órdenes
 * antes de pedir un desarme. «Igual»: la misma pieza del catálogo, de un vehículo del mismo modelo y del mismo año
 * (o hasta `aniosDeDiferencia` de distancia). «Equivalente»: la de otro modelo o año que comparte un código de
 * equivalencia con el vehículo. Solo cuentan las que ya no están puestas en un vehículo y no están reservadas. Solo lectura.
 */
interface StockExistente
{
    /** Cuántas se detallan por pieza: el aviso muestra dónde ir a buscarla, no un inventario. */
    public const int DETALLE_MAXIMO = 5;

    /**
     * @param  list<int>  $piezaIds  piezas puestas en un vehículo
     * @return array<int, array{cantidad: int, piezas: list<PiezaYaEnDeposito>}> por pieza_id; las que no tienen ninguna no vienen
     */
    public function paraPiezas(array $piezaIds, int $aniosDeDiferencia = 0): array;
}
