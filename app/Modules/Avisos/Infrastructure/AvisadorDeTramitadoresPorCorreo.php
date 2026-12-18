<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Infrastructure;

use App\Modules\Avisos\Application\Actions\EmitirAvisoParaTramitadoresAction;
use App\Modules\Avisos\Contracts\AvisadorDeTramitadores;
use App\Modules\Avisos\Contracts\AvisoParaTramitadores;

final readonly class AvisadorDeTramitadoresPorCorreo implements AvisadorDeTramitadores
{
    public function __construct(private EmitirAvisoParaTramitadoresAction $paraTramitadores) {}

    public function avisarATramitadores(AvisoParaTramitadores $aviso): ?string
    {
        return $this->paraTramitadores->execute($aviso);
    }
}
