<?php

declare(strict_types=1);

namespace App\Shared\Obleas;

/**
 * Un formato de número de oblea (ADR-009 §3). Un formato nuevo es una clase nueva
 * que implementa esto + su registro en FormatosOblea + sus tests; nada más cambia.
 */
interface FormatoOblea
{
    /** Clave estable que se guarda en `obleas.formato`. */
    public function clave(): string;

    /** ¿El número ya normalizado (mayúsculas, sin separadores ni prefijos) es de este formato? */
    public function coincide(string $normalizado): bool;

    /**
     * Extrae el número de este formato del contenido crudo de un QR o código de barras.
     * Devuelve null si no lo encuentra o si encuentra más de uno distinto.
     */
    public function extraerDeCodigoEscaneado(string $contenido): ?string;
}
