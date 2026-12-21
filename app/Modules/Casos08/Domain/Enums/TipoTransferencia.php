<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** Las transferencias del 08 (§6.11), cada una con su título. */
enum TipoTransferencia: string
{
    case AAval = 'a_aval';
    case ACliente = 'a_cliente';
    case DirectaComprador = 'directa_comprador';

    public function etiqueta(): string
    {
        return match ($this) {
            self::AAval => 'A nombre de Aval',
            self::ACliente => 'A nombre del cliente',
            self::DirectaComprador => 'Directa al comprador',
        };
    }
}
