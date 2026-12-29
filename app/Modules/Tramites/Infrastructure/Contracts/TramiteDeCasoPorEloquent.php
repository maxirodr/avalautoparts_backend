<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;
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

    private const string SIN_CARGAR = 'El trámite de baja todavía no está cargado.';

    public function __construct(private CasoLookup $casos) {}

    public function aptitud(int $casoId): AptitudDelCaso
    {
        $caso = $this->casos->porId($casoId);

        return $caso === null ? AptitudDelCaso::noApto(self::SIN_CARGAR) : $this->aptitudes([$caso])[$casoId];
    }

    public function aptitudes(array $casos): array
    {
        $tramites = $casos === [] ? collect() : Tramite::query()
            ->whereIn('caso_id', array_map(static fn (CasoResumen $caso): int => $caso->id, $casos))
            ->get()->keyBy('caso_id');

        $aptitudes = [];
        foreach ($casos as $caso) {
            $aptitudes[$caso->id] = $this->segun($tramites->get($caso->id), $caso->tipoCaso);
        }

        return $aptitudes;
    }

    private function segun(?Tramite $tramite, ?string $tipoCaso): AptitudDelCaso
    {
        if ($tramite === null) {
            return in_array($tipoCaso, self::SIN_TRAMITE_PROPIO, true) ? AptitudDelCaso::apto() : AptitudDelCaso::noApto(self::SIN_CARGAR);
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
