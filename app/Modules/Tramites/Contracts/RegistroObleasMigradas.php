<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * La usa Importacion (E1-IMP-04 crit. 2 y E1-IMP-07 crit. 2): las obleas del stock del sistema actual. La grafía
 * original se conserva y la comparación es sin ceros a la izquierda (8, 10 dígitos y sin ceros son la misma oblea).
 */
interface RegistroObleasMigradas
{
    /**
     * Asigna a la pieza la oblea tal como venía, con origen migración. Idempotente: si ya es de esa pieza, no hace nada.
     *
     * @throws ReglaDeNegocioException `oblea_invalida` si no es un número de oblea; `oblea_de_otra_pieza` si la misma
     *                                 oblea (sin ceros) ya es de otra pieza: el conflicto no se carga, decide el cliente
     */
    public function asignar(int $piezaId, string $numeroLeido, ?int $actorId): void;

    /** La pieza que tiene hoy esa oblea, comparada sin ceros a la izquierda; null si no la tiene ninguna. */
    public function piezaDeLaOblea(string $numeroLeido): ?int;
}
