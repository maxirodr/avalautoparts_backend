<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Tramites\Application\Services\ReenvioEnCurso;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Enums\MedioReenvio;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Auth\Actor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Alguien reiteró el trámite por fuera del sistema: queda anotado y el plazo vuelve a contar desde hoy (§6.3). No manda nada. */
final readonly class RegisterReenvioPorFueraAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private ReenvioEnCurso $reenvios,
        private PapelesDelTramite $papeles,
    ) {}

    public function execute(string $tramiteUuid, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);
            $this->reenvios->controlarQueSeReitere($tramite);
            if ($this->reenvios->yaEstaHecho($tramite)) {
                return $tramite;
            }

            $ahora = CarbonImmutable::now();
            $papel = $this->papeles->ultimos($tramite->caso_id, [ResendPlanillaAction::PAPEL])[ResendPlanillaAction::PAPEL] ?? null;
            $this->reenvios->tomar($tramite, $actor->userId())->forceFill([
                'medio' => MedioReenvio::PorFuera,
                'confirmado_por' => $actor->userId(),
                'confirmado_at' => $ahora,
                'enviado_at' => $ahora,
                'correo_registro' => null,
                'envio_estado' => null,
                'envio_error' => null,
                'documento_caso_id' => $papel?->documentoId,
                'updated_by' => $actor->userId(),
            ])->save();
            $tramite->forceFill(['reenvios' => $tramite->reenvios + 1, 'updated_by' => $actor->userId()])->save();

            return $tramite;
        });
    }
}
