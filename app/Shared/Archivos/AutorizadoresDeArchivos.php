<?php

declare(strict_types=1);

namespace App\Shared\Archivos;

use App\Models\User;
use Illuminate\Contracts\Container\Container;

/** Qué autorizador responde por los archivos de cada módulo. Sin autorizador, no se entrega nada. */
final class AutorizadoresDeArchivos
{
    /** @var array<string, class-string<AutorizadorDeArchivos>> */
    private array $porModulo = [];

    public function __construct(private readonly Container $container) {}

    /** @param  class-string<AutorizadorDeArchivos>  $autorizador */
    public function registrar(string $modulo, string $autorizador): void
    {
        $this->porModulo[$modulo] = $autorizador;
    }

    public function puedeVer(User $persona, Archivo $archivo): bool
    {
        $autorizador = $this->porModulo[$archivo->propietario_modulo] ?? null;

        return $autorizador !== null && $this->container->make($autorizador)->puedeVer($persona, $archivo);
    }
}
