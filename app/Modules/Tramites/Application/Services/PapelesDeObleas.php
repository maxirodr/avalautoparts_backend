<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Tramites\Application\Data\PapelSubido;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\ArchivoNuevo;

/** Los papeles del stock de obleas (§6.3): el comprobante de la compra y la denuncia de la perdida. */
final readonly class PapelesDeObleas
{
    public const string MODULO = 'tramites';

    public function __construct(private AlmacenArchivos $almacen) {}

    /** @return int id del archivo */
    public function guardar(PapelSubido $papel, string $tipo, string $propietarioTipo, string $propietarioUuid, int $actorId): int
    {
        return $this->almacen->guardar(new ArchivoNuevo(
            contenido: $papel->contenido,
            mime: $papel->mime,
            tipo: $tipo,
            propietarioModulo: self::MODULO,
            propietarioTipo: $propietarioTipo,
            propietarioUuid: $propietarioUuid,
            nombreOriginal: $papel->nombre,
            subidoPor: $actorId,
        ))->id;
    }
}
