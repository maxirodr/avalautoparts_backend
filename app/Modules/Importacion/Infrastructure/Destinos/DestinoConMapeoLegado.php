<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Importacion\Domain\Ports\DestinoImportacion;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;
use Closure;

/** Base de los destinos: si la fila trae el id del sistema actual, `mapeo_legado` evita cargarla dos veces. */
abstract class DestinoConMapeoLegado implements DestinoImportacion
{
    public function __construct(protected readonly MapeoLegadoRepository $mapeo) {}

    /** @param  Closure(): int  $registrar */
    protected function conMapeo(?string $idOrigen, string $entidadOrigen, string $entidadDestino, int $importacionId, Closure $registrar): int
    {
        if ($idOrigen === null) {
            return $registrar();
        }

        $existente = $this->mapeo->idDestino($entidadOrigen, $idOrigen);

        if ($existente !== null) {
            return $existente;
        }

        $id = $registrar();
        $this->mapeo->registrar($entidadOrigen, $idOrigen, $entidadDestino, $id, $importacionId);

        return $id;
    }

    /** @param  array<string, scalar|list<string>|null>  $normalizados */
    protected static function texto(array $normalizados, string $clave): ?string
    {
        $valor = $normalizados[$clave] ?? null;

        return is_string($valor) ? $valor : null;
    }

    /** @param  array<string, scalar|list<string>|null>  $normalizados */
    protected static function textoRequerido(array $normalizados, string $clave): string
    {
        return self::texto($normalizados, $clave) ?? '';
    }

    /**
     * @param  array<string, scalar|list<string>|null>  $normalizados
     * @return list<string>
     */
    protected static function lista(array $normalizados, string $clave): array
    {
        $valor = $normalizados[$clave] ?? null;

        return is_array($valor) ? array_map(strval(...), $valor) : [];
    }

    /** @param  array<string, scalar|list<string>|null>  $normalizados */
    protected static function siNo(array $normalizados, string $clave): ?bool
    {
        $valor = $normalizados[$clave] ?? null;

        return is_bool($valor) ? $valor : null;
    }
}
