<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\LugarDePieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\EstadoRemito;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\RemitoInterno;
use App\Modules\Stock\Domain\Models\RemitoInternoLinea;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Arma el remito interno de la camioneta (§6.4): qué piezas van, de dónde a dónde. Mientras está en preparación se le
 * suman o se le sacan piezas; el número lo toma al despacharse. Una pieza no viaja en dos remitos a la vez.
 */
final readonly class ArmarRemitoAction
{
    public function __construct(private LugarDePieza $lugares) {}

    /** @param  list<string>  $piezaUuids */
    public function crear(string $uuid, int $origenId, int $destinoId, array $piezaUuids, int $actorId): RemitoInterno
    {
        $existente = RemitoInterno::query()->where('uuid', $uuid)->first();
        if ($existente !== null) {
            return $existente;
        }
        if ($origenId === $destinoId) {
            throw new ReglaDeNegocioException('mismo_lugar', 'El remito va a otra ubicación: elegí un destino distinto del origen.');
        }

        return DB::transaction(function () use ($uuid, $origenId, $destinoId, $piezaUuids, $actorId): RemitoInterno {
            $remito = RemitoInterno::query()->create([
                'uuid' => $uuid,
                'origen_ubicacion_id' => $origenId,
                'destino_ubicacion_id' => $destinoId,
                'estado' => EstadoRemito::Armado,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
            $this->poner($remito, $piezaUuids);

            return $remito;
        });
    }

    /** @param  list<string>  $piezaUuids */
    public function cambiarPiezas(RemitoInterno $remito, array $piezaUuids, int $actorId): RemitoInterno
    {
        return DB::transaction(function () use ($remito, $piezaUuids, $actorId): RemitoInterno {
            $remito = RemitoInterno::query()->whereKey($remito->id)->lockForUpdate()->sole();
            if ($remito->estado !== EstadoRemito::Armado) {
                throw new ReglaDeNegocioException('remito_ya_salio', "El remito {$remito->etiqueta()} ya salió: no se le cambian las piezas.");
            }
            RemitoInternoLinea::query()->where('remito_interno_id', $remito->id)->delete();
            $this->poner($remito, $piezaUuids);
            $remito->forceFill(['updated_by' => $actorId])->touch();

            return $remito;
        });
    }

    /** El remito en preparación que no va a salir se descarta: no tomó número ni movió nada (DN-79). */
    public function descartar(RemitoInterno $remito): void
    {
        DB::transaction(function () use ($remito): void {
            $remito = RemitoInterno::query()->whereKey($remito->id)->lockForUpdate()->sole();
            if ($remito->estado !== EstadoRemito::Armado) {
                throw new ReglaDeNegocioException('remito_ya_salio', "El remito {$remito->etiqueta()} ya salió: no se descarta.");
            }
            RemitoInternoLinea::query()->where('remito_interno_id', $remito->id)->delete();
            $remito->delete();
        });
    }

    /** @param  list<string>  $piezaUuids */
    private function poner(RemitoInterno $remito, array $piezaUuids): void
    {
        $piezas = Pieza::query()->with('estanteria')->whereIn('uuid', $piezaUuids)->orderBy('id')->lockForUpdate()->get();
        if ($piezas->count() !== count(array_unique($piezaUuids))) {
            throw new ReglaDeNegocioException('pieza_inexistente', 'Una de las piezas ya no está en el stock. Volvé a buscarla.');
        }

        $enOtro = RemitoInternoLinea::query()->whereIn('pieza_id', $piezas->modelKeys())->where('remito_interno_id', '!=', $remito->id)
            ->whereIn('remito_interno_id', RemitoInterno::query()->select('id')->whereIn('estado', [EstadoRemito::Armado, EstadoRemito::Despachado]))
            ->exists();
        if ($enOtro) {
            throw new ReglaDeNegocioException('pieza_en_otro_remito', 'Una de las piezas ya está en otro remito que todavía no llegó.');
        }

        foreach ($piezas as $pieza) {
            if ($pieza->estado_comercial === EstadoComercialPieza::Vendida || ! $this->lugares->estaEn($pieza, $remito->origen_ubicacion_id)) {
                throw new ReglaDeNegocioException('pieza_no_esta_en_el_origen',
                    "La pieza {$pieza->identificacionSinOblea()} no está en {$this->lugares->nombre($remito->origen_ubicacion_id)}: no sale de ahí.");
            }
            RemitoInternoLinea::query()->create([
                'remito_interno_id' => $remito->id,
                'pieza_id' => $pieza->id,
                'rp' => $pieza->rp,
                'created_at' => CarbonImmutable::now(),
            ]);
        }
    }
}
