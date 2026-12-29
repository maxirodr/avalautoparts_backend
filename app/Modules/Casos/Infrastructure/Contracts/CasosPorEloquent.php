<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Contracts\PiezasPedidasDelCaso;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\PiezaPedida;
use App\Modules\Casos\Domain\ValueObjects\Dominio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Lectura del caso para los demás módulos. Un id que no existe es un error de quien llama: lanza. */
final class CasosPorEloquent implements CasoBloqueos, CasoLookup, PiezasPedidasDelCaso
{
    public function porId(int $casoId): ?CasoResumen
    {
        return $this->primero(Caso::query()->whereKey($casoId));
    }

    /**
     * @param  list<int>  $casoIds
     * @return array<int, CasoResumen> en el orden pedido
     */
    public function porIds(array $casoIds): array
    {
        $casos = Caso::query()->whereKey($casoIds)->with(['vehiculo.marca', 'vehiculo.modelo'])->get()->keyBy('id');
        $resumenes = [];
        foreach ($casoIds as $id) {
            $resumenes[$id] = $this->resumen($casos->get($id) ?? throw (new ModelNotFoundException)->setModel(Caso::class, [$id]));
        }

        return $resumenes;
    }

    public function porUuid(string $uuid): ?CasoResumen
    {
        return $this->primero(Caso::query()->where('uuid', $uuid));
    }

    public function porRp(int $rp): ?CasoResumen
    {
        return $this->primero(Caso::query()->where('rp', $rp));
    }

    public function porDominio(string $dominio): array
    {
        $normalizado = Dominio::normalizar($dominio);

        return $normalizado === null ? [] : $this->porVehiculo('dominio', $normalizado);
    }

    public function porChasis(string $numeroChasis): array
    {
        $chasis = trim($numeroChasis);

        return $chasis === '' ? [] : $this->porVehiculo('numero_chasis', $chasis);
    }

    public function activosSalvo(array $casoIds, int $limite): array
    {
        return array_values(Caso::query()
            ->where('estado', CasoEstado::Activo)
            ->whereNotIn('id', $casoIds)
            ->with(['vehiculo.marca', 'vehiculo.modelo'])
            ->orderByDesc('id')
            ->limit($limite)
            ->get()
            ->map(fn (Caso $caso): CasoResumen => $this->resumen($caso))
            ->all());
    }

    public function estaComplicado(int $casoId): bool
    {
        return $this->caso($casoId)->complicado;
    }

    public function estaAnulado(int $casoId): bool
    {
        return $this->caso($casoId)->estado === CasoEstado::Anulado;
    }

    public function seDesarma(int $casoId): bool
    {
        $caso = $this->caso($casoId);

        return $caso->tipo_caso !== TipoCaso::Formulario08 || $caso->vuelto_a_baja_at !== null;
    }

    public function queNoSeDesarman(array $casoIds): array
    {
        return $casoIds === [] ? [] : array_values(Caso::query()->whereKey($casoIds)
            ->where('tipo_caso', TipoCaso::Formulario08)->whereNull('vuelto_a_baja_at')
            ->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all());
    }

    public function de(int $casoId): array
    {
        return array_values(PiezaPedida::query()->where('caso_id', $casoId)->orderBy('pieza_catalogo_uuid')->get()
            ->map(static fn (PiezaPedida $p): PiezaPedidaData => new PiezaPedidaData($p->pieza_catalogo_uuid, $p->recuperable))
            ->all());
    }

    private function caso(int $casoId): Caso
    {
        return Caso::query()->findOrFail($casoId);
    }

    /** @return list<CasoResumen> */
    private function porVehiculo(string $columna, string $valor): array
    {
        return array_values(Caso::query()
            ->whereHas('vehiculo', static fn (Builder $q): Builder => $q->where($columna, $valor))
            ->with(['vehiculo.marca', 'vehiculo.modelo'])
            ->orderByRaw('estado IN (?, ?) DESC', [CasoEstado::Activo->value, CasoEstado::PorIdentificar->value])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Caso $caso): CasoResumen => $this->resumen($caso))
            ->all());
    }

    /** @param  Builder<Caso>  $consulta */
    private function primero(Builder $consulta): ?CasoResumen
    {
        $caso = $consulta->with(['vehiculo.marca', 'vehiculo.modelo'])->first();

        return $caso === null ? null : $this->resumen($caso);
    }

    private function resumen(Caso $caso): CasoResumen
    {
        $vehiculo = $caso->vehiculo;

        return new CasoResumen(
            id: $caso->id,
            uuid: $caso->uuid,
            rp: $caso->rp,
            tipoCaso: $caso->tipo_caso?->value,
            variante08: $caso->variante_08?->value,
            estado: $caso->estado->value,
            dominio: $vehiculo?->dominio,
            marca: $vehiculo?->marca?->nombre,
            modelo: $vehiculo?->modelo?->nombre,
            submodelo: $vehiculo?->submodelo,
            anio: $vehiculo?->anio,
            tipoVehiculo: $vehiculo?->tipo_vehiculo?->value,
            numeroChasis: $vehiculo?->numero_chasis,
            companiaId: $caso->compania_id,
            complicado: $caso->complicado,
        );
    }
}
