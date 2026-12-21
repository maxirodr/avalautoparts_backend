<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Tramites\Contracts\AptitudDelCaso;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;

/**
 * Apto = el ente finalizó el trámite (semáforo azul), que ya supone la documentación en Bahía Blanca.
 * En 04C y 04CAM la baja no se gestiona a nombre del desarmadero (§6.1): no hay trámite que esperar.
 */
final readonly class TramiteDeCasoPorEloquent implements TramiteDeCaso
{
    private const array SIN_TRAMITE_PROPIO = ['baja_04c', 'baja_04cam'];

    public function __construct(private CasoLookup $casos) {}

    public function aptitud(int $casoId): AptitudDelCaso
    {
        $tramite = Tramite::query()->where('caso_id', $casoId)->first();

        if ($tramite === null) {
            return in_array($this->casos->porId($casoId)?->tipoCaso, self::SIN_TRAMITE_PROPIO, true)
                ? AptitudDelCaso::apto()
                : AptitudDelCaso::noApto('El trámite de baja todavía no está cargado.');
        }

        return match ($tramite->estado) {
            TramiteEstado::Finalizado => AptitudDelCaso::apto(),
            TramiteEstado::Enviado => AptitudDelCaso::noApto('El trámite de baja está en el ente, esperando la aprobación.'),
            TramiteEstado::Rechazado => AptitudDelCaso::noApto('El ente rechazó el trámite de baja: hay que rehacerlo.'),
            TramiteEstado::Armando, TramiteEstado::ListaCongelada => AptitudDelCaso::noApto($tramite->documentacion_en_bahia_at === null
                ? 'La documentación todavía no está en Bahía Blanca y el trámite de baja no se envió.'
                : 'El trámite de baja todavía no se envió al ente.'),
        };
    }

    public function pasos(array $casoIds): array
    {
        return $casoIds === [] ? [] : Tramite::query()->whereIn('caso_id', $casoIds)->get(['caso_id', 'estado'])
            ->mapWithKeys(static fn (Tramite $t): array => [$t->caso_id => $t->estado->value])->all();
    }
}
