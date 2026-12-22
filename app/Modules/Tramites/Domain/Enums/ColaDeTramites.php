<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

/**
 * Las bandejas del trámite (§6.3, C.2). Las dos primeras son según dónde está la planilla; las otras cuatro separan
 * lo que falta finalizar según el vehículo y el vencimiento, y cada trámite está en una sola de ellas. En la última se busca lo ya
 * terminado: la planilla del 04D llega con la aprobación y se carga después.
 */
enum ColaDeTramites: string
{
    case PorEnviar = 'por_enviar';
    case EsperandoAprobacion = 'esperando_aprobacion';
    case PorVencer = 'por_vencer';
    case Finalizar = 'finalizar';
    case EnCamino = 'en_camino';
    case PuedeEsperar = 'puede_esperar';
    case Finalizadas = 'finalizadas';
}
