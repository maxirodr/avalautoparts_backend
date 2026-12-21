<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Domain\Models\Caso;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\Archivo;
use App\Shared\Archivos\ArchivoNuevo;
use App\Shared\Archivos\Fotos\FotoProcesada;
use App\Shared\Archivos\Fotos\GenerarMiniatura;
use Illuminate\Contracts\Bus\Dispatcher;

/** Guarda las dos versiones de la foto del vehículo: la original y la 3×2 que se muestra y se manda al ente. */
final readonly class FotosDelVehiculo
{
    public const string ORIGINAL = 'foto_vehiculo_original';

    public const string VERSION_3X2 = 'foto_vehiculo';

    public function __construct(
        private AlmacenArchivos $almacen,
        private Dispatcher $cola,
    ) {}

    public function guardarOriginal(Caso $caso, ArchivoSubido $subido, FotoProcesada $procesada, ?int $subidoPor): Archivo
    {
        return $this->almacen->guardar(new ArchivoNuevo(
            contenido: $subido->contenido,
            mime: $subido->mime,
            tipo: self::ORIGINAL,
            propietarioModulo: 'casos',
            propietarioTipo: 'caso',
            propietarioUuid: $caso->uuid,
            nombreOriginal: $subido->nombreOriginal,
            subidoPor: $subidoPor,
            ancho: $procesada->anchoOriginal,
            alto: $procesada->altoOriginal,
        ));
    }

    public function guardarVersion3x2(Caso $caso, Archivo $original, FotoProcesada $procesada, ?int $subidoPor): Archivo
    {
        $archivo = $this->almacen->guardar(new ArchivoNuevo(
            contenido: $procesada->contenido,
            mime: $procesada->mime,
            tipo: self::VERSION_3X2,
            propietarioModulo: 'casos',
            propietarioTipo: 'caso',
            propietarioUuid: $caso->uuid,
            subidoPor: $subidoPor,
            ancho: $procesada->ancho,
            alto: $procesada->alto,
            derivadoDeId: $original->id,
        ));

        $this->cola->dispatch(new GenerarMiniatura($archivo->id));

        return $archivo;
    }
}
