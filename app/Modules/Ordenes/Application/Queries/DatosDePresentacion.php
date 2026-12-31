<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Queries;

use App\Models\User;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Shared\Archivos\Archivo;
use App\Shared\Etiquetas\EstadoConEtiqueta;
use App\Shared\Etiquetas\EtiquetasEstado;
use Illuminate\Support\Collection;

/** Lo que comparten la ficha de una orden y la de una consulta: la pieza, el vehículo, las personas y las fotos. */
final class DatosDePresentacion
{
    /** @var array<int, string|null> */
    private array $nombres = [];

    public function __construct(
        private readonly Ubicaciones $ubicaciones,
        private readonly EtiquetasEstado $etiquetas,
    ) {}

    /** La palabra que ve el cliente para ese estado o motivo: la que editó, o la de arranque (§8). */
    public function etiqueta(?EstadoConEtiqueta $estado): ?string
    {
        return $estado === null ? null : $this->etiquetas->de($estado)['etiqueta'];
    }

    /** @return array<string, mixed> */
    public function pieza(?PiezaCatalogoData $pieza): array
    {
        return [
            'catalogo_uuid' => $pieza?->uuid,
            'codigo' => $pieza?->codigoOficial,
            'descripcion' => $pieza?->descripcion,
            // Cómo se entrega (§6.5): «SIN LA TRABA», motor semiarmado… El que desarma la saca así.
            'condicion_entrega' => $pieza?->condicionEntrega,
        ];
    }

    /** @return array<string, mixed>|null */
    public function vehiculo(?CasoResumen $caso, ?string $dondeEsta): ?array
    {
        return $caso === null ? null : [
            'caso_uuid' => $caso->uuid,
            'rp' => $caso->rp,
            'marca' => $caso->marca,
            'modelo' => $caso->modelo,
            'anio' => $caso->anio,
            'donde_esta' => $dondeEsta,
        ];
    }

    public function ubicacionNombre(?int $id): ?string
    {
        return $id === null ? null : ($this->nombres[$id] ??= $this->ubicaciones->porId($id)?->nombre);
    }

    /**
     * @param  Collection<int, int|null>  $ids
     * @return array<int, array{uuid: string, nombre: string}>
     */
    public function personas(Collection $ids): array
    {
        return User::query()->whereIn('id', $ids->filter()->unique()->values()->all())->get(['id', 'uuid', 'name'])
            ->mapWithKeys(fn (User $u): array => [(int) $u->getKey() => ['uuid' => $u->uuid, 'nombre' => $u->name]])->all();
    }

    /**
     * Las fotos por id de archivo, con las direcciones para verlas (ADR-007: siempre por el endpoint autorizado).
     *
     * @param  Collection<int, int|null>  $ids
     * @return array<int, array{uuid: string, url: string, url_miniatura: string}>
     */
    public function fotos(Collection $ids): array
    {
        $ids = $ids->filter()->unique()->values()->all();
        if ($ids === []) {
            return [];
        }

        return array_map(fn (string $uuid): array => [
            'uuid' => $uuid,
            'url' => route('archivos.show', $uuid, absolute: false),
            'url_miniatura' => route('archivos.thumb', $uuid, absolute: false),
        ], Archivo::query()->whereIn('id', $ids)->pluck('uuid', 'id')->all());
    }

    /**
     * @param  Collection<array-key, mixed>  $valores
     * @return list<int>
     */
    public static function ids(Collection $valores): array
    {
        return array_values(array_unique(array_map(intval(...), array_filter($valores->all(), is_numeric(...)))));
    }
}
