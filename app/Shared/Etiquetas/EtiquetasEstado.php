<?php

declare(strict_types=1);

namespace App\Shared\Etiquetas;

use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Lo que lee el cliente de cada estado. Las API Resources devuelven `{ valor, etiqueta, color }`
 * con `EtiquetasEstado::de($estado)` (modelo de datos §10).
 */
final class EtiquetasEstado
{
    public const string CACHE_KEY = 'etiquetas_estado';

    private const int CACHE_TTL_SECONDS = 600;

    public function __construct(private readonly Cache $cache) {}

    /** @return array{valor: string, etiqueta: string, color: string|null} */
    public function de(EstadoConEtiqueta $estado): array
    {
        $valor = (string) $estado->value;
        $guardada = $this->todas()[$estado::maquina()][$valor] ?? null;

        return [
            'valor' => $valor,
            'etiqueta' => $guardada['etiqueta'] ?? $estado->etiquetaInicial(),
            'color' => $guardada === null ? $estado->colorInicial() : $guardada['color'],
        ];
    }

    public function olvidar(): void
    {
        $this->cache->forget(self::CACHE_KEY);
    }

    /** @return array<string, array<string, array{etiqueta: string, color: string|null}>> */
    private function todas(): array
    {
        /** @var array<string, array<string, array{etiqueta: string, color: string|null}>> */
        return $this->cache->remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, static function (): array {
            $porMaquina = [];

            foreach (EtiquetaEstado::query()->get() as $fila) {
                $porMaquina[$fila->maquina][$fila->valor] = ['etiqueta' => $fila->etiqueta, 'color' => $fila->color];
            }

            return $porMaquina;
        });
    }
}
