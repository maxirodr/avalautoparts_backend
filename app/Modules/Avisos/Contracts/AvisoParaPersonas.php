<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

use InvalidArgumentException;

/**
 * Un aviso dentro del sistema para las personas que tienen que enterarse (§4).
 * `idempotencyKey` identifica el hecho, no el pedido: `tipo:sujeto:fecha` (ej. `tramite_por_vencer:<uuid>:2026-12-18`).
 * Repetirla no crea otro aviso. Título y cuerpo, en el idioma del cliente.
 */
final readonly class AvisoParaPersonas
{
    /** @param  list<int>  $userIds */
    public function __construct(
        public string $tipo,
        public string $titulo,
        public string $cuerpo,
        public array $userIds,
        public string $idempotencyKey,
        public ?SujetoDelAviso $sujeto = null,
        public ?string $eventoId = null,
    ) {
        if ($userIds === []) {
            throw new InvalidArgumentException('Un aviso necesita al menos una persona que lo reciba.');
        }
        Validacion::tipo($tipo);
        Validacion::clave($idempotencyKey);
        Validacion::titulo($titulo);
    }
}
