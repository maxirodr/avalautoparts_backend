<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Tramites\Application\Data\PiezaDeclarada;
use App\Modules\Tramites\Application\Services\ListaDePiezas;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Contracts\TipoVehiculo;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Administración arma la lista de recuperables (§6.3): llega entera, como quedó en la pantalla. Es una declaración
 * jurada, así que solo entran piezas que se piden hoy y que le corresponden a ese tipo de vehículo. Una pieza que ya
 * tiene su oblea no se puede sacar.
 */
final readonly class UpdateListaPiezasAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private ListaDePiezas $lista,
        private CasoLookup $casos,
    ) {}

    /** @param  list<PiezaDeclarada>  $declaradas */
    public function execute(string $tramiteUuid, array $declaradas, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $declaradas, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);

            if ($tramite->estado !== TramiteEstado::Armando) {
                throw new ReglaDeNegocioException('lista_congelada', 'La lista ya se presentó y quedó congelada.');
            }

            $catalogo = PiezaCatalogo::query()
                ->whereIn('uuid', array_map(static fn (PiezaDeclarada $d): string => $d->piezaCatalogoUuid, $declaradas))
                ->get()->keyBy('uuid');
            $actuales = $tramite->piezas()->with('piezaCatalogo')->get()->keyBy('pieza_catalogo_id');
            $tipo = TipoVehiculo::tryFrom((string) $this->casos->porId($tramite->caso_id)?->tipoVehiculo);
            $quedan = [];

            foreach ($declaradas as $declarada) {
                $pieza = $catalogo->get($declarada->piezaCatalogoUuid)
                    ?? throw new ReglaDeNegocioException('pieza_inexistente', 'Una de las piezas ya no está en el catálogo. Volvé a abrir el trámite.');
                $quedan[] = $pieza->id;
                $actual = $actuales->get($pieza->id);

                if ($actual === null) {
                    $this->validar($pieza, $tipo);
                    $this->lista->agregar($tramite, $pieza, $declarada->numeroGrabado, $actor->userId());
                } elseif ($actual->exige_numero_grabado && $declarada->numeroGrabado !== null && $declarada->numeroGrabado !== $actual->numero_grabado) {
                    $actual->forceFill(['numero_grabado' => $declarada->numeroGrabado, 'updated_by' => $actor->userId()])->save();
                }
            }

            foreach ($actuales->whereNotIn('pieza_catalogo_id', $quedan) as $sacada) {
                $this->sacar($sacada);
            }

            $tramite->forceFill(['updated_by' => $actor->userId()])->save();

            return $tramite;
        });
    }

    private function validar(PiezaCatalogo $pieza, ?TipoVehiculo $tipo): void
    {
        if (! $pieza->activo) {
            throw new ReglaDeNegocioException('pieza_no_se_pide', "«{$pieza->descripcion}» no está entre las piezas que se piden hoy.");
        }

        $corresponde = match ($tipo) {
            TipoVehiculo::Auto => $pieza->aplica_auto,
            TipoVehiculo::Camioneta => $pieza->aplica_camioneta,
            TipoVehiculo::Camion => $pieza->aplica_camion,
            null => true,
        };

        if (! $corresponde) {
            throw new ReglaDeNegocioException('pieza_no_corresponde', "«{$pieza->descripcion}» no le corresponde a este tipo de vehículo.");
        }
    }

    private function sacar(TramitePieza $renglon): void
    {
        if ($renglon->pieza_id !== null) {
            throw new ReglaDeNegocioException('pieza_con_oblea', "«{$renglon->piezaCatalogo->descripcion}» ya tiene su oblea: no se puede sacar de la lista.");
        }

        $renglon->delete();
    }
}
