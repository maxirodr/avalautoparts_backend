<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Enums\UbicacionDeLaCorrida;

/**
 * E1-IMP-05 · La planilla de posiciones de los vehículos por sector, predio por predio (§10, H-SIS-15): el predio es
 * el elegido para la corrida y cada fila dice qué vehículo (su RP) está en qué zona y sector. El dominio, si viene,
 * se usa solo para avisar si no coincide con el del caso.
 */
final class PosicionesEsquema implements EsquemaConUbicacion, EsquemaImportacion
{
    public function tipo(): TipoImportacion
    {
        return TipoImportacion::PosicionesSector;
    }

    public function ubicacion(): UbicacionDeLaCorrida
    {
        return UbicacionDeLaCorrida::Predio;
    }

    public function columnas(): array
    {
        return [
            new Columna('rp', ['rp', 'alta 04d', 'alta04d', 'nro alta'], requerida: true),
            new Columna('zona', ['zona', 'letra'], requerida: true),
            new Columna('sector', ['sector', 'numero sector', 'nro sector'], requerida: true),
            new Columna('dominio', ['dominio', 'patente']),
            new Columna('desde', ['fecha', 'desde', 'fecha ingreso']),
        ];
    }

    public function validar(array $valores): ResultadoValidacion
    {
        $resultado = (new ValidadorFila($valores))
            ->entero('rp', requerido: true)
            ->texto('zona', 2, requerido: true)
            ->entero('sector', requerido: true)
            ->texto('dominio', 20)
            ->fecha('desde')
            ->resultado();

        $normalizados = $resultado->normalizados;
        $motivos = $resultado->motivos;
        $zona = $normalizados['zona'] ?? null;

        if (is_string($zona)) {
            $normalizados['zona'] = mb_strtoupper($zona);

            if (preg_match('/^[A-Z]{1,2}$/', $normalizados['zona']) !== 1) {
                $motivos[] = Motivo::invalido('zona', 'se espera la letra de la zona');
            }
        }

        return new ResultadoValidacion($normalizados, $motivos);
    }

    public function clavesDuplicado(array $normalizados): array
    {
        return is_int($normalizados['rp'] ?? null) ? ['rp' => (string) $normalizados['rp']] : [];
    }
}
