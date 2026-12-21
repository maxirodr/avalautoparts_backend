<?php

declare(strict_types=1);

/*
| Los tests que procesan fotos necesitan Imagick (ADR-007). En una máquina de desarrollo sin la extensión se saltean
| con el motivo; en el CI nunca: ahí la falta de Imagick o de HEIC es una falla.
*/

function faltaImagick(): string|false
{
    return ! extension_loaded('imagick') && getenv('CI') === false
        ? 'Esta máquina no tiene la extensión Imagick de PHP; estos tests corren en el CI (ADR-007).'
        : false;
}

function faltaHeic(): string|false
{
    if (($falta = faltaImagick()) !== false) {
        return $falta;
    }

    if (getenv('CI') !== false) {
        return false;
    }

    try {
        fotoDePrueba(60, 40, 'heic');

        return false;
    } catch (ImagickException) {
        return 'El Imagick de esta máquina no puede generar la foto HEIC de prueba; este test corre en el CI (ADR-007).';
    }
}

/** Foto lisa del color y formato pedidos. */
function fotoDePrueba(int $ancho, int $alto, string $formato = 'jpeg', string $color = 'red'): string
{
    $imagen = new Imagick;
    $imagen->newImage($ancho, $alto, $color);
    $imagen->setImageFormat($formato);

    return $imagen->getImageBlob();
}
