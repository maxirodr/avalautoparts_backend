<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Application\Services\FichaDelCaso;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Models\Caso;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Corregir los datos de la ficha (§6.1). El tipo de caso y el RP no cambian; las piezas pedidas tampoco (son las
 * del alta). Un caso anulado queda como estaba, para los libros.
 */
final readonly class UpdateCasoAction
{
    public function __construct(private FichaDelCaso $ficha) {}

    public function execute(string $casoUuid, FichaCasoData $data, Actor $actor): Caso
    {
        return DB::transaction(function () use ($casoUuid, $data, $actor): Caso {
            $caso = Caso::query()->where('uuid', $casoUuid)->lockForUpdate()->firstOrFail();

            if ($caso->estado === CasoEstado::Anulado || $caso->estado === CasoEstado::PorIdentificar) {
                throw new ReglaDeNegocioException('caso_no_editable', $caso->estado === CasoEstado::Anulado
                    ? 'El caso está anulado: queda como estaba, con su historia.'
                    : 'Primero completá el alta del vehículo por identificar.');
            }

            if ($caso->tipo_caso !== $data->tipoCaso) {
                throw new ReglaDeNegocioException('caso_tipo_no_cambia', 'El tipo de caso no se cambia desde la ficha.');
            }

            $this->ficha->aplicar($caso, $data, $actor->userId(), conPiezas: false);

            return $caso;
        });
    }
}
