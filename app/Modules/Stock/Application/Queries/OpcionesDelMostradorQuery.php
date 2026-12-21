<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use Illuminate\Contracts\Cache\Repository as Cache;

/** Con qué se puede buscar: solo lo que hoy hay en el stock, para no ofrecer búsquedas vacías. Se guarda un minuto. */
final readonly class OpcionesDelMostradorQuery
{
    private const int SEGUNDOS = 60;

    public function __construct(
        private Cache $cache,
        private Ubicaciones $ubicaciones,
    ) {}

    /** @return array<string, mixed> */
    public function todas(): array
    {
        return $this->cache->remember('stock:mostrador:opciones', self::SEGUNDOS, fn (): array => [
            'piezas' => $this->pares('pieza_catalogo_id', 'nombre_pieza'),
            'marcas' => $this->pares('marca_id', 'marca'),
            'modelos' => $this->pares('modelo_id', 'modelo', 'marca_id'),
            'combustibles' => MostradorPieza::query()->whereNotNull('combustible')->distinct()->orderBy('combustible')->pluck('combustible')->all(),
            'ubicaciones' => $this->dondeHayPiezas(),
        ]);
    }

    /** @return list<array{id: int, nombre: string}> */
    private function dondeHayPiezas(): array
    {
        $ids = MostradorPieza::query()->whereNotNull('ubicacion_id')->distinct()->pluck('ubicacion_id');

        return array_values($ids
            ->map(fn (mixed $id): ?UbicacionResumen => $this->ubicaciones->porId((int) $id))
            ->filter()
            ->sortBy('nombre')
            ->map(fn (UbicacionResumen $u): array => ['id' => $u->id, 'nombre' => $u->nombre])
            ->all());
    }

    /** @return list<array<string, mixed>> */
    private function pares(string $id, string $nombre, ?string $padre = null): array
    {
        $columnas = array_values(array_filter([$id, $padre]));

        return array_values(MostradorPieza::query()->toBase()
            ->whereNotNull($id)
            ->select([...$columnas, "{$nombre} as nombre"])
            ->distinct()
            ->get()
            ->unique($id)
            ->sortBy('nombre')
            ->map(fn (object $fila): array => array_filter([
                'id' => (int) $fila->{$id},
                'nombre' => (string) $fila->nombre,
                'marca_id' => $padre === null ? null : (int) $fila->{$padre},
            ], fn (mixed $valor): bool => $valor !== null))
            ->all());
    }
}
