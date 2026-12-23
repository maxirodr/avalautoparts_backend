<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Queries;

use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Contracts\IdentidadInicio;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Shared\Auth\Actor;
use App\Shared\Inicio\AccesoDeInicio;
use App\Shared\Inicio\CatalogoDeInicio;
use App\Shared\Inicio\NumeroDeInicio;
use App\Shared\Inicio\NumerosDeInicio;

/**
 * El inicio de cada persona (C.0): dónde abre, sus accesos y sus números. Todo sale de sus permisos efectivos
 * y de las pantallas que declaran los módulos; nunca del nombre de un rol.
 */
final readonly class InicioQuery
{
    /** "Los cuatro accesos que usa todo el día" (C.0). */
    private const int ACCESOS_MAX = 4;

    /** @param  iterable<NumerosDeInicio>  $numeros */
    public function __construct(
        private CatalogoDeInicio $catalogo,
        private PermisoResolver $permisos,
        private AdministracionDePersonas $administracion,
        private iterable $numeros,
    ) {}

    /** @return array{abre: array{clave: string, nombre: string}|null, accesos: list<array{clave: string, nombre: string}>, numeros: list<array<string, mixed>>} */
    public function de(Actor $actor): array
    {
        $accesos = array_values(array_filter($this->catalogo->todos(), fn (AccesoDeInicio $a): bool => $this->puede($actor->userId(), $a)));
        $destinos = array_filter($accesos, fn (AccesoDeInicio $a): bool => $a->abre !== null);
        usort($destinos, fn (AccesoDeInicio $a, AccesoDeInicio $b): int => $a->abre <=> $b->abre);

        return [
            'abre' => isset($destinos[0]) ? $this->acceso($destinos[0]) : null,
            'accesos' => array_map($this->acceso(...), $this->losQueEntran($accesos)),
            'numeros' => $this->numerosDe($actor),
        ];
    }

    /**
     * Si sobran accesos, entra primero uno de cada módulo y después el segundo de los que ya tienen uno; se muestran
     * en el orden acordado. Así quien mira varias áreas ve una entrada por área (DH-30).
     *
     * @param  list<AccesoDeInicio>  $accesos
     * @return list<AccesoDeInicio>
     */
    private function losQueEntran(array $accesos): array
    {
        if (count($accesos) <= self::ACCESOS_MAX) {
            return $accesos;
        }
        $vistos = [];
        $turnos = [];
        foreach ($accesos as $indice => $acceso) {
            $modulo = $this->catalogo->moduloDe($acceso);
            $vistos[$modulo] = ($vistos[$modulo] ?? 0) + 1;
            $turnos[$indice] = $vistos[$modulo];
        }
        $indices = array_keys($accesos);
        usort($indices, fn (int $a, int $b): int => [$turnos[$a], $a] <=> [$turnos[$b], $b]);
        $elegidos = array_slice($indices, 0, self::ACCESOS_MAX);
        sort($elegidos);

        return array_map(fn (int $indice): AccesoDeInicio => $accesos[$indice], $elegidos);
    }

    private function puede(int $userId, AccesoDeInicio $acceso): bool
    {
        foreach ($acceso->permisos as $permiso) {
            if ($this->permisos->tiene($userId, $permiso)) {
                return true;
            }
        }

        // El administrador de un área entra a Usuarios y al panel de permisos sin tener casillero (§5.2, ADR-004 §5).
        return match ($acceso->clave) {
            IdentidadInicio::Usuarios->value => $this->administracion->alcanceDe($userId)->administraPersonas(),
            IdentidadInicio::Permisos->value => $this->administracion->alcanceDe($userId)->abreLaMatriz(),
            default => false,
        };
    }

    /** @return array{clave: string, nombre: string} */
    private function acceso(AccesoDeInicio $acceso): array
    {
        return ['clave' => $acceso->clave, 'nombre' => $acceso->nombre];
    }

    /** @return list<array<string, mixed>> */
    private function numerosDe(Actor $actor): array
    {
        $numeros = [];
        foreach ($this->numeros as $fuente) {
            $numeros = [...$numeros, ...$fuente->para($actor)];
        }
        usort($numeros, fn (NumeroDeInicio $a, NumeroDeInicio $b): int => [$a->orden, $a->clave] <=> [$b->orden, $b->clave]);

        return array_map(fn (NumeroDeInicio $n): array => [
            'clave' => $n->clave, 'nombre' => $n->nombre, 'valor' => $n->valor, 'acceso' => $n->acceso,
        ], $numeros);
    }
}
