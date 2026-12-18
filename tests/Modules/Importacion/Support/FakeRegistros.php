<?php

declare(strict_types=1);

namespace Tests\Modules\Importacion\Support;

use App\Modules\Avisos\Contracts\RegistroMensajesPreseteados;
use App\Modules\Casos\Contracts\CompaniaMigrada;
use App\Modules\Casos\Contracts\RegistroCompanias;
use App\Modules\Casos\Contracts\RegistroMarcasModelos;
use App\Modules\Casos\Contracts\RegistroTransportes;
use App\Modules\Casos\Contracts\TramitadorMigrado;
use App\Modules\Casos\Contracts\TransporteMigrado;

/**
 * Implementación en memoria de los Contracts de destino, mientras Casos y Avisos no tengan la suya.
 * Cuenta las llamadas para probar que la importación no carga dos veces.
 */
final class FakeRegistros implements RegistroCompanias, RegistroMarcasModelos, RegistroMensajesPreseteados, RegistroTransportes
{
    /** @var array<int, CompaniaMigrada> */
    public array $companias = [];

    /** @var array<int, array{int, TramitadorMigrado}> */
    public array $tramitadores = [];

    /** @var array<int, TransporteMigrado> */
    public array $transportes = [];

    /** @var array<int, string> */
    public array $marcas = [];

    /** @var array<int, array{int, string}> */
    public array $modelos = [];

    /** @var array<int, array{string, string}> */
    public array $mensajes = [];

    public int $llamadas = 0;

    private int $siguienteId = 1;

    public function registrarCompania(CompaniaMigrada $compania): int
    {
        $this->llamadas++;

        if ($compania->cuit !== null && ($id = $this->buscarCompaniaPorCuit($compania->cuit)) !== null) {
            return $id;
        }

        $id = $this->siguienteId++;
        $this->companias[$id] = $compania;

        return $id;
    }

    public function buscarCompaniaPorCuit(string $cuit): ?int
    {
        foreach ($this->companias as $id => $compania) {
            if ($compania->cuit === $cuit) {
                return $id;
            }
        }

        return null;
    }

    public function buscarCompaniaPorRazonSocial(string $razonSocial): ?int
    {
        $ids = array_keys(array_filter(
            $this->companias,
            static fn (CompaniaMigrada $c): bool => mb_strtolower($c->razonSocial) === mb_strtolower($razonSocial),
        ));

        return count($ids) === 1 ? $ids[0] : null;
    }

    public function registrarTramitador(int $companiaId, TramitadorMigrado $tramitador): int
    {
        $this->llamadas++;

        foreach ($this->tramitadores as $id => [$compania, $existente]) {
            if ($compania === $companiaId && $existente->email === $tramitador->email) {
                return $id;
            }
        }

        $id = $this->siguienteId++;
        $this->tramitadores[$id] = [$companiaId, $tramitador];

        return $id;
    }

    public function registrarTransporte(TransporteMigrado $transporte): int
    {
        $this->llamadas++;
        $id = $this->siguienteId++;
        $this->transportes[$id] = $transporte;

        return $id;
    }

    public function registrarMarca(string $nombre): int
    {
        $this->llamadas++;
        $id = array_search($nombre, $this->marcas, true);

        if ($id !== false) {
            return $id;
        }

        $id = $this->siguienteId++;
        $this->marcas[$id] = $nombre;

        return $id;
    }

    public function registrarModelo(int $marcaId, string $nombre): int
    {
        $this->llamadas++;

        foreach ($this->modelos as $id => [$marca, $modelo]) {
            if ($marca === $marcaId && $modelo === $nombre) {
                return $id;
            }
        }

        $id = $this->siguienteId++;
        $this->modelos[$id] = [$marcaId, $nombre];

        return $id;
    }

    public function registrarMensajePreseteado(string $movimiento, string $texto): int
    {
        $this->llamadas++;
        $id = $this->siguienteId++;
        $this->mensajes[$id] = [$movimiento, $texto];

        return $id;
    }

    /** Bindea este fake como implementación de los cuatro Contracts y lo devuelve. */
    public static function instalar(): self
    {
        $fake = new self;

        foreach ([RegistroCompanias::class, RegistroMarcasModelos::class, RegistroMensajesPreseteados::class, RegistroTransportes::class] as $contract) {
            app()->instance($contract, $fake);
        }

        return $fake;
    }
}
