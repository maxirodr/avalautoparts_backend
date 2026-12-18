<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Controllers;

use App\Modules\Avisos\Application\Actions\GuardarAvisosDeCompaniaAction;
use App\Modules\Avisos\Application\Queries\EnviosDeCompaniaQuery;
use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Models\ConfiguracionTramitador;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use App\Modules\Avisos\Http\Requests\GuardarAvisosDeCompaniaRequest;
use App\Modules\Avisos\Http\Resources\EnvioResource;
use App\Modules\Casos\Contracts\DirectorioTramitadores;
use App\Modules\Casos\Contracts\TramitadorDeCompania;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** A quién le llega cada aviso de una compañía (§6.1) y el registro de lo que se le avisó. */
final readonly class AvisosDeCompaniaController
{
    public function show(int $compania, DirectorioTramitadores $directorio): JsonResponse
    {
        $configurados = ConfiguracionTramitador::query()->where('compania_id', $compania)->get()
            ->groupBy('tramitador_id')
            ->map(fn ($filas): array => $filas->pluck('tipo_aviso')->sort()->values()->all());

        $tramitadores = array_map(fn (TramitadorDeCompania $t): array => [
            'id' => $t->id,
            'nombre' => $t->nombre,
            'email' => $t->email,
            'activo' => $t->activo,
            'avisos' => $configurados->get($t->id, []),
        ], $directorio->tramitadoresDe($compania));

        $disponibles = PlantillaAviso::query()->where('canal', Canal::Email)->orderBy('nombre')
            ->get(['tipo_aviso', 'nombre', 'activo'])
            ->map(fn (PlantillaAviso $p): array => ['tipo_aviso' => $p->tipo_aviso, 'nombre' => $p->nombre, 'activo' => $p->activo]);

        return ApiResponse::success(['tramitadores' => $tramitadores, 'avisos_disponibles' => $disponibles]);
    }

    public function update(GuardarAvisosDeCompaniaRequest $request, int $compania, GuardarAvisosDeCompaniaAction $guardar): JsonResponse
    {
        $guardar->execute($compania, $request->avisosPorTramitador(), Actor::desde($request));

        return ApiResponse::success(null, 'Se guardó a quién le llega cada aviso.');
    }

    public function envios(Request $request, int $compania, EnviosDeCompaniaQuery $envios): JsonResponse
    {
        $sujeto = $request->query('sujeto_uuid');

        return ApiResponse::paginated(
            $envios->de($compania, is_string($sujeto) ? $sujeto : null)->paginate(ApiResponse::perPage($request)),
            EnvioResource::class,
        );
    }
}
