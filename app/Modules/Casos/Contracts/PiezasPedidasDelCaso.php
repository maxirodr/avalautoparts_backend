<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Las piezas que administración pidió al dar de alta el caso (§6.2: "qué piezas se esperan lo define
 * administración"): las recuperables y las no recuperables que conviene stockear. Las leen Tramites y Stock.
 */
interface PiezasPedidasDelCaso
{
    /** @return list<PiezaPedidaData> */
    public function de(int $casoId): array;
}
