<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Casos\Contracts\ModelosDeVehiculos;
use App\Modules\Stock\Application\Data\NuevoCodigoEquivalencia;
use App\Modules\Stock\Domain\Models\CodigoEquivalencia;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * La tabla de códigos de equivalencia la arma y la amplía el cliente (§6.5, §8): un código por pieza del catálogo, con
 * los modelos a los que les sirve y el rango de años de cada uno. Reenviar el alta (mismo uuid) devuelve el que ya estaba.
 */
final readonly class GuardarCodigoEquivalenciaAction
{
    public function __construct(
        private CatalogoPiezas $catalogo,
        private ModelosDeVehiculos $modelos,
    ) {}

    public function crear(NuevoCodigoEquivalencia $datos, Actor $actor): CodigoEquivalencia
    {
        $existente = $datos->uuid === null ? null : CodigoEquivalencia::query()->where('uuid', $datos->uuid)->first();

        return $existente ?? $this->guardar(new CodigoEquivalencia(['uuid' => $datos->uuid, 'created_by' => $actor->userId()]), $datos, $actor);
    }

    public function editar(CodigoEquivalencia $codigo, NuevoCodigoEquivalencia $datos, Actor $actor): CodigoEquivalencia
    {
        return $this->guardar($codigo, $datos, $actor);
    }

    public function eliminar(CodigoEquivalencia $codigo): void
    {
        $codigo->delete();
    }

    private function guardar(CodigoEquivalencia $codigo, NuevoCodigoEquivalencia $datos, Actor $actor): CodigoEquivalencia
    {
        $nombre = mb_strtoupper(trim($datos->codigo));
        $items = $this->items($datos->modelos);

        match (true) {
            $this->catalogo->porId($datos->piezaCatalogoId) === null => throw new ReglaDeNegocioException('pieza_inexistente', 'Esa pieza no está en el catálogo.'),
            CodigoEquivalencia::query()->where('codigo', $nombre)->when($codigo->exists, fn ($q) => $q->whereKeyNot($codigo->id))->exists() => throw new ReglaDeNegocioException('codigo_repetido', 'Ya hay un código de equivalencia con ese nombre.'),
            default => null,
        };

        return DB::transaction(function () use ($codigo, $datos, $nombre, $items, $actor): CodigoEquivalencia {
            $codigo->forceFill([
                'codigo' => $nombre,
                'pieza_catalogo_id' => $datos->piezaCatalogoId,
                'descripcion' => $datos->descripcion === null || trim($datos->descripcion) === '' ? null : trim($datos->descripcion),
                'updated_by' => $actor->userId(),
            ])->save();
            $codigo->items()->delete();
            $codigo->items()->createMany($items);

            return $codigo->load('items');
        });
    }

    /**
     * @param  list<array{modelo_id: int, anio_desde: int, anio_hasta: int, nota: string|null}>  $modelos
     * @return list<array<string, mixed>>
     */
    private function items(array $modelos): array
    {
        $conocidos = $this->modelos->porIds(array_values(array_unique(array_column($modelos, 'modelo_id'))));
        $items = [];

        foreach ($modelos as $modelo) {
            $dato = $conocidos[$modelo['modelo_id']] ?? throw new ReglaDeNegocioException('modelo_inexistente', 'Uno de los modelos no está en la lista de marcas y modelos.');
            $clave = "{$modelo['modelo_id']}:{$modelo['anio_desde']}:{$modelo['anio_hasta']}";
            if ($modelo['anio_desde'] > $modelo['anio_hasta']) {
                throw new ReglaDeNegocioException('rango_de_anios_invertido', "En {$dato->marca} {$dato->modelo} el año «desde» es posterior al «hasta».");
            }
            if (isset($items[$clave])) {
                throw new ReglaDeNegocioException('modelo_repetido', "{$dato->marca} {$dato->modelo} está dos veces con los mismos años.");
            }
            $items[$clave] = [
                'marca_id' => $dato->marcaId,
                'modelo_id' => $dato->modeloId,
                'anio_desde' => $modelo['anio_desde'],
                'anio_hasta' => $modelo['anio_hasta'],
                'nota' => $modelo['nota'] === null || trim($modelo['nota']) === '' ? null : trim($modelo['nota']),
            ];
        }

        return array_values($items);
    }
}
