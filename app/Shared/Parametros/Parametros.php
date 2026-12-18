<?php

declare(strict_types=1);

namespace App\Shared\Parametros;

use Illuminate\Contracts\Cache\Repository as Cache;
use LogicException;
use UnexpectedValueException;

/**
 * Lectura tipada y cacheada de los parámetros de negocio (arquitectura §7).
 * Se invalida al guardar (ActualizarParametro). Un parámetro sin valor ("a definir", §8) lanza
 * ParametroSinValorException: nunca se inventa un número.
 */
final class Parametros
{
    public const string CACHE_KEY = 'parametros:valores';

    private const int CACHE_TTL_SECONDS = 600;

    public function __construct(
        private readonly Cache $cache,
        private readonly CatalogoParametros $catalogo,
    ) {}

    public function dinero(ParametroDelModulo $parametro): int
    {
        return $this->entero($parametro);
    }

    public function dias(ParametroDelModulo $parametro): int
    {
        return $this->entero($parametro);
    }

    public function porcentaje(ParametroDelModulo $parametro): int
    {
        return $this->entero($parametro);
    }

    public function entero(ParametroDelModulo $parametro): int
    {
        $valor = $this->valor($parametro);

        return is_int($valor) ? $valor : throw $this->tipoInesperado($parametro);
    }

    public function booleano(ParametroDelModulo $parametro): bool
    {
        $valor = $this->valor($parametro);

        return is_bool($valor) ? $valor : throw $this->tipoInesperado($parametro);
    }

    /** @return list<mixed> */
    public function lista(ParametroDelModulo $parametro): array
    {
        $valor = $this->valor($parametro);

        return is_array($valor) && array_is_list($valor) ? $valor : throw $this->tipoInesperado($parametro);
    }

    public function hora(ParametroDelModulo $parametro): string
    {
        $valor = $this->valor($parametro);

        return is_string($valor) ? $valor : throw $this->tipoInesperado($parametro);
    }

    /** Valor crudo; null solo si el parámetro está "a definir". */
    public function valorOpcional(ParametroDelModulo $parametro): mixed
    {
        $clave = (string) $parametro->value;
        $valores = $this->valores();

        if (! array_key_exists($clave, $valores)) {
            throw new LogicException("El parámetro [{$clave}] no está sembrado: corré el seeder de parámetros.");
        }

        return $valores[$clave];
    }

    public function olvidar(): void
    {
        $this->cache->forget(self::CACHE_KEY);
    }

    private function valor(ParametroDelModulo $parametro): mixed
    {
        $valor = $this->valorOpcional($parametro);

        if ($valor === null) {
            $declarado = $this->catalogo->get((string) $parametro->value) ?? $parametro->definicion();

            throw new ParametroSinValorException($declarado->clave, $declarado->descripcion);
        }

        return $valor;
    }

    /** @return array<string, mixed> */
    private function valores(): array
    {
        /** @var array<string, mixed> */
        return $this->cache->remember(
            self::CACHE_KEY,
            self::CACHE_TTL_SECONDS,
            static fn (): array => Parametro::query()->pluck('valor', 'clave')->all(),
        );
    }

    private function tipoInesperado(ParametroDelModulo $parametro): UnexpectedValueException
    {
        return new UnexpectedValueException("El parámetro [{$parametro->value}] no tiene el tipo que se pidió.");
    }
}
