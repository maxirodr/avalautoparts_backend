<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Identidad\Events\AutorizacionFueResuelta;
use App\Modules\Identidad\Events\AutorizacionSolicitada;

/** El pedido le llega a quienes pueden autorizarlo; la respuesta, a quien lo pidió (C.0 "Avisos del sistema"). */
final readonly class AvisarAutorizaciones
{
    public const string PEDIDA = 'autorizacion_pedida';

    public const string RESUELTA = 'autorizacion_resuelta';

    private const string SUJETO = 'autorizacion';

    public function __construct(
        private Avisador $avisador,
        private DirectorioDePersonas $directorio,
    ) {}

    public function alPedirse(AutorizacionSolicitada $evento): void
    {
        $superiores = array_values(array_diff($this->directorio->conPermiso($evento->permisoQueAutoriza), [$evento->solicitadaPor]));

        if ($superiores === []) {
            return;
        }

        $this->avisador->avisar(new AvisoParaPersonas(
            tipo: self::PEDIDA,
            titulo: 'Hay un pedido esperando tu autorización',
            cuerpo: "{$evento->solicitante} pide: {$evento->resumen}. Motivo: {$evento->motivo}",
            userIds: $superiores,
            idempotencyKey: self::PEDIDA.":{$evento->autorizacionUuid}",
            sujeto: new SujetoDelAviso(self::SUJETO, $evento->autorizacionUuid),
        ));
    }

    public function alResolverse(AutorizacionFueResuelta $evento): void
    {
        $motivo = $evento->motivo === null ? '' : " Motivo: {$evento->motivo}";

        $this->avisador->avisar(new AvisoParaPersonas(
            tipo: self::RESUELTA,
            titulo: $evento->aprobada ? 'Autorizaron tu pedido' : 'Rechazaron tu pedido',
            cuerpo: "{$evento->resolvio} ".($evento->aprobada ? 'autorizó' : 'rechazó').": {$evento->resumen}.{$motivo}",
            userIds: [$evento->solicitadaPor],
            idempotencyKey: self::RESUELTA.":{$evento->autorizacionUuid}",
            sujeto: new SujetoDelAviso(self::SUJETO, $evento->autorizacionUuid),
        ));
    }
}
