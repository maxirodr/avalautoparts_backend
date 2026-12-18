<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Ports;

/**
 * Normaliza la foto del vehículo (ADR-007 §4): la vuelve a codificar sin metadatos (sin el GPS del celular), corrige
 * la orientación, limita el lado largo y la deja en 3×2 centrada sobre blanco si no lo estaba.
 */
interface ProcesadorFotos
{
    /** @throws FotoIlegible si no es una imagen que se pueda leer */
    public function a3x2(string $contenido, string $mime): FotoProcesada;
}
