<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Tramites\Domain\Enums\EnvioReiterativo;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\ReenvioTramite;
use App\Modules\Tramites\Domain\Models\Tramite;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Lo que pasó con el correo del reiterativo, contado desde la cola (§6.3). Solo cuenta como reenvío el que salió. */
final class ResultadoDelReiterativo
{
    private const int ERROR_MAX = 255;

    /** Un reintento de algo ya enviado no lo repite, y lo que dejó de esperar la aprobación no se reitera. */
    public function puedeSalir(int $reenvioId): bool
    {
        $reenvio = ReenvioTramite::query()->with('tramite')->findOrFail($reenvioId);
        if ($reenvio->envio_estado !== EnvioReiterativo::Pendiente) {
            return false;
        }

        if ($reenvio->tramite->estado !== TramiteEstado::Enviado || $reenvio->tramite->caso_anulado_at !== null) {
            $this->fallo($reenvioId, 'No salió: el trámite dejó de esperar la aprobación del ente.');

            return false;
        }

        return true;
    }

    public function salio(int $reenvioId): void
    {
        DB::transaction(function () use ($reenvioId): void {
            $reenvio = $this->pendiente($reenvioId);
            if ($reenvio !== null) {
                $reenvio->update(['envio_estado' => EnvioReiterativo::Enviado, 'envio_error' => null, 'enviado_at' => CarbonImmutable::now()]);
                Tramite::query()->whereKey($reenvio->tramite_id)->increment('reenvios');
            }
        });
    }

    public function fallo(int $reenvioId, string $motivo): void
    {
        DB::transaction(fn (): ?bool => $this->pendiente($reenvioId)?->update([
            'envio_estado' => EnvioReiterativo::Fallido,
            'envio_error' => mb_substr($motivo, 0, self::ERROR_MAX),
        ]));
    }

    private function pendiente(int $reenvioId): ?ReenvioTramite
    {
        return ReenvioTramite::query()->whereKey($reenvioId)->where('envio_estado', EnvioReiterativo::Pendiente)->lockForUpdate()->first();
    }
}
