<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** En el 04CAM el motor tiene documentación propia: su formulario original, al portador (§6.1, §6.4). */
interface DocumentoDelMotor
{
    /** El número de formulario que identifica al motor. null si el caso no es 04CAM o todavía no se cargó. */
    public function numeroDe(int $casoId): ?string;

    /** El formulario escaneado (`documentos_caso.id`), el último que se subió. null si todavía no está. */
    public function escaneadoDe(int $casoId): ?int;
}
