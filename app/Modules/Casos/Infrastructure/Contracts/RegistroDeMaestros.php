<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\CompaniaMigrada;
use App\Modules\Casos\Contracts\DirectorioTramitadores;
use App\Modules\Casos\Contracts\RegistroCompanias;
use App\Modules\Casos\Contracts\RegistroMarcasModelos;
use App\Modules\Casos\Contracts\RegistroTransportes;
use App\Modules\Casos\Contracts\TramitadorDeCompania;
use App\Modules\Casos\Contracts\TramitadorMigrado;
use App\Modules\Casos\Contracts\TransporteMigrado;
use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\Marca;
use App\Modules\Casos\Domain\Models\Modelo;
use App\Modules\Casos\Domain\Models\Tramitador;
use App\Modules\Casos\Domain\Models\Transporte;

/**
 * Carga idempotente de los maestros desde la migración (E1-IMP-01/02) y el directorio que lee Avisos. Lo que ya
 * existe se devuelve sin tocar: lo editado desde el sistema manda.
 */
final class RegistroDeMaestros implements DirectorioTramitadores, RegistroCompanias, RegistroMarcasModelos, RegistroTransportes
{
    public function registrarCompania(CompaniaMigrada $compania): int
    {
        $datos = [
            'razon_social' => $compania->razonSocial,
            'emails' => $compania->emails,
            'telefono' => $compania->telefono,
            'direccion' => $compania->direccion,
        ];

        return $compania->cuit === null
            ? Compania::query()->create($datos)->id
            : Compania::query()->createOrFirst(['cuit' => $compania->cuit], $datos)->id;
    }

    public function buscarCompaniaPorCuit(string $cuit): ?int
    {
        return Compania::query()->where('cuit', $cuit)->first()?->id;
    }

    public function buscarCompaniaPorRazonSocial(string $razonSocial): ?int
    {
        // La collation de la columna ya compara sin tildes ni mayúsculas.
        $companias = Compania::query()->where('razon_social', trim($razonSocial))->limit(2)->get();

        return $companias->count() === 1 ? $companias->first()?->id : null;
    }

    public function registrarTramitador(int $companiaId, TramitadorMigrado $tramitador): int
    {
        return Tramitador::query()->createOrFirst(
            ['compania_id' => $companiaId, 'email' => $tramitador->email],
            ['nombre' => $tramitador->nombre, 'telefono' => $tramitador->telefono],
        )->id;
    }

    public function registrarTransporte(TransporteMigrado $transporte): int
    {
        $datos = [
            'razon_social' => $transporte->razonSocial,
            'propio' => $transporte->propio ?? false,
            'emails' => $transporte->emails,
            'telefono' => $transporte->telefono,
            'direccion' => $transporte->direccion,
        ];

        return $transporte->cuit === null
            ? Transporte::query()->create($datos)->id
            : Transporte::query()->createOrFirst(['cuit' => $transporte->cuit], $datos)->id;
    }

    public function registrarMarca(string $nombre): int
    {
        return Marca::query()->createOrFirst(['nombre' => $nombre])->id;
    }

    public function registrarModelo(int $marcaId, string $nombre): int
    {
        return Modelo::query()->createOrFirst(['marca_id' => $marcaId, 'nombre' => $nombre])->id;
    }

    public function tramitadoresDe(int $companiaId): array
    {
        return array_values(Tramitador::query()->where('compania_id', $companiaId)->orderBy('nombre')->get()
            ->map(static fn (Tramitador $t): TramitadorDeCompania => new TramitadorDeCompania($t->id, $t->nombre, $t->email, $t->activo))
            ->all());
    }
}
