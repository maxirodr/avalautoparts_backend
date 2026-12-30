<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Domain\Enums\TipoEstanteria;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Estanterías con nombre de cada depósito de autopartes (§6.4, D-277): editables, con capacidad opcional
 * cargada al crearla. Sin capacidad no limitan nada.
 */
final readonly class GuardarEstanteriaAction
{
    public function __construct(private Ubicaciones $ubicaciones) {}

    public function crear(int $ubicacionId, string $nombre, TipoEstanteria $tipo, ?int $capacidad, Actor $actor): Estanteria
    {
        return $this->alta($ubicacionId, $nombre, $tipo, $capacidad, $actor->userId());
    }

    /** Lo mismo sin una persona en sesión: la carga del stock del sistema actual puede no tener actor. */
    public function alta(int $ubicacionId, string $nombre, TipoEstanteria $tipo, ?int $capacidad, ?int $actorId): Estanteria
    {
        $this->verificarDeposito($ubicacionId);
        $this->verificarNombreLibre($ubicacionId, $nombre);

        return Estanteria::query()->create([
            'ubicacion_id' => $ubicacionId,
            'nombre' => trim($nombre),
            'tipo' => $tipo,
            'capacidad' => $capacidad,
            'activo' => true,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    /** @throws ReglaDeNegocioException `no_es_deposito` */
    public function verificarDeposito(int $ubicacionId): void
    {
        if (! in_array(FuncionUbicacion::GuardaAutopartes, $this->ubicaciones->funciones($ubicacionId), true)) {
            throw new ReglaDeNegocioException('no_es_deposito', 'Esa ubicación no está marcada como depósito de autopartes.');
        }
    }

    public function editar(Estanteria $estanteria, string $nombre, ?int $capacidad, bool $activo, Actor $actor): Estanteria
    {
        $this->verificarNombreLibre($estanteria->ubicacion_id, $nombre, $estanteria->id);

        $estanteria->forceFill([
            'nombre' => trim($nombre),
            'capacidad' => $capacidad,
            'activo' => $activo,
            'updated_by' => $actor->userId(),
        ])->save();

        return $estanteria;
    }

    private function verificarNombreLibre(int $ubicacionId, string $nombre, ?int $salvoId = null): void
    {
        $repetida = Estanteria::query()
            ->where('ubicacion_id', $ubicacionId)
            ->where('nombre', trim($nombre))
            ->when($salvoId !== null, fn ($q) => $q->whereKeyNot($salvoId))
            ->exists();

        if ($repetida) {
            throw new ReglaDeNegocioException('estanteria_repetida', 'Ese depósito ya tiene una estantería con ese nombre.');
        }
    }
}
