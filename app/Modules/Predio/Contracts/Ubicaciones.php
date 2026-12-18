<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

/** Interfaz pública de las ubicaciones (arquitectura §2, Predio). */
interface Ubicaciones
{
    /**
     * Las ubicaciones propias activas, en el orden del cliente (las que se eligen al entrar).
     *
     * @return list<UbicacionResumen>
     */
    public function propiasActivas(): array;

    public function porId(int $id): ?UbicacionResumen;

    public function porUuid(string $uuid): ?UbicacionResumen;
}
