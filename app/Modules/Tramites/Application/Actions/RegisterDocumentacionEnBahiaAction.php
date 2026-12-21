<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Auth\Actor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** La documentación física llegó a Bahía Blanca (§6.3): recién ahí se puede enviar la planilla. */
final readonly class RegisterDocumentacionEnBahiaAction
{
    public function __construct(private TramiteBloqueado $tramites) {}

    public function execute(string $tramiteUuid, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);

            if ($tramite->documentacion_en_bahia_at === null) {
                $tramite->forceFill(['documentacion_en_bahia_at' => CarbonImmutable::now(), 'updated_by' => $actor->userId()])->save();
            }

            return $tramite;
        });
    }
}
