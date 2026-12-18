<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Application\Actions;

use App\Models\User;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Enums\EstadoDestinatario;
use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Avisos\Domain\Models\PreferenciaAviso;
use App\Modules\Avisos\Domain\Ports\CorreoDeAvisos;
use Illuminate\Support\Facades\DB;

/**
 * El aviso queda en la bandeja de cada persona (§4) y, a quien lo eligió, también por correo.
 * La clave de idempotencia es única en la base: un reintento devuelve el aviso que ya existe y no avisa de nuevo.
 */
final readonly class EmitirAvisoParaPersonasAction
{
    public function __construct(private CorreoDeAvisos $correo) {}

    public function execute(AvisoParaPersonas $data): string
    {
        return DB::transaction(function () use ($data): string {
            $aviso = Aviso::query()->createOrFirst(['idempotency_key' => $data->idempotencyKey], [
                'tipo' => $data->tipo,
                'titulo' => $data->titulo,
                'cuerpo' => $data->cuerpo,
                'sujeto_tipo' => $data->sujeto?->tipo,
                'sujeto_uuid' => $data->sujeto?->uuid,
                'evento_id' => $data->eventoId,
            ]);

            if (! $aviso->wasRecentlyCreated) {
                return $aviso->uuid;
            }

            $userIds = array_values(array_unique($data->userIds));
            foreach ($userIds as $userId) {
                $aviso->destinatarios()->create([
                    'user_id' => $userId,
                    'canal' => Canal::Sistema,
                    'estado' => EstadoDestinatario::Pendiente,
                ]);
            }

            foreach ($this->conCorreo($userIds) as $user) {
                $destinatario = $aviso->destinatarios()->create([
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'canal' => Canal::Email,
                    'estado' => EstadoDestinatario::Pendiente,
                ]);
                $this->correo->encolar($destinatario->id);
            }

            return $aviso->uuid;
        });
    }

    /**
     * @param  list<int>  $userIds
     * @return iterable<User>
     */
    private function conCorreo(array $userIds): iterable
    {
        return User::query()
            ->whereIn('id', $userIds)
            ->where('activo', true)
            ->whereIn('id', PreferenciaAviso::query()->where('recibir_email', true)->select('user_id'))
            ->get(['id', 'email']);
    }
}
