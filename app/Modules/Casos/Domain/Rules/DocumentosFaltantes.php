<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Rules;

use App\Modules\Casos\Domain\Enums\Costo04c;
use App\Modules\Casos\Domain\Enums\TipoCaso;

/**
 * "El sistema muestra cuáles faltan" (§6.1): los tipos de documento que el caso necesita según su tipo y que
 * todavía no tienen ningún archivo. El 04C que llega sin costo no exige factura del proveedor (§6.1, E1-CAS-09).
 */
final class DocumentosFaltantes
{
    public const string FACTURA_PROVEEDOR = 'factura_proveedor';

    /**
     * @param  array<string, list<string>>  $requeridoPara  codigo => tipos de caso
     * @param  list<string>  $cargados  códigos con al menos un documento
     * @return list<string> códigos que faltan, en el orden recibido
     */
    public static function de(array $requeridoPara, ?TipoCaso $tipoCaso, ?Costo04c $costo04c, array $cargados): array
    {
        if ($tipoCaso === null) {
            return [];
        }

        $faltan = [];

        foreach ($requeridoPara as $codigo => $tipos) {
            if (! in_array($tipoCaso->value, $tipos, true) || in_array($codigo, $cargados, true)) {
                continue;
            }

            if ($codigo === self::FACTURA_PROVEEDOR && $tipoCaso === TipoCaso::Baja04c && $costo04c === Costo04c::SinCosto) {
                continue;
            }

            $faltan[] = $codigo;
        }

        return $faltan;
    }
}
