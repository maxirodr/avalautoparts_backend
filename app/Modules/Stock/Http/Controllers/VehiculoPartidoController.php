<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Application\Actions\CambiarGrupoDePiezaAction;
use App\Modules\Stock\Application\Actions\PartirVehiculoAction;
use App\Modules\Stock\Application\Actions\UbicarEstructuraAction;
use App\Modules\Stock\Application\Queries\VehiculoPartidoQuery;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Http\Requests\PartirVehiculoRequest;
use App\Modules\Stock\Http\Requests\UbicarEstructuraRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * El vehículo partido en chasis y cabina (§6.4, H-LOG-07): las piezas del vehículo en sus tres grupos, partirlo y
 * darle a cada parte su lugar. El RP es siempre el del vehículo.
 */
final readonly class VehiculoPartidoController
{
    public function __construct(
        private CasoLookup $casos,
        private VehiculoPartidoQuery $partido,
    ) {}

    public function piezas(string $caso): JsonResponse
    {
        return ApiResponse::success($this->partido->delVehiculo($this->casoId($caso)));
    }

    public function estructuras(Request $request, Ubicaciones $ubicaciones): JsonResponse
    {
        $request->validate(['ubicacion' => ['nullable', 'uuid']]);
        $ubicacionId = $request->filled('ubicacion')
            ? ($ubicaciones->porUuid($request->string('ubicacion')->toString())->id ?? throw ValidationException::withMessages(['ubicacion' => 'Ese lugar no existe.']))
            : null;

        return ApiResponse::paginated($this->partido->guardadas(ApiResponse::perPage($request), $ubicacionId));
    }

    public function partir(PartirVehiculoRequest $request, string $caso, PartirVehiculoAction $partir): JsonResponse
    {
        $casoId = $this->casoId($caso);
        $partes = $partir->execute($casoId, $request->piezasDeCabina(), Actor::desde($request)->userId());

        return ApiResponse::success($this->partido->delVehiculo($casoId), $partes->count() === 1
            ? 'El vehículo quedó partido: el chasis conserva su RP y se ubica aparte.'
            : 'El vehículo quedó partido en chasis y cabina: las dos partes conservan su RP y cada una se ubica aparte.');
    }

    public function ubicar(UbicarEstructuraRequest $request, EstructuraVehiculo $estructura, UbicarEstructuraAction $ubicar): JsonResponse
    {
        $actorId = Actor::desde($request)->userId();
        $uuid = $request->filled('uuid') ? mb_strtolower($request->string('uuid')->toString()) : null;

        if ($request->filled('sector')) {
            $ubicar->enSector($estructura, $request->string('sector')->toString(), $actorId, $uuid);
        } else {
            $lugar = Estanteria::query()->where('uuid', $request->string('estanteria')->toString())->first()
                ?? throw ValidationException::withMessages(['estanteria' => 'Ese lugar del depósito no existe.']);
            $ubicar->enDeposito($estructura, $lugar, $actorId, $uuid);
        }
        $parte = $this->partido->delVehiculo($estructura->caso_id)['estructuras'];
        $esta = array_values(array_filter($parte, static fn (array $e): bool => $e['uuid'] === $estructura->uuid))[0];

        return ApiResponse::success($esta, "{$estructura->tipo->nombre()}: quedó en {$esta['ubicacion']}.");
    }

    public function cambiarGrupo(Request $request, Pieza $pieza, CambiarGrupoDePiezaAction $cambiar): JsonResponse
    {
        $request->validate(['grupo' => ['required', Rule::enum(TipoEstructura::class)]], ['grupo.required' => 'Elegí si la pieza está en el chasis o en la cabina.']);
        $grupo = TipoEstructura::from($request->string('grupo')->toString());
        $cambiar->execute($pieza, $grupo, Actor::desde($request)->userId());

        return ApiResponse::success(['uuid' => $pieza->uuid, 'grupo' => $grupo->value], "Quedó anotada en {$grupo->enDonde()}.");
    }

    private function casoId(string $uuid): int
    {
        return $this->casos->porUuid($uuid)->id ?? throw new NotFoundHttpException;
    }
}
