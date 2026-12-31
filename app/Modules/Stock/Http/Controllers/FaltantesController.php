<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Stock\Application\Actions\RegistrarFaltanteAction;
use App\Modules\Stock\Application\Actions\ResolverFaltanteAction;
use App\Modules\Stock\Application\Queries\FaltantesQuery;
use App\Modules\Stock\Contracts\StockPermiso;
use App\Modules\Stock\Domain\Enums\ResolucionFaltante;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Faltante;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Http\Requests\RegistrarFaltanteRequest;
use App\Modules\Stock\Http\Requests\ResolverFaltanteRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** El control de faltantes (§6.4, C.4, E2-STK-04): lo registra quien lo encuentra y lo resuelve supervisión. */
final readonly class FaltantesController
{
    public const string ABIERTOS = 'abiertos';

    public const string RESUELTOS = 'resueltos';

    public function __construct(private FaltantesQuery $faltantes) {}

    public function resumen(): JsonResponse
    {
        return ApiResponse::success($this->faltantes->resumen());
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['estado' => ['nullable', Rule::in([self::ABIERTOS, self::RESUELTOS])]]);
        $resueltos = $request->string('estado')->toString() === self::RESUELTOS;

        $actor = Actor::desde($request);

        return ApiResponse::paginated($this->faltantes->listado($resueltos, ApiResponse::perPage($request), $actor->userId(), $actor->user->can(StockPermiso::AprobarAjuste->value)));
    }

    public function store(RegistrarFaltanteRequest $request, RegistrarFaltanteAction $registrar): JsonResponse
    {
        $pieza = Pieza::query()->where('uuid', mb_strtolower($request->string('pieza')->toString()))->first()
            ?? throw ValidationException::withMessages(['pieza' => 'Esa pieza no está en el stock.']);
        $foto = $request->foto();

        $faltante = $registrar->desdeElCelular(
            $pieza,
            mb_strtolower($request->string('uuid')->toString()),
            $request->string('motivo')->trim()->toString(),
            $foto === null ? null : (string) $foto->get(),
            $foto?->getMimeType(),
            Actor::desde($request)->userId(),
        );

        return ApiResponse::created([
            'uuid' => $faltante->uuid,
            'estado' => $faltante->estado->value,
            'el_sistema_decia' => $faltante->el_sistema_decia,
            'con_foto' => $faltante->archivo_id !== null,
        ], 'Quedó registrado en el control de faltantes.');
    }

    public function resolver(ResolverFaltanteRequest $request, Faltante $faltante, ResolverFaltanteAction $resolver): JsonResponse
    {
        $resolucion = $request->enum('resolucion', ResolucionFaltante::class) ?? ResolucionFaltante::Aparecio;
        $estanteria = ! $request->filled('estanteria') ? null : (Estanteria::query()->where('uuid', $request->string('estanteria')->toString())->first()
            ?? throw ValidationException::withMessages(['estanteria' => 'Esa estantería no existe.']));
        $nota = $request->filled('nota') ? $request->string('nota')->trim()->toString() : null;

        $faltante = $resolver->execute($faltante, $resolucion, $estanteria, $nota, Actor::desde($request)->userId());

        return ApiResponse::success([
            'uuid' => $faltante->uuid,
            'estado' => $faltante->estado->value,
            'resolucion' => $faltante->resolucion?->value,
        ], match ($resolucion) {
            ResolucionFaltante::UbicacionCorregida => 'Ubicación corregida.',
            ResolucionFaltante::Baja => 'Baja del stock aplicada.',
            ResolucionFaltante::Aparecio => 'Quedó anotado que apareció.',
        });
    }
}
