<?php

declare(strict_types=1);

namespace App\Shared\Archivos\Fotos;

use Imagick;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\Exceptions\RuntimeException as ImagenException;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use RuntimeException;

/** ADR-007 §4: intervention/image con Imagick, que es el que abre las fotos HEIC del iPhone (libheif). */
final class ProcesadorFotosImagick implements ProcesadorFotos
{
    private const int LADO_LARGO = 1600;

    private const int LADO_LARGO_MINIATURA = 400;

    private const int CALIDAD = 82;

    private const string MIME = 'image/jpeg';

    private const string BLANCO = 'ffffff';

    public function normalizar(string $contenido, string $mime): FotoProcesada
    {
        $foto = $this->leer($contenido, $mime);
        [$ancho, $alto] = [$foto->width(), $foto->height()];
        $jpeg = $this->jpeg($foto->scaleDown(self::LADO_LARGO, self::LADO_LARGO));

        return new FotoProcesada($jpeg, self::MIME, $foto->width(), $foto->height(), $ancho, $alto);
    }

    public function a3x2(string $contenido, string $mime, ?Recorte $recorte = null): FotoProcesada
    {
        $foto = $this->leer($contenido, $mime);
        [$ancho, $alto] = [$foto->width(), $foto->height()];

        if ($recorte !== null) {
            if (! $recorte->entraEn($ancho, $alto)) {
                throw FotoIlegible::recorteAfuera();
            }
            $foto->crop($recorte->ancho, $recorte->alto, $recorte->x, $recorte->y);
        }

        $encuadre = Encuadre3x2::para($foto->width(), $foto->height(), self::LADO_LARGO);
        $foto->resize($encuadre->fotoAncho, $encuadre->fotoAlto);
        if ($encuadre->rellena()) {
            $foto->resizeCanvas($encuadre->lienzoAncho, $encuadre->lienzoAlto, self::BLANCO, 'center');
        }

        return new FotoProcesada($this->jpeg($foto), self::MIME, $encuadre->lienzoAncho, $encuadre->lienzoAlto, $ancho, $alto);
    }

    public function miniatura(string $contenido, string $mime): string
    {
        return $this->jpeg($this->leer($contenido, $mime)->scaleDown(self::LADO_LARGO_MINIATURA, self::LADO_LARGO_MINIATURA));
    }

    private function leer(string $contenido, string $mime): ImageInterface
    {
        $this->exigirSoporte($mime);

        try {
            // `autoOrientation` endereza según el EXIF y `strip` borra los metadatos al codificar (el GPS del celular).
            return (new ImageManager(new Driver, autoOrientation: true, decodeAnimation: false, blendingColor: self::BLANCO, strip: true))
                ->read($contenido);
        } catch (ImagenException) {
            throw FotoIlegible::noEsImagen();
        }
    }

    private function jpeg(ImageInterface $foto): string
    {
        return $foto->toJpeg(quality: self::CALIDAD)->toString();
    }

    /** Un servidor sin Imagick o sin HEIC está mal instalado: es un error nuestro, no de la foto de quien la sube. */
    private function exigirSoporte(string $mime): void
    {
        if (! extension_loaded('imagick')) {
            throw new RuntimeException('Falta la extensión Imagick de PHP para procesar fotos (ADR-007).');
        }

        if (str_starts_with($mime, 'image/hei') && Imagick::queryFormats('HEIC') === []) {
            throw new RuntimeException('Imagick está instalado sin soporte HEIC (libheif), que necesitan las fotos de iPhone (ADR-007).');
        }
    }
}
