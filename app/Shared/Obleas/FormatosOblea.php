<?php

declare(strict_types=1);

namespace App\Shared\Obleas;

use App\Shared\Obleas\Formatos\FormatoEtiqueta04d;
use App\Shared\Obleas\Formatos\FormatoHistorico;
use App\Shared\Obleas\Formatos\FormatoNuevo;

/** Los formatos de oblea que conviven (ADR-009 §3). Un formato nuevo se registra acá. */
final class FormatosOblea
{
    /** @var list<class-string<FormatoOblea>> */
    private const array REGISTRADOS = [
        FormatoHistorico::class,
        FormatoEtiqueta04d::class,
        FormatoNuevo::class,
    ];

    /** @var list<FormatoOblea>|null */
    private static ?array $instancias = null;

    /** @return list<FormatoOblea> */
    public static function todos(): array
    {
        return self::$instancias ??= array_map(
            static fn (string $clase): FormatoOblea => new $clase,
            self::REGISTRADOS,
        );
    }

    public static function delNumero(string $normalizado): ?FormatoOblea
    {
        foreach (self::todos() as $formato) {
            if ($formato->coincide($normalizado)) {
                return $formato;
            }
        }

        return null;
    }

    public static function porClave(string $clave): ?FormatoOblea
    {
        foreach (self::todos() as $formato) {
            if ($formato->clave() === $clave) {
                return $formato;
            }
        }

        return null;
    }
}
