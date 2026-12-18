<?php

declare(strict_types=1);

namespace App\Shared\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use LogicException;

/**
 * Quién ejecuta un caso de uso (ADR-003 §3): viaja explícito a la Action; el dominio no lee auth().
 * En un controller: `Actor::desde($request)`.
 */
final readonly class Actor
{
    /** Clave de sesión de la sucursal elegida al entrar (la escribe Identidad). */
    public const string SESION_SUCURSAL = 'identidad.sucursal_id';

    public function __construct(
        public User $user,
        public Origen $origen,
        public ?int $sucursalId = null,
    ) {}

    public static function desde(Request $request): self
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new LogicException('Actor::desde() necesita una petición autenticada.');
        }

        $sucursal = $request->hasSession() ? $request->session()->get(self::SESION_SUCURSAL) : null;

        return new self($user, Origen::desde($request), is_int($sucursal) ? $sucursal : null);
    }

    public function userId(): int
    {
        return (int) $this->user->getKey();
    }
}
