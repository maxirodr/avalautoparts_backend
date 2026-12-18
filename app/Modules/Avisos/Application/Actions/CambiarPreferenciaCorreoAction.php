<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Application\Actions;

use App\Modules\Avisos\Domain\Models\PreferenciaAviso;
use App\Shared\Auth\Actor;

/** Recibir los avisos también por correo (§4): lo cambia la persona en Mi cuenta o quien administra los avisos. */
final class CambiarPreferenciaCorreoAction
{
    public function execute(int $userId, bool $recibirEmail, Actor $actor): PreferenciaAviso
    {
        return PreferenciaAviso::query()->updateOrCreate(
            ['user_id' => $userId],
            ['recibir_email' => $recibirEmail, 'updated_by' => $actor->userId()],
        );
    }
}
