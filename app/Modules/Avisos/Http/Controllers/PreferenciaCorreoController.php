<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Controllers;

use App\Models\User;
use App\Modules\Avisos\Application\Actions\CambiarPreferenciaCorreoAction;
use App\Modules\Avisos\Domain\Models\PreferenciaAviso;
use App\Modules\Avisos\Http\Requests\PreferenciaCorreoRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recibir los avisos también por correo (§4, DH-18): cada persona lo cambia en Mi cuenta (sin permiso de la matriz);
 * quien administra los avisos (`avisos.configurar`) lo ve y lo cambia para cualquiera.
 */
final readonly class PreferenciaCorreoController
{
    public function __construct(private CambiarPreferenciaCorreoAction $cambiar) {}

    public function mia(Request $request): JsonResponse
    {
        return ApiResponse::success(['recibir_email' => $this->recibe(Actor::desde($request)->userId())]);
    }

    public function cambiarMia(PreferenciaCorreoRequest $request): JsonResponse
    {
        $actor = Actor::desde($request);
        $recibir = $request->boolean('recibir_email');
        $this->cambiar->execute($actor->userId(), $recibir, $actor);

        return ApiResponse::success(['recibir_email' => $recibir], $recibir ? 'Vas a recibir tus avisos también por correo.' : 'Tus avisos te llegan solo dentro del sistema.');
    }

    public function index(Request $request): JsonResponse
    {
        $personas = User::query()
            ->where('activo', true)
            ->orderBy('name')
            ->paginate(ApiResponse::perPage($request), ['id', 'uuid', 'name', 'usuario', 'email']);

        $conCorreo = PreferenciaAviso::query()->whereIn('user_id', $personas->pluck('id'))->where('recibir_email', true)->pluck('user_id')->all();
        $personas->setCollection($personas->getCollection()->map(fn (User $u): array => [
            'uuid' => $u->uuid,
            'nombre' => $u->name,
            'usuario' => $u->usuario,
            'email' => $u->email,
            'recibir_email' => in_array($u->id, $conCorreo, true),
        ]));

        return ApiResponse::paginated($personas);
    }

    public function cambiar(PreferenciaCorreoRequest $request, User $user): JsonResponse
    {
        $recibir = $request->boolean('recibir_email');
        $this->cambiar->execute($user->id, $recibir, Actor::desde($request));

        return ApiResponse::success(['uuid' => $user->uuid, 'recibir_email' => $recibir], 'Se guardó la preferencia de correo.');
    }

    private function recibe(int $userId): bool
    {
        return (bool) PreferenciaAviso::query()->whereKey($userId)->value('recibir_email');
    }
}
