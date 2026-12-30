<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Rules\Texto;

/**
 * E1-IMP-07 · La carga diaria del listado de ventas del sistema viejo: «Piezas Vendidas» tal como lo exportan
 * (`Pieza · Marca · Modelo · Submodelo · Oblea · Ubicación · RP · Tipo Stock`).
 *
 * Cada fila se cruza con su pieza por oblea (sin ceros a la izquierda) o, sin oblea, por RP + pieza. Cuatro filas
 * iguales (cuatro cubiertas del mismo RP) no son duplicadas: son cuatro ventas. `clave` identifica la venta entre un
 * día y el siguiente; las repetidas se distinguen por su orden dentro del listado.
 */
final class VentasSistemaViejoEsquema implements EsquemaImportacion
{
    public function tipo(): TipoImportacion
    {
        return TipoImportacion::VentasSistemaViejo;
    }

    public function columnas(): array
    {
        return [
            new Columna('pieza', ['pieza', 'repuesto'], requerida: true),
            new Columna('marca', ['marca']),
            new Columna('modelo', ['modelo']),
            new Columna('submodelo', ['submodelo', 'sub modelo']),
            new Columna('oblea', ['oblea']),
            new Columna('ubicacion', ['ubicacion']),
            new Columna('rp', ['rp']),
            new Columna('tipo_stock', ['tipo stock']),
        ];
    }

    public function validar(array $valores): ResultadoValidacion
    {
        $resultado = (new ValidadorFila($valores))
            ->texto('pieza', 120, requerido: true)
            ->texto('marca', 80)
            ->texto('modelo', 80)
            ->texto('submodelo', 80)
            ->oblea('oblea')
            ->texto('ubicacion', 60)
            ->entero('rp')
            ->texto('tipo_stock', 60)
            ->resultado();

        $normalizados = $resultado->normalizados;
        $normalizados['clave'] = self::clave($normalizados);

        return new ResultadoValidacion($normalizados, $resultado->motivos);
    }

    public function clavesDuplicado(array $normalizados): array
    {
        return [];
    }

    /** @param  array<string, scalar|list<string>|null>  $normalizados */
    public static function clave(array $normalizados): string
    {
        $oblea = $normalizados['oblea_identidad'] ?? null;

        if (is_string($oblea)) {
            return "oblea:{$oblea}";
        }

        $rp = $normalizados['rp'] ?? null;
        $pieza = $normalizados['pieza'] ?? null;

        return sprintf('rp:%s|%s', is_int($rp) ? $rp : '-', is_string($pieza) ? Texto::claveNombre($pieza) : '-');
    }
}
