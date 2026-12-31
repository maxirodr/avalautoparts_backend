<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Http\Controllers;

use App\Modules\Ordenes\Application\Actions\MarcarListaAction;
use App\Modules\Ordenes\Application\Actions\PedirDesarmeAction;
use App\Modules\Ordenes\Application\Actions\RechazarOrdenAction;
use App\Modules\Ordenes\Application\Actions\TomarOrdenAction;
use App\Modules\Ordenes\Application\Queries\OpcionesDelPedido;
use App\Modules\Ordenes\Application\Queries\Presentador;
use App\Modules\Ordenes\Application\Queries\TrabajoDelDia;
use App\Modules\Ordenes\Application\Services\Alcance;
use App\Modules\Ordenes\Application\Services\Demoras;
use App\Modules\Ordenes\Application\Services\OrdenQueSeAutoriza;
use App\Modules\Ordenes\Application\Services\Prioridad;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Http\Requests\PedirDesarmeRequest;
use App\Modules\Ordenes\Http\Requests\RechazarOrdenRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** La orden de desarme (§6.5, C.5). Lo que queda fuera del alcance de la persona responde como lo que no existe. */
final readonly class OrdenesController
{
    public function __construct(
        private Alcance $alcance,
        private Presentador $presentador,
    ) {}

    public function opciones(Request $request, OpcionesDelPedido $opciones): JsonResponse
    {
        $request->validate(['caso_uuid' => ['required', 'uuid']], ['caso_uuid.required' => 'Elegí el vehículo.']);

        return ApiResponse::success($opciones->para($request->string('caso_uuid')->toString(), Actor::desde($request)));
    }

    public function pedir(PedirDesarmeRequest $request, PedirDesarmeAction $pedir): JsonResponse
    {
        $orden = $pedir->execute($request->pedido(), Actor::desde($request));
        $ficha = $this->uno($orden);

        // La ficha dice qué autorización espera y su uuid (`autorizaciones_pendientes`); el mensaje, en palabras.
        return ApiResponse::created($ficha, $this->mensajeDelPedido($orden, array_column($ficha['autorizaciones_pendientes'], 'tipo')));
    }

    public function index(Request $request, Demoras $demoras): JsonResponse
    {
        $request->validate([
            'estado' => ['nullable', 'in:abiertas,cerradas'],
            'caso_uuid' => ['nullable', 'uuid'],
            'demoradas' => ['nullable', 'boolean'],
        ]);
        $query = $this->alcance->ordenes(Actor::desde($request))
            ->when($request->input('estado') === 'abiertas', fn ($q) => $q->whereIn('estado', EstadoOrden::abiertas()))
            ->when($request->input('estado') === 'cerradas', fn ($q) => $q->whereNotIn('estado', EstadoOrden::abiertas()))
            ->when($request->boolean('demoradas'), fn ($q) => $demoras->soloDemoradas($q))
            ->orderByDesc('pedida_at')->orderByDesc('id');
        $pagina = $query->paginate(ApiResponse::perPage($request));

        $pagina->setCollection(collect($this->presentador->ordenes(new EloquentCollection($pagina->items()))));

        return ApiResponse::paginated($pagina);
    }

    public function mostrar(Request $request, string $orden, OrdenQueSeAutoriza $queSeAutoriza): JsonResponse
    {
        $actor = Actor::desde($request);
        $ficha = $this->alcance->ordenes($actor)->where('uuid', $orden)->first();
        if ($ficha === null) {
            // Fuera de su alcance, salvo que le toque resolver un pedido de autorización que espera sobre ella.
            $ficha = OrdenDesarme::query()->where('uuid', $orden)->firstOrFail();
            if (! $queSeAutoriza->laPuedeAbrir($ficha, $actor)) {
                throw (new ModelNotFoundException)->setModel(OrdenDesarme::class);
            }
        }

        return ApiResponse::success($this->uno($ficha));
    }

    public function trabajoDelDia(Request $request, TrabajoDelDia $trabajo): JsonResponse
    {
        return ApiResponse::success($trabajo->de(Actor::desde($request)));
    }

    public function tomar(Request $request, string $orden, TomarOrdenAction $tomar): JsonResponse
    {
        $tomada = $tomar->execute($this->visible($request, $orden), Actor::desde($request));

        return ApiResponse::success($this->uno($tomada), 'La orden es tuya.');
    }

    public function lista(Request $request, string $orden, MarcarListaAction $marcar): JsonResponse
    {
        $lista = $marcar->execute($this->visible($request, $orden), Actor::desde($request));

        return ApiResponse::success($this->uno($lista), 'Listo. Le avisamos al vendedor.');
    }

    public function rechazar(RechazarOrdenRequest $request, string $orden, RechazarOrdenAction $rechazar): JsonResponse
    {
        $rechazada = $rechazar->execute($this->visible($request, $orden), $request->motivo(), $request->input('comentario'), $request->foto(), Actor::desde($request));

        return ApiResponse::success($this->uno($rechazada), 'Orden rechazada. Le avisamos al vendedor.');
    }

    private function visible(Request $request, string $uuid): OrdenDesarme
    {
        return $this->alcance->ordenes(Actor::desde($request))->where('uuid', $uuid)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function uno(OrdenDesarme $orden): array
    {
        return $this->presentador->ordenes(new EloquentCollection([$orden]))[0];
    }

    /** @param  list<string>  $esperan  tipos de autorización pendientes sobre la orden */
    private function mensajeDelPedido(OrdenDesarme $orden, array $esperan): string
    {
        $mensaje = match ($orden->estado) {
            EstadoOrden::EsperandoAutorizacion => 'Pedido cargado. Espera la autorización del supervisor porque el trámite no está finalizado.',
            EstadoOrden::EsperandoAuto => 'Pedido cargado. El vehículo está donde no se hace ese desarme: espera que lo lleven.',
            default => 'Pedido enviado al predio.',
        };

        return in_array(Prioridad::TIPO, $esperan, true)
            ? $mensaje.' Pasaste tu límite de «cliente esperando»: sale como normal hasta que un superior autorice la prioridad.'
            : $mensaje;
    }
}
