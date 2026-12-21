<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Controllers;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Tramites\Application\Actions\ChangeCircuitoAction;
use App\Modules\Tramites\Application\Actions\ChooseTipoDeBajaAction;
use App\Modules\Tramites\Application\Actions\EmitAnexoIngenieroAction;
use App\Modules\Tramites\Application\Actions\FinishTramiteAction;
use App\Modules\Tramites\Application\Actions\FreezeListaPiezasAction;
use App\Modules\Tramites\Application\Actions\RedoTramiteAction;
use App\Modules\Tramites\Application\Actions\RegisterDocumentacionEnBahiaAction;
use App\Modules\Tramites\Application\Actions\RegisterReenvioPorFueraAction;
use App\Modules\Tramites\Application\Actions\RejectTramiteAction;
use App\Modules\Tramites\Application\Actions\ResendPlanillaAction;
use App\Modules\Tramites\Application\Actions\SendTramiteAction;
use App\Modules\Tramites\Application\Actions\SetCorreoDelRegistroAction;
use App\Modules\Tramites\Application\Actions\SetFechaFinTramiteAction;
use App\Modules\Tramites\Application\Actions\UpdateListaPiezasAction;
use App\Modules\Tramites\Application\Queries\FichaDelTramiteQuery;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Modules\Tramites\Contracts\TipoVehiculo;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Http\Requests\CircuitoRequest;
use App\Modules\Tramites\Http\Requests\CorreoDelRegistroRequest;
use App\Modules\Tramites\Http\Requests\FechaFinRequest;
use App\Modules\Tramites\Http\Requests\FinalizarTramiteRequest;
use App\Modules\Tramites\Http\Requests\ListaPiezasRequest;
use App\Modules\Tramites\Http\Requests\RechazarTramiteRequest;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** La baja de un vehículo ante el ente: su lista de piezas y su recorrido (§6.3, C.2). */
final readonly class TramitesController
{
    public function __construct(private FichaDelTramiteQuery $ficha) {}

    public function show(Tramite $tramite): JsonResponse
    {
        return $this->responder($tramite);
    }

    public function delCaso(string $caso): JsonResponse
    {
        return $this->responder($this->ficha->porCaso($caso) ?? throw new NotFoundHttpException);
    }

    /** Solo las piezas que se piden hoy y que le corresponden a ese tipo de vehículo (§6.3). */
    public function piezasPosibles(Tramite $tramite, CasoLookup $casos, CatalogoPiezas $catalogo): JsonResponse
    {
        $tipo = TipoVehiculo::tryFrom((string) $casos->porId($tramite->caso_id)?->tipoVehiculo)
            ?? throw new ReglaDeNegocioException('falta_tipo_vehiculo', 'Cargá en la ficha si es auto, camioneta o camión: de eso depende qué piezas le corresponden.');

        // Primero las que exigen el informe del ingeniero, que es el orden en que se arma la baja (§6.3).
        $piezas = $catalogo->paraTipoVehiculo($tipo);
        usort($piezas, static fn (PiezaCatalogoData $a, PiezaCatalogoData $b): int => $b->requiereIngeniero <=> $a->requiereIngeniero);

        return ApiResponse::success(array_map(static fn (PiezaCatalogoData $p): array => [
            'pieza_uuid' => $p->uuid,
            'codigo' => $p->codigoOficial,
            'descripcion' => $p->descripcion,
            'requiere_ingeniero' => $p->requiereIngeniero,
            'exige_numero_grabado' => $p->tieneNumeroGrabado,
        ], $piezas));
    }

    public function guardarLista(ListaPiezasRequest $request, string $tramite, UpdateListaPiezasAction $guardar): JsonResponse
    {
        return $this->responder($guardar->execute($tramite, $request->piezas(), Actor::desde($request)), 'Lista de piezas guardada.');
    }

    public function cambiarCircuito(CircuitoRequest $request, string $tramite, ChangeCircuitoAction $cambiar): JsonResponse
    {
        return $this->responder($cambiar->execute($tramite, $request->circuito(), Actor::desde($request)), 'Circuito cambiado.');
    }

    public function documentacionEnBahia(Request $request, string $tramite, RegisterDocumentacionEnBahiaAction $registrar): JsonResponse
    {
        return $this->responder($registrar->execute($tramite, Actor::desde($request)), 'La documentación quedó registrada en Bahía Blanca.');
    }

    public function congelarLista(Request $request, string $tramite, FreezeListaPiezasAction $congelar): JsonResponse
    {
        return $this->responder($congelar->execute($tramite, $request->boolean('confirmar'), Actor::desde($request)), 'La lista quedó presentada y no se puede cambiar.');
    }

    public function enviar(Request $request, string $tramite, SendTramiteAction $enviar): JsonResponse
    {
        return $this->responder($enviar->execute($tramite, $request->boolean('confirmar'), Actor::desde($request)), 'Quedó registrado el envío al ente.');
    }

    public function finalizar(FinalizarTramiteRequest $request, string $tramite, FinishTramiteAction $finalizar): JsonResponse
    {
        return $this->responder($finalizar->execute($tramite, $request->aprobadoEl(), Actor::desde($request)), 'El trámite quedó finalizado y las piezas se habilitan solas.');
    }

    public function rechazar(RechazarTramiteRequest $request, string $tramite, RejectTramiteAction $rechazar): JsonResponse
    {
        return $this->responder($rechazar->execute($tramite, $request->motivo(), Actor::desde($request)), 'Quedó registrado el rechazo del ente.');
    }

    public function rehacer(Request $request, string $tramite, RedoTramiteAction $rehacer): JsonResponse
    {
        return $this->responder($rehacer->execute($tramite, Actor::desde($request)), 'El trámite se puede volver a armar con lo que ya estaba cargado.');
    }

    public function elegirTipoDeBaja(CircuitoRequest $request, string $caso, ChooseTipoDeBajaAction $elegir): JsonResponse
    {
        return $this->responder($elegir->execute($caso, $request->circuito(), Actor::desde($request)), 'Trámite de baja abierto.');
    }

    public function emitirAnexo(Request $request, string $tramite, EmitAnexoIngenieroAction $emitir): JsonResponse
    {
        return $this->responder($emitir->execute($tramite, Actor::desde($request)), 'Anexo listo para imprimir y mandarle al ingeniero.');
    }

    public function reenviar(Request $request, string $tramite, ResendPlanillaAction $reenviar): JsonResponse
    {
        return $this->responder($reenviar->execute($tramite, $request->boolean('confirmar'), Actor::desde($request)), 'Reiterativo confirmado: sale por correo al registro.');
    }

    public function reenviadoPorFuera(Request $request, string $tramite, RegisterReenvioPorFueraAction $anotar): JsonResponse
    {
        return $this->responder($anotar->execute($tramite, Actor::desde($request)), 'Quedó anotado el reenvío.');
    }

    public function correoDelRegistro(CorreoDelRegistroRequest $request, string $tramite, SetCorreoDelRegistroAction $guardar): JsonResponse
    {
        return $this->responder($guardar->execute($tramite, $request->correo(), Actor::desde($request)), 'Correo del registro guardado.');
    }

    public function fechaFin(FechaFinRequest $request, string $tramite, SetFechaFinTramiteAction $cargar): JsonResponse
    {
        return $this->responder($cargar->execute($tramite, $request->fecha(), Actor::desde($request)), 'Fecha cargada, con su alarma.');
    }

    private function responder(Tramite $tramite, ?string $mensaje = null): JsonResponse
    {
        return ApiResponse::success($this->ficha->de($tramite), $mensaje);
    }
}
