<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

use App\Shared\Auth\Actor;
use InvalidArgumentException;

/**
 * Pedido de autorización a un superior (§6.5). `resumen` es lo que lee quien autoriza ("Anular el caso RP 1234");
 * `datos`, la instantánea que el manejador recibe al aprobarse: nunca datos sensibles ni modelos.
 */
final readonly class SolicitudDeAutorizacion
{
    public const int TEXTO_MAX = 500;

    /** @param  array<string, mixed>  $datos */
    public function __construct(
        public string $tipo,
        public SujetoDeAutorizacion $sujeto,
        public string $resumen,
        public string $motivo,
        public Actor $actor,
        public array $datos = [],
    ) {
        if (trim($resumen) === '' || mb_strlen($resumen) > 255) {
            throw new InvalidArgumentException('El resumen del pedido es obligatorio y de hasta 255 caracteres.');
        }
        if (trim($motivo) === '' || mb_strlen($motivo) > self::TEXTO_MAX) {
            throw new InvalidArgumentException('El motivo del pedido es obligatorio y de hasta '.self::TEXTO_MAX.' caracteres.');
        }
    }
}
