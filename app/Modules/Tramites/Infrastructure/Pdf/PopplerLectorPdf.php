<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Pdf;

use App\Modules\Tramites\Domain\Planillas\Pdf\DocumentoPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\LectorPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PaginaPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PalabraPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PlanillaIlegible;
use finfo;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Lee el PDF con poppler-utils (ADR-009 §1): `pdfinfo` para contar las hojas y
 * `pdftotext -bbox` para cada palabra con su caja. Argumentos como array, sin shell.
 * Valida en el borde: PDF por contenido, tamaño y hojas máximos, y que tenga texto.
 */
final readonly class PopplerLectorPdf implements LectorPdf
{
    public function __construct(
        private string $directorioBinarios,
        private int $timeoutSegundos,
        private int $maximoBytes,
        private int $maximoPaginas,
    ) {}

    public function leer(string $rutaArchivo): DocumentoPdf
    {
        if (! is_file($rutaArchivo) || ! is_readable($rutaArchivo)) {
            throw PlanillaIlegible::noSePudoLeer();
        }

        if (filesize($rutaArchivo) > $this->maximoBytes) {
            throw PlanillaIlegible::demasiadoGrande($this->maximoBytes);
        }

        if ((new finfo(FILEINFO_MIME_TYPE))->file($rutaArchivo) !== 'application/pdf') {
            throw PlanillaIlegible::noEsPdf();
        }

        if ($this->contarPaginas($rutaArchivo) > $this->maximoPaginas) {
            throw PlanillaIlegible::demasiadasHojas($this->maximoPaginas);
        }

        $documento = self::parsearBbox($this->ejecutar('pdftotext', ['-bbox', '-enc', 'UTF-8', $rutaArchivo, '-']));

        if ($documento->cantidadDePalabras() === 0) {
            throw PlanillaIlegible::esUnaImagen();
        }

        return $documento;
    }

    /** Convierte la salida XHTML de `pdftotext -bbox` en hojas con palabras. */
    public static function parsearBbox(string $xhtml): DocumentoPdf
    {
        $paginas = [];
        $bloques = preg_split('/<page\b/', $xhtml) ?: [];
        array_shift($bloques);

        foreach ($bloques as $i => $bloque) {
            preg_match('/^\s*width="([\d.]+)"\s+height="([\d.]+)"/', $bloque, $tamanio);
            preg_match_all(
                '/<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="([\d.]+)">(.*?)<\/word>/s',
                $bloque,
                $palabras,
                PREG_SET_ORDER,
            );

            $paginas[] = new PaginaPdf(
                numero: $i + 1,
                ancho: (float) ($tamanio[1] ?? 0),
                alto: (float) ($tamanio[2] ?? 0),
                palabras: array_map(static fn (array $palabra): PalabraPdf => new PalabraPdf(
                    texto: html_entity_decode($palabra[5], ENT_QUOTES | ENT_XML1, 'UTF-8'),
                    xMin: (float) $palabra[1],
                    yMin: (float) $palabra[2],
                    xMax: (float) $palabra[3],
                    yMax: (float) $palabra[4],
                ), $palabras),
            );
        }

        return new DocumentoPdf($paginas);
    }

    private function contarPaginas(string $rutaArchivo): int
    {
        $salida = $this->ejecutar('pdfinfo', [$rutaArchivo]);

        if (preg_match('/^Pages:\s+(\d+)/m', $salida, $coincidencia) !== 1) {
            throw PlanillaIlegible::noSePudoLeer();
        }

        return (int) $coincidencia[1];
    }

    /** @param list<string> $argumentos */
    private function ejecutar(string $programa, array $argumentos): string
    {
        $proceso = new Process([$this->binario($programa), ...$argumentos]);
        $proceso->setTimeout($this->timeoutSegundos);

        try {
            $proceso->run();
        } catch (ProcessTimedOutException) {
            throw PlanillaIlegible::noSePudoLeer();
        }

        if (! $proceso->isSuccessful()) {
            throw PlanillaIlegible::noSePudoLeer();
        }

        return $proceso->getOutput();
    }

    private function binario(string $programa): string
    {
        if ($this->directorioBinarios === '') {
            return $programa;
        }

        $extension = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';

        return rtrim($this->directorioBinarios, '/\\').DIRECTORY_SEPARATOR.$programa.$extension;
    }
}
