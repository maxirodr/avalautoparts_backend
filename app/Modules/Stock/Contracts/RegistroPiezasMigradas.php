<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * La usa Importacion: el stock que ya está cargado en el sistema actual (E1-IMP-04) y las piezas sugeridas de los
 * vehículos que ya están en el predio (E1-IMP-05 crit. 2). Escribe dentro de la transacción de quien llama.
 */
interface RegistroPiezasMigradas
{
    /**
     * Da de alta la pieza, en su estantería (creada con el nombre de hoy si el depósito no la tiene). La idempotencia
     * la lleva quien llama (`mapeo_legado`).
     *
     * @throws ReglaDeNegocioException si no se puede cargar (el depósito no guarda autopartes, el caso no existe…)
     */
    public function registrar(PiezaMigrada $pieza, ?int $actorId): int;

    /**
     * Carga como sugeridas las piezas que le corresponden al vehículo según el catálogo, como en la recepción.
     * Idempotente: si el vehículo ya tiene piezas en el stock, no agrega nada. Devuelve cuántas cargó.
     */
    public function cargarSugeridas(int $casoId, ?int $actorId): int;
}
