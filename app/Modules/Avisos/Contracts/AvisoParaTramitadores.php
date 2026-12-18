<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

/**
 * Un aviso de avance del caso al tramitador de la compañía (§6.1). A quiénes les llega lo decide la
 * configuración de la compañía; el texto sale de la plantilla del `tipoAviso` con estas `variables` (`rp`, `dominio`…).
 */
final readonly class AvisoParaTramitadores
{
    /** @param  array<string, string|int>  $variables */
    public function __construct(
        public int $companiaId,
        public string $tipoAviso,
        public array $variables,
        public string $idempotencyKey,
        public ?SujetoDelAviso $sujeto = null,
        public ?string $eventoId = null,
    ) {
        Validacion::tipo($tipoAviso);
        Validacion::clave($idempotencyKey);
    }
}
