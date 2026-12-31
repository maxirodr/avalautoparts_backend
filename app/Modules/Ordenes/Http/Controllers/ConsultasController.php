<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Http\Controllers;

use App\Modules\Ordenes\Application\Actions\CerrarConsultaAction;
use App\Modules\Ordenes\Application\Actions\ConfirmarPiezaDeLaConsultaAction;
use App\Modules\Ordenes\Application\Actions\CrearConsultaAction;
use App\Modules\Ordenes\Application\Actions\ResponderConsultaAction;
use App\Modules\Ordenes\Application\Queries\PresentadorDeConsultas;
use App\Modules\Ordenes\Application\Services\Alcance;
use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Http\Requests\CrearConsultaRequest;
use App\Modules\Ordenes\Http\Requests\MensajeConsultaRequest;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** La consulta al buscador (§6.5, C.5): el hilo entre el mostrador y el predio, con fotos. */
final readonly class ConsultasController
{
    public function __construct(
        private Alcance $alcance,
        private PresentadorDeConsultas $presentador,
    ) {}

    public function crear(CrearConsultaRequest $request, CrearConsultaAction $crear): JsonResponse
    {
        $consulta = $crear->execute(
            $request->string('uuid')->toString(),
            $request->string('caso_uuid')->toString(),
            $request->string('pieza_catalogo_uuid')->toString(),
            $request->input('pieza_uuid'),
            $request->string('texto')->toString(),
            Actor::desde($request),
        );

        return ApiResponse::created($this->una($consulta), 'Consulta enviada al buscador.');
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['estado' => ['nullable', 'in:abierta,respondida,cerrada']]);
        $pagina = $this->alcance->consultas(Actor::desde($request))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->string('estado')->toString()))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(ApiResponse::perPage($request));

        $pagina->setCollection(collect($this->presentador->consultas(new EloquentCollection($pagina->items()))));

        return ApiResponse::paginated($pagina);
    }

    public function mostrar(Request $request, string $consulta): JsonResponse
    {
        return ApiResponse::success($this->una($this->visible($request, $consulta)));
    }

    public function mensaje(MensajeConsultaRequest $request, string $consulta, ResponderConsultaAction $responder): JsonResponse
    {
        $actor = Actor::desde($request);
        $visible = $this->visible($request, $consulta);
        $comoBuscador = $visible->vendedor_id !== $actor->userId();
        if ($comoBuscador && ! $actor->user->can(OrdenesPermiso::ResponderConsulta->value)) {
            throw new ReglaDeNegocioException('no_responde_consultas', 'Solo el buscador responde las consultas.');
        }
        $responder->execute($visible, $request->input('texto'), $request->foto(), $comoBuscador, $actor);

        return ApiResponse::created($this->una($visible->refresh()), $comoBuscador ? 'Respuesta enviada al vendedor.' : 'Mensaje enviado.');
    }

    public function cerrar(Request $request, string $consulta, CerrarConsultaAction $cerrar): JsonResponse
    {
        $visible = $this->visible($request, $consulta);
        if ($visible->vendedor_id !== Actor::desde($request)->userId()) {
            throw new ReglaDeNegocioException('consulta_de_otro', 'La consulta la cierra el vendedor que la hizo.');
        }

        return ApiResponse::success($this->una($cerrar->execute($visible)), 'Consulta cerrada.');
    }

    public function confirmarPieza(Request $request, string $consulta, ConfirmarPiezaDeLaConsultaAction $confirmar): JsonResponse
    {
        $visible = $this->visible($request, $consulta);
        $cambio = $confirmar->execute($visible, Actor::desde($request));

        return ApiResponse::success($this->una($visible), $cambio ? 'Pieza confirmada en el stock.' : 'La pieza ya estaba confirmada.');
    }

    private function visible(Request $request, string $uuid): ConsultaBuscador
    {
        return $this->alcance->consultas(Actor::desde($request))->where('uuid', $uuid)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function una(ConsultaBuscador $consulta): array
    {
        return $this->presentador->consultas(new EloquentCollection([$consulta]), conMensajes: true)[0];
    }
}
