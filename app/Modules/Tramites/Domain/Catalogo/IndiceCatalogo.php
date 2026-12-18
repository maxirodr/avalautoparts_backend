<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Catalogo;

/**
 * Correspondencia descripción del ente ↔ pieza del catálogo (ADR-009 §5), en memoria.
 * Busca la clave exacta del nombre completo, después la del nombre sin la condición, contra los
 * nombres del catálogo y sus alias. Sin coincidencia difusa: lo que no cierra va "a revisar".
 */
final class IndiceCatalogo
{
    /** @var array<string, array<int, PiezaDelIndice>> clave → piezas que la tienen */
    private array $porClave = [];

    /** @param iterable<PiezaDelIndice> $piezas */
    public function __construct(iterable $piezas)
    {
        foreach ($piezas as $pieza) {
            foreach ([$pieza->descripcion, ...$pieza->alias] as $nombre) {
                $descripcion = new DescripcionPieza($nombre);
                $this->registrar($descripcion->clave(), $pieza);
                $this->registrar($descripcion->claveBase(), $pieza);
            }
        }
    }

    public function buscar(DescripcionPieza $descripcion): CorrespondenciaCatalogo
    {
        foreach ([$descripcion->clave(), $descripcion->claveBase()] as $clave) {
            $piezas = array_values($this->porClave[$clave] ?? []);

            if (count($piezas) === 1) {
                return CorrespondenciaCatalogo::encontrada($piezas[0]);
            }

            if (count($piezas) > 1) {
                return CorrespondenciaCatalogo::ambigua($piezas);
            }
        }

        if ($descripcion->tieneCaracterIlegible()) {
            return $this->sugerirConCaracterIlegible($descripcion);
        }

        return CorrespondenciaCatalogo::sinCorrespondencia();
    }

    private function registrar(string $clave, PiezaDelIndice $pieza): void
    {
        if ($clave !== '') {
            $this->porClave[$clave][$pieza->id] = $pieza;
        }
    }

    /** El carácter ilegible vale por una sola letra o dígito; si eso da una sola pieza, es la sugerencia. */
    private function sugerirConCaracterIlegible(DescripcionPieza $descripcion): CorrespondenciaCatalogo
    {
        $partes = explode(DescripcionPieza::CARACTER_ILEGIBLE, $descripcion->claveBase());
        $patron = '/^'.implode('[A-Z0-9]', array_map(static fn (string $parte): string => preg_quote($parte, '/'), $partes)).'$/';

        $sugeridas = [];
        foreach ($this->porClave as $clave => $piezas) {
            if (preg_match($patron, (string) $clave) === 1) {
                $sugeridas += $piezas;
            }
        }

        return count($sugeridas) === 1
            ? CorrespondenciaCatalogo::conCaracterIlegible(array_values($sugeridas)[0])
            : CorrespondenciaCatalogo::sinCorrespondencia();
    }
}
