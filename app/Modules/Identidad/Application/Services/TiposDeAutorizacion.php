<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Services;

use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Identidad\Contracts\PermisoResolver;
use Illuminate\Support\Facades\DB;
use LogicException;

/** Los tipos que registraron los módulos, quién autoriza cada uno y si hoy piden autorización (§6.4 "se configura"). */
final class TiposDeAutorizacion
{
    /** @var array<string, ManejadorDeAutorizacion>|null */
    private ?array $porTipo = null;

    /** @param  iterable<ManejadorDeAutorizacion>  $manejadores */
    public function __construct(
        private readonly iterable $manejadores,
        private readonly PermisoResolver $resolver,
    ) {}

    /** @return array<string, ManejadorDeAutorizacion> */
    public function todos(): array
    {
        if ($this->porTipo === null) {
            $porTipo = [];
            foreach ($this->manejadores as $manejador) {
                if (isset($porTipo[$manejador->tipo()])) {
                    throw new LogicException("El tipo de autorización [{$manejador->tipo()}] está registrado dos veces.");
                }
                $porTipo[$manejador->tipo()] = $manejador;
            }
            $this->porTipo = $porTipo;
        }

        return $this->porTipo;
    }

    public function de(string $tipo): ManejadorDeAutorizacion
    {
        return $this->todos()[$tipo] ?? throw new LogicException("Ningún módulo registró el tipo de autorización [{$tipo}].");
    }

    public function requiere(ManejadorDeAutorizacion $manejador): bool
    {
        if (! $manejador->sePuedeDesactivar()) {
            return true;
        }

        return (bool) (DB::table('autorizaciones_config')->where('tipo', $manejador->tipo())->value('requiere') ?? true);
    }

    public function permiso(ManejadorDeAutorizacion $manejador): string
    {
        $permiso = $manejador->permisoQueAutoriza();

        return is_string($permiso) ? $permiso : (string) $permiso->value;
    }

    public function puedeAutorizar(int $userId, string $tipo): bool
    {
        $manejador = $this->todos()[$tipo] ?? null;

        return $manejador !== null && $this->resolver->tiene($userId, $this->permiso($manejador));
    }

    /** @return list<string> */
    public function queAutoriza(int $userId): array
    {
        return array_values(array_filter(array_keys($this->todos()), fn (string $tipo): bool => $this->puedeAutorizar($userId, $tipo)));
    }
}
