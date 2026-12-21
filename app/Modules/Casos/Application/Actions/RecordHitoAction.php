<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\HitoData;
use App\Modules\Casos\Application\Services\HitosDelCaso;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\HitoCaso;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Administración registra un movimiento del caso (§6.1: documentación recibida, retiro, envío al ente, recupero…),
 * con su fecha. Sale el aviso al tramitador según lo que configuró la compañía (E1-CAS-04).
 */
final readonly class RecordHitoAction
{
    public function __construct(private HitosDelCaso $hitos) {}

    public function execute(string $casoUuid, HitoData $data, Actor $actor): HitoCaso
    {
        if (! in_array($data->tipo, TipoHito::manuales(), true)) {
            throw new ReglaDeNegocioException('hito_automatico', 'Ese movimiento lo registra el sistema solo.');
        }

        return DB::transaction(function () use ($casoUuid, $data, $actor): HitoCaso {
            $caso = Caso::query()->where('uuid', $casoUuid)->lockForUpdate()->firstOrFail();

            return $this->hitos->registrar($caso, $data->tipo, $data->ocurridoAt, $data->comentario, $actor->userId());
        });
    }
}
