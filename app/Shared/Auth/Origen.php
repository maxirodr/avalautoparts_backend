<?php

declare(strict_types=1);

namespace App\Shared\Auth;

use Illuminate\Http\Request;

/**
 * Desde dónde llega una acción (registro de actividad, §5.2): IP y dispositivo.
 * Nunca el cuerpo de la petición.
 */
final readonly class Origen
{
    private const int USER_AGENT_MAX = 255;

    public function __construct(
        public ?string $ip,
        public ?string $userAgent,
    ) {}

    public static function desde(Request $request): self
    {
        $userAgent = $request->userAgent();

        return new self($request->ip(), $userAgent === null ? null : mb_substr($userAgent, 0, self::USER_AGENT_MAX));
    }

    public static function sistema(): self
    {
        return new self(null, null);
    }
}
