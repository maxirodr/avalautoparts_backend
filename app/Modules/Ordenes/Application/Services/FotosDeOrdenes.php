<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\ArchivoNuevo;
use App\Shared\Archivos\Fotos\GenerarMiniatura;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\UploadedFile;

/** Las fotos del módulo: la que manda el buscador en la consulta y la del rechazo. Se guardan como las de una pieza. */
final readonly class FotosDeOrdenes
{
    public const string MODULO = 'ordenes';

    public function __construct(
        private ProcesadorFotos $procesador,
        private AlmacenArchivos $almacen,
        private Dispatcher $cola,
    ) {}

    public function guardar(UploadedFile $foto, string $tipo, string $propietarioTipo, string $propietarioUuid, ?int $actorId): int
    {
        $procesada = $this->procesador->normalizar((string) $foto->get(), (string) $foto->getMimeType());

        $archivo = $this->almacen->guardar(new ArchivoNuevo(
            contenido: $procesada->contenido,
            mime: $procesada->mime,
            tipo: $tipo,
            propietarioModulo: self::MODULO,
            propietarioTipo: $propietarioTipo,
            propietarioUuid: $propietarioUuid,
            subidoPor: $actorId,
            ancho: $procesada->ancho,
            alto: $procesada->alto,
        ));
        $this->cola->dispatch(new GenerarMiniatura($archivo->id));

        return $archivo->id;
    }
}
