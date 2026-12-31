<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Qué vehículos ya están dados de baja (§6.4 «solo se compacta un vehículo dado de baja»; D-150, dudas.md DM-13): la
 * baja registral está hecha y el vehículo ya no está a nombre de su titular. En datos: el caso tiene cargado el
 * certificado de baja (04D), el número de trámite (IPV) o el formulario de baja del vehículo o del chasis (04C, 04CAM).
 * Un 08 no cuenta salvo que haya vuelto al circuito de baja (§6.11); un caso anulado o sin identificar, tampoco.
 * El trámite de las piezas ante el ente es otra cosa: lo sabe Tramites.
 */
interface BajaRegistral
{
    /**
     * @param  list<int>  $casoIds
     * @return list<int> de los pedidos, los que están dados de baja
     */
    public function dadosDeBaja(array $casoIds): array;

    /** @return list<int> todos los casos dados de baja, para armar la lista de candidatos a compactar */
    public function todosLosDadosDeBaja(): array;
}
