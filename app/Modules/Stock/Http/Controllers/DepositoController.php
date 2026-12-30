<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Modules\Stock\Application\Actions\ObleaDePiezaEnDepositoAction;
use App\Modules\Stock\Application\Actions\PegarObleaAction;
use App\Modules\Stock\Application\Actions\RecibirEnDepositoAction;
use App\Modules\Stock\Application\Actions\UbicarPiezaAction;
use App\Modules\Stock\Application\Queries\DepositoQuery;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Http\Requests\PegarObleaRequest;
use App\Modules\Stock\Http\Requests\RecibirPiezasRequest;
use App\Modules\Stock\Http\Requests\UbicarPiezaRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** La pantalla del depósito (§6.4, C.4): recibir, pegar la oblea y ubicar, desde el celular. */
final readonly class DepositoController
{
    public function __construct(
        private DepositoQuery $deposito,
        private Ubicaciones $ubicaciones,
    ) {}

    public function sueltas(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->deposito->sueltas(ApiResponse::perPage($request)));
    }

    /** El lote de un vehículo, por su RP. */
    public function lote(Request $request, CasoLookup $casos): JsonResponse
    {
        $request->validate(['rp' => ['required', 'integer', 'min:1']], ['rp.required' => 'Tipeá el RP del vehículo.']);
        $caso = $casos->porRp($request->integer('rp'))
            ?? throw ValidationException::withMessages(['rp' => 'No hay un vehículo con ese RP.']);

        return ApiResponse::success(['caso_uuid' => $caso->uuid, 'rp' => $caso->rp, 'piezas' => $this->deposito->lote($caso->id)]);
    }

    public function porUbicar(Request $request, string $deposito): JsonResponse
    {
        return ApiResponse::paginated($this->deposito->porUbicar($this->deposito($deposito)->id, ApiResponse::perPage($request)));
    }

    public function recibir(RecibirPiezasRequest $request, string $deposito, RecibirEnDepositoAction $recibir): JsonResponse
    {
        $lugar = $this->deposito($deposito);
        $recibidas = $recibir->execute($lugar->id, $lugar->nombre, $request->piezas(), Actor::desde($request)->userId());

        return ApiResponse::success(['recibidas' => $recibidas], $recibidas === 1 ? 'Pieza recibida.' : "Piezas recibidas: {$recibidas}.");
    }

    public function pegar(PegarObleaRequest $request, Pieza $pieza, PegarObleaAction $pegar): JsonResponse
    {
        $oblea = $pegar->execute($pieza, $request->string('codigo')->toString(), mb_strtolower($request->string('uuid')->toString()), Actor::desde($request)->userId());

        return ApiResponse::success(['numero' => $oblea->numero, 'pegada' => $oblea->pegada], 'Oblea pegada.');
    }

    public function obleaPerdida(Request $request, Pieza $pieza, ObleaDePiezaEnDepositoAction $oblea): JsonResponse
    {
        $oblea->perdida($pieza, $this->motivo($request, 'Contanos qué pasó con la oblea.'), Actor::desde($request)->userId());

        return ApiResponse::success(['uuid' => $pieza->uuid], 'Quedó registrada: la pieza queda solo para venta directa.');
    }

    public function obleaCorregida(Request $request, Pieza $pieza, ObleaDePiezaEnDepositoAction $oblea): JsonResponse
    {
        $oblea->corregida($pieza, $this->motivo($request, 'Contanos cómo se corrigió.'), Actor::desde($request)->userId());

        return ApiResponse::success(['uuid' => $pieza->uuid], 'Quedó anotado en la historia de la pieza.');
    }

    public function ubicar(UbicarPiezaRequest $request, Pieza $pieza, UbicarPiezaAction $ubicar): JsonResponse
    {
        $estanteria = Estanteria::query()->where('uuid', $request->string('estanteria')->toString())->first()
            ?? throw ValidationException::withMessages(['estanteria' => 'Esa estantería no existe.']);
        $observacion = $request->filled('observacion') ? $request->string('observacion')->toString() : null;
        $ubicar->execute($pieza, $estanteria, $request->enum('estado_conservacion', EstadoConservacion::class), $observacion, Actor::desde($request)->userId());

        return ApiResponse::success(['uuid' => $pieza->uuid, 'estanteria' => $estanteria->nombre], "Quedó en {$estanteria->nombre}.");
    }

    private function motivo(Request $request, string $falta): string
    {
        $request->validate(['motivo' => ['required', 'string', 'max:200']], ['motivo.required' => $falta]);

        return $request->string('motivo')->trim()->toString();
    }

    private function deposito(string $uuid): UbicacionResumen
    {
        return $this->ubicaciones->porUuid($uuid) ?? throw new NotFoundHttpException;
    }
}
