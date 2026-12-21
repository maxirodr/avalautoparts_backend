<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\AvisadorDeTramitadores;
use App\Modules\Avisos\Contracts\AvisoParaTramitadores;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Events\HitoRegistrado;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Cada avance del caso sale por correo al tramitador, según lo que configuró su compañía (§6.1). */
final class AvisarMovimientoAlTramitador implements ShouldQueue
{
    public string $queue = 'avisos';

    public function __construct(private readonly AvisadorDeTramitadores $avisador) {}

    public function handle(HitoRegistrado $evento): void
    {
        $tipoAviso = $evento->avisar ? TipoHito::from($evento->tipo)->tipoDeAviso() : null;
        $caso = Caso::query()->with(['vehiculo' => ['marca', 'modelo']])->find($evento->casoId);

        if ($tipoAviso === null || $caso === null || $caso->compania_id === null) {
            return;
        }

        // La variable sin valor queda escrita en el texto a propósito (Avisos): solo se manda lo que hay.
        $variables = array_filter([
            'rp' => $caso->rp,
            'dominio' => $caso->vehiculo?->dominio,
            'marca' => $caso->vehiculo?->marca?->nombre,
            'modelo' => $caso->vehiculo?->modelo?->nombre,
            'siniestro' => $caso->numero_siniestro,
        ], static fn (int|string|null $valor): bool => $valor !== null);

        $this->avisador->avisarATramitadores(new AvisoParaTramitadores(
            $caso->compania_id,
            $tipoAviso,
            $variables,
            "{$tipoAviso}:movimiento:{$evento->hitoUuid}",
            new SujetoDelAviso('caso', $caso->uuid),
        ));
    }
}
