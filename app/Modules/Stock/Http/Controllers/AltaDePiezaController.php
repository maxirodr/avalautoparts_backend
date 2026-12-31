<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Application\Actions\AltaDePiezaEnDepositoAction;
use App\Modules\Stock\Application\Queries\AltaDePiezaQuery;
use App\Modules\Stock\Application\Services\LugarDePieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Http\Requests\AltaDePiezaRequest;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** El alta de una pieza, con o sin documentación, desde la misma pantalla del depósito (§6.4, E2-STK-02). */
final readonly class AltaDePiezaController
{
    public function __construct(private CasoLookup $casos) {}

    public function opciones(Request $request, AltaDePiezaQuery $alta): JsonResponse
    {
        $request->validate(['rp' => ['required', 'integer', 'min:1']], ['rp.required' => 'Tipeá el RP del vehículo.']);

        return ApiResponse::success($alta->opciones($this->caso($request->integer('rp'))));
    }

    public function store(
        AltaDePiezaRequest $request,
        string $deposito,
        Ubicaciones $ubicaciones,
        CatalogoPiezas $catalogo,
        AltaDePiezaEnDepositoAction $alta,
        LugarDePieza $lugares,
    ): JsonResponse {
        $lugar = $ubicaciones->porUuid($deposito) ?? throw new NotFoundHttpException;
        $catalogoUuid = mb_strtolower($request->string('pieza_catalogo')->toString());
        $pieza = $catalogo->porUuids([$catalogoUuid])[$catalogoUuid]
            ?? throw ValidationException::withMessages(['pieza_catalogo' => 'Esa pieza no está en el catálogo.']);
        $estanteria = ! $request->filled('estanteria') ? null : (Estanteria::query()->where('uuid', $request->string('estanteria')->toString())->first()
            ?? throw ValidationException::withMessages(['estanteria' => 'Esa estantería no existe.']));

        $nueva = $alta->execute(
            mb_strtolower($request->string('uuid')->toString()),
            $lugar->id,
            $this->caso($request->integer('rp')),
            $pieza,
            $request->enum('estado_conservacion', EstadoConservacion::class) ?? EstadoConservacion::Bueno,
            $request->filled('observacion') ? $request->string('observacion')->trim()->toString() : null,
            $estanteria,
            Actor::desde($request)->userId(),
        );

        return ApiResponse::created([
            'uuid' => $nueva->uuid,
            'nombre' => $pieza->descripcion,
            'rp' => $nueva->rp,
            'con_documentacion' => $nueva->con_documentacion,
            'identificacion' => $nueva->identificacionSinOblea(),
            'situacion' => $nueva->situacion->value,
            'donde' => $lugares->texto($nueva),
        ], 'Pieza dada de alta.');
    }

    private function caso(int $rp): CasoResumen
    {
        return $this->casos->porRp($rp) ?? throw ValidationException::withMessages(['rp' => 'No hay un vehículo con ese RP.']);
    }
}
