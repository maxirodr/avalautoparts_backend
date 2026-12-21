<?php

declare(strict_types=1);

namespace App\Shared\Archivos\Fotos;

use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\Archivo;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/** La miniatura de 400 px, en segundo plano (ADR-007 §4). Hasta que existe, se muestra la foto entera. */
final class GenerarMiniatura implements ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;

    public const string COLA = 'archivos';

    public function __construct(private readonly int $archivoId)
    {
        $this->onQueue(self::COLA);
    }

    public function handle(AlmacenArchivos $almacen, ProcesadorFotos $procesador): void
    {
        $archivo = Archivo::query()->find($this->archivoId);

        if ($archivo === null || $archivo->thumbnail_ruta !== null || ! $archivo->esImagen()) {
            return;
        }

        $almacen->guardarMiniatura($archivo, $procesador->miniatura($almacen->contenido($archivo), $archivo->mime));
    }
}
