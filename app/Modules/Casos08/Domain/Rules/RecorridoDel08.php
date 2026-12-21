<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Rules;

use App\Modules\Casos08\Domain\Enums\Camino;
use App\Modules\Casos08\Domain\Enums\TipoImpositivo;

/** De dónde sale cada recorrido del 08 (§6.11). */
final class RecorridoDel08
{
    public const string RECUPERO_ROBO = 'recupero_robo';

    /**
     * El recupero de robo factura siempre: camino largo. En el pago por diferencia, si el vendedor factura también; si
     * no factura, espera; y mientras no se sepa, no hay camino.
     */
    public static function camino(?string $variante, ?bool $llevaFactura, bool $determinada): ?Camino
    {
        if ($variante === self::RECUPERO_ROBO) {
            return Camino::Largo;
        }

        if (! $determinada || $llevaFactura === null) {
            return null;
        }

        return $llevaFactura ? Camino::Largo : Camino::Espera;
    }

    /**
     * Al pasar a nombre de Aval: baja en la de origen y alta en la de Aval, o un cambio si es el mismo ente.
     *
     * @return non-empty-list<TipoImpositivo>
     */
    public static function tramitesDeEntrada(bool $cambiaDeJurisdiccion): array
    {
        return $cambiaDeJurisdiccion ? [TipoImpositivo::Baja, TipoImpositivo::Alta] : [TipoImpositivo::Cambio];
    }

    /** Al transferirse al cliente: baja o cambio, y nada más. El alta del nuevo titular no es de Aval. */
    public static function tramiteDeSalida(bool $cambiaDeJurisdiccion): TipoImpositivo
    {
        return $cambiaDeJurisdiccion ? TipoImpositivo::Baja : TipoImpositivo::Cambio;
    }
}
