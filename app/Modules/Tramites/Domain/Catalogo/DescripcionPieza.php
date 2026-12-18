<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Catalogo;

/**
 * El nombre de una pieza tal como lo escribe alguien (el ente, el catálogo, un alias), con sus
 * formas comparables (ADR-009 §5). El mismo nombre llega de varias maneras: con y sin tildes,
 * en mayúsculas o no, en dos renglones, con la condición entre paréntesis, con `IZQ.` o
 * `IZQUIERDA`, con `LIMPIAPARABRISAS` junto o separado. Todo eso es deterministico; una errata
 * no se corrige sola (una pieza equivocada es una declaración jurada equivocada).
 */
final readonly class DescripcionPieza
{
    /** Carácter que el propio PDF marca como ilegible (U+FFFD). */
    public const string CARACTER_ILEGIBLE = "\u{FFFD}";

    private const array SIN_TILDES = [
        'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
        'À' => 'A', 'È' => 'E', 'Ì' => 'I', 'Ò' => 'O', 'Ù' => 'U',
    ];

    /** Lado: abreviado o en cualquier género y número, es el mismo lado. */
    private const array LADOS = [
        '/^(IZQ|IZQUIERD[OA]S?)$/' => 'IZQ',
        '/^(DER|DERECH[OA]S?)$/' => 'DER',
    ];

    public function __construct(public string $original) {}

    /** Mayúsculas, sin tildes, sin puntuación suelta ni espacios dobles: lo que se guarda como alias y se muestra. */
    public function normalizada(): string
    {
        $texto = strtr(mb_strtoupper($this->original), self::SIN_TILDES);
        $texto = (string) preg_replace('/[.,;:]+/u', ' ', $texto);
        $texto = (string) preg_replace('/\s*([()])\s*/u', ' $1 ', $texto);

        return trim((string) preg_replace('/\s+/u', ' ', $texto));
    }

    /** El nombre sin la condición entre paréntesis (un paréntesis sin cerrar llega hasta el final). */
    public function base(): string
    {
        return trim((string) preg_replace(['/\([^)]*\)?/u', '/\s+/u'], ['', ' '], $this->normalizada()));
    }

    /** La condición normativa entre paréntesis ("SIN LA TRABA"), si la hay. */
    public function condicion(): ?string
    {
        if (preg_match_all('/\(([^)]*)\)?/u', $this->normalizada(), $coincidencias) < 1) {
            return null;
        }

        $condicion = trim(implode(' ', array_map('trim', $coincidencias[1])));

        return $condicion === '' ? null : $condicion;
    }

    /** Clave de comparación del nombre completo (con la condición). */
    public function clave(): string
    {
        return self::claveDe($this->normalizada());
    }

    /** Clave de comparación del nombre sin la condición. */
    public function claveBase(): string
    {
        return self::claveDe($this->base());
    }

    public function tieneCaracterIlegible(): bool
    {
        return str_contains($this->original, self::CARACTER_ILEGIBLE);
    }

    /** Solo letras y dígitos, con el lado unificado: `LIMPIA PARABRISAS` = `LIMPIAPARABRISAS`, `IZQ.` = `IZQUIERDA`. */
    private static function claveDe(string $normalizada): string
    {
        $palabras = preg_split('/[^A-Z0-9'.self::CARACTER_ILEGIBLE.']+/u', $normalizada, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $palabras = array_map(
            static fn (string $palabra): string => (string) preg_replace(array_keys(self::LADOS), array_values(self::LADOS), $palabra),
            $palabras,
        );

        return implode('', $palabras);
    }
}
