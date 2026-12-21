<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\DestinatariosDeAvisos;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Events\CasoVolvioALaBaja;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Tramites\Contracts\TramitesPermiso;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

/** Administración se entera de que tiene que elegir el tipo de baja de un 08 que vuelve (§6.11). */
final class AvisarBajaPorDefinir implements ShouldQueueAfterCommit
{
    private const string TIPO = 'baja_por_definir';

    public string $queue = 'avisos';

    public int $tries = 5;

    public function __construct(
        private readonly Avisador $avisador,
        private readonly DestinatariosDeAvisos $destinatarios,
        private readonly DirectorioDePersonas $personas,
        private readonly CasoLookup $casos,
    ) {}

    public function handle(CasoVolvioALaBaja $evento): void
    {
        $caso = $this->casos->porId($evento->casoId);
        $personas = $this->destinatarios->personasPara(self::TIPO) ?: $this->personas->conPermiso(TramitesPermiso::Gestionar->value);

        if ($personas !== []) {
            $this->avisador->avisar(new AvisoParaPersonas(
                tipo: self::TIPO,
                titulo: trim("Falta elegir el tipo de baja: RP {$caso?->rp} {$caso?->dominio}"),
                cuerpo: 'Se decidió desarmar este 08. Elegí si la baja es 04D o IPV para abrir su trámite.',
                userIds: $personas,
                idempotencyKey: self::TIPO.":{$evento->casoUuid}",
                sujeto: new SujetoDelAviso('caso', $evento->casoUuid),
            ));
        }
    }
}
