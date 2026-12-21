<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

/**
 * Lo que Tramites le pide al stock cuando el ente autoriza piezas (§6.3). Lo implementa Stock: así Tramites no
 * depende de Stock, que ya depende de Tramites (arquitectura §2).
 */
interface PiezasDelEnte
{
    /**
     * La pieza del vehículo que le corresponde a ese renglón de la planilla: la que ya estaba cargada, o una nueva si
     * no se había propuesto. Queda con documentación y autorizada; o ya habilitada, si el trámite está finalizado.
     * Que el ente la autorice no dice que esté físicamente: si estaba a confirmar, sigue a confirmar.
     *
     * @param  int|null  $piezaDeLaOblea  la pieza que ya tiene ese número (migrada), si la hay
     * @return int el id de la pieza
     */
    public function autorizar(int $casoId, int $piezaCatalogoId, ?int $piezaDeLaOblea, bool $tramiteFinalizado, ?int $actorId): int;

    /**
     * De esas piezas, qué pieza del catálogo es cada una, solo las de ese vehículo.
     *
     * @param  list<int>  $piezaIds
     * @return array<int, int> pieza_id → pieza_catalogo_id
     */
    public function delVehiculo(int $casoId, array $piezaIds): array;
}
