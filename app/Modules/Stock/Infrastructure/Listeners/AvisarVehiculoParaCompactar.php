<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Predio\Contracts\PredioPermiso;
use App\Modules\Stock\Domain\Models\Compactacion;
use App\Modules\Stock\Events\VehiculoMarcadoParaCompactar;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * «Al marcarlo, le llega el aviso a quien se encarga» (§6.4): a quienes pueden registrar que el vehículo salió del
 * predio. Una sola vez por marca. A quién le llega se ajusta desde el panel de permisos.
 */
final readonly class AvisarVehiculoParaCompactar implements ShouldHandleEventsAfterCommit
{
    public const string TIPO = 'vehiculo_para_compactar';

    public function __construct(
        private Avisador $avisador,
        private DirectorioDePersonas $directorio,
        private CasoLookup $casos,
    ) {}

    public function handle(VehiculoMarcadoParaCompactar $evento): void
    {
        $compactacion = Compactacion::query()->with('estructura')->find($evento->compactacionId);
        $quienes = array_values(array_diff($this->directorio->conPermiso(PredioPermiso::CambiarUbicacion->value), [$evento->actorId]));
        if ($compactacion === null || $quienes === []) {
            return;
        }

        $caso = $this->casos->porId($compactacion->caso_id);
        $vehiculo = $caso === null ? 'un vehículo' : trim("el RP {$caso->rp} ".trim("{$caso->marca} {$caso->modelo}"));
        $que = $compactacion->estructura === null ? ucfirst($vehiculo) : "{$compactacion->estructura->tipo->nombre()} de {$vehiculo}";

        $this->avisador->avisar(new AvisoParaPersonas(
            tipo: self::TIPO,
            titulo: 'Hay un vehículo listo para compactar',
            cuerpo: "{$que} quedó listo para compactar. Sigue ocupando su lugar hasta que se registre que se lo llevaron.",
            userIds: $quienes,
            idempotencyKey: self::TIPO.":{$compactacion->uuid}",
            sujeto: new SujetoDelAviso(self::TIPO, $compactacion->uuid),
        ));
    }
}
