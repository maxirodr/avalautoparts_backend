<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Application\Actions\UploadDocumentoCasoAction;
use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\ArchivoNuevo;
use App\Shared\Exceptions\ReglaDeNegocioException;

/** La imagen de una factura, de un pago o de un gasto: la ve solo quien puede ver el costo. */
final readonly class ComprobantesDePago
{
    public const string ARCHIVO = 'comprobante_pago';

    public function __construct(private AlmacenArchivos $archivos) {}

    /** @param  'factura_proveedor'|'orden_pago'|'gasto_caso'  $tipo */
    public function guardar(ArchivoSubido $subido, string $tipo, string $uuid, int $actorId): int
    {
        if (! in_array($subido->mime, UploadDocumentoCasoAction::MIMES, true)) {
            throw new ReglaDeNegocioException('documento_formato', 'El comprobante tiene que ser un PDF o una imagen JPG o PNG.');
        }

        return $this->archivos->guardar(new ArchivoNuevo(
            contenido: $subido->contenido,
            mime: $subido->mime,
            tipo: self::ARCHIVO,
            propietarioModulo: 'casos',
            propietarioTipo: $tipo,
            propietarioUuid: $uuid,
            nombreOriginal: $subido->nombreOriginal,
            subidoPor: $actorId,
        ))->id;
    }
}
