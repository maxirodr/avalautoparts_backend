<?php

declare(strict_types=1);

namespace App\Shared\Archivos\Fotos;

/**
 * Normaliza toda foto que entra (ADR-007 §4): la vuelve a codificar en JPEG sin metadatos (sin el GPS del celular),
 * derecha y con el lado largo limitado.
 */
interface ProcesadorFotos
{
    /**
     * Sin forzar la proporción: fotos de piezas y de la recepción.
     *
     * @throws FotoIlegible
     */
    public function normalizar(string $contenido, string $mime): FotoProcesada;

    /**
     * Foto del vehículo: en 3×2, recortada con el encuadre elegido o centrada sobre fondo blanco (§6.1).
     *
     * @throws FotoIlegible
     */
    public function a3x2(string $contenido, string $mime, ?Recorte $recorte = null): FotoProcesada;

    /** JPEG de 400 px de lado largo. */
    public function miniatura(string $contenido, string $mime): string;
}
