<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

/**
 * La usa Importacion (E1-IMP-03 crit. 1): los casos a mitad de trámite pasan **con el estado en el que están** y se
 * terminan en el sistema nuevo. Estados: `armando`, `enviado` o `finalizado` (modelo-datos §16.1: sale de `recupero`).
 */
interface RegistroTramitesMigrados
{
    public const string ARMANDO = 'armando';

    public const string ENVIADO = 'enviado';

    public const string FINALIZADO = 'finalizado';

    /**
     * Abre el trámite del caso migrado en ese estado, sin avisar a nadie. Idempotente por caso: si ya tiene trámite,
     * devuelve su id sin tocarlo. Devuelve null si ese tipo de caso no lleva trámite (como en el alta normal).
     *
     * @param  string|null  $desde  AAAA-MM-DD: desde cuándo está en ese estado, si el sistema actual lo sabe
     */
    public function registrar(int $casoId, string $tipoCaso, string $estado, ?string $desde, ?int $actorId): ?int;
}
