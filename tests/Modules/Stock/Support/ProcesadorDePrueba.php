<?php

declare(strict_types=1);

namespace Tests\Modules\Stock\Support;

use App\Shared\Archivos\Fotos\FotoProcesada;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Archivos\Fotos\Recorte;
use LogicException;

/** Procesa las fotos sin Imagick: las máquinas de desarrollo no siempre lo tienen (ADR-007). */
final class ProcesadorDePrueba implements ProcesadorFotos
{
    public function normalizar(string $contenido, string $mime): FotoProcesada
    {
        return new FotoProcesada('n:'.sha1($contenido), 'image/jpeg', 800, 600, 800, 600);
    }

    public function a3x2(string $contenido, string $mime, ?Recorte $recorte = null): FotoProcesada
    {
        throw new LogicException('La foto de un faltante no se recorta.');
    }

    public function miniatura(string $contenido, string $mime): string
    {
        return 'mini:'.$contenido;
    }
}
