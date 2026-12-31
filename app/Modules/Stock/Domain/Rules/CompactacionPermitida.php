<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Rules;

use App\Modules\Stock\Domain\Enums\ViaCompactacion;

/**
 * Las reglas de la compactación (§6.4, D-150, D-308), sin base ni framework. Valen se muestren o no en la pantalla:
 * solo se compacta un vehículo dado de baja; el trámite de las piezas sin finalizar, las piezas que siguen puestas y
 * están señadas o comprometidas y las órdenes abiertas piden la autorización de un superior («nunca se compacta algo
 * que un cliente ya pagó»); compactar directo, o con piezas todavía puestas, pide confirmación y motivo.
 */
final class CompactacionPermitida
{
    public const string TRAMITE = 'tramite_sin_finalizar';

    public const string COMPROMETIDAS = 'piezas_comprometidas';

    public const string ORDENES = 'ordenes_abiertas';

    /**
     * Lo que hace falta que autorice un superior; vacío si se puede marcar sin más.
     *
     * @return array<string, string> la clave del pendiente y cómo se le dice a la persona
     */
    public static function pendientes(bool $tramiteFinalizado, int $piezasComprometidas, int $ordenesAbiertas): array
    {
        return array_filter([
            self::TRAMITE => $tramiteFinalizado ? null : 'El trámite de las piezas no está finalizado.',
            self::COMPROMETIDAS => match ($piezasComprometidas) {
                0 => null,
                1 => 'Tiene 1 pieza puesta que está señada, comprometida o vendida.',
                default => "Tiene {$piezasComprometidas} piezas puestas que están señadas, comprometidas o vendidas.",
            },
            self::ORDENES => match ($ordenesAbiertas) {
                0 => null,
                1 => 'Tiene 1 orden de desarme abierta.',
                default => "Tiene {$ordenesAbiertas} órdenes de desarme abiertas.",
            },
        ], static fn (?string $texto): bool => $texto !== null);
    }

    /** Compactar no tiene vuelta atrás: directo desde el patio o con piezas todavía puestas, se confirma y se explica. */
    public static function exigeConfirmacionYMotivo(ViaCompactacion $via, int $piezasPuestas): bool
    {
        return $via->esDirecta() || $piezasPuestas > 0;
    }
}
