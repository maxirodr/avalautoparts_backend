<?php

declare(strict_types=1);

namespace App\Shared\Http\Resources;

use BackedEnum;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\MissingValue;

/**
 * Para API Resources: un campo que solo sale si la persona tiene el permiso (ADR-004 §4).
 * Sin el permiso la clave **no viaja** en el JSON: ver precios es un permiso, no un ocultamiento de UI.
 *
 *     'precio' => CamposConPermiso::siPuede($request, StockPermiso::VerPrecios, fn () => $this->precio),
 */
final class CamposConPermiso
{
    public static function siPuede(Request $request, BackedEnum|string $permiso, mixed $valor): mixed
    {
        $clave = $permiso instanceof BackedEnum ? (string) $permiso->value : $permiso;

        if ($request->user()?->can($clave) !== true) {
            return new MissingValue;
        }

        return $valor instanceof Closure ? $valor() : $valor;
    }
}
