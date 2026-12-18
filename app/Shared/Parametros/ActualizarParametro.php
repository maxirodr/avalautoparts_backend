<?php

declare(strict_types=1);

namespace App\Shared\Parametros;

use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Cambia el valor vigente y deja el historial con su vigencia. Lo pactado con el cliente no se
 * recalcula: cada entidad copia el valor al crearse (instantánea, modelo de datos §12).
 */
final class ActualizarParametro
{
    public function __construct(private readonly Parametros $parametros) {}

    public function execute(string $clave, mixed $valor, ?string $motivo, Actor $actor): Parametro
    {
        $parametro = DB::transaction(function () use ($clave, $valor, $motivo, $actor): Parametro {
            $parametro = Parametro::query()->where('clave', $clave)->lockForUpdate()->firstOrFail();

            if (! $parametro->tipo->admite($valor)) {
                throw new ReglaDeNegocioException('valor_invalido', 'El valor no corresponde al tipo de este parámetro.');
            }

            $ahora = now();

            ParametroHistorial::query()
                ->where('parametro_id', $parametro->id)
                ->whereNull('vigente_hasta')
                ->update(['vigente_hasta' => $ahora]);

            ParametroHistorial::query()->create([
                'parametro_id' => $parametro->id,
                'valor_anterior' => $parametro->valor,
                'valor_nuevo' => $valor,
                'vigente_desde' => $ahora,
                'motivo' => $motivo,
                'created_by' => $actor->userId(),
            ]);

            $parametro->forceFill([
                'valor' => $valor,
                'vigente_desde' => $ahora,
                'updated_by' => $actor->userId(),
            ])->save();

            return $parametro;
        });

        DB::afterCommit(fn () => $this->parametros->olvidar());

        return $parametro;
    }
}
