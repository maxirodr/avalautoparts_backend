<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Infrastructure;

use App\Modules\Avisos\Application\Actions\EmitirAvisoParaPersonasAction;
use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;

final readonly class AvisadorPorBandeja implements Avisador
{
    public function __construct(private EmitirAvisoParaPersonasAction $paraPersonas) {}

    public function avisar(AvisoParaPersonas $aviso): string
    {
        return $this->paraPersonas->execute($aviso);
    }
}
