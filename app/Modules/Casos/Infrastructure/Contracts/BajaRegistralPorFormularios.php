<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\BajaRegistral;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\TipoFormulario;
use App\Modules\Casos\Domain\Models\Caso;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Consulta;

/** La baja está hecha cuando su número está cargado en el formulario de baja del vehículo (o del chasis, en el 04CAM). */
final class BajaRegistralPorFormularios implements BajaRegistral
{
    /** Qué número prueba la baja en cada formulario (§6.1). */
    private const array NUMERO_DE_LA_BAJA = [
        TipoFormulario::F04d->value => 'numero_certificado_baja',
        TipoFormulario::Ipv->value => 'numero_tramite',
        TipoFormulario::F04->value => 'numero_formulario',
    ];

    public function dadosDeBaja(array $casoIds): array
    {
        return $casoIds === [] ? [] : $this->ids($this->consulta()->whereKey($casoIds));
    }

    public function todosLosDadosDeBaja(): array
    {
        return $this->ids($this->consulta());
    }

    /** @return Builder<Caso> */
    private function consulta(): Builder
    {
        return Caso::query()
            ->whereIn('estado', [CasoEstado::Activo->value, CasoEstado::Historico->value])
            ->where(static fn (Builder $q): Builder => $q->where('tipo_caso', '!=', TipoCaso::Formulario08->value)->orWhereNotNull('vuelto_a_baja_at'))
            ->whereExists(static fn (Consulta $formulario): Consulta => $formulario->from('formularios_baja')
                ->whereColumn('formularios_baja.caso_id', 'casos.id')
                ->whereIn('formularios_baja.parte', [ParteFormulario::Vehiculo->value, ParteFormulario::Chasis->value])
                ->where(static function (Consulta $numero): void {
                    foreach (self::NUMERO_DE_LA_BAJA as $tipo => $columna) {
                        $numero->orWhere(static fn (Consulta $q): Consulta => $q->where('formularios_baja.tipo', $tipo)
                            ->whereNotNull("formularios_baja.{$columna}")->where("formularios_baja.{$columna}", '!=', ''));
                    }
                }));
    }

    /**
     * @param  Builder<Caso>  $consulta
     * @return list<int>
     */
    private function ids(Builder $consulta): array
    {
        return array_values($consulta->orderBy('id')->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all());
    }
}
