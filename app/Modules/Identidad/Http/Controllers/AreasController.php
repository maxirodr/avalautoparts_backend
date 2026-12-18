<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Controllers;

use App\Models\User;
use App\Modules\Identidad\Application\Actions\SetAdministradoresDeAreaAction;
use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Http\Requests\AdministradoresDeAreaRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Nombrar administradores por área (§5.2, C.11 "Nombrar un administrador de área"). */
final readonly class AreasController
{
    public function index(): JsonResponse
    {
        return ApiResponse::success($this->areas());
    }

    public function administradores(AdministradoresDeAreaRequest $request, Area $area, SetAdministradoresDeAreaAction $set): JsonResponse
    {
        $set->execute($area->uuid, $request->personas(), Actor::desde($request));

        return ApiResponse::success($this->areas(), "Se guardaron los administradores de {$area->nombre}.");
    }

    /** @return list<array<string, mixed>> */
    private function areas(): array
    {
        $porArea = [];
        foreach (DB::table('user_area_admin')->get(['user_id', 'area_id']) as $fila) {
            $porArea[(int) $fila->area_id][] = (int) $fila->user_id;
        }
        $personas = User::query()->whereIn('id', array_merge([], ...array_values($porArea)))->orderBy('name')->get();

        return array_values(Area::query()->orderBy('nombre')->get()->map(fn (Area $area): array => [
            'uuid' => $area->uuid,
            'nombre' => $area->nombre,
            'activo' => $area->activo,
            'administradores' => array_values($personas->whereIn('id', $porArea[$area->id] ?? [])
                ->map(fn (User $u): array => ['uuid' => $u->uuid, 'nombre' => $u->name, 'activo' => $u->activo])->all()),
        ])->all());
    }
}
