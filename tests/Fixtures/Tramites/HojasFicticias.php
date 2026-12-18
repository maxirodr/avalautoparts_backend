<?php

declare(strict_types=1);

namespace Tests\Fixtures\Tramites;

use App\Modules\Tramites\Domain\Planillas\Pdf\DocumentoPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PaginaPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PalabraPdf;

/**
 * Hojas A4 con textos ubicados. Se convierten en un DocumentoPdf (lo que daría pdftotext, para
 * los tests de los parsers) o en un PDF real mínimo (para probar el lector con poppler).
 */
final class HojasFicticias
{
    public const float ANCHO = 595.0;

    public const float ALTO = 842.0;

    /** Ancho aproximado de un carácter de Helvetica, en tamaños de letra. */
    private const float ANCHO_CARACTER = 0.5;

    /** @var list<TextoUbicado> */
    private array $textos = [];

    private int $paginas = 0;

    public function hojas(int $cantidad): self
    {
        $this->paginas = max($this->paginas, $cantidad);

        return $this;
    }

    public function texto(int $pagina, float $x, float $y, string $texto, float $tamanio = 9.0): self
    {
        $this->paginas = max($this->paginas, $pagina);
        $this->textos[] = new TextoUbicado($pagina, $x, $y, $texto, $tamanio);

        return $this;
    }

    public static function anchoDe(string $texto, float $tamanio): float
    {
        return mb_strlen($texto) * $tamanio * self::ANCHO_CARACTER;
    }

    public function documento(): DocumentoPdf
    {
        $paginas = [];
        for ($numero = 1; $numero <= $this->paginas; $numero++) {
            $palabras = [];
            foreach ($this->textos as $texto) {
                if ($texto->pagina !== $numero) {
                    continue;
                }

                $x = $texto->x;
                foreach (explode(' ', $texto->texto) as $palabra) {
                    if ($palabra !== '') {
                        $ancho = self::anchoDe($palabra, $texto->tamanio);
                        $palabras[] = new PalabraPdf($palabra, $x, $texto->y, $x + $ancho, $texto->y + $texto->tamanio);
                        $x += $ancho;
                    }
                    $x += $texto->tamanio * self::ANCHO_CARACTER;
                }
            }
            $paginas[] = new PaginaPdf($numero, self::ANCHO, self::ALTO, $palabras);
        }

        return new DocumentoPdf($paginas);
    }

    /** Un PDF 1.4 mínimo con Helvetica (WinAnsi): texto seleccionable, como el que entrega el ente. */
    public function pdf(): string
    {
        $objetos = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];

        $hijos = [];
        for ($numero = 1; $numero <= max($this->paginas, 1); $numero++) {
            $contenido = '';
            foreach ($this->textos as $texto) {
                if ($texto->pagina === $numero) {
                    $baseline = self::ALTO - $texto->y - $texto->tamanio * 0.8;
                    $contenido .= sprintf("BT /F1 %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $texto->tamanio, $texto->x, $baseline, self::escapar($texto->texto));
                }
            }

            $pagina = 2 + 2 * $numero;
            $flujo = $pagina + 1;
            $hijos[] = "{$pagina} 0 R";
            $objetos[$pagina] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources << /Font << /F1 3 0 R >> >> /Contents %d 0 R >>', self::ANCHO, self::ALTO, $flujo);
            $objetos[$flujo] = sprintf("<< /Length %d >>\nstream\n%sendstream", strlen($contenido), $contenido);
        }
        $objetos[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', implode(' ', $hijos), count($hijos));
        ksort($objetos);

        $pdf = "%PDF-1.4\n";
        $posiciones = [];
        foreach ($objetos as $id => $cuerpo) {
            $posiciones[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$cuerpo}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= sprintf("xref\n0 %d\n0000000000 65535 f \n", count($objetos) + 1);
        foreach ($posiciones as $posicion) {
            $pdf .= sprintf("%010d 00000 n \n", $posicion);
        }

        return $pdf.sprintf("trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n", count($objetos) + 1, $xref);
    }

    private static function escapar(string $texto): string
    {
        $winAnsi = (string) mb_convert_encoding($texto, 'Windows-1252', 'UTF-8');

        return strtr($winAnsi, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
    }
}
