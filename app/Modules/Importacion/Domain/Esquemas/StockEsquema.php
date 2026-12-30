<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Enums\UbicacionDeLaCorrida;

/**
 * E1-IMP-04 · El stock que ya está cargado en el sistema actual («Lista Stock Filtros»: `Pieza · Marca · Modelo ·
 * Submodelo · Oblea · Ubicación · RP · Tipo Stock`, más los códigos internos; modelo-datos §16.2).
 *
 * - La oblea se guarda tal como vino y se compara sin ceros a la izquierda: dos filas con la misma oblea no se cargan
 *   (crit. 2, el conflicto lo decide el cliente).
 * - La pieza sale de su RP; sin RP es una pieza legada y la identifica su código interno (DM-06).
 * - `Ubicación` es el nombre de la estantería de hoy. `Tipo Stock` se guarda crudo (crit. 3).
 * - El depósito es el elegido para la corrida.
 */
final class StockEsquema implements EsquemaConUbicacion, EsquemaImportacion
{
    public function tipo(): TipoImportacion
    {
        return TipoImportacion::Stock;
    }

    public function ubicacion(): UbicacionDeLaCorrida
    {
        return UbicacionDeLaCorrida::Deposito;
    }

    public function columnas(): array
    {
        return [
            new Columna('pieza', ['pieza', 'repuesto'], requerida: true),
            new Columna('marca', ['marca']),
            new Columna('modelo', ['modelo']),
            new Columna('submodelo', ['submodelo', 'sub modelo']),
            new Columna('oblea', ['oblea']),
            new Columna('ubicacion', ['ubicacion', 'estanteria']),
            new Columna('rp', ['rp']),
            new Columna('tipo_stock', ['tipo stock']),
            new Columna('codigo_interno', ['codigo interno', 'codigointerno']),
            new Columna('codigo_interno_auto', ['codigo interno auto', 'codigointernoauto']),
            new Columna('numero_motor', ['nro motor', 'numero motor', 'nromotor']),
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
            ->texto('ubicacion', 40)
            ->entero('rp')
            ->texto('tipo_stock', 60)
            ->texto('codigo_interno', 20)
            ->texto('codigo_interno_auto', 20)
            ->texto('numero_motor', 40)
            ->resultado();

        $motivos = $resultado->motivos;
        $sinRp = ($resultado->normalizados['rp'] ?? null) === null && ! in_array('invalido_rp', array_map(static fn (Motivo $m): string => $m->codigo, $motivos), true);

        if ($sinRp && ($resultado->normalizados['codigo_interno'] ?? null) === null) {
            $motivos[] = new Motivo('falta_rp', 'Falta el RP del vehículo (o el código interno, si la pieza no es de un vehículo nuestro).');
        }

        return new ResultadoValidacion($resultado->normalizados, $motivos);
    }

    public function clavesDuplicado(array $normalizados): array
    {
        return is_string($normalizados['oblea_identidad'] ?? null) ? ['oblea' => $normalizados['oblea_identidad']] : [];
    }
}
