<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * La usa Importacion (E1-IMP-03): da de alta los casos del sistema actual **con su RP tal cual** (ningún RP migrado
 * se renumera, crit. 3). No publica `CasoRegistrado`: un caso migrado no avisa a nadie ni abre un trámite nuevo;
 * su trámite lo carga Importacion en el estado en que está, con el Contract de Tramites.
 */
interface RegistroCasosMigrados
{
    /**
     * Idempotente por RP: si ya hay un caso con ese RP devuelve su id sin tocarlo (`creado = false`).
     * Deja la secuencia del RP por encima del migrado, para que un alta nueva nunca choque con él.
     *
     * @throws ReglaDeNegocioException si la fila no se puede cargar (dominio inválido, 08 sin variante, compañía inexistente…)
     */
    public function registrar(CasoMigrado $caso, ?int $actorId): CasoMigradoRegistrado;
}
