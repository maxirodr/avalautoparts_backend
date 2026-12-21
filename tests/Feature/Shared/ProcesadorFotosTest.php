<?php

declare(strict_types=1);

use App\Shared\Archivos\Fotos\FotoIlegible;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Archivos\Fotos\Recorte;

/** @return array{int, int, int} color RGB del punto */
function colorEn(string $jpeg, int $x, int $y): array
{
    $imagen = new Imagick;
    $imagen->readImageBlob($jpeg);
    $c = $imagen->getImagePixelColor($x, $y)->getColor();

    return [$c['r'], $c['g'], $c['b']];
}

it('las fotos que ya están en 3×2 quedan con su medida', function (int $ancho, int $alto): void {
    $foto = app(ProcesadorFotos::class)->a3x2(fotoDePrueba($ancho, $alto), 'image/jpeg');

    expect([$foto->ancho, $foto->alto, $foto->mime])->toBe([$ancho, $alto, 'image/jpeg'])
        ->and(getimagesizefromstring($foto->contenido))->toMatchArray([$ancho, $alto]);
})->with([[1149, 766], [1570, 1047]])->skip(faltaImagick(...));

it('una vertical queda centrada sobre blanco a los costados', function (): void {
    $foto = app(ProcesadorFotos::class)->a3x2(fotoDePrueba(766, 1149), 'image/jpeg');

    expect($foto->ancho / $foto->alto)->toEqualWithDelta(1.5, 0.01)
        ->and(min(colorEn($foto->contenido, 5, 500)))->toBeGreaterThan(245)
        ->and(colorEn($foto->contenido, intdiv($foto->ancho, 2), 500)[1])->toBeLessThan(20);
})->skip(faltaImagick(...));

it('una más apaisada que 3×2 queda con blanco arriba y abajo', function (): void {
    $foto = app(ProcesadorFotos::class)->a3x2(fotoDePrueba(1600, 800), 'image/jpeg');

    expect($foto->ancho / $foto->alto)->toEqualWithDelta(1.5, 0.01)
        ->and(min(colorEn($foto->contenido, 800, 5)))->toBeGreaterThan(245);
})->skip(faltaImagick(...));

it('con el encuadre elegido no agrega blanco, y uno que se sale de la foto se rechaza', function (): void {
    $procesador = app(ProcesadorFotos::class);
    $foto = $procesador->a3x2(fotoDePrueba(766, 1149), 'image/jpeg', new Recorte(0, 100, 750, 500));

    expect([$foto->ancho, $foto->alto])->toBe([750, 500])
        ->and(colorEn($foto->contenido, 5, 250)[1])->toBeLessThan(20)
        ->and(fn () => $procesador->a3x2(fotoDePrueba(766, 1149), 'image/jpeg', new Recorte(700, 0, 750, 500)))->toThrow(FotoIlegible::class, 'se sale de la foto');
})->skip(faltaImagick(...));

it('baja el peso de una foto grande y le saca los metadatos', function (): void {
    $grande = new Imagick;
    $grande->newPseudoImage(4500, 3000, 'plasma:fractal');
    $grande->setImageFormat('jpeg');
    $grande->setImageCompressionQuality(98);
    $grande->commentImage('GPS-E2E-SECRETO');
    $original = $grande->getImageBlob();
    expect($original)->toContain('GPS-E2E-SECRETO');

    $foto = app(ProcesadorFotos::class)->a3x2($original, 'image/jpeg');

    expect([$foto->ancho, $foto->anchoOriginal])->toBe([1600, 4500])
        ->and(strlen($foto->contenido))->toBeLessThan((int) (strlen($original) / 3))
        ->and($foto->contenido)->not->toContain('GPS-E2E-SECRETO');
})->skip(faltaImagick(...));

it('endereza la foto que el celular guardó girada', function (): void {
    // JPEG con el dato EXIF Orientation = 6 (girada 90°).
    $exif = "Exif\0\0MM\0\x2A\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
    $jpeg = fotoDePrueba(600, 400);
    $girada = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

    $foto = app(ProcesadorFotos::class)->normalizar($girada, 'image/jpeg');

    expect([$foto->ancho, $foto->alto])->toBe([400, 600]);
})->skip(faltaImagick(...));

it('la foto HEIC del iPhone entra igual que las demás y sale en JPEG', function (): void {
    $heic = fotoDePrueba(1200, 800, 'heic');
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($heic);
    expect($mime)->toStartWith('image/hei');

    $foto = app(ProcesadorFotos::class)->a3x2($heic, $mime);

    expect([$foto->ancho, $foto->alto])->toBe([1200, 800])
        ->and(getimagesizefromstring($foto->contenido)['mime'])->toBe('image/jpeg');
})->skip(faltaHeic(...));

it('lo que no es una foto se rechaza con un mensaje claro', function (): void {
    expect(fn () => app(ProcesadorFotos::class)->a3x2('esto no es una foto', 'image/jpeg'))->toThrow(FotoIlegible::class);
})->skip(faltaImagick(...));
