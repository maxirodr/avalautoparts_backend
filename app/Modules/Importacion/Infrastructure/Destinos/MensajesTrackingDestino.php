<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Avisos\Contracts\RegistroMensajesPreseteados;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\DestinoImportacion;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;

final readonly class MensajesTrackingDestino implements DestinoImportacion
{
    public function __construct(private RegistroMensajesPreseteados $registro) {}

    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada
    {
        $movimiento = $normalizados['movimiento'] ?? null;
        $texto = $normalizados['texto'] ?? null;

        $id = $this->registro->registrarMensajePreseteado(
            is_string($movimiento) ? $movimiento : '',
            is_string($texto) ? $texto : '',
        );

        return new EntidadAplicada('plantillas_aviso', $id);
    }
}
