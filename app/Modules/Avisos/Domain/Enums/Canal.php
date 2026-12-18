<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Domain\Enums;

/** Por dónde llega un aviso. Nunca WhatsApp (§9). */
enum Canal: string
{
    case Sistema = 'sistema';
    case Email = 'email';
}
