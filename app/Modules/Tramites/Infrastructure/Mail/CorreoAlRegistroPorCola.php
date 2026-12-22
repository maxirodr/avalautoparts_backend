<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Mail;

use App\Modules\Tramites\Domain\Models\ReenvioTramite;
use App\Modules\Tramites\Domain\Ports\CorreoAlRegistro;
use Illuminate\Support\Facades\Mail;

final class CorreoAlRegistroPorCola implements CorreoAlRegistro
{
    public function encolar(int $reenvioId, string $asunto, string $cuerpo): void
    {
        $casilla = ReenvioTramite::query()->findOrFail($reenvioId)->correo_registro;

        Mail::to((string) $casilla)->queue((new ReiterativoMail($reenvioId, $asunto, $cuerpo))->afterCommit());
    }
}
