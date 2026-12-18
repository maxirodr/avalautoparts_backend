<?php

declare(strict_types=1);

namespace App\Shared\Obleas;

/**
 * Número de oblea (ADR-009 §3, modelo-datos §9). Inmutable y siempre normalizado.
 *
 * - `leido()`: la grafía tal como vino (escáner, planilla, migración).
 * - `valor()`: la forma normalizada CON sus ceros: lo que se muestra e imprime.
 * - `identidad()`: sin ceros a la izquierda: lo que se compara y es único (D-186).
 *   `01234567` (histórica), `0001234567` (planilla del 04D) y `1234567` (factura) son la misma oblea.
 */
final readonly class NumeroOblea
{
    private function __construct(
        private string $leido,
        private string $valor,
        private FormatoOblea $formato,
        private ?string $codigoEscaneado,
    ) {}

    /** @throws FormatoObleaDesconocido */
    public static function parse(string $leido): self
    {
        $normalizado = self::normalizar($leido);
        $formato = FormatosOblea::delNumero($normalizado) ?? throw FormatoObleaDesconocido::para($leido);

        return new self($leido, $normalizado, $formato, null);
    }

    /**
     * Desde el contenido crudo de un QR o código de barras. El QR de las nuevas trae datos del
     * vehículo (D-195): se extrae el número; si no aparece uno solo, hay que tipearlo.
     *
     * @throws ObleaNoEncontradaEnCodigo
     */
    public static function desdeCodigoEscaneado(string $contenido): self
    {
        $normalizado = self::normalizar($contenido);
        $formato = FormatosOblea::delNumero($normalizado);

        if ($formato !== null) {
            return new self($normalizado, $normalizado, $formato, $contenido);
        }

        $candidatos = [];
        foreach (FormatosOblea::todos() as $candidato) {
            $extraido = $candidato->extraerDeCodigoEscaneado($contenido);
            if ($extraido !== null) {
                $candidatos[] = [$candidato, $extraido];
            }
        }

        // Una fecha o un teléfono del QR pueden parecer un número histórico; uno con letras no se confunde.
        if (count($candidatos) > 1) {
            $candidatos = array_values(array_filter(
                $candidatos,
                static fn (array $candidato): bool => ! ctype_digit($candidato[1]),
            ));
        }

        if (count($candidatos) !== 1) {
            throw ObleaNoEncontradaEnCodigo::create();
        }

        [$formato, $extraido] = $candidatos[0];

        return new self($extraido, $extraido, $formato, $contenido);
    }

    /**
     * Identidad de cualquier lectura, aunque no tenga un formato completo (el "RUDAC" de ~7 dígitos
     * de la factura): sirve para buscar una oblea existente, no para crear una.
     *
     * @throws FormatoObleaDesconocido
     */
    public static function identidadDeLectura(string $leido): string
    {
        $identidad = ltrim(self::normalizar($leido), '0');

        if ($identidad === '' || preg_match('/^[A-Z0-9]+$/', $identidad) !== 1) {
            throw FormatoObleaDesconocido::para($leido);
        }

        return $identidad;
    }

    /** Mayúsculas; sin espacios, invisibles, guiones, puntos, barras, guiones bajos, paréntesis ni los prefijos RUDAC / N° / NRO. */
    public static function normalizar(string $leido): string
    {
        $texto = mb_strtoupper($leido);
        $texto = (string) preg_replace('/[\p{Z}\p{Cc}\p{Cf}\s]+/u', '', $texto);
        $texto = (string) preg_replace('/RUDAC|NRO|N[°º]/u', '', $texto);

        return (string) preg_replace('/[\-._\/()\[\]]+/', '', $texto);
    }

    public function leido(): string
    {
        return $this->leido;
    }

    public function valor(): string
    {
        return $this->valor;
    }

    public function identidad(): string
    {
        return ltrim($this->valor, '0');
    }

    public function formato(): FormatoOblea
    {
        return $this->formato;
    }

    public function codigoEscaneado(): ?string
    {
        return $this->codigoEscaneado;
    }

    public function esLaMismaQue(self $otro): bool
    {
        return $this->identidad() === $otro->identidad();
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
