<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure;

use App\Modules\Identidad\Contracts\SucursalDeSesion;
use App\Shared\Auth\Actor;
use Illuminate\Http\Request;

final readonly class SucursalDeSesionHttp implements SucursalDeSesion
{
    public function __construct(private Request $request) {}

    public function actual(): ?int
    {
        if (! $this->request->hasSession()) {
            return null;
        }

        $valor = $this->request->session()->get(Actor::SESION_SUCURSAL);

        return is_int($valor) ? $valor : null;
    }
}
