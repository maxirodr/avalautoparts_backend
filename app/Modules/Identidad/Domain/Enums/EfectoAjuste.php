<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Enums;

/** Ajuste por persona (§5.2): sumar o quitar un acceso concreto sin crear un rol. */
enum EfectoAjuste: string
{
    case Concede = 'concede';
    case Quita = 'quita';
}
