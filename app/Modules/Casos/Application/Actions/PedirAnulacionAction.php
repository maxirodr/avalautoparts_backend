<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\ResultadoDeSolicitud;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Contracts\SujetoDeAutorizacion;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;

/** Administración pide anular un caso que se cayó, con su motivo (§6.1). Sigue en curso hasta que lo autorizan. */
final readonly class PedirAnulacionAction
{
    public const string TIPO = 'anular_caso';

    public const string SUJETO = 'caso';

    public function __construct(private Autorizaciones $autorizaciones) {}

    public function execute(string $casoUuid, string $motivo, Actor $actor): ResultadoDeSolicitud
    {
        $caso = Caso::query()->where('uuid', $casoUuid)->firstOrFail();

        // El "por identificar" no tiene RP y no puede quedar anulado sin él: primero se completa el alta.
        if ($caso->rp === null) {
            throw new ReglaDeNegocioException('caso_sin_rp', 'Primero completá el alta del vehículo por identificar.');
        }

        if (! $caso->estado->puedePasarA(CasoEstado::Anulado)) {
            throw new ReglaDeNegocioException('caso_no_anulable', 'Este caso ya está cerrado: no se puede anular.');
        }

        return $this->autorizaciones->solicitar(new SolicitudDeAutorizacion(
            tipo: self::TIPO,
            sujeto: new SujetoDeAutorizacion(self::SUJETO, $caso->id, $caso->uuid),
            resumen: "Anular el caso RP {$caso->rp}",
            motivo: $motivo,
            actor: $actor,
        ));
    }
}
