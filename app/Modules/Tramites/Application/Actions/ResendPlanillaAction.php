<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Enums\MotivoReenvio;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\ReenvioTramite;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Auth\Actor;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Exceptions\RequiereConfirmacion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Se volvió a mandar la planilla (§6.3). Antes pide confirmar: el aviso se apoya en lo que se registró, y el trámite
 * podría estar aprobado. Queda con qué archivo salió: el último formulario firmado del caso, que se puede reemplazar
 * antes subiendo otro. Repetirlo en el mismo día no suma otro reenvío.
 */
final readonly class ResendPlanillaAction
{
    public const string PAPEL = 'formulario_baja_firmado';

    public function __construct(
        private TramiteBloqueado $tramites,
        private PapelesDelTramite $papeles,
    ) {}

    public function execute(string $tramiteUuid, bool $confirmado, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $confirmado, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);

            if ($tramite->estado !== TramiteEstado::Enviado) {
                throw new ReglaDeNegocioException('tramite_no_espera_aprobacion', 'Solo se reenvía un trámite que está esperando la aprobación del ente.');
            }

            $propuesto = $tramite->reenvioPropuesto();
            if ($propuesto === null && $this->yaSeReenvioHoy($tramite)) {
                return $tramite;
            }

            if (! $confirmado) {
                throw new RequiereConfirmacion('confirmar_reenvio', 'Antes de reenviar, fijate en la consulta del ente que el trámite no esté ya aprobado. ¿Lo reenviamos?');
            }

            $ahora = CarbonImmutable::now();
            $reenvio = $propuesto ?? new ReenvioTramite([
                'tramite_id' => $tramite->id,
                'numero' => (int) $tramite->reenviosDeLaPlanilla()->max('numero') + 1,
                'motivo' => MotivoReenvio::Manual,
                'detectado_at' => $ahora,
                'created_by' => $actor->userId(),
            ]);
            $reenvio->forceFill([
                'confirmado_por' => $actor->userId(),
                'confirmado_at' => $ahora,
                'enviado_at' => $ahora,
                'documento_caso_id' => ($this->papeles->ultimos($tramite->caso_id, [self::PAPEL])[self::PAPEL] ?? null)?->documentoId,
                'updated_by' => $actor->userId(),
            ])->save();
            $tramite->forceFill(['reenvios' => $tramite->reenvios + 1, 'updated_by' => $actor->userId()])->save();

            return $tramite;
        });
    }

    private function yaSeReenvioHoy(Tramite $tramite): bool
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->startOfDay()->utc();

        return $tramite->reenviosDeLaPlanilla()->where('enviado_at', '>=', $hoy)->exists();
    }
}
