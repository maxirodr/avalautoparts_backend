<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Application\Services\FichaDelCaso;
use App\Modules\Casos\Application\Services\RpDelCaso;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\CasoEstadoHistorial;
use App\Shared\Auth\Actor;
use Illuminate\Support\Facades\DB;

/**
 * Administración da de alta el caso (§6.1): en ese momento se asigna el RP, correlativo y único de por vida, y queda
 * la ficha del vehículo con las piezas que se piden. Si algo falla, no hay caso ni RP (el número vuelve).
 */
final readonly class RegisterCasoAction
{
    public function __construct(
        private FichaDelCaso $ficha,
        private RpDelCaso $rp,
    ) {}

    public function execute(FichaCasoData $data, Actor $actor): Caso
    {
        return DB::transaction(function () use ($data, $actor): Caso {
            $caso = new Caso([
                'estado' => CasoEstado::Activo,
                'estado_desde_at' => now(),
                'estado_pago' => EstadoPago::SeAdeuda,
                'clasificacion_normativa' => 'art_20_bis',
                'tipo_caso' => $data->tipoCaso,
                'rp' => $this->rp->siguiente(),
                'fecha_alta' => RpDelCaso::hoy(),
                'created_by' => $actor->userId(),
            ]);

            $this->ficha->aplicar($caso, $data, $actor->userId(), conPiezas: true);

            CasoEstadoHistorial::query()->create([
                'caso_id' => $caso->id, 'estado_desde' => null, 'estado_hacia' => CasoEstado::Activo, 'created_by' => $actor->userId(),
            ]);

            $this->rp->registrado($caso, $data, $actor->userId());

            return $caso;
        });
    }
}
